<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Enums\Semester;
use App\Enums\Student\StudentStatus;
use App\Enums\Student\StudyStatus;
use App\Models\Level;
use App\Models\Registration;
use App\Models\Specialization;
use App\Models\Student;
use App\Models\StudentFeeTicket;
use App\Models\StudentWallet;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Aggregates the chairman (management) statistics: the semester matrix of students,
 * registrations and fees per level / specialization / study status, and the collections
 * report of paid fee tickets over a date range.
 */
class ChairmanStatsService
{
    public const UNSPECIFIED = 'none';

    /**
     * Every row of the semester matrix, keyed by metric, with the permission group that unlocks it.
     *
     * @var array<string, array{label: string, group: string, format: string}>
     */
    public const METRICS = [
        'total_students' => ['label' => 'إجمالي عدد الطلاب', 'group' => 'students_stats', 'format' => 'count'],
        'enrolled_students' => ['label' => 'الطلاب المقيدين', 'group' => 'students_stats', 'format' => 'count'],
        'registered_students' => ['label' => 'الطلاب المسجلين', 'group' => 'registration_stats', 'format' => 'count'],
        'approved_students' => ['label' => 'الطلاب المسددين (تسجيل معتمد)', 'group' => 'registration_stats', 'format' => 'count'],
        'pending_students' => ['label' => 'تسجيلات بانتظار الاعتماد', 'group' => 'registration_stats', 'format' => 'count'],
        'registered_hours' => ['label' => 'الساعات المسجلة', 'group' => 'registration_stats', 'format' => 'count'],
        'approved_hours' => ['label' => 'الساعات المسددة', 'group' => 'registration_stats', 'format' => 'count'],
        'study_due' => ['label' => 'إجمالي المصاريف الدراسية المستحقة', 'group' => 'fees_stats', 'format' => 'money'],
        'study_paid' => ['label' => 'إجمالي المصاريف الدراسية المسددة', 'group' => 'fees_stats', 'format' => 'money'],
        'study_discount' => ['label' => 'خصومات المصاريف الدراسية', 'group' => 'fees_stats', 'format' => 'money'],
        'study_remaining' => ['label' => 'المتبقي من المصاريف الدراسية', 'group' => 'fees_stats', 'format' => 'money'],
        'other_due' => ['label' => 'إجمالي المصاريف الأخرى المستحقة', 'group' => 'fees_stats', 'format' => 'money'],
        'other_paid' => ['label' => 'إجمالي المصاريف الأخرى المسددة', 'group' => 'fees_stats', 'format' => 'money'],
        'other_discount' => ['label' => 'خصومات المصاريف الأخرى', 'group' => 'fees_stats', 'format' => 'money'],
        'other_remaining' => ['label' => 'المتبقي من المصاريف الأخرى', 'group' => 'fees_stats', 'format' => 'money'],
        'wallet_balance' => ['label' => 'إجمالي أرصدة المحافظ', 'group' => 'fees_stats', 'format' => 'money'],
    ];

    /**
     * Collections report categories, keyed by fee ticket type.
     *
     * @var array<string, string>
     */
    public const FEE_CATEGORIES = [
        'registration' => 'المصاريف الدراسية',
        'additional' => 'المصاريف الإضافية (الإدارية)',
        'military_education' => 'مصاريف التربية العسكرية',
        'other' => 'مصاريف أخرى',
    ];

    /**
     * Build the semester matrix. Students are grouped by their current level, specialization and study status.
     *
     * @param  array<int, string>  $groups  Permission groups (students_stats, registration_stats, fees_stats) to compute.
     * @return array<string, array<string, float>> metric => [cellKey => value]
     */
    public function semesterMatrix(int $yearId, Semester $semester, array $groups): array
    {
        $values = [];

        if (in_array('students_stats', $groups, true)) {
            $rows = $this->groupedByStudent(Student::query())
                ->selectRaw('COUNT(*) as total_students')
                ->selectRaw('SUM(CASE WHEN students.status = ? THEN 1 ELSE 0 END) as enrolled_students', [StudentStatus::REGISTERED->value])
                ->get();

            $this->collect($values, $rows, ['total_students', 'enrolled_students']);
        }

        if (in_array('registration_stats', $groups, true)) {
            $activeStatuses = [RegistrationStatus::PENDING->value, RegistrationStatus::APPROVED->value];
            $approved = RegistrationStatus::APPROVED->value;
            $pending = RegistrationStatus::PENDING->value;

            $registrations = $this->groupedByStudent(
                Registration::query()
                    ->join('students', 'students.id', '=', 'registrations.student_id')
                    ->whereNull('students.deleted_at')
                    ->where('registrations.year_id', $yearId)
                    ->where('registrations.semester', $semester->value)
                    ->whereIn('registrations.status', $activeStatuses)
            )
                ->selectRaw('COUNT(DISTINCT registrations.student_id) as registered_students')
                ->selectRaw('COUNT(DISTINCT CASE WHEN registrations.status = ? THEN registrations.student_id END) as approved_students', [$approved])
                ->selectRaw('COUNT(DISTINCT CASE WHEN registrations.status = ? THEN registrations.student_id END) as pending_students', [$pending])
                ->get();

            $this->collect($values, $registrations, ['registered_students', 'approved_students', 'pending_students']);

            $hours = $this->groupedByStudent(
                Registration::query()
                    ->join('students', 'students.id', '=', 'registrations.student_id')
                    ->join('registration_courses', 'registration_courses.registration_id', '=', 'registrations.id')
                    ->join('courses', 'courses.id', '=', 'registration_courses.course_id')
                    ->whereNull('students.deleted_at')
                    ->where('registrations.year_id', $yearId)
                    ->where('registrations.semester', $semester->value)
                    ->whereIn('registrations.status', $activeStatuses)
            )
                ->selectRaw('COALESCE(SUM(courses.hours), 0) as registered_hours')
                ->selectRaw('COALESCE(SUM(CASE WHEN registrations.status = ? THEN courses.hours ELSE 0 END), 0) as approved_hours', [$approved])
                ->get();

            $this->collect($values, $hours, ['registered_hours', 'approved_hours']);
        }

        if (in_array('fees_stats', $groups, true)) {
            $tickets = $this->groupedByStudent(
                StudentFeeTicket::query()
                    ->join('students', 'students.id', '=', 'student_fee_tickets.student_id')
                    ->whereNull('students.deleted_at')
                    ->where('student_fee_tickets.status', '!=', 'cancelled')
                    ->where('student_fee_tickets.year_id', $yearId)
                    ->where('student_fee_tickets.semester', $semester->value)
            )
                ->selectRaw("SUM(CASE WHEN fee_type = 'registration' THEN COALESCE(original_amount, amount) ELSE 0 END) as study_due")
                ->selectRaw("SUM(CASE WHEN fee_type = 'registration' AND student_fee_tickets.status = 'paid' THEN amount ELSE 0 END) as study_paid")
                ->selectRaw("SUM(CASE WHEN fee_type = 'registration' THEN COALESCE(discount_amount, 0) ELSE 0 END) as study_discount")
                ->selectRaw("SUM(CASE WHEN fee_type != 'registration' THEN COALESCE(original_amount, amount) ELSE 0 END) as other_due")
                ->selectRaw("SUM(CASE WHEN fee_type != 'registration' AND student_fee_tickets.status = 'paid' THEN amount ELSE 0 END) as other_paid")
                ->selectRaw("SUM(CASE WHEN fee_type != 'registration' THEN COALESCE(discount_amount, 0) ELSE 0 END) as other_discount")
                ->get()
                ->each(function (object $row) {
                    $row->study_remaining = (float) $row->study_due - (float) $row->study_paid - (float) $row->study_discount;
                    $row->other_remaining = (float) $row->other_due - (float) $row->other_paid - (float) $row->other_discount;
                });

            $this->collect($values, $tickets, [
                'study_due', 'study_paid', 'study_discount', 'study_remaining',
                'other_due', 'other_paid', 'other_discount', 'other_remaining',
            ]);

            $wallets = $this->groupedByStudent(
                StudentWallet::query()
                    ->join('students', 'students.id', '=', 'student_wallets.student_id')
                    ->whereNull('students.deleted_at')
            )
                ->selectRaw('COALESCE(SUM(student_wallets.balance), 0) as wallet_balance')
                ->get();

            $this->collect($values, $wallets, ['wallet_balance']);
        }

        return $values;
    }

    /**
     * Study status buckets shown as the innermost column level, in display order.
     *
     * @return array<string, string> key => label
     */
    public function studyStatusColumns(): array
    {
        $columns = [];

        foreach (StudyStatus::cases() as $status) {
            $columns[$status->value] = $status->label();
        }

        $columns[self::UNSPECIFIED] = 'غير محدد';

        return $columns;
    }

    public static function cellKey(int $levelId, int $specializationId, string $studyStatus): string
    {
        return "{$levelId}|{$specializationId}|{$studyStatus}";
    }

    /**
     * Paid fee tickets in the date range, pivoted by specialization (rows) and level (columns) for each fee category.
     *
     * Tickets are grouped by the specialization and level recorded on the ticket when it was issued,
     * so past periods keep the placement the student had at that time.
     *
     * @return array{
     *     specializations: array<int, string>,
     *     levels: array<int, string>,
     *     categories: array<string, array{label: string, cells: array<int, array<int, float>>, row_totals: array<int, float>, column_totals: array<int, float>, total: float, count: int}>,
     *     overall: array{label: string, cells: array<int, array<int, float>>, row_totals: array<int, float>, column_totals: array<int, float>, total: float, count: int},
     *     methods: array<string, array{label: string, total: float, count: int}>
     * }
     */
    public function collectionsReport(CarbonInterface $from, CarbonInterface $to): array
    {
        $paidTickets = StudentFeeTicket::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $rows = (clone $paidTickets)
            ->toBase()
            ->select('specialization_id', 'level_id', 'fee_type')
            ->selectRaw('COALESCE(SUM(amount), 0) as total_amount')
            ->selectRaw('COUNT(*) as tickets_count')
            ->groupBy('specialization_id', 'level_id', 'fee_type')
            ->get();

        $specializations = Specialization::query()->orderBy('name')->pluck('name', 'id')->all();
        $levels = Level::query()->orderBy('id')->pluck('name', 'id')->all();

        if ($rows->contains(fn (object $row) => $row->specialization_id === null || ! isset($specializations[$row->specialization_id]))) {
            $specializations[0] = 'غير محدد';
        }

        if ($rows->contains(fn (object $row) => $row->level_id === null || ! isset($levels[$row->level_id]))) {
            $levels[0] = 'غير محدد';
        }

        $categories = [];

        foreach (self::FEE_CATEGORIES as $type => $label) {
            $categories[$type] = $this->pivot(
                $label,
                $rows->filter(fn (object $row) => $row->fee_type === $type
                    || ($type === 'other' && ! array_key_exists($row->fee_type, self::FEE_CATEGORIES))),
                $specializations,
                $levels,
            );
        }

        $methodLabels = ['cash' => 'نقدي', 'credit' => 'فيزا', 'both' => 'نقدي وفيزا'];
        $methods = [];

        $methodRows = (clone $paidTickets)
            ->toBase()
            ->select('payment_method')
            ->selectRaw('COALESCE(SUM(amount), 0) as total_amount')
            ->selectRaw('COUNT(*) as tickets_count')
            ->groupBy('payment_method')
            ->get();

        foreach ($methodRows as $row) {
            $key = $row->payment_method ?? self::UNSPECIFIED;
            $methods[$key] = [
                'label' => $methodLabels[$key] ?? 'غير محدد',
                'total' => (float) $row->total_amount,
                'count' => (int) $row->tickets_count,
            ];
        }

        return [
            'specializations' => $specializations,
            'levels' => $levels,
            'categories' => $categories,
            'overall' => $this->pivot('الإجمالي العام للمتحصلات', $rows, $specializations, $levels),
            'methods' => $methods,
        ];
    }

    /**
     * Add the student grouping columns (level, specialization, study status) to a query that already joins students.
     */
    private function groupedByStudent(Builder $query): \Illuminate\Database\Query\Builder
    {
        return $query
            ->join('departments', 'departments.id', '=', 'students.department_id')
            ->toBase()
            ->select('students.level_id', 'departments.specialization_id', 'students.study_status')
            ->whereNotNull('students.level_id')
            ->groupBy('students.level_id', 'departments.specialization_id', 'students.study_status');
    }

    /**
     * @param  array<string, array<string, float>>  $values
     * @param  Collection<int, object>  $rows
     * @param  array<int, string>  $metrics
     */
    private function collect(array &$values, Collection $rows, array $metrics): void
    {
        foreach ($rows as $row) {
            $key = self::cellKey((int) $row->level_id, (int) $row->specialization_id, $row->study_status ?: self::UNSPECIFIED);

            foreach ($metrics as $metric) {
                $values[$metric][$key] = ($values[$metric][$key] ?? 0) + (float) $row->{$metric};
            }
        }
    }

    /**
     * @param  Collection<int, object>  $rows
     * @param  array<int, string>  $specializations
     * @param  array<int, string>  $levels
     * @return array{label: string, cells: array<int, array<int, float>>, row_totals: array<int, float>, column_totals: array<int, float>, total: float, count: int}
     */
    private function pivot(string $label, Collection $rows, array $specializations, array $levels): array
    {
        $cells = [];
        $rowTotals = array_fill_keys(array_keys($specializations), 0.0);
        $columnTotals = array_fill_keys(array_keys($levels), 0.0);
        $total = 0.0;
        $count = 0;

        foreach ($rows as $row) {
            $specializationId = isset($specializations[$row->specialization_id]) ? (int) $row->specialization_id : 0;
            $levelId = isset($levels[$row->level_id]) ? (int) $row->level_id : 0;
            $amount = (float) $row->total_amount;

            $cells[$specializationId][$levelId] = ($cells[$specializationId][$levelId] ?? 0) + $amount;
            $rowTotals[$specializationId] += $amount;
            $columnTotals[$levelId] += $amount;
            $total += $amount;
            $count += (int) $row->tickets_count;
        }

        return [
            'label' => $label,
            'cells' => $cells,
            'row_totals' => $rowTotals,
            'column_totals' => $columnTotals,
            'total' => $total,
            'count' => $count,
        ];
    }
}
