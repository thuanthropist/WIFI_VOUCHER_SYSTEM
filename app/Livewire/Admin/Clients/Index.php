<?php

namespace App\Livewire\Admin\Clients;

use App\Livewire\Concerns\RendersInPanel;
use App\Models\BlockedDevice;
use App\Models\Device;
use App\Models\Nas;
use App\Models\RadAcct;
use App\Models\RadCheck;
use App\Models\RadReply;
use App\Models\Voucher;
use App\Services\RadiusDisconnect;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Devices on this owner's WiFi: who is online now, who was in the last 24 hours,
 * and every device that opened the portal even without a voucher. Owners can kick
 * a device off, end or extend its voucher, and block or unblock the device itself.
 */
class Index extends Component
{
    use RendersInPanel;

    public const EXTEND_OPTIONS = [30 => '30 minutes', 60 => '1 hour', 180 => '3 hours', 1440 => '1 day', 10080 => '7 days'];

    #[Url]
    public string $view = 'online'; // online | history | devices

    #[Url]
    public string $search = '';

    public ?int $extendVoucherId = null;

    public string $extendMinutes = '60';

    /** Kick the device off now. The same code still works while it is valid. */
    public function disconnect(int $sessionId): void
    {
        [$session, $voucher] = $this->ownSession($sessionId);

        session()->flash('status', $this->kick($session)
            ? "{$voucher->code} disconnected. It can reconnect with the same code while the time lasts."
            : 'The router did not confirm the disconnect. Make sure it accepts disconnect requests on UDP 3799.');
    }

    /** End the voucher: off now and its code never works again. */
    public function endVoucher(int $sessionId): void
    {
        [$session, $voucher] = $this->ownSession($sessionId);

        $voucher->update(['status' => 'expired', 'expires_at' => now()]);
        RadCheck::where('username', $voucher->radius_username)->delete();
        RadReply::where('username', $voucher->radius_username)->delete();
        $kicked = $session->acctstoptime === null && $this->kick($session);

        session()->flash('status', "{$voucher->code} ended: it can no longer connect."
            .($session->acctstoptime === null && ! $kicked ? ' The router did not confirm the disconnect, so this session stops at its time limit.' : ''));
    }

    public function openExtend(int $voucherId): void
    {
        $this->extendVoucherId = Voucher::findOrFail($voucherId)->id; // scoped: another owner's voucher is a 404
        $this->extendMinutes = '60';
    }

    public function extend(): void
    {
        $this->validate(['extendMinutes' => 'required|in:'.implode(',', array_keys(self::EXTEND_OPTIONS))]);
        $voucher = Voucher::with(['plan', 'site'])->findOrFail($this->extendVoucherId);

        $voucher->extend((int) $this->extendMinutes);

        $this->extendVoucherId = null;
        session()->flash('status', "{$voucher->code} got ".self::EXTEND_OPTIONS[(int) $this->extendMinutes].' more'
            .($voucher->status === 'active' ? ', until '.$voucher->expires_at->format('d M H:i').'.' : '.')
            .' A device already online gets the new limit at its next login.');
    }

    /** Refuse this device on every router of the business, and take it offline now. */
    public function block(string $mac): void
    {
        $mac = Device::normalizeMac($mac) ?? abort(422);
        BlockedDevice::firstOrCreate(['mac' => $mac], ['blocked_by' => Auth::id()]);

        $kicked = $this->ownSessions()->filter(fn ($s) => $s->acctstoptime === null && Device::normalizeMac($s->callingstationid) === $mac)
            ->filter(fn ($s) => $this->kick($s))->count();

        session()->flash('status', Device::formatMac($mac).' blocked: it can no longer log in to your WiFi'.($kicked ? ' and was taken offline.' : '.'));
    }

    public function unblock(string $mac): void
    {
        BlockedDevice::where('mac', Device::normalizeMac($mac))->delete();
        session()->flash('status', Device::formatMac((string) Device::normalizeMac($mac)).' unblocked.');
    }

    /** @return array{0: RadAcct, 1: Voucher} Another owner's session is a 404: vouchers are scoped to this business. */
    private function ownSession(int $id): array
    {
        $session = RadAcct::find($id);
        $voucher = $session ? Voucher::where('radius_username', $session->username)->first() : null;
        abort_unless($voucher, 404);

        return [$session, $voucher];
    }

    private function kick(RadAcct $session): bool
    {
        $secret = Nas::where('nasname', $session->nasipaddress)->value('secret');

        return $secret && app(RadiusDisconnect::class)->send($session->nasipaddress, $secret, $session->username, $session->acctsessionid) === RadiusDisconnect::ACK;
    }

    /**
     * Sessions of this business's vouchers. radacct has no tenant column and may live in
     * another database, so start from the business's vouchers that can still have sessions.
     * shortcut: loads every non-expired code of the business; page by site if one owner reaches tens of thousands.
     */
    private function ownSessions(?callable $filter = null): Collection
    {
        $usernames = Voucher::where(fn ($q) => $q->where('status', '!=', 'expired')->orWhere('updated_at', '>=', now()->subDays(7)))
            ->pluck('radius_username');

        return $usernames->isEmpty() ? collect() : RadAcct::whereIn('username', $usernames)
            ->when($filter, $filter, fn ($q) => $q->where(fn ($q) => $q->whereNull('acctstoptime')->orWhere('acctstoptime', '>=', now()->subDays(7))))
            ->latest('acctstarttime')
            ->limit(1000)
            ->get();
    }

    /** Seconds of connected time left: active vouchers run until expires_at; one online but not yet synced started its clock at login. */
    private function secondsLeft(Voucher $v, ?RadAcct $session): ?int
    {
        if ($v->status === 'expired' || ! $v->plan) {
            return null;
        }
        if ($v->status === 'active' && $v->expires_at) {
            return max(0, now()->diffInSeconds($v->expires_at, false));
        }
        $budget = ($v->plan->duration_minutes + $v->extra_minutes) * 60;

        return $session?->acctstarttime ? max(0, $budget - (int) $session->acctstarttime->diffInSeconds(now())) : $budget;
    }

    public function render()
    {
        $term = strtolower(trim($this->search));
        $matches = fn (array $parts) => $term === '' || str_contains(strtolower(implode(' ', array_filter($parts))), $term);
        $blocked = BlockedDevice::pluck('mac')->flip();

        if ($this->view === 'devices') {
            $sessions = $this->ownSessions();
            $vouchers = Voucher::with('plan')->whereIn('radius_username', $sessions->pluck('username')->unique())->get()->keyBy('radius_username');
            $latestByMac = $sessions->groupBy(fn ($s) => Device::normalizeMac($s->callingstationid))->map->first();

            // Devices seen on the portal, plus any that logged in some other way (e.g. typed a code on the router's own page).
            $devices = Device::with('site')->latest('last_seen_at')->limit(1000)->get()->keyBy('mac');
            foreach ($latestByMac as $mac => $s) {
                if ($mac && ! $devices->has($mac)) {
                    $devices[$mac] = new Device(['mac' => $mac, 'ip' => $s->framedipaddress, 'last_seen_at' => $s->acctupdatetime ?? $s->acctstarttime]);
                }
            }
            foreach ($blocked->keys() as $mac) {
                $devices[$mac] ??= new Device(['mac' => $mac]);
            }

            $rows = $devices->map(function (Device $d) use ($latestByMac, $vouchers, $blocked) {
                $s = $latestByMac[$d->mac] ?? null;

                return ['device' => $d, 'session' => $s, 'voucher' => $s ? ($vouchers[$s->username] ?? null) : null, 'blocked' => $blocked->has($d->mac),
                    'seen' => max($d->last_seen_at, $s?->acctupdatetime ?? $s?->acctstarttime)];
            })
                ->filter(fn ($r) => $matches([Device::formatMac($r['device']->mac), $r['device']->ip, $r['device']->ssid, $r['voucher']?->code, $r['device']->site?->name]))
                ->sortByDesc(fn ($r) => [$r['session']?->acctstoptime === null && $r['session'] ? 1 : 0, $r['seen']?->timestamp ?? 0])
                ->values();

            return $this->panel(view('livewire.admin.clients.index', ['rows' => $rows, 'blocked' => $blocked, 'onlineCount' => null]));
        }

        $sessions = $this->ownSessions(fn ($q) => $this->view === 'history'
            ? $q->whereNotNull('acctstoptime')->where('acctstoptime', '>=', now()->subDay())
            : $q->whereNull('acctstoptime'));
        $vouchers = Voucher::with(['plan', 'site', 'payment'])->whereIn('radius_username', $sessions->pluck('username')->unique())->get()->keyBy('radius_username');

        $rows = $sessions->map(fn ($s) => ['session' => $s, 'voucher' => $vouchers[$s->username] ?? null])
            ->filter(fn ($r) => $r['voucher'] && $matches([
                $r['voucher']->code, $r['session']->callingstationid, $r['session']->framedipaddress,
                $r['voucher']->payment?->phone_number, $r['voucher']->site?->name,
            ]))
            ->map(fn ($r) => $r + ['left' => $this->secondsLeft($r['voucher'], $r['session']), 'blocked' => $blocked->has((string) Device::normalizeMac($r['session']->callingstationid))])
            ->values();

        return $this->panel(view('livewire.admin.clients.index', [
            'rows' => $rows,
            'blocked' => $blocked,
            'onlineCount' => $this->view === 'online' ? $rows->count() : null,
        ]));
    }
}
