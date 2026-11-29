<?php

namespace App\Livewire\Admin\Instructor;

use App\Models\CourseInstructor;
use App\Models\Instructor;
use App\Support\AcademicTerm;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $filterStatus = '';

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'filterStatus'], true)) {
            $this->resetPage();
        }
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'filterStatus']);
        $this->resetPage();
    }

    public function toggleActive(int $id): void
    {
        abort_unless(auth()->user()->can('instructors.edit'), 403);

        $instructor = Instructor::findOrFail($id);
        $instructor->update(['is_active' => ! $instructor->is_active]);

        $this->dispatch('toast', message: $instructor->is_active ? 'تم تفعيل الحساب' : 'تم إيقاف الحساب', type: 'success');
    }

    public function delete(int $id): void
    {
        abort_unless(auth()->user()->can('instructors.delete'), 403);

        $instructor = Instructor::findOrFail($id);
        $instructor->update(['is_active' => false]);
        $instructor->delete();

        $this->dispatch('toast', message: 'تم حذف عضو هيئة التدريس', type: 'success');
    }

    public function render(): View
    {
        $term = AcademicTerm::current();

        $instructors = Instructor::query()
            ->when($this->search, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('username', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")))
            ->when($this->filterStatus !== '', fn ($query) => $query->where('is_active', $this->filterStatus === '1'))
            ->latest()
            ->paginate(15);

        $currentCourses = $term === null ? collect() : CourseInstructor::query()
            ->with('course:id,code,name')
            ->whereIn('instructor_id', $instructors->pluck('id'))
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->get()
            ->groupBy('instructor_id');

        return view('livewire.admin.instructor.index', [
            'instructors' => $instructors,
            'currentCourses' => $currentCourses,
            'term' => $term,
        ])->extends('admin.layouts.app')->section('content');
    }
}
