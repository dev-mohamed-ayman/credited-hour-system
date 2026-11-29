<?php

namespace App\Livewire\Instructor;

use App\Models\Instructor;
use App\Services\Platform\TimetableService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Timetable extends Component
{
    public function render(TimetableService $timetable): View
    {
        /** @var Instructor $instructor */
        $instructor = auth('instructor')->user();
        $term = AcademicTerm::current();
        $lectures = $term ? $timetable->forInstructor($instructor, $term) : collect();

        return view('livewire.shared.platform-timetable', [
            'term' => $term,
            'days' => $timetable->groupByDay($lectures),
            'lecturesCount' => $lectures->count(),
            'todayKey' => TimetableService::todayKey(),
            'subtitle' => null,
            'emptyTitle' => 'لا توجد محاضرات في جدولك',
            'emptyText' => 'سيظهر جدولك هنا بعد إسناد المواد إليك ونشر جدول المحاضرات.',
            'showSections' => true,
        ])->extends('instructor.layouts.platform', ['title' => 'جدولي'])->section('content');
    }
}
