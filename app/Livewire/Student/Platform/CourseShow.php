<?php

namespace App\Livewire\Student\Platform;

use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\ExamAttemptService;
use App\Services\Platform\StudentPlatformService;
use App\Services\Platform\TimetableService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class CourseShow extends Component
{
    #[Locked]
    public int $courseId;

    #[Url(as: 'term', except: '')]
    public string $termKey = '';

    #[Url(except: 'content')]
    public string $tab = 'content';

    public function mount(int $course, CourseAccessService $access): void
    {
        $term = AcademicTerm::fromKey($this->termKey) ?? AcademicTerm::current();

        /** @var Student $student */
        $student = auth('student')->user();

        if ($term === null || ! $access->studentCanAccessCourse($student, $course, $term)) {
            session()->flash('error', 'هذه المادة غير متاحة لك في الترم المحدد.');
            $this->redirectRoute('student.courses.index');

            return;
        }

        $this->courseId = $course;
        $this->termKey = $term->key();

        if (! in_array($this->tab, ['content', 'exams', 'about'], true)) {
            $this->tab = 'content';
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = in_array($tab, ['content', 'exams', 'about'], true) ? $tab : 'content';
    }

    public function render(StudentPlatformService $platform, TimetableService $timetable, CourseAccessService $access): View
    {
        /** @var Student $student */
        $student = auth('student')->user();
        $term = AcademicTerm::fromKey($this->termKey) ?? AcademicTerm::current();
        $course = Course::with('specialization:id,name', 'level:id,name')->find($this->courseId ?? 0);

        if ($course === null || $term === null || ! $access->studentCanAccessCourse($student, $course->id, $term)) {
            return view('livewire.student.platform.unavailable')->extends('student.layouts.platform', ['title' => 'غير متاح'])->section('content');
        }

        $isCurrent = $term->equals(AcademicTerm::current());

        $materials = $platform->publishedMaterials(collect([$course->id]), $term)
            ->with('course:id,allow_material_downloads')
            ->withExists(['views as viewed' => fn ($query) => $query->where('student_id', $student->id)])
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $exams = $isCurrent
            ? Exam::query()->published()->where('course_id', $course->id)->where('year_id', $term->yearId)->where('semester', $term->semester->value)->orderByDesc('starts_at')->get()
            : collect();

        $attemptGroups = $exams->isEmpty() ? collect() : ExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->get()
            ->groupBy('exam_id');

        $attempts = $attemptGroups->map(fn ($group) => ExamAttemptService::countedAttempt($group));
        $retakable = $exams
            ->filter(fn (Exam $exam) => $exam->isOpen()
                && $attempts->has($exam->id)
                && $attempts[$exam->id]->isFinished()
                && $attemptGroups[$exam->id]->count() < $exam->max_attempts)
            ->pluck('id');

        return view('livewire.student.platform.course-show', [
            'course' => $course,
            'term' => $term,
            'isCurrent' => $isCurrent,
            'sections' => $materials->groupBy(fn ($material) => $material->section_title ?: 'محتوى عام'),
            'materialsCount' => $materials->count(),
            'platform' => $platform,
            'exams' => $exams,
            'attempts' => $attempts,
            'retakable' => $retakable,
            'instructors' => $platform->instructorsByCourse(collect([$course->id]), $term)->get($course->id, collect()),
            'lectures' => $isCurrent ? $timetable->forStudent($student, $term)->where('course_id', $course->id)->sortBy(fn ($lecture) => [$lecture->day->order(), $lecture->start_time])->values() : collect(),
        ])->extends('student.layouts.platform', ['title' => $course->name])->section('content');
    }
}
