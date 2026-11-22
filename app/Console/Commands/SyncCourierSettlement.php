<?php

namespace App\Console\Commands;

use App\Jobs\ProcessCourierSettlementJob;
use Illuminate\Console\Command;

class SyncCourierSettlement extends Command
{
    protected $signature = 'courier:settlement {--sale_id= : Specific Sale ID} {--sync : Run synchronously}';
    protected $description = 'Process and sync courier settlements into sales table';

    public function handle()
    {
        $saleId = $this->option('sale_id') ? (int)$this->option('sale_id') : null;

        $this->info('Starting courier settlement...');

        if ($this->option('sync')) {
            (new ProcessCourierSettlementJob($saleId))->handle();
        } else {
            ProcessCourierSettlementJob::dispatch($saleId);
        }

        $this->info('Courier settlement completed successfully.');
        return 0;
    }
}
