<?php

namespace App\Models;

use App\Traits\HasDeletionGuards;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    use HasDeletionGuards;

    protected $fillable = [
        'code',
        'name',
        'hours',
        'is_selected',
        'is_active',
        'specialization_id',
        'level_id',
        'semester',
        'allow_material_downloads',
    ];

    protected $casts = [
        'is_selected' => 'boolean',
        'is_active' => 'boolean',
        'allow_material_downloads' => 'boolean',
    ];

    protected $blockingRelations = ['departments', 'registrationCourses', 'dependents', 'lectureSchedules', 'examSessions'];

    public function specialization(): BelongsTo
    {
        return $this->belongsTo(Specialization::class);
    }

    public function instructorAssignments(): HasMany
    {
        return $this->hasMany(CourseInstructor::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class);
    }

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class);
    }

    public function surveys(): BelongsToMany
    {
        return $this->belongsToMany(Survey::class, 'course_survey')->withTimestamps();
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    public function lectureSchedules(): HasMany
    {
        return $this->hasMany(LectureSchedule::class);
    }

    public function examSessions(): HasMany
    {
        return $this->hasMany(ExamSession::class);
    }

    public function level(): BelongsTo
    {
        return $this->belongsTo(Level::class);
    }

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'course_department');
    }

    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'course_id',
            'prerequisite_course_id'
        )->withTimestamps();
    }

    public function dependents(): BelongsToMany
    {
        return $this->belongsToMany(
            Course::class,
            'course_prerequisites',
            'prerequisite_course_id',
            'course_id'
        )->withTimestamps();
    }

    public function registrationCourses(): HasMany
    {
        return $this->hasMany(RegistrationCourse::class);
    }
}
