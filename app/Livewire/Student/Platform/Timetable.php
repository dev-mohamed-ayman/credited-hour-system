<?php

namespace App\Livewire\Student\Platform;

use App\Models\Student;
use App\Services\Platform\TimetableService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Timetable extends Component
{
    public function render(TimetableService $timetable): View
    {
        /** @var Student $student */
        $student = auth('student')->user();
        $term = AcademicTerm::current();
        $lectures = $term ? $timetable->forStudent($student, $term) : collect();

        return view('livewire.shared.platform-timetable', [
            'term' => $term,
            'days' => $timetable->groupByDay($lectures),
            'lecturesCount' => $lectures->count(),
            'todayKey' => TimetableService::todayKey(),
            'subtitle' => $student->section_number ? 'سكشن '.$student->section_number.($student->level ? ' · '.$student->level->name : '') : null,
            'emptyTitle' => 'لا توجد محاضرات في جدولك',
            'emptyText' => $student->section_number === null
                ? 'لم يتم توزيعك على سكشن بعد، وسيظهر جدولك فور توزيعك.'
                : 'سيظهر جدولك هنا بعد اعتماد تسجيل المقررات ونشر جدول المحاضرات.',
            'showSections' => false,
        ])->extends('student.layouts.platform', ['title' => 'جدولي الدراسي'])->section('content');
    }
}
