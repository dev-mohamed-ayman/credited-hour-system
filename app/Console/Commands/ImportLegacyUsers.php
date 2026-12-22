<?php

namespace App\Console\Commands;

use App\Models\AcademicAdvisor;
use App\Models\User;
use App\Services\PermissionSyncService;
use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class ImportLegacyUsers extends Command
{
    protected $signature = 'users:import-legacy
        {--connection=chs : Connection holding the old CHS tables (a "chs" connection is derived from mysql when not configured)}
        {--advisor-capacity=100 : max_students given to newly created academic advisors}';

    protected $description = 'ترحيل موظفي النظام القديم (chs) إلى المستخدمين والمرشدين الأكاديميين مع مطابقة صلاحياتهم';

    /**
     * Old roles whose holders could open every page of their area regardless of has_permissions.
     */
    private const SUPER_ADMIN_ROLES = ['owner', 'admin'];

    private const ADVISOR_ROLE = 'academic_advising';

    private const IGNORED_ROLES = ['student'];

    /**
     * Arabic department label used as the prefix of every generated role name.
     *
     * @var array<string, string>
     */
    private const DEPARTMENT_LABELS = [
        'student_affairs' => 'شئون الطلاب',
        'finance' => 'المالية',
        'control' => 'الكنترول',
        'chairman' => 'رئيس مجلس الإدارة',
    ];

    /**
     * Role-name overrides for old actions that share a label with another action of the same department
     * ("6-التقارير" and "13-التقارير" are different screens in finance).
     *
     * @var array<string, array<string, string>>
     */
    private const ACTION_LABELS = [
        'finance' => ['13-التقارير' => 'تقارير الطلاب'],
    ];

    /**
     * Permissions included in every generated role (the old /main dashboard was open to all staff).
     *
     * @var list<string>
     */
    private const BASE_PERMISSIONS = ['dashboard.view'];

    /**
     * Permissions granted by role alone (the old chairman role never consulted has_permissions).
     *
     * @var array<string, list<string>>
     */
    private const ROLE_PERMISSIONS = [
        'chairman' => [
            'chairman_reports.students_stats',
            'chairman_reports.registration_stats',
            'chairman_reports.fees_stats',
            'chairman_reports.export',
        ],
    ];

    /**
     * Old "role => action" grants mapped to new permission names. A trailing ".*" expands to every
     * existing permission with that prefix (page sections / columns the old page always showed).
     *
     * @var array<string, array<string, list<string>>>
     */
    private const ACTION_PERMISSIONS = [
        'student_affairs' => [
            '1-اضافة طالب' => ['students.create'],
            '2-بحث عن طالب' => ['student_search.view', 'student_search.section.*', 'student_profile.view', 'student_profile.print_report', 'student_profile.section.summary', 'student_profile.section.notes', 'student_profile.section.personal', 'student_profile.section.academic', 'student_profile.section.guardian', 'student_profile.section.scores', 'student_profile.section.military', 'student_profile.section.terms', 'student_profile.section.quick_details'],
            '3-قائمة الطلاب' => ['students.view', 'students.filter', 'students.choose_columns', 'students.column.*', 'student_profile.view', 'student_profile.section.summary', 'student_profile.section.personal', 'student_profile.section.academic', 'student_profile.section.guardian', 'student_profile.section.quick_details'],
            '4-تغير بيانات الطالب' => ['students.view', 'students.edit', 'students.toggle_is_foreign', 'students.toggle_military'],
            '5-مسح طالب' => ['students.view', 'students.delete'],
            '6-بيان حالة الطالب' => ['student_status.view', 'student_status.section.*', 'student_status.column.*'],
            '7-تنبيه الطلاب' => ['student_warnings.view', 'student_warnings.create', 'student_warnings.delete', 'student_warnings.column.*'],
            '8-معادلة المواد للمحولين' => ['transfer_equivalency.view', 'transfer_equivalency.create', 'transfer_equivalency.delete'],
            '9-الاعذار و وقف القيد' => ['student_excuses.view', 'student_excuses.create', 'student_excuses.delete', 'student_excuses.column.*'],
            '11-إصدار حافظة دراسية' => ['fee_issuance.view', 'fee_issuance.issue', 'fee_issuance.print_ticket', 'fee_issuance.delete_ticket', 'fee_issuance.section.registration_fees', 'fee_issuance.section.issued_tickets', 'fee_issuance.column.*'],
            '12-مصروفات اخري' => ['fee_issuance.view', 'fee_issuance.add_other_fee', 'fee_issuance.remove_other_fee', 'fee_issuance.section.other_fees', 'fee_issuance.section.issued_tickets', 'fee_issuance.column.*'],
            '13-التقارير' => ['reports.enlistment', 'reports.study_record', 'reports.registered_courses', 'reports.unregistered', 'reports.seat_numbers', 'reports.warnings', 'reports.export'],
            '14-بيان حالة المالية للطالب' => ['student_financial_status.view', 'student_financial_status.section.*', 'student_financial_status.column.*'],
            '16-طباعة الكارنيهات' => ['student_cards_print.view'],
            '17-طباعة ارقام الجلوس' => ['seat_numbers_print.view'],
            '18-رفع اللجان' => ['exam_schedules.view', 'exam_schedules.create', 'exam_schedules.edit', 'venues.view'],
            '19-الكارنيهات و العسكرية' => ['military_education.view', 'military_education.edit'],
            '21-إصدار حافظة ادارية' => ['fee_issuance.view', 'fee_issuance.issue', 'fee_issuance.print_ticket', 'fee_issuance.delete_ticket', 'fee_issuance.section.administrative_fees', 'fee_issuance.section.military_fees', 'fee_issuance.section.issued_tickets', 'fee_issuance.column.*'],
            '66-شهادة التخرج' => ['certificates_print.view'],
        ],
        'finance' => [
            '1-مراجعة الطلاب' => ['finance.view'],
            '2-طباعة ايصال' => ['finance.view'],
            '3-سداد الحافظة' => ['finance.view', 'finance.edit'],
            '22-سداد الحافظة الادارية' => ['finance.view', 'finance.edit'],
            '4-مراجعة اليوميات' => ['finance.view'],
            '5-التحكم في اليوميات' => ['finance.view', 'finance.edit'],
            '6-التقارير' => ['finance.view', 'reports.daily_collections', 'reports.export'],
            '7-بيان حالة الطالب' => ['student_financial_status.view', 'student_financial_status.section.*', 'student_financial_status.column.*'],
            '8-تنبيه الطالب' => ['student_warnings.view', 'student_warnings.create', 'student_warnings.delete', 'student_warnings.column.*'],
            '9-الخصومات المالية' => ['discounts.view', 'discounts.create', 'discounts.edit', 'discounts.revoke'],
            '13-التقارير' => ['reports.enlistment', 'reports.study_record', 'reports.registered_courses', 'reports.unregistered', 'reports.seat_numbers', 'reports.warnings', 'reports.export'],
            '99-تحديث الدفع' => ['finance.view', 'finance.edit'],
        ],
        'control' => [
            '1-اعدادات الكنترول' => ['seat_numbers.view', 'reports.seat_numbers', 'results.reports'],
            '2-رفع النتائج' => ['results.upload', 'results.history', 'reports.pending_results'],
            '3-طباعة النتائج' => ['results.sheets', 'results.reports', 'reports.grade_sheets', 'reports.grade_distribution', 'reports.top_students', 'reports.export'],
            '4-اعدادات الامضاءات' => ['results.signatures'],
            '5-تنزيل الفهرس' => ['results.reports'],
        ],
    ];

    /**
     * Never granted through wildcard expansion: the old system did not expose student passwords.
     *
     * @var list<string>
     */
    private const EXCLUDED_PERMISSIONS = ['students.column.plain_password'];

    /** @var list<string> */
    private array $existingPermissions = [];

    /** @var array<string, int> */
    private array $unmappedActions = [];

    /** @var array<string, Role> */
    private array $rolesByName = [];

    public function handle(PermissionSyncService $permissionSync): int
    {
        $legacy = $this->legacyConnection();

        $permissionSync->sync();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->existingPermissions = Permission::query()->where('guard_name', 'web')->pluck('name')->all();

        $grantsByUsername = $this->grantsByUsername($legacy);

        $staff = $legacy->table('users')
            ->whereNotIn('role', self::IGNORED_ROLES)
            ->orderBy('role')
            ->orderBy('username')
            ->get();

        $rows = [];

        foreach ($staff as $legacyUser) {
            if ($legacyUser->role === self::ADVISOR_ROLE) {
                $this->importAdvisor($legacyUser);
                $rows[] = [$legacyUser->username, $legacyUser->role, 'مرشد أكاديمي (بوابة المرشد)', '-'];

                continue;
            }

            $user = $this->importUser($legacyUser, $grantsByUsername[$legacyUser->username] ?? []);
            $rows[] = [
                $legacyUser->username,
                $legacyUser->role,
                $user->email,
                $user->is_super_admin ? 'مدير نظام' : (string) $user->roles()->count(),
            ];
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->table(['المستخدم القديم', 'الدور القديم', 'الحساب الجديد', 'عدد الأدوار'], $rows);
        $this->info('الأدوار المستخدمة: '.count($this->rolesByName));

        foreach ($this->unmappedActions as $action => $count) {
            $this->warn("صلاحية قديمة بدون مقابل في النظام الجديد: {$action} × {$count}");
        }

        $this->info('تم ترحيل '.count($rows).' مستخدمًا.');

        return self::SUCCESS;
    }

    private function legacyConnection(): ConnectionInterface
    {
        $name = (string) $this->option('connection');

        if (config("database.connections.{$name}") === null) {
            config(["database.connections.{$name}" => array_merge(config('database.connections.mysql'), ['database' => $name])]);
        }

        return DB::connection($name);
    }

    /**
     * Only actions defined for the user's own role counted in the old system (permissions.role must match).
     *
     * @return array<string, list<string>>
     */
    private function grantsByUsername(ConnectionInterface $legacy): array
    {
        $grants = [];

        $legacy->table('has_permissions')
            ->join('users', 'users.username', '=', 'has_permissions.username')
            ->select('has_permissions.username', 'has_permissions.action', 'users.role')
            ->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('permissions')
                ->whereColumn('permissions.action', 'has_permissions.action')
                ->whereColumn('permissions.role', 'users.role'))
            ->get()
            ->each(function (object $grant) use (&$grants): void {
                $grants[$grant->username][] = $grant->action;
            });

        return $grants;
    }

    /**
     * @param  list<string>  $actions
     */
    private function importUser(object $legacyUser, array $actions): User
    {
        $isSuperAdmin = in_array($legacyUser->role, self::SUPER_ADMIN_ROLES, true);

        $user = User::query()->firstOrNew(['email' => Str::lower(trim($legacyUser->email))]);
        $user->forceFill([
            'name' => $legacyUser->name,
            'password' => Str::random(40),
            'is_super_admin' => $isSuperAdmin,
        ])->save();

        User::query()->whereKey($user->id)->update(['password' => $legacyUser->password]);

        if ($isSuperAdmin) {
            $user->syncRoles([]);
            $user->syncPermissions([]);

            return $user;
        }

        $user->syncPermissions([]);
        $user->syncRoles($this->rolesFor($legacyUser->role, $actions));

        return $user->refresh();
    }

    private function importAdvisor(object $legacyUser): void
    {
        $advisor = AcademicAdvisor::withTrashed()->firstOrNew(['username' => $legacyUser->username]);

        $advisor->forceFill([
            'name' => $legacyUser->name,
            'password' => Str::random(40),
            'is_active' => true,
            'deleted_at' => null,
            'max_students' => $advisor->exists ? $advisor->max_students : (int) $this->option('advisor-capacity'),
        ])->save();

        AcademicAdvisor::withTrashed()->whereKey($advisor->id)->update(['password' => $legacyUser->password]);
    }

    /**
     * One role per old action (plus one for role-wide grants such as the chairman's), so the user keeps
     * exactly the access the old system gave them.
     *
     * @param  list<string>  $actions
     * @return list<Role>
     */
    private function rolesFor(string $legacyRole, array $actions): array
    {
        $department = self::DEPARTMENT_LABELS[$legacyRole] ?? $legacyRole;
        $roles = [];

        if (isset(self::ROLE_PERMISSIONS[$legacyRole])) {
            $roles[] = $this->role($department, self::ROLE_PERMISSIONS[$legacyRole]);
        }

        foreach (array_unique($actions) as $action) {
            $mapped = self::ACTION_PERMISSIONS[$legacyRole][$action] ?? null;

            if ($mapped === null) {
                $key = "{$legacyRole} / {$action}";
                $this->unmappedActions[$key] = ($this->unmappedActions[$key] ?? 0) + 1;

                continue;
            }

            $roles[] = $this->role($department.' - '.$this->actionLabel($legacyRole, $action), $mapped);
        }

        if ($roles === []) {
            $roles[] = $this->role($department, []);
        }

        return $roles;
    }

    /**
     * @param  list<string>  $patterns
     */
    private function role(string $name, array $patterns): Role
    {
        if (! isset($this->rolesByName[$name])) {
            $role = Role::findOrCreate($name, 'web');
            $role->syncPermissions($this->expandPatterns([...self::BASE_PERMISSIONS, ...$patterns]));
            $this->rolesByName[$name] = $role;
        }

        return $this->rolesByName[$name];
    }

    /**
     * "3-سداد الحافظة" → "سداد الحافظة". Old actions whose labels collide within a department get
     * their own name so each keeps its own role.
     */
    private function actionLabel(string $legacyRole, string $action): string
    {
        return self::ACTION_LABELS[$legacyRole][$action] ?? trim((string) preg_replace('/^\d+\s*-\s*/u', '', $action));
    }

    /**
     * @param  list<string>  $patterns
     * @return list<string>
     */
    private function expandPatterns(array $patterns): array
    {
        $names = [];

        foreach (array_unique($patterns) as $pattern) {
            if (str_ends_with($pattern, '.*')) {
                $prefix = substr($pattern, 0, -1);
                array_push($names, ...array_filter($this->existingPermissions, fn (string $name) => str_starts_with($name, $prefix)));

                continue;
            }

            if (in_array($pattern, $this->existingPermissions, true)) {
                $names[] = $pattern;
            }
        }

        return array_values(array_diff(array_unique($names), self::EXCLUDED_PERMISSIONS));
    }
}
