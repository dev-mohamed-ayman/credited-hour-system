<?php

namespace App\Services\Platform;

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Models\CourseInstructor;
use App\Models\CourseMaterial;
use App\Models\Exam;
use App\Models\Instructor;
use App\Models\Registration;
use App\Models\Student;
use App\Models\Year;
use App\Support\AcademicTerm;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Single source of truth for who may see what on the learning platform.
 *
 * Students reach a course only through an APPROVED registration in that
 * term; instructors only through an admin assignment in that term.
 */
class CourseAccessService
{
    /**
     * @return Collection<int, int>
     */
    public function studentCourseIds(Student $student, AcademicTerm $term): Collection
    {
        return Registration::query()
            ->where('student_id', $student->id)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->where('status', RegistrationStatus::APPROVED->value)
            ->join('registration_courses', 'registration_courses.registration_id', '=', 'registrations.id')
            ->distinct()
            ->pluck('registration_courses.course_id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    public function studentCanAccessCourse(Student $student, int $courseId, AcademicTerm $term): bool
    {
        return $this->studentCourseIds($student, $term)->contains($courseId);
    }

    /**
     * Terms in which the student has an approved registration, newest first.
     *
     * @return Collection<int, AcademicTerm>
     */
    public function studentTerms(Student $student): Collection
    {
        $registrations = Registration::query()
            ->where('student_id', $student->id)
            ->where('status', RegistrationStatus::APPROVED->value)
            ->whereHas('courses')
            ->with('year:id,year')
            ->get(['id', 'year_id', 'semester']);

        return $registrations
            ->filter(fn (Registration $registration) => $registration->year !== null)
            ->sortByDesc(fn (Registration $registration) => [$registration->year_id, $registration->semester->order()])
            ->map(fn (Registration $registration) => new AcademicTerm($registration->year_id, $registration->semester, (string) $registration->year->year))
            ->unique(fn (AcademicTerm $term) => $term->key())
            ->values();
    }

    public function studentCanAccessMaterial(Student $student, CourseMaterial $material): bool
    {
        if (! $material->is_published || $material->trashed()) {
            return false;
        }

        return $this->studentCanAccessCourse($student, $material->course_id, new AcademicTerm($material->year_id, $material->semester));
    }

    /**
     * Platform exams are a current-term activity: archived terms never expose them.
     */
    public function studentCanAccessExam(Student $student, Exam $exam): bool
    {
        $current = AcademicTerm::current();
        $examTerm = new AcademicTerm($exam->year_id, $exam->semester);

        return $exam->isPublished()
            && ! $student->isPortalReadOnly()
            && $examTerm->equals($current)
            && $this->studentCanAccessCourse($student, $exam->course_id, $examTerm);
    }

    /**
     * @return Collection<int, int>
     */
    public function instructorCourseIds(Instructor $instructor, AcademicTerm $term): Collection
    {
        return CourseInstructor::query()
            ->where('instructor_id', $instructor->id)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->pluck('course_id')
            ->map(fn ($id) => (int) $id)
            ->values();
    }

    /**
     * Terms in which the instructor is assigned this course, newest first, in one query.
     *
     * @return Collection<int, AcademicTerm>
     */
    public function instructorCourseTerms(Instructor $instructor, int $courseId): Collection
    {
        $assignments = CourseInstructor::query()
            ->with('year:id,year')
            ->where('instructor_id', $instructor->id)
            ->where('course_id', $courseId)
            ->get(['year_id', 'semester']);

        return $assignments
            ->sortByDesc(fn (CourseInstructor $assignment) => [$assignment->year_id, $assignment->semester->order()])
            ->map(fn (CourseInstructor $assignment) => new AcademicTerm($assignment->year_id, $assignment->semester, (string) ($assignment->year?->year ?? '')))
            ->unique(fn (AcademicTerm $term) => $term->key())
            ->values();
    }

    public function instructorTeaches(Instructor $instructor, int $courseId, AcademicTerm $term): bool
    {
        return $this->instructorCourseIds($instructor, $term)->contains($courseId);
    }

    /**
     * Any term assignment of this course gives access to its question bank,
     * which outlives terms.
     */
    public function instructorEverTaught(Instructor $instructor, int $courseId): bool
    {
        return CourseInstructor::query()
            ->where('instructor_id', $instructor->id)
            ->where('course_id', $courseId)
            ->exists();
    }

    /**
     * @return Collection<int, AcademicTerm>
     */
    public function instructorTerms(Instructor $instructor): Collection
    {
        $years = Year::query()->pluck('year', 'id');

        return CourseInstructor::query()
            ->where('instructor_id', $instructor->id)
            ->get(['year_id', 'semester'])
            ->sortByDesc(fn (CourseInstructor $assignment) => [$assignment->year_id, $assignment->semester->order()])
            ->map(fn (CourseInstructor $assignment) => new AcademicTerm($assignment->year_id, $assignment->semester, (string) ($years[$assignment->year_id] ?? '')))
            ->unique(fn (AcademicTerm $term) => $term->key())
            ->values();
    }

    /**
     * Students with an approved registration of the course in the term.
     *
     * @return Builder<Student>
     */
    public function courseStudents(int $courseId, AcademicTerm $term): Builder
    {
        return Student::query()->whereIn('id', fn ($query) => $query->select('registrations.student_id')
            ->from('registrations')
            ->join('registration_courses', 'registration_courses.registration_id', '=', 'registrations.id')
            ->where('registration_courses.course_id', $courseId)
            ->where('registrations.year_id', $term->yearId)
            ->where('registrations.semester', $term->semester->value)
            ->where('registrations.status', RegistrationStatus::APPROVED->value));
    }

    /**
     * The number of students of each course in the term, in one query (what
     * courseStudents($courseId, $term)->count() gives for one course).
     *
     * @param  iterable<int, int>  $courseIds
     * @return array<int, int> course id => students
     */
    public function courseStudentCounts(iterable $courseIds, AcademicTerm $term): array
    {
        $courseIds = collect($courseIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($courseIds->isEmpty()) {
            return [];
        }

        $counts = Registration::query()
            ->join('registration_courses', 'registration_courses.registration_id', '=', 'registrations.id')
            ->join('students', 'students.id', '=', 'registrations.student_id')
            ->whereNull('students.deleted_at')
            ->whereIn('registration_courses.course_id', $courseIds)
            ->where('registrations.year_id', $term->yearId)
            ->where('registrations.semester', $term->semester->value)
            ->where('registrations.status', RegistrationStatus::APPROVED->value)
            ->groupBy('registration_courses.course_id')
            ->selectRaw('registration_courses.course_id as course_id, COUNT(DISTINCT registrations.student_id) as total')
            ->toBase()
            ->pluck('total', 'course_id');

        return $courseIds->mapWithKeys(fn (int $id) => [$id => (int) ($counts[$id] ?? 0)])->all();
    }

    public static function semesterOf(string|Semester $semester): Semester
    {
        return $semester instanceof Semester ? $semester : Semester::from($semester);
    }
}
