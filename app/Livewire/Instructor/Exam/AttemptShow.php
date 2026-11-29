<?php

namespace App\Livewire\Instructor\Exam;

use App\Models\ExamAttempt;
use App\Services\Platform\CourseAccessService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AttemptShow extends Component
{
    #[Locked]
    public int $attemptId = 0;

    public function mount(int $attempt): void
    {
        $model = ExamAttempt::with('exam')->find($attempt);

        if ($model === null || ! $this->canView($model)) {
            session()->flash('error', 'لا يمكنك عرض هذه المحاولة.');
            $this->redirectRoute('instructor.home');

            return;
        }

        $this->attemptId = $model->id;
    }

    private function canView(ExamAttempt $attempt): bool
    {
        $exam = $attempt->exam;

        return $exam !== null && app(CourseAccessService::class)->instructorTeaches(auth('instructor')->user(), $exam->course_id, new AcademicTerm($exam->year_id, $exam->semester));
    }

    public function render(): View
    {
        $attempt = ExamAttempt::with(['exam.course:id,code,name', 'student:id,name,username,section_number', 'events'])->find($this->attemptId);

        if ($attempt === null || ! $this->canView($attempt)) {
            return view('livewire.instructor.unavailable')->extends('instructor.layouts.platform', ['title' => 'غير متاح'])->section('content');
        }

        return view('livewire.shared.attempt-show', [
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'items' => $attempt->questions()->get()->makeVisible(['correct_option_id', 'is_correct']),
            'backUrl' => route('instructor.exams.results', $attempt->exam_id),
        ])->extends('instructor.layouts.platform', ['title' => 'إجابات '.$attempt->student?->name])->section('content');
    }
}
