<?php

namespace App\Livewire\Instructor;

use App\Enums\ExamAttemptStatus;
use App\Models\Course;
use App\Models\CourseInstructor;
use App\Models\CourseMaterial;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Question;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\TimetableService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Expression;
use Livewire\Component;

class Home extends Component
{
    public function render(CourseAccessService $access, TimetableService $timetable): View
    {
        /** @var Instructor $instructor */
        $instructor = auth('instructor')->user();
        $term = AcademicTerm::current();
        $courseIds = $term ? $access->instructorCourseIds($instructor, $term) : collect();

        $courses = Course::query()->whereIn('id', $courseIds)->orderBy('name')->get(['id', 'code', 'name', 'hours']);

        $stats = collect();

        if ($courses->isNotEmpty()) {
            $ids = $courses->pluck('id');
            $countPerCourse = fn ($query) => $query->whereIn('course_id', $ids)
                ->selectRaw('course_id, count(*) as total')
                ->groupBy('course_id')
                ->toBase()
                ->pluck('total', 'course_id');

            $students = $access->courseStudentCounts($ids, $term);
            $materials = $countPerCourse(CourseMaterial::query()->where('year_id', $term->yearId)->where('semester', $term->semester->value));
            $questions = $countPerCourse(Question::query()->where('is_active', true));
            $exams = $countPerCourse(Exam::query()->where('year_id', $term->yearId)->where('semester', $term->semester->value));

            $stats = $courses->mapWithKeys(fn (Course $course) => [$course->id => [
                'students' => $students[$course->id] ?? 0,
                'materials' => (int) ($materials[$course->id] ?? 0),
                'questions' => (int) ($questions[$course->id] ?? 0),
                'exams' => (int) ($exams[$course->id] ?? 0),
            ]]);
        }

        $liveExams = $courseIds->isEmpty() ? collect() : Exam::query()
            ->published()
            ->with('course:id,code,name')
            ->whereIn('course_id', $courseIds)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->where('ends_at', '>', now())
            ->withAggregate('attempts as started_count', new Expression('distinct exam_attempts.student_id'), 'count')
            ->withAggregate(
                ['attempts as submitted_count' => fn ($query) => $query->where('status', '!=', ExamAttemptStatus::IN_PROGRESS->value)],
                new Expression('distinct exam_attempts.student_id'),
                'count'
            )
            ->orderBy('starts_at')
            ->get();

        $todayKey = TimetableService::todayKey();
        $todayLectures = ($term && $todayKey)
            ? $timetable->forInstructor($instructor, $term)->filter(fn ($lecture) => $lecture->day->value === $todayKey)->sortBy('start_time')->values()
            : collect();

        $previousCourses = CourseInstructor::query()
            ->with('course:id,code,name')
            ->where('instructor_id', $instructor->id)
            ->when($term, fn ($query) => $query->where(fn ($inner) => $inner->where('year_id', '!=', $term->yearId)->orWhere('semester', '!=', $term->semester->value)))
            ->latest('year_id')
            ->get()
            ->unique('course_id')
            ->reject(fn (CourseInstructor $assignment) => $courseIds->contains($assignment->course_id))
            ->take(8);

        return view('livewire.instructor.home', [
            'instructor' => $instructor,
            'term' => $term,
            'courses' => $courses,
            'stats' => $stats,
            'liveExams' => $liveExams,
            'todayLectures' => $todayLectures,
            'previousCourses' => $previousCourses,
        ])->extends('instructor.layouts.platform', ['title' => 'موادي'])->section('content');
    }
}
