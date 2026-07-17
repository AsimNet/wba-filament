@props(['message', 'showTimeline' => true])

<div class="wba-message-preview">
    <div class="wba-message-container">
        {{-- WhatsApp header --}}
        <div class="wba-header">
            <div class="wba-header-content">
                <div class="wba-avatar">
                    <svg class="wba-avatar-icon" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/>
                    </svg>
                </div>
                <div class="wba-header-info">
                    <span class="wba-phone">{{ $message->recipient_phone }}</span>
                    <span class="wba-status-text">{{ $message->status->getLabel() }}</span>
                </div>
            </div>
        </div>

        {{-- Message bubble --}}
        <div class="wba-body">
            <div class="wba-bubble">
                @if($message->template)
                    <div class="wba-message-text">{{ $message->getPreview() }}</div>
                @else
                    <div class="wba-no-template">{{ __('wba-filament::messages.preview.no_template') }}</div>
                @endif

                <div class="wba-meta">
                    <span class="wba-time">
                        {{ $message->sent_at?->format('H:i') ?? $message->created_at->format('H:i') }}
                    </span>
                    @if($message->status->wasSent())
                        <svg class="wba-check {{ $message->status === \Asimnet\WbaFilament\Enums\MessageStatus::Read ? 'wba-check-read' : '' }}" viewBox="0 0 16 15" width="16" height="15">
                            @if($message->status === \Asimnet\WbaFilament\Enums\MessageStatus::Sent)
                                <path fill="currentColor" d="M15.01 3.316l-.478-.372a.365.365 0 0 0-.51.063L8.666 9.879a.32.32 0 0 1-.484.033l-.358-.325a.319.319 0 0 0-.484.032l-.378.483a.418.418 0 0 0 .036.541l1.32 1.266c.143.14.361.125.484-.033l6.272-8.048a.366.366 0 0 0-.064-.512z"/>
                            @else
                                <path fill="currentColor" d="M15.01 3.316l-.478-.372a.365.365 0 0 0-.51.063L8.666 9.879a.32.32 0 0 1-.484.033l-.358-.325a.319.319 0 0 0-.484.032l-.378.483a.418.418 0 0 0 .036.541l1.32 1.266c.143.14.361.125.484-.033l6.272-8.048a.366.366 0 0 0-.064-.512zM4.83 9.85l1.32 1.266c.143.14.361.125.484-.033l6.272-8.048a.366.366 0 0 0-.064-.512l-.478-.372a.365.365 0 0 0-.51.063L6.566 9.879a.32.32 0 0 1-.484.033l-.358-.325a.319.319 0 0 0-.484.032l-.378.483a.418.418 0 0 0 .036.541z"/>
                            @endif
                        </svg>
                    @endif
                </div>
            </div>
        </div>

        {{-- Status info --}}
        <div class="wba-footer">
            <div class="wba-status-badge wba-status-{{ $message->status->value }}">
                <x-filament::icon
                    :icon="$message->status->getIcon()"
                    class="wba-status-icon"
                />
                <span>{{ $message->status->getLabel() }}</span>
            </div>

            @if($message->template)
                <div class="wba-template-info">
                    <span class="wba-template-label">{{ __('wba-filament::messages.fields.template') }}:</span>
                    <span class="wba-template-name">{{ $message->template->name }}</span>
                </div>
            @endif
        </div>

        {{-- Timeline --}}
        @if($showTimeline && ($message->sent_at || $message->delivered_at || $message->read_at || $message->failed_at))
            <div class="wba-timeline">
                <h4 class="wba-timeline-title">{{ __('wba-filament::messages.sections.timeline') }}</h4>
                <div class="wba-timeline-items">
                    @if($message->created_at)
                        <div class="wba-timeline-item">
                            <div class="wba-timeline-dot"></div>
                            <div class="wba-timeline-content">
                                <span class="wba-timeline-label">{{ __('wba-filament::messages.fields.created_at') }}</span>
                                <span class="wba-timeline-time">{{ $message->created_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </div>
                    @endif
                    @if($message->sent_at)
                        <div class="wba-timeline-item">
                            <div class="wba-timeline-dot wba-dot-sent"></div>
                            <div class="wba-timeline-content">
                                <span class="wba-timeline-label">{{ __('wba-filament::messages.fields.sent_at') }}</span>
                                <span class="wba-timeline-time">{{ $message->sent_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </div>
                    @endif
                    @if($message->delivered_at)
                        <div class="wba-timeline-item">
                            <div class="wba-timeline-dot wba-dot-delivered"></div>
                            <div class="wba-timeline-content">
                                <span class="wba-timeline-label">{{ __('wba-filament::messages.fields.delivered_at') }}</span>
                                <span class="wba-timeline-time">{{ $message->delivered_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </div>
                    @endif
                    @if($message->read_at)
                        <div class="wba-timeline-item">
                            <div class="wba-timeline-dot wba-dot-read"></div>
                            <div class="wba-timeline-content">
                                <span class="wba-timeline-label">{{ __('wba-filament::messages.fields.read_at') }}</span>
                                <span class="wba-timeline-time">{{ $message->read_at->format('Y-m-d H:i:s') }}</span>
                            </div>
                        </div>
                    @endif
                    @if($message->failed_at)
                        <div class="wba-timeline-item">
                            <div class="wba-timeline-dot wba-dot-failed"></div>
                            <div class="wba-timeline-content">
                                <span class="wba-timeline-label">{{ __('wba-filament::messages.fields.failed_at') }}</span>
                                <span class="wba-timeline-time">{{ $message->failed_at->format('Y-m-d H:i:s') }}</span>
                                @if($message->getFailureReason())
                                    <span class="wba-failure-reason">{{ $message->getFailureReason() }}</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif
    </div>
</div>

<style>
    .wba-message-preview {
        max-width: 400px;
        margin: 0 auto;
    }

    .wba-message-container {
        background-color: #f0f2f5;
        border-radius: 12px;
        overflow: hidden;
    }

    .dark .wba-message-container {
        background-color: #1f2937;
    }

    .wba-header {
        background-color: #075e54;
        padding: 12px 16px;
    }

    .wba-header-content {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .wba-avatar {
        width: 40px;
        height: 40px;
        background-color: rgba(255, 255, 255, 0.2);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .wba-avatar-icon {
        width: 24px;
        height: 24px;
        color: white;
    }

    .wba-header-info {
        display: flex;
        flex-direction: column;
    }

    .wba-phone {
        color: white;
        font-weight: 500;
        font-size: 14px;
    }

    .wba-status-text {
        color: rgba(255, 255, 255, 0.8);
        font-size: 12px;
    }

    .wba-body {
        padding: 16px;
        background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23c9c9c9' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .dark .wba-body {
        background-color: #111827;
    }

    .wba-bubble {
        background-color: #dcf8c6;
        border-radius: 8px;
        border-top-right-radius: 0;
        padding: 8px 12px;
        max-width: 85%;
        margin-left: auto;
        position: relative;
    }

    .dark .wba-bubble {
        background-color: #056162;
    }

    .wba-message-text {
        font-size: 14px;
        color: #111827;
        white-space: pre-wrap;
        word-wrap: break-word;
    }

    .dark .wba-message-text {
        color: #f3f4f6;
    }

    .wba-no-template {
        color: #6b7280;
        font-style: italic;
        font-size: 14px;
    }

    .wba-meta {
        display: flex;
        align-items: center;
        justify-content: flex-end;
        gap: 4px;
        margin-top: 4px;
    }

    .wba-time {
        font-size: 11px;
        color: #6b7280;
    }

    .dark .wba-time {
        color: #9ca3af;
    }

    .wba-check {
        color: #6b7280;
    }

    .wba-check-read {
        color: #34b7f1;
    }

    .wba-footer {
        padding: 12px 16px;
        background-color: white;
        border-top: 1px solid #e5e7eb;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .dark .wba-footer {
        background-color: #111827;
        border-top-color: #374151;
    }

    .wba-status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 4px 10px;
        border-radius: 9999px;
        font-size: 12px;
        font-weight: 500;
    }

    .wba-status-icon {
        width: 14px;
        height: 14px;
    }

    .wba-status-pending { background-color: #fef3c7; color: #92400e; }
    .wba-status-queued { background-color: #e0e7ff; color: #3730a3; }
    .wba-status-sent { background-color: #dbeafe; color: #1e40af; }
    .wba-status-delivered { background-color: #d1fae5; color: #065f46; }
    .wba-status-read { background-color: #cffafe; color: #0e7490; }
    .wba-status-failed { background-color: #fee2e2; color: #991b1b; }
    .wba-status-cancelled { background-color: #f3f4f6; color: #4b5563; }

    .dark .wba-status-pending { background-color: rgba(254, 243, 199, 0.2); }
    .dark .wba-status-queued { background-color: rgba(224, 231, 255, 0.2); }
    .dark .wba-status-sent { background-color: rgba(219, 234, 254, 0.2); }
    .dark .wba-status-delivered { background-color: rgba(209, 250, 229, 0.2); }
    .dark .wba-status-read { background-color: rgba(207, 250, 254, 0.2); }
    .dark .wba-status-failed { background-color: rgba(254, 226, 226, 0.2); }
    .dark .wba-status-cancelled { background-color: rgba(243, 244, 246, 0.2); }

    .wba-template-info {
        font-size: 12px;
        color: #6b7280;
    }

    .dark .wba-template-info {
        color: #9ca3af;
    }

    .wba-template-label {
        font-weight: 500;
    }

    .wba-timeline {
        padding: 12px 16px;
        background-color: #f9fafb;
        border-top: 1px solid #e5e7eb;
    }

    .dark .wba-timeline {
        background-color: #1f2937;
        border-top-color: #374151;
    }

    .wba-timeline-title {
        font-size: 12px;
        font-weight: 600;
        color: #374151;
        margin-bottom: 12px;
    }

    .dark .wba-timeline-title {
        color: #d1d5db;
    }

    .wba-timeline-items {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .wba-timeline-item {
        display: flex;
        align-items: flex-start;
        gap: 12px;
    }

    .wba-timeline-dot {
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #9ca3af;
        margin-top: 6px;
        flex-shrink: 0;
    }

    .wba-dot-sent { background-color: #3b82f6; }
    .wba-dot-delivered { background-color: #10b981; }
    .wba-dot-read { background-color: #06b6d4; }
    .wba-dot-failed { background-color: #ef4444; }

    .wba-timeline-content {
        display: flex;
        flex-direction: column;
        gap: 2px;
    }

    .wba-timeline-label {
        font-size: 12px;
        font-weight: 500;
        color: #374151;
    }

    .dark .wba-timeline-label {
        color: #d1d5db;
    }

    .wba-timeline-time {
        font-size: 11px;
        color: #6b7280;
    }

    .dark .wba-timeline-time {
        color: #9ca3af;
    }

    .wba-failure-reason {
        font-size: 11px;
        color: #ef4444;
        margin-top: 2px;
    }
</style>
