<?php

namespace Database\Seeders;

use App\Services\PermissionSyncService;
use Illuminate\Database\Seeder;

class PermissionsSeeder extends Seeder
{
    /**
     * Seed permissions from config/permissions.php.
     * Only creates missing permissions — never deletes existing ones.
     */
    public function run(PermissionSyncService $syncService): void
    {
        $syncService->sync();
    }
}
