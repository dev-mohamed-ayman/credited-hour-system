<?php

namespace App\Models;

use App\Enums\ExamViolationType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * An anti-cheating event reported by the exam room (tab switch, screenshot key, ...).
 */
class ExamAttemptEvent extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = ['exam_attempt_id', 'type', 'counted'];

    protected function casts(): array
    {
        return [
            'type' => ExamViolationType::class,
            'counted' => 'boolean',
        ];
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(ExamAttempt::class, 'exam_attempt_id');
    }
}
