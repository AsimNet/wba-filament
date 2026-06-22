<?php

namespace Asimnet\WbaFilament\Tests\Feature\Console;

use Asimnet\WbaFilament\Tests\TestCase;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\File;

/**
 * The package ships a Spatie install command (`wba-filament:install`) so a buyer
 * can publish config + migrations in one step. These tests prove the command is
 * registered and publishes the config file when run non-interactively.
 *
 * Publishing writes into the testbench app skeleton (config/ + database/migrations/).
 * Both setUp and tearDown scrub those artifacts so the published migrations never
 * leak into sibling tests' migrate runs.
 */
class InstallCommandTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->scrubPublishedArtifacts();
    }

    protected function tearDown(): void
    {
        $this->scrubPublishedArtifacts();

        parent::tearDown();
    }

    protected function scrubPublishedArtifacts(): void
    {
        $config = config_path('wba.php');

        if (File::exists($config)) {
            File::delete($config);
        }

        foreach (File::glob(database_path('migrations/*wba*')) as $migration) {
            File::delete($migration);
        }
    }

    public function test_install_command_is_registered(): void
    {
        $commands = array_keys($this->app[Kernel::class]->all());

        $this->assertContains('wba-filament:install', $commands);
    }

    public function test_install_command_publishes_config_and_migrations(): void
    {
        $config = config_path('wba.php');

        $this->assertFalse(File::exists($config));

        // Answer the interactive prompts (run migrations? star repo?) with "no".
        $this->artisan('wba-filament:install')
            ->expectsConfirmation('Would you like to run the migrations now?', 'no')
            ->expectsConfirmation('Would you like to star our repo on GitHub?', 'no')
            ->assertExitCode(0);

        $this->assertTrue(File::exists($config), 'wba-filament:install did not publish the config file.');

        $published = File::glob(database_path('migrations/*create_wba_connections_table*'));
        $this->assertNotEmpty($published, 'wba-filament:install did not publish the migrations.');
    }

    public function test_config_can_be_published_via_tag(): void
    {
        $config = config_path('wba.php');

        $this->assertFalse(File::exists($config));

        $this->artisan('vendor:publish', ['--tag' => 'wba-filament-config'])->assertExitCode(0);

        $this->assertTrue(File::exists($config), 'The wba-filament-config publish tag did not publish the config file.');
    }
}
