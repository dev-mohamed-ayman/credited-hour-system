<?php

namespace Database\Factories;

use App\Enums\ChatMessageType;
use App\Enums\ChatParticipant;
use App\Models\ChatConversation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ChatMessage>
 */
class ChatMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chat_conversation_id' => ChatConversation::factory(),
            'sender_role' => ChatParticipant::STUDENT,
            'sender_id' => 1,
            'type' => ChatMessageType::TEXT,
            'body' => fake()->sentence(),
        ];
    }

    public function fromAdvisor(int $advisorId): static
    {
        return $this->state(fn () => ['sender_role' => ChatParticipant::ADVISOR, 'sender_id' => $advisorId]);
    }
}
