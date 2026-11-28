<?php

namespace App\Traits;

use App\Enums\Student\StudentActivityEvent;
use App\Services\StudentActivityLogger;

/**
 * Logs every create, update, delete and restore of the model to the owning student's activity history.
 */
trait LogsStudentActivity
{
    public static function bootLogsStudentActivity(): void
    {
        static::created(fn ($model) => app(StudentActivityLogger::class)->log($model, StudentActivityEvent::CREATED));
        static::updated(fn ($model) => app(StudentActivityLogger::class)->log($model, StudentActivityEvent::UPDATED));
        static::deleted(fn ($model) => app(StudentActivityLogger::class)->log($model, StudentActivityEvent::DELETED));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn ($model) => app(StudentActivityLogger::class)->log($model, StudentActivityEvent::RESTORED));
        }
    }

    /**
     * The student this record belongs to.
     */
    public function activityStudentId(): ?int
    {
        return $this->getAttribute('student_id');
    }
}
