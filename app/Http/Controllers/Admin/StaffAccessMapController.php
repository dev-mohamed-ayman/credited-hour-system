<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicAdvisor;
use App\Models\User;
use App\Support\PermissionCatalog;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\Permission\Models\Role;

/**
 * Read-only map of every staff account: login, roles, and what each role opens.
 * Open to every signed-in admin-panel user on purpose.
 */
class StaffAccessMapController extends Controller
{
    /**
     * Permissions every migrated role carries; shown once instead of under every role.
     */
    private const SHARED_PERMISSIONS = ['dashboard.view'];

    /**
     * Old CHS grants that have no screen in the new system, by login email (from users:import-legacy).
     *
     * @var array<string, list<string>>
     */
    private const LEGACY_UNMAPPED = [
        'null@yahoo.com' => ['مصاريف محفظة طالب', 'تحويل المصروفات الادارية', 'الكارنيهات الجديدة'],
        'sayeed@hicis.com' => ['مصاريف محفظة طالب', 'تحويل المصروفات الادارية'],
        'mai@gmail.com' => ['مصاريف محفظة طالب', 'تحويل المصروفات الادارية'],
        'mo@hicis.com' => ['مصاريف محفظة طالب', 'تحويل المصروفات الادارية'],
        'eman@hicis.com' => ['مصاريف محفظة طالب'],
        'omnia@hicis.com' => ['مصاريف محفظة طالب'],
        'emanbashir@gmail.com' => ['مصاريف محفظة طالب'],
        'nardeen@gmail.com' => ['مصاريف محفظة طالب'],
        'khaled@hicis.com' => ['مصاريف محفظة طالب'],
        'nada@hicis.com' => ['مصاريف محفظة طالب'],
    ];

    /**
     * Specialization key => label, matched against the role-name prefix ("المالية - …").
     *
     * @var array<string, string>
     */
    private const SPECIALIZATIONS = [
        'sa' => 'شئون الطلاب',
        'fin' => 'المالية',
        'ctl' => 'الكنترول',
        'chr' => 'رئيس مجلس الإدارة',
    ];

    public function __invoke(Request $request): View
    {
        $labels = PermissionCatalog::flat();
        $moduleLabels = collect(PermissionCatalog::modules())->map(fn (array $module) => $module['label']);

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(fn (Role $role) => [$role->name => $this->capabilities($role, $labels, $moduleLabels)]);

        $users = User::query()
            ->with('roles:id,name')
            ->orderByDesc('is_super_admin')
            ->orderBy('id')
            ->get()
            ->map(fn (User $user) => [
                'name' => $user->name,
                'login' => $user->email,
                'specialization' => $this->specializationOf($user),
                'roles' => $user->roles->pluck('name')->sort()->values()->all(),
                'unmapped' => self::LEGACY_UNMAPPED[$user->email] ?? [],
            ]);

        $advisors = AcademicAdvisor::query()
            ->orderBy('id')
            ->get(['name', 'username', 'is_active'])
            ->map(fn (AcademicAdvisor $advisor) => [
                'name' => $advisor->name,
                'login' => $advisor->username,
                'specialization' => 'adv',
                'roles' => [],
                'unmapped' => [],
                'is_active' => $advisor->is_active,
            ]);

        $accounts = $users->concat($advisors)->values();

        return view('admin.pages.staff-access-map', [
            'accounts' => $accounts,
            'roles' => $roles,
            'specializations' => self::SPECIALIZATIONS + ['sup' => 'مدير نظام', 'adv' => 'مرشد أكاديمي', 'none' => 'بدون أدوار'],
            'specializationCounts' => $accounts->countBy('specialization'),
            'staffCount' => $users->count(),
            'advisorCount' => $advisors->count(),
            'printMode' => $request->boolean('print'),
        ]);
    }

    /**
     * @param  array<string, array{label: string, default_from: ?string}>  $labels
     * @param  Collection<string, string>  $moduleLabels
     * @return array{items: list<array{label: string, code: string}>, parts: int}
     */
    private function capabilities(Role $role, array $labels, Collection $moduleLabels): array
    {
        $names = $role->permissions->pluck('name')->diff(self::SHARED_PERMISSIONS);
        $isPart = fn (string $name) => str_contains($name, '.column.') || str_contains($name, '.section.');

        $items = $names->reject($isPart)
            ->sort()
            ->map(function (string $name) use ($labels, $moduleLabels) {
                $module = strtok($name, '.');

                return [
                    'label' => trim(($moduleLabels[$module] ?? $module).' — '.($labels[$name]['label'] ?? $name)),
                    'code' => $name,
                ];
            })
            ->values()
            ->all();

        return ['items' => $items, 'parts' => $names->filter($isPart)->count()];
    }

    private function specializationOf(User $user): string
    {
        if ($user->is_super_admin) {
            return 'sup';
        }

        $firstRole = (string) $user->roles->pluck('name')->first();

        foreach (self::SPECIALIZATIONS as $key => $label) {
            if ($firstRole === $label || str_starts_with($firstRole, $label.' - ')) {
                return $key;
            }
        }

        return 'none';
    }
}
