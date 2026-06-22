<?php

namespace Asimnet\WbaFilament\Tests\Unit\Models;

use Asimnet\WbaFilament\Models\WbaConnection;
use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Support\Facades\DB;

class WbaConnectionTest extends TestCase
{
    public function test_credentials_are_encrypted_at_rest_and_decrypted_on_read(): void
    {
        $connection = WbaConnection::query()->create([
            'name' => 'Primary',
            'provider' => 'meta',
            'credentials' => [
                'access_token' => 'secret-token',
                'phone_number_id' => '123456',
            ],
        ]);

        $this->assertSame('secret-token', $connection->fresh()->credential('access_token'));
        $this->assertSame('123456', $connection->fresh()->credentials['phone_number_id']);

        $raw = DB::table('wba_connections')->where('id', $connection->id)->value('credentials');

        $this->assertNotNull($raw);
        $this->assertStringNotContainsString('secret-token', $raw);
        $this->assertStringNotContainsString('123456', $raw);
    }

    public function test_setting_a_new_default_demotes_the_previous_default(): void
    {
        $first = WbaConnection::query()->create([
            'name' => 'First',
            'provider' => 'meta',
            'is_default' => true,
        ]);

        $second = WbaConnection::query()->create([
            'name' => 'Second',
            'provider' => 'faal',
            'is_default' => true,
        ]);

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertSame(1, WbaConnection::query()->where('is_default', true)->count());
    }

    public function test_make_default_promotes_a_connection_and_keeps_a_single_default(): void
    {
        $first = WbaConnection::query()->create([
            'name' => 'First',
            'provider' => 'meta',
            'is_default' => true,
        ]);

        $second = WbaConnection::query()->create([
            'name' => 'Second',
            'provider' => 'faal',
            'is_default' => false,
        ]);

        $second->makeDefault();

        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
        $this->assertSame(1, WbaConnection::query()->where('is_default', true)->count());
    }

    public function test_resolve_default_prefers_active_default_then_falls_back_to_first_active(): void
    {
        WbaConnection::query()->create([
            'name' => 'Inactive default',
            'provider' => 'meta',
            'is_default' => true,
            'is_active' => false,
        ]);

        $activeFallback = WbaConnection::query()->create([
            'name' => 'Active non-default',
            'provider' => 'faal',
            'is_default' => false,
            'is_active' => true,
        ]);

        $this->assertTrue($activeFallback->is($activeFallback->fresh()));
        $this->assertSame($activeFallback->id, WbaConnection::resolveDefault()?->id);

        $activeDefault = WbaConnection::query()->create([
            'name' => 'Active default',
            'provider' => 'meta',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->assertSame($activeDefault->id, WbaConnection::resolveDefault()?->id);
    }

    public function test_resolve_model_class_respects_config_override(): void
    {
        config(['wba.models.connection' => WbaConnection::class]);

        $this->assertSame(WbaConnection::class, WbaConnection::resolveModelClass());

        config(['wba.models.connection' => 'Some\\Missing\\Class']);

        $this->assertSame(WbaConnection::class, WbaConnection::resolveModelClass());
    }
}
