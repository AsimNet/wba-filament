<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages\EditWbaTemplate;
use Asimnet\WbaFilament\Filament\Resources\WbaTemplateResource\Pages\ListWbaTemplates;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Asimnet\WbaFilament\Tests\Fixtures\FakeProviderClient;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;

/**
 * Covers the P3 additions to WbaTemplateResource: the variable-naming UI on the
 * edit page (renders + persists `variable_map`) and the connection-aware
 * "Sync templates" header action (runs + notifies). The provider is faked via a
 * partial-mocked WbaProviderManager so no HTTP is performed.
 */
class WbaTemplateResourceTest extends FilamentTestCase
{
    protected function makeTemplate(array $variableMap = []): WbaTemplate
    {
        return WbaTemplate::query()->create([
            'name' => 'Welcome',
            'meta_template_name' => 'welcome_message',
            'language' => 'ar',
            'status' => 'APPROVED',
            'category' => 'UTILITY',
            'is_active' => true,
            'components' => [
                ['type' => 'BODY', 'text' => 'Welcome {{1}}, code {{2}}'],
            ],
            'variable_map' => $variableMap ?: [
                '1' => ['name' => null, 'sample' => null, 'source' => 'body'],
                '2' => ['name' => null, 'sample' => null, 'source' => 'body'],
            ],
            'content_hash' => 'hash-original',
        ]);
    }

    protected function fakeProviderManager(FakeProviderClient $provider): void
    {
        $manager = \Mockery::mock(WbaProviderManager::class)->makePartial();
        $manager->shouldReceive('forConnection')->andReturn($provider);
        $manager->shouldReceive('driver')->andReturn($provider);
        $manager->shouldReceive('defaultProviderName')->andReturn('meta');

        $this->app->instance(WbaProviderManager::class, $manager);
        $this->app->forgetInstance(TemplateSyncService::class);
    }

    public function test_resource_is_gated_by_manage_templates_ability(): void
    {
        config(['wba.authorization.manage_templates' => fn () => true]);
        $this->assertTrue(WbaTemplateResource::canAccess());

        config(['wba.authorization.manage_templates' => fn () => false]);
        $this->assertFalse(WbaTemplateResource::canAccess());
    }

    public function test_edit_page_renders_variable_naming_rows_from_variable_map(): void
    {
        $template = $this->makeTemplate([
            '1' => ['name' => 'First Name', 'sample' => 'Asim', 'source' => 'body'],
            '2' => ['name' => 'OTP Code', 'sample' => '1436', 'source' => 'body'],
        ]);

        $expectedRows = WbaTemplateResource::variableMapToRows($template->variable_map);

        $component = Livewire::test(EditWbaTemplate::class, ['record' => $template->getRouteKey()])
            ->assertOk()
            ->assertFormFieldExists('variable_map_rows');

        // Repeater items are keyed by a generated UUID in form state, so compare
        // the ordered row values rather than the keys.
        $rows = array_values($component->get('data.variable_map_rows'));

        $this->assertSame($expectedRows, $rows);
    }

    public function test_edit_page_persists_friendly_names_into_variable_map(): void
    {
        $template = $this->makeTemplate();

        $rows = WbaTemplateResource::variableMapToRows($template->variable_map);
        $rows[0]['name'] = 'First Name';
        $rows[0]['sample'] = 'Asim';
        $rows[1]['name'] = 'OTP Code';
        $rows[1]['sample'] = '1436';

        Livewire::test(EditWbaTemplate::class, ['record' => $template->getRouteKey()])
            ->fillForm(['variable_map_rows' => $rows])
            ->call('save')
            ->assertHasNoFormErrors();

        $map = $template->fresh()->variable_map;

        $this->assertSame('First Name', $map[1]['name']);
        $this->assertSame('Asim', $map[1]['sample']);
        $this->assertSame('OTP Code', $map[2]['name']);
        $this->assertSame('1436', $map[2]['sample']);
        $this->assertSame('body', $map[1]['source']);
    }

    public function test_rows_round_trip_preserves_placeholder_keys_and_source(): void
    {
        $map = [
            '1' => ['name' => 'A', 'sample' => 'x', 'source' => 'header'],
            'CODE' => ['name' => 'Code', 'sample' => null, 'source' => 'body'],
        ];

        $rows = WbaTemplateResource::variableMapToRows($map);
        $rebuilt = WbaTemplateResource::rowsToVariableMap($rows);

        $this->assertSame($map, $rebuilt);
    }

    public function test_sync_templates_action_runs_and_notifies_count(): void
    {
        $provider = new FakeProviderClient;
        $provider->templates = [
            [
                'name' => 'welcome_message',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [['type' => 'BODY', 'text' => 'Hi {{1}}']],
            ],
            [
                'name' => 'order_update',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [['type' => 'BODY', 'text' => 'Order {{1}}']],
            ],
        ];
        $this->fakeProviderManager($provider);

        $connection = WbaConnection::query()->create([
            'name' => 'Default',
            'provider' => 'meta',
            'is_active' => true,
            'is_default' => true,
        ]);

        Livewire::test(ListWbaTemplates::class)
            ->callAction(TestAction::make('sync_templates')->table(), ['connection_id' => $connection->getKey()])
            ->assertNotified();

        $this->assertDatabaseHas('wba_templates', ['meta_template_name' => 'welcome_message']);
        $this->assertDatabaseHas('wba_templates', ['meta_template_name' => 'order_update']);
    }

    public function test_sync_templates_action_defaults_to_the_default_connection(): void
    {
        $provider = new FakeProviderClient;
        $provider->templates = [
            [
                'name' => 'welcome_message',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [['type' => 'BODY', 'text' => 'Hi {{1}}']],
            ],
        ];
        $this->fakeProviderManager($provider);

        WbaConnection::query()->create([
            'name' => 'Default',
            'provider' => 'meta',
            'is_active' => true,
            'is_default' => true,
        ]);

        Livewire::test(ListWbaTemplates::class)
            ->callAction(TestAction::make('sync_templates')->table())
            ->assertNotified();

        $this->assertDatabaseHas('wba_templates', ['meta_template_name' => 'welcome_message']);
    }
}
