<?php

namespace Asimnet\WbaFilament\Jobs;

use Asimnet\WbaFilament\Concerns\MapsWbaParameterAttributes;
use Asimnet\WbaFilament\Contracts\HasWbaMessages;
use Asimnet\WbaFilament\Facades\Wba;
use Asimnet\WbaFilament\Models\WbaCampaign;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Notifications\BulkWbaMessagesCompletedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Job for sending bulk WhatsApp messages in the background.
 *
 * This job processes large batches of records in chunks to avoid
 * memory issues and timeouts. It handles parameter resolution
 * and dispatches individual message jobs.
 */
class SendBulkWbaMessagesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, MapsWbaParameterAttributes, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public int $tries = 3;

    /**
     * The number of seconds the job can run before timing out.
     */
    public int $timeout = 3600; // 1 hour

    /**
     * The number of records to process per chunk.
     */
    protected const CHUNK_SIZE = 100;

    /**
     * Create a new job instance.
     *
     * @param  string  $modelClass  The Eloquent model class name
     * @param  array  $recordIds  Array of record IDs to process
     * @param  int  $templateId  The WBA template ID
     * @param  array  $paramMappings  Parameter field mappings (e.g., ['record.user_name', 'owner.event_title'])
     * @param  string|null  $scheduledAt  Optional scheduled datetime string
     * @param  array|string|null  $headerMedia  Optional header media (URL string or array with type, url, filename)
     * @param  string|null  $ownerModelClass  Optional owner model class (for relation managers)
     * @param  int|string|null  $ownerModelId  Optional owner model ID
     * @param  int|null  $userId  The user who initiated the bulk send (for notifications)
     */
    public function __construct(
        protected string $modelClass,
        protected array $recordIds,
        protected int $templateId,
        protected array $paramMappings = [],
        protected ?string $scheduledAt = null,
        protected array|string|null $headerMedia = null,
        protected ?string $ownerModelClass = null,
        protected int|string|null $ownerModelId = null,
        protected ?int $userId = null,
        protected ?int $connectionId = null,
        protected ?int $campaignId = null,
    ) {
        $this->onQueue('wba-bulk');
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $template = WbaTemplate::find($this->templateId);
        if (! $template) {
            Log::error('SendBulkWbaMessagesJob: Template not found', [
                'template_id' => $this->templateId,
            ]);

            return;
        }

        // Load owner model if provided
        $ownerRecord = null;
        if ($this->ownerModelClass && $this->ownerModelId) {
            $ownerRecord = $this->ownerModelClass::find($this->ownerModelId);
        }

        $connection = $this->connectionId
            ? WbaConnection::query()->whereKey($this->connectionId)->first()
            : null;
        $campaign = $this->campaignId
            ? WbaCampaign::query()->whereKey($this->campaignId)->first()
            : null;

        $sentCount = 0;
        $failedCount = 0;
        $scheduledAt = $this->scheduledAt ? new \DateTime($this->scheduledAt) : null;

        // Process records in chunks to manage memory
        $chunks = array_chunk($this->recordIds, self::CHUNK_SIZE);

        foreach ($chunks as $chunkIds) {
            $records = $this->modelClass::whereIn('id', $chunkIds)->get();

            foreach ($records as $record) {
                try {
                    $phone = $this->resolvePhone($record);
                    if (empty($phone)) {
                        $failedCount++;

                        continue;
                    }

                    // Resolve parameters
                    $parameters = [];
                    foreach ($this->paramMappings as $mapping) {
                        // Support both new format (array with source/value) and legacy format (string fieldKey)
                        if (is_array($mapping)) {
                            if (($mapping['source'] ?? 'dynamic') === 'fixed') {
                                $parameters[] = $mapping['value'] ?? '';
                            } else {
                                $parameters[] = $this->resolveFieldValue($record, $ownerRecord, $mapping['value'] ?? '');
                            }
                        } else {
                            // Legacy string format (backward compatibility)
                            $parameters[] = $this->resolveFieldValue($record, $ownerRecord, $mapping);
                        }
                    }

                    // Build metadata from header media
                    $metadata = $this->buildHeaderMetadata($this->headerMedia, $template);

                    if ($connection) {
                        Wba::dispatchToConnection(
                            connection: $connection,
                            phone: $phone,
                            templateId: $this->templateId,
                            parameters: $parameters,
                            scheduledAt: $scheduledAt,
                            messageable: $record,
                            campaign: $campaign,
                            metadata: $metadata,
                        );
                    } else {
                        Wba::send(
                            phone: $phone,
                            templateId: $this->templateId,
                            parameters: $parameters,
                            scheduledAt: $scheduledAt,
                            messageable: $record,
                            metadata: $metadata,
                        );
                    }

                    $sentCount++;
                } catch (\Exception $e) {
                    $failedCount++;
                    Log::error('SendBulkWbaMessagesJob: Failed to queue message', [
                        'record_id' => $record->getKey(),
                        'error' => $e->getMessage(),
                    ]);
                }
            }

            // Clear memory after each chunk
            unset($records);
        }

        $campaign?->recomputeStatusCounts();

        Log::info('SendBulkWbaMessagesJob: Completed', [
            'template_id' => $this->templateId,
            'total_records' => count($this->recordIds),
            'sent' => $sentCount,
            'failed' => $failedCount,
        ]);

        // Notify the user who initiated the bulk send
        $this->notifyUser($sentCount, $failedCount, $template);
    }

    /**
     * Resolve phone number from a record.
     */
    protected function resolvePhone(Model $record): ?string
    {
        if ($record instanceof HasWbaMessages) {
            return $record->getWbaPhone();
        }

        foreach (['phone', 'mobile', 'whatsapp', 'phone_number', 'international_phone'] as $attr) {
            if (! empty($record->{$attr})) {
                return $record->{$attr};
            }
        }

        return null;
    }

    /**
     * Resolve field value from either record or owner model.
     */
    protected function resolveFieldValue(Model $record, ?Model $ownerRecord, string $fieldKey): string
    {
        // Parse the prefix (owner. or record.)
        if (str_starts_with($fieldKey, 'owner.')) {
            $actualKey = substr($fieldKey, 6);
            $model = $ownerRecord;
        } elseif (str_starts_with($fieldKey, 'record.')) {
            $actualKey = substr($fieldKey, 7);
            $model = $record;
        } else {
            // Legacy: no prefix, assume record
            $actualKey = $fieldKey;
            $model = $record;
        }

        if (! $model) {
            return '';
        }

        // Check if it's a WBA parameter
        if ($model instanceof HasWbaMessages) {
            $value = $this->resolveWbaParameterValue($model, $actualKey);
            if ($value !== null) {
                return $value;
            }
        }

        // Fallback to model attribute
        return (string) ($model->{$actualKey} ?? '');
    }

    /**
     * Build header metadata from header media configuration.
     */
    protected function buildHeaderMetadata(array|string|null $headerMedia, ?WbaTemplate $template): array
    {
        if (empty($headerMedia)) {
            return [];
        }

        $headerFormat = $template?->getHeaderFormat();
        $headerType = $headerFormat ? strtolower($headerFormat) : 'image';

        // Simple string = legacy image URL
        if (is_string($headerMedia)) {
            return ['header_type' => $headerType, 'header_url' => $headerMedia];
        }

        $metadata = [
            'header_type' => $headerMedia['type'] ?? $headerType,
            'header_url' => $headerMedia['url'] ?? null,
        ];

        if (isset($headerMedia['filename'])) {
            $metadata['header_filename'] = $headerMedia['filename'];
        }

        return array_filter($metadata);
    }

    /**
     * Notify the user who initiated the bulk send.
     */
    protected function notifyUser(int $sentCount, int $failedCount, WbaTemplate $template): void
    {
        if (! $this->userId) {
            return;
        }

        // Get the user model class from auth config
        $userModel = config('auth.providers.users.model');
        if (! $userModel || ! class_exists($userModel)) {
            return;
        }

        $user = $userModel::find($this->userId);
        if (! $user) {
            return;
        }

        $user->notify(
            new BulkWbaMessagesCompletedNotification(
                sentCount: $sentCount,
                failedCount: $failedCount,
                totalCount: count($this->recordIds),
                templateName: $template->name,
            )
        );
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('SendBulkWbaMessagesJob: Job failed', [
            'template_id' => $this->templateId,
            'record_count' => count($this->recordIds),
            'error' => $exception->getMessage(),
        ]);
    }
}
