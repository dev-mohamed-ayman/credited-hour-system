<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\RegistrationStatus;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudyStatus;
use App\Models\Student;
use App\Models\Year;
use App\Services\GpaCalculator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Livewire\Attributes\Url;

/**
 * السجل الدراسي: the full study file of every student in a level, like chs studyReport.
 */
class StudyRecordReport extends TableReport
{
    #[Url(except: '')]
    public string $studyStatus = '';

    #[Url(except: '')]
    public string $studentStatus = '';

    public static function permission(): string
    {
        return 'study_record';
    }

    public function title(): string
    {
        return 'السجل الدراسي';
    }

    public function description(): string
    {
        return 'بيانات الطالب الشخصية والدراسية والشهادة والمعدل التراكمي لكل طلاب الفرقة.';
    }

    protected function extraFilters(): array
    {
        return [
            'studyStatus' => ['label' => 'حالة القيد', 'options' => ['' => 'الكل'] + collect(StudyStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
            'studentStatus' => ['label' => 'الحالة الدراسية', 'options' => ['' => 'الكل'] + collect(StudentStatus::cases())->mapWithKeys(fn ($s) => [$s->value => $s->label()])->all()],
        ];
    }

    public function columns(): array
    {
        return [
            'n_seat_number' => 'رقم الجلوس',
            'username' => 'كود الطالب',
            'name' => 'الاسم',
            'enrollment_year' => 'سنة القيد بالمعهد',
            'n_enrollment_years' => 'عدد سنين القيد',
            'level' => 'الفرقة',
            'specialization' => 'التخصص',
            'department' => 'الشعبة',
            'gender' => 'النوع',
            'nationality' => 'الجنسية',
            'religion' => 'الديانة',
            'n_birth_day' => 'يوم الميلاد',
            'n_birth_month' => 'شهر الميلاد',
            'n_birth_year' => 'سنة الميلاد',
            'national_id' => 'الرقم القومي',
            'study_status' => 'حالة القيد',
            'status' => 'الحالة الدراسية',
            'application_category' => 'تصنيف القبول',
            'certificate' => 'الشهادة الحاصل عليها',
            'n_certificate_score' => 'مجموع الشهادة',
            'certificate_date' => 'تاريخ الشهادة',
            'n_cgpa' => 'المعدل التراكمي',
            'n_earned_hours' => 'الساعات المكتسبة',
            'n_total_hours' => 'الساعات المحسوبة',
            'address' => 'العنوان',
            'phone' => 'رقم الهاتف',
            'guardian_job' => 'مهنة ولي الأمر',
            'enlistment' => 'موقف التجنيد',
            'notes' => 'ملاحظات',
        ];
    }

    public function rows(): array
    {
        $calculator = app(GpaCalculator::class);
        $currentStartYear = $this->startYear(Year::current()?->year);

        return $this->filterStudents(Student::query())
            ->with([
                'level', 'department.specialization', 'nationality', 'certificateType', 'year', 'enlistment',
                'transferEquivalencies' => fn ($query) => $query->with(['course', 'grade']),
                'registrations' => fn ($query) => $query
                    ->whereNotIn('status', [RegistrationStatus::REJECTED->value, RegistrationStatus::CANCELLED->value])
                    ->with(['year', 'courses.course', 'courses.grade']),
            ])
            ->when($this->studyStatus !== '', fn (Builder $q) => $q->where('students.study_status', $this->studyStatus))
            ->when($this->studentStatus !== '', fn (Builder $q) => $q->where('students.status', $this->studentStatus))
            ->orderBy('students.name')
            ->orderBy('students.username')
            ->get()
            ->map(function (Student $student) use ($calculator, $currentStartYear) {
                $gpa = $calculator->cumulative($student);
                $birthDate = $student->birth_date ? Carbon::parse($student->birth_date) : null;
                $enrollmentStartYear = $this->startYear($student->year?->year);

                return [
                    '_id' => $student->id,
                    'n_seat_number' => $student->seat_number,
                    'username' => $student->username,
                    'name' => $student->name,
                    'enrollment_year' => $student->year?->year,
                    'n_enrollment_years' => $currentStartYear && $enrollmentStartYear ? max(1, $currentStartYear - $enrollmentStartYear + 1) : null,
                    'level' => $student->level?->name,
                    'specialization' => $student->department?->specialization?->name,
                    'department' => $student->department?->name,
                    'gender' => match ($student->gender) {
                        'male' => 'ذكر',
                        'female' => 'أنثى',
                        default => $student->gender,
                    },
                    'nationality' => $student->nationality?->name,
                    'religion' => $student->religion,
                    'n_birth_day' => $birthDate?->day,
                    'n_birth_month' => $birthDate?->month,
                    'n_birth_year' => $birthDate?->year,
                    'national_id' => $student->national_id,
                    'study_status' => $student->study_status?->label(),
                    'status' => $student->status?->label(),
                    'application_category' => $student->application_category?->label(),
                    'certificate' => $student->certificateType?->name,
                    'n_certificate_score' => $student->score,
                    'certificate_date' => $student->graduation_date,
                    'n_cgpa' => $gpa['total_hours'] > 0 ? self::formatDecimal($gpa['gpa']) : null,
                    'n_earned_hours' => $gpa['earned_hours'],
                    'n_total_hours' => $gpa['total_hours'],
                    'address' => $student->address,
                    'phone' => $student->phone,
                    'guardian_job' => $student->guardian_job,
                    'enlistment' => $student->enlistment?->status?->label(),
                    'notes' => $student->status_notes,
                ];
            })
            ->all();
    }

    private function startYear(?string $yearName): ?int
    {
        return $yearName && preg_match('/(\d{4})/', $yearName, $matches) ? (int) $matches[1] : null;
    }
}
