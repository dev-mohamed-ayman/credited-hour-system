<?php

namespace App\Models;

use App\Enums\ChatParticipant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * The single chat thread of a student with academic advising. It belongs to the student,
 * so whoever is the student's advisor at the moment reads and answers the whole history.
 */
class ChatConversation extends Model
{
    /** @use HasFactory<\Database\Factories\ChatConversationFactory> */
    use HasFactory;

    protected $fillable = [
        'student_id',
        'last_message_at',
        'student_unread_count',
        'advisor_unread_count',
        'student_last_read_message_id',
        'advisor_last_read_message_id',
    ];

    protected function casts(): array
    {
        return [
            'last_message_at' => 'datetime',
            'student_unread_count' => 'integer',
            'advisor_unread_count' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany();
    }

    public function unreadCountFor(ChatParticipant $participant): int
    {
        return $participant === ChatParticipant::STUDENT ? $this->student_unread_count : $this->advisor_unread_count;
    }

    public function lastReadMessageIdOf(ChatParticipant $participant): ?int
    {
        return $participant === ChatParticipant::STUDENT ? $this->student_last_read_message_id : $this->advisor_last_read_message_id;
    }

    public function isAdvisedBy(AcademicAdvisor $advisor): bool
    {
        return $this->student !== null && (int) $this->student->academic_advisor_id === (int) $advisor->id;
    }
}
