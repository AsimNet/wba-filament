<?php

namespace Asimnet\WbaFilament\Tests\Feature\Database;

use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Turnkey guarantee: running the package's shipped migration stubs on a fresh
 * schema creates EVERY package-owned table. A buyer who runs `php artisan
 * migrate` after publishing must end up with a complete database — no table the
 * package's resources/pages/services touch may be silently assumed to exist.
 */
class PackageMigrationsTest extends Orchestra
{
    use RefreshDatabase;

    /**
     * The migration stubs the package ships, in dependency order. This list
     * MUST stay in lock-step with WbaServiceProvider::configurePackage()'s
     * hasMigrations([...]) call.
     *
     * @var list<string>
     */
    protected array $migrationStubs = [
        'create_wba_connections_table',
        'create_wba_templates_table',
        'create_wba_messages_table',
        'create_wba_campaigns_table',
        'create_wba_conversations_table',
        'add_read_at_to_wba_conversations_table',
        'create_wba_reactions_table',
        'create_wba_quick_replies_table',
        'create_wba_interactive_menus_table',
        'create_wba_working_hours_table',
    ];

    /**
     * Every table the package owns. If a resource/page/service reads or writes
     * one of these, a fresh migrate must have created it.
     *
     * @var list<string>
     */
    protected array $packageOwnedTables = [
        'wba_connections',
        'wba_templates',
        'wba_messages',
        'wba_campaigns',
        'wba_conversations',
        'wba_reactions',
        'wba_quick_replies',
        'wba_interactive_menus',
        'wba_menu_items',
        'wba_working_hours',
    ];

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }

    public function test_every_shipped_stub_has_a_file_and_is_registered(): void
    {
        $stubDir = dirname(__DIR__, 3).'/database/migrations';

        foreach ($this->migrationStubs as $stub) {
            $this->assertFileExists(
                "{$stubDir}/{$stub}.php.stub",
                "Migration stub [{$stub}] is registered in hasMigrations() but no .php.stub file ships for it.",
            );
        }
    }

    public function test_running_package_migrations_creates_every_owned_table(): void
    {
        $stubDir = dirname(__DIR__, 3).'/database/migrations';

        // Sanity: nothing exists yet on the fresh in-memory schema.
        foreach ($this->packageOwnedTables as $table) {
            $this->assertFalse(
                Schema::hasTable($table),
                "Table [{$table}] should not exist before migrations run.",
            );
        }

        foreach ($this->migrationStubs as $stub) {
            $migration = require "{$stubDir}/{$stub}.php.stub";

            $this->assertInstanceOf(
                Migration::class,
                $migration,
                "Stub [{$stub}] did not return a Migration instance.",
            );

            $migration->up();
        }

        foreach ($this->packageOwnedTables as $table) {
            $this->assertTrue(
                Schema::hasTable($table),
                "Package-owned table [{$table}] was not created by the shipped migrations — turnkey install would be broken.",
            );
        }
    }

    public function test_quick_replies_and_interactive_menus_tables_are_created(): void
    {
        $stubDir = dirname(__DIR__, 3).'/database/migrations';

        (require "{$stubDir}/create_wba_quick_replies_table.php.stub")->up();
        (require "{$stubDir}/create_wba_interactive_menus_table.php.stub")->up();

        // These were flagged by P7 as assumed host-supplied; P8 must ship them.
        $this->assertTrue(Schema::hasTable('wba_quick_replies'));
        $this->assertTrue(Schema::hasTable('wba_interactive_menus'));
        $this->assertTrue(Schema::hasTable('wba_menu_items'));

        $this->assertTrue(Schema::hasColumns('wba_quick_replies', ['user_id', 'title', 'content', 'is_shared', 'sort_order']));
        $this->assertTrue(Schema::hasColumns('wba_interactive_menus', ['name', 'type', 'body_text', 'is_welcome_menu', 'is_active']));
        $this->assertTrue(Schema::hasColumns('wba_menu_items', ['menu_id', 'item_id', 'title', 'action_type']));
    }

    public function test_working_hours_table_is_created_for_the_settings_page(): void
    {
        $stubDir = dirname(__DIR__, 3).'/database/migrations';

        (require "{$stubDir}/create_wba_working_hours_table.php.stub")->up();

        $this->assertTrue(Schema::hasTable('wba_working_hours'));
        $this->assertTrue(Schema::hasColumns('wba_working_hours', [
            'name', 'is_enabled', 'timezone', 'schedule',
            'send_out_of_hours_message', 'out_of_hours_message',
            'skip_welcome_outside_hours', 'welcome_menu_cooldown_hours',
        ]));
    }
}
