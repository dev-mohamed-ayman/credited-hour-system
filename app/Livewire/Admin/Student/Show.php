<?php

namespace App\Livewire\Admin\Student;

use App\Models\Student;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Show extends Component
{
    /** Tabs in display order; the first one the viewer may see opens by default. */
    public const TABS = ['personal', 'academic', 'scores', 'military', 'terms', 'activities'];

    public Student $student;

    public function mount(Student $student): void
    {
        abort_unless(auth()->user()->can('student_profile.view'), 403);

        $this->student = $student->load(['department', 'level', 'country', 'city', 'scores.requirement', 'year']);
    }

    public function render(): View
    {
        $user = auth()->user();

        $sections = array_values(array_filter(
            array_keys(config('permissions.student_profile.sections')),
            fn (string $section) => $user->can("student_profile.section.{$section}")
                && ($section !== 'activities' || $user->can('student_activities.view')),
        ));

        $tabs = array_values(array_intersect(self::TABS, $sections));

        return view('livewire.admin.student.show', [
            'sections' => $sections,
            'tabs' => $tabs,
            'activeTab' => $tabs[0] ?? null,
            'termRecords' => in_array('terms', $tabs, true)
                ? $this->student->termRecords()->with(['closure.year', 'levelBefore', 'levelAfter'])->latest('id')->get()
                : collect(),
            'examSeats' => in_array('terms', $tabs, true)
                ? $this->student->examCommitteeMemberships()->with('committee.year')->get()
                    ->sortByDesc(fn ($seat) => [$seat->committee?->year?->year, $seat->committee?->semester?->order()])
                    ->values()
                : collect(),
            'academicWarningCount' => $this->student->warnings()->academic()->where('is_active', true)->count(),
        ]);
    }
}
