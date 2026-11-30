<?php

namespace App\Console\Commands\Maintenance;

use App\Models\Payment;
use App\Models\RadPostAuth;
use Illuminate\Console\Command;

/**
 * Keeps the database light: payments the customer never approved are closed
 * as failed (so dashboards stop counting them as pending), and old RADIUS
 * login-attempt logs are deleted. Vouchers and payments are never deleted:
 * they are the revenue history.
 */
class PruneStaleData extends Command
{
    protected $signature = 'maintenance:prune {--pending-minutes=30} {--log-days=30}';

    protected $description = 'Fail abandoned pending payments and delete old RADIUS auth logs';

    public function handle(): int
    {
        $failed = Payment::query()
            ->where('status', 'pending')
            ->where('created_at', '<', now()->subMinutes((int) $this->option('pending-minutes')))
            ->update(['status' => 'failed']);

        $logs = RadPostAuth::query()
            ->where('authdate', '<', now()->subDays((int) $this->option('log-days')))
            ->delete();

        $this->info("Closed {$failed} abandoned payment(s); deleted {$logs} old auth log row(s).");

        return self::SUCCESS;
    }
}
