<?php

namespace Asimnet\WbaFilament\Tests\Unit\Services;

use Asimnet\WbaFilament\Enums\ParameterFormat;
use Asimnet\WbaFilament\Models\WbaTemplate;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Services\TemplateSyncService;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\Cache;

class TemplateSyncServiceTest extends TestCase
{
    protected MetaApiClient $apiClient;

    protected TemplateSyncService $syncService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->apiClient = $this->createMock(MetaApiClient::class);
        $this->syncService = new TemplateSyncService($this->apiClient);
    }

    public function test_sync_from_meta_creates_templates(): void
    {
        $this->apiClient->method('getApprovedTemplates')
            ->willReturn([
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
            ]);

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

        $this->apiClient->method('getApprovedTemplates')
            ->willReturn([
                [
                    'name' => 'welcome_message',
                    'language' => 'ar',
                    'status' => 'APPROVED',
                    'category' => 'MARKETING',
                    'components' => [],
                ],
            ]);

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'welcome_message')->first();
        $this->assertEquals('APPROVED', $template->status);
    }

    public function test_sync_from_meta_extracts_positional_parameters(): void
    {
        $this->apiClient->method('getApprovedTemplates')
            ->willReturn([
                [
                    'name' => 'test_template',
                    'language' => 'ar',
                    'status' => 'APPROVED',
                    'components' => [
                        ['type' => 'BODY', 'text' => 'Hello {{1}}, your code is {{2}}'],
                    ],
                ],
            ]);

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'test_template')->first();

        $this->assertCount(2, $template->parameters);
        $this->assertEquals('POSITIONAL', $template->parameters[0]['format']);
        $this->assertEquals(1, $template->parameters[0]['position']);
    }

    public function test_sync_from_meta_extracts_named_parameters(): void
    {
        $this->apiClient->method('getApprovedTemplates')
            ->willReturn([
                [
                    'name' => 'test_template',
                    'language' => 'ar',
                    'status' => 'APPROVED',
                    'components' => [
                        ['type' => 'BODY', 'text' => 'Hello {{name}}, your order {{order_id}} is ready'],
                    ],
                ],
            ]);

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'test_template')->first();

        $this->assertCount(2, $template->parameters);
        $this->assertEquals('NAMED', $template->parameters[0]['format']);
        $this->assertEquals('name', $template->parameters[0]['name']);
    }

    public function test_sync_from_meta_determines_parameter_format(): void
    {
        $this->apiClient->method('getApprovedTemplates')
            ->willReturn([
                [
                    'name' => 'named_template',
                    'language' => 'ar',
                    'status' => 'APPROVED',
                    'components' => [
                        ['type' => 'BODY', 'text' => 'Hello {{customer_name}}'],
                    ],
                ],
            ]);

        $this->syncService->syncFromMeta();

        $template = WbaTemplate::where('meta_template_name', 'named_template')->first();

        $this->assertEquals(ParameterFormat::Named, $template->parameter_format);
    }

    public function test_sync_from_meta_returns_zero_when_no_templates(): void
    {
        $this->apiClient->method('getApprovedTemplates')
            ->willReturn([]);

        $synced = $this->syncService->syncFromMeta();

        $this->assertEquals(0, $synced);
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
