<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Contracts\ContactResolverContract;
use Asimnet\WbaFilament\Filament\Pages\ChatCenter;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Models\WbaConversation;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;

/**
 * P7: the Chat Center stays a Filament page but becomes connection-aware. These
 * tests prove the page renders + lists conversations, scopes the list per
 * connection, loads a selected thread, and — the key behaviour — sends replies
 * out through the CONVERSATION'S OWN connection (not the global default). They
 * also lock in real-time config gating and the plugin opt-out flag.
 */
class ChatCenterTest extends FilamentTestCase
{
    protected WbaConnection $connectionA;

    protected WbaConnection $connectionB;

    protected function setUp(): void
    {
        parent::setUp();

        // The Chat Center loads quick replies on mount; this table is supplied by
        // the host app in production, so create a minimal copy for the package
        // test environment (mirrors the other ad-hoc tables in FilamentTestCase).
        if (! Schema::hasTable('wba_quick_replies')) {
            Schema::create('wba_quick_replies', function ($table): void {
                $table->id();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('title')->nullable();
                $table->text('content')->nullable();
                $table->boolean('is_shared')->default(false);
                $table->integer('sort_order')->default(0);
                $table->timestamps();
            });
        }

        $this->connectionA = WbaConnection::query()->create([
            'name' => 'Meta Primary',
            'provider' => 'meta',
            'is_default' => true,
            'is_active' => true,
            'credentials' => [
                'access_token' => 'token-A',
                'phone_number_id' => 'PHONE_A',
                'business_account_id' => 'biz-A',
            ],
        ]);

        $this->connectionB = WbaConnection::query()->create([
            'name' => 'Meta Secondary',
            'provider' => 'meta',
            'is_default' => false,
            'is_active' => true,
            'credentials' => [
                'access_token' => 'token-B',
                'phone_number_id' => 'PHONE_B',
                'business_account_id' => 'biz-B',
            ],
        ]);
    }

    /**
     * Seed an inbound conversation (keeps the 24h service window open) so a reply
     * can be sent. Tagged with the given connection.
     */
    protected function seedInbound(string $phone, ?int $connectionId, string $body = 'Hi'): WbaConversation
    {
        return WbaConversation::create([
            'waba_message_id' => 'wamid.in.'.uniqid(),
            'connection_id' => $connectionId,
            'phone' => $phone,
            'contact_name' => 'Customer '.$phone,
            'direction' => 'incoming',
            'type' => 'text',
            'body' => $body,
            'status' => 'received',
            'message_timestamp' => now(),
        ]);
    }

    public function test_page_renders_and_lists_conversations(): void
    {
        $this->seedInbound('966500000001', $this->connectionA->getKey());
        $this->seedInbound('966500000002', $this->connectionA->getKey());

        Livewire::test(ChatCenter::class)
            ->assertOk()
            ->assertSee('966500000001')
            ->assertSee('966500000002');
    }

    public function test_single_connection_is_silently_scoped_without_a_selector(): void
    {
        // Only one active connection → the page scopes to it silently.
        $this->connectionB->update(['is_active' => false]);

        $this->seedInbound('966500000010', $this->connectionA->getKey());

        $component = Livewire::test(ChatCenter::class)
            ->assertSet('connectionId', $this->connectionA->getKey());

        $this->assertFalse($component->instance()->shouldShowConnectionFilter());
    }

    public function test_conversation_list_is_scoped_by_selected_connection(): void
    {
        $this->seedInbound('966500000021', $this->connectionA->getKey());
        $this->seedInbound('966500000022', $this->connectionB->getKey());

        // Two active connections → list is unscoped by default (both visible).
        $component = Livewire::test(ChatCenter::class)
            ->assertSet('connectionId', null)
            ->assertSee('966500000021')
            ->assertSee('966500000022');

        $this->assertTrue($component->instance()->shouldShowConnectionFilter());

        // Scope to connection B only.
        $component->call('setConnectionFilter', $this->connectionB->getKey())
            ->assertSet('connectionId', $this->connectionB->getKey())
            ->assertSee('966500000022')
            ->assertDontSee('966500000021');
    }

    public function test_selecting_a_conversation_loads_its_thread(): void
    {
        $phone = '966500000031';
        $this->seedInbound($phone, $this->connectionA->getKey(), 'first message');

        $component = Livewire::test(ChatCenter::class)
            ->call('selectChat', $phone)
            ->assertSet('selectedPhone', $phone);

        $messages = $component->instance()->messages;
        $this->assertCount(1, $messages);
        $this->assertSame('first message', $messages[0]['body']);
    }

    public function test_reply_is_sent_through_the_conversations_own_connection(): void
    {
        Http::fake([
            '*/messages' => Http::response(['messages' => [['id' => 'wamid.out.123']]], 200),
        ]);

        // Conversation lives on connection B while connection A is the default.
        $phone = '966500000041';
        $this->seedInbound($phone, $this->connectionB->getKey());

        Livewire::test(ChatCenter::class)
            ->call('setConnectionFilter', $this->connectionB->getKey())
            ->call('selectChat', $phone)
            ->set('messageText', 'Reply via B')
            ->call('sendMessage')
            ->assertHasNoErrors();

        // THE key assertion: the outbound request used connection B's credentials
        // (phone_number_id PHONE_B + bearer token-B), never connection A's.
        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/PHONE_B/messages')
                && $request->hasHeader('Authorization', 'Bearer token-B');
        });

        Http::assertNotSent(fn ($request) => str_contains($request->url(), '/PHONE_A/messages'));

        // The stored outgoing conversation is tagged with connection B.
        $outgoing = WbaConversation::query()
            ->where('direction', 'outgoing')
            ->where('phone', $phone)
            ->latest('id')
            ->first();

        $this->assertNotNull($outgoing);
        $this->assertSame($this->connectionB->getKey(), $outgoing->connection_id);
        $this->assertSame('wamid.out.123', $outgoing->waba_message_id);
    }

    public function test_reply_for_legacy_untagged_conversation_falls_back_to_default_connection(): void
    {
        Http::fake([
            '*/messages' => Http::response(['messages' => [['id' => 'wamid.out.legacy']]], 200),
        ]);

        // Legacy conversation with no connection_id → reply uses the default (A).
        $phone = '966500000051';
        $this->seedInbound($phone, null);

        Livewire::test(ChatCenter::class)
            ->call('selectChat', $phone)
            ->set('messageText', 'Reply via default')
            ->call('sendMessage')
            ->assertHasNoErrors();

        Http::assertSent(fn ($request) => str_contains($request->url(), '/PHONE_A/messages'));

        $outgoing = WbaConversation::query()
            ->where('direction', 'outgoing')
            ->where('phone', $phone)
            ->latest('id')
            ->first();

        $this->assertNotNull($outgoing);
        $this->assertSame($this->connectionA->getKey(), $outgoing->connection_id);
    }

    public function test_listeners_are_empty_when_realtime_is_disabled(): void
    {
        config(['wba.realtime.enabled' => false, 'wba.realtime.driver' => 'echo']);

        $page = Livewire::test(ChatCenter::class)->instance();

        $this->assertSame([], $page->getListeners());
        $this->assertFalse($page->isRealtimeEnabled());
        $this->assertFalse($page->isEchoDriver());
    }

    public function test_listeners_are_empty_in_polling_mode(): void
    {
        config(['wba.realtime.enabled' => true, 'wba.realtime.driver' => 'polling']);

        $page = Livewire::test(ChatCenter::class)->instance();

        $this->assertSame([], $page->getListeners());
        $this->assertFalse($page->isEchoDriver());
        $this->assertTrue($page->isRealtimeEnabled());
    }

    public function test_echo_listeners_register_when_realtime_enabled_with_echo_driver(): void
    {
        config(['wba.realtime.enabled' => true, 'wba.realtime.driver' => 'echo']);

        $page = Livewire::test(ChatCenter::class)->instance();

        $this->assertTrue($page->isEchoDriver());
        $this->assertArrayHasKey('echo-private:wba.chat-center,.message.received', $page->getListeners());
    }

    public function test_plugin_chat_center_flag_unregisters_the_page(): void
    {
        // The opt-out flag mirrors the other surfaces; chatCenter() is shorthand
        // for chatCenterPage().
        $plugin = WbaPlugin::make();

        $this->assertTrue($plugin->chatCenter(true)->hasChatCenterPage());
        $this->assertFalse($plugin->chatCenter(false)->hasChatCenterPage());
        $this->assertFalse($plugin->chatCenterPage(false)->hasChatCenterPage());
    }

    public function test_plugin_registers_chat_center_page_by_default(): void
    {
        $panel = Filament::getPanel('testing');

        $this->assertContains(ChatCenter::class, $panel->getPages());
    }

    public function test_contact_resolver_resolves_configured_class_via_chat_config_key(): void
    {
        config(['wba.chat.contact_resolver' => ChatCenterTestContactResolver::class]);

        $resolver = $this->invokeGetContactResolver();

        $this->assertInstanceOf(ChatCenterTestContactResolver::class, $resolver);
        $this->assertInstanceOf(ContactResolverContract::class, $resolver);
    }

    public function test_contact_resolver_is_null_when_chat_config_key_unset(): void
    {
        config(['wba.chat.contact_resolver' => null]);

        $this->assertNull($this->invokeGetContactResolver());
    }

    /**
     * Invoke the page's protected getContactResolver() on a live instance.
     */
    private function invokeGetContactResolver(): ?ContactResolverContract
    {
        $page = Livewire::test(ChatCenter::class)->instance();

        $method = new \ReflectionMethod($page, 'getContactResolver');
        $method->setAccessible(true);

        return $method->invoke($page);
    }
}

/**
 * Minimal contact resolver used to prove the Chat Center reads
 * `wba.chat.contact_resolver` (phone -> contact info).
 */
class ChatCenterTestContactResolver implements ContactResolverContract
{
    public function resolve(string $phone): ?array
    {
        return ['name' => 'Resolved '.$phone, 'avatar_url' => null, 'url' => null, 'identifier' => $phone];
    }

    public function resolveMany(array $phones): array
    {
        $results = [];

        foreach ($phones as $phone) {
            $results[$phone] = $this->resolve($phone);
        }

        return $results;
    }
}
