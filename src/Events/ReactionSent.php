<?php

namespace Asimnet\WbaFilament\Events;

use Asimnet\WbaFilament\Models\WbaReaction;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ReactionSent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public WbaReaction $reaction,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('wba.chat-center'),
            new PrivateChannel('wba.conversation.'.$this->reaction->phone),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'reaction.sent';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->reaction->id,
            'waba_message_id' => $this->reaction->waba_message_id,
            'phone' => $this->reaction->phone,
            'emoji' => $this->reaction->emoji,
            'direction' => $this->reaction->direction,
            'reacted_at' => $this->reaction->reacted_at?->timestamp,
        ];
    }
}
