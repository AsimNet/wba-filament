<?php

namespace Asimnet\WbaFilament\Messages;

use Asimnet\WbaFilament\Channels\WbaChannel;

/**
 * Fluent, value-object builder describing a free-form text WhatsApp message.
 *
 * Returned from a host `Notification::toWba()` and consumed by {@see WbaChannel}.
 * Free-form text is only deliverable inside the provider's active service window
 * (a customer-initiated 24h session); outside it, only templates send. The
 * channel dispatches text directly through the connection's provider.
 */
class WbaTextMessage
{
    final public function __construct(
        protected string $text,
        protected ?string $connection = null,
    ) {}

    /**
     * Start building a text message with the given body.
     */
    public static function make(string $text): static
    {
        return new static($text);
    }

    /**
     * Name the connection key this message should be sent through. When null the
     * resolver picks the default connection.
     */
    public function connection(?string $connection): static
    {
        $this->connection = $connection;

        return $this;
    }

    /**
     * The text body.
     */
    public function getText(): string
    {
        return $this->text;
    }

    /**
     * The named connection key, or null to use the default connection.
     */
    public function getConnection(): ?string
    {
        return $this->connection;
    }
}
