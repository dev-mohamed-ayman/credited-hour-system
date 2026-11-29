<?php

namespace App\Models;

use App\Enums\InstructorTitle;
use App\Enums\Semester;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Instructor extends Authenticatable
{
    use HasFactory, SoftDeletes;

    protected $fillable = ['name', 'username', 'email', 'phone', 'title', 'password', 'is_active', 'last_login_at'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'title' => InstructorTitle::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function courseAssignments(): HasMany
    {
        return $this->hasMany(CourseInstructor::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(CourseMaterial::class);
    }

    public function exams(): HasMany
    {
        return $this->hasMany(Exam::class);
    }

    /**
     * Display name with the academic honorific, e.g. "د. أحمد محمد".
     */
    public function displayName(): string
    {
        return trim(($this->title?->prefix() ?? '').' '.$this->name);
    }

    /**
     * @param  Builder<Instructor>  $query
     */
    public function scopeTeachingIn(Builder $query, int $courseId, int $yearId, Semester $semester): void
    {
        $query->whereHas('courseAssignments', fn (Builder $assignment) => $assignment
            ->where('course_id', $courseId)
            ->where('year_id', $yearId)
            ->where('semester', $semester->value));
    }
}
