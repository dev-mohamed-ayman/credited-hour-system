<?php

namespace App\Livewire\Admin\Survey;

use App\Models\Survey;
use App\Services\Platform\SurveyService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

class Index extends Component
{
    #[Url(as: 'term')]
    public string $termKey = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('surveys.view'), 403);

        if (AcademicTerm::fromKey($this->termKey) === null) {
            $this->termKey = AcademicTerm::current()?->key() ?? (array_key_first(AcademicTerm::options()) ?? '');
        }
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()->can('surveys.edit'), 403);

        $survey = Survey::withCount(['questions', 'courses'])->findOrFail($id);

        if (! $survey->is_active && ($survey->questions_count === 0 || $survey->courses_count === 0)) {
            $this->dispatch('toast', message: 'أضف أسئلة وحدد مادة واحدة على الأقل قبل التفعيل.', type: 'warning');

            return;
        }

        $survey->update(['is_active' => ! $survey->is_active]);
        $this->dispatch('toast', message: $survey->is_active ? 'تم التفعيل — سيُطلب من الطلاب الإجابة عند دخولهم' : 'تم إيقاف الاستبيان', type: 'success');
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('surveys.delete'), 403);

        Survey::findOrFail($id)->delete();
        $this->dispatch('toast', message: 'تم حذف الاستبيان', type: 'success');
    }

    public function render(SurveyService $service): View
    {
        $term = AcademicTerm::fromKey($this->termKey);

        $surveys = $term === null ? collect() : Survey::query()
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->withCount(['questions', 'courses', 'responses'])
            ->latest()
            ->get();

        return view('livewire.admin.survey.index', [
            'term' => $term,
            'terms' => AcademicTerm::options(),
            'surveys' => $surveys,
            'expected' => $surveys->mapWithKeys(fn (Survey $survey) => [$survey->id => $service->expectedResponses($survey)]),
        ])->extends('admin.layouts.app')->section('content');
    }
}
