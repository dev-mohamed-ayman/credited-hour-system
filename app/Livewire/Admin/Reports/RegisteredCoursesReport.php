<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\RegistrationStatus;
use App\Enums\Student\StudentStatus;
use App\Models\Course;
use App\Models\ExamCommitteeStudent;
use App\Models\Registration;
use App\Models\Year;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * كشف الطلاب المسجلين / المسددين بالمواد: one row per student with a ✓ under every
 * course of the level they hold this term, and their courses from other levels
 * (مواد التخلف). Covers chs payingStudentsSubjectReport, registeredStudentsSubjectReport
 * and seatingNumberReport.
 */
class RegisteredCoursesReport extends TableReport
{
    public const MODE_PAID = 'paid';

    public const MODE_ALL = 'all';

    #[Url(except: self::MODE_PAID)]
    public string $mode = self::MODE_PAID;

    #[Url(except: '')]
    public string $enrolledOnly = '';

    /**
     * @var Collection<int, Registration>|null
     */
    private ?Collection $registrationsCache = null;

    public static function permission(): string
    {
        return 'registered_courses';
    }

    public function title(): string
    {
        return $this->mode === self::MODE_ALL ? 'كشف الطلاب المسجلين بالمواد' : 'كشف الطلاب المسددين بالمواد';
    }

    public function description(): string
    {
        return 'علامة ✓ تحت كل مادة من مواد الفرقة مسجلها الطالب في الترم، ومواد الفرق الأخرى (التخلف) في عمود منفصل.';
    }

    protected function filters(): array
    {
        return ['year', 'semester', 'level', 'specialization'];
    }

    protected function requiredFilters(): array
    {
        return ['year', 'semester', 'level'];
    }

    protected function extraFilters(): array
    {
        return [
            'mode' => ['label' => 'حالة التسجيل', 'options' => [
                self::MODE_PAID => 'المسددين (تسجيل معتمد)',
                self::MODE_ALL => 'كل المسجلين',
            ]],
            'enrolledOnly' => ['label' => 'الحالة الدراسية', 'options' => [
                '' => 'كل الطلاب',
                '1' => 'المقيدين فقط',
            ]],
        ];
    }

    public function columns(): array
    {
        $columns = [
            'n_seat_number' => 'رقم الجلوس',
            'username' => 'كود الطالب',
            'name' => 'الاسم',
            'n_section_number' => 'سكشن رقم',
            'study_status' => 'الحالة الدراسية',
            'registration_status' => 'حالة التسجيل',
        ];

        foreach ($this->levelCourses() as $course) {
            $columns['c_'.$course->id] = $course->name.' ('.$course->code.')';
        }

        $columns['other_courses'] = 'مواد من فرق أخرى (تخلف)';
        $columns['n_hours'] = 'الساعات';

        return $columns;
    }

    public function rows(): array
    {
        $levelCourseIds = $this->levelCourses()->pluck('id')->all();
        $seats = ExamCommitteeStudent::query()
            ->forTerm(Year::query()->find($this->yearId), $this->selectedSemester())
            ->pluck('seat_number', 'student_id');

        return $this->registrations()
            ->map(function (Registration $registration) use ($levelCourseIds, $seats) {
                $student = $registration->student;
                $row = [
                    '_id' => $registration->id,
                    'n_seat_number' => $seats[$student->id] ?? null,
                    'username' => $student->username,
                    'name' => $student->name,
                    'n_section_number' => $student->section_number,
                    'study_status' => $student->study_status?->label(),
                    'registration_status' => $registration->status?->label(),
                ];

                foreach ($levelCourseIds as $courseId) {
                    $row['c_'.$courseId] = $registration->courses->contains('course_id', $courseId) ? '✓' : '';
                }

                $row['other_courses'] = $registration->courses
                    ->reject(fn ($registrationCourse) => in_array($registrationCourse->course_id, $levelCourseIds, true))
                    ->map(fn ($registrationCourse) => $registrationCourse->course?->name.' ('.$registrationCourse->course?->code.')')
                    ->implode('، ');
                $row['n_hours'] = $registration->courses->sum(fn ($registrationCourse) => (int) $registrationCourse->course?->hours);

                return $row;
            })
            ->sortBy([['n_seat_number', 'asc'], ['name', 'asc']])
            ->values()
            ->all();
    }

    public function summary(array $rows): array
    {
        $summary = ['عدد الطلاب' => number_format(count($rows))];

        foreach ($this->levelCourses() as $course) {
            $count = collect($rows)->where('c_'.$course->id, '✓')->count();
            $summary[$course->code] = number_format($count).' طالب';
        }

        return $summary;
    }

    /**
     * @return Collection<int, Registration>
     */
    private function registrations(): Collection
    {
        return $this->registrationsCache ??= Registration::query()
            ->with(['student.department', 'courses.course'])
            ->where('year_id', $this->yearId)
            ->where('semester', $this->selectedSemester()?->value)
            ->whereIn('status', $this->mode === self::MODE_ALL
                ? [RegistrationStatus::PENDING->value, RegistrationStatus::APPROVED->value]
                : [RegistrationStatus::APPROVED->value])
            ->whereHas('student', function (Builder $query) {
                $this->filterStudents($query)
                    ->when($this->enrolledOnly === '1', fn (Builder $q) => $q->where('students.status', StudentStatus::REGISTERED->value));
            })
            ->get();
    }

    /**
     * Courses of the selected level that at least one listed student holds this term.
     *
     * @return Collection<int, Course>
     */
    private function levelCourses(): Collection
    {
        $courseIds = $this->registrations()->flatMap(fn (Registration $registration) => $registration->courses->pluck('course_id'))->unique();

        return Course::query()
            ->whereIn('id', $courseIds)
            ->where('level_id', $this->levelId)
            ->when($this->specializationId, fn (Builder $q) => $q->where(fn (Builder $c) => $c->where('specialization_id', $this->specializationId)->orWhereNull('specialization_id')))
            ->orderBy('code')
            ->get();
    }
}
