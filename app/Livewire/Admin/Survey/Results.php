<?php

namespace App\Livewire\Admin\Survey;

use App\Models\Survey;
use App\Services\Platform\SurveyService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;

class Results extends Component
{
    #[Locked]
    public int $surveyId = 0;

    #[Url(as: 'course', except: '')]
    public string $courseFilter = '';

    public function mount(Survey $survey): void
    {
        abort_unless(auth()->user()->can('surveys.view'), 403);
        $this->surveyId = $survey->id;
    }

    public function render(SurveyService $service): View
    {
        $survey = Survey::with('courses:id,code,name')->findOrFail($this->surveyId);
        $courseId = $this->courseFilter !== '' && $survey->courses->contains('id', (int) $this->courseFilter) ? (int) $this->courseFilter : null;

        $perCourse = $survey->courses->map(fn ($course) => [
            'course' => $course,
            'responses' => $survey->responses()->where('course_id', $course->id)->count(),
            'expected' => $service->expectedResponses($survey, $course->id),
        ]);

        return view('livewire.admin.survey.results', [
            'survey' => $survey,
            'results' => $service->results($survey, $courseId),
            'perCourse' => $perCourse,
            'selectedCourse' => $courseId ? $survey->courses->firstWhere('id', $courseId) : null,
        ])->extends('admin.layouts.app')->section('content');
    }
}
