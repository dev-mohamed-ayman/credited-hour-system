<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\Student\StudentStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * كشف أرقام الجلوس: seat number, code and name ordered by seat number, like chs control seatingNumbersExcel.
 */
class SeatNumbersReport extends TableReport
{
    #[Url(except: StudentStatus::REGISTERED->value)]
    public string $studentStatus = StudentStatus::REGISTERED->value;

    public static function permission(): string
    {
        return 'seat_numbers';
    }

    public function title(): string
    {
        return 'كشف أرقام الجلوس';
    }

    public function description(): string
    {
        return 'أرقام جلوس طلاب الفرقة مرتبة بالرقم، والطلاب اللي ملهمش رقم جلوس في آخر الكشف.';
    }

    protected function extraFilters(): array
    {
        return ['studentStatus' => ['label' => 'الحالة الدراسية', 'options' => ['' => 'الكل']
            + collect(StudentStatus::cases())->mapWithKeys(fn ($status) => [$status->value => $status->label()])->all()]];
    }

    public function columns(): array
    {
        return [
            'n_seat_number' => 'رقم الجلوس',
            'username' => 'كود الطالب',
            'name' => 'اسم الطالب',
            'level' => 'الفرقة',
            'department' => 'التخصص',
            'study_status' => 'حالة القيد',
        ];
    }

    public function rows(): array
    {
        return $this->filterStudents(Student::query())
            ->with(['level', 'section.department'])
            ->when($this->studentStatus !== '', fn (Builder $q) => $q->where('students.status', $this->studentStatus))
            ->orderByRaw('CASE WHEN students.seat_number IS NULL OR students.seat_number = \'\' THEN 1 ELSE 0 END')
            ->orderByRaw('CAST(students.seat_number AS SIGNED INTEGER)')
            ->orderBy('students.name')
            ->get()
            ->map(fn (Student $student) => [
                '_id' => $student->id,
                'n_seat_number' => $student->seat_number,
                'username' => $student->username,
                'name' => $student->name,
                'level' => $student->level?->name,
                'department' => $student->section?->department?->name,
                'study_status' => $student->study_status?->label(),
            ])
            ->all();
    }

    public function summary(array $rows): array
    {
        $withSeat = collect($rows)->filter(fn (array $row) => filled($row['n_seat_number']))->count();

        return [
            'عدد الطلاب' => number_format(count($rows)),
            'لهم رقم جلوس' => number_format($withSeat),
            'بدون رقم جلوس' => number_format(count($rows) - $withSeat),
        ];
    }
}
