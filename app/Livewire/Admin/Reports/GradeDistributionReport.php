<?php

namespace App\Livewire\Admin\Reports;

use App\Models\Grade;
use App\Models\RegistrationCourse;
use Illuminate\Support\Collection;

/**
 * توزيع التقديرات: how many students got each grade in every course of the term, with pass rate and average score.
 */
class GradeDistributionReport extends CourseTermReport
{
    /**
     * @var Collection<int, Grade>|null
     */
    private ?Collection $gradesCache = null;

    public static function permission(): string
    {
        return 'grade_distribution';
    }

    public function title(): string
    {
        return 'توزيع التقديرات على المواد';
    }

    public function description(): string
    {
        return 'عدد الطلاب في كل تقدير لكل مادة في الترم، ونسبة النجاح ومتوسط الدرجات.';
    }

    public function columns(): array
    {
        $columns = ['code' => 'كود المادة', 'course' => 'المادة', 'level' => 'الفرقة', 'specialization' => 'التخصص', 'n_registered' => 'المسجلين'];

        foreach ($this->grades() as $grade) {
            $columns['n_grade_'.$grade->id] = $grade->name;
        }

        return $columns + ['n_pass_rate' => 'نسبة النجاح %', 'n_average' => 'متوسط المجموع'];
    }

    public function rows(): array
    {
        $grades = $this->grades();

        return $this->enrollmentsByCourse()
            ->map(function (Collection $enrollments) use ($grades) {
                $row = $this->courseColumns($enrollments) + ['n_registered' => $enrollments->count()];

                foreach ($grades as $grade) {
                    $count = $enrollments->where('grade_id', $grade->id)->count();
                    $row['n_grade_'.$grade->id] = $count ?: '';
                }

                $graded = $enrollments->reject(fn (RegistrationCourse $enrollment) => self::isPending($enrollment));
                $scores = $graded->pluck('total_score')->filter(fn ($score) => $score !== null);

                $row['n_pass_rate'] = $graded->isNotEmpty() ? self::formatDecimal($graded->filter(fn ($e) => self::isPassed($e))->count() / $graded->count() * 100, 1) : '';
                $row['n_average'] = $scores->isNotEmpty() ? self::formatDecimal($scores->avg(), 1) : '';

                return $row;
            })
            ->values()
            ->all();
    }

    public function summary(array $rows): array
    {
        return [
            'عدد المواد' => number_format(count($rows)),
            'إجمالي التسجيلات' => number_format(collect($rows)->sum('n_registered')),
        ];
    }

    /**
     * @return Collection<int, Grade>
     */
    private function grades(): Collection
    {
        $usedGradeIds = $this->enrollmentsByCourse()->flatten()->pluck('grade_id')->unique()->all();

        return $this->gradesCache ??= Grade::query()->whereIn('id', $usedGradeIds)->orderBy('order')->orderBy('id')->get();
    }
}
