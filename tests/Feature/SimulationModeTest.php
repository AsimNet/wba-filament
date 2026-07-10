<?php

namespace Asimnet\WbaFilament\Tests\Feature;

use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Services\MetaApiClient;
use Asimnet\WbaFilament\Tests\TestCase;

class SimulationModeTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('wba.simulate', true);
        $app['config']->set('wba.business_account_id', null);
        $app['config']->set('wba.phone_number_id', null);
        $app['config']->set('wba.access_token', null);
        $app['config']->set('wba.tenant.credentials_resolver', null);
        $app['config']->set('wba.tenant.settings_class', null);
    }

    public function test_client_is_configured_without_credentials(): void
    {
        $this->assertTrue(app(MetaApiClient::class)->isConfigured());
    }

    public function test_sending_returns_a_simulated_wamid_without_real_http(): void
    {
        $response = app(MetaApiClient::class)->sendTextMessage('966500000001', 'Hello from the test suite');

        $this->assertIsArray($response);
        $this->assertStringStartsWith('wamid.SIM', $response['messages'][0]['id']);
    }

    public function test_template_sync_returns_sample_templates(): void
    {
        $templates = app(MetaApiClient::class)->getApprovedTemplates();

        $this->assertNotEmpty($templates);
        $this->assertSame('order_confirmation', $templates[0]['name']);
        $this->assertSame('APPROVED', $templates[0]['status']);
    }

    public function test_template_sync_persists_templates_with_all_synced_columns(): void
    {
        \Asimnet\WbaFilament\Facades\Wba::syncTemplates();

        $template = \Asimnet\WbaFilament\Models\WbaTemplate::query()
            ->where('meta_template_name', 'order_confirmation')
            ->first();

        $this->assertNotNull($template);
        $this->assertSame('sim_1001', $template->meta_template_id);
        $this->assertSame('GREEN', $template->quality_score);
        $this->assertNotNull($template->quality_score_updated_at);
    }

    public function test_simulate_activity_command_creates_incoming_conversations_and_english_replies(): void
    {
        $this->artisan('wba:simulate-activity', ['--messages' => 3])->assertSuccessful();

        $this->assertSame(
            3,
            WbaConversation::query()->where('direction', 'incoming')->count(),
        );

        $replies = WbaConversation::query()->where('direction', 'outgoing')->get();
        $this->assertCount(1, $replies); // every second incoming chat gets an agent reply
        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $replies->first()->body, 'agent replies are English, not Arabic');
    }

    public function test_simulate_activity_command_refuses_when_simulation_is_disabled(): void
    {
        config()->set('wba.simulate', false);

        $this->artisan('wba:simulate-activity')->assertFailed();

        $this->assertSame(0, WbaConversation::query()->count());
    }
}
