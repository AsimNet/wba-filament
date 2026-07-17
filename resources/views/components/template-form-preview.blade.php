@php
    /**
     * Live WhatsApp preview for the template create/edit form.
     * Values are passed reactively from the form state via ->viewData().
     */
    $headerFormat = $headerFormat ?? null;
    $headerText = $headerText ?? null;
    $bodyText = $bodyText ?? null;
    $footerText = $footerText ?? null;
    $buttons = is_array($buttons ?? null) ? $buttons : [];
    $emptyHint = $emptyHint ?? __('wba-filament::templates.preview.empty_hint');

    $wbaFormat = function (?string $text): string {
        if (blank($text)) {
            return '';
        }

        // Protect {{ placeholders }} from escaping / formatting conflicts.
        $tokens = [];
        $text = preg_replace_callback('/\{\{\s*[a-zA-Z0-9_]+\s*\}\}/', function ($m) use (&$tokens) {
            $key = "\x00PH" . count($tokens) . "\x00";
            $tokens[$key] = $m[0];

            return $key;
        }, $text);

        $text = e($text);

        // WhatsApp-style formatting.
        $text = preg_replace('/\*(.+?)\*/s', '<strong>$1</strong>', $text);
        $text = preg_replace('/_(.+?)_/s', '<em>$1</em>', $text);
        $text = preg_replace('/~(.+?)~/s', '<del>$1</del>', $text);

        foreach ($tokens as $key => $original) {
            $text = str_replace($key, '<span class="wba-fp-var">' . e($original) . '</span>', $text);
        }

        return nl2br($text);
    };

    $mediaIcons = [
        'IMAGE' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z"/></svg>',
        'VIDEO' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9a2.25 2.25 0 0 0 2.25 2.25Z"/></svg>',
        'DOCUMENT' => '<svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>',
    ];
    $mediaLabels = [
        'IMAGE' => __('wba-filament::templates.fields.header_image'),
        'VIDEO' => __('wba-filament::templates.fields.header_video'),
        'DOCUMENT' => __('wba-filament::templates.fields.header_document'),
    ];

    $buttonIcons = [
        'URL' => '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 0 0-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 0 0 .75-.75v-4a.75.75 0 0 1 1.5 0v4A2.25 2.25 0 0 1 12.75 17h-8.5A2.25 2.25 0 0 1 2 14.75v-8.5A2.25 2.25 0 0 1 4.25 4h5a.75.75 0 0 1 0 1.5h-5Z" clip-rule="evenodd"/><path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 0 0 1.06.053L16.5 4.44v2.81a.75.75 0 0 0 1.5 0v-4.5a.75.75 0 0 0-.75-.75h-4.5a.75.75 0 0 0 0 1.5h2.553l-9.056 8.194a.75.75 0 0 0-.053 1.06Z" clip-rule="evenodd"/></svg>',
        'PHONE_NUMBER' => '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M2 3.5A1.5 1.5 0 0 1 3.5 2h1.148a1.5 1.5 0 0 1 1.465 1.175l.716 3.223a1.5 1.5 0 0 1-1.052 1.767l-.933.267c-.41.117-.643.555-.48.95a11.542 11.542 0 0 0 6.254 6.254c.395.163.833-.07.95-.48l.267-.933a1.5 1.5 0 0 1 1.767-1.052l3.223.716A1.5 1.5 0 0 1 18 15.352V16.5a1.5 1.5 0 0 1-1.5 1.5H15c-1.149 0-2.263-.15-3.326-.43A13.022 13.022 0 0 1 2.43 8.326 13.019 13.019 0 0 1 2 5V3.5Z" clip-rule="evenodd"/></svg>',
        'QUICK_REPLY' => '<svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.793 2.232a.75.75 0 0 1-.025 1.06L3.622 7.25h10.003a5.375 5.375 0 0 1 0 10.75H10.75a.75.75 0 0 1 0-1.5h2.875a3.875 3.875 0 0 0 0-7.75H3.622l4.146 3.957a.75.75 0 0 1-1.036 1.085l-5.5-5.25a.75.75 0 0 1 0-1.085l5.5-5.25a.75.75 0 0 1 1.06.025Z" clip-rule="evenodd"/></svg>',
    ];

    $hasContent = filled($bodyText) || filled($headerText) || filled($footerText)
        || ! empty($buttons) || array_key_exists($headerFormat, $mediaIcons);
@endphp

<div class="wba-fp">
    <div class="wba-fp-phone">
        <div class="wba-fp-topbar">
            <svg class="wba-fp-wa-logo" fill="currentColor" viewBox="0 0 24 24">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span>WhatsApp Business</span>
        </div>

        <div class="wba-fp-chat">
            @if($hasContent)
                <div class="wba-fp-bubble">
                    @if($headerFormat === 'TEXT' && filled($headerText))
                        <div class="wba-fp-header-text" dir="auto">{!! $wbaFormat($headerText) !!}</div>
                    @elseif(array_key_exists($headerFormat, $mediaIcons))
                        <div class="wba-fp-media">
                            <span class="wba-fp-media-icon">{!! $mediaIcons[$headerFormat] !!}</span>
                            <span>{{ $mediaLabels[$headerFormat] }}</span>
                        </div>
                    @endif

                    @if(filled($bodyText))
                        <div class="wba-fp-body" dir="auto">{!! $wbaFormat($bodyText) !!}</div>
                    @endif

                    @if(filled($footerText))
                        <div class="wba-fp-footer" dir="auto">{{ $footerText }}</div>
                    @endif

                    <div class="wba-fp-time">{{ now()->format('H:i') }}</div>
                </div>

                @if(! empty($buttons))
                    <div class="wba-fp-buttons">
                        @foreach($buttons as $button)
                            @php
                                $type = $button['type'] ?? null;
                                $icon = $buttonIcons[$type] ?? $buttonIcons['QUICK_REPLY'];
                            @endphp
                            <div class="wba-fp-button">
                                <span class="wba-fp-button-icon">{!! $icon !!}</span>
                                <span>{{ $button['text'] ?? '—' }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            @else
                <div class="wba-fp-empty">
                    <span class="wba-fp-empty-icon">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/></svg>
                    </span>
                    <span>{{ $emptyHint }}</span>
                </div>
            @endif
        </div>
    </div>
</div>

<style>
    .wba-fp-phone {
        max-width: 340px;
        margin-inline: auto;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
        border: 1px solid rgba(0, 0, 0, 0.06);
    }
    .wba-fp-topbar {
        background-color: #075e54;
        color: #fff;
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 14px;
        font-size: 13px;
        font-weight: 600;
    }
    .wba-fp-wa-logo { width: 18px; height: 18px; }
    .wba-fp-chat {
        padding: 16px 12px;
        min-height: 150px;
        background-color: #e5ddd5;
        background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23000000' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    .dark .wba-fp-chat { background-color: #0b141a; }
    .wba-fp-bubble {
        background-color: #fff;
        border-radius: 8px;
        border-start-start-radius: 0;
        padding: 8px 10px 6px;
        max-width: 92%;
        width: fit-content;
        min-width: 60%;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.1);
    }
    .dark .wba-fp-bubble { background-color: #202c33; }
    .wba-fp-header-text {
        font-weight: 700;
        font-size: 14px;
        color: #111b21;
        margin-bottom: 4px;
    }
    .dark .wba-fp-header-text { color: #e9edef; }
    .wba-fp-media {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        height: 96px;
        margin-bottom: 6px;
        border-radius: 6px;
        background-color: #d9e2e6;
        color: #54656f;
        font-size: 12px;
        font-weight: 500;
    }
    .dark .wba-fp-media { background-color: #111b21; color: #8696a0; }
    .wba-fp-media-icon { display: inline-flex; width: 28px; height: 28px; }
    .wba-fp-media-icon svg { width: 100%; height: 100%; }
    .wba-fp-body {
        font-size: 14px;
        line-height: 1.45;
        color: #111b21;
        white-space: pre-wrap;
        word-break: break-word;
    }
    .dark .wba-fp-body { color: #e9edef; }
    .wba-fp-footer {
        font-size: 12px;
        color: #8696a0;
        margin-top: 6px;
    }
    .wba-fp-time {
        text-align: end;
        font-size: 10px;
        color: #8696a0;
        margin-top: 2px;
    }
    .wba-fp-var {
        background-color: #d1e7ff;
        color: #1b56a3;
        border-radius: 4px;
        padding: 0 4px;
        font-size: 12px;
        font-weight: 600;
    }
    .dark .wba-fp-var { background-color: rgba(56, 132, 224, 0.28); color: #9dc4f5; }
    .wba-fp-buttons {
        margin-top: 6px;
        display: flex;
        flex-direction: column;
        gap: 4px;
    }
    .wba-fp-button {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        background-color: #fff;
        color: #027eb5;
        border-radius: 8px;
        padding: 8px;
        font-size: 13px;
        font-weight: 600;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.1);
    }
    .dark .wba-fp-button { background-color: #202c33; color: #53bdeb; }
    .wba-fp-button-icon { display: inline-flex; width: 15px; height: 15px; }
    .wba-fp-button-icon svg { width: 100%; height: 100%; }
    .wba-fp-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-align: center;
        min-height: 118px;
        color: #54656f;
        font-size: 13px;
    }
    .dark .wba-fp-empty { color: #8696a0; }
    .wba-fp-empty-icon { display: inline-flex; width: 30px; height: 30px; opacity: 0.6; }
    .wba-fp-empty-icon svg { width: 100%; height: 100%; }
</style>
