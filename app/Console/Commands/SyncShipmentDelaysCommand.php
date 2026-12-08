<?php

namespace App\Console\Commands;

use App\Services\EtaService;
use Illuminate\Console\Command;

class SyncShipmentDelaysCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cargotrace:sync-delays';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Evaluate and synchronize delay metrics for active shipments past expected arrival';

    /**
     * Execute the console command.
     */
    public function handle(EtaService $etaService): int
    {
        $updated = $etaService->syncOverdueShipments();

        $this->info("Synchronized delay metrics for {$updated} overdue shipment(s).");

        return self::SUCCESS;
    }
}
