<?php

namespace App\Livewire\Admin\Instructor;

use App\Models\Course;
use App\Models\CourseInstructor;
use App\Models\Instructor;
use App\Models\Level;
use App\Models\Specialization;
use App\Support\AcademicTerm;
use App\Support\CourseSemesterMapper;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class CourseAssignments extends Component
{
    #[Url(as: 'term')]
    public string $termKey = '';

    #[Url(except: '')]
    public string $specialization_id = '';

    #[Url(except: '')]
    public string $level_id = '';

    #[Url(except: '')]
    public string $search = '';

    public bool $onlyTermCourses = true;

    public ?int $editingCourseId = null;

    /**
     * @var list<int|string>
     */
    public array $editingInstructorIds = [];

    public string $instructorSearch = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('instructors.assign_courses'), 403);

        if (AcademicTerm::fromKey($this->termKey) === null) {
            $this->termKey = AcademicTerm::current()?->key() ?? (array_key_first(AcademicTerm::options()) ?? '');
        }
    }

    private function term(): ?AcademicTerm
    {
        return AcademicTerm::fromKey($this->termKey);
    }

    public function edit(int $courseId): void
    {
        $term = $this->term();
        abort_if($term === null, 404);

        $this->editingCourseId = Course::findOrFail($courseId)->id;
        $this->instructorSearch = '';
        $this->editingInstructorIds = CourseInstructor::query()
            ->where('course_id', $courseId)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->pluck('instructor_id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingCourseId', 'editingInstructorIds', 'instructorSearch']);
    }

    public function saveAssignment(): void
    {
        abort_unless(auth()->user()->can('instructors.assign_courses'), 403);

        $term = $this->term();

        if ($term === null || $this->editingCourseId === null) {
            return;
        }

        $this->validate(['editingInstructorIds.*' => 'integer|exists:instructors,id']);

        $selected = collect($this->editingInstructorIds)->map(fn ($id) => (int) $id)->unique();

        DB::transaction(function () use ($term, $selected) {
            CourseInstructor::query()
                ->where('course_id', $this->editingCourseId)
                ->where('year_id', $term->yearId)
                ->where('semester', $term->semester->value)
                ->whereNotIn('instructor_id', $selected)
                ->delete();

            foreach ($selected as $instructorId) {
                CourseInstructor::firstOrCreate([
                    'course_id' => $this->editingCourseId,
                    'instructor_id' => $instructorId,
                    'year_id' => $term->yearId,
                    'semester' => $term->semester->value,
                ]);
            }
        });

        $this->cancelEdit();
        $this->dispatch('toast', message: 'تم حفظ دكاترة المادة', type: 'success');
    }

    public function copyFromPreviousTerm(): void
    {
        abort_unless(auth()->user()->can('instructors.assign_courses'), 403);

        $term = $this->term();
        $previous = $term?->previous();

        if ($previous === null) {
            $this->dispatch('toast', message: 'لا يوجد ترم سابق للنسخ منه', type: 'warning');

            return;
        }

        $copied = 0;

        DB::transaction(function () use ($term, $previous, &$copied) {
            $rows = CourseInstructor::query()
                ->where('year_id', $previous->yearId)
                ->where('semester', $previous->semester->value)
                ->whereHas('instructor')
                ->get(['course_id', 'instructor_id']);

            foreach ($rows as $row) {
                $assignment = CourseInstructor::firstOrCreate([
                    'course_id' => $row->course_id,
                    'instructor_id' => $row->instructor_id,
                    'year_id' => $term->yearId,
                    'semester' => $term->semester->value,
                ]);

                $copied += $assignment->wasRecentlyCreated ? 1 : 0;
            }
        });

        $this->dispatch('toast', message: $copied > 0 ? "تم نسخ {$copied} تعيين من {$previous->label()}" : 'لا توجد تعيينات جديدة للنسخ', type: $copied > 0 ? 'success' : 'info');
    }

    public function render(): View
    {
        $term = $this->term();

        $courses = Course::query()
            ->with('specialization:id,name', 'level:id,name')
            ->where('is_active', true)
            ->when($this->specialization_id, fn ($query) => $query->where('specialization_id', $this->specialization_id))
            ->when($this->level_id, fn ($query) => $query->where('level_id', $this->level_id))
            ->when($this->search, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('code', 'like', "%{$this->search}%")))
            ->when($this->onlyTermCourses && $term && $term->semester, fn ($query) => $query->where('semester', CourseSemesterMapper::toArabic($term->semester)))
            ->orderBy('code')
            ->get();

        $assignments = $term === null ? collect() : CourseInstructor::query()
            ->with('instructor')
            ->whereHas('instructor')
            ->whereIn('course_id', $courses->pluck('id'))
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->get()
            ->groupBy('course_id');

        $instructors = $this->editingCourseId === null ? collect() : Instructor::query()
            ->when($this->instructorSearch, fn ($query) => $query->where('name', 'like', "%{$this->instructorSearch}%"))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        return view('livewire.admin.instructor.course-assignments', [
            'term' => $term,
            'terms' => AcademicTerm::options(),
            'courses' => $courses,
            'assignments' => $assignments,
            'specializations' => Specialization::orderBy('name')->get(['id', 'name']),
            'levels' => Level::orderBy('id')->get(['id', 'name']),
            'instructors' => $instructors,
            'editingCourse' => $this->editingCourseId ? $courses->firstWhere('id', $this->editingCourseId) ?? Course::find($this->editingCourseId) : null,
            'unassignedCount' => $courses->filter(fn (Course $course) => ! $assignments->has($course->id))->count(),
        ])->extends('admin.layouts.app')->section('content');
    }
}
