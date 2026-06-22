<?php

namespace Asimnet\WbaFilament\Messages;

use Asimnet\WbaFilament\Channels\WbaChannel;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;

/**
 * Fluent, value-object builder describing a templated WhatsApp message a host
 * notification wants to send.
 *
 * Returned from a host `Notification::toWba()` and consumed by {@see WbaChannel}.
 * The builder is immutable-ish: every setter returns `$this` and the values are
 * read back through getters, so a notification can describe the message once and
 * the channel resolves the connection/contact around it.
 *
 * The template is referenced by its provider-side name (e.g. `otp_code`) plus a
 * language, mirroring the shape the host already produces in its OTP path. The
 * channel resolves that to a stored {@see WbaTemplate}.
 */
class WbaTemplateMessage
{
    /**
     * @param  array<int|string, mixed>  $params  Body placeholder values.
     * @param  array<string, mixed>|null  $headerMedia  Header media descriptor (type/url/filename).
     * @param  array<int, mixed>|null  $buttons  Button parameter values.
     * @param  bool  $tracked  Whether the send should be persisted as a {@see WbaMessage}.
     */
    final public function __construct(
        protected string $template,
        protected string $language = 'ar',
        protected array $params = [],
        protected ?string $connection = null,
        protected ?array $headerMedia = null,
        protected ?array $buttons = null,
        protected bool $tracked = true,
    ) {}

    /**
     * Start building a template message for the given provider-side template name.
     */
    public static function make(string $template): static
    {
        return new static($template);
    }

    /**
     * Set the template language. Defaults to `ar`.
     */
    public function language(string $language): static
    {
        $this->language = $language;

        return $this;
    }

    /**
     * Set the body placeholder values.
     *
     * @param  array<int|string, mixed>  $params
     */
    public function params(array $params): static
    {
        $this->params = $params;

        return $this;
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
     * Attach header media (e.g. `['type' => 'image', 'url' => '...']`).
     *
     * @param  array<string, mixed>|null  $headerMedia
     */
    public function headerMedia(?array $headerMedia): static
    {
        $this->headerMedia = $headerMedia;

        return $this;
    }

    /**
     * Attach button parameter values.
     *
     * @param  array<int, mixed>|null  $buttons
     */
    public function buttons(?array $buttons): static
    {
        $this->buttons = $buttons;

        return $this;
    }

    /**
     * Control whether this send is persisted as a tracked {@see WbaMessage}.
     *
     * Defaults to true. Set to false for contexts where the package's message
     * log / template tables are not available (e.g. a host's central-schema OTP
     * path whose `wba_*` tables only live in tenant schemas). When untracked the
     * message is delivered directly through the connection's provider and no
     * database row is created.
     */
    public function tracked(bool $tracked = true): static
    {
        $this->tracked = $tracked;

        return $this;
    }

    /**
     * The provider-side template name.
     */
    public function getTemplate(): string
    {
        return $this->template;
    }

    /**
     * The template language.
     */
    public function getLanguage(): string
    {
        return $this->language;
    }

    /**
     * The body placeholder values.
     *
     * @return array<int|string, mixed>
     */
    public function getParams(): array
    {
        return $this->params;
    }

    /**
     * The named connection key, or null to use the default connection.
     */
    public function getConnection(): ?string
    {
        return $this->connection;
    }

    /**
     * The header media descriptor, if any.
     *
     * @return array<string, mixed>|null
     */
    public function getHeaderMedia(): ?array
    {
        return $this->headerMedia;
    }

    /**
     * The button parameter values, if any.
     *
     * @return array<int, mixed>|null
     */
    public function getButtons(): ?array
    {
        return $this->buttons;
    }

    /**
     * Whether this send should be persisted as a tracked {@see WbaMessage}.
     */
    public function isTracked(): bool
    {
        return $this->tracked;
    }

    /**
     * Build the `metadata` payload understood by {@see SendWbaMessage}
     * (header media + button parameters). Returns an empty array when neither is set.
     *
     * @return array<string, mixed>
     */
    public function toMetadata(): array
    {
        $metadata = [];

        if ($this->headerMedia !== null) {
            $metadata['header_type'] = $this->headerMedia['type'] ?? null;
            $metadata['header_url'] = $this->headerMedia['url'] ?? null;
            $metadata['header_filename'] = $this->headerMedia['filename'] ?? null;
        }

        if ($this->buttons !== null) {
            $metadata['button_parameters'] = $this->buttons;
        }

        return $metadata;
    }
}
