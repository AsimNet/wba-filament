@props(['template', 'parameters' => []])

<div class="wba-template-preview">
    <div class="wba-template-container">
        {{-- Template header info --}}
        <div class="wba-template-header">
            <div class="wba-template-meta">
                <span class="wba-template-name-label">{{ $template->name }}</span>
                <div class="wba-template-badges">
                    <span class="wba-template-badge wba-badge-language">{{ __('wba-filament::wba.languages.' . $template->language) }}</span>
                    <span class="wba-template-badge wba-badge-status wba-status-{{ strtolower($template->status) }}">
                        {{ __('wba-filament::wba.template_status.' . strtolower($template->status)) }}
                    </span>
                    @if($template->category)
                        <span class="wba-template-badge wba-badge-category">
                            {{ $template->category->getLabel() }}
                        </span>
                    @endif
                </div>
            </div>
            <div class="wba-meta-id">
                <span class="wba-meta-label">{{ __('wba-filament::templates.fields.meta_template_name') }}:</span>
                <code class="wba-meta-value">{{ $template->meta_template_name }}</code>
            </div>
        </div>

        {{-- WhatsApp-style preview --}}
        <div class="wba-preview-wrapper">
            <div class="wba-phone-frame">
                <div class="wba-phone-header">
                    <svg class="wba-whatsapp-logo" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    <span>WhatsApp Business</span>
                </div>

                <div class="wba-chat-area">
                    <div class="wba-message-bubble">
                        @php
                            $previewText = $template->generatePreview($parameters);
                        @endphp
                        <div class="wba-bubble-text">{{ $previewText }}</div>
                        <div class="wba-bubble-meta">
                            <span class="wba-bubble-time">{{ now()->format('H:i') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Parameters info --}}
        @if(!empty($template->parameters))
            <div class="wba-parameters-section">
                <h4 class="wba-section-title">{{ __('wba-filament::templates.sections.parameters') }}</h4>
                <div class="wba-parameters-list">
                    @foreach($template->parameters as $index => $param)
                        <div class="wba-parameter-item">
                            <span class="wba-param-index">{{ $index + 1 }}</span>
                            <div class="wba-param-details">
                                <span class="wba-param-name">{{ $param['name'] ?? "Parameter " . ($index + 1) }}</span>
                                @if(!empty($param['placeholder']))
                                    <span class="wba-param-placeholder">{{ $param['placeholder'] }}</span>
                                @endif
                            </div>
                            @if(!empty($parameters[$index]))
                                <span class="wba-param-value">{{ $parameters[$index] }}</span>
                            @elseif(!empty($param['default_value']))
                                <span class="wba-param-default">{{ $param['default_value'] }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Example data --}}
        @if(!empty($template->example_data))
            <div class="wba-example-section">
                <h4 class="wba-section-title">{{ __('wba-filament::templates.sections.example_data') }}</h4>
                <div class="wba-example-list">
                    @foreach($template->example_data as $key => $value)
                        <div class="wba-example-item">
                            <span class="wba-example-key">{{ $key }}</span>
                            <span class="wba-example-value">{{ $value }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

<style>
    .wba-template-preview {
        max-width: 100%;
    }

    .wba-template-container {
        background-color: white;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
    }

    .dark .wba-template-container {
        background-color: #1f2937;
    }

    .wba-template-header {
        padding: 16px;
        border-bottom: 1px solid #e5e7eb;
    }

    .dark .wba-template-header {
        border-bottom-color: #374151;
    }

    .wba-template-meta {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }

    .wba-template-name-label {
        font-size: 16px;
        font-weight: 600;
        color: #111827;
    }

    .dark .wba-template-name-label {
        color: #f3f4f6;
    }

    .wba-template-badges {
        display: flex;
        gap: 6px;
        flex-wrap: wrap;
    }

    .wba-template-badge {
        padding: 2px 8px;
        border-radius: 9999px;
        font-size: 11px;
        font-weight: 500;
    }

    .wba-badge-language {
        background-color: #e0e7ff;
        color: #3730a3;
    }

    .dark .wba-badge-language {
        background-color: rgba(99, 102, 241, 0.3);
        color: #a5b4fc;
    }

    .wba-badge-status {
        text-transform: uppercase;
    }

    .wba-status-approved {
        background-color: #d1fae5;
        color: #065f46;
    }

    .wba-status-pending {
        background-color: #fef3c7;
        color: #92400e;
    }

    .wba-status-rejected {
        background-color: #fee2e2;
        color: #991b1b;
    }

    .dark .wba-status-approved {
        background-color: rgba(16, 185, 129, 0.3);
        color: #6ee7b7;
    }
    .dark .wba-status-pending {
        background-color: rgba(245, 158, 11, 0.3);
        color: #fcd34d;
    }
    .dark .wba-status-rejected {
        background-color: rgba(239, 68, 68, 0.3);
        color: #fca5a5;
    }

    .wba-badge-category {
        background-color: #f3f4f6;
        color: #4b5563;
    }

    .dark .wba-badge-category {
        background-color: rgba(243, 244, 246, 0.2);
        color: #d1d5db;
    }

    .wba-meta-id {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
    }

    .wba-meta-label {
        color: #6b7280;
    }

    .dark .wba-meta-label {
        color: #9ca3af;
    }

    .wba-meta-value {
        background-color: #f3f4f6;
        padding: 2px 6px;
        border-radius: 4px;
        font-family: monospace;
        font-size: 11px;
        color: #374151;
    }

    .dark .wba-meta-value {
        background-color: #374151;
        color: #d1d5db;
    }

    .wba-preview-wrapper {
        padding: 20px;
        background-color: #f3f4f6;
    }

    .dark .wba-preview-wrapper {
        background-color: #111827;
    }

    .wba-phone-frame {
        max-width: 320px;
        margin: 0 auto;
        background-color: #e5ddd5;
        border-radius: 8px;
        overflow: hidden;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
    }

    .dark .wba-phone-frame {
        background-color: #0b141a;
    }

    .wba-phone-header {
        background-color: #075e54;
        padding: 10px 16px;
        display: flex;
        align-items: center;
        gap: 10px;
        color: white;
        font-size: 14px;
        font-weight: 500;
    }

    .wba-whatsapp-logo {
        width: 20px;
        height: 20px;
    }

    .wba-chat-area {
        padding: 12px;
        min-height: 120px;
        background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23c9c9c9' fill-opacity='0.1'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }

    .wba-message-bubble {
        background-color: #dcf8c6;
        border-radius: 8px;
        border-top-right-radius: 0;
        padding: 8px 12px;
        max-width: 90%;
        margin-left: auto;
    }

    .dark .wba-message-bubble {
        background-color: #056162;
    }

    .wba-bubble-text {
        font-size: 14px;
        color: #111827;
        white-space: pre-wrap;
        word-wrap: break-word;
        line-height: 1.4;
    }

    .dark .wba-bubble-text {
        color: #f3f4f6;
    }

    .wba-bubble-meta {
        display: flex;
        justify-content: flex-end;
        margin-top: 4px;
    }

    .wba-bubble-time {
        font-size: 11px;
        color: #6b7280;
    }

    .dark .wba-bubble-time {
        color: #9ca3af;
    }

    .wba-parameters-section,
    .wba-example-section {
        padding: 16px;
        border-top: 1px solid #e5e7eb;
    }

    .dark .wba-parameters-section,
    .dark .wba-example-section {
        border-top-color: #374151;
    }

    .wba-section-title {
        font-size: 12px;
        font-weight: 600;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 12px;
    }

    .dark .wba-section-title {
        color: #9ca3af;
    }

    .wba-parameters-list,
    .wba-example-list {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .wba-parameter-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 8px 12px;
        background-color: #f9fafb;
        border-radius: 6px;
    }

    .dark .wba-parameter-item {
        background-color: #111827;
    }

    .wba-param-index {
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
        background-color: #e5e7eb;
        border-radius: 50%;
        font-size: 12px;
        font-weight: 600;
        color: #4b5563;
        flex-shrink: 0;
    }

    .dark .wba-param-index {
        background-color: #374151;
        color: #d1d5db;
    }

    .wba-param-details {
        flex: 1;
        min-width: 0;
    }

    .wba-param-name {
        display: block;
        font-size: 13px;
        font-weight: 500;
        color: #374151;
    }

    .dark .wba-param-name {
        color: #d1d5db;
    }

    .wba-param-placeholder {
        display: block;
        font-size: 11px;
        color: #9ca3af;
    }

    .wba-param-value {
        font-size: 13px;
        color: #059669;
        font-weight: 500;
    }

    .dark .wba-param-value {
        color: #34d399;
    }

    .wba-param-default {
        font-size: 12px;
        color: #9ca3af;
        font-style: italic;
    }

    .wba-example-item {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 6px 12px;
        background-color: #f9fafb;
        border-radius: 6px;
    }

    .dark .wba-example-item {
        background-color: #111827;
    }

    .wba-example-key {
        font-size: 12px;
        font-weight: 500;
        color: #6b7280;
        min-width: 80px;
    }

    .dark .wba-example-key {
        color: #9ca3af;
    }

    .wba-example-value {
        font-size: 13px;
        color: #374151;
    }

    .dark .wba-example-value {
        color: #d1d5db;
    }
</style>
