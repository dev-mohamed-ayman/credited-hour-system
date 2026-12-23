<?php

namespace App\Livewire\Admin\Reports;

use App\Models\RegistrationCourse;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/**
 * المواد غير مكتملة النتيجة: courses of the term that still have students without a result.
 */
class PendingResultsReport extends CourseTermReport
{
    #[Url(except: '1')]
    public string $incompleteOnly = '1';

    public static function permission(): string
    {
        return 'pending_results';
    }

    public function title(): string
    {
        return 'متابعة رفع النتائج';
    }

    public function description(): string
    {
        return 'المواد اللي لسه فيها طلاب نتيجتهم Pending في الترم، ونسبة اكتمال رفع النتيجة لكل مادة.';
    }

    protected function extraFilters(): array
    {
        return ['incompleteOnly' => ['label' => 'المواد', 'options' => ['1' => 'غير المكتملة فقط', '' => 'كل المواد']]];
    }

    public function columns(): array
    {
        return [
            'code' => 'كود المادة',
            'course' => 'المادة',
            'level' => 'الفرقة',
            'specialization' => 'التخصص',
            'n_registered' => 'المسجلين',
            'n_graded' => 'تم رفع نتيجتهم',
            'n_pending' => 'لسه Pending',
            'n_completion' => 'نسبة الاكتمال %',
            'last_upload' => 'آخر رفع',
        ];
    }

    public function rows(): array
    {
        return $this->enrollmentsByCourse()
            ->map(function (Collection $enrollments) {
                $pending = $enrollments->filter(fn (RegistrationCourse $enrollment) => self::isPending($enrollment))->count();
                $graded = $enrollments->count() - $pending;

                return $this->courseColumns($enrollments) + [
                    'n_registered' => $enrollments->count(),
                    'n_graded' => $graded,
                    'n_pending' => $pending,
                    'n_completion' => self::formatDecimal($graded / $enrollments->count() * 100, 1),
                    'last_upload' => $enrollments->max('result_uploaded_at')?->format('Y-m-d H:i'),
                ];
            })
            ->when($this->incompleteOnly === '1', fn (Collection $rows) => $rows->filter(fn (array $row) => $row['n_pending'] > 0))
            ->sortByDesc('n_pending')
            ->values()
            ->all();
    }

    public function summary(array $rows): array
    {
        $registered = collect($rows)->sum('n_registered');
        $pending = collect($rows)->sum('n_pending');

        return [
            'عدد المواد' => number_format(count($rows)),
            'نتائج لسه Pending' => number_format($pending),
            'نسبة الاكتمال' => ($registered > 0 ? self::formatDecimal(($registered - $pending) / $registered * 100, 1) : '0').'%',
        ];
    }
}
