<?php

namespace Asimnet\WbaFilament\Events;

use Asimnet\WbaFilament\Models\WbaConversation;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ConversationMessageReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public WbaConversation $conversation,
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
            new PrivateChannel('wba.conversation.'.$this->conversation->phone),
        ];
    }

    /**
     * The event's broadcast name.
     */
    public function broadcastAs(): string
    {
        return 'message.received';
    }

    /**
     * Get the data to broadcast.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return [
            'id' => $this->conversation->id,
            'phone' => $this->conversation->phone,
            'body' => $this->conversation->body,
            'type' => $this->conversation->type,
            'direction' => $this->conversation->direction,
            'contact_name' => $this->conversation->contact_name,
            'timestamp' => $this->conversation->created_at?->timestamp,
        ];
    }
}
