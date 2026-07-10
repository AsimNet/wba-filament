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

    public ?string $preview = null;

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
                Layout\Section::make(__('wba-filament::send_message.sections.recipient'))
                    ->schema([
                        FormInputs\TextInput::make('phone')
                            ->label(__('wba-filament::send_message.fields.phone'))
                            ->tel()
                            ->required()
                            ->placeholder(__('wba-filament::send_message.fields.phone_placeholder'))
                            ->helperText(__('wba-filament::send_message.fields.phone_help')),
                    ]),

                Layout\Section::make(__('wba-filament::send_message.sections.template'))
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
                            ->live()
                            ->afterStateUpdated(fn () => $this->updatePreview()),

                        FormInputs\Placeholder::make('template_body')
                            ->label(__('wba-filament::templates.preview.body'))
                            ->content(function (Get $get) {
                                $template = WbaTemplate::find($get('template_id'));
                                if (! $template) {
                                    return new HtmlString('<span class="text-gray-400">'.__('wba-filament::send_message.preview.no_template').'</span>');
                                }

                                return new HtmlString('<div class="wba-template-body-preview">'.e($template->getBodyText()).'</div>');
                            })
                            ->visible(fn (Get $get) => $get('template_id')),

                        FormInputs\TextInput::make('image_url')
                            ->label(__('wba-filament::send_message.fields.image_url'))
                            ->url()
                            ->placeholder(__('wba-filament::send_message.fields.image_url_placeholder'))
                            ->helperText(__('wba-filament::send_message.fields.image_url_help'))
                            ->visible(fn (Get $get) => $get('template_id') && WbaTemplate::find($get('template_id'))?->hasImageHeader())
                            ->required(fn (Get $get) => $get('template_id') && WbaTemplate::find($get('template_id'))?->hasImageHeader()),
                    ]),

                Layout\Section::make(__('wba-filament::send_message.sections.parameters'))
                    ->schema(function (Get $get): array {
                        $template = WbaTemplate::find($get('template_id'));
                        if (! $template || empty($template->parameters)) {
                            return [];
                        }

                        return collect($template->parameters)
                            ->map(fn (array $param, int $index) => FormInputs\TextInput::make("parameters.{$index}")
                                ->label($param['name'] ?? 'Parameter '.($index + 1))
                                ->placeholder($param['placeholder'] ?? '')
                                ->default($param['default_value'] ?? '')
                                ->live(onBlur: true)
                                ->afterStateUpdated(fn () => $this->updatePreview())
                            )
                            ->toArray();
                    })
                    ->visible(fn (Get $get) => $get('template_id') && ! empty(WbaTemplate::find($get('template_id'))?->parameters)),

                Layout\Section::make(__('wba-filament::send_message.sections.scheduling'))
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
                                '<div class="flex items-center gap-2 text-sm text-gray-500">'.
                                '<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4"><path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" /></svg>'.
                                __('wba-filament::send_message.info.cancellation_info', [
                                    'minutes' => WbaPlugin::get()->getCancellationWindowMinutes(),
                                ]).
                                '</div>'
                            )),
                    ]),

                Layout\Section::make(__('wba-filament::send_message.sections.preview'))
                    ->schema([
                        FormInputs\Placeholder::make('message_preview')
                            ->label('')
                            ->content(function () {
                                if (! $this->preview) {
                                    return new HtmlString('<span class="text-gray-400">'.__('wba-filament::send_message.preview.fill_parameters').'</span>');
                                }

                                return new HtmlString(
                                    '<div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg border border-green-200 dark:border-green-800">'.
                                    '<div class="flex items-start gap-3">'.
                                    '<div class="flex-shrink-0 w-10 h-10 bg-green-500 rounded-full flex items-center justify-center">'.
                                    '<svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>'.
                                    '</div>'.
                                    '<div class="flex-1 min-w-0">'.
                                    '<div class="text-sm text-gray-900 dark:text-gray-100 whitespace-pre-wrap">'.e($this->preview).'</div>'.
                                    '</div>'.
                                    '</div>'.
                                    '</div>'
                                );
                            }),
                    ])
                    ->visible(fn (Get $get) => $get('template_id')),
            ])
            ->statePath('data');
    }

    public function updatePreview(): void
    {
        $templateId = $this->data['template_id'] ?? null;
        $parameters = $this->data['parameters'] ?? [];

        if (! $templateId) {
            $this->preview = null;

            return;
        }

        $template = WbaTemplate::find($templateId);
        if (! $template) {
            $this->preview = null;

            return;
        }

        // Convert parameters array to simple values array
        $paramValues = array_values($parameters);

        $this->preview = $template->generatePreview($paramValues);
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
        $this->preview = null;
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

    protected function getFormActions(): array
    {
        return [
            FormInputs\Actions\Action::make('preview')
                ->label(__('wba-filament::send_message.actions.preview'))
                ->action('updatePreview')
                ->color('gray'),

            FormInputs\Actions\Action::make('send')
                ->label(__('wba-filament::send_message.actions.send'))
                ->action('send')
                ->color('primary'),
        ];
    }
}
