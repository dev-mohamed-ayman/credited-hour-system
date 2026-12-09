<?php

namespace App\Services\Platform;

use App\Enums\ExamAttemptStatus;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\ExamAttemptQuestion;
use App\Models\Question;
use App\Models\Student;
use App\Support\AcademicTerm;
use Illuminate\Support\Collection;

/**
 * Statistics and listings for an exam's results (instructor + admin views, Excel export).
 */
class ExamReportService
{
    public function __construct(private CourseAccessService $access, private ExamAttemptService $attempts) {}

    /**
     * Close any attempts whose time is up so the report is accurate.
     */
    public function refresh(Exam $exam): void
    {
        $exam->attempts()
            ->where('status', ExamAttemptStatus::IN_PROGRESS->value)
            ->where('expires_at', '<=', now()->subSeconds(ExamAttemptService::GRACE_SECONDS))
            ->get()
            ->each(fn (ExamAttempt $attempt) => $this->attempts->submit($attempt, expired: true));
    }

    /**
     * Every attempt, grouped visually by student then attempt number.
     *
     * @return Collection<int, ExamAttempt>
     */
    public function attempts(Exam $exam): Collection
    {
        return $exam->attempts()
            ->with('student:id,name,username,section_number')
            ->get()
            ->sortBy([fn (ExamAttempt $a, ExamAttempt $b) => strcmp((string) $a->student?->name, (string) $b->student?->name), ['attempt_number', 'asc']])
            ->values();
    }

    /**
     * Each student's attempts, keyed by student id.
     *
     * @return Collection<int, Collection<int, ExamAttempt>>
     */
    public function attemptsByStudent(Exam $exam): Collection
    {
        return $this->attempts($exam)->groupBy('student_id');
    }

    /**
     * One attempt per student: the one that counts (highest score, or the open one while solving).
     *
     * @return Collection<int, ExamAttempt>
     */
    public function countedAttempts(Exam $exam): Collection
    {
        return $this->attemptsByStudent($exam)
            ->map(fn (Collection $attempts) => ExamAttemptService::countedAttempt($attempts))
            ->values();
    }

    /**
     * Registered (approved) students who never started.
     *
     * @return Collection<int, Student>
     */
    public function absentees(Exam $exam): Collection
    {
        return $this->access->courseStudents($exam->course_id, new AcademicTerm($exam->year_id, $exam->semester))
            ->whereNotIn('id', $exam->attempts()->select('student_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'section_number']);
    }

    /**
     * @param  Collection<int, ExamAttempt>  $attempts  one counted attempt per student
     * @return array{registered: int, started: int, submitted: int, in_progress: int, average: ?float, highest: ?float, lowest: ?float, pass_rate: ?int}
     */
    public function summary(Exam $exam, Collection $attempts): array
    {
        $finished = $attempts->filter(fn (ExamAttempt $attempt) => $attempt->isFinished());
        $scores = $finished->pluck('score')->map(fn ($score) => (float) $score);
        $passMark = (float) $exam->total_marks / 2;

        return [
            'registered' => $this->access->courseStudents($exam->course_id, new AcademicTerm($exam->year_id, $exam->semester))->count(),
            'started' => $attempts->count(),
            'submitted' => $finished->count(),
            'in_progress' => $attempts->count() - $finished->count(),
            'average' => $scores->isEmpty() ? null : round($scores->avg(), 2),
            'highest' => $scores->isEmpty() ? null : $scores->max(),
            'lowest' => $scores->isEmpty() ? null : $scores->min(),
            'pass_rate' => $scores->isEmpty() ? null : (int) round($scores->filter(fn (float $score) => $score >= $passMark)->count() / $scores->count() * 100),
        ];
    }

    /**
     * Per-question difficulty: how often each question was drawn and answered correctly.
     *
     * @return Collection<int, array{question_id: ?int, body: string, shown: int, answered: int, correct: int, rate: ?int}>
     */
    public function questionAnalysis(Exam $exam): Collection
    {
        $rows = ExamAttemptQuestion::query()
            ->whereIn('exam_attempt_id', $exam->attempts()->where('status', '!=', ExamAttemptStatus::IN_PROGRESS->value)->select('id'))
            ->selectRaw('question_id, count(*) as shown, sum(case when selected_option_id is not null then 1 else 0 end) as answered, sum(case when is_correct = 1 then 1 else 0 end) as correct')
            ->groupBy('question_id')
            ->get();

        $bodies = Question::withTrashed()->whereIn('id', $rows->pluck('question_id')->filter())->pluck('body', 'id');

        return $rows->map(fn ($row) => [
            'question_id' => $row->question_id,
            'body' => (string) ($bodies[$row->question_id] ?? 'سؤال محذوف'),
            'shown' => (int) $row->shown,
            'answered' => (int) $row->answered,
            'correct' => (int) $row->correct,
            'rate' => $row->shown > 0 ? (int) round($row->correct / $row->shown * 100) : null,
        ])->sortBy('rate')->values();
    }
}
