<?php

namespace App\Livewire\Student\Platform;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamViolationType;
use App\Exceptions\ExamAccessException;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\ExamAttemptService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class ExamRoom extends Component
{
    private const DEVICE_SESSION_KEY = 'platform_exam_device';

    #[Locked]
    public int $examId;

    public function mount(int $exam, CourseAccessService $access): void
    {
        $model = Exam::find($exam);

        if ($model === null || ! $access->studentCanAccessExam($this->student(), $model)) {
            session()->flash('error', 'هذا الامتحان غير متاح لك.');
            $this->redirectRoute('student.exams.index');

            return;
        }

        $this->examId = $model->id;
    }

    public function start(ExamAttemptService $service): void
    {
        $exam = $this->exam();

        if ($exam === null) {
            $this->redirectRoute('student.exams.index');

            return;
        }

        try {
            $service->start($exam, $this->student(), $this->deviceToken(), request()->ip(), request()->userAgent());
        } catch (ExamAccessException $exception) {
            $this->dispatch('toast', message: $exception->getMessage(), type: 'error');

            return;
        }

        $this->redirectRoute('student.exams.take', $exam->id);
    }

    /**
     * Take the attempt back after it was opened from another device/browser.
     */
    public function continueHere(ExamAttemptService $service): void
    {
        $this->start($service);
    }

    /**
     * @return array{ok: bool, message?: string, locked?: bool}
     */
    #[Renderless]
    public function select(int $attemptQuestionId, ?int $optionId, ExamAttemptService $service): array
    {
        return $this->guarded(function (ExamAttempt $attempt) use ($service, $attemptQuestionId, $optionId) {
            $service->answer($attempt, $attemptQuestionId, $optionId);

            return ['ok' => true];
        });
    }

    /**
     * @return array{ok: bool, message?: string, locked?: bool, flagged?: bool}
     */
    #[Renderless]
    public function toggleFlag(int $attemptQuestionId, ExamAttemptService $service): array
    {
        return $this->guarded(fn (ExamAttempt $attempt) => ['ok' => true, 'flagged' => $service->toggleFlag($attempt, $attemptQuestionId)]);
    }

    /**
     * @return array{ok: bool, violations?: int, limit?: int|null, finished?: bool}
     */
    #[Renderless]
    public function reportViolation(string $type, ExamAttemptService $service): array
    {
        $violation = ExamViolationType::tryFrom($type);
        $attempt = $this->currentAttempt();

        if ($violation === null || $attempt === null || $attempt->isFinished() || ! $this->ownsDevice($attempt)) {
            return ['ok' => false, 'finished' => $attempt?->isFinished() ?? true];
        }

        $attempt = $service->recordViolation($attempt, $violation);

        if ($attempt->status === ExamAttemptStatus::TERMINATED) {
            session()->flash('error', 'تم تسليم الامتحان تلقائيًا بسبب تكرار الخروج من صفحة الامتحان.');
        }

        return [
            'ok' => true,
            'violations' => $attempt->focus_lost_count,
            'limit' => $attempt->exam()->value('max_violations'),
            'finished' => $attempt->isFinished(),
        ];
    }

    /**
     * Seconds left according to the server clock (used to re-sync the countdown).
     */
    #[Renderless]
    public function remaining(): int
    {
        return $this->currentAttempt()?->remainingSeconds() ?? 0;
    }

    public function submit(ExamAttemptService $service): void
    {
        $attempt = $this->currentAttempt();

        if ($attempt === null) {
            $this->redirectRoute('student.exams.take', $this->examId);

            return;
        }

        if (! $attempt->isFinished()) {
            if (! $this->ownsDevice($attempt)) {
                $this->dispatch('toast', message: 'الامتحان مفتوح على جهاز آخر.', type: 'warning');

                return;
            }

            $service->submit($attempt, expired: $attempt->hasExpired());
            session()->flash('success', 'تم تسليم الامتحان بنجاح');
        }

        $this->redirectRoute('student.exams.take', $this->examId);
    }

    /**
     * Called by the countdown when it reaches zero.
     */
    public function timeUp(ExamAttemptService $service): void
    {
        $attempt = $this->currentAttempt();

        if ($attempt !== null && ! $attempt->isFinished() && $attempt->hasExpired()) {
            $service->submit($attempt, expired: true);
            session()->flash('info', 'انتهى الوقت وتم تسليم إجاباتك تلقائيًا');
        }

        $this->redirectRoute('student.exams.take', $this->examId);
    }

    public function render(ExamAttemptService $service): View
    {
        $exam = $this->exam();
        $student = $this->student();

        if ($exam === null) {
            return view('livewire.student.platform.unavailable')->extends('student.layouts.platform', ['title' => 'غير متاح'])->section('content');
        }

        $attempt = $service->attemptFor($exam, $student);

        if ($attempt !== null) {
            $attempt = $service->finalizeIfExpired($attempt);
        }

        if ($attempt !== null && ! $attempt->isFinished()) {
            return view('livewire.student.platform.exam-room', [
                'exam' => $exam,
                'attempt' => $attempt,
                'items' => $attempt->questions()->get(),
                'remaining' => $attempt->remainingSeconds(),
                'ownsDevice' => $this->ownsDevice($attempt),
                'student' => $student,
            ])->extends('student.layouts.exam', ['title' => $exam->title])->section('content');
        }

        $finishedAttempts = $service->attemptsFor($exam, $student)->filter(fn (ExamAttempt $finished) => $finished->isFinished())->values();
        $remainingAttempts = $service->remainingAttempts($exam, $student);
        $startError = null;

        if ($remainingAttempts > 0) {
            try {
                $service->ensureCanStart($exam, $student);
            } catch (ExamAccessException $exception) {
                $startError = $exception->getMessage();
            }
        }

        $canStart = $remainingAttempts > 0 && $startError === null;
        $countedAttempt = ExamAttemptService::countedAttempt($finishedAttempts);
        $resultsVisible = $countedAttempt !== null && $exam->resultsVisible();

        return view('livewire.student.platform.exam-lobby', [
            'exam' => $exam,
            'attempt' => $countedAttempt,
            'finishedAttempts' => $finishedAttempts,
            'remainingAttempts' => $remainingAttempts,
            'canStart' => $canStart,
            'startError' => $startError,
            'resultsVisible' => $resultsVisible,
            'review' => ($resultsVisible && $exam->show_correct_answers && ! $canStart) ? $countedAttempt->questions()->get()->makeVisible(['correct_option_id', 'is_correct']) : collect(),
        ])->extends('student.layouts.platform', ['title' => $exam->title])->section('content');
    }

    /**
     * @param  callable(ExamAttempt): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private function guarded(callable $callback): array
    {
        $attempt = $this->currentAttempt();

        if ($attempt === null || $attempt->isFinished()) {
            return ['ok' => false, 'message' => 'تم تسليم الامتحان بالفعل.', 'finished' => true];
        }

        if (! $this->ownsDevice($attempt)) {
            return ['ok' => false, 'locked' => true, 'message' => 'تم فتح الامتحان من جهاز أو متصفح آخر.'];
        }

        try {
            return $callback($attempt);
        } catch (ExamAccessException $exception) {
            return ['ok' => false, 'message' => $exception->getMessage(), 'finished' => $attempt->fresh()?->isFinished() ?? true];
        }
    }

    private function exam(): ?Exam
    {
        $exam = Exam::with('course:id,code,name')->find($this->examId);

        return ($exam !== null && app(CourseAccessService::class)->studentCanAccessExam($this->student(), $exam)) ? $exam : null;
    }

    private function currentAttempt(): ?ExamAttempt
    {
        return ExamAttempt::query()->where('exam_id', $this->examId)->where('student_id', $this->student()->id)->orderByDesc('attempt_number')->first();
    }

    private function ownsDevice(ExamAttempt $attempt): bool
    {
        return hash_equals((string) $attempt->session_token, $this->deviceToken());
    }

    private function deviceToken(): string
    {
        $token = session(self::DEVICE_SESSION_KEY);

        if (! is_string($token) || $token === '') {
            $token = Str::random(40);
            session([self::DEVICE_SESSION_KEY => $token]);
        }

        return $token;
    }

    private function student(): Student
    {
        return auth('student')->user();
    }
}
