<?php

namespace App\Livewire\Instructor\Course;

use App\Livewire\Concerns\InteractsWithInstructorCourse;
use App\Models\CourseMaterial;
use App\Models\CourseMaterialView;
use App\Services\Platform\CourseAccessService;
use App\Services\Platform\CourseMaterialService;
use App\Services\StudentNotifier;
use App\Support\AcademicTerm;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

class Materials extends Component
{
    use InteractsWithInstructorCourse, WithFileUploads;

    /**
     * @var list<TemporaryUploadedFile>
     */
    public array $uploads = [];

    /**
     * @var array<int, string>
     */
    public array $uploadTitles = [];

    public string $uploadSection = '';

    public string $uploadDescription = '';

    public bool $uploadPublished = true;

    public bool $showUploader = false;

    #[Locked]
    public ?int $editingId = null;

    public string $editTitle = '';

    public string $editSection = '';

    public string $editDescription = '';

    public bool $editPublished = true;

    #[Locked]
    public ?int $viewersOf = null;

    public bool $showImporter = false;

    /**
     * @var list<int|string>
     */
    public array $importIds = [];

    public function mount(int $course): void
    {
        $this->bootCourse($course);
    }

    public function updatedUploads(): void
    {
        $this->resetValidation('uploads.*');

        foreach ($this->uploads as $index => $file) {
            if (! isset($this->uploadTitles[$index]) || $this->uploadTitles[$index] === '') {
                $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $this->uploadTitles[$index] = trim(str_replace(['_', '-'], ' ', $name));
            }
        }
    }

    public function removeUpload(int $index): void
    {
        unset($this->uploads[$index], $this->uploadTitles[$index]);
        $this->uploads = array_values($this->uploads);
        $this->uploadTitles = array_values($this->uploadTitles);
    }

    public function save(CourseMaterialService $materials): void
    {
        $this->ensureEditable();

        $this->validate([
            'uploads' => ['required', 'array', 'min:1', 'max:10'],
            'uploads.*' => ['file', 'mimes:pdf', 'mimetypes:application/pdf', 'max:'.CourseMaterialService::MAX_KILOBYTES],
            'uploadTitles.*' => ['required', 'string', 'max:200'],
            'uploadSection' => ['nullable', 'string', 'max:120'],
            'uploadDescription' => ['nullable', 'string', 'max:1000'],
        ], [
            'uploads.required' => 'اختر ملف PDF واحد على الأقل',
            'uploads.max' => 'يمكنك رفع 10 ملفات كحد أقصى في المرة الواحدة',
            'uploads.*.mimes' => 'يُسمح بملفات PDF فقط',
            'uploads.*.mimetypes' => 'يُسمح بملفات PDF فقط',
            'uploads.*.max' => 'حجم الملف يجب ألا يتجاوز 50 ميجابايت',
            'uploadTitles.*.required' => 'عنوان الملف مطلوب',
        ]);

        $course = $this->course();
        $term = $this->term();
        $saved = 0;
        $stored = [];

        foreach ($this->uploads as $index => $file) {
            try {
                $stored[] = $materials->store($course, $term, $this->instructor(), $file, [
                    'title' => $this->uploadTitles[$index],
                    'description' => $this->uploadDescription ?: null,
                    'section_title' => trim($this->uploadSection) ?: null,
                    'is_published' => $this->uploadPublished,
                ], "uploads.{$index}");
                $saved++;
            } catch (ValidationException $exception) {
                $this->setErrorBag($exception->errors());
            }
        }

        app(StudentNotifier::class)->materialsPublished($stored);

        if ($saved > 0) {
            $this->reset(['uploads', 'uploadTitles', 'uploadDescription', 'showUploader']);
            $this->dispatch('toast', message: "تم رفع {$saved} ملف بنجاح", type: 'success');
        }
    }

    public function edit(int $id): void
    {
        $material = $this->material($id);
        $this->editingId = $material->id;
        $this->editTitle = $material->title;
        $this->editSection = (string) $material->section_title;
        $this->editDescription = (string) $material->description;
        $this->editPublished = $material->is_published;
    }

    public function update(): void
    {
        $this->ensureEditable();
        $material = $this->material((int) $this->editingId);

        $this->validate([
            'editTitle' => ['required', 'string', 'max:200'],
            'editSection' => ['nullable', 'string', 'max:120'],
            'editDescription' => ['nullable', 'string', 'max:1000'],
        ], ['editTitle.required' => 'عنوان الملف مطلوب']);

        $material->update([
            'title' => $this->editTitle,
            'section_title' => trim($this->editSection) ?: null,
            'description' => $this->editDescription ?: null,
            'is_published' => $this->editPublished,
            'published_at' => $this->editPublished ? ($material->published_at ?? now()) : null,
        ]);

        app(StudentNotifier::class)->materialsPublished([$material]);

        $this->editingId = null;
        $this->dispatch('toast', message: 'تم حفظ التعديلات', type: 'success');
    }

    public function togglePublished(int $id): void
    {
        $this->ensureEditable();
        $material = $this->material($id);
        $material->update([
            'is_published' => ! $material->is_published,
            'published_at' => $material->is_published ? null : ($material->published_at ?? now()),
        ]);

        app(StudentNotifier::class)->materialsPublished([$material]);
        $this->dispatch('toast', message: $material->is_published ? 'الملف ظاهر للطلاب الآن' : 'تم إخفاء الملف عن الطلاب', type: 'success');
    }

    public function delete(int $id, CourseMaterialService $materials): void
    {
        $this->ensureEditable();
        $materials->delete($this->material($id));
        $this->dispatch('toast', message: 'تم حذف الملف', type: 'success');
    }

    /**
     * @param  list<int|string>  $orderedIds
     */
    public function reorder(array $orderedIds): void
    {
        $this->ensureEditable();
        $ids = $this->termMaterials()->pluck('id')->all();

        foreach (array_values($orderedIds) as $position => $id) {
            if (in_array((int) $id, $ids, true)) {
                CourseMaterial::whereKey((int) $id)->update(['sort_order' => $position + 1]);
            }
        }
    }

    public function showViewers(int $id): void
    {
        $this->viewersOf = $this->material($id)->id;
    }

    public function closeViewers(): void
    {
        $this->viewersOf = null;
    }

    public function import(CourseMaterialService $materials): void
    {
        $this->ensureEditable();
        $term = $this->term();
        $copied = 0;

        foreach (CourseMaterial::query()->whereIn('id', $this->importIds)->where('course_id', $this->courseId)->get() as $source) {
            if ($source->year_id === $term->yearId && $source->semester === $term->semester) {
                continue;
            }

            if ($materials->exists($source)) {
                $materials->copyToTerm($source, $term, $this->instructor());
                $copied++;
            }
        }

        $this->reset(['importIds', 'showImporter']);
        $this->dispatch('toast', message: $copied > 0 ? "تم نسخ {$copied} ملف (مخفية عن الطلاب حتى تنشرها)" : 'لم يتم نسخ أي ملف', type: $copied > 0 ? 'success' : 'info');
    }

    public function render(CourseAccessService $access): View
    {
        if (! $this->courseAccessible) {
            return $this->unavailableView();
        }

        $term = $this->term();
        $materials = $this->termMaterials()->withCount('views')->with('course:id,allow_material_downloads')->get();
        $studentsCount = $access->courseStudents($this->courseId, $term)->count();

        $viewers = collect();
        $notViewed = collect();

        if ($this->viewersOf !== null) {
            $viewers = CourseMaterialView::query()->with('student:id,name,username')->where('course_material_id', $this->viewersOf)->latest('last_viewed_at')->get();
            $notViewed = $access->courseStudents($this->courseId, $term)->whereNotIn('id', $viewers->pluck('student_id'))->orderBy('name')->get(['id', 'name', 'username']);
        }

        return view('livewire.instructor.course.materials', [
            ...$this->courseHeaderData('materials'),
            'sections' => $materials->groupBy(fn (CourseMaterial $material) => $material->section_title ?: 'محتوى عام'),
            'sectionNames' => $materials->pluck('section_title')->filter()->unique()->values(),
            'materialsCount' => $materials->count(),
            'studentsCount' => $studentsCount,
            'viewersMaterial' => $this->viewersOf ? $materials->firstWhere('id', $this->viewersOf) : null,
            'viewers' => $viewers,
            'notViewed' => $notViewed,
            'importable' => $this->showImporter ? $this->importableMaterials($term) : collect(),
        ])->extends('instructor.layouts.platform', ['title' => 'محتوى المادة'])->section('content');
    }

    /**
     * @return Collection<int, CourseMaterial>
     */
    private function importableMaterials(AcademicTerm $term): Collection
    {
        return CourseMaterial::query()
            ->with('year:id,year')
            ->where('course_id', $this->courseId)
            ->where(fn ($query) => $query->where('year_id', '!=', $term->yearId)->orWhere('semester', '!=', $term->semester->value))
            ->orderByDesc('year_id')
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<CourseMaterial>
     */
    private function termMaterials()
    {
        $term = $this->term();

        return CourseMaterial::query()
            ->where('course_id', $this->courseId)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    private function material(int $id): CourseMaterial
    {
        return $this->termMaterials()->whereKey($id)->firstOrFail();
    }

    private function ensureEditable(): void
    {
        abort_unless($this->isCurrentTerm(), 403, 'لا يمكن تعديل محتوى ترم سابق.');
    }
}
