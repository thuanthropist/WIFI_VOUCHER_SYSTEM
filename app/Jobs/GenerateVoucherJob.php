<?php

namespace App\Jobs;

use App\Events\VoucherGenerated;
use App\Models\Payment;
use App\Models\RadCheck;
use App\Models\RadReply;
use App\Models\Setting;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\Voucher;
use App\Services\Sms;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/**
 * Turns a confirmed Payment into working network access: a RADIUS user
 * (radcheck/radreply) any FreeRADIUS-fronted router can authenticate
 * against, plus the Voucher record the captive portal shows the customer.
 */
class GenerateVoucherJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public Payment $payment)
    {
    }

    public function handle(): void
    {
        // Settings and new rows must belong to the payment's owner, not whoever ran the job.
        $previous = Tenant::current();
        Tenant::setCurrent($this->payment->tenant);

        try {
            $this->generate();
        } finally {
            Tenant::setCurrent($previous);
        }
    }

    protected function generate(): void
    {
        if ($this->payment->voucher()->exists()) {
            return;
        }

        $plan = $this->payment->plan;
        $site = $this->payment->site;
        $code = $this->generateUniqueCode();

        $voucher = DB::transaction(function () use ($plan, $site, $code) {
            return Voucher::create([
                'tenant_id' => $this->payment->tenant_id,
                'code' => $code,
                'radius_username' => $code,
                'radius_password' => $code,
                'plan_id' => $plan->id,
                'payment_id' => $this->payment->id,
                'site_id' => $site?->id,
                'status' => 'unused',
                // Redemption deadline: how long the customer has to actually
                // connect before the voucher is swept up as unused. The
                // RADIUS Session-Timeout reply attribute (below) governs the
                // connected-time budget once it *is* redeemed.
                'expires_at' => now()->addMinutes(max(
                    $plan->duration_minutes * (int) Setting::get('voucher_redeem_multiplier', 3),
                    60
                )),
            ]);
        });

        static::provisionRadiusUser($voucher, $plan, $site);

        event(new VoucherGenerated($voucher->fresh(['plan', 'payment'])));

        $this->smsCode($voucher, $plan);
    }

    /** Texts the code to the buyer so they still have it if the portal tab closes. Never fails the job. */
    protected function smsCode(Voucher $voucher, $plan): void
    {
        $phone = $this->payment->phone_number;

        if ($phone === '0000000000') {
            return; // placeholder used for counter sales with no phone
        }

        try {
            $locale = Setting::get('portal_locale', 'sw');
            app(Sms::class)->send($phone, __('Your WiFi code: :code (:plan). Use it as username and password. Valid until :time.', [
                'code' => $voucher->code,
                'plan' => $plan->name,
                'time' => $voucher->expires_at->format('d/m/Y H:i'),
            ], $locale));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Writes the voucher's login and limits for FreeRADIUS. Also used to bring back an ended voucher that was given more time. */
    public static function provisionRadiusUser(Voucher $voucher, $plan, $site): void
    {
        RadCheck::create([
            'username' => $voucher->radius_username,
            'attribute' => 'Cleartext-Password',
            'op' => ':=',
            'value' => $voucher->radius_password,
        ]);

        RadReply::create([
            'username' => $voucher->radius_username,
            'attribute' => 'Session-Timeout',
            'op' => ':=',
            'value' => (string) (($plan->duration_minutes + $voucher->extra_minutes) * 60),
        ]);

        foreach ([...static::bandwidthAttributes($site, $plan->speed_limit_mbps), ...static::dataAttributes($site, $plan->data_limit_mb)] as $attribute) {
            RadReply::create(array_merge(['username' => $voucher->radius_username], $attribute));
        }
    }

    /**
     * Vendor-agnostic bandwidth shaping: pick the RADIUS reply attribute(s)
     * the site's router brand actually understands. This is the crux of
     * staying router-agnostic — new hardware just needs a `match` arm here,
     * never a vendor SDK integration.
     */
    protected static function bandwidthAttributes(?Site $site, ?int $mbps): array
    {
        if (! $mbps) {
            return [];
        }

        $vendor = $site->device_vendor ?? 'mikrotik';
        $bitsPerSecond = (string) ($mbps * 1_000_000);

        return match ($vendor) {
            'mikrotik' => [
                ['attribute' => 'Mikrotik-Rate-Limit', 'op' => ':=', 'value' => "{$mbps}M/{$mbps}M"],
            ],
            default => [
                ['attribute' => 'WISPr-Bandwidth-Max-Up', 'op' => ':=', 'value' => $bitsPerSecond],
                ['attribute' => 'WISPr-Bandwidth-Max-Down', 'op' => ':=', 'value' => $bitsPerSecond],
            ],
        };
    }

    /**
     * Data cap per session. Routers only count one session, so a reconnect
     * would reset it; radius:sync-voucher-sessions also expires vouchers whose
     * total use across sessions reaches the limit.
     */
    protected static function dataAttributes(?Site $site, ?int $mb): array
    {
        if (! $mb) {
            return [];
        }

        $bytes = $mb * 1024 * 1024;

        return match ($site->device_vendor ?? 'mikrotik') {
            'mikrotik' => [
                ['attribute' => 'Mikrotik-Total-Limit', 'op' => ':=', 'value' => (string) ($bytes % 4294967296)],
                ['attribute' => 'Mikrotik-Total-Limit-Gigawords', 'op' => ':=', 'value' => (string) intdiv($bytes, 4294967296)],
            ],
            default => [
                ['attribute' => 'ChilliSpot-Max-Total-Octets', 'op' => ':=', 'value' => (string) $bytes],
            ],
        };
    }

    protected function generateUniqueCode(): string
    {
        // No look-alike characters (0/O, 1/I/L), so customers can read codes aloud and type them on phones.
        $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

        do {
            $code = '';
            for ($i = 0; $i < 8; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
        } while (Voucher::where('code', $code)->exists());

        return $code;
    }
}
