<x-filament-panels::page>
    <style>
        .wba-setup-stack {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        .wba-setup-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        @media (min-width: 1024px) {
            .wba-setup-grid {
                grid-template-columns: 2fr 1fr;
            }
        }
        .wba-setup-col {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            min-width: 0;
        }
        .wba-setup-banner {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-radius: 0.75rem;
            border: 1px solid rgb(253 224 71);
            background: rgb(254 249 195);
            color: rgb(133 77 14);
            padding: 0.75rem 1rem;
            font-size: 0.875rem;
        }
        .dark .wba-setup-banner {
            border-color: rgb(133 77 14);
            background: rgb(66 50 10);
            color: rgb(253 224 71);
        }
        .wba-setup-banner svg {
            width: 1.25rem;
            height: 1.25rem;
            flex-shrink: 0;
        }
        .wba-setup-check {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.75rem 0;
            border-bottom: 1px solid rgb(229 231 235);
        }
        .dark .wba-setup-check {
            border-bottom-color: rgb(55 65 81);
        }
        .wba-setup-check:last-child {
            border-bottom: none;
        }
        .wba-setup-check__dot {
            width: 0.75rem;
            height: 0.75rem;
            border-radius: 9999px;
            margin-top: 0.35rem;
            flex-shrink: 0;
        }
        .wba-setup-check__dot--ok { background: rgb(34 197 94); }
        .wba-setup-check__dot--failed { background: rgb(239 68 68); }
        .wba-setup-check__dot--missing { background: rgb(239 68 68); }
        .wba-setup-check__dot--warning { background: rgb(245 158 11); }
        .wba-setup-check__dot--not_checked,
        .wba-setup-check__dot--info,
        .wba-setup-check__dot--unknown { background: rgb(156 163 175); }
        .wba-setup-check__title {
            font-weight: 600;
            font-size: 0.875rem;
        }
        .wba-setup-check__message {
            font-size: 0.8125rem;
            color: rgb(107 114 128);
            margin-top: 0.125rem;
        }
        .dark .wba-setup-check__message {
            color: rgb(156 163 175);
        }
        .wba-setup-check__hint {
            margin-top: 0.375rem;
            font-size: 0.8125rem;
            border-radius: 0.5rem;
            border: 1px solid rgb(191 219 254);
            background: rgb(239 246 255);
            color: rgb(30 64 175);
            padding: 0.5rem 0.75rem;
        }
        .dark .wba-setup-check__hint {
            border-color: rgb(30 64 175);
            background: rgb(23 37 84);
            color: rgb(191 219 254);
        }
        .wba-setup-muted {
            font-size: 0.875rem;
            color: rgb(107 114 128);
        }
        .dark .wba-setup-muted {
            color: rgb(156 163 175);
        }
        .wba-setup-copy-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .wba-setup-code {
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 0.8125rem;
            direction: ltr;
            padding: 0.5rem 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid rgb(229 231 235);
            background: rgb(249 250 251);
            word-break: break-all;
            flex: 1 1 16rem;
        }
        .dark .wba-setup-code {
            border-color: rgb(55 65 81);
            background: rgb(17 24 39);
        }
        .wba-setup-note {
            display: flex;
            gap: 0.5rem;
            align-items: flex-start;
            font-size: 0.8125rem;
            color: rgb(107 114 128);
            margin-top: 0.5rem;
        }
        .dark .wba-setup-note {
            color: rgb(156 163 175);
        }
        .wba-setup-note svg {
            width: 1rem;
            height: 1rem;
            flex-shrink: 0;
            margin-top: 0.125rem;
        }
        .wba-setup-actions {
            margin-top: 1rem;
            display: flex;
            gap: 0.75rem;
            align-items: center;
            flex-wrap: wrap;
        }
    </style>

    <div class="wba-setup-stack">
        {{-- Simulation mode banner --}}
        @if ($this->isSimulated())
            <div class="wba-setup-banner" role="status">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
                <span>{{ __('wba-filament::setup.simulation_banner') }}</span>
            </div>
        @endif

        <div class="wba-setup-grid">
        <div class="wba-setup-col">
        {{-- Connection status --}}
        <x-filament::section>
            <x-slot name="heading">{{ __('wba-filament::setup.sections.credentials') }}</x-slot>
            <x-slot name="description">{{ __('wba-filament::setup.sections.credentials_description') }}</x-slot>

            @if ($checks === null)
                <p class="wba-setup-muted">{{ __('wba-filament::setup.checks.never_run') }}</p>
            @else
                <div>
                    @foreach (['app_id', 'business_account_id', 'phone_number_id', 'access_token'] as $key)
                        @php($check = $checks['credentials'][$key] ?? null)
                        @continue(! $check)
                        <div class="wba-setup-check">
                            <span class="wba-setup-check__dot wba-setup-check__dot--{{ $check['status'] }}"></span>
                            <div style="min-width: 0;">
                                <div class="wba-setup-check__title">
                                    {{ __("wba-filament::setup.credentials.{$key}") }}
                                    <x-filament::badge :color="match ($check['status']) {
                                        'ok' => 'success',
                                        'failed', 'missing' => 'danger',
                                        'warning' => 'warning',
                                        default => 'gray',
                                    }" style="margin-inline-start: 0.375rem;">
                                        {{ __("wba-filament::setup.status.{$check['status']}") }}
                                    </x-filament::badge>
                                    @if ($check['simulated'] ?? false)
                                        <x-filament::badge color="info" style="margin-inline-start: 0.25rem;">
                                            {{ __('wba-filament::setup.checks.simulated_badge') }}
                                        </x-filament::badge>
                                    @endif
                                </div>
                                <div class="wba-setup-check__message">{{ $check['message'] }}</div>
                                @if (! empty($check['hint']))
                                    <div class="wba-setup-check__hint">{{ $check['hint'] }}</div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if (! empty($checks['ran_at']))
                    <p class="wba-setup-muted" style="margin-top: 0.75rem;">
                        {{ __('wba-filament::setup.checks.last_run', ['time' => \Illuminate\Support\Carbon::parse($checks['ran_at'])->diffForHumans()]) }}
                    </p>
                @endif
            @endif

            <div class="wba-setup-actions">
                <x-filament::button wire:click="runChecks" wire:loading.attr="disabled" wire:target="runChecks">
                    <span wire:loading.remove wire:target="runChecks">{{ __('wba-filament::setup.actions.run_checks') }}</span>
                    <span wire:loading wire:target="runChecks">{{ __('wba-filament::setup.actions.running') }}</span>
                </x-filament::button>
            </div>
        </x-filament::section>

        {{-- Webhook --}}
        <x-filament::section>
            <x-slot name="heading">{{ __('wba-filament::setup.sections.webhook') }}</x-slot>
            <x-slot name="description">{{ __('wba-filament::setup.sections.webhook_description') }}</x-slot>

            @if ($this->webhookUrl === null)
                <p class="wba-setup-muted">{{ __('wba-filament::setup.webhook.disabled') }}</p>
            @else
                {{-- Callback URL with copy-to-clipboard --}}
                <div style="margin-bottom: 1rem;">
                    <div class="wba-setup-check__title" style="margin-bottom: 0.375rem;">
                        {{ __('wba-filament::setup.webhook.callback_url') }}
                    </div>
                    <div class="wba-setup-copy-row" x-data="{ copied: false }">
                        <code class="wba-setup-code">{{ $this->webhookUrl }}</code>
                        <x-filament::button
                            color="gray"
                            size="sm"
                            x-on:click="window.navigator.clipboard.writeText(@js($this->webhookUrl)); copied = true; setTimeout(() => copied = false, 2000)"
                        >
                            <span x-show="! copied">{{ __('wba-filament::setup.actions.copy') }}</span>
                            <span x-show="copied" x-cloak>{{ __('wba-filament::setup.actions.copied') }}</span>
                        </x-filament::button>
                    </div>
                    <p class="wba-setup-muted" style="margin-top: 0.375rem;">
                        {{ __('wba-filament::setup.webhook.callback_url_help') }}
                    </p>
                </div>

                {{-- Verify token --}}
                <div style="margin-bottom: 1rem;">
                    <div class="wba-setup-check__title" style="margin-bottom: 0.375rem;">
                        {{ __('wba-filament::setup.webhook.verify_token') }}
                    </div>
                    @if (filled(config('wba.webhook.verify_token')))
                        <p class="wba-setup-muted">{{ __('wba-filament::setup.webhook.verify_token_set') }}</p>
                    @else
                        <p class="wba-setup-muted">{{ __('wba-filament::setup.webhook.verify_token_missing') }}</p>
                    @endif

                    @if ($generatedToken)
                        <div class="wba-setup-copy-row" style="margin-top: 0.5rem;" x-data="{ copied: false }">
                            <code class="wba-setup-code">{{ $generatedToken }}</code>
                            <x-filament::button
                                color="gray"
                                size="sm"
                                x-on:click="window.navigator.clipboard.writeText(@js($generatedToken)); copied = true; setTimeout(() => copied = false, 2000)"
                            >
                                <span x-show="! copied">{{ __('wba-filament::setup.actions.copy') }}</span>
                                <span x-show="copied" x-cloak>{{ __('wba-filament::setup.actions.copied') }}</span>
                            </x-filament::button>
                        </div>
                        <p class="wba-setup-muted" style="margin-top: 0.375rem;">
                            {{ __('wba-filament::setup.webhook.generated_token_note') }}
                        </p>
                    @endif

                    <div class="wba-setup-actions">
                        <x-filament::button color="gray" wire:click="generateVerifyToken">
                            {{ __('wba-filament::setup.actions.generate_token') }}
                        </x-filament::button>
                    </div>
                </div>

                {{-- Webhook activity --}}
                @php($lastEventAt = $checks['webhook']['last_event_at'] ?? app(\Asimnet\WbaFilament\Services\SetupCheckService::class)->lastWebhookEventAt())
                <div class="wba-setup-check" style="border-bottom: none; padding-bottom: 0;">
                    <span class="wba-setup-check__dot wba-setup-check__dot--{{ $lastEventAt ? 'ok' : 'warning' }}"></span>
                    <div>
                        <div class="wba-setup-check__message">
                            @if ($lastEventAt)
                                {{ __('wba-filament::setup.webhook.last_event', ['time' => \Illuminate\Support\Carbon::parse($lastEventAt)->diffForHumans()]) }}
                            @else
                                {{ __('wba-filament::setup.webhook.no_events') }}
                            @endif
                        </div>
                        <div class="wba-setup-note">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                            </svg>
                            <span>{{ __('wba-filament::setup.webhook.subscribe_note') }}</span>
                        </div>
                    </div>
                </div>
            @endif
        </x-filament::section>
        </div>

        <div class="wba-setup-col">
        {{-- Queue worker health --}}
        <x-filament::section>
            <x-slot name="heading">{{ __('wba-filament::setup.sections.queue') }}</x-slot>
            <x-slot name="description">{{ __('wba-filament::setup.sections.queue_description') }}</x-slot>

            @if ($checks === null)
                <p class="wba-setup-muted">{{ __('wba-filament::setup.checks.never_run') }}</p>
            @else
                @php($queue = $checks['queue'])
                <div class="wba-setup-check" style="border-bottom: none; padding-bottom: 0;">
                    <span class="wba-setup-check__dot wba-setup-check__dot--{{ $queue['status'] }}"></span>
                    <div>
                        <div class="wba-setup-check__title">
                            {{ __('wba-filament::setup.queue.driver', ['driver' => $queue['driver']]) }}
                        </div>
                        <div class="wba-setup-check__message">{{ $queue['message'] }}</div>
                    </div>
                </div>
            @endif
        </x-filament::section>

        {{-- Send a test message --}}
        <x-filament::section>
            <x-slot name="heading">{{ __('wba-filament::setup.sections.test_message') }}</x-slot>
            <x-slot name="description">{{ __('wba-filament::setup.sections.test_message_description') }}</x-slot>

            @if (! $this->hasApprovedTemplates)
                <p class="wba-setup-muted">{{ __('wba-filament::setup.test.no_templates') }}</p>
            @else
                <form wire:submit="sendTestMessage">
                    {{ $this->form }}

                    <div class="wba-setup-actions">
                        <x-filament::button type="submit" color="primary" wire:loading.attr="disabled" wire:target="sendTestMessage">
                            {{ __('wba-filament::setup.actions.send_test') }}
                        </x-filament::button>
                    </div>
                </form>
            @endif
        </x-filament::section>
        </div>
        </div>
    </div>
</x-filament-panels::page>
