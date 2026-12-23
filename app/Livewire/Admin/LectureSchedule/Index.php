<?php

namespace App\Livewire\Admin\LectureSchedule;

use App\Models\Course;
use App\Models\LectureSchedule;
use App\Models\Level;
use App\Models\Specialization;
use App\Models\Year;
use App\Services\LectureScheduleService;
use App\Support\CourseSemesterMapper;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Index extends Component
{
    public $specialization_id = '';

    public $level_id = '';

    /**
     * Course-catalog semester of the current term — fixed, never user-picked.
     */
    #[Locked]
    public $semester = '';

    public $course_id = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('lecture_schedules.view'), 403);

        $this->semester = CourseSemesterMapper::toArabic(Year::currentSemester()) ?? '';

        if (request()->filled('course')) {
            $this->course_id = (int) request()->integer('course');
        }
    }

    public function updatedSpecializationId(): void
    {
        $this->reset('level_id', 'course_id');
    }

    public function updatedLevelId(): void
    {
        $this->reset('course_id');
    }

    public function deleteSession($scheduleId): void
    {
        abort_unless(auth()->user()->can('lecture_schedules.delete'), 403);

        $schedule = LectureSchedule::findOrFail($scheduleId);
        $schedule->delete();

        $this->dispatch('toast', ['message' => 'تم حذف جلسة المحاضرة بنجاح', 'type' => 'success']);
    }

    public function render()
    {
        $courses = Course::query()
            ->with(['specialization', 'level'])
            ->when($this->specialization_id, fn ($query) => $query->where('specialization_id', $this->specialization_id))
            ->when($this->level_id, fn ($query) => $query->where('level_id', $this->level_id))
            ->when($this->semester, fn ($query) => $query->where('semester', $this->semester))
            ->orderBy('name')
            ->get();

        $selectedCourse = $this->course_id ? Course::find($this->course_id) : null;

        $sessions = collect();
        $flags = [];

        if ($selectedCourse !== null) {
            $sessions = LectureSchedule::with('venue')
                ->where('course_id', $selectedCourse->id)
                ->get()
                ->sortBy(fn (LectureSchedule $schedule) => [$schedule->day->order(), $schedule->start_time])
                ->values();

            $service = app(LectureScheduleService::class);
            $studentsPerSection = $sessions->isEmpty() ? [] : $service->distribution->studentsCountPerSection($selectedCourse->specialization_id, $selectedCourse->level_id);

            foreach ($sessions as $session) {
                $total = array_sum(array_map(
                    fn (int $sectionNumber) => $studentsPerSection[$sectionNumber] ?? 0,
                    $service->normalizeSectionNumbers($session->section_numbers ?? []),
                ));

                $flags[$session->id] = [
                    'total' => $total,
                    'over_capacity' => $session->venue->capacity !== null && $total > $session->venue->capacity,
                    'missing_sections' => empty($session->section_numbers),
                ];
            }
        }

        return view('livewire.admin.lecture-schedule.index', [
            'courses' => $courses,
            'specializations' => Specialization::all(),
            'levels' => Level::orderBy('id')->get(),
            'currentYear' => Year::current(),
            'selectedCourse' => $selectedCourse,
            'sessions' => $sessions,
            'flags' => $flags,
        ])->extends('admin.layouts.app')->section('content');
    }
}
