<?php

namespace App\Console\Commands;

use App\Services\OdooCustomerSyncService;
use Illuminate\Console\Command;

class SyncOdooCustomers extends Command
{
    protected $signature = 'customers:sync-odoo';

    protected $description = 'Refresh customer master as an exact mirror of Odoo customer partners';

    public function handle(OdooCustomerSyncService $sync): int
    {
        $counts = $sync->sync();

        $this->info(sprintf(
            'Customer refresh completed: %d created, %d updated, %d unchanged, %d deleted.',
            $counts['created'],
            $counts['updated'],
            $counts['unchanged'],
            $counts['deleted'],
        ));

        return self::SUCCESS;
    }
}
