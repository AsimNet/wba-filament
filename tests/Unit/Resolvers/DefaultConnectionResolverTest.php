<?php

namespace Asimnet\WbaFilament\Tests\Unit\Resolvers;

use Asimnet\WbaFilament\Messages\WbaTemplateMessage;
use Asimnet\WbaFilament\Messages\WbaTextMessage;
use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Resolvers\DefaultConnectionResolver;
use Asimnet\WbaFilament\Tests\TestCase;
use RuntimeException;

class DefaultConnectionResolverTest extends TestCase
{
    protected DefaultConnectionResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();

        $this->resolver = new DefaultConnectionResolver;
    }

    public function test_resolve_for_returns_default_connection_when_message_has_no_key(): void
    {
        $this->makeConnection('Other', isDefault: false);
        $default = $this->makeConnection('Primary', isDefault: true);

        $notifiable = new \stdClass;
        $resolved = $this->resolver->resolveFor($notifiable, WbaTemplateMessage::make('otp'));

        $this->assertTrue($resolved->is($default));
    }

    public function test_resolve_for_returns_named_connection_when_message_is_keyed(): void
    {
        $this->makeConnection('Primary', isDefault: true);
        $named = $this->makeConnection('Faal', isDefault: false);

        $message = WbaTemplateMessage::make('otp')->connection('Faal');
        $resolved = $this->resolver->resolveFor(new \stdClass, $message);

        $this->assertTrue($resolved->is($named));
    }

    public function test_resolve_for_supports_text_messages_with_a_key(): void
    {
        $named = $this->makeConnection('Faal', isDefault: false);

        $message = WbaTextMessage::make('hi')->connection('Faal');
        $resolved = $this->resolver->resolveFor(new \stdClass, $message);

        $this->assertTrue($resolved->is($named));
    }

    public function test_by_key_matches_connection_name(): void
    {
        $connection = $this->makeConnection('Marketing');

        $this->assertTrue($this->resolver->byKey('Marketing')->is($connection));
    }

    public function test_by_key_falls_back_to_primary_key_for_numeric_keys(): void
    {
        $connection = $this->makeConnection('Primary');

        $this->assertTrue($this->resolver->byKey((string) $connection->id)->is($connection));
    }

    public function test_by_key_throws_for_unknown_key(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No WBA connection found for key [missing].');

        $this->resolver->byKey('missing');
    }

    public function test_resolve_for_throws_when_no_default_exists(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No default WBA connection is configured.');

        $this->resolver->resolveFor(new \stdClass, WbaTemplateMessage::make('otp'));
    }

    public function test_resolve_for_throws_for_unknown_named_key(): void
    {
        $this->makeConnection('Primary', isDefault: true);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('No WBA connection found for key [ghost].');

        $this->resolver->resolveFor(new \stdClass, WbaTemplateMessage::make('otp')->connection('ghost'));
    }

    protected function makeConnection(string $name, bool $isDefault = false): WbaConnection
    {
        return WbaConnection::query()->create([
            'name' => $name,
            'provider' => 'meta',
            'is_active' => true,
            'is_default' => $isDefault,
        ]);
    }
}
