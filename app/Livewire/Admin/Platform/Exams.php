<?php

namespace App\Livewire\Admin\Platform;

use App\Enums\ExamAttemptStatus;
use App\Models\Exam;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Expression;
use Livewire\Attributes\Url;
use Livewire\Component;

class Exams extends Component
{
    #[Url(as: 'term')]
    public string $termKey = '';

    #[Url(except: '')]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('learning_platform.view'), 403);

        if (AcademicTerm::fromKey($this->termKey) === null) {
            $this->termKey = AcademicTerm::current()?->key() ?? (array_key_first(AcademicTerm::options()) ?? '');
        }
    }

    public function render(): View
    {
        $term = AcademicTerm::fromKey($this->termKey);

        $exams = $term === null ? collect() : Exam::query()
            ->with(['course:id,code,name', 'instructor:id,name,title'])
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->when($this->search, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('title', 'like', "%{$this->search}%")
                ->orWhereHas('course', fn ($course) => $course->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%"))))
            ->withCount('attempts')
            ->withAggregate(
                ['attempts as submitted_count' => fn ($query) => $query->where('status', '!=', ExamAttemptStatus::IN_PROGRESS->value)],
                new Expression('distinct exam_attempts.student_id'),
                'count'
            )
            ->withAvg('attempts', 'score')
            ->orderByDesc('starts_at')
            ->get();

        return view('livewire.admin.platform.exams', [
            'term' => $term,
            'terms' => AcademicTerm::options(),
            'exams' => $exams,
        ])->extends('admin.layouts.app')->section('content');
    }
}
