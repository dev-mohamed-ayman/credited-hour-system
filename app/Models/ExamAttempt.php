<?php

namespace App\Models;

use App\Enums\ExamAttemptStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ExamAttempt extends Model
{
    use HasFactory;

    protected $fillable = [
        'exam_id', 'student_id', 'attempt_number', 'started_at', 'expires_at', 'submitted_at', 'status', 'correct_count',
        'score', 'session_token', 'ip', 'user_agent', 'focus_lost_count', 'device_switches',
    ];

    protected $hidden = ['session_token'];

    protected function casts(): array
    {
        return [
            'status' => ExamAttemptStatus::class,
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
            'attempt_number' => 'integer',
            'correct_count' => 'integer',
            'focus_lost_count' => 'integer',
            'device_switches' => 'integer',
        ];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(ExamAttemptQuestion::class)->orderBy('sort_order');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ExamAttemptEvent::class)->orderBy('created_at')->orderBy('id');
    }

    public function isFinished(): bool
    {
        return $this->status->isFinished();
    }

    public function hasExpired(): bool
    {
        return now()->gte($this->expires_at);
    }

    public function remainingSeconds(): int
    {
        return max(0, (int) now()->diffInSeconds($this->expires_at, false));
    }

    public function durationInMinutes(): ?int
    {
        if ($this->submitted_at === null) {
            return null;
        }

        return (int) ceil($this->started_at->diffInSeconds($this->submitted_at) / 60);
    }
}
