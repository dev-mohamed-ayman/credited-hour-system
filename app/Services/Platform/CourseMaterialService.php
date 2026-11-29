<?php

namespace App\Services\Platform;

use App\Models\Course;
use App\Models\CourseMaterial;
use App\Models\CourseMaterialView;
use App\Models\Instructor;
use App\Models\Student;
use App\Support\AcademicTerm;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CourseMaterialService
{
    public const MAX_KILOBYTES = 51200;

    /**
     * @param  array{title: string, description?: ?string, section_title?: ?string, is_published?: bool}  $attributes
     */
    public function store(Course $course, AcademicTerm $term, Instructor $instructor, UploadedFile $file, array $attributes, string $field = 'file'): CourseMaterial
    {
        $this->ensureRealPdf($file, $field);

        $path = $file->storeAs('course-materials/'.$course->id, Str::uuid().'.pdf', CourseMaterial::DISK);

        $nextOrder = (int) CourseMaterial::query()
            ->where('course_id', $course->id)
            ->where('year_id', $term->yearId)
            ->where('semester', $term->semester->value)
            ->max('sort_order') + 1;

        $published = $attributes['is_published'] ?? true;

        return CourseMaterial::create([
            'course_id' => $course->id,
            'year_id' => $term->yearId,
            'semester' => $term->semester,
            'instructor_id' => $instructor->id,
            'title' => $attributes['title'],
            'description' => $attributes['description'] ?? null,
            'section_title' => $attributes['section_title'] ?? null,
            'sort_order' => $nextOrder,
            'file_path' => $path,
            'original_name' => Str::limit($file->getClientOriginalName(), 250, ''),
            'size' => $file->getSize(),
            'is_published' => $published,
            'published_at' => $published ? now() : null,
        ]);
    }

    /**
     * Copy a material from an earlier term into the given term (new file copy).
     */
    public function copyToTerm(CourseMaterial $source, AcademicTerm $term, Instructor $instructor): CourseMaterial
    {
        $disk = Storage::disk(CourseMaterial::DISK);
        $path = 'course-materials/'.$source->course_id.'/'.Str::uuid().'.pdf';
        $disk->copy($source->file_path, $path);

        return CourseMaterial::create([
            ...$source->only(['course_id', 'title', 'description', 'section_title', 'original_name', 'size']),
            'year_id' => $term->yearId,
            'semester' => $term->semester,
            'instructor_id' => $instructor->id,
            'sort_order' => (int) CourseMaterial::query()->where('course_id', $source->course_id)->where('year_id', $term->yearId)->where('semester', $term->semester->value)->max('sort_order') + 1,
            'file_path' => $path,
            'is_published' => false,
            'published_at' => null,
        ]);
    }

    public function delete(CourseMaterial $material): void
    {
        $path = $material->file_path;

        DB::transaction(fn () => $material->forceDelete());

        $stillReferenced = CourseMaterial::withTrashed()->where('file_path', $path)->exists();

        if (! $stillReferenced) {
            Storage::disk(CourseMaterial::DISK)->delete($path);
        }
    }

    public function exists(CourseMaterial $material): bool
    {
        return Storage::disk(CourseMaterial::DISK)->exists($material->file_path);
    }

    public function recordView(CourseMaterial $material, Student $student): void
    {
        $view = CourseMaterialView::firstOrNew(['course_material_id' => $material->id, 'student_id' => $student->id]);
        $view->first_viewed_at ??= now();
        $view->last_viewed_at = now();
        $view->views_count = (int) $view->views_count + 1;
        $view->save();
    }

    public function recordDownload(CourseMaterial $material, Student $student): void
    {
        $view = CourseMaterialView::firstOrNew(['course_material_id' => $material->id, 'student_id' => $student->id]);
        $view->first_viewed_at ??= now();
        $view->last_viewed_at = now();
        $view->downloads_count = (int) $view->downloads_count + 1;
        $view->save();
    }

    /**
     * Inline, never-cached PDF response for the protected viewer. Supports
     * HTTP range requests so large files render page by page.
     */
    public function inlineResponse(CourseMaterial $material): BinaryFileResponse
    {
        $response = response()->file(Storage::disk(CourseMaterial::DISK)->path($material->file_path), [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="document.pdf"',
            'Pragma' => 'no-cache',
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Robots-Tag' => 'noindex, nofollow',
        ]);

        $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, private, max-age=0');

        return $response;
    }

    public function downloadResponse(CourseMaterial $material): StreamedResponse
    {
        return Storage::disk(CourseMaterial::DISK)->download($material->file_path, $this->downloadName($material), [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function downloadName(CourseMaterial $material): string
    {
        $name = trim(preg_replace('/[\\\\\/:*?"<>|]+/u', ' ', $material->title) ?? '');

        return ($name !== '' ? Str::limit($name, 120, '') : 'material').'.pdf';
    }

    /**
     * Reject files that only pretend to be PDFs (checks the %PDF- magic bytes).
     */
    private function ensureRealPdf(UploadedFile $file, string $field): void
    {
        $handle = @fopen($file->getRealPath(), 'rb');
        $header = $handle ? (string) fread($handle, 1024) : '';

        if ($handle) {
            fclose($handle);
        }

        if (! str_contains($header, '%PDF-')) {
            throw ValidationException::withMessages([$field => 'الملف ليس PDF صالحًا.']);
        }
    }
}
