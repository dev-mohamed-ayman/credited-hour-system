<?php

namespace App\Services;

use App\Support\PermissionCatalog;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the permissions the catalog defines and, for every permission that is
 * new, grants it to the users and roles that already hold its "default_from"
 * permission. That way adding a column or splitting a button into its own
 * permission never takes anything away from anyone on the day it ships.
 */
class PermissionSyncService
{
    /**
     * @return array{created: array<int, string>, granted: int}
     */
    public function sync(): array
    {
        $created = [];
        $granted = 0;

        foreach (PermissionCatalog::flat() as $name => $definition) {
            $permission = Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);

            if (! $permission->wasRecentlyCreated) {
                continue;
            }

            $created[] = $name;

            if ($definition['default_from']) {
                $granted += $this->grantToHoldersOf($definition['default_from'], $permission);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ['created' => $created, 'granted' => $granted];
    }

    protected function grantToHoldersOf(string $sourceName, Permission $permission): int
    {
        $source = Permission::query()->where('name', $sourceName)->where('guard_name', 'web')->first();

        if (! $source) {
            return 0;
        }

        $count = 0;

        foreach ($source->roles as $role) {
            $role->givePermissionTo($permission);
            $count++;
        }

        foreach ($source->users as $user) {
            $user->givePermissionTo($permission);
            $count++;
        }

        return $count;
    }
}
