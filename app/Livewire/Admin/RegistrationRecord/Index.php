<?php

namespace App\Livewire\Admin\RegistrationRecord;

use App\Enums\Semester;
use App\Models\Registration;
use App\Models\Year;
use App\Services\CourseRegistrationService;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    public string $searchStudent = '';

    public ?int $searchYear = null;

    public ?Semester $searchSemester = null;

    public string $sortField = 'created_at';

    public string $sortDirection = 'desc';

    public function updatingSearchStudent(): void
    {
        $this->resetPage();
    }

    public function updatingSearchYear(): void
    {
        $this->resetPage();
    }

    public function updatingSearchSemester(): void
    {
        $this->resetPage();
    }

    public function clearFilters(): void
    {
        $this->reset(['searchStudent', 'searchYear', 'searchSemester']);
        $this->resetPage();
    }

    public function sortBy(string $field): void
    {
        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField = $field;
            $this->sortDirection = 'asc';
        }
    }

    public function deleteRegistration(int $registrationId, CourseRegistrationService $registrationService): void
    {
        abort_unless(auth()->user()->can('course_registrations.delete'), 403);

        $registration = Registration::query()->find($registrationId);

        if (! $registration) {
            $this->dispatch('toast', message: 'سجل التسجيل غير موجود.', type: 'error');

            return;
        }

        $result = $registrationService->deleteRegistration($registration, auth()->user());

        $this->dispatch('toast', message: $result['message'], type: $result['success'] ? 'success' : 'error');
    }

    public function render(): View
    {
        abort_unless(auth()->user()->can('course_registrations.view'), 403);

        $registrations = Registration::query()
            ->with(['student.level', 'student.department.specialization', 'year', 'courses'])
            ->when($this->searchStudent, function ($query) {
                $query->whereHas('student', function ($q) {
                    $q->where('name', 'like', '%'.$this->searchStudent.'%')
                        ->orWhere('username', 'like', '%'.$this->searchStudent.'%');
                });
            })
            ->when($this->searchYear, fn ($query) => $query->where('year_id', $this->searchYear))
            ->when($this->searchSemester, fn ($query) => $query->where('semester', $this->searchSemester))
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate(15);

        $years = Year::query()->latest()->get();

        return view('livewire.admin.registration-record.index', [
            'registrations' => $registrations,
            'years' => $years,
        ])
            ->extends('admin.layouts.app')
            ->section('content');
    }
}
