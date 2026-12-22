<?php

namespace App\Services\Platform;

use App\Enums\SurveyQuestionType;
use App\Models\Course;
use App\Models\Student;
use App\Models\Survey;
use App\Models\SurveyQuestion;
use App\Models\SurveyResponse;
use App\Support\AcademicTerm;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Course surveys: which ones a student still owes, recording answers, and results.
 */
class SurveyService
{
    public function __construct(private CourseAccessService $access) {}

    /**
     * Open surveys of the current term attached to the student's approved courses
     * that the student has not answered yet (one entry per survey × course).
     *
     * @return Collection<int, array{survey: Survey, course: Course}>
     */
    public function pendingFor(Student $student): Collection
    {
        $cacheKey = 'platform.pending_surveys.'.$student->id;
        $attributes = request()->attributes;

        if ($attributes->has($cacheKey)) {
            return $attributes->get($cacheKey);
        }

        $pending = $this->computePending($student);
        $attributes->set($cacheKey, $pending);

        return $pending;
    }

    /**
     * @return Collection<int, array{survey: Survey, course: Course}>
     */
    private function computePending(Student $student): Collection
    {
        $term = AcademicTerm::current();

        if ($term === null || $student->isPortalReadOnly()) {
            return collect();
        }

        $courseIds = $this->access->studentCourseIds($student, $term);

        if ($courseIds->isEmpty()) {
            return collect();
        }

        $surveys = Survey::query()
            ->open()
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->whereHas('questions')
            ->with(['courses' => fn ($query) => $query->whereIn('courses.id', $courseIds)->orderBy('name')])
            ->orderBy('id')
            ->get();

        $answered = SurveyResponse::query()
            ->where('student_id', $student->id)
            ->whereIn('survey_id', $surveys->pluck('id'))
            ->get(['survey_id', 'course_id'])
            ->map(fn (SurveyResponse $response) => $response->survey_id.':'.$response->course_id)
            ->flip();

        $pending = collect();

        foreach ($surveys as $survey) {
            foreach ($survey->courses as $course) {
                if (! $answered->has($survey->id.':'.$course->id)) {
                    $pending->push(['survey' => $survey, 'course' => $course]);
                }
            }
        }

        return $pending;
    }

    public function hasPending(Student $student): bool
    {
        return $this->pendingFor($student)->isNotEmpty();
    }

    /**
     * @param  array<int|string, mixed>  $answers  question id => rating | option index | text
     *
     * @throws ValidationException
     */
    public function submit(Student $student, Survey $survey, Course $course, array $answers): SurveyResponse
    {
        $owed = $this->pendingFor($student)->contains(fn (array $item) => $item['survey']->id === $survey->id && $item['course']->id === $course->id);

        if (! $owed) {
            throw ValidationException::withMessages(['answers' => 'هذا الاستبيان غير مطلوب منك أو تمت الإجابة عليه بالفعل.']);
        }

        $questions = $survey->questions()->get();
        $rows = [];
        $errors = [];

        foreach ($questions as $question) {
            $value = $answers[$question->id] ?? null;
            $value = is_string($value) ? trim($value) : $value;
            $empty = $value === null || $value === '';

            if ($empty) {
                if ($question->is_required) {
                    $errors["answers.{$question->id}"] = 'هذا السؤال إجباري';
                }

                continue;
            }

            $row = $this->normalize($question, $value);

            if ($row === null) {
                $errors["answers.{$question->id}"] = 'إجابة غير صالحة';

                continue;
            }

            $rows[] = $row + ['survey_question_id' => $question->id];
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        try {
            return DB::transaction(function () use ($student, $survey, $course, $rows) {
                $response = SurveyResponse::create([
                    'survey_id' => $survey->id,
                    'course_id' => $course->id,
                    'student_id' => $student->id,
                    'submitted_at' => now(),
                ]);

                foreach ($rows as $row) {
                    $response->answers()->create($row);
                }

                request()->attributes->remove('platform.pending_surveys.'.$student->id);

                return $response;
            });
        } catch (UniqueConstraintViolationException) {
            request()->attributes->remove('platform.pending_surveys.'.$student->id);

            return SurveyResponse::where(['survey_id' => $survey->id, 'course_id' => $course->id, 'student_id' => $student->id])->firstOrFail();
        }
    }

    /**
     * @return array{rating?: int, option_index?: int, text?: string}|null
     */
    private function normalize(SurveyQuestion $question, mixed $value): ?array
    {
        return match ($question->type) {
            SurveyQuestionType::RATING => (is_numeric($value) && (int) $value >= 1 && (int) $value <= 5) ? ['rating' => (int) $value] : null,
            SurveyQuestionType::CHOICE => (is_numeric($value) && array_key_exists((int) $value, $question->options ?? [])) ? ['option_index' => (int) $value] : null,
            SurveyQuestionType::TEXT => ['text' => mb_substr((string) $value, 0, 2000)],
        };
    }

    /**
     * Anonymous aggregate results, optionally limited to one course.
     *
     * @return array{responses: int, expected: int, questions: list<array<string, mixed>>}
     */
    public function results(Survey $survey, ?int $courseId = null): array
    {
        $responseIds = $survey->responses()->when($courseId, fn ($query) => $query->where('course_id', $courseId))->pluck('id');
        $questions = [];

        foreach ($survey->questions()->get() as $question) {
            $answers = $question->answers()->whereIn('survey_response_id', $responseIds);

            $entry = ['question' => $question, 'answered' => (clone $answers)->count()];

            if ($question->type === SurveyQuestionType::RATING) {
                $distribution = (clone $answers)->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
                $entry['average'] = $entry['answered'] > 0 ? round((clone $answers)->avg('rating'), 2) : null;
                $entry['distribution'] = collect(range(1, 5))->mapWithKeys(fn ($star) => [$star => (int) ($distribution[$star] ?? 0)])->all();
            } elseif ($question->type === SurveyQuestionType::CHOICE) {
                $counts = (clone $answers)->selectRaw('option_index, count(*) as total')->groupBy('option_index')->pluck('total', 'option_index');
                $entry['choices'] = collect($question->options ?? [])->map(fn ($label, $index) => ['label' => $label, 'count' => (int) ($counts[$index] ?? 0)])->all();
            } else {
                $entry['texts'] = (clone $answers)->whereNotNull('text')->latest('id')->limit(200)->pluck('text')->all();
            }

            $questions[] = $entry;
        }

        return [
            'responses' => $responseIds->count(),
            'expected' => $this->expectedResponses($survey, $courseId),
            'questions' => $questions,
        ];
    }

    /**
     * How many (student × course) answers the survey should collect.
     */
    public function expectedResponses(Survey $survey, ?int $courseId = null): int
    {
        return array_sum($this->expectedResponsesPerCourse($survey, $courseId));
    }

    /**
     * Expected answers for each course of the survey, counted in one query.
     *
     * @return array<int, int> course id => students
     */
    public function expectedResponsesPerCourse(Survey $survey, ?int $courseId = null): array
    {
        $courseIds = $survey->relationLoaded('courses')
            ? $survey->courses->pluck('id')
            : $survey->courses()->pluck('courses.id');

        if ($courseId !== null) {
            $courseIds = $courseIds->filter(fn ($id) => (int) $id === $courseId);
        }

        return $this->access->courseStudentCounts($courseIds, new AcademicTerm($survey->year_id, $survey->semester));
    }

    /**
     * Expected answers of several surveys with one count query per term.
     *
     * @param  Collection<int, Survey>  $surveys
     * @return Collection<int, int> survey id => expected answers
     */
    public function expectedResponsesForMany(Collection $surveys): Collection
    {
        $surveys->loadMissing('courses:id');
        $termKey = fn (Survey $survey): string => $survey->year_id.'|'.CourseAccessService::semesterOf($survey->semester)->value;

        $countsPerTerm = $surveys->groupBy($termKey)->map(fn (Collection $termSurveys) => $this->access->courseStudentCounts(
            $termSurveys->flatMap(fn (Survey $survey) => $survey->courses->pluck('id')),
            new AcademicTerm($termSurveys->first()->year_id, $termSurveys->first()->semester),
        ));

        return $surveys->mapWithKeys(fn (Survey $survey) => [
            $survey->id => $survey->courses->sum(fn (Course $course) => $countsPerTerm[$termKey($survey)][$course->id] ?? 0),
        ]);
    }
}
