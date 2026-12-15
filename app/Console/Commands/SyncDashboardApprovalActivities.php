<?php

namespace App\Console\Commands;

use App\Services\OdooApprovalActivitySyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class SyncDashboardApprovalActivities extends Command
{
    protected $signature = 'dashboard:sync-approval-activities';

    protected $description = 'Synchronize Dashboard activities linked to Odoo Approval Subjects';

    public function handle(OdooApprovalActivitySyncService $sync): int
    {
        $lock = Cache::lock('dashboard:sync-approval-activities', 55);
        if (!$lock->get()) {
            $this->info('Approval activity sync skipped because another run is still active.');

            return self::SUCCESS;
        }

        try {
            $counts = $sync->sync();

            $this->info(sprintf(
                'Approval activity sync completed: %d matched, %d updated.',
                $counts['matched'],
                $counts['updated'],
            ));

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }
}
