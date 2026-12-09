<?php

namespace App\Livewire\Instructor\Exam;

use App\Enums\ExamResultVisibility;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Instructor;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\ExamAttemptService;
use App\Services\Platform\ExamReportService;
use App\Services\StudentNotifier;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Results extends Component
{
    #[Locked]
    public int $examId = 0;

    #[Url(except: 'attempts')]
    public string $view = 'attempts';

    public string $search = '';

    public function mount(int $exam): void
    {
        $model = Exam::find($exam);

        if ($model === null || ! $this->canManage($model)) {
            session()->flash('error', 'لا يمكنك عرض نتائج هذا الامتحان.');
            $this->redirectRoute('instructor.home');

            return;
        }

        $this->examId = $model->id;
    }

    public function releaseResults(): void
    {
        $exam = $this->exam();
        $exam->update(['results_released_at' => now(), 'result_visibility' => ExamResultVisibility::MANUAL]);
        app(StudentNotifier::class)->examResultsReleased($exam);
        $this->dispatch('toast', message: 'تم إعلان النتيجة للطلاب', type: 'success');
    }

    public function hideResults(): void
    {
        $exam = $this->exam();
        $exam->update(['results_released_at' => null, 'result_visibility' => ExamResultVisibility::MANUAL]);
        $this->dispatch('toast', message: 'تم إخفاء النتيجة عن الطلاب', type: 'success');
    }

    public function resetAttempt(int $attemptId, ExamAttemptService $service): void
    {
        $exam = $this->exam();
        $attempt = ExamAttempt::query()->where('exam_id', $exam->id)->whereKey($attemptId)->firstOrFail();

        if ($exam->hasEnded()) {
            $this->dispatch('toast', message: 'انتهى موعد الامتحان؛ مدّد موعد النهاية أولًا ليتمكن الطالب من إعادة الدخول.', type: 'warning');

            return;
        }

        $service->reset($attempt, 'instructor:'.$this->instructor()->id);
        $this->dispatch('toast', message: 'تم فتح الامتحان للطالب مرة أخرى', type: 'success');
    }

    private function exam(): Exam
    {
        $exam = Exam::with('course:id,code,name')->findOrFail($this->examId);
        abort_unless($this->canManage($exam), 403);

        return $exam;
    }

    private function canManage(Exam $exam): bool
    {
        return app(CourseAccessService::class)->instructorTeaches($this->instructor(), $exam->course_id, new AcademicTerm($exam->year_id, $exam->semester));
    }

    private function instructor(): Instructor
    {
        return auth('instructor')->user();
    }

    public function render(ExamReportService $reports): View
    {
        $exam = Exam::with('course:id,code,name')->find($this->examId);

        if ($exam === null || ! $this->canManage($exam)) {
            return view('livewire.instructor.unavailable')->extends('instructor.layouts.platform', ['title' => 'غير متاح'])->section('content');
        }

        $reports->refresh($exam);
        $attempts = $reports->attempts($exam);
        $counted = $reports->countedAttempts($exam);
        $filtered = $this->search === '' ? $attempts : $attempts->filter(fn (ExamAttempt $attempt) => str_contains((string) $attempt->student?->name, $this->search) || str_contains((string) $attempt->student?->username, $this->search));

        return view('livewire.shared.exam-results', [
            'exam' => $exam,
            'summary' => $reports->summary($exam, $counted),
            'countedIds' => $counted->pluck('id'),
            'attempts' => $filtered,
            'analysis' => $this->view === 'analysis' ? $reports->questionAnalysis($exam) : collect(),
            'absentees' => $this->view === 'absent' ? $reports->absentees($exam) : collect(),
            'canReset' => true,
            'attemptRoute' => 'instructor.attempts.show',
            'exportUrl' => route('instructor.exams.export', $exam),
            'backUrl' => route('instructor.courses.exams', [$exam->course_id, 'term' => $exam->year_id.':'.$exam->semester->value]),
            'backLabel' => 'امتحانات '.$exam->course?->name,
        ])->extends('instructor.layouts.platform', ['title' => 'نتائج '.$exam->title])->section('content');
    }
}
