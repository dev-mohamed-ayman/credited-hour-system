<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\RegistrationStatus;
use App\Models\RegistrationCourse;
use Illuminate\Support\Collection;

/**
 * أعداد المسجلين بالمواد: students and hours per course in the term, split by approval.
 */
class CourseEnrollmentReport extends CourseTermReport
{
    public static function permission(): string
    {
        return 'course_enrollment';
    }

    public function title(): string
    {
        return 'أعداد المسجلين بالمواد';
    }

    public function description(): string
    {
        return 'عدد الطلاب المسجلين في كل مادة في الترم (معتمد / قيد الاعتماد) وإجمالي الساعات.';
    }

    public function columns(): array
    {
        return [
            'code' => 'كود المادة',
            'course' => 'المادة',
            'level' => 'الفرقة',
            'specialization' => 'التخصص',
            'n_hours' => 'ساعات المادة',
            'n_approved' => 'معتمد (مسدد)',
            'n_pending' => 'قيد الاعتماد',
            'n_total' => 'إجمالي المسجلين',
            'n_total_hours' => 'إجمالي الساعات',
        ];
    }

    public function rows(): array
    {
        return $this->enrollmentsByCourse()
            ->map(function (Collection $enrollments) {
                $hours = (int) $enrollments->first()->course?->hours;
                $approved = $enrollments->filter(fn (RegistrationCourse $enrollment) => $enrollment->registration?->status === RegistrationStatus::APPROVED)->count();

                return $this->courseColumns($enrollments) + [
                    'n_hours' => $hours,
                    'n_approved' => $approved,
                    'n_pending' => $enrollments->count() - $approved,
                    'n_total' => $enrollments->count(),
                    'n_total_hours' => $enrollments->count() * $hours,
                ];
            })
            ->values()
            ->all();
    }

    public function summary(array $rows): array
    {
        return [
            'عدد المواد' => number_format(count($rows)),
            'إجمالي التسجيلات' => number_format(collect($rows)->sum('n_total')),
            'إجمالي الساعات' => number_format(collect($rows)->sum('n_total_hours')),
        ];
    }
}
