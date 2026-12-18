<?php

namespace App\Events;

use App\Models\ChatMessage;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Tells both sides of a chat that a new message exists; the screens then reload it from the server.
 */
class ChatMessageSent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public ChatMessage $message, public ?int $advisorId) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        $channels = [new PrivateChannel('chat.student.'.$this->message->conversation->student_id)];

        if ($this->advisorId !== null) {
            $channels[] = new PrivateChannel('chat.advisor.'.$this->advisorId);
        }

        return $channels;
    }

    /**
     * @return array{conversation_id: int, message_id: int, sender_role: string}
     */
    public function broadcastWith(): array
    {
        return [
            'conversation_id' => $this->message->chat_conversation_id,
            'message_id' => $this->message->id,
            'sender_role' => $this->message->sender_role->value,
        ];
    }
}
