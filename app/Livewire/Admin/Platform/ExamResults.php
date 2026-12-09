<?php

namespace App\Livewire\Admin\Platform;

use App\Enums\ExamResultVisibility;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Services\Platform\ExamAttemptService;
use App\Services\Platform\ExamReportService;
use App\Services\StudentNotifier;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class ExamResults extends Component
{
    #[Locked]
    public int $examId = 0;

    #[Url(except: 'attempts')]
    public string $view = 'attempts';

    public string $search = '';

    public function mount(Exam $exam): void
    {
        abort_unless(auth()->user()->can('learning_platform.view'), 403);
        $this->examId = $exam->id;
    }

    public function releaseResults(): void
    {
        abort_unless(auth()->user()->can('learning_platform.manage_exams'), 403);
        $exam = Exam::findOrFail($this->examId);
        $exam->update(['results_released_at' => now(), 'result_visibility' => ExamResultVisibility::MANUAL]);
        app(StudentNotifier::class)->examResultsReleased($exam);
        $this->dispatch('toast', message: 'تم إعلان النتيجة للطلاب', type: 'success');
    }

    public function hideResults(): void
    {
        abort_unless(auth()->user()->can('learning_platform.manage_exams'), 403);
        Exam::findOrFail($this->examId)->update(['results_released_at' => null, 'result_visibility' => ExamResultVisibility::MANUAL]);
        $this->dispatch('toast', message: 'تم إخفاء النتيجة عن الطلاب', type: 'success');
    }

    public function resetAttempt(int $attemptId, ExamAttemptService $service): void
    {
        abort_unless(auth()->user()->can('learning_platform.manage_exams'), 403);

        $exam = Exam::findOrFail($this->examId);
        $attempt = ExamAttempt::query()->where('exam_id', $exam->id)->whereKey($attemptId)->firstOrFail();

        if ($exam->hasEnded()) {
            $this->dispatch('toast', message: 'انتهى موعد الامتحان؛ اطلب من الدكتور تمديد موعد النهاية أولًا.', type: 'warning');

            return;
        }

        $service->reset($attempt, 'admin:'.auth()->id());
        $this->dispatch('toast', message: 'تم فتح الامتحان للطالب مرة أخرى', type: 'success');
    }

    public function render(ExamReportService $reports): View
    {
        $exam = Exam::with('course:id,code,name')->findOrFail($this->examId);
        $reports->refresh($exam);
        $attempts = $reports->attempts($exam);
        $counted = $reports->countedAttempts($exam);
        $filtered = $this->search === '' ? $attempts : $attempts->filter(fn (ExamAttempt $attempt) => str_contains((string) $attempt->student?->name, $this->search) || str_contains((string) $attempt->student?->username, $this->search));

        return view('livewire.admin.platform.exam-results', [
            'exam' => $exam,
            'summary' => $reports->summary($exam, $counted),
            'countedIds' => $counted->pluck('id'),
            'attempts' => $filtered,
            'analysis' => $this->view === 'analysis' ? $reports->questionAnalysis($exam) : collect(),
            'absentees' => $this->view === 'absent' ? $reports->absentees($exam) : collect(),
            'canReset' => auth()->user()->can('learning_platform.manage_exams'),
            'attemptRoute' => 'platform.attempts.show',
            'exportUrl' => route('platform.exams.export', $exam),
            'backUrl' => route('platform.exams'),
            'backLabel' => 'امتحانات المنصة',
        ])->extends('admin.layouts.app')->section('content');
    }
}
