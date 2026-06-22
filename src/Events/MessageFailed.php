<?php

namespace Asimnet\WbaFilament\Events;

use Asimnet\WbaFilament\Models\WbaMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageFailed
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public WbaMessage $message,
        public string $reason,
    ) {}
}
