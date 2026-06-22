<?php

namespace Asimnet\WbaFilament\Tests;

use Asimnet\WbaFilament\Tests\Fixtures\TestPanelProvider;
use Asimnet\WbaFilament\Tests\Fixtures\TestUser;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\Livewire\Partials\DataStoreOverride;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Livewire\LivewireServiceProvider;
use Livewire\Mechanisms\DataStore;

/**
 * Base test case that boots the Filament provider chain and registers a test
 * panel with the WBA plugin. Renders real Filament v5 Livewire resource pages
 * via `Livewire::test()`; use it for resource page / form / table tests as well
 * as configuration and gating assertions.
 */
class FilamentTestCase extends TestCase
{
    protected string $testPanelId = 'testing';

    protected function setUp(): void
    {
        parent::setUp();

        $this->bindSharedLivewireDataStore();

        View::addNamespace('wba-filament-tests', __DIR__.'/Fixtures/views');

        Schema::create('users', function ($table): void {
            $table->id();
            $table->string('name')->nullable();
            $table->string('email')->nullable();
            $table->timestamps();
        });

        if (! Schema::hasTable('test_recipients')) {
            Schema::create('test_recipients', function ($table): void {
                $table->id();
                $table->string('name')->nullable();
                $table->string('phone')->nullable();
            });
        }

        $this->actingAs(TestUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.test',
        ]));

        // Outside an HTTP request Filament never runs the middleware that sets
        // the current panel, so component tests must select it explicitly.
        Filament::setCurrentPanel($this->testPanelId);
    }

    /**
     * Re-register Livewire's DataStore as a shared instance.
     *
     * Livewire binds its DataStore mechanism as a shared instance
     * (`app()->instance(...)`), but Filament's SupportServiceProvider overrides
     * it with a transient `app()->bind(DataStore::class, DataStoreOverride::class)`.
     * Under Testbench's provider ordering the transient binding wins, so
     * `store()->set()` and `store()->get()` operate on *different* WeakMaps and
     * a component's error bag is never persisted — which makes Livewire's
     * validation support throw `ViewErrorBag::put(null)` the moment any Filament
     * (or even plain) Livewire component renders. Binding a single shared
     * DataStoreOverride instance restores correct rendering.
     */
    protected function bindSharedLivewireDataStore(): void
    {
        $this->app->instance(DataStore::class, new DataStoreOverride);
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            BladeIconsServiceProvider::class,
            BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class,
            ActionsServiceProvider::class,
            FormsServiceProvider::class,
            InfolistsServiceProvider::class,
            TablesServiceProvider::class,
            NotificationsServiceProvider::class,
            SchemasServiceProvider::class,
            WidgetsServiceProvider::class,
            FilamentServiceProvider::class,
            ...parent::getPackageProviders($app),
            TestPanelProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('auth.providers.users.model', TestUser::class);
        $app['config']->set('session.driver', 'array');
        $app['config']->set('wba.logging.enabled', false);
        $app['config']->set('wba.tenant.enabled', false);
    }
}
