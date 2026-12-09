<?php

namespace App\Models;

use App\Enums\ExamResultVisibility;
use App\Enums\ExamStatus;
use App\Enums\Semester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Exam extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'course_id', 'year_id', 'semester', 'instructor_id', 'title', 'instructions', 'starts_at', 'ends_at',
        'duration_minutes', 'questions_count', 'total_marks', 'topics', 'shuffle_options', 'require_fullscreen', 'max_violations', 'max_attempts', 'result_visibility',
        'results_released_at', 'show_correct_answers', 'status',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'max_attempts' => 1,
    ];

    protected function casts(): array
    {
        return [
            'semester' => Semester::class,
            'status' => ExamStatus::class,
            'result_visibility' => ExamResultVisibility::class,
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'results_released_at' => 'datetime',
            'topics' => 'array',
            'shuffle_options' => 'boolean',
            'require_fullscreen' => 'boolean',
            'max_violations' => 'integer',
            'max_attempts' => 'integer',
            'show_correct_answers' => 'boolean',
            'total_marks' => 'decimal:2',
            'duration_minutes' => 'integer',
            'questions_count' => 'integer',
        ];
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function year(): BelongsTo
    {
        return $this->belongsTo(Year::class);
    }

    public function instructor(): BelongsTo
    {
        return $this->belongsTo(Instructor::class);
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(ExamAttempt::class);
    }

    /**
     * @param  Builder<Exam>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', ExamStatus::PUBLISHED->value);
    }

    public function isPublished(): bool
    {
        return $this->status === ExamStatus::PUBLISHED;
    }

    public function isUpcoming(): bool
    {
        return now()->lt($this->starts_at);
    }

    public function isOpen(): bool
    {
        return now()->between($this->starts_at, $this->ends_at);
    }

    public function hasEnded(): bool
    {
        return now()->gte($this->ends_at);
    }

    /**
     * Whether students may see their score now.
     */
    public function resultsVisible(): bool
    {
        return match ($this->result_visibility) {
            ExamResultVisibility::IMMEDIATE => true,
            ExamResultVisibility::AFTER_CLOSE => $this->hasEnded(),
            ExamResultVisibility::MANUAL => $this->results_released_at !== null,
        };
    }

    /**
     * Once any student has started, the paper's core settings are frozen.
     */
    public function isLocked(): bool
    {
        return $this->attempts()->exists();
    }

    /**
     * Active bank questions this exam may draw from.
     *
     * @return Builder<Question>
     */
    public function eligibleQuestions(): Builder
    {
        return Question::query()
            ->where('course_id', $this->course_id)
            ->where('is_active', true)
            ->whereHas('options', fn (Builder $option) => $option->where('is_correct', true))
            ->when(! empty($this->topics), fn (Builder $query) => $query->whereIn('topic', $this->topics));
    }
}
