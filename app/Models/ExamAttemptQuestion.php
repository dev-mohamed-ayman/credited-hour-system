<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExamAttemptQuestion extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_attempt_id', 'question_id', 'sort_order', 'snapshot', 'correct_option_id',
        'selected_option_id', 'is_correct', 'flagged', 'answered_at',
    ];

    /**
     * The correct answer must never be serialized towards the browser.
     */
    protected $hidden = ['correct_option_id', 'is_correct'];

    protected function casts(): array
    {
        return [
            'snapshot' => 'array',
            'is_correct' => 'boolean',
            'flagged' => 'boolean',
            'answered_at' => 'datetime',
            'correct_option_id' => 'integer',
            'selected_option_id' => 'integer',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * @return list<array{id: int, body: string}>
     */
    public function options(): array
    {
        return $this->snapshot['options'] ?? [];
    }

    public function body(): string
    {
        return (string) ($this->snapshot['body'] ?? '');
    }
}
