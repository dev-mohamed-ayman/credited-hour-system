<?php

namespace App\Livewire\Admin\Reports;

use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Reports hub: every report the user may open, grouped by specialization.
 */
class Index extends Component
{
    /**
     * @return array<int, array{title: string, icon: string, color: string, reports: array<int, array{title: string, description: string, icon: string, route: string, params: array<string, string>, permissions: array<int, string>, new?: bool}>}>
     */
    public static function catalog(): array
    {
        return [
            [
                'title' => 'شئون الطلاب',
                'icon' => 'tabler-users',
                'color' => 'primary',
                'reports' => [
                    ['title' => 'سجل التجنيد', 'description' => 'الطلاب الذكور المصريين وموقفهم من التجنيد لمكتب الاتصال العسكري.', 'icon' => 'tabler-shield-star', 'route' => 'reports.enlistment', 'params' => [], 'permissions' => ['reports.enlistment']],
                    ['title' => 'السجل الدراسي', 'description' => 'البيانات الشخصية والدراسية والشهادة والمعدل لكل طلاب الفرقة.', 'icon' => 'tabler-id-badge-2', 'route' => 'reports.study-record', 'params' => [], 'permissions' => ['reports.study_record']],
                    ['title' => 'كشف أرقام الجلوس', 'description' => 'أرقام جلوس الطلاب مرتبة بالرقم لكل فرقة وتخصص.', 'icon' => 'tabler-armchair', 'route' => 'reports.seat-numbers', 'params' => [], 'permissions' => ['reports.seat_numbers']],
                    ['title' => 'الطلاب الحاصلين على إنذارات', 'description' => 'الطلاب اللي عليهم إنذارات وعدد الإنذارات الحالية.', 'icon' => 'tabler-alert-triangle', 'route' => 'reports.warnings', 'params' => [], 'permissions' => ['reports.warnings']],
                    ['title' => 'بيان حالة طالب', 'description' => 'ابحث عن الطالب واطبع بيان الحالة من صفحته.', 'icon' => 'tabler-file-text', 'route' => 'student-search.index', 'params' => [], 'permissions' => ['students.view']],
                ],
            ],
            [
                'title' => 'التسجيل',
                'icon' => 'tabler-clipboard-list',
                'color' => 'info',
                'reports' => [
                    ['title' => 'كشف الطلاب المسددين بالمواد', 'description' => 'الطلاب المعتمد تسجيلهم وعلامة ✓ تحت كل مادة ومواد التخلف.', 'icon' => 'tabler-circle-check', 'route' => 'reports.registered-courses', 'params' => ['mode' => 'paid'], 'permissions' => ['reports.registered_courses']],
                    ['title' => 'كشف الطلاب المسجلين بالمواد', 'description' => 'كل المسجلين (معتمد وقيد الاعتماد) بالمواد ورقم الجلوس والسكشن.', 'icon' => 'tabler-list-check', 'route' => 'reports.registered-courses', 'params' => ['mode' => 'all'], 'permissions' => ['reports.registered_courses']],
                    ['title' => 'كشف أرقام الجلوس بالمواد', 'description' => 'الطلاب المقيدين المسددين بأرقام جلوسهم والمواد المسجلة.', 'icon' => 'tabler-table', 'route' => 'reports.registered-courses', 'params' => ['mode' => 'paid', 'enrolledOnly' => '1'], 'permissions' => ['reports.registered_courses']],
                    ['title' => 'الطلاب غير المسجلين', 'description' => 'طلاب الفرقة اللي لسه مسجلوش في الترم مع أرقام التواصل.', 'icon' => 'tabler-user-x', 'route' => 'reports.unregistered', 'params' => [], 'permissions' => ['reports.unregistered']],
                    ['title' => 'أعداد المسجلين بالمواد', 'description' => 'عدد الطلاب والساعات في كل مادة (معتمد / قيد الاعتماد).', 'icon' => 'tabler-chart-histogram', 'route' => 'reports.course-enrollment', 'params' => [], 'permissions' => ['reports.course_enrollment'], 'new' => true],
                    ['title' => 'تصدير تسجيلات مقرر بالدرجات', 'description' => 'سجل التسجيلات: طلاب كل مادة بأعمال السنة والتحريري والتقدير.', 'icon' => 'tabler-file-spreadsheet', 'route' => 'registration-log.index', 'params' => [], 'permissions' => ['course_registrations.view']],
                ],
            ],
            [
                'title' => 'الكنترول والنتائج',
                'icon' => 'tabler-certificate',
                'color' => 'success',
                'reports' => [
                    ['title' => 'كشوف الدرجات', 'description' => 'بيان نتيجة العام لكل طالب جاهز للطباعة بالمعدل الفصلي والتراكمي.', 'icon' => 'tabler-file-certificate', 'route' => 'reports.grade-sheets', 'params' => [], 'permissions' => ['reports.grade_sheets']],
                    ['title' => 'متابعة رفع النتائج', 'description' => 'المواد اللي لسه فيها نتائج Pending ونسبة الاكتمال.', 'icon' => 'tabler-hourglass', 'route' => 'reports.pending-results', 'params' => [], 'permissions' => ['reports.pending_results'], 'new' => true],
                    ['title' => 'توزيع التقديرات على المواد', 'description' => 'عدد الطلاب في كل تقدير ونسبة النجاح ومتوسط الدرجات لكل مادة.', 'icon' => 'tabler-chart-bar', 'route' => 'reports.grade-distribution', 'params' => [], 'permissions' => ['reports.grade_distribution'], 'new' => true],
                    ['title' => 'ترتيب الطلاب بالمعدل', 'description' => 'أوائل الطلاب حسب المعدل التراكمي والساعات المكتسبة.', 'icon' => 'tabler-trophy', 'route' => 'reports.top-students', 'params' => [], 'permissions' => ['reports.top_students'], 'new' => true],
                ],
            ],
            [
                'title' => 'القاعات والامتحانات',
                'icon' => 'tabler-building',
                'color' => 'secondary',
                'reports' => [
                    ['title' => 'إحصائيات القاعات', 'description' => 'استخدام كل قاعة في الترم: المحاضرات وساعاتها، واللجان وطلابها ونسبة الإشغال.', 'icon' => 'tabler-door', 'route' => 'reports.venue-stats', 'params' => [], 'permissions' => ['reports.venue_stats'], 'new' => true],
                    ['title' => 'لجان الامتحانات', 'description' => 'اللجان وطلابها وجداولها وكشوف اللجان للطباعة.', 'icon' => 'tabler-calendar-event', 'route' => 'exam-schedules.index', 'params' => [], 'permissions' => ['exam_schedules.view']],
                ],
            ],
            [
                'title' => 'المالية',
                'icon' => 'tabler-cash',
                'color' => 'warning',
                'reports' => [
                    ['title' => 'تحليل المتحصلات اليومي', 'description' => 'المتحصلات لكل يوم موزعة على نوع المصاريف وطريقة السداد.', 'icon' => 'tabler-chart-line', 'route' => 'reports.daily-collections', 'params' => [], 'permissions' => ['reports.daily_collections']],
                    ['title' => 'المتحصلات اليومية والفترة', 'description' => 'حوافظ اليوم أو الفترة بالتفصيل والإجماليات وحركات المحافظ.', 'icon' => 'tabler-calendar-dollar', 'route' => 'admin.finance.daily-payments', 'params' => [], 'permissions' => ['finance.view']],
                    ['title' => 'السجل المالي للطلاب', 'description' => 'المصاريف الدراسية والأخرى والخصومات والمتبقي لكل طالب.', 'icon' => 'tabler-report-money', 'route' => 'admin.finance.students-review', 'params' => [], 'permissions' => ['finance.view']],
                    ['title' => 'أرصدة المحافظ', 'description' => 'أرصدة محافظ الطلاب وحالة السداد.', 'icon' => 'tabler-wallet', 'route' => 'admin.finance.wallets-report', 'params' => [], 'permissions' => ['finance.view']],
                ],
            ],
            [
                'title' => 'الإدارة العليا',
                'icon' => 'tabler-building-bank',
                'color' => 'danger',
                'reports' => [
                    ['title' => 'إحصائيات الترم', 'description' => 'الطلاب والتسجيل والمصاريف لكل فرقة وتخصص وحالة قيد.', 'icon' => 'tabler-chart-dots', 'route' => 'chairman.semester-stats', 'params' => [], 'permissions' => ['chairman_reports.students_stats', 'chairman_reports.registration_stats', 'chairman_reports.fees_stats']],
                    ['title' => 'تقرير المتحصلات المالية', 'description' => 'المتحصلات في فترة موزعة على التخصص والفرقة ونوع المصاريف.', 'icon' => 'tabler-coins', 'route' => 'chairman.finance-report', 'params' => [], 'permissions' => ['chairman_reports.finance_report']],
                ],
            ],
        ];
    }

    /**
     * Permissions that open the hub itself: any dedicated report.
     *
     * @return array<int, string>
     */
    public static function hubPermissions(): array
    {
        return collect(array_keys(config('permissions.reports.actions')))
            ->reject(fn (string $action) => in_array($action, ['export', 'enlistment_edit'], true))
            ->map(fn (string $action) => "reports.{$action}")
            ->values()
            ->all();
    }

    public function render(): View
    {
        $user = auth()->user();

        abort_unless($user->canAny(self::hubPermissions()), 403);

        $groups = collect(self::catalog())
            ->map(function (array $group) use ($user) {
                $group['reports'] = array_values(array_filter($group['reports'], fn (array $report) => $user->canAny($report['permissions'])));

                return $group;
            })
            ->filter(fn (array $group) => $group['reports'] !== [])
            ->values();

        return view('livewire.admin.reports.index', ['groups' => $groups])
            ->extends('admin.layouts.app')
            ->section('content');
    }
}
