<?php

namespace App\Console\Commands\Maintenance;

use App\Models\Payment;
use App\Services\AdminAlert;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Catches the failures customers would otherwise report first:
 * the queue worker is down, or someone paid and got no voucher.
 */
class CheckHealth extends Command
{
    protected $signature = 'monitor:health';

    protected $description = 'Alert the admin if the queue is stuck or paid customers have no voucher';

    public function handle(AdminAlert $alert): int
    {
        $problems = 0;

        if (config('queue.default') === 'database') {
            $stuck = DB::table('jobs')->where('available_at', '<', now()->subMinutes(5)->getTimestamp())->count();

            if ($stuck > 0) {
                $problems++;
                $alert->send('Queue worker is not running', "{$stuck} job(s) have waited over 5 minutes. Customers who pay will not get vouchers. Restart: supervisorctl restart wifi-worker");
            }
        }

        $paidNoVoucher = Payment::query()
            ->where('status', 'confirmed')
            ->where('paid_at', '<', now()->subMinutes(5))
            ->where('paid_at', '>', now()->subDay())
            ->whereDoesntHave('voucher')
            ->pluck('phone_number');

        if ($paidNoVoucher->isNotEmpty()) {
            $problems++;
            $alert->send('Paid customers have no voucher', "{$paidNoVoucher->count()} payment(s) confirmed over 5 minutes ago with no voucher: ".$paidNoVoucher->take(10)->implode(', '));
        }

        $failedJobs = DB::table('failed_jobs')->where('failed_at', '>', now()->subHour())->count();

        if ($failedJobs > 0) {
            $problems++;
            $alert->send('Background jobs are failing', "{$failedJobs} job(s) failed in the last hour. See: php artisan queue:failed");
        }

        $this->info($problems ? "{$problems} problem(s) found." : 'All good.');

        return self::SUCCESS;
    }
}
