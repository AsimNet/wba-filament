<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Services\WbaProviderManager;
use Asimnet\WbaFilament\Tests\Fixtures\FakeProviderClient;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Cache;

class TemplateSyncServiceTest extends TestCase
{
    protected FakeProviderClient $provider;

    protected WbaProviderManager $providerManager;

    protected TemplateSyncService $syncService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = new FakeProviderClient;

        // A real manager whose driver/forConnection resolution is short-circuited
        // to return the in-memory fake provider, so the sync service never makes
        // HTTP calls and tests fully control the returned template list.
        $this->providerManager = \Mockery::mock(WbaProviderManager::class)->makePartial();
        $this->providerManager->shouldReceive('driver')->andReturn($this->provider);
        $this->providerManager->shouldReceive('forConnection')->andReturn($this->provider);
        $this->providerManager->shouldReceive('defaultProviderName')->andReturn('meta');

        $this->syncService = new TemplateSyncService($this->providerManager);
    }

    protected function fakeConnection(string $provider = 'meta'): WbaConnection
    {
        return WbaConnection::query()->create([
            'name' => 'Test '.$provider,
            'provider' => $provider,
            'is_active' => true,
            'is_default' => true,
        ]);
    }

    public function test_sync_from_meta_creates_templates(): void
    {
        $this->provider->templates = [
            [
                'name' => 'welcome_message',
                'language' => 'ar',
                'status' => 'APPROVED',
                'category' => 'MARKETING',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Welcome {{1}}!'],
                ],
            ],
            [
                'name' => 'order_update',
                'language' => 'ar',
                'status' => 'APPROVED',
                'category' => 'UTILITY',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Order {{1}} status: {{2}}'],
                ],
            ],
        ];

        $synced = $this->syncService->syncFromMeta();

        $this->assertEquals(2, $synced);
        $this->assertDatabaseHas('wba_templates', ['meta_template_name' => 'welcome_message']);
        $this->assertDatabaseHas('wba_templates', ['meta_template_name' => 'order_update']);
    }

    public function test_sync_from_meta_updates_existing_templates(): void
    {
        WbaTemplate::create([
            'name' => 'welcome_message',
            'meta_template_name' => 'welcome_message',
            'language' => 'ar',
            'status' => 'PENDING',
            'is_active' => true,
        ]);

        $this->provider->templates = [
            [
                'name' => 'welcome_message',
                'language' => 'ar',
                'status' => 'APPROVED',
                'category' => 'MARKETING',
                'components' => [],
            ],
        ];

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'welcome_message')->first();
        $this->assertEquals('APPROVED', $template->status);
    }

    public function test_sync_from_meta_extracts_positional_parameters(): void
    {
        $this->provider->templates = [
            [
                'name' => 'test_template',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Hello {{1}}, your code is {{2}}'],
                ],
            ],
        ];

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'test_template')->first();

        $this->assertCount(2, $template->parameters);
        $this->assertEquals('POSITIONAL', $template->parameters[0]['format']);
        $this->assertEquals(1, $template->parameters[0]['position']);
    }

    public function test_sync_from_meta_extracts_named_parameters(): void
    {
        $this->provider->templates = [
            [
                'name' => 'test_template',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Hello {{name}}, your order {{order_id}} is ready'],
                ],
            ],
        ];

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'test_template')->first();

        $this->assertCount(2, $template->parameters);
        $this->assertEquals('NAMED', $template->parameters[0]['format']);
        $this->assertEquals('name', $template->parameters[0]['name']);
    }

    public function test_sync_from_meta_determines_parameter_format(): void
    {
        $this->provider->templates = [
            [
                'name' => 'named_template',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Hello {{customer_name}}'],
                ],
            ],
        ];

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'named_template')->first();

        $this->assertEquals(ParameterFormat::Named, $template->parameter_format);
    }

    public function test_sync_from_meta_returns_zero_when_no_templates(): void
    {
        $this->provider->templates = [];

        $synced = $this->syncService->syncFromMeta();

        $this->assertEquals(0, $synced);
    }

    public function test_sync_for_connection_returns_count_and_creates_templates(): void
    {
        $this->provider->templates = [
            [
                'name' => 'welcome_message',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Welcome {{1}}!'],
                ],
            ],
        ];

        $synced = $this->syncService->syncFor($this->fakeConnection());

        $this->assertEquals(1, $synced);
        $this->assertDatabaseHas('wba_templates', ['meta_template_name' => 'welcome_message']);
    }

    public function test_new_sync_derives_variable_map_for_meta_positional(): void
    {
        $this->provider->templates = [
            [
                'name' => 'otp_template',
                'language' => 'ar',
                'status' => 'APPROVED',
                'components' => [
                    ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hi {{1}}'],
                    ['type' => 'BODY', 'text' => 'Your code is {{2}} and order is {{3}}'],
                ],
            ],
        ];

        $this->syncService->syncFor($this->fakeConnection());

        $map = WbaTemplate::where('meta_template_name', 'otp_template')->first()->variable_map;

        // Numeric placeholder keys come back as ints after the JSON array cast.
        $this->assertSame([1, 2, 3], array_keys($map));
        $this->assertSame('header', $map[1]['source']);
        $this->assertSame('body', $map[2]['source']);
        $this->assertNull($map[1]['name']);
        $this->assertNull($map[2]['sample']);
    }

    public function test_new_sync_derives_variable_map_from_faal_params(): void
    {
        $this->provider->templates = [
            [
                'name' => 'faal_otp',
                'language' => 'ar',
                'status' => 'APPROVED',
                'namespace' => 'ns_123',
                'components' => [
                    ['type' => 'BODY', 'text' => 'Your verification code'],
                ],
                'params' => [
                    ['label' => 'CODE'],
                ],
            ],
        ];

        $this->syncService->syncFor($this->fakeConnection('faal'));

        $map = WbaTemplate::where('meta_template_name', 'faal_otp')->first()->variable_map;

        $this->assertArrayHasKey('CODE', $map);
        $this->assertSame('body', $map['CODE']['source']);
        $this->assertNull($map['CODE']['name']);
    }

    public function test_resync_with_identical_content_preserves_named_variables_byte_for_byte(): void
    {
        $template = [
            'name' => 'welcome_message',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'BODY', 'text' => 'Welcome {{1}}, your code is {{2}}'],
            ],
        ];

        $this->provider->templates = [$template];
        $connection = $this->fakeConnection();

        // First sync derives a fresh map.
        $this->syncService->syncFor($connection);

        // Admin names the variables and sets samples.
        $record = WbaTemplate::where('meta_template_name', 'welcome_message')->first();
        $record->update([
            'variable_map' => [
                '1' => ['name' => 'First Name', 'sample' => 'Asim', 'source' => 'body'],
                '2' => ['name' => 'OTP Code', 'sample' => '1436', 'source' => 'body'],
            ],
        ]);
        $namedMap = $record->fresh()->variable_map;
        $hashBefore = $record->fresh()->content_hash;

        // Re-sync with IDENTICAL content.
        $this->syncService->syncFor($connection);

        $after = WbaTemplate::where('meta_template_name', 'welcome_message')->first();

        $this->assertSame($namedMap, $after->variable_map, 'variable_map must be preserved byte-for-byte on unchanged re-sync');
        $this->assertSame('First Name', $after->variable_map['1']['name']);
        $this->assertSame('1436', $after->variable_map['2']['sample']);
        $this->assertSame($hashBefore, $after->content_hash);
    }

    public function test_resync_preserves_named_variables_even_when_components_reordered(): void
    {
        $connection = $this->fakeConnection();

        $this->provider->templates = [[
            'name' => 'reordered',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hi {{1}}'],
                ['type' => 'BODY', 'text' => 'Body {{2}}'],
                ['type' => 'FOOTER', 'text' => 'Thanks'],
            ],
        ]];
        $this->syncService->syncFor($connection);

        $record = WbaTemplate::where('meta_template_name', 'reordered')->first();
        $record->update([
            'variable_map' => [
                '1' => ['name' => 'Name', 'sample' => 'A', 'source' => 'header'],
                '2' => ['name' => 'Body Var', 'sample' => 'B', 'source' => 'body'],
            ],
        ]);
        $namedMap = $record->fresh()->variable_map;

        // Same components, different ORDER -> canonicalization makes the hash equal.
        $this->provider->templates = [[
            'name' => 'reordered',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'FOOTER', 'text' => 'Thanks'],
                ['type' => 'BODY', 'text' => 'Body {{2}}'],
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'Hi {{1}}'],
            ],
        ]];
        $this->syncService->syncFor($connection);

        $after = WbaTemplate::where('meta_template_name', 'reordered')->first();

        $this->assertSame($namedMap, $after->variable_map, 'reordered-but-identical components must preserve the named map');
    }

    public function test_resync_with_changed_content_merges_surviving_names_drops_removed_and_adds_new(): void
    {
        $connection = $this->fakeConnection();

        // Original: {{1}} and {{2}}
        $this->provider->templates = [[
            'name' => 'changing',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, code {{2}}'],
            ],
        ]];
        $this->syncService->syncFor($connection);

        $record = WbaTemplate::where('meta_template_name', 'changing')->first();
        $record->update([
            'variable_map' => [
                '1' => ['name' => 'First Name', 'sample' => 'Asim', 'source' => 'body'],
                '2' => ['name' => 'OTP Code', 'sample' => '1436', 'source' => 'body'],
            ],
        ]);
        $hashBefore = $record->fresh()->content_hash;

        // Changed: drop {{2}}, keep {{1}}, add {{3}}
        $this->provider->templates = [[
            'name' => 'changing',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'BODY', 'text' => 'Hello {{1}}, your ref {{3}}'],
            ],
        ]];
        $this->syncService->syncFor($connection);

        $after = WbaTemplate::where('meta_template_name', 'changing')->first();
        $map = $after->variable_map;

        // Surviving placeholder keeps its name + sample.
        $this->assertSame('First Name', $map['1']['name']);
        $this->assertSame('Asim', $map['1']['sample']);

        // Removed placeholder is dropped.
        $this->assertArrayNotHasKey('2', $map);

        // New placeholder is added with null name.
        $this->assertArrayHasKey('3', $map);
        $this->assertNull($map['3']['name']);

        // Content actually changed -> hash differs.
        $this->assertNotSame($hashBefore, $after->content_hash);
    }

    public function test_content_hash_is_equal_for_reordered_components_and_differs_on_real_change(): void
    {
        $connection = $this->fakeConnection();

        $this->provider->templates = [[
            'name' => 'hash_a',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'H {{1}}'],
                ['type' => 'BODY', 'text' => 'B {{2}}'],
            ],
        ]];
        $this->syncService->syncFor($connection);
        $hashOriginal = WbaTemplate::where('meta_template_name', 'hash_a')->first()->content_hash;

        // Reordered + key-order-shuffled components -> equal hash.
        $this->provider->templates = [[
            'name' => 'hash_a',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['text' => 'B {{2}}', 'type' => 'BODY'],
                ['text' => 'H {{1}}', 'format' => 'TEXT', 'type' => 'HEADER'],
            ],
        ]];
        $this->syncService->syncFor($connection);
        $hashReordered = WbaTemplate::where('meta_template_name', 'hash_a')->first()->content_hash;

        $this->assertSame($hashOriginal, $hashReordered);

        // A real text change -> different hash.
        $this->provider->templates = [[
            'name' => 'hash_a',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [
                ['type' => 'HEADER', 'format' => 'TEXT', 'text' => 'H {{1}}'],
                ['type' => 'BODY', 'text' => 'B {{2}} changed'],
            ],
        ]];
        $this->syncService->syncFor($connection);
        $hashChanged = WbaTemplate::where('meta_template_name', 'hash_a')->first()->content_hash;

        $this->assertNotSame($hashOriginal, $hashChanged);
    }

    public function test_content_hash_differs_when_faal_params_change(): void
    {
        $connection = $this->fakeConnection('faal');

        $this->provider->templates = [[
            'name' => 'faal_hash',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [['type' => 'BODY', 'text' => 'Body']],
            'params' => [['label' => 'CODE']],
        ]];
        $this->syncService->syncFor($connection);
        $hashBefore = WbaTemplate::where('meta_template_name', 'faal_hash')->first()->content_hash;

        $this->provider->templates = [[
            'name' => 'faal_hash',
            'language' => 'ar',
            'status' => 'APPROVED',
            'components' => [['type' => 'BODY', 'text' => 'Body']],
            'params' => [['label' => 'CODE'], ['label' => 'NAME']],
        ]];
        $this->syncService->syncFor($connection);
        $hashAfter = WbaTemplate::where('meta_template_name', 'faal_hash')->first()->content_hash;

        $this->assertNotSame($hashBefore, $hashAfter);
    }

    public function test_get_template_options_returns_active_approved_templates(): void
    {
        WbaTemplate::create([
            'name' => 'Active Template',
            'meta_template_name' => 'active_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        WbaTemplate::create([
            'name' => 'Inactive Template',
            'meta_template_name' => 'inactive_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => false,
        ]);

        WbaTemplate::create([
            'name' => 'Pending Template',
            'meta_template_name' => 'pending_template',
            'language' => 'ar',
            'status' => 'PENDING',
            'is_active' => true,
        ]);

        config(['wba.cache.enabled' => false]);

        $options = $this->syncService->getTemplateOptions();

        $this->assertCount(1, $options);
        $this->assertStringContainsString('Active Template', array_values($options)[0]);
    }

    public function test_get_template_options_caches_results(): void
    {
        WbaTemplate::create([
            'name' => 'Test Template',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        config(['wba.cache.enabled' => true]);
        config(['wba.cache.ttl' => 3600]);

        Cache::shouldReceive('remember')
            ->once()
            ->andReturn(['1' => 'Test Template (ar)']);

        $options = $this->syncService->getTemplateOptions();

        $this->assertCount(1, $options);
    }

    public function test_clear_cache_forgets_cache_key(): void
    {
        Cache::shouldReceive('forget')
            ->once()
            ->with(\Mockery::pattern('/template_options/'));

        $this->syncService->clearCache();
    }

    public function test_get_template_by_meta_name_returns_template(): void
    {
        WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        $template = $this->syncService->getTemplateByMetaName('test_template', 'ar');

        $this->assertNotNull($template);
        $this->assertEquals('test_template', $template->meta_template_name);
    }

    public function test_get_template_by_meta_name_returns_null_when_not_found(): void
    {
        $template = $this->syncService->getTemplateByMetaName('nonexistent', 'ar');

        $this->assertNull($template);
    }

    public function test_validate_template_returns_true_for_usable_template(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => true,
        ]);

        $this->assertTrue($this->syncService->validateTemplate($template->id));
    }

    public function test_validate_template_returns_false_for_inactive_template(): void
    {
        $template = WbaTemplate::create([
            'name' => 'Test',
            'meta_template_name' => 'test_template',
            'language' => 'ar',
            'status' => 'APPROVED',
            'is_active' => false,
        ]);

        $this->assertFalse($this->syncService->validateTemplate($template->id));
    }

    public function test_validate_template_returns_false_for_nonexistent_template(): void
    {
        $this->assertFalse($this->syncService->validateTemplate(99999));
    }
}
