<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\RegistrationStatus;
use App\Enums\Student\StudentStatus;
use App\Models\Student;
use App\Services\GpaCalculator;
use Livewire\Attributes\Url;

/**
 * ترتيب الطلاب بالمعدل: students ranked by cumulative GPA (ties broken by earned hours).
 */
class TopStudentsReport extends TableReport
{
    #[Url(except: '25')]
    public string $limit = '25';

    public static function permission(): string
    {
        return 'top_students';
    }

    public function title(): string
    {
        return 'ترتيب الطلاب بالمعدل التراكمي';
    }

    public function description(): string
    {
        return 'أوائل الطلاب المقيدين حسب المعدل التراكمي، ولو المعدل متساوي الأولوية للساعات المكتسبة الأكثر.';
    }

    protected function extraFilters(): array
    {
        return ['limit' => ['label' => 'عدد الطلاب', 'options' => ['10' => 'أول 10', '25' => 'أول 25', '50' => 'أول 50', '100' => 'أول 100', 'all' => 'الكل']]];
    }

    public function columns(): array
    {
        return [
            'n_rank' => 'الترتيب',
            'username' => 'كود الطالب',
            'name' => 'الاسم',
            'level' => 'الفرقة',
            'specialization' => 'التخصص',
            'n_cgpa' => 'المعدل التراكمي',
            'n_earned_hours' => 'الساعات المكتسبة',
            'n_total_hours' => 'الساعات المحسوبة',
        ];
    }

    public function rows(): array
    {
        $calculator = app(GpaCalculator::class);

        $ranked = $this->filterStudents(Student::query())
            ->where('students.status', StudentStatus::REGISTERED->value)
            ->with([
                'level', 'department.specialization',
                'transferEquivalencies' => fn ($query) => $query->with(['course', 'grade']),
                'registrations' => fn ($query) => $query
                    ->whereNotIn('status', [RegistrationStatus::REJECTED->value, RegistrationStatus::CANCELLED->value])
                    ->with(['year', 'courses.course', 'courses.grade']),
            ])
            ->get()
            ->map(fn (Student $student) => ['student' => $student, 'gpa' => $calculator->cumulative($student)])
            ->filter(fn (array $item) => $item['gpa']['total_hours'] > 0)
            ->sortBy([
                fn (array $a, array $b) => $b['gpa']['gpa'] <=> $a['gpa']['gpa'],
                fn (array $a, array $b) => $b['gpa']['earned_hours'] <=> $a['gpa']['earned_hours'],
            ])
            ->values();

        if ($this->limit !== 'all') {
            $ranked = $ranked->take((int) $this->limit);
        }

        return $ranked
            ->map(fn (array $item, int $index) => [
                '_id' => $item['student']->id,
                'n_rank' => $index + 1,
                'username' => $item['student']->username,
                'name' => $item['student']->name,
                'level' => $item['student']->level?->name,
                'specialization' => $item['student']->department?->specialization?->name,
                'n_cgpa' => self::formatDecimal($item['gpa']['gpa']),
                'n_earned_hours' => $item['gpa']['earned_hours'],
                'n_total_hours' => $item['gpa']['total_hours'],
            ])
            ->all();
    }
}
