<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Models\Level;
use App\Models\Registration;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\Year;
use App\Services\GpaCalculator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * كشوف الدرجات: a yearly result statement per student (every term's courses, scores,
 * grades and GPAs) ready to print, like chs control printStudentsGrade / printSummerGrade.
 */
class GradeSheets extends Component
{
    use WithPagination;

    public const PER_PAGE = 25;

    #[Url(except: null)]
    public ?int $yearId = null;

    #[Url(except: null)]
    public ?int $levelId = null;

    #[Url(except: null)]
    public ?int $specializationId = null;

    #[Url(except: '')]
    public string $semester = '';

    #[Url(except: '')]
    public string $search = '';

    public function mount(): void
    {
        $this->authorizeReport();
        $this->yearId ??= Year::current()?->id ?? Year::query()->latest('id')->value('id');
    }

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorizeReport();
        $calculator = app(GpaCalculator::class);

        $year = Year::query()->find($this->yearId);
        $students = $this->levelId && $year ? $this->students($year) : null;

        return view('livewire.admin.reports.grade-sheets', [
            'year' => $year,
            'sheets' => $students ? $students->getCollection()->map(fn (Student $student) => $this->sheet($student, $year, $calculator)) : collect(),
            'students' => $students,
            'years' => Year::query()->latest('id')->get(),
            'levels' => Level::query()->orderBy('id')->get(),
            'specializations' => Specialization::query()->orderBy('name')->get(),
            'canPrint' => auth()->user()->can('reports.export'),
        ])
            ->extends('admin.layouts.app')
            ->section('content');
    }

    /**
     * @return LengthAwarePaginator<int, Student>
     */
    private function students(Year $year): LengthAwarePaginator
    {
        $semesters = $this->selectedSemesters();

        return Student::query()
            ->where('students.level_id', $this->levelId)
            ->when($this->specializationId, fn (Builder $q) => $q->whereHas('department', fn (Builder $s) => $s->where('specialization_id', $this->specializationId)))
            ->when($this->search !== '', fn (Builder $q) => $q->where(fn (Builder $s) => $s
                ->where('students.username', 'like', '%'.$this->search.'%')
                ->orWhere('students.name', 'like', '%'.$this->search.'%')
                ->orWhere('students.seat_number', $this->search)))
            ->whereHas('registrations', fn (Builder $q) => $q
                ->where('year_id', $year->id)
                ->whereIn('semester', $semesters)
                ->whereNotIn('status', [RegistrationStatus::REJECTED->value, RegistrationStatus::CANCELLED->value]))
            ->with([
                'level', 'department.specialization',
                'transferEquivalencies' => fn ($query) => $query->with(['course', 'grade']),
                'registrations' => fn ($query) => $query
                    ->whereNotIn('status', [RegistrationStatus::REJECTED->value, RegistrationStatus::CANCELLED->value])
                    ->with(['year', 'courses.course', 'courses.grade']),
            ])
            ->orderByRaw('CASE WHEN students.seat_number IS NULL OR students.seat_number = \'\' THEN 1 ELSE 0 END')
            ->orderByRaw('CAST(students.seat_number AS SIGNED INTEGER)')
            ->orderBy('students.name')
            ->paginate(self::PER_PAGE);
    }

    /**
     * @return array{student: Student, terms: array<int, array<string, mixed>>, cumulative: array{gpa: float, total_hours: int, earned_hours: int, points: float}, year_hours: int, year_earned_hours: int}
     */
    private function sheet(Student $student, Year $year, GpaCalculator $calculator): array
    {
        $terms = [];

        foreach ($this->selectedSemesters() as $semesterValue) {
            $semester = Semester::from($semesterValue);
            $registration = $student->registrations->first(fn (Registration $registration) => $registration->year_id === $year->id && $registration->semester === $semester);

            if (! $registration || $registration->courses->isEmpty()) {
                continue;
            }

            $termGpa = $calculator->forCourses($registration->courses);

            $terms[] = [
                'label' => $semester->label(),
                'courses' => $registration->courses->sortBy(fn ($registrationCourse) => $registrationCourse->course?->code)->values(),
                'gpa' => $termGpa,
                'cumulative' => $calculator->cumulative($student, $year, $semester),
            ];
        }

        $cumulative = $calculator->cumulative($student, $year, Semester::SUMMER);

        return [
            'student' => $student,
            'terms' => $terms,
            'cumulative' => $cumulative,
            'year_hours' => collect($terms)->sum(fn (array $term) => $term['gpa']['total_hours']),
            'year_earned_hours' => collect($terms)->sum(fn (array $term) => $term['gpa']['earned_hours']),
        ];
    }

    /**
     * @return array<int, string>
     */
    private function selectedSemesters(): array
    {
        return Semester::tryFrom($this->semester)
            ? [$this->semester]
            : array_map(fn (Semester $semester) => $semester->value, Semester::cases());
    }

    private function authorizeReport(): void
    {
        abort_unless(auth()->user()->can('reports.grade_sheets'), 403);
    }
}
