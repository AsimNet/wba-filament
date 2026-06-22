<?php

namespace Asimnet\WbaFilament\Tests\Unit\Messages;

use Asimnet\WbaFilament\Messages\WbaTextMessage;
use PHPUnit\Framework\TestCase;

class WbaTextMessageTest extends TestCase
{
    public function test_make_defaults_to_null_connection(): void
    {
        $message = WbaTextMessage::make('Hello there');

        $this->assertSame('Hello there', $message->getText());
        $this->assertNull($message->getConnection());
    }

    public function test_connection_setter_is_fluent(): void
    {
        $message = WbaTextMessage::make('Hi')->connection('meta-default');

        $this->assertInstanceOf(WbaTextMessage::class, $message);
        $this->assertSame('meta-default', $message->getConnection());
    }
}
