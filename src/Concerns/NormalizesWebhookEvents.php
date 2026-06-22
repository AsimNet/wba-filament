<?php

namespace Asimnet\WbaFilament\Concerns;

use Asimnet\WbaFilament\Jobs\ProcessWbaWebhookJob;

/**
 * Builds the canonical, provider-agnostic webhook event shape consumed by
 * {@see ProcessWbaWebhookJob}.
 *
 * Keeping the factory in one place guarantees every provider parser emits an
 * identical key set, so the downstream job never has to branch on provider.
 */
trait NormalizesWebhookEvents
{
    /**
     * Build a canonical webhook event with sane defaults for any omitted key.
     *
     * @param  array<string, mixed>  $raw
     * @return array{
     *     type: string,
     *     wamid: ?string,
     *     status: ?string,
     *     code: ?string,
     *     reason: ?string,
     *     phone: ?string,
     *     contact_name: ?string,
     *     message_type: ?string,
     *     body: ?string,
     *     emoji: ?string,
     *     raw: array<string, mixed>,
     * }
     */
    protected function makeEvent(string $type, array $attributes = [], array $raw = []): array
    {
        return [
            'type' => $type,
            'wamid' => $this->stringOrNull($attributes['wamid'] ?? null),
            'status' => $this->stringOrNull($attributes['status'] ?? null),
            'code' => $this->stringOrNull($attributes['code'] ?? null),
            'reason' => $this->stringOrNull($attributes['reason'] ?? null),
            'phone' => $this->stringOrNull($attributes['phone'] ?? null),
            'contact_name' => $this->stringOrNull($attributes['contact_name'] ?? null),
            'message_type' => $this->stringOrNull($attributes['message_type'] ?? null),
            'body' => $this->stringOrNull($attributes['body'] ?? null),
            'emoji' => $this->stringOrNull($attributes['emoji'] ?? null),
            'raw' => $raw,
        ];
    }

    /**
     * Coerce a value to a non-empty string, or null.
     */
    protected function stringOrNull(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_string($value)) {
            return $value === '' ? null : $value;
        }

        if (is_scalar($value)) {
            return (string) $value;
        }

        return null;
    }
}
