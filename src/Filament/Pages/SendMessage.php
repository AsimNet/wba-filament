<?php

namespace Asimnet\WbaFilament\Filament\Pages;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Forms\Components as FormInputs;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components as Layout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class SendMessage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-paper-airplane';

    protected string $view = 'wba-filament::filament.pages.send-message';

    public ?array $data = [];

    public static function shouldRegisterNavigation(): bool
    {
        return WbaPlugin::get()->isAuthorized() && MetaApiClient::hasValidConnection();
    }

    public static function canAccess(): bool
    {
        return WbaPlugin::get()->isAuthorized() && parent::canAccess();
    }

    public static function getNavigationGroup(): ?string
    {
        return WbaPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return WbaPlugin::get()->getNavigationSort() + 2;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::send_message.navigation_label');
    }

    public function getTitle(): string
    {
        return __('wba-filament::send_message.title');
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Layout\Grid::make(['default' => 1, 'lg' => 3])
                    ->schema([
                        // ---- Main editor column ----
                        Layout\Group::make([
                            Layout\Section::make(__('wba-filament::send_message.sections.recipient'))
                                ->icon('heroicon-o-user')
                                ->schema([
                                    FormInputs\TextInput::make('phone')
                                        ->label(__('wba-filament::send_message.fields.phone'))
                                        ->tel()
                                        ->required()
                                        ->placeholder(__('wba-filament::send_message.fields.phone_placeholder'))
                                        ->helperText(__('wba-filament::send_message.fields.phone_help')),
                                ]),

                            Layout\Section::make(__('wba-filament::send_message.sections.template'))
                                ->icon('heroicon-o-document-text')
                                ->schema([
                                    FormInputs\Select::make('template_id')
                                        ->label(__('wba-filament::send_message.fields.template'))
                                        ->options(function () {
                                            return WbaTemplate::active()
                                                ->approved()
                                                ->get()
                                                ->mapWithKeys(fn (WbaTemplate $template) => [
                                                    $template->id => "{$template->name} ({$template->language})",
                                                ]);
                                        })
                                        ->searchable()
                                        ->required()
                                        ->live(),

                                    FormInputs\TextInput::make('image_url')
                                        ->label(__('wba-filament::send_message.fields.image_url'))
                                        ->url()
                                        ->placeholder(__('wba-filament::send_message.fields.image_url_placeholder'))
                                        ->helperText(__('wba-filament::send_message.fields.image_url_help'))
                                        ->visible(fn (Get $get) => $get('template_id') && WbaTemplate::find($get('template_id'))?->hasImageHeader())
                                        ->required(fn (Get $get) => $get('template_id') && WbaTemplate::find($get('template_id'))?->hasImageHeader()),
                                ]),

                            Layout\Section::make(__('wba-filament::send_message.sections.parameters'))
                                ->icon('heroicon-o-variable')
                                ->schema(function (Get $get): array {
                                    $template = WbaTemplate::find($get('template_id'));
                                    if (! $template || empty($template->parameters)) {
                                        return [];
                                    }

                                    return collect($template->parameters)
                                        ->map(fn (array $param, int $index) => FormInputs\TextInput::make("parameters.{$index}")
                                            ->label($param['label'] ?? $param['name'] ?? 'Parameter '.($index + 1))
                                            ->placeholder($param['placeholder'] ?? '')
                                            ->default($param['default_value'] ?? '')
                                            ->live(onBlur: true)
                                        )
                                        ->toArray();
                                })
                                ->visible(fn (Get $get) => $get('template_id') && ! empty(WbaTemplate::find($get('template_id'))?->parameters)),

                            Layout\Section::make(__('wba-filament::send_message.sections.scheduling'))
                                ->icon('heroicon-o-clock')
                                ->schema([
                                    FormInputs\Toggle::make('schedule')
                                        ->label(__('wba-filament::send_message.fields.schedule'))
                                        ->live(),

                                    FormInputs\DateTimePicker::make('scheduled_at')
                                        ->label(__('wba-filament::send_message.fields.scheduled_at'))
                                        ->minDate(now())
                                        ->visible(fn (Get $get) => $get('schedule'))
                                        ->helperText(__('wba-filament::send_message.info.scheduling_help')),

                                    FormInputs\Placeholder::make('cancellation_info')
                                        ->hiddenLabel()
                                        ->content(new HtmlString(
                                            '<div class="wba-inline-note">'.
                                            '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" /></svg>'.
                                            '<span>'.
                                            __('wba-filament::send_message.info.cancellation_info', [
                                                'minutes' => WbaPlugin::get()->getCancellationWindowMinutes(),
                                            ]).
                                            '</span>'.
                                            '</div>'
                                        )),
                                ]),
                        ])->columnSpan(['default' => 1, 'lg' => 2]),

                        // ---- Sidebar column: live preview ----
                        Layout\Group::make([
                            Layout\Section::make(__('wba-filament::send_message.sections.preview'))
                                ->icon('heroicon-o-device-phone-mobile')
                                ->schema([
                                    Layout\View::make('wba-filament::components.template-form-preview')
                                        ->viewData(fn (Get $get) => [
                                            ...$this->buildPreviewData(
                                                WbaTemplate::find($get('template_id')),
                                                is_array($get('parameters')) ? $get('parameters') : [],
                                            ),
                                            'emptyHint' => __('wba-filament::send_message.preview.no_template'),
                                        ]),
                                ]),
                        ])->columnSpan(['default' => 1, 'lg' => 1]),
                    ]),
            ])
            ->statePath('data');
    }

    /**
     * Build the live preview view data from the selected template, substituting
     * filled-in parameter values into their placeholders. Unfilled placeholders
     * stay visible as highlighted chips.
     *
     * @param  array<int|string, mixed>  $parameters
     * @return array<string, mixed>
     */
    protected function buildPreviewData(?WbaTemplate $template, array $parameters): array
    {
        if (! $template) {
            return [
                'headerFormat' => null,
                'headerText' => null,
                'bodyText' => null,
                'footerText' => null,
                'buttons' => [],
            ];
        }

        $components = collect($template->components ?? []);
        $header = $components->firstWhere('type', 'HEADER');
        $paramDefs = array_values($template->parameters ?? []);
        $paramValues = array_values($parameters);

        $substitute = function (?string $text) use ($paramDefs, $paramValues): ?string {
            if (blank($text)) {
                return $text;
            }

            foreach ($paramDefs as $index => $param) {
                $value = $paramValues[$index] ?? null;

                if (filled($value) && ! empty($param['placeholder'])) {
                    $text = str_replace($param['placeholder'], (string) $value, $text);
                }
            }

            return $text;
        };

        return [
            'headerFormat' => $header['format'] ?? null,
            'headerText' => $substitute($header['text'] ?? null),
            'bodyText' => $substitute($template->getBodyText()),
            'footerText' => $components->firstWhere('type', 'FOOTER')['text'] ?? null,
            'buttons' => $components->firstWhere('type', 'BUTTONS')['buttons'] ?? [],
        ];
    }

    public function send(): void
    {
        $data = $this->form->getState();

        // Validate phone
        $phone = $this->formatPhone($data['phone']);
        if (empty($phone)) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::send_message.errors.invalid_phone'))
                ->send();

            return;
        }

        $template = WbaTemplate::findOrFail($data['template_id']);

        $scheduledAt = ($data['schedule'] ?? false) && ! empty($data['scheduled_at'])
            ? $data['scheduled_at']
            : null;

        // Convert parameters to simple values array
        $parameters = array_values($data['parameters'] ?? []);

        // Build header metadata for media templates
        $metadata = [];
        if (! empty($data['image_url'])) {
            $metadata['header_type'] = 'image';
            $metadata['header_url'] = $data['image_url'];
        }

        $message = WbaMessage::create([
            'template_id' => $template->id,
            'recipient_phone' => $phone,
            'parameters' => $parameters,
            'metadata' => $metadata ?: null,
            'status' => MessageStatus::Pending,
            'scheduled_at' => $scheduledAt,
            'cancellable_until' => WbaMessage::calculateCancellableUntil(),
        ]);

        // Calculate delay for scheduled messages
        $delay = null;
        if ($scheduledAt && now()->lt($scheduledAt)) {
            $delay = now()->diffInSeconds($scheduledAt);
        }

        // Dispatch the job
        if ($delay) {
            SendWbaMessage::dispatch($message)->delay($delay);
        } else {
            SendWbaMessage::dispatch($message);
        }

        Notification::make()
            ->success()
            ->title(__('wba-filament::send_message.notifications.success'))
            ->body(__('wba-filament::send_message.notifications.success_body', ['id' => $message->id]))
            ->send();

        // Reset form
        $this->form->fill();
    }

    protected function formatPhone(string $phone): string
    {
        // Remove any non-numeric characters except +
        $phone = preg_replace('/[^0-9+]/', '', $phone);

        // If phone starts with 0, assume it's a local number
        if (str_starts_with($phone, '0')) {
            $defaultCountry = config('wba.phone.default_country', 'SA');
            $countryCodes = [
                'SA' => '966',
                'AE' => '971',
                'EG' => '20',
            ];
            $countryCode = $countryCodes[$defaultCountry] ?? '966';
            $phone = $countryCode.substr($phone, 1);
        }

        // Remove + if present
        $phone = ltrim($phone, '+');

        return $phone;
    }

}
