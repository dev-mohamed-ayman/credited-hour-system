<?php

namespace App\Livewire\Admin\Student;

use App\Services\StudentBulkUpdateService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Edit many students from one sheet: pick the columns, download an empty template keyed by
 * student code, fill it and upload it. A valid sheet is applied right away; a sheet with any
 * error is rejected as a whole and every error is listed.
 */
class BulkUpdate extends Component
{
    use WithFileUploads;

    /**
     * @var list<string>
     */
    public array $columns = [];

    public ?TemporaryUploadedFile $sheet = null;

    /**
     * @var list<array{row: int, message: string}>
     */
    public array $errorsList = [];

    /**
     * @var array{rows: int, changed: int, columns: list<string>}|null
     */
    public ?array $summary = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('students.bulk_update'), 403);
    }

    public function downloadTemplate(StudentBulkUpdateService $service): ?BinaryFileResponse
    {
        abort_unless(auth()->user()->can('students.bulk_update'), 403);

        $this->validate(
            ['columns' => ['required', 'array', 'min:1'], 'columns.*' => ['in:'.implode(',', array_keys(StudentBulkUpdateService::COLUMNS))]],
            ['columns.required' => 'اختر عموداً واحداً على الأقل للتعديل.', 'columns.min' => 'اختر عموداً واحداً على الأقل للتعديل.'],
        );

        $path = sys_get_temp_dir().'/'.Str::uuid().'.xlsx';
        $service->writeTemplate($path, $this->columns);

        return response()->download($path, 'شيت تعديل الطلاب.xlsx')->deleteFileAfterSend();
    }

    public function upload(StudentBulkUpdateService $service): void
    {
        abort_unless(auth()->user()->can('students.bulk_update'), 403);

        $this->validate(
            ['sheet' => ['required', 'file', 'extensions:xlsx,csv', 'max:10240']],
            [
                'sheet.required' => 'اختر ملف الشيت.',
                'sheet.extensions' => 'الملف يجب أن يكون Excel (xlsx) أو CSV.',
                'sheet.max' => 'حجم الملف لا يزيد عن 10 ميجا.',
            ],
        );

        $this->reset(['errorsList', 'summary']);

        try {
            $rows = $service->readSheet($this->sheet->getRealPath(), $this->sheet->getClientOriginalExtension());
        } catch (RuntimeException $exception) {
            $this->addError('sheet', $exception->getMessage());

            return;
        }

        $analysis = $service->analyze($rows);

        if ($analysis['errors'] !== []) {
            $this->errorsList = $analysis['errors'];
            $this->dispatch('toast', ['type' => 'error', 'message' => 'لم يتم حفظ أي تعديل، راجع الأخطاء الموضحة.']);

            return;
        }

        $changed = $service->apply($analysis['updates']);

        $this->summary = ['rows' => $analysis['rows'], 'changed' => $changed, 'columns' => $analysis['columns']];
        $this->reset('sheet');
        $this->dispatch('toast', ['type' => 'success', 'message' => "تم تعديل بيانات {$changed} طالب بنجاح."]);
    }

    public function render(): View
    {
        return view('livewire.admin.student.bulk-update', [
            'availableColumns' => app(StudentBulkUpdateService::class)->columnLabels(),
        ])->extends('admin.layouts.app')->section('content');
    }
}
