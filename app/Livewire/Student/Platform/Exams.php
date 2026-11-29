<?php

namespace App\Livewire\Student\Platform;

use App\Models\Exam;
use App\Models\ExamAttempt;
use App\Models\Student;
use App\Services\Platform\CourseAccessService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Exams extends Component
{
    public function render(CourseAccessService $access): View
    {
        /** @var Student $student */
        $student = auth('student')->user();
        $term = AcademicTerm::current();
        $courseIds = $term ? $access->studentCourseIds($student, $term) : collect();

        $exams = $courseIds->isEmpty() ? collect() : Exam::query()
            ->published()
            ->with('course:id,code,name')
            ->whereIn('course_id', $courseIds)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->orderBy('starts_at')
            ->get();

        $attempts = $exams->isEmpty() ? collect() : ExamAttempt::query()
            ->where('student_id', $student->id)
            ->whereIn('exam_id', $exams->pluck('id'))
            ->get()
            ->keyBy('exam_id');

        $groups = [
            'available' => $exams->filter(fn (Exam $exam) => ($attempts->has($exam->id) && ! $attempts[$exam->id]->isFinished() && ! $attempts[$exam->id]->hasExpired())
                || (! $attempts->has($exam->id) && $exam->isOpen())),
            'upcoming' => $exams->filter(fn (Exam $exam) => $exam->isUpcoming()),
        ];
        $groups['finished'] = $exams->reject(fn (Exam $exam) => $groups['available']->has($exam->getKey()) || $groups['upcoming']->has($exam->getKey()))->sortByDesc('ends_at');

        return view('livewire.student.platform.exams', [
            'term' => $term,
            'groups' => $groups,
            'attempts' => $attempts,
            'total' => $exams->count(),
        ])->extends('student.layouts.platform', ['title' => 'الامتحانات'])->section('content');
    }
}
