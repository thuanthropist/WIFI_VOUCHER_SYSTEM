<?php

namespace App\Console\Commands\Radius;

use App\Models\Nas;
use App\Models\RadAcct;
use App\Models\RadCheck;
use App\Models\RadReply;
use App\Models\Voucher;
use App\Services\RadiusDisconnect;
use Illuminate\Console\Command;

/**
 * Locks the door on expired vouchers:
 *  1. kicks any still-online expired user off the router (Disconnect-Request / CoA);
 *  2. deletes their radcheck/radreply rows so they can never re-authenticate.
 *
 * Both lookups start from small sets (users online now, credentials still live)
 * rather than every voucher that ever expired, so this stays fast as history grows.
 */
class CleanupExpiredSessions extends Command
{
    protected $signature = 'radius:cleanup-expired-sessions';

    protected $description = 'Disconnect and revoke RADIUS access for expired vouchers';

    public function handle(RadiusDisconnect $disconnect): int
    {
        $online = RadAcct::active()->get(['username', 'acctsessionid', 'nasipaddress']);
        $expiredOnline = $this->expired($online->pluck('username'));

        $kicked = 0;
        $secrets = [];

        foreach ($online->whereIn('username', $expiredOnline) as $session) {
            $secret = $secrets[$session->nasipaddress] ??= Nas::where('nasname', $session->nasipaddress)->value('secret');

            if ($secret && $disconnect->send($session->nasipaddress, $secret, $session->username, $session->acctsessionid) === RadiusDisconnect::ACK) {
                $kicked++;
            }
        }

        $revoke = $this->expired(RadCheck::query()->distinct()->pluck('username'));
        $deletedCheck = $revoke->isEmpty() ? 0 : RadCheck::whereIn('username', $revoke)->delete();
        $deletedReply = $revoke->isEmpty() ? 0 : RadReply::whereIn('username', $revoke)->delete();

        $this->info("Disconnected {$kicked} session(s); revoked {$revoke->count()} voucher(s) ({$deletedCheck} radcheck, {$deletedReply} radreply rows removed).");

        return self::SUCCESS;
    }

    protected function expired($usernames)
    {
        return $usernames->isEmpty() ? collect() : Voucher::query()
            ->where('status', 'expired')
            ->whereIn('radius_username', $usernames->unique()->values())
            ->pluck('radius_username');
    }
}
