<?php

namespace Asimnet\WbaFilament\Traits;

use Asimnet\WbaFilament\Attributes\WbaParameter;
use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Enums\ParameterTransformer;
use Asimnet\WbaFilament\Facades\Wba;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use DateTimeInterface;
use Exception;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use ReflectionClass;
use ReflectionMethod;
use ReflectionProperty;

/**
 * Trait for models that interact with WBA (WhatsApp Business API).
 *
 * Provides helper methods for sending messages and extracting parameters
 * from model attributes annotated with #[WbaParameter].
 *
 * @method string|null getWbaPhone() Get the recipient's phone number (must be implemented by the model)
 */
trait InteractsWithWba
{
    /**
     * Get all WBA messages for this model (polymorphic relationship).
     */
    public function wbaMessages(): MorphMany
    {
        return $this->morphMany(WbaMessage::class, 'messageable');
    }

    /**
     * Extract parameters from model using WbaParameter attributes.
     *
     * This method uses PHP reflection to find all properties and methods
     * decorated with the #[WbaParameter] attribute and extracts their values.
     *
     * When a template is provided, parameters are ordered according to the
     * template's parameter definitions. This is important because the Meta API
     * always expects parameters in order, even for named templates.
     *
     * @param  WbaTemplate|null  $template  Optional template to match parameter order
     * @return array<int, string> Parameters as indexed array (Meta API format)
     */
    public function getWbaParameters(?WbaTemplate $template = null): array
    {
        $extractedParams = [];
        $reflection = new ReflectionClass($this);

        // Extract from properties
        foreach ($reflection->getProperties() as $property) {
            $attribute = $this->getWbaParameterAttribute($property);
            if ($attribute) {
                $value = $this->resolvePropertyValue($property);
                $transformed = $this->transformParameterValue($value, $attribute);
                $extractedParams[$attribute->getKey()] = $transformed;
            }
        }

        // Extract from methods
        foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            // Skip methods with required parameters
            if ($method->getNumberOfRequiredParameters() > 0) {
                continue;
            }

            $attribute = $this->getWbaParameterAttribute($method);
            if ($attribute) {
                $value = $method->invoke($this);
                $transformed = $this->transformParameterValue($value, $attribute);
                $extractedParams[$attribute->getKey()] = $transformed;
            }
        }

        // If no template provided, sort by key and return values
        if (! $template) {
            ksort($extractedParams);

            return array_values($extractedParams);
        }

        // Order parameters according to template's parameter definitions
        return $this->orderParametersForTemplate($extractedParams, $template);
    }

    /**
     * Order extracted parameters according to template's parameter definitions.
     *
     * Template parameters are stored with their names/positions and order.
     * This method ensures parameters are in the correct order for the Meta API.
     *
     * Supports two source types:
     * - 'dynamic': Value extracted from model attributes (default)
     * - 'fixed': Constant value defined in template parameters
     *
     * @param  array<string|int, string>  $extractedParams  Keyed by name or position
     * @return array<int, string> Ordered parameters for Meta API
     */
    protected function orderParametersForTemplate(array $extractedParams, WbaTemplate $template): array
    {
        $templateParams = $template->parameters ?? [];

        if (empty($templateParams)) {
            // Template doesn't expect any parameters, return empty array
            return [];
        }

        $orderedParams = [];

        foreach ($templateParams as $index => $paramDef) {
            // Check if this parameter uses a fixed value
            $source = $paramDef['source'] ?? 'dynamic';

            if ($source === 'fixed') {
                // Use the fixed value defined in template
                $orderedParams[] = $this->processFixedValue($paramDef);

                continue;
            }

            // Dynamic value: try to find matching value from extracted params
            $paramName = $paramDef['name'] ?? null;
            $paramPosition = $paramDef['position'] ?? ($index + 1);

            // Try to find value in extracted params
            $value = null;
            if ($paramName && isset($extractedParams[$paramName])) {
                // Match by name (for named templates)
                $value = $extractedParams[$paramName];
            } elseif (isset($extractedParams[$paramPosition])) {
                // Match by position (for positional templates)
                $value = $extractedParams[$paramPosition];
            } elseif (isset($extractedParams[$index])) {
                // Match by index
                $value = $extractedParams[$index];
            }

            // Apply transformer if specified and not already transformed
            if ($value !== null && isset($paramDef['transformer'])) {
                $value = $this->applyTransformer(
                    $value,
                    $paramDef['transformer'],
                    $paramDef['transformer_options'] ?? []
                );
            }

            // Use value or fallback
            $orderedParams[] = $value ?? $paramDef['default_value'] ?? $paramDef['example'] ?? '';
        }

        return $orderedParams;
    }

    /**
     * Process a fixed value parameter.
     */
    protected function processFixedValue(array $paramDef): string
    {
        $value = $paramDef['fixed_value'] ?? '';

        // Apply transformer if specified
        if (! empty($value) && isset($paramDef['transformer'])) {
            $value = $this->applyTransformer(
                $value,
                $paramDef['transformer'],
                $paramDef['transformer_options'] ?? []
            );
        }

        return (string) $value;
    }

    /**
     * Apply a transformer to a value.
     */
    protected function applyTransformer(mixed $value, string $transformerName, array $options = []): string
    {
        // Check if it's a built-in transformer
        $transformer = ParameterTransformer::fromName($transformerName);

        if ($transformer) {
            return $transformer->transform($value, $options);
        }

        // Check if it's a custom transformer class
        if (class_exists($transformerName)) {
            $customTransformer = app($transformerName);

            if (method_exists($customTransformer, 'transform')) {
                return $customTransformer->transform($value, $options);
            }
        }

        // Fallback to string casting
        return (string) $value;
    }

    /**
     * Send a WhatsApp message using this model's data.
     *
     * @param  int  $templateId  The WBA template ID
     * @param  array  $extraParams  Additional parameters to merge/override
     * @param  DateTimeInterface|null  $scheduledAt  Optional scheduled send time
     * @param  array|string|null  $headerMedia  Optional header media configuration
     *                                          String: Image URL (backward compatible)
     *                                          Array: ['type' => 'image|document|video', 'url' => '...', 'filename' => '...']
     * @return WbaMessage The created message record
     *
     * @throws Exception If phone number is not available or template is invalid
     */
    public function sendWbaMessage(
        int $templateId,
        array $extraParams = [],
        ?DateTimeInterface $scheduledAt = null,
        array|string|null $headerMedia = null,
    ): WbaMessage {
        $phone = $this->getWbaPhone();

        if (empty($phone)) {
            throw new Exception(__('wba-filament::integration.errors.no_phone'));
        }

        $template = WbaTemplate::findOrFail($templateId);
        $parameters = array_merge($this->getWbaParameters($template), $extraParams);

        // Build metadata from header media
        $metadata = $this->buildHeaderMetadata($headerMedia);

        return Wba::send(
            phone: $phone,
            templateId: $templateId,
            parameters: $parameters,
            scheduledAt: $scheduledAt,
            messageable: $this,
            metadata: $metadata,
        );
    }

    /**
     * Build metadata array from header media configuration.
     *
     * @param  array|string|null  $headerMedia  Header media config
     */
    protected function buildHeaderMetadata(array|string|null $headerMedia): array
    {
        if (empty($headerMedia)) {
            return [];
        }

        // Backward compatible: string is image URL
        if (is_string($headerMedia)) {
            return ['image_url' => $headerMedia];
        }

        // New format with explicit type
        $metadata = [];

        if (isset($headerMedia['type'])) {
            $metadata['header_type'] = strtolower($headerMedia['type']);
        }

        if (isset($headerMedia['url'])) {
            $metadata['header_url'] = $headerMedia['url'];
        }

        if (isset($headerMedia['filename'])) {
            $metadata['header_filename'] = $headerMedia['filename'];
        }

        return $metadata;
    }

    /**
     * Get the latest WBA message for this model.
     *
     * @param  int|null  $templateId  Optional template ID to filter by
     */
    public function latestWbaMessage(?int $templateId = null): ?WbaMessage
    {
        $query = $this->wbaMessages();

        if ($templateId) {
            $query->where('template_id', $templateId);
        }

        return $query->latest()->first();
    }

    /**
     * Check if a WBA message has been sent for this model.
     *
     * @param  int|null  $templateId  Optional template ID to filter by
     */
    public function hasSentWbaMessage(?int $templateId = null): bool
    {
        $query = $this->wbaMessages();

        if ($templateId) {
            $query->where('template_id', $templateId);
        }

        return $query->exists();
    }

    /**
     * Get the WBA message delivery status.
     *
     * @param  int|null  $templateId  Optional template ID to filter by
     * @return string|null The status value or null
     */
    public function wbaDeliveryStatus(?int $templateId = null): ?string
    {
        return $this->latestWbaMessage($templateId)?->status->value;
    }

    /**
     * Check if the latest WBA message was delivered.
     */
    public function wasWbaMessageDelivered(?int $templateId = null): bool
    {
        $message = $this->latestWbaMessage($templateId);

        return $message && in_array($message->status, [
            MessageStatus::Delivered,
            MessageStatus::Read,
        ]);
    }

    /**
     * Check if the latest WBA message was read.
     */
    public function wasWbaMessageRead(?int $templateId = null): bool
    {
        $message = $this->latestWbaMessage($templateId);

        return $message && $message->status === MessageStatus::Read;
    }

    /**
     * Check if the latest WBA message failed.
     */
    public function wasWbaMessageFailed(?int $templateId = null): bool
    {
        $message = $this->latestWbaMessage($templateId);

        return $message && $message->status === MessageStatus::Failed;
    }

    /**
     * Get all successful WBA messages for this model.
     *
     * @param  int|null  $templateId  Optional template ID to filter by
     */
    public function successfulWbaMessages(?int $templateId = null): MorphMany
    {
        $query = $this->wbaMessages()->whereIn('status', [
            MessageStatus::Sent,
            MessageStatus::Delivered,
            MessageStatus::Read,
        ]);

        if ($templateId) {
            $query->where('template_id', $templateId);
        }

        return $query;
    }

    /**
     * Get the WbaParameter attribute from a reflection object.
     */
    protected function getWbaParameterAttribute(
        ReflectionProperty|ReflectionMethod $reflection
    ): ?WbaParameter {
        $attributes = $reflection->getAttributes(WbaParameter::class);

        if (empty($attributes)) {
            return null;
        }

        return $attributes[0]->newInstance();
    }

    /**
     * Resolve the value of a property.
     */
    protected function resolvePropertyValue(ReflectionProperty $property): mixed
    {
        $property->setAccessible(true);

        // For Eloquent models, use attribute accessor if available
        if (method_exists($this, 'getAttribute')) {
            return $this->getAttribute($property->getName());
        }

        return $property->getValue($this);
    }

    /**
     * Transform a value using the specified transformer.
     */
    protected function transformParameterValue(mixed $value, WbaParameter $attribute): string
    {
        if ($value === null) {
            return $attribute->default ?? '';
        }

        if (! $attribute->hasTransformer()) {
            return (string) $value;
        }

        // Check if it's a built-in transformer
        $transformer = ParameterTransformer::fromName($attribute->transformer);

        if ($transformer) {
            return $transformer->transform($value, $attribute->options);
        }

        // Check if it's a custom transformer class
        if (class_exists($attribute->transformer)) {
            $customTransformer = app($attribute->transformer);

            if (method_exists($customTransformer, 'transform')) {
                return $customTransformer->transform($value, $attribute->options);
            }
        }

        // Fallback to string casting
        return (string) $value;
    }
}
