<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\VenueType;
use App\Models\ExamCommittee;
use App\Models\LectureSchedule;
use App\Models\Venue;
use App\Support\CourseSemesterMapper;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * إحصائيات القاعات: how every venue is used in the term — weekly lectures and exam committees.
 */
class VenueStatsReport extends TableReport
{
    #[Url(except: '')]
    public string $venueType = '';

    #[Url(except: '')]
    public string $usage = '';

    public static function permission(): string
    {
        return 'venue_stats';
    }

    public function title(): string
    {
        return 'إحصائيات القاعات';
    }

    public function description(): string
    {
        return 'استخدام كل قاعة في الترم: المحاضرات الأسبوعية وساعاتها، ولجان الامتحانات وعدد طلابها مقارنة بسعة القاعة.';
    }

    protected function filters(): array
    {
        return ['year', 'semester'];
    }

    protected function requiredFilters(): array
    {
        return ['year', 'semester'];
    }

    protected function extraFilters(): array
    {
        return [
            'venueType' => ['label' => 'نوع القاعة', 'options' => ['' => 'كل الأنواع'] + VenueType::options()],
            'usage' => ['label' => 'الاستخدام', 'options' => [
                '' => 'كل القاعات',
                'lectures' => 'عليها محاضرات',
                'exams' => 'عليها لجان',
                'unused' => 'غير مستخدمة',
                'over' => 'لجان تتجاوز السعة',
            ]],
        ];
    }

    public function columns(): array
    {
        return [
            'name' => 'القاعة',
            'type' => 'النوع',
            'status' => 'الحالة',
            'n_capacity' => 'السعة',
            'n_lectures' => 'محاضرات أسبوعياً',
            'n_lecture_hours' => 'ساعات المحاضرات أسبوعياً',
            'n_lecture_days' => 'أيام الاستخدام',
            'n_courses' => 'عدد المواد',
            'n_committees' => 'عدد اللجان',
            'n_committee_students' => 'طلاب اللجان',
            'n_peak_students' => 'أكبر لجنة',
            'n_fill_rate' => 'نسبة الإشغال %',
            'n_exam_sessions' => 'امتحانات مجدولة',
            'n_exam_days' => 'أيام الامتحانات',
            'over_capacity' => 'تجاوز السعة',
        ];
    }

    public function rows(): array
    {
        $lectures = $this->lecturesByVenue();
        $committees = $this->committeesByVenue();

        return Venue::query()
            ->when($this->venueType !== '', fn (Builder $q) => $q->where('type', $this->venueType))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(function (Venue $venue) use ($lectures, $committees) {
                /** @var Collection<int, LectureSchedule> $venueLectures */
                $venueLectures = $lectures->get($venue->id, collect());
                /** @var Collection<int, ExamCommittee> $venueCommittees */
                $venueCommittees = $committees->get($venue->id, collect());

                $capacity = (int) $venue->capacity;
                $peak = (int) $venueCommittees->max('members_count');
                $overCount = $venueCommittees->filter(fn (ExamCommittee $committee) => $capacity > 0 && $committee->members_count > $capacity)->count();
                $examDates = $venueCommittees
                    ->flatMap(fn (ExamCommittee $committee) => $committee->sessions->map(fn ($session) => $session->exam_date?->toDateString()))
                    ->filter()
                    ->unique();

                return [
                    '_id' => $venue->id,
                    'name' => $venue->name,
                    'type' => $venue->type?->label(),
                    'status' => $venue->is_active ? 'متاحة' : 'موقوفة',
                    'n_capacity' => $capacity,
                    'n_lectures' => $venueLectures->count(),
                    'n_lecture_hours' => self::formatDecimal($venueLectures->sum(fn (LectureSchedule $lecture) => $lecture->durationInMinutes()) / 60, 1),
                    'n_lecture_days' => $venueLectures->map(fn (LectureSchedule $lecture) => $lecture->day?->value)->unique()->count(),
                    'n_courses' => $venueLectures->pluck('course_id')->unique()->count(),
                    'n_committees' => $venueCommittees->count(),
                    'n_committee_students' => (int) $venueCommittees->sum('members_count'),
                    'n_peak_students' => $peak,
                    'n_fill_rate' => $venueCommittees->isNotEmpty() && $capacity > 0 ? self::formatDecimal($peak / $capacity * 100, 1) : '',
                    'n_exam_sessions' => (int) $venueCommittees->sum(fn (ExamCommittee $committee) => $committee->sessions->count()),
                    'n_exam_days' => $examDates->count(),
                    'over_capacity' => $overCount > 0 ? "⚠ {$overCount} لجنة" : '',
                    '_over' => $overCount > 0,
                ];
            })
            ->filter(fn (array $row) => match ($this->usage) {
                'lectures' => $row['n_lectures'] > 0,
                'exams' => $row['n_committees'] > 0,
                'unused' => $row['n_lectures'] === 0 && $row['n_committees'] === 0,
                'over' => $row['_over'],
                default => true,
            })
            ->values()
            ->all();
    }

    public function summary(array $rows): array
    {
        $rows = collect($rows);

        return [
            'عدد القاعات' => number_format($rows->count()),
            'إجمالي السعة' => number_format($rows->sum('n_capacity')),
            'قاعات عليها محاضرات' => number_format($rows->where('n_lectures', '>', 0)->count()),
            'ساعات المحاضرات أسبوعياً' => self::formatDecimal($rows->sum(fn (array $row) => (float) $row['n_lecture_hours']), 1),
            'قاعات عليها لجان' => number_format($rows->where('n_committees', '>', 0)->count()),
            'طلاب اللجان' => number_format($rows->sum('n_committee_students')),
            'قاعات غير مستخدمة' => number_format($rows->filter(fn (array $row) => $row['n_lectures'] === 0 && $row['n_committees'] === 0)->count()),
        ];
    }

    /**
     * Weekly lecture sessions of the term's courses, grouped by venue. Sessions without a year belong to every year.
     *
     * @return Collection<int, Collection<int, LectureSchedule>>
     */
    private function lecturesByVenue(): Collection
    {
        $courseSemester = CourseSemesterMapper::toArabic($this->selectedSemester());

        return LectureSchedule::query()
            ->where(fn (Builder $q) => $q->where('year_id', $this->yearId)->orWhereNull('year_id'))
            ->whereHas('course', fn (Builder $q) => $q->where('semester', $courseSemester))
            ->get(['id', 'venue_id', 'course_id', 'day', 'start_time', 'end_time'])
            ->groupBy('venue_id');
    }

    /**
     * The term's exam committees with their member counts and sessions, grouped by venue.
     *
     * @return Collection<int, Collection<int, ExamCommittee>>
     */
    private function committeesByVenue(): Collection
    {
        return ExamCommittee::query()
            ->where('year_id', $this->yearId)
            ->where('semester', $this->selectedSemester()?->value)
            ->withCount('members')
            ->with('sessions:id,exam_committee_id,exam_date')
            ->get()
            ->groupBy('venue_id');
    }
}
