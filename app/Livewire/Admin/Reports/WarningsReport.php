<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\Student\StudentWarningType;
use App\Models\Student;
use App\Models\StudentWarning;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * كشف الطلاب الحاصلين على إنذارات: students with warnings and their current warning count, like chs studentWarningReport.
 */
class WarningsReport extends TableReport
{
    #[Url(except: '1')]
    public string $activeOnly = '1';

    #[Url(except: '')]
    public string $warningType = '';

    public static function permission(): string
    {
        return 'warnings';
    }

    public function title(): string
    {
        return 'كشف الطلاب الحاصلين على إنذارات';
    }

    public function description(): string
    {
        return 'الطلاب اللي عليهم تنبيهات أو إنذارات، وعدد الإنذارات الحالية لكل طالب.';
    }

    protected function extraFilters(): array
    {
        return [
            'activeOnly' => ['label' => 'الإنذارات', 'options' => ['1' => 'الحالية فقط', '' => 'كل الإنذارات']],
            'warningType' => ['label' => 'النوع', 'options' => ['' => 'الكل']
                + collect(StudentWarningType::cases())->mapWithKeys(fn ($type) => [$type->value => $type->label()])->all()],
        ];
    }

    public function columns(): array
    {
        return [
            'n_seat_number' => 'رقم الجلوس',
            'username' => 'كود الطالب',
            'name' => 'الاسم',
            'specialization' => 'التخصص',
            'level' => 'الفرقة',
            'n_current_warnings' => 'عدد الإنذارات الحالية',
            'n_total_warnings' => 'إجمالي الإنذارات',
            'last_reason' => 'آخر إنذار',
            'last_date' => 'تاريخه',
        ];
    }

    public function rows(): array
    {
        $warningScope = fn (Builder $q) => $q
            ->when($this->activeOnly === '1', fn (Builder $w) => $w->where('is_active', true))
            ->when($this->warningType !== '', fn (Builder $w) => $w->where('type', $this->warningType));

        return $this->filterStudents(Student::query())
            ->whereHas('warnings', $warningScope)
            ->with(['level', 'department.specialization', 'warnings' => fn ($q) => $q->latest('id')])
            ->get()
            ->map(function (Student $student) {
                $warnings = $student->warnings->filter(fn (StudentWarning $warning) => $this->warningType === '' || $warning->type?->value === $this->warningType);
                $last = $warnings->first();

                return [
                    '_id' => $student->id,
                    'n_seat_number' => $student->seat_number,
                    'username' => $student->username,
                    'name' => $student->name,
                    'specialization' => $student->department?->specialization?->name,
                    'level' => $student->level?->name,
                    'n_current_warnings' => $warnings->where('is_active', true)->count(),
                    'n_total_warnings' => $warnings->count(),
                    'last_reason' => $last?->reason,
                    'last_date' => $last?->created_at?->toDateString(),
                ];
            })
            ->sortBy([['specialization', 'asc'], ['level', 'asc'], ['name', 'asc']])
            ->values()
            ->all();
    }
}
