<?php

namespace Asimnet\WbaFilament\Filament\Pages;

use Asimnet\WbaFilament\Models\WbaWorkingHours;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use DateTimeZone;
use Filament\Actions\Action;
use Filament\Forms\Components as FormInputs;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components as Layout;
use Filament\Schemas\Schema;

class WorkingHoursSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'wba/working-hours';

    protected string $view = 'wba-filament::filament.pages.working-hours-settings';

    public ?array $data = [];

    public static function shouldRegisterNavigation(): bool
    {
        return WbaPlugin::get()->isAuthorized() && MetaApiClient::hasValidConnection() && WbaAuthorization::canAccessChatCenter();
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
        return WbaPlugin::get()->getNavigationSort() + 6;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::working_hours.navigation_label');
    }

    public function getTitle(): string
    {
        return __('wba-filament::working_hours.page_title');
    }

    public function mount(): void
    {
        $config = WbaWorkingHours::getActive() ?? new WbaWorkingHours([
            'schedule' => WbaWorkingHours::DEFAULT_SCHEDULE,
        ]);

        $this->form->fill([
            'is_enabled' => $config->is_enabled ?? true,
            'timezone' => $config->timezone ?? 'Asia/Riyadh',
            'schedule' => $config->schedule ?? WbaWorkingHours::DEFAULT_SCHEDULE,
            'send_out_of_hours_message' => $config->send_out_of_hours_message ?? false,
            'out_of_hours_message' => $config->out_of_hours_message,
            'skip_welcome_outside_hours' => $config->skip_welcome_outside_hours ?? true,
            'welcome_menu_cooldown_hours' => $config->welcome_menu_cooldown_hours ?? WbaWorkingHours::DEFAULT_COOLDOWN_HOURS,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Layout\Section::make(__('wba-filament::working_hours.sections.general'))
                    ->schema([
                        FormInputs\Toggle::make('is_enabled')
                            ->label(__('wba-filament::working_hours.fields.is_enabled'))
                            ->helperText(__('wba-filament::working_hours.fields.is_enabled_help'))
                            ->default(true)
                            ->live(),

                        FormInputs\Select::make('timezone')
                            ->label(__('wba-filament::working_hours.fields.timezone'))
                            ->options($this->getTimezoneOptions())
                            ->searchable()
                            ->default('Asia/Riyadh'),

                        FormInputs\Toggle::make('skip_welcome_outside_hours')
                            ->label(__('wba-filament::working_hours.fields.skip_welcome_outside_hours'))
                            ->helperText(__('wba-filament::working_hours.fields.skip_welcome_outside_hours_help'))
                            ->default(true),

                        FormInputs\TextInput::make('welcome_menu_cooldown_hours')
                            ->label(__('wba-filament::working_hours.fields.welcome_menu_cooldown_hours'))
                            ->helperText(__('wba-filament::working_hours.fields.welcome_menu_cooldown_hours_help'))
                            ->numeric()
                            ->required()
                            ->minValue(0)
                            ->maxValue(168)
                            ->default(WbaWorkingHours::DEFAULT_COOLDOWN_HOURS)
                            ->suffix(__('wba-filament::working_hours.fields.hours')),
                    ])->columns(2),

                Layout\Section::make(__('wba-filament::working_hours.sections.schedule'))
                    ->description(__('wba-filament::working_hours.sections.schedule_description'))
                    ->schema($this->getScheduleFields()),

                Layout\Section::make(__('wba-filament::working_hours.sections.out_of_hours'))
                    ->schema([
                        FormInputs\Toggle::make('send_out_of_hours_message')
                            ->label(__('wba-filament::working_hours.fields.send_out_of_hours_message'))
                            ->helperText(__('wba-filament::working_hours.fields.send_out_of_hours_message_help'))
                            ->default(false)
                            ->live(),

                        FormInputs\Textarea::make('out_of_hours_message')
                            ->label(__('wba-filament::working_hours.fields.out_of_hours_message'))
                            ->placeholder(__('wba-filament::working_hours.fields.out_of_hours_message_placeholder'))
                            ->rows(3)
                            ->visible(fn ($get) => $get('send_out_of_hours_message')),
                    ]),
            ])
            ->statePath('data');
    }

    protected function getScheduleFields(): array
    {
        $fields = [];

        foreach (WbaWorkingHours::DAY_ORDER as $day) {
            $fields[] = Layout\Grid::make(3)->schema([
                FormInputs\Toggle::make("schedule.{$day}.enabled")
                    ->label(__("wba-filament::working_hours.days.{$day}"))
                    ->default($day !== 'friday' && $day !== 'saturday')
                    ->live(),

                FormInputs\TimePicker::make("schedule.{$day}.start")
                    ->label(__('wba-filament::working_hours.fields.start_time'))
                    ->seconds(false)
                    ->default('08:00')
                    ->visible(fn ($get) => $get("schedule.{$day}.enabled")),

                FormInputs\TimePicker::make("schedule.{$day}.end")
                    ->label(__('wba-filament::working_hours.fields.end_time'))
                    ->seconds(false)
                    ->default('17:00')
                    ->visible(fn ($get) => $get("schedule.{$day}.enabled")),
            ]);
        }

        return $fields;
    }

    protected function getTimezoneOptions(): array
    {
        $timezones = DateTimeZone::listIdentifiers();
        $options = [];

        // Group by region
        $priorityTimezones = [
            'Asia/Riyadh' => '(GMT+03:00) الرياض',
            'Asia/Dubai' => '(GMT+04:00) دبي',
            'Asia/Kuwait' => '(GMT+03:00) الكويت',
            'Africa/Cairo' => '(GMT+02:00) القاهرة',
            'Asia/Amman' => '(GMT+03:00) عمّان',
            'Asia/Beirut' => '(GMT+02:00) بيروت',
        ];

        // Add priority timezones first
        foreach ($priorityTimezones as $tz => $label) {
            $options[$tz] = $label;
        }

        // Add separator
        $options['---'] = '──────────────';

        // Add all timezones
        foreach ($timezones as $tz) {
            if (! isset($options[$tz])) {
                $options[$tz] = $tz;
            }
        }

        return $options;
    }

    protected function getFormActions(): array
    {
        return [
            Action::make('save')
                ->label(__('wba-filament::working_hours.actions.save'))
                ->submit('save'),
        ];
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $config = WbaWorkingHours::getActive() ?? new WbaWorkingHours;

        $config->fill([
            'name' => 'default',
            'is_enabled' => $data['is_enabled'],
            'timezone' => $data['timezone'],
            'schedule' => $data['schedule'],
            'send_out_of_hours_message' => $data['send_out_of_hours_message'],
            'out_of_hours_message' => $data['out_of_hours_message'] ?? null,
            'skip_welcome_outside_hours' => $data['skip_welcome_outside_hours'],
            'welcome_menu_cooldown_hours' => $data['welcome_menu_cooldown_hours'] ?? WbaWorkingHours::DEFAULT_COOLDOWN_HOURS,
        ]);

        $config->save();

        Notification::make()
            ->title(__('wba-filament::working_hours.notifications.saved'))
            ->success()
            ->send();
    }
}
