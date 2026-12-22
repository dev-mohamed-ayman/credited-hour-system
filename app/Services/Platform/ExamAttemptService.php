<?php

namespace App\Services\Platform;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamViolationType;
use App\Enums\QuestionType;
use App\Exceptions\ExamAccessException;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptQuestion;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Student;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Server-authoritative exam engine: question drawing, timing, answers and grading.
 *
 * The correct option of each drawn question lives only in
 * exam_attempt_questions.correct_option_id and never leaves the server.
 */
class ExamAttemptService
{
    /**
     * Seconds of network latency tolerated after expires_at before answers are refused.
     */
    public const GRACE_SECONDS = 5;

    /**
     * Counted violations closer together than this are treated as one.
     */
    public const VIOLATION_DEBOUNCE_SECONDS = 3;

    public const MAX_LOGGED_EVENTS = 300;

    public function __construct(private CourseAccessService $access) {}

    /**
     * Resume the student's open attempt on this device, or start their next allowed attempt.
     *
     * @throws ExamAccessException
     */
    public function start(Exam $exam, Student $student, string $deviceToken, ?string $ip = null, ?string $userAgent = null): ExamAttempt
    {
        $latest = $this->attemptFor($exam, $student);

        if ($latest !== null) {
            $latest = $this->finalizeIfExpired($latest);

            if (! $latest->isFinished()) {
                return $this->resume($latest, $deviceToken);
            }
        }

        $this->ensureCanStart($exam, $student);

        try {
            return DB::transaction(fn () => $this->createAttempt($exam, $student, $deviceToken, $ip, $userAgent));
        } catch (UniqueConstraintViolationException) {
            return $this->resume($this->attemptFor($exam, $student), $deviceToken);
        }
    }

    /**
     * The student's most recent attempt.
     */
    public function attemptFor(Exam $exam, Student $student): ?ExamAttempt
    {
        return ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->orderByDesc('attempt_number')
            ->first();
    }

    /**
     * @return Collection<int, ExamAttempt>
     */
    public function attemptsFor(Exam $exam, Student $student): Collection
    {
        return ExamAttempt::query()
            ->where('exam_id', $exam->id)
            ->where('student_id', $student->id)
            ->orderBy('attempt_number')
            ->get();
    }

    public function remainingAttempts(Exam $exam, Student $student): int
    {
        $used = ExamAttempt::query()->where('exam_id', $exam->id)->where('student_id', $student->id)->count();

        return max(0, $exam->max_attempts - $used);
    }

    /**
     * The attempt that stands for a student: the open one while solving, otherwise the highest score.
     *
     * @param  Collection<int, ExamAttempt>  $attempts
     */
    public static function countedAttempt(Collection $attempts): ?ExamAttempt
    {
        $finished = $attempts->filter(fn (ExamAttempt $attempt) => $attempt->isFinished());

        if ($finished->isEmpty()) {
            return $attempts->sortByDesc('attempt_number')->first();
        }

        return $finished
            ->sortBy([fn (ExamAttempt $a, ExamAttempt $b) => (float) $b->score <=> (float) $a->score, ['attempt_number', 'asc']])
            ->first();
    }

    /**
     * Whether the student can start right now (throws the reason when not).
     *
     * @throws ExamAccessException
     */
    public function ensureCanStart(Exam $exam, Student $student): void
    {
        if (! $this->access->studentCanAccessExam($student, $exam)) {
            throw new ExamAccessException('هذا الامتحان غير متاح لك.');
        }

        if ($exam->isUpcoming()) {
            throw new ExamAccessException('لم يبدأ الامتحان بعد، يبدأ '.$exam->starts_at->copy()->locale('ar')->translatedFormat('l j F — g:i A').'.');
        }

        if ($exam->hasEnded()) {
            throw new ExamAccessException('انتهى موعد هذا الامتحان.');
        }

        if ($this->remainingAttempts($exam, $student) === 0) {
            throw new ExamAccessException('استنفدت عدد المحاولات المتاحة لهذا الامتحان.');
        }

        if ($exam->eligibleQuestions()->count() < $exam->questions_count) {
            throw new ExamAccessException('الامتحان غير جاهز حاليًا، برجاء التواصل مع دكتور المادة.');
        }
    }

    /**
     * @throws ExamAccessException
     */
    private function resume(ExamAttempt $attempt, string $deviceToken): ExamAttempt
    {
        $attempt = $this->finalizeIfExpired($attempt);

        if ($attempt->isFinished()) {
            return $attempt;
        }

        if (! hash_equals((string) $attempt->session_token, $deviceToken)) {
            $attempt->forceFill([
                'session_token' => $deviceToken,
                'device_switches' => $attempt->device_switches + 1,
            ])->save();
        }

        return $attempt;
    }

    private function createAttempt(Exam $exam, Student $student, string $deviceToken, ?string $ip, ?string $userAgent): ExamAttempt
    {
        $questions = $exam->eligibleQuestions()
            ->with('options')
            ->inRandomOrder()
            ->limit($exam->questions_count)
            ->get();

        if ($questions->count() < $exam->questions_count) {
            throw new ExamAccessException('الامتحان غير جاهز حاليًا، برجاء التواصل مع دكتور المادة.');
        }

        $now = now();
        $expiresAt = $now->copy()->addMinutes($exam->duration_minutes);

        if ($expiresAt->gt($exam->ends_at)) {
            $expiresAt = $exam->ends_at->copy();
        }

        $attemptNumber = (int) ExamAttempt::query()->where('exam_id', $exam->id)->where('student_id', $student->id)->max('attempt_number') + 1;

        $attempt = ExamAttempt::create([
            'exam_id' => $exam->id,
            'student_id' => $student->id,
            'attempt_number' => $attemptNumber,
            'started_at' => $now,
            'expires_at' => $expiresAt,
            'status' => ExamAttemptStatus::IN_PROGRESS,
            'session_token' => $deviceToken,
            'ip' => $ip,
            'user_agent' => $userAgent ? Str::limit($userAgent, 250, '') : null,
        ]);

        foreach ($questions->values() as $index => $question) {
            /** @var Question $question */
            $options = $question->options;

            if ($exam->shuffle_options && $question->type !== QuestionType::TRUE_FALSE) {
                $options = $options->shuffle();
            }

            $attempt->questions()->create([
                'question_id' => $question->id,
                'sort_order' => $index + 1,
                'snapshot' => [
                    'type' => $question->type->value,
                    'body' => $question->body,
                    'options' => $options->map(fn (QuestionOption $option) => ['id' => $option->id, 'body' => $option->body])->values()->all(),
                ],
                'correct_option_id' => $options->firstWhere('is_correct', true)->id,
            ]);
        }

        return $attempt;
    }

    /**
     * Record (or clear, with null) the student's choice for one question.
     *
     * @throws ExamAccessException
     */
    public function answer(ExamAttempt $attempt, int $attemptQuestionId, ?int $optionId): ExamAttemptQuestion
    {
        $this->ensureWritable($attempt);

        $item = $attempt->questions()->whereKey($attemptQuestionId)->first();

        if ($item === null) {
            throw new ExamAccessException('السؤال غير موجود.');
        }

        if ($optionId !== null && ! collect($item->options())->pluck('id')->map(fn ($id) => (int) $id)->contains($optionId)) {
            throw new ExamAccessException('اختيار غير صالح.');
        }

        $item->forceFill([
            'selected_option_id' => $optionId,
            'answered_at' => $optionId === null ? null : now(),
        ])->save();

        return $item;
    }

    /**
     * @throws ExamAccessException
     */
    public function toggleFlag(ExamAttempt $attempt, int $attemptQuestionId): bool
    {
        $this->ensureWritable($attempt);

        $item = $attempt->questions()->whereKey($attemptQuestionId)->firstOrFail();
        $item->forceFill(['flagged' => ! $item->flagged])->save();

        return $item->flagged;
    }

    /**
     * Log an anti-cheating event; counted events auto-submit the attempt once the exam's limit is reached.
     *
     * Bursts are collapsed (switching tabs fires both blur and visibilitychange) and
     * the log is capped so a tampered client cannot flood it.
     */
    public function recordViolation(ExamAttempt $attempt, ExamViolationType $type): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $type) {
            $attempt = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($attempt->isFinished() || $attempt->events()->count() >= self::MAX_LOGGED_EVENTS) {
                return $attempt;
            }

            $recent = $attempt->events()->where('created_at', '>=', now()->subSeconds(self::VIOLATION_DEBOUNCE_SECONDS));
            $isDuplicate = $type->counts()
                ? $recent->clone()->where('counted', true)->exists()
                : $recent->clone()->where('type', $type->value)->exists();

            if ($isDuplicate || ($type->loggedOnce() && $attempt->events()->where('type', $type->value)->exists())) {
                return $attempt;
            }

            $attempt->events()->create(['type' => $type, 'counted' => $type->counts()]);

            if (! $type->counts()) {
                return $attempt;
            }

            $attempt->forceFill(['focus_lost_count' => $attempt->focus_lost_count + 1])->save();
            $limit = $attempt->exam()->value('max_violations');

            if ($limit !== null && $attempt->focus_lost_count >= $limit) {
                return $this->submit($attempt, terminated: true);
            }

            return $attempt;
        });
    }

    /**
     * Grade and close the attempt. Idempotent.
     */
    public function submit(ExamAttempt $attempt, bool $expired = false, bool $terminated = false): ExamAttempt
    {
        return DB::transaction(function () use ($attempt, $expired, $terminated) {
            $attempt = ExamAttempt::query()->whereKey($attempt->id)->lockForUpdate()->firstOrFail();

            if ($attempt->isFinished()) {
                return $attempt;
            }

            $attempt->loadMissing('exam');
            $items = $attempt->questions()->get();

            foreach ($items as $item) {
                $item->forceFill(['is_correct' => $item->selected_option_id !== null && $item->selected_option_id === $item->correct_option_id])->save();
            }

            $total = max($items->count(), 1);
            $correct = $items->where('is_correct', true)->count();

            $attempt->forceFill([
                'status' => match (true) {
                    $expired => ExamAttemptStatus::EXPIRED,
                    $terminated => ExamAttemptStatus::TERMINATED,
                    default => ExamAttemptStatus::SUBMITTED,
                },
                'submitted_at' => $expired ? $attempt->expires_at : now()->min($attempt->expires_at->copy()->addSeconds(self::GRACE_SECONDS)),
                'correct_count' => $correct,
                'score' => round($correct / $total * (float) $attempt->exam->total_marks, 2),
            ])->save();

            return $attempt;
        });
    }

    public function finalizeIfExpired(ExamAttempt $attempt): ExamAttempt
    {
        if (! $attempt->isFinished() && now()->gte($attempt->expires_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            return $this->submit($attempt, expired: true);
        }

        return $attempt;
    }

    /**
     * Close every abandoned attempt whose time ran out (scheduled every minute).
     */
    public function closeExpiredAttempts(): int
    {
        $closed = 0;

        ExamAttempt::query()
            ->where('status', ExamAttemptStatus::IN_PROGRESS->value)
            ->where('expires_at', '<=', now()->subSeconds(self::GRACE_SECONDS))
            ->chunkById(100, function ($attempts) use (&$closed) {
                foreach ($attempts as $attempt) {
                    $this->submit($attempt, expired: true);
                    $closed++;
                }
            });

        return $closed;
    }

    /**
     * Delete the attempt so it no longer counts against the student's limit (excused re-entry).
     */
    public function reset(ExamAttempt $attempt, string $resetBy): void
    {
        Log::info('Exam attempt reset', [
            'attempt_id' => $attempt->id,
            'exam_id' => $attempt->exam_id,
            'student_id' => $attempt->student_id,
            'score' => $attempt->score,
            'reset_by' => $resetBy,
        ]);

        $attempt->delete();
    }

    /**
     * @throws ExamAccessException
     */
    private function ensureWritable(ExamAttempt $attempt): void
    {
        if ($attempt->isFinished()) {
            throw new ExamAccessException('تم تسليم الامتحان بالفعل.');
        }

        if (now()->gte($attempt->expires_at->copy()->addSeconds(self::GRACE_SECONDS))) {
            $this->submit($attempt, expired: true);

            throw new ExamAccessException('انتهى وقت الامتحان وتم تسليم إجاباتك تلقائيًا.');
        }
    }
}
