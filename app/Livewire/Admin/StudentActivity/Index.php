<?php

namespace App\Livewire\Admin\StudentActivity;

use App\Enums\Student\StudentActivityEvent;
use App\Models\AcademicAdvisor;
use App\Models\Student;
use App\Models\StudentActivity;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Audit trail of every change made to students: what changed, who changed it, from which screen and when.
 * Rendered as a full page, or embedded in a student's profile when a student id is given.
 */
class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $studentId = null;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $event = '';

    #[Url(except: '')]
    public string $subjectType = '';

    #[Url(except: '')]
    public string $causerType = '';

    #[Url(except: '')]
    public string $causerId = '';

    #[Url(except: '')]
    public string $dateFrom = '';

    #[Url(except: '')]
    public string $dateTo = '';

    public function mount(?int $studentId = null): void
    {
        abort_unless(auth()->user()->can('student_activities.view'), 403);

        $this->studentId = $studentId;
    }

    public function updated(string $property): void
    {
        if ($property === 'causerType') {
            $this->causerId = '';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'event', 'subjectType', 'causerType', 'causerId', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    /**
     * @return Builder<StudentActivity>
     */
    private function activitiesQuery(): Builder
    {
        return StudentActivity::query()
            ->with(['student:id,name,username,deleted_at'])
            ->when($this->studentId, fn (Builder $query) => $query->where('student_id', $this->studentId))
            ->when(! $this->studentId && $this->search !== '', fn (Builder $query) => $query->whereHas(
                'student',
                fn (Builder $student) => $student->withTrashed()->where(fn (Builder $match) => $match
                    ->where('username', 'like', "%{$this->search}%")
                    ->orWhere('name', 'like', "%{$this->search}%")
                    ->orWhere('national_id', 'like', "%{$this->search}%")),
            ))
            ->when($this->event !== '', fn (Builder $query) => $query->where('event', $this->event))
            ->when($this->subjectType !== '', fn (Builder $query) => $query->where('subject_type', $this->subjectType))
            ->when($this->causerType === 'system', fn (Builder $query) => $query->whereNull('causer_type'))
            ->when(! in_array($this->causerType, ['', 'system'], true), fn (Builder $query) => $query->where('causer_type', $this->causerType))
            ->when($this->causerId !== '' && $this->causerType !== '', fn (Builder $query) => $query->where('causer_id', $this->causerId))
            ->when($this->dateFrom !== '', fn (Builder $query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $query) => $query->whereDate('created_at', '<=', $this->dateTo))
            ->latest('id');
    }

    public function render(): View
    {
        $activities = $this->activitiesQuery()->paginate(25);

        $view = view('livewire.admin.student-activity.index', [
            'activityColumns' => PermissionCatalog::visibleColumns('student_activities'),
            'activities' => $activities,
            'references' => StudentActivity::referenceNames($activities->items()),
            'events' => StudentActivityEvent::cases(),
            'subjectTypes' => StudentActivity::SUBJECT_LABELS,
            'causerTypes' => [
                User::class => 'موظف',
                AcademicAdvisor::class => 'مرشد أكاديمي',
                Student::class => 'الطالب',
                'system' => 'النظام',
            ],
            'causers' => match ($this->causerType) {
                User::class => User::query()->orderBy('name')->pluck('name', 'id'),
                AcademicAdvisor::class => AcademicAdvisor::query()->orderBy('name')->pluck('name', 'id'),
                default => collect(),
            },
        ]);

        return $this->studentId ? $view : $view->extends('admin.layouts.app')->section('content');
    }
}
