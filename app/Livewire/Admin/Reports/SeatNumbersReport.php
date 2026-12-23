<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\Student\StudentStatus;
use App\Models\ExamCommitteeStudent;
use App\Models\Student;
use App\Models\Year;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * كشف أرقام الجلوس: the seat number each student took in the chosen term (from the
 * exam committees), with code and name, ordered by seat number like chs seatingNumbersExcel.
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
        return 'أرقام جلوس الطلاب في الترم المختار مرتبة بالرقم، والطلاب اللي ملهمش رقم جلوس في الترم ده في آخر الكشف.';
    }

    protected function filters(): array
    {
        return ['year', 'semester', 'level', 'specialization'];
    }

    protected function requiredFilters(): array
    {
        return ['year', 'semester'];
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
            'committee' => 'اللجنة',
            'username' => 'كود الطالب',
            'name' => 'اسم الطالب',
            'level' => 'الفرقة',
            'specialization' => 'التخصص',
            'study_status' => 'حالة القيد',
        ];
    }

    public function rows(): array
    {
        $seats = ExamCommitteeStudent::query()
            ->forTerm(Year::query()->find($this->yearId), $this->selectedSemester())
            ->with('committee:id,name')
            ->get()
            ->keyBy('student_id');

        return $this->filterStudents(Student::query())
            ->with(['level', 'department.specialization'])
            ->when($this->studentStatus !== '', fn (Builder $q) => $q->where('students.status', $this->studentStatus))
            ->orderBy('students.name')
            ->get()
            ->map(fn (Student $student) => [
                '_id' => $student->id,
                'n_seat_number' => $seats->get($student->id)?->seat_number,
                'committee' => $seats->get($student->id)?->committee?->name,
                'username' => $student->username,
                'name' => $student->name,
                'level' => $student->level?->name,
                'specialization' => $student->department?->specialization?->name,
                'study_status' => $student->study_status?->label(),
            ])
            ->sortBy(fn (array $row) => [$row['n_seat_number'] === null ? 1 : 0, (int) $row['n_seat_number']])
            ->values()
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
