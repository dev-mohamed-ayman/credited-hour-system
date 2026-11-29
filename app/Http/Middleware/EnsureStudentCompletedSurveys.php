<?php

namespace App\Http\Middleware;

use App\Enums\ExamAttemptStatus;
use App\Models\ExamAttempt;
use App\Services\Platform\SurveyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureStudentCompletedSurveys
{
    public function __construct(private SurveyService $surveys) {}

    /**
     * Keep the student on the surveys page until every required course survey is answered.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $student = $request->user('student');

        if ($student === null || $this->isInsideRunningExam($request) || ! $this->surveys->hasPending($student)) {
            return $next($request);
        }

        if ($request->isMethod('GET') && ! $request->expectsJson()) {
            return redirect()->route('student.surveys');
        }

        abort(403, 'برجاء الإجابة على الاستبيانات المطلوبة أولًا.');
    }

    /**
     * A survey published mid-exam must never interrupt an attempt already in progress.
     */
    private function isInsideRunningExam(Request $request): bool
    {
        if (! $request->routeIs('student.exams.take')) {
            return false;
        }

        $examId = $request->route('exam');

        return ExamAttempt::query()
            ->where('exam_id', is_object($examId) ? $examId->getKey() : (int) $examId)
            ->where('student_id', $request->user('student')->id)
            ->where('status', ExamAttemptStatus::IN_PROGRESS->value)
            ->exists();
    }
}
