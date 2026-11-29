<?php

namespace App\Livewire\Instructor\Course;

use App\Livewire\Concerns\InteractsWithInstructorCourse;
use App\Models\Survey;
use App\Services\Platform\SurveyService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Surveys extends Component
{
    use InteractsWithInstructorCourse;

    #[Url(as: 'survey', except: '')]
    public string $selected = '';

    public function mount(int $course): void
    {
        $this->bootCourse($course);
    }

    public function render(SurveyService $service): View
    {
        if (! $this->courseAccessible) {
            return $this->unavailableView();
        }

        $term = $this->term();

        $surveys = Survey::query()
            ->where('show_results_to_instructors', true)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->whereHas('courses', fn ($query) => $query->where('courses.id', $this->courseId))
            ->latest()
            ->get();

        $survey = $surveys->firstWhere('id', (int) $this->selected) ?? $surveys->first();

        return view('livewire.instructor.course.surveys', [
            ...$this->courseHeaderData('surveys'),
            'surveys' => $surveys,
            'survey' => $survey,
            'results' => $survey ? $service->results($survey, $this->courseId) : null,
        ])->extends('instructor.layouts.platform', ['title' => 'استبيانات المادة'])->section('content');
    }
}
