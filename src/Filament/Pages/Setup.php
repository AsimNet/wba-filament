<?php

namespace Asimnet\WbaFilament\Filament\Pages;

use Asimnet\WbaFilament\Enums\MessageStatus;
use Asimnet\WbaFilament\Jobs\SendWbaMessage;
use Asimnet\WbaFilament\Models\WbaMessage;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\SetupCheckService;
use Asimnet\WbaFilament\Support\WbaAuthorization;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Forms\Components as FormInputs;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class Setup extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-wrench-screwdriver';

    protected string $view = 'wba-filament::filament.pages.setup';

    /**
     * Results of the last checks run (cached briefly, run on demand).
     *
     * @var array<string, mixed>|null
     */
    public ?array $checks = null;

    public bool $isRunningChecks = false;

    /**
     * A freshly generated webhook verify token, shown for the user to copy
     * into their .env file. Never written to disk by the plugin.
     */
    public ?string $generatedToken = null;

    /**
     * Test message form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $testData = [];

    public static function shouldRegisterNavigation(): bool
    {
        return WbaPlugin::get()->isAuthorized()
            && WbaAuthorization::canAccessSetup();
    }

    public static function canAccess(): bool
    {
        return WbaPlugin::get()->isAuthorized()
            && WbaAuthorization::canAccessSetup()
            && parent::canAccess();
    }

    public static function getNavigationGroup(): ?string
    {
        return WbaPlugin::get()->getNavigationGroup();
    }

    public static function getNavigationSort(): ?int
    {
        return WbaPlugin::get()->getNavigationSort() + 10;
    }

    public static function getNavigationLabel(): string
    {
        return __('wba-filament::setup.navigation_label');
    }

    public function getTitle(): string
    {
        return __('wba-filament::setup.title');
    }

    public function mount(): void
    {
        // Show briefly-cached results if available, but never run the
        // (potentially slow) live checks during page load.
        $this->checks = app(SetupCheckService::class)->cached();

        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                FormInputs\TextInput::make('phone')
                    ->label(__('wba-filament::setup.test.phone'))
                    ->tel()
                    ->required()
                    ->placeholder(__('wba-filament::setup.test.phone_placeholder'))
                    ->helperText(__('wba-filament::setup.test.phone_help')),

                FormInputs\Select::make('template_id')
                    ->label(__('wba-filament::setup.test.template'))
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
                    ->helperText(__('wba-filament::setup.test.template_help')),
            ])
            ->statePath('testData');
    }

    /**
     * Run all connection checks on demand.
     */
    public function runChecks(): void
    {
        $this->isRunningChecks = true;

        try {
            $this->checks = app(SetupCheckService::class)->run();
        } finally {
            $this->isRunningChecks = false;
        }
    }

    /**
     * Generate a random webhook verify token for the user to copy into .env.
     * The plugin never writes to the .env file itself.
     */
    public function generateVerifyToken(): void
    {
        $this->generatedToken = Str::random(48);
    }

    /**
     * Dispatch a test template message through the normal send pipeline.
     */
    public function sendTestMessage(): void
    {
        $data = $this->form->getState();

        $phone = $this->formatPhone($data['phone'] ?? '');

        if (empty($phone)) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::setup.test.invalid_phone'))
                ->send();

            return;
        }

        $template = WbaTemplate::find($data['template_id'] ?? null);

        if (! $template) {
            Notification::make()
                ->danger()
                ->title(__('wba-filament::setup.test.template_not_found'))
                ->send();

            return;
        }

        $message = WbaMessage::create([
            'template_id' => $template->id,
            'recipient_phone' => $phone,
            'parameters' => collect($template->parameters ?? [])
                ->map(fn (array $param) => $param['default_value'] ?? $param['placeholder'] ?? '-')
                ->values()
                ->all(),
            'status' => MessageStatus::Pending,
            'cancellable_until' => WbaMessage::calculateCancellableUntil(),
        ]);

        SendWbaMessage::dispatch($message);

        Notification::make()
            ->success()
            ->title(__('wba-filament::setup.test.sent'))
            ->body(__('wba-filament::setup.test.sent_body', ['id' => $message->id]))
            ->send();

        $this->form->fill();
    }

    public function isSimulated(): bool
    {
        return (bool) config('wba.simulate', false);
    }

    public function getWebhookUrlProperty(): ?string
    {
        return app(SetupCheckService::class)->webhookUrl();
    }

    public function getHasApprovedTemplatesProperty(): bool
    {
        return WbaTemplate::active()->approved()->exists();
    }

    protected function formatPhone(string $phone): string
    {
        $phone = preg_replace('/[^0-9+]/', '', $phone) ?? '';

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

        return ltrim($phone, '+');
    }
}
