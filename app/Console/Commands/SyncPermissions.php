<?php

namespace App\Console\Commands;

use App\Services\PermissionSyncService;
use Illuminate\Console\Command;

class SyncPermissions extends Command
{
    /**
     * @var string
     */
    protected $signature = 'permissions:sync';

    /**
     * @var string
     */
    protected $description = 'Create missing permissions from config/permissions.php and grant new ones to current holders of their default source';

    public function handle(PermissionSyncService $syncService): int
    {
        $result = $syncService->sync();

        $this->info('Created '.count($result['created']).' permission(s), made '.$result['granted'].' automatic grant(s).');

        return self::SUCCESS;
    }
}
