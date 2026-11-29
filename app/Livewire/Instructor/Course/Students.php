<?php

namespace App\Livewire\Instructor\Course;

use App\Enums\ExamAttemptStatus;
use App\Livewire\Concerns\InteractsWithInstructorCourse;
use App\Models\CourseMaterial;
use App\Models\CourseMaterialView;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\Platform\CourseAccessService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Students extends Component
{
    use InteractsWithInstructorCourse;

    public string $search = '';

    public function mount(int $course): void
    {
        $this->bootCourse($course);
    }

    public function render(CourseAccessService $access): View
    {
        if (! $this->courseAccessible) {
            return $this->unavailableView();
        }

        $term = $this->term();

        $students = $access->courseStudents($this->courseId, $term)
            ->when($this->search, fn ($query) => $query->where(fn ($inner) => $inner->where('name', 'like', "%{$this->search}%")->orWhere('username', 'like', "%{$this->search}%")))
            ->orderBy('section_number')
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'section_number']);

        $materialIds = CourseMaterial::query()->where('course_id', $this->courseId)->where('year_id', $term->yearId)->where('semester', $term->semester->value)->where('is_published', true)->pluck('id');
        $examIds = Exam::query()->where('course_id', $this->courseId)->where('year_id', $term->yearId)->where('semester', $term->semester->value)->published()->pluck('id');

        $viewed = CourseMaterialView::query()->whereIn('course_material_id', $materialIds)->whereIn('student_id', $students->pluck('id'))
            ->selectRaw('student_id, count(*) as total, max(last_viewed_at) as last_seen')->groupBy('student_id')->get()->keyBy('student_id');

        $exams = ExamAttempt::query()->whereIn('exam_id', $examIds)->whereIn('student_id', $students->pluck('id'))->where('status', '!=', ExamAttemptStatus::IN_PROGRESS->value)
            ->selectRaw('student_id, count(*) as total, avg(score) as average')->groupBy('student_id')->get()->keyBy('student_id');

        return view('livewire.instructor.course.students', [
            ...$this->courseHeaderData('students'),
            'students' => $students,
            'viewed' => $viewed,
            'examStats' => $exams,
            'materialsCount' => $materialIds->count(),
            'examsCount' => $examIds->count(),
        ])->extends('instructor.layouts.platform', ['title' => 'طلاب المادة'])->section('content');
    }
}
