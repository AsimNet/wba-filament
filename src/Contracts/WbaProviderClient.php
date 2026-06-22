<?php

namespace Asimnet\WbaFilament\Contracts;

use Illuminate\Http\Request;

interface WbaProviderClient
{
    /**
     * Stable provider key stored on synced templates and config.
     */
    public function getName(): string;

    /**
     * Whether this provider has enough credentials to operate.
     */
    public function isConfigured(): bool;

    /**
     * Return approved template records in a Meta-like shape when possible.
     */
    public function getApprovedTemplates(): array;

    /**
     * Approved templates as Select options keyed `name|language`.
     *
     * Each provider owns its own label format (e.g. Meta surfaces the category,
     * Faal the status and namespace), so callers building a template dropdown
     * stay provider-agnostic.
     *
     * @return array<string, string>
     */
    public function getTemplateOptions(): array;

    /**
     * Send an approved template message.
     */
    public function sendTemplateMessage(
        string $phone,
        string $templateName,
        string $language,
        array $parameters = [],
        ?array $headerMedia = null,
        array $buttonParameters = []
    ): ?array;

    /**
     * Send a free-form text message when the provider supports the active service window.
     */
    public function sendTextMessage(string $phone, string $text, ?bool $previewUrl = null): ?array;

    /**
     * Test provider connectivity.
     */
    public function testConnection(): array;

    /**
     * Declare which messaging features this provider supports.
     *
     * Drives UI feature-gating (e.g. hide media-header inputs for providers
     * that cannot send them). Keys are stable feature flags; values are booleans.
     *
     * @return array{
     *     text: bool,
     *     template: bool,
     *     media_header: bool,
     *     buttons: bool,
     *     template_sync: bool,
     *     marketing_mm_lite: bool,
     *     subscriber_lookup: bool,
     * }
     */
    public function capabilities(): array;

    /**
     * Verify that an incoming webhook request is authentic for this provider.
     *
     * Implementations validate the signature/secret of the bound connection
     * (e.g. Meta's `X-Hub-Signature-256` HMAC-SHA256 of the raw body against the
     * connection's `webhook_secret`). Returns false on a tampered or unsigned
     * request so the controller can reject it without enqueuing work.
     *
     * Delivery truth only ever arrives through these webhooks — provider REST
     * APIs do not expose delivery status — so the signature gate is the line of
     * defence around the delivery pipeline.
     */
    public function verifyWebhook(Request $request): bool;

    /**
     * Parse a webhook request into a list of canonical, provider-agnostic events.
     *
     * Each event is normalized to the same shape regardless of provider so the
     * downstream job never branches on provider specifics:
     *
     * - `type`: 'status' | 'inbound' | 'reaction'
     * - `wamid`: provider message id the event relates to (status/reaction target)
     * - `status`: 'sent' | 'delivered' | 'read' | 'failed' | null (status events)
     * - `code`: provider failure code as a string (e.g. Meta '131049'), or null
     * - `reason`: human-readable failure reason, or null
     * - `phone`: sender/recipient phone, when present
     * - `contact_name`: sender display name, when present
     * - `message_type`: inbound message type (text/image/interactive/…)
     * - `body`: inbound message body, when present
     * - `emoji`: reaction emoji, when present
     * - `raw`: the raw provider event for debugging/auditing
     *
     * @return array<int, array{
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
     * }>
     */
    public function parseWebhook(Request $request): array;
}
