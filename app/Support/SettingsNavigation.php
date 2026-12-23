<?php

namespace App\Support;

use App\Models\User;

/**
 * Every settings page grouped into sections, shown as one tabbed settings area.
 */
class SettingsNavigation
{
    /**
     * @return array<int, array{key: string, title: string, icon: string, pages: array<int, array{title: string, icon: string, route: string, active: array<int, string>, permission: string}>}>
     */
    public static function sections(): array
    {
        return [
            [
                'key' => 'general',
                'title' => 'عام',
                'icon' => 'tabler-adjustments-horizontal',
                'pages' => [
                    ['title' => 'إعدادات الطباعة والإيصالات', 'icon' => 'tabler-printer', 'route' => 'setting.index', 'active' => ['setting.*'], 'permission' => 'settings.view'],
                ],
            ],
            [
                'key' => 'academic-year',
                'title' => 'العام الدراسي',
                'icon' => 'tabler-calendar',
                'pages' => [
                    ['title' => 'السنوات الدراسية', 'icon' => 'tabler-calendar-event', 'route' => 'years.index', 'active' => ['years.*'], 'permission' => 'years.view'],
                    ['title' => 'إعدادات السنة', 'icon' => 'tabler-calendar-cog', 'route' => 'year-settings.index', 'active' => ['year-settings.*'], 'permission' => 'years.edit'],
                ],
            ],
            [
                'key' => 'fees',
                'title' => 'المصروفات',
                'icon' => 'tabler-cash',
                'pages' => [
                    ['title' => 'مصروفات التسجيل', 'icon' => 'tabler-receipt', 'route' => 'registration-fees.index', 'active' => ['registration-fees.*'], 'permission' => 'registration_fees.view'],
                    ['title' => 'رسوم إضافية', 'icon' => 'tabler-receipt-2', 'route' => 'additional-fees.index', 'active' => ['additional-fees.*'], 'permission' => 'additional_fees.view'],
                    ['title' => 'قوالب المصاريف', 'icon' => 'tabler-template', 'route' => 'fee-templates.index', 'active' => ['fee-templates.*'], 'permission' => 'additional_fees.view'],
                ],
            ],
            [
                'key' => 'academic',
                'title' => 'التسجيل والنتائج',
                'icon' => 'tabler-school',
                'pages' => [
                    ['title' => 'إعدادات تسجيل المواد', 'icon' => 'tabler-clipboard-list', 'route' => 'course-registration-settings.index', 'active' => ['course-registration-settings.*'], 'permission' => 'course_registration_settings.view'],
                    ['title' => 'التقييمات', 'icon' => 'tabler-star', 'route' => 'grades.index', 'active' => ['grades.*'], 'permission' => 'grades.view'],
                    ['title' => 'التوقيعات', 'icon' => 'tabler-signature', 'route' => 'results.signatures', 'active' => ['results.signatures'], 'permission' => 'results.signatures'],
                ],
            ],
            [
                'key' => 'master-data',
                'title' => 'البيانات الأساسية',
                'icon' => 'tabler-database',
                'pages' => [
                    ['title' => 'التخصصات', 'icon' => 'tabler-sitemap', 'route' => 'specializations.index', 'active' => ['specializations.*'], 'permission' => 'specializations.view'],
                    ['title' => 'الشعب', 'icon' => 'tabler-git-branch', 'route' => 'departments.index', 'active' => ['departments.*'], 'permission' => 'departments.view'],
                    ['title' => 'الفرق الدراسية', 'icon' => 'tabler-stairs', 'route' => 'levels.index', 'active' => ['levels.*'], 'permission' => 'levels.view'],
                    ['title' => 'الشهادات', 'icon' => 'tabler-certificate', 'route' => 'certificate-types.index', 'active' => ['certificate-types.*'], 'permission' => 'certificate_types.view'],
                    ['title' => 'الدول', 'icon' => 'tabler-world', 'route' => 'countries.index', 'active' => ['countries.*'], 'permission' => 'countries.view'],
                    ['title' => 'المدن', 'icon' => 'tabler-building-community', 'route' => 'cities.index', 'active' => ['cities.*'], 'permission' => 'cities.view'],
                    ['title' => 'الجنسيات', 'icon' => 'tabler-flag', 'route' => 'nationalities.index', 'active' => ['nationalities.*'], 'permission' => 'nationalities.view'],
                ],
            ],
        ];
    }

    /**
     * The sections and pages the user may open, with the current one marked.
     *
     * @return array<int, array{key: string, title: string, icon: string, active: bool, pages: array<int, array{title: string, icon: string, route: string, active: bool, permission: string}>}>
     */
    public static function visibleFor(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $sections = [];

        foreach (self::sections() as $section) {
            $pages = [];

            foreach ($section['pages'] as $page) {
                if (! $user->can($page['permission'])) {
                    continue;
                }

                $page['active'] = request()->routeIs(...$page['active']);
                $pages[] = $page;
            }

            if ($pages === []) {
                continue;
            }

            $section['pages'] = $pages;
            $section['active'] = collect($pages)->contains('active', true);
            $sections[] = $section;
        }

        return $sections;
    }

    /**
     * @return array<int, string>
     */
    public static function permissions(): array
    {
        return collect(self::sections())
            ->flatMap(fn (array $section) => array_column($section['pages'], 'permission'))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @return array<int, string>
     */
    public static function routePatterns(): array
    {
        return collect(self::sections())
            ->flatMap(fn (array $section) => collect($section['pages'])->flatMap(fn (array $page) => $page['active']))
            ->values()
            ->all();
    }

    public static function isSettingsPage(): bool
    {
        return request()->routeIs(...self::routePatterns());
    }

    /**
     * Where the sidebar "Settings" link leads: the first page the user may open.
     */
    public static function firstRouteFor(?User $user): ?string
    {
        return self::visibleFor($user)[0]['pages'][0]['route'] ?? null;
    }
}
