<?php

namespace App\Models;

use App\Enums\ChatMessageType;
use App\Enums\ChatParticipant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Number;

class ChatMessage extends Model
{
    /** @use HasFactory<\Database\Factories\ChatMessageFactory> */
    use HasFactory;

    protected $fillable = [
        'chat_conversation_id',
        'sender_role',
        'sender_id',
        'type',
        'body',
        'attachment_path',
        'attachment_name',
        'attachment_mime',
        'attachment_size',
        'duration',
    ];

    protected function casts(): array
    {
        return [
            'sender_role' => ChatParticipant::class,
            'type' => ChatMessageType::class,
            'attachment_size' => 'integer',
            'duration' => 'integer',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(ChatConversation::class, 'chat_conversation_id');
    }

    /**
     * The advisor who wrote the message; only meaningful when the sender is an advisor.
     */
    public function advisorSender(): BelongsTo
    {
        return $this->belongsTo(AcademicAdvisor::class, 'sender_id')->withTrashed();
    }

    public function isFrom(ChatParticipant $participant): bool
    {
        return $this->sender_role === $participant;
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->attachment_size ?? 0, precision: 1);
    }

    public function formattedDuration(): string
    {
        $seconds = $this->duration ?? 0;

        return sprintf('%d:%02d', intdiv($seconds, 60), $seconds % 60);
    }

    /**
     * A short line describing the message, used in inbox previews and push notifications.
     */
    public function preview(): string
    {
        if ($this->type === ChatMessageType::TEXT) {
            return str($this->body)->squish()->limit(80)->toString();
        }

        return match ($this->type) {
            ChatMessageType::IMAGE => '📷 '.$this->type->label(),
            ChatMessageType::VOICE => '🎤 '.$this->type->label().' ('.$this->formattedDuration().')',
            default => '📎 '.($this->attachment_name ?? $this->type->label()),
        };
    }
}
