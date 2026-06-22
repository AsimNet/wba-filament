<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Filament\Resources\ConnectionResource;
use Asimnet\WbaFilament\Filament\Resources\ConnectionResource\Pages\CreateConnection;
use Asimnet\WbaFilament\Filament\Resources\ConnectionResource\Pages\EditConnection;
use Asimnet\WbaFilament\Filament\Resources\ConnectionResource\Pages\ListConnections;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

/**
 * Covers the ConnectionResource at two levels: the resource's configuration and
 * gating, and real rendering of its Livewire pages under Filament v5 + Livewire
 * v4 (the package is now aligned to those versions, so pages render through
 * `Livewire::test()` exactly as the host app does).
 */
class ConnectionResourceTest extends FilamentTestCase
{
    public function test_resource_resolves_overridable_model(): void
    {
        $this->assertSame(WbaConnection::class, ConnectionResource::getModel());

        config(['wba.models.connection' => WbaConnection::class]);
        $this->assertSame(WbaConnection::class, ConnectionResource::getModel());
    }

    public function test_resource_is_gated_by_manage_connections_ability(): void
    {
        config(['wba.authorization.manage_connections' => fn () => true]);
        $this->assertTrue(ConnectionResource::canAccess());
        $this->assertTrue(ConnectionResource::shouldRegisterNavigation());

        config(['wba.authorization.manage_connections' => fn () => false]);
        $this->assertFalse(ConnectionResource::canAccess());
        $this->assertFalse(ConnectionResource::shouldRegisterNavigation());
    }

    public function test_resource_exposes_create_and_edit_pages(): void
    {
        $pages = array_keys(ConnectionResource::getPages());

        $this->assertContains('index', $pages);
        $this->assertContains('create', $pages);
        $this->assertContains('edit', $pages);
    }

    public function test_plugin_registers_resource_on_the_panel(): void
    {
        $panel = Filament::getPanel('testing');

        $this->assertContains(ConnectionResource::class, $panel->getResources());
        $this->assertSame('http://localhost/testing/connections', ConnectionResource::getUrl('index'));
    }

    public function test_list_page_renders_with_records(): void
    {
        $connections = collect([
            ['name' => 'Official Meta', 'provider' => 'meta'],
            ['name' => 'Faal Sandbox', 'provider' => 'faal'],
        ])->map(fn (array $attributes) => WbaConnection::query()->create($attributes));

        Livewire::test(ListConnections::class)
            ->assertOk()
            ->assertCanSeeTableRecords($connections)
            ->assertSee('Official Meta')
            ->assertSee('Faal Sandbox');
    }

    public function test_create_page_renders_its_form(): void
    {
        Livewire::test(CreateConnection::class)
            ->assertOk()
            ->assertFormExists()
            ->assertFormFieldExists('name')
            ->assertFormFieldExists('provider')
            ->assertFormFieldExists('credentials.access_token');
    }

    public function test_create_form_persists_a_connection_with_encrypted_credentials(): void
    {
        Livewire::test(CreateConnection::class)
            ->fillForm([
                'name' => 'Created via form',
                'provider' => 'meta',
                'is_active' => true,
                'is_default' => true,
                'credentials.access_token' => 'secret-token',
                'credentials.phone_number_id' => '111222',
                'credentials.business_account_id' => '333444',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $connection = WbaConnection::query()->where('name', 'Created via form')->firstOrFail();

        $this->assertSame('meta', $connection->provider);
        $this->assertSame('secret-token', $connection->credential('access_token'));

        $raw = \DB::table('wba_connections')->where('id', $connection->id)->value('credentials');
        $this->assertStringNotContainsString('secret-token', (string) $raw);
    }

    public function test_create_form_requires_a_name(): void
    {
        Livewire::test(CreateConnection::class)
            ->fillForm([
                'name' => null,
                'provider' => 'meta',
                'credentials.access_token' => 'tok',
                'credentials.phone_number_id' => 'pn',
                'credentials.business_account_id' => 'ba',
            ])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required']);
    }

    public function test_edit_page_renders_and_fills_from_the_record(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Editable',
            'provider' => 'meta',
            'credentials' => [
                'access_token' => 'orig-token',
                'phone_number_id' => 'pn',
                'business_account_id' => 'ba',
            ],
        ]);

        Livewire::test(EditConnection::class, ['record' => $connection->getRouteKey()])
            ->assertOk()
            ->assertFormSet([
                'name' => 'Editable',
                'provider' => 'meta',
            ]);
    }

    public function test_creating_a_connection_persists_encrypted_credentials(): void
    {
        // Mirrors the data a CreateConnection form submits; the encrypted:array
        // cast is the load-bearing behaviour for credential storage.
        $connection = WbaConnection::query()->create([
            'name' => 'Official account',
            'provider' => 'meta',
            'is_active' => true,
            'is_default' => true,
            'credentials' => [
                'access_token' => 'secret-token',
                'phone_number_id' => '111222',
                'business_account_id' => '333444',
            ],
        ]);

        $this->assertSame('secret-token', $connection->fresh()->credential('access_token'));

        $raw = \DB::table('wba_connections')->where('id', $connection->id)->value('credentials');
        $this->assertStringNotContainsString('secret-token', (string) $raw);
    }

    public function test_set_default_action_behaviour_promotes_and_demotes(): void
    {
        $current = WbaConnection::query()->create([
            'name' => 'Current default',
            'provider' => 'meta',
            'is_default' => true,
        ]);

        $target = WbaConnection::query()->create([
            'name' => 'Target',
            'provider' => 'faal',
            'is_default' => false,
        ]);

        // Exactly what the row action's closure performs.
        $target->makeDefault();

        $this->assertTrue($target->fresh()->is_default);
        $this->assertFalse($current->fresh()->is_default);
    }

    public function test_set_default_table_action_promotes_the_record(): void
    {
        $current = WbaConnection::query()->create([
            'name' => 'Current default',
            'provider' => 'meta',
            'is_default' => true,
        ]);

        $target = WbaConnection::query()->create([
            'name' => 'Target',
            'provider' => 'faal',
            'is_default' => false,
        ]);

        Livewire::test(ListConnections::class)
            ->callAction(TestAction::make('set_default')->table($target))
            ->assertNotified();

        $this->assertTrue($target->fresh()->is_default);
        $this->assertFalse($current->fresh()->is_default);
    }

    public function test_test_connection_table_action_notifies_on_success(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'ba', 'name' => 'Connected'], 200),
        ]);

        $connection = WbaConnection::query()->create([
            'name' => 'Meta',
            'provider' => 'meta',
            'credentials' => [
                'api_url' => 'https://graph.facebook.com/v24.0',
                'access_token' => 'token',
                'phone_number_id' => 'pn',
                'business_account_id' => 'ba',
            ],
        ]);

        Livewire::test(ListConnections::class)
            ->callAction(TestAction::make('test_connection')->table($connection))
            ->assertNotified();
    }

    public function test_test_connection_action_resolves_success_via_connection(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['id' => 'ba', 'name' => 'Connected'], 200),
        ]);

        $connection = WbaConnection::query()->create([
            'name' => 'Meta',
            'provider' => 'meta',
            'credentials' => [
                'api_url' => 'https://graph.facebook.com/v24.0',
                'access_token' => 'token',
                'phone_number_id' => 'pn',
                'business_account_id' => 'ba',
            ],
        ]);

        // The exact call the row action makes before notifying success.
        $result = app(WbaProviderManager::class)->forConnection($connection)->testConnection();

        $this->assertTrue($result['success']);

        // Building the success notification must not throw.
        $notification = Notification::make()
            ->success()
            ->title(__('wba-filament::connections.notifications.test_success'));

        $this->assertInstanceOf(Notification::class, $notification);
    }

    public function test_test_connection_action_resolves_failure_via_connection(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response(['error' => ['message' => 'Invalid token', 'code' => 190]], 401),
        ]);

        $connection = WbaConnection::query()->create([
            'name' => 'Bad meta',
            'provider' => 'meta',
            'credentials' => [
                'api_url' => 'https://graph.facebook.com/v24.0',
                'access_token' => 'bad',
                'phone_number_id' => 'pn',
                'business_account_id' => 'ba',
            ],
        ]);

        $result = app(WbaProviderManager::class)->forConnection($connection)->testConnection();

        $this->assertFalse($result['success']);

        $notification = Notification::make()
            ->danger()
            ->title(__('wba-filament::connections.notifications.test_failed'));

        $this->assertInstanceOf(Notification::class, $notification);
    }
}
