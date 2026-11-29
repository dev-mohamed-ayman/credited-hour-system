<?php

namespace App\Livewire\Student\Platform;

use App\Models\Course;
use App\Models\Student;
use App\Models\Survey;
use App\Services\Platform\SurveyService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Surveys extends Component
{
    #[Locked]
    public ?int $surveyId = null;

    #[Locked]
    public ?int $courseId = null;

    #[Locked]
    public int $total = 0;

    /**
     * @var array<int|string, mixed>
     */
    public array $answers = [];

    public function mount(SurveyService $surveys): void
    {
        $pending = $surveys->pendingFor($this->student());

        if ($pending->isEmpty()) {
            $this->redirectRoute('student.dashboard');

            return;
        }

        $this->total = $pending->count();
        $this->loadCurrent($surveys);
    }

    private function loadCurrent(SurveyService $surveys): void
    {
        $current = $surveys->pendingFor($this->student())->first();
        $this->surveyId = $current['survey']->id ?? null;
        $this->courseId = $current['course']->id ?? null;
        $this->answers = [];
        $this->resetValidation();
    }

    public function rate(int $questionId, int $stars): void
    {
        $this->answers[$questionId] = max(1, min(5, $stars));
        $this->resetValidation("answers.{$questionId}");
    }

    public function submit(SurveyService $surveys): void
    {
        $this->resetValidation();
        $survey = Survey::find($this->surveyId);
        $course = Course::find($this->courseId);

        if ($survey === null || $course === null) {
            $this->loadCurrent($surveys);

            return;
        }

        try {
            $surveys->submit($this->student(), $survey, $course, $this->answers);
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->errors());

            if (isset($exception->errors()['answers'])) {
                $this->loadCurrent($surveys);
            } else {
                $this->dispatch('toast', message: 'برجاء الإجابة على الأسئلة الإجبارية المحددة باللون الأحمر', type: 'warning');
                $this->dispatch('survey-scroll-to-error');
            }

            return;
        }

        if (! $surveys->hasPending($this->student())) {
            session()->flash('success', 'شكرًا لك! تم إرسال كل الاستبيانات، ويمكنك الآن استخدام المنصة.');
            $this->redirectRoute('student.dashboard');

            return;
        }

        $this->loadCurrent($surveys);
        $this->dispatch('toast', message: 'تم الحفظ، ننتقل للاستبيان التالي', type: 'success');
        $this->dispatch('survey-scroll-top');
    }

    public function render(SurveyService $surveys): View
    {
        $pending = $surveys->pendingFor($this->student());
        $survey = $this->surveyId ? Survey::with('questions')->find($this->surveyId) : null;
        $course = $this->courseId ? Course::find($this->courseId) : null;

        return view('livewire.student.platform.surveys', [
            'survey' => $survey,
            'course' => $course,
            'remaining' => $pending->count(),
            'done' => max($this->total - $pending->count(), 0),
            'student' => $this->student(),
        ])->extends('student.layouts.focus', ['title' => 'استبيانات المواد'])->section('content');
    }

    private function student(): Student
    {
        return auth('student')->user();
    }
}
