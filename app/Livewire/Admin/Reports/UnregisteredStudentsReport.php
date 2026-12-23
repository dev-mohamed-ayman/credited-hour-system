<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\RegistrationStatus;
use App\Enums\Student\StudentStatus;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

/**
 * كشف الطلاب غير المسجلين: students of a level who hold no registration this term, like chs unregisteredStudentsSubjectReport.
 */
class UnregisteredStudentsReport extends TableReport
{
    #[Url(except: StudentStatus::REGISTERED->value)]
    public string $studentStatus = StudentStatus::REGISTERED->value;

    public static function permission(): string
    {
        return 'unregistered';
    }

    public function title(): string
    {
        return 'كشف الطلاب غير المسجلين';
    }

    public function description(): string
    {
        return 'طلاب الفرقة اللي ملهمش تسجيل (قيد الاعتماد أو معتمد) في الترم، مع بيانات التواصل.';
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
            'username' => 'كود الطالب',
            'name' => 'الاسم',
            'level' => 'الفرقة',
            'specialization' => 'التخصص',
            'study_status' => 'حالة القيد',
            'status' => 'الحالة الدراسية',
            'phone' => 'رقم الموبايل',
            'guardian_phone' => 'رقم ولي الأمر',
            'address' => 'العنوان',
        ];
    }

    public function rows(): array
    {
        return $this->filterStudents(Student::query())
            ->with(['level', 'department.specialization'])
            ->when($this->studentStatus !== '', fn (Builder $q) => $q->where('students.status', $this->studentStatus))
            ->whereDoesntHave('registrations', fn (Builder $q) => $q
                ->where('year_id', $this->yearId)
                ->where('semester', $this->selectedSemester()?->value)
                ->whereIn('status', [RegistrationStatus::PENDING->value, RegistrationStatus::APPROVED->value]))
            ->orderBy('students.name')
            ->get()
            ->map(fn (Student $student) => [
                '_id' => $student->id,
                'username' => $student->username,
                'name' => $student->name,
                'level' => $student->level?->name,
                'specialization' => $student->department?->specialization?->name,
                'study_status' => $student->study_status?->label(),
                'status' => $student->status?->label(),
                'phone' => $student->phone,
                'guardian_phone' => collect([$student->guardian_phone_1, $student->guardian_phone_2])->filter()->implode(' / '),
                'address' => $student->address,
            ])
            ->all();
    }
}
