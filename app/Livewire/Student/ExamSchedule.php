<?php

namespace App\Livewire\Student;

use App\Models\Year;
use App\Services\ExamScheduleService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class ExamSchedule extends Component
{
    public function render(): View
    {
        $student = auth()->guard('student')->user();
        $year = Year::current();
        $semester = $year?->getCurrentSemester();

        $timetable = $student !== null && $year !== null && $semester !== null
            ? app(ExamScheduleService::class)->studentTimetable($student, $year, $semester)
            : ['membership' => null, 'sessions' => collect(), 'unscheduled' => collect()];

        $standalone = request()->routeIs('student.exam-schedule');

        $view = view('livewire.student.exam-schedule', [
            'standalone' => $standalone,
            'membership' => $timetable['membership'],
            'sessions' => $timetable['sessions'],
            'unscheduled' => $timetable['unscheduled'],
            'semester' => $semester,
        ]);

        return $standalone
            ? $view->extends('student.layouts.platform', ['title' => 'جدول الامتحانات النهائية'])->section('content')
            : $view;
    }
}
