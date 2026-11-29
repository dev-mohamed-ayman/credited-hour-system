<?php

namespace App\Services\Platform;

use App\Enums\RegistrationStatus;
use App\Models\Course;
use App\Models\CourseInstructor;
use App\Models\CourseMaterial;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Registration;
use App\Models\Student;
use App\Support\AcademicTerm;
use Illuminate\Support\Collection;

/**
 * Read models for the student platform pages (courses, home feed, exams).
 */
class StudentPlatformService
{
    /**
     * Materials newer than this many days and never opened count as "new".
     */
    public const NEW_MATERIAL_DAYS = 14;

    public function __construct(private CourseAccessService $access) {}

    /**
     * @return Collection<int, array{course: Course, instructors: Collection<int, \App\Models\Instructor>, materials_count: int, new_count: int, next_exam: ?Exam}>
     */
    public function courseCards(Student $student, AcademicTerm $term): Collection
    {
        $courseIds = $this->access->studentCourseIds($student, $term);

        if ($courseIds->isEmpty()) {
            return collect();
        }

        $courses = Course::query()->whereIn('id', $courseIds)->orderBy('name')->get(['id', 'code', 'name', 'hours']);
        $instructors = $this->instructorsByCourse($courseIds, $term);

        $materials = $this->publishedMaterials($courseIds, $term)
            ->withExists(['views as viewed' => fn ($query) => $query->where('student_id', $student->id)])
            ->get(['id', 'course_id', 'published_at', 'created_at'])
            ->groupBy('course_id');

        $exams = $term->equals(AcademicTerm::current())
            ? $this->openOrUpcomingExams($student, $courseIds, $term)->groupBy('course_id')
            : collect();

        return $courses->map(fn (Course $course) => [
            'course' => $course,
            'instructors' => $instructors->get($course->id, collect()),
            'materials_count' => $materials->get($course->id, collect())->count(),
            'new_count' => $materials->get($course->id, collect())->filter(fn (CourseMaterial $material) => $this->isNew($material))->count(),
            'next_exam' => $exams->get($course->id, collect())->first(),
        ]);
    }

    /**
     * @param  Collection<int, int>  $courseIds
     * @return Collection<int, Collection<int, \App\Models\Instructor>>
     */
    public function instructorsByCourse(Collection $courseIds, AcademicTerm $term): Collection
    {
        return CourseInstructor::query()
            ->with('instructor')
            ->whereHas('instructor', fn ($query) => $query->where('is_active', true))
            ->whereIn('course_id', $courseIds)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->get()
            ->groupBy('course_id')
            ->map(fn (Collection $rows) => $rows->pluck('instructor'));
    }

    /**
     * @param  Collection<int, int>  $courseIds
     * @return \Illuminate\Database\Eloquent\Builder<CourseMaterial>
     */
    public function publishedMaterials(Collection $courseIds, AcademicTerm $term)
    {
        return CourseMaterial::query()
            ->whereIn('course_id', $courseIds)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->where('is_published', true);
    }

    /**
     * @return Collection<int, CourseMaterial>
     */
    public function recentMaterials(Student $student, AcademicTerm $term, int $limit = 5): Collection
    {
        $courseIds = $this->access->studentCourseIds($student, $term);

        if ($courseIds->isEmpty()) {
            return collect();
        }

        return $this->publishedMaterials($courseIds, $term)
            ->with('course:id,code,name')
            ->withExists(['views as viewed' => fn ($query) => $query->where('student_id', $student->id)])
            ->latest('published_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Published exams of the given courses that have not ended and that the
     * student has not finished, soonest first.
     *
     * @param  Collection<int, int>|null  $courseIds
     * @return Collection<int, Exam>
     */
    public function openOrUpcomingExams(Student $student, ?Collection $courseIds = null, ?AcademicTerm $term = null): Collection
    {
        $term ??= AcademicTerm::current();

        if ($term === null) {
            return collect();
        }

        $courseIds ??= $this->access->studentCourseIds($student, $term);

        if ($courseIds->isEmpty()) {
            return collect();
        }

        $finishedExamIds = ExamAttempt::query()
            ->where('student_id', $student->id)
            ->where('status', '!=', \App\Enums\ExamAttemptStatus::IN_PROGRESS->value)
            ->pluck('exam_id');

        return Exam::query()
            ->published()
            ->with('course:id,code,name')
            ->whereIn('course_id', $courseIds)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->where('ends_at', '>', now())
            ->whereNotIn('id', $finishedExamIds)
            ->orderBy('starts_at')
            ->get();
    }

    public function isNew(CourseMaterial $material): bool
    {
        return ! $material->getAttribute('viewed')
            && ($material->published_at ?? $material->created_at)?->gt(now()->subDays(self::NEW_MATERIAL_DAYS));
    }

    public function currentRegistrationStatus(Student $student, AcademicTerm $term): ?RegistrationStatus
    {
        return Registration::query()
            ->where('student_id', $student->id)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->value('status');
    }
}
