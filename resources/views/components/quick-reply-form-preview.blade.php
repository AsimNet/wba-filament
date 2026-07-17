@php
    /**
     * Live WhatsApp preview for the quick reply create/edit form.
     * Values are passed reactively from the form state via ->viewData().
     */
    $title = $title ?? null;
    $content = $content ?? null;

    $wbaFormat = function (?string $text): string {
        if (blank($text)) {
            return '';
        }

        $text = e($text);
        $text = preg_replace('/\*(.+?)\*/s', '<strong>$1</strong>', $text);
        $text = preg_replace('/_(.+?)_/s', '<em>$1</em>', $text);
        $text = preg_replace('/~(.+?)~/s', '<del>$1</del>', $text);

        return nl2br($text);
    };
@endphp

<div class="wba-fp">
    <div class="wba-fp-phone">
        <div class="wba-fp-topbar">
            <svg class="wba-fp-wa-logo" fill="currentColor" viewBox="0 0 24 24">
                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
            </svg>
            <span>{{ filled($title) ? $title : __('wba-filament::quick_replies.model_label') }}</span>
        </div>

        <div class="wba-fp-chat">
            @if(filled($content))
                <div class="wba-fp-bubble">
                    <div class="wba-fp-body" dir="auto">{!! $wbaFormat($content) !!}</div>
                    <div class="wba-fp-time">{{ now()->format('H:i') }}</div>
                </div>
            @else
                <div class="wba-fp-empty">
                    <span class="wba-fp-empty-icon">
                        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/></svg>
                    </span>
                    <span>{{ __('wba-filament::quick_replies.preview.empty_hint') }}</span>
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
    .wba-fp-wa-logo { width: 18px; height: 18px; flex-shrink: 0; }
    .wba-fp-chat {
        padding: 16px 12px;
        min-height: 130px;
        background-color: #e5ddd5;
        background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%23000000' fill-opacity='0.04'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
    }
    .dark .wba-fp-chat { background-color: #0b141a; }
    .wba-fp-bubble {
        background-color: #dcf8c6;
        border-radius: 8px;
        border-start-end-radius: 0;
        padding: 8px 10px 6px;
        max-width: 92%;
        width: fit-content;
        min-width: 60%;
        margin-inline-start: auto;
        box-shadow: 0 1px 1px rgba(0, 0, 0, 0.1);
    }
    .dark .wba-fp-bubble { background-color: #056162; }
    .wba-fp-body {
        font-size: 14px;
        line-height: 1.45;
        color: #111b21;
        white-space: pre-wrap;
        word-break: break-word;
    }
    .dark .wba-fp-body { color: #e9edef; }
    .wba-fp-time {
        text-align: end;
        font-size: 10px;
        color: #667781;
        margin-top: 2px;
    }
    .wba-fp-empty {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-align: center;
        min-height: 98px;
        color: #54656f;
        font-size: 13px;
    }
    .dark .wba-fp-empty { color: #8696a0; }
    .wba-fp-empty-icon { display: inline-flex; width: 30px; height: 30px; opacity: 0.6; }
    .wba-fp-empty-icon svg { width: 100%; height: 100%; }
</style>
