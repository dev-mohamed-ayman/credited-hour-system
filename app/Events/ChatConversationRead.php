<?php

namespace App\Events;

use App\Enums\ChatParticipant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * One side opened the conversation, so the other side can show its messages as seen.
 */
class ChatConversationRead implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(public int $conversationId, public ChatParticipant $reader, public int $lastReadMessageId) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('chat.conversation.'.$this->conversationId)];
    }

    /**
     * @return array{reader: string, last_read_message_id: int}
     */
    public function broadcastWith(): array
    {
        return [
            'reader' => $this->reader->value,
            'last_read_message_id' => $this->lastReadMessageId,
        ];
    }
}
