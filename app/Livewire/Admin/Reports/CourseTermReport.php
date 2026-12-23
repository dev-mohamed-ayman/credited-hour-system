<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\RegistrationStatus;
use App\Models\RegistrationCourse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Base of reports built from the courses students hold in a term, grouped by course.
 * Level and specialization filter the course itself.
 */
abstract class CourseTermReport extends TableReport
{
    /**
     * @var Collection<int, Collection<int, RegistrationCourse>>|null
     */
    private ?Collection $enrollmentsCache = null;

    protected function filters(): array
    {
        return ['year', 'semester', 'level', 'specialization'];
    }

    protected function requiredFilters(): array
    {
        return ['year', 'semester'];
    }

    /**
     * Course enrollments of the term (pending or approved registrations), grouped by course id.
     *
     * @return Collection<int, Collection<int, RegistrationCourse>>
     */
    protected function enrollmentsByCourse(): Collection
    {
        return $this->enrollmentsCache ??= RegistrationCourse::query()
            ->with(['course.level', 'course.specialization', 'grade', 'registration'])
            ->whereHas('registration', fn (Builder $q) => $q
                ->where('year_id', $this->yearId)
                ->where('semester', $this->selectedSemester()?->value)
                ->whereIn('status', [RegistrationStatus::PENDING->value, RegistrationStatus::APPROVED->value])
                ->whereHas('student'))
            ->whereHas('course', fn (Builder $q) => $q
                ->when($this->levelId, fn (Builder $c) => $c->where('level_id', $this->levelId))
                ->when($this->specializationId, fn (Builder $c) => $c->where('specialization_id', $this->specializationId)))
            ->get()
            ->groupBy('course_id')
            ->sortBy(fn (Collection $enrollments) => $enrollments->first()->course?->code);
    }

    /**
     * @param  Collection<int, RegistrationCourse>  $enrollments
     * @return array<string, mixed>
     */
    protected function courseColumns(Collection $enrollments): array
    {
        $course = $enrollments->first()->course;

        return [
            '_id' => $course?->id,
            'code' => $course?->code,
            'course' => $course?->name,
            'level' => $course?->level?->name,
            'specialization' => $course?->specialization?->name ?? 'عام',
        ];
    }

    protected static function isPending(RegistrationCourse $enrollment): bool
    {
        return $enrollment->grade === null || (bool) $enrollment->grade->is_pending_default;
    }

    protected static function isPassed(RegistrationCourse $enrollment): bool
    {
        return $enrollment->grade?->countsInGpa() && (float) $enrollment->grade->points > 0;
    }
}
