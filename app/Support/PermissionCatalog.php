<?php

namespace App\Support;

/**
 * Reads config/permissions.php and exposes it in one normalized shape.
 *
 * Each module may declare:
 *  - actions: key => label, or key => ['label' => ..., 'default_from' => 'module.action']
 *  - sections: page parts (tabs, cards), key => label or array as above
 *  - columns: table columns, key => label or array as above
 *  - menu: the sidebar group the page lives under, used to group the matrix
 *
 * Section permissions are named "{module}.section.{key}" and column permissions
 * "{module}.column.{key}". Unless told otherwise both are granted by default to
 * whoever already holds "{module}.view".
 */
class PermissionCatalog
{
    public const GROUP_ACTIONS = 'actions';

    public const GROUP_SECTIONS = 'sections';

    public const GROUP_COLUMNS = 'columns';

    public const DEFAULT_MENU = 'أخرى';

    /**
     * @return array<string, array{label: string, menu: string, groups: array<string, array<string, array{label: string, default_from: ?string}>>}>
     */
    public static function modules(): array
    {
        $modules = [];

        foreach (config('permissions', []) as $moduleKey => $module) {
            $groups = [];

            foreach ($module['actions'] ?? [] as $actionKey => $definition) {
                $groups[self::GROUP_ACTIONS]["{$moduleKey}.{$actionKey}"] = self::normalize($definition, null);
            }

            $partsDefaultFrom = $module['parts_default_from'] ?? "{$moduleKey}.view";

            foreach ($module['sections'] ?? [] as $sectionKey => $definition) {
                $groups[self::GROUP_SECTIONS]["{$moduleKey}.section.{$sectionKey}"] = self::normalize($definition, $partsDefaultFrom);
            }

            foreach ($module['columns'] ?? [] as $columnKey => $definition) {
                $groups[self::GROUP_COLUMNS]["{$moduleKey}.column.{$columnKey}"] = self::normalize($definition, $partsDefaultFrom);
            }

            $modules[$moduleKey] = [
                'label' => $module['label'],
                'menu' => $module['menu'] ?? self::DEFAULT_MENU,
                'groups' => $groups,
            ];
        }

        return $modules;
    }

    /**
     * Every permission name the catalog defines.
     *
     * @return array<int, string>
     */
    public static function all(): array
    {
        return array_keys(self::flat());
    }

    /**
     * Permission names belonging to one module, optionally limited to one group.
     *
     * @return array<int, string>
     */
    public static function forModule(string $moduleKey, ?string $group = null): array
    {
        $module = self::modules()[$moduleKey] ?? null;

        if (! $module) {
            return [];
        }

        if ($group !== null) {
            return array_keys($module['groups'][$group] ?? []);
        }

        $names = [];

        foreach ($module['groups'] as $permissions) {
            $names = [...$names, ...array_keys($permissions)];
        }

        return $names;
    }

    /**
     * @return array<string, array{label: string, default_from: ?string}>
     */
    public static function flat(): array
    {
        $flat = [];

        foreach (self::modules() as $module) {
            foreach ($module['groups'] as $permissions) {
                $flat += $permissions;
            }
        }

        return $flat;
    }

    /**
     * Column keys of a module the current user is allowed to see, in catalog order.
     *
     * @return array<int, string>
     */
    public static function visibleColumns(string $moduleKey): array
    {
        $user = auth()->user();

        return array_values(array_filter(
            array_keys(config("permissions.{$moduleKey}.columns", [])),
            fn (string $columnKey) => $user?->can("{$moduleKey}.column.{$columnKey}") ?? false,
        ));
    }

    /**
     * The given permissions plus every catalog permission that would be granted
     * from them by default (following default_from chains).
     *
     * @param  array<int, string>  $permissions
     * @return array<int, string>
     */
    public static function impliedBy(array $permissions): array
    {
        $granted = array_fill_keys($permissions, true);
        $flat = self::flat();

        do {
            $added = false;

            foreach ($flat as $name => $definition) {
                if (! isset($granted[$name]) && $definition['default_from'] && isset($granted[$definition['default_from']])) {
                    $granted[$name] = true;
                    $added = true;
                }
            }
        } while ($added);

        return array_keys($granted);
    }

    /**
     * Modules grouped under their sidebar menu, menus in first-seen order.
     *
     * @return array<string, array<string, array{label: string, menu: string, groups: array<string, array<string, array{label: string, default_from: ?string}>>}>>
     */
    public static function byMenu(): array
    {
        $menus = [];

        foreach (self::modules() as $moduleKey => $module) {
            $menus[$module['menu']][$moduleKey] = $module;
        }

        if (isset($menus[self::DEFAULT_MENU])) {
            $other = $menus[self::DEFAULT_MENU];
            unset($menus[self::DEFAULT_MENU]);
            $menus[self::DEFAULT_MENU] = $other;
        }

        return $menus;
    }

    public static function groupLabel(string $group): string
    {
        return match ($group) {
            self::GROUP_SECTIONS => 'أجزاء الصفحة',
            self::GROUP_COLUMNS => 'أعمدة الجداول',
            default => 'الدخول والأزرار',
        };
    }

    public static function groupIcon(string $group): string
    {
        return match ($group) {
            self::GROUP_SECTIONS => 'tabler-layout-cards',
            self::GROUP_COLUMNS => 'tabler-table-column',
            default => 'tabler-click',
        };
    }

    /**
     * Section keys (tabs, cards) of a module the current user is allowed to see.
     *
     * @return array<int, string>
     */
    public static function visibleSections(string $moduleKey): array
    {
        $user = auth()->user();

        return array_values(array_filter(
            array_keys(config("permissions.{$moduleKey}.sections", [])),
            fn (string $sectionKey) => $user?->can("{$moduleKey}.section.{$sectionKey}") ?? false,
        ));
    }

    /**
     * Whether the current user may see a part (tab, card) of a page.
     */
    public static function canSeeSection(string $moduleKey, string $sectionKey): bool
    {
        return auth()->user()?->can("{$moduleKey}.section.{$sectionKey}") ?? false;
    }

    /**
     * @return array{label: string, default_from: ?string}
     */
    protected static function normalize(string|array $definition, ?string $defaultFrom): array
    {
        if (is_string($definition)) {
            return ['label' => $definition, 'default_from' => $defaultFrom];
        }

        return [
            'label' => $definition['label'],
            'default_from' => array_key_exists('default_from', $definition) ? $definition['default_from'] : $defaultFrom,
        ];
    }
}
