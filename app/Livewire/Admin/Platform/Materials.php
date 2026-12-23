<?php

namespace App\Livewire\Admin\Platform;

use App\Enums\MaterialDownloadPolicy;
use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\Specialization;
use App\Services\Platform\CourseMaterialService;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

class Materials extends Component
{
    #[Url(as: 'term')]
    public string $termKey = '';

    #[Url(except: '')]
    public string $specialization_id = '';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $expandedCourse = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->can('learning_platform.view'), 403);

        if (AcademicTerm::fromKey($this->termKey) === null) {
            $this->termKey = AcademicTerm::current()?->key() ?? (array_key_first(AcademicTerm::options()) ?? '');
        }
    }

    public function toggle(int $courseId): void
    {
        $this->expandedCourse = $this->expandedCourse === (string) $courseId ? '' : (string) $courseId;
    }

    public function toggleCourseDownloads(int $courseId): void
    {
        abort_unless(auth()->user()->can('learning_platform.manage_downloads'), 403);

        $course = Course::findOrFail($courseId);
        $course->update(['allow_material_downloads' => ! $course->allow_material_downloads]);

        $this->dispatch('toast', message: $course->allow_material_downloads ? 'أصبح تحميل ملفات '.$course->name.' مسموحًا' : 'ملفات '.$course->name.' أصبحت للعرض فقط', type: 'success');
    }

    public function setPolicy(int $materialId, string $policy): void
    {
        abort_unless(auth()->user()->can('learning_platform.manage_downloads'), 403);
        validator(['policy' => $policy], ['policy' => [Rule::enum(MaterialDownloadPolicy::class)]])->validate();

        CourseMaterial::findOrFail($materialId)->update(['download_policy' => $policy]);
        $this->dispatch('toast', message: 'تم تحديث صلاحية التحميل', type: 'success');
    }

    public function delete(int $materialId, CourseMaterialService $materials): void
    {
        abort_unless(auth()->user()->can('learning_platform.delete_materials'), 403);

        $materials->delete(CourseMaterial::findOrFail($materialId));
        $this->dispatch('toast', message: 'تم حذف الملف', type: 'success');
    }

    public function render(): View
    {
        $term = AcademicTerm::fromKey($this->termKey);

        $counts = $term === null ? collect() : CourseMaterial::query()
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->selectRaw('course_id, count(*) as total, sum(case when is_published = 1 then 1 else 0 end) as published')
            ->groupBy('course_id')
            ->get()
            ->keyBy('course_id');

        $courses = Course::query()
            ->with('specialization:id,name', 'level:id,name')
            ->where(fn ($query) => $query->where('is_active', true)->orWhereIn('id', $counts->keys()))
            ->when($this->specialization_id, fn ($query) => $query->where('specialization_id', $this->specialization_id))
            ->when($this->search, fn ($query) => $query->where(fn ($inner) => $inner->where('name', 'like', "%{$this->search}%")->orWhere('code', 'like', "%{$this->search}%")))
            ->orderBy('code')
            ->get()
            ->sortByDesc(fn (Course $course) => $counts->get($course->id)?->total ?? 0)
            ->values();

        $expandedMaterials = ($this->expandedCourse !== '' && $term) ? CourseMaterial::query()
            ->with(['instructor:id,name,title', 'course:id,allow_material_downloads'])
            ->withCount('views')
            ->where('course_id', (int) $this->expandedCourse)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->orderBy('sort_order')
            ->get() : collect();

        return view('livewire.admin.platform.materials', [
            'term' => $term,
            'terms' => AcademicTerm::options(),
            'courses' => $courses,
            'counts' => $counts,
            'specializations' => Specialization::orderBy('name')->get(['id', 'name']),
            'expandedMaterials' => $expandedMaterials,
            'policies' => MaterialDownloadPolicy::cases(),
        ])->extends('admin.layouts.app')->section('content');
    }
}
