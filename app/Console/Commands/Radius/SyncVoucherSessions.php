<?php

namespace App\Console\Commands\Radius;

use App\Models\RadAcct;
use App\Models\Voucher;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * FreeRADIUS authenticates directly against the shared MySQL tables, so it
 * never calls back into Laravel when a voucher is actually redeemed. This
 * command polls radacct — the source of truth for "did this username ever
 * start a session" — to keep the vouchers table's status in sync:
 *
 *   unused -> active   (a radacct row appeared: the code was redeemed)
 *   active -> expired  (the connected-time budget has now elapsed)
 */
class SyncVoucherSessions extends Command
{
    protected $signature = 'radius:sync-voucher-sessions';

    protected $description = 'Sync voucher status (unused/active/expired) against RADIUS accounting data';

    public function handle(): int
    {
        // radacct lives on a separate DB connection, so no cross-DB join:
        // ask radacct only about unused vouchers, first session start per username.
        $unused = Voucher::with('plan')->where('status', 'unused')->get()->keyBy('radius_username');

        $firstStarts = $unused->isEmpty() ? collect() : RadAcct::query()
            ->whereIn('username', $unused->keys())
            ->groupBy('username')
            ->selectRaw('username, MIN(acctstarttime) as started_at')
            ->pluck('started_at', 'username');

        // Not ->only(): on an Eloquent collection that filters by primary key, not array key.
        $activatedCount = $unused->filter(fn (Voucher $v) => isset($firstStarts[$v->radius_username]))
            ->each(function (Voucher $voucher) use ($firstStarts) {
                $startedAt = $firstStarts[$voucher->radius_username];
                $activatedAt = $startedAt ? Carbon::parse($startedAt) : now();

                $voucher->update([
                    'status' => 'active',
                    'activated_at' => $activatedAt,
                    'expires_at' => $activatedAt->clone()->addMinutes($voucher->plan->duration_minutes + $voucher->extra_minutes),
                ]);
            })
            ->count();

        $expiredCount = Voucher::query()
            ->where('status', 'active')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->update(['status' => 'expired']);

        $expiredCount += $this->expireUsedUpData();

        $this->info("Activated {$activatedCount} voucher(s), expired {$expiredCount} voucher(s).");

        return self::SUCCESS;
    }

    /** Data plans end when total traffic across all sessions reaches the plan's limit. */
    protected function expireUsedUpData(): int
    {
        $active = Voucher::with('plan')
            ->where('status', 'active')
            ->whereHas('plan', fn ($q) => $q->whereNotNull('data_limit_mb'))
            ->get()
            ->keyBy('radius_username');

        if ($active->isEmpty()) {
            return 0;
        }

        $used = RadAcct::query()
            ->whereIn('username', $active->keys())
            ->groupBy('username')
            ->selectRaw('username, SUM(COALESCE(acctinputoctets, 0) + COALESCE(acctoutputoctets, 0)) as bytes')
            ->pluck('bytes', 'username');

        $usedUp = $active->filter(fn (Voucher $v) => ($used[$v->radius_username] ?? 0) >= $v->plan->data_limit_mb * 1024 * 1024);

        return $usedUp->isEmpty() ? 0 : Voucher::whereKey($usedUp->modelKeys())->update(['status' => 'expired']);
    }
}
