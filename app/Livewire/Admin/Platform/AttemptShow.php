<?php

namespace App\Livewire\Admin\Platform;

use App\Models\ExamAttempt;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AttemptShow extends Component
{
    #[Locked]
    public int $attemptId = 0;

    public function mount(ExamAttempt $attempt): void
    {
        abort_unless(auth()->user()->can('learning_platform.view'), 403);
        $this->attemptId = $attempt->id;
    }

    public function render(): View
    {
        $attempt = ExamAttempt::with(['exam.course:id,code,name', 'student:id,name,username,section_number', 'events'])->findOrFail($this->attemptId);

        return view('livewire.admin.platform.attempt-show', [
            'attempt' => $attempt,
            'exam' => $attempt->exam,
            'items' => $attempt->questions()->get()->makeVisible(['correct_option_id', 'is_correct']),
            'backUrl' => route('platform.exams.results', $attempt->exam_id),
        ])->extends('admin.layouts.app')->section('content');
    }
}
