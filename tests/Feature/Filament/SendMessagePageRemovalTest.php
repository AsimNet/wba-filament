<?php

namespace Asimnet\WbaFilament\Tests\Feature\Filament;

use Asimnet\WbaFilament\Filament\Pages\SendMessage;
use Asimnet\WbaFilament\Tests\FilamentTestCase;
use Asimnet\WbaFilament\WbaPlugin;
use Filament\Facades\Filament;

/**
 * The dedicated "Send Message" page was removed in favour of the row/bulk
 * actions. These tests lock in that removal so it can't silently regress.
 */
class SendMessagePageRemovalTest extends FilamentTestCase
{
    public function test_send_message_page_class_no_longer_exists(): void
    {
        $this->assertFalse(
            class_exists(SendMessage::class),
            'The SendMessage page class should be deleted.'
        );
    }

    public function test_plugin_does_not_register_a_send_message_page(): void
    {
        $panel = Filament::getPanel('testing');

        foreach ($panel->getPages() as $page) {
            $this->assertStringNotContainsString('SendMessage', $page);
        }
    }

    public function test_plugin_no_longer_exposes_send_message_flag_methods(): void
    {
        $plugin = WbaPlugin::make();

        $this->assertFalse(method_exists($plugin, 'sendMessagePage'));
        $this->assertFalse(method_exists($plugin, 'hasSendMessagePage'));
    }
}
