<?php

namespace App\Livewire\Admin\Clients;

use App\Livewire\Concerns\RendersInPanel;
use App\Models\Nas;
use App\Models\RadAcct;
use App\Models\RadCheck;
use App\Models\RadReply;
use App\Models\Voucher;
use App\Services\RadiusDisconnect;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Devices on this owner's WiFi: who is online now (or was in the last 24 hours),
 * on which voucher and site, how long and how much data, with buttons to kick a
 * device off or end its voucher for good.
 */
class Index extends Component
{
    use RendersInPanel;

    #[Url]
    public string $view = 'online'; // online | history

    #[Url]
    public string $search = '';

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

    public function render()
    {
        // radacct has no tenant column and may live in another database: start from
        // this business's vouchers that can still have sessions.
        // shortcut: loads every non-expired code of the business; page by site if one owner reaches tens of thousands.
        $usernames = Voucher::where(fn ($q) => $q->where('status', '!=', 'expired')->orWhere('updated_at', '>=', now()->subDays(2)))
            ->pluck('radius_username');

        $sessions = $usernames->isEmpty() ? collect() : RadAcct::whereIn('username', $usernames)
            ->when($this->view === 'history',
                fn ($q) => $q->whereNotNull('acctstoptime')->where('acctstoptime', '>=', now()->subDay()),
                fn ($q) => $q->active())
            ->latest('acctstarttime')
            ->limit(500)
            ->get();

        $vouchers = Voucher::with(['plan', 'site', 'payment'])->whereIn('radius_username', $sessions->pluck('username')->unique())->get()->keyBy('radius_username');
        $used = $sessions->isEmpty() ? collect() : RadAcct::whereIn('username', $vouchers->keys())
            ->groupBy('username')->selectRaw('username, SUM(acctsessiontime) AS seconds')->pluck('seconds', 'username');

        $term = strtolower(trim($this->search));
        $rows = $sessions->map(fn ($s) => ['session' => $s, 'voucher' => $vouchers[$s->username] ?? null])
            ->filter(fn ($r) => $r['voucher'] && ($term === '' || str_contains(strtolower(implode(' ', [
                $r['voucher']->code, $r['session']->callingstationid, $r['session']->framedipaddress,
                $r['voucher']->payment?->phone_number, $r['voucher']->site?->name,
            ])), $term)))
            ->values();

        return $this->panel(view('livewire.admin.clients.index', [
            'rows' => $rows,
            'used' => $used,
            'onlineCount' => $this->view === 'online' ? $rows->count() : null,
        ]));
    }
}
