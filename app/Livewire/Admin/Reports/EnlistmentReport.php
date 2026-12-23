<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\Student\EnlistmentStatus;
use App\Models\Student;
use App\Models\StudentEnlistment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;

/**
 * سجل التجنيد: male Egyptian students with their conscription position, like chs enlistmentReport.
 */
class EnlistmentReport extends TableReport
{
    public const MISSING = 'missing';

    #[Url(except: '')]
    public string $enlistmentStatus = '';

    public ?int $editingStudentId = null;

    /**
     * @var array<string, string|null>
     */
    public array $form = [];

    public static function permission(): string
    {
        return 'enlistment';
    }

    public function title(): string
    {
        return 'سجل التجنيد';
    }

    public function description(): string
    {
        return 'الطلاب الذكور المصريين وموقفهم من التجنيد (التأجيل / الإعفاء المؤقت) بالشكل المطلوب لمكتب الاتصال العسكري.';
    }

    protected function extraFilters(): array
    {
        $options = ['' => 'كل المواقف'];

        foreach (EnlistmentStatus::cases() as $status) {
            $options[$status->value] = $status->label();
        }

        $options[self::MISSING] = 'بدون بيانات تجنيد';

        return ['enlistmentStatus' => ['label' => 'موقف التجنيد', 'options' => $options]];
    }

    public function columns(): array
    {
        $columns = [
            'username' => 'كود الطالب',
            'n_seat_number' => 'رقم الجلوس',
            'name' => 'الاسم',
            'n_birth_day' => 'يوم الميلاد',
            'n_birth_month' => 'شهر الميلاد',
            'n_birth_year' => 'سنة الميلاد',
            'national_id' => 'رقم البطاقة',
            'national_id_place' => 'جهة الإصدار',
            'n_military_year' => 'الرقم العسكري: سنة الميلاد',
            'n_military_center' => 'كود المركز أو القسم',
            'n_military_serial' => 'رقم المسلسل',
            'level' => 'الفرقة',
            'specialization' => 'التخصص',
            'status' => 'موقف الطالب من التجنيد',
        ];

        $showDeferment = in_array($this->enlistmentStatus, ['', EnlistmentStatus::DEFERMENT->value], true);
        $showExemption = in_array($this->enlistmentStatus, ['', EnlistmentStatus::TEMPORARY_EXEMPTION->value], true);

        if ($showDeferment) {
            $columns['recruitment_area'] = 'منطقة التجنيد';
            $columns['age_28_date'] = 'تاريخ بلوغ سن 28';
        }

        if ($showExemption) {
            $columns['decision_number'] = 'رقم القرار';
            $columns['decision_date'] = 'تاريخ القرار';
            $columns['exemption_expiry_date'] = 'تاريخ انتهاء الإعفاء المؤقت';
        }

        $columns['notes'] = 'ملاحظات';

        return $columns;
    }

    public function rows(): array
    {
        return $this->filterStudents(Student::query())
            ->with(['enlistment', 'level', 'department.specialization'])
            ->where('students.gender', 'male')
            ->where(fn (Builder $q) => $q->where('students.is_foreign', false)->orWhereNull('students.is_foreign'))
            ->when($this->enlistmentStatus === self::MISSING, fn (Builder $q) => $q->whereDoesntHave('enlistment', fn (Builder $e) => $e->whereNotNull('status')))
            ->when(
                $this->enlistmentStatus !== '' && $this->enlistmentStatus !== self::MISSING,
                fn (Builder $q) => $q->whereRelation('enlistment', 'status', $this->enlistmentStatus)
            )
            ->orderBy('students.name')
            ->orderBy('students.username')
            ->get()
            ->map(function (Student $student) {
                $enlistment = $student->enlistment;
                $birthDate = $student->birth_date ? \Illuminate\Support\Carbon::parse($student->birth_date) : null;

                return [
                    '_id' => $student->id,
                    'username' => $student->username,
                    'n_seat_number' => $student->seat_number,
                    'name' => $student->name,
                    'n_birth_day' => $birthDate?->day,
                    'n_birth_month' => $birthDate?->month,
                    'n_birth_year' => $birthDate?->year,
                    'national_id' => $student->national_id,
                    'national_id_place' => $student->national_id_place,
                    'n_military_year' => $enlistment?->military_number_year,
                    'n_military_center' => $enlistment?->military_number_center,
                    'n_military_serial' => $enlistment?->military_number_serial,
                    'level' => $student->level?->name,
                    'specialization' => $student->department?->specialization?->name,
                    'status' => $enlistment?->status?->label(),
                    'recruitment_area' => $enlistment?->recruitment_area,
                    'age_28_date' => $birthDate?->copy()->addYears(28)->toDateString(),
                    'decision_number' => $enlistment?->decision_number,
                    'decision_date' => $enlistment?->decision_date?->toDateString(),
                    'exemption_expiry_date' => $enlistment?->exemption_expiry_date?->toDateString(),
                    'notes' => $enlistment?->notes,
                ];
            })
            ->all();
    }

    public function summary(array $rows): array
    {
        $statuses = collect($rows)->countBy(fn (array $row) => $row['status'] ?? 'بدون بيانات');

        return ['عدد الطلاب' => number_format(count($rows))]
            + $statuses->map(fn (int $count) => number_format($count))->all();
    }

    public function hasRowAction(): bool
    {
        return auth()->user()->can('reports.enlistment_edit');
    }

    public function editRow(int $studentId): void
    {
        abort_unless($this->hasRowAction(), 403);

        $student = Student::query()->with('enlistment')->findOrFail($studentId);
        $enlistment = $student->enlistment;

        $this->editingStudentId = $student->id;
        $this->form = [
            'status' => $enlistment?->status?->value ?? '',
            'military_number_year' => $enlistment?->military_number_year ?? ($student->birth_date ? (string) \Illuminate\Support\Carbon::parse($student->birth_date)->year : ''),
            'military_number_center' => $enlistment?->military_number_center ?? '',
            'military_number_serial' => $enlistment?->military_number_serial ?? '',
            'recruitment_area' => $enlistment?->recruitment_area ?? '',
            'decision_number' => $enlistment?->decision_number ?? '',
            'decision_date' => $enlistment?->decision_date?->toDateString() ?? '',
            'exemption_expiry_date' => $enlistment?->exemption_expiry_date?->toDateString() ?? '',
            'notes' => $enlistment?->notes ?? '',
        ];
        $this->resetErrorBag();
    }

    public function cancelEdit(): void
    {
        $this->editingStudentId = null;
        $this->form = [];
        $this->resetErrorBag();
    }

    public function saveEnlistment(): void
    {
        abort_unless($this->hasRowAction(), 403);

        $validated = $this->validate([
            'form.status' => ['nullable', Rule::enum(EnlistmentStatus::class)],
            'form.military_number_year' => ['nullable', 'digits:4'],
            'form.military_number_center' => ['nullable', 'string', 'max:20'],
            'form.military_number_serial' => ['nullable', 'string', 'max:20'],
            'form.recruitment_area' => ['nullable', 'string', 'max:255'],
            'form.decision_number' => ['nullable', 'string', 'max:255'],
            'form.decision_date' => ['nullable', 'date'],
            'form.exemption_expiry_date' => ['nullable', 'date', 'after_or_equal:form.decision_date'],
            'form.notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'form.military_number_year.digits' => 'سنة الميلاد في الرقم العسكري يجب أن تكون 4 أرقام.',
            'form.exemption_expiry_date.after_or_equal' => 'تاريخ انتهاء الإعفاء يجب أن يكون بعد تاريخ القرار.',
        ])['form'];

        $data = array_map(fn ($value) => $value === '' ? null : $value, $validated);

        StudentEnlistment::query()->updateOrCreate(['student_id' => $this->editingStudentId], $data);

        $this->cancelEdit();
        $this->dispatch('toast', ['message' => 'تم حفظ بيانات التجنيد.', 'type' => 'success']);
    }

    protected function view(): string
    {
        return 'livewire.admin.reports.enlistment-report';
    }
}
