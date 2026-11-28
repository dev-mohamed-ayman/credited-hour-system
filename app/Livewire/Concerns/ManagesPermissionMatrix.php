<?php

namespace App\Livewire\Concerns;

use App\Support\PermissionCatalog;

/**
 * Shared selection logic for the permission matrix used by the user and role forms.
 */
trait ManagesPermissionMatrix
{
    /** @var array<int, string> */
    public array $selectedPermissions = [];

    public function toggleAllPermissions(bool $checked): void
    {
        if (! $this->canEditPermissionMatrix()) {
            return;
        }

        $this->selectedPermissions = $checked ? PermissionCatalog::all() : [];
    }

    public function toggleModulePermissions(string $moduleKey, bool $checked, ?string $group = null): void
    {
        if (! $this->canEditPermissionMatrix()) {
            return;
        }

        $permissions = PermissionCatalog::forModule($moduleKey, $group);

        $this->selectedPermissions = $checked
            ? array_values(array_unique([...$this->selectedPermissions, ...$permissions]))
            : array_values(array_diff($this->selectedPermissions, $permissions));
    }

    public function toggleMenuPermissions(string $menu, bool $checked): void
    {
        if (! $this->canEditPermissionMatrix()) {
            return;
        }

        $permissions = [];

        foreach (array_keys(PermissionCatalog::byMenu()[$menu] ?? []) as $moduleKey) {
            $permissions = [...$permissions, ...PermissionCatalog::forModule($moduleKey)];
        }

        $this->selectedPermissions = $checked
            ? array_values(array_unique([...$this->selectedPermissions, ...$permissions]))
            : array_values(array_diff($this->selectedPermissions, $permissions));
    }

    /**
     * Drop anything that is not a known permission before it reaches the database.
     *
     * @return array<int, string>
     */
    protected function cleanSelectedPermissions(): array
    {
        return array_values(array_intersect(array_unique($this->selectedPermissions), PermissionCatalog::all()));
    }

    protected function canEditPermissionMatrix(): bool
    {
        return true;
    }
}
