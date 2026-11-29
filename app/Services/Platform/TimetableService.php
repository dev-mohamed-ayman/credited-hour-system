<?php

namespace App\Services\Platform;

use App\Enums\DayOfWeek;
use App\Models\Instructor;
use App\Models\LectureSchedule;
use App\Models\Student;
use App\Support\AcademicTerm;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Weekly lecture timetables built from the admin's lecture schedule.
 */
class TimetableService
{
    public function __construct(private CourseAccessService $access) {}

    /**
     * Lectures of the student's approved courses that target the student's section number.
     *
     * @return Collection<int, LectureSchedule>
     */
    public function forStudent(Student $student, AcademicTerm $term): Collection
    {
        $courseIds = $this->access->studentCourseIds($student, $term);

        if ($courseIds->isEmpty()) {
            return collect();
        }

        return $this->baseQuery($courseIds, $term)
            ->get()
            ->filter(fn (LectureSchedule $lecture) => empty($lecture->section_numbers)
                || ($student->section_number !== null && in_array((int) $student->section_number, array_map('intval', $lecture->section_numbers), true)))
            ->values();
    }

    /**
     * Every lecture (all sections) of the courses the instructor teaches in the term.
     *
     * @return Collection<int, LectureSchedule>
     */
    public function forInstructor(Instructor $instructor, AcademicTerm $term): Collection
    {
        $courseIds = $this->access->instructorCourseIds($instructor, $term);

        return $courseIds->isEmpty() ? collect() : $this->baseQuery($courseIds, $term)->get();
    }

    /**
     * @param  Collection<int, LectureSchedule>  $lectures
     * @return array<string, Collection<int, LectureSchedule>> day value => lectures sorted by start time
     */
    public function groupByDay(Collection $lectures): array
    {
        $days = [];

        foreach (collect(DayOfWeek::cases())->sortBy(fn (DayOfWeek $day) => $day->order()) as $day) {
            $days[$day->value] = $lectures
                ->filter(fn (LectureSchedule $lecture) => $lecture->day === $day)
                ->sortBy('start_time')
                ->values();
        }

        return $days;
    }

    public static function todayKey(): ?string
    {
        return match (Carbon::now()->dayOfWeek) {
            Carbon::SATURDAY => DayOfWeek::SATURDAY->value,
            Carbon::SUNDAY => DayOfWeek::SUNDAY->value,
            Carbon::MONDAY => DayOfWeek::MONDAY->value,
            Carbon::TUESDAY => DayOfWeek::TUESDAY->value,
            Carbon::WEDNESDAY => DayOfWeek::WEDNESDAY->value,
            Carbon::THURSDAY => DayOfWeek::THURSDAY->value,
            default => null,
        };
    }

    public static function formatTime(?string $time): string
    {
        if ($time === null || $time === '') {
            return '';
        }

        $carbon = Carbon::createFromFormat(strlen($time) === 5 ? 'H:i' : 'H:i:s', $time);

        return $carbon->format('g:i').' '.($carbon->hour < 12 ? 'ص' : 'م');
    }

    /**
     * @param  Collection<int, int>  $courseIds
     * @return \Illuminate\Database\Eloquent\Builder<LectureSchedule>
     */
    private function baseQuery(Collection $courseIds, AcademicTerm $term)
    {
        return LectureSchedule::query()
            ->with(['course:id,code,name', 'venue:id,name'])
            ->whereIn('course_id', $courseIds)
            ->where(fn ($query) => $query->where('year_id', $term->yearId)->orWhereNull('year_id'))
            ->orderBy('start_time');
    }
}
