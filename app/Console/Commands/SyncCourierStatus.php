<?php

namespace App\Console\Commands;

use App\Jobs\ThirdpartyCourierStatus;
use App\Models\Order;
use Illuminate\Console\Command;

class SyncCourierStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'courier:sync-status {--force}';
    
    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync all 3rd party status';

    /**
     * Execute the console command.
     *
     * @return int
     */

    public function handle()
    {
        // Base query
        $query = Order::query();

        // Force mode: pick all orders sent to 3rd party in the past
        if ($this->option('force')) {
            $query->whereIn('delivery_status', ['steadfast', 'pathao']);
        } else {
            // Normal mode: only active orders with tracking
            $query->whereNotNull('courier_name')
                ->whereNotNull('courier_tracking_id')
                ->whereNotIn('courier_status', ['delivered','cancelled','returned'])
                ->where(function ($q) {
                    $q->whereNull('courier_status_updated_at')
                        ->orWhere('courier_status_updated_at', '<', now()->subMinutes(15));
                });
        }

        // Chunk in batches of 100 for safety
        $query->chunkById(100, function ($orders) {
            foreach ($orders as $order) {
                // Dispatch the job
                ThirdpartyCourierStatus::dispatch($order->id, $order->delivery_status);
            }

            $this->info('Dispatched ' . $orders->count() . ' courier jobs.');
        });
    }
}
