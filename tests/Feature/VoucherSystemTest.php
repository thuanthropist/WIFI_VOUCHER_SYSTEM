<?php

namespace Tests\Feature;

use App\Jobs\GenerateVoucherJob;
use App\Livewire\Admin\Dashboard;
use App\Livewire\Admin\Vouchers\Index as VouchersIndex;
use App\Livewire\Portal\CaptivePortal;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RadCheck;
use App\Models\User;
use App\Models\Voucher;
use App\Services\RadiusDisconnect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class VoucherSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function payment(array $attrs = []): Payment
    {
        $plan = Plan::create(['name' => '1 Hour', 'price' => 500, 'currency' => 'TZS', 'duration_minutes' => 60]);

        return Payment::create($attrs + [
            'phone_number' => '0712345678', 'plan_id' => $plan->id, 'amount' => 500, 'currency' => 'TZS',
            'gateway' => 'selcom', 'gateway_reference' => (string) Str::uuid(), 'status' => 'pending',
        ]);
    }

    public function test_public_registration_is_closed(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }

    public function test_payment_confirms_only_once(): void
    {
        $payment = $this->payment();

        $this->assertTrue($payment->markConfirmed('TX1'));
        $this->assertFalse($payment->markConfirmed('TX1'));
        $this->assertSame('confirmed', $payment->status);
    }

    public function test_voucher_job_creates_readable_code_radius_user_and_sms(): void
    {
        config(['services.beem' => ['api_key' => 'k', 'secret_key' => 's', 'sender_id' => 'WIFI']]);
        Http::fake(['apisms.beem.africa/*' => Http::response(['successful' => true])]);

        $payment = $this->payment(['status' => 'confirmed']);
        GenerateVoucherJob::dispatchSync($payment);

        $voucher = Voucher::sole();
        $this->assertMatchesRegularExpression('/^[A-HJKMNP-Z2-9]{8}$/', $voucher->code);
        $this->assertTrue(RadCheck::where('username', $voucher->code)->exists());
        Http::assertSent(fn ($r) => $r['recipients'][0]['dest_addr'] === '255712345678'
            && str_contains($r['message'], $voucher->code));
    }

    public function test_sync_activates_used_voucher_and_cleanup_revokes_expired(): void
    {
        GenerateVoucherJob::dispatchSync($this->payment(['status' => 'confirmed']));
        $voucher = Voucher::sole();

        DB::connection('radius')->table('radacct')->insert([
            'acctsessionid' => 's1', 'acctuniqueid' => 'u1', 'username' => $voucher->code,
            'nasipaddress' => '10.0.0.1', 'calledstationid' => '', 'callingstationid' => '',
            'acctstarttime' => now()->subHours(2), 'acctstoptime' => now()->subHour(),
        ]);

        $this->artisan('radius:sync-voucher-sessions')->assertSuccessful();
        $this->assertSame('expired', $voucher->fresh()->status); // 60-min plan started 2h ago

        $this->artisan('radius:cleanup-expired-sessions')->assertSuccessful();
        $this->assertFalse(RadCheck::where('username', $voucher->code)->exists());
    }

    public function test_prune_fails_abandoned_pending_payments(): void
    {
        $old = $this->payment();
        $old->forceFill(['created_at' => now()->subHour()])->save();

        $this->artisan('maintenance:prune')->assertSuccessful();
        $this->assertSame('failed', $old->fresh()->status);
    }

    public function test_portal_lookup_accepts_messy_input_and_speaks_swahili(): void
    {
        GenerateVoucherJob::dispatchSync($this->payment(['status' => 'confirmed']));
        $code = Voucher::sole()->code;
        $messy = strtolower(substr($code, 0, 4).'-'.substr($code, 4));

        Livewire::test(CaptivePortal::class)
            ->assertSee('Nunua Vocha')
            ->call('switchTab', 'redeem')
            ->set('redeemCode', $messy)
            ->call('lookupVoucher')
            ->assertSet('redeemResult.code', $code)
            ->call('switchLang')
            ->assertSee('Buy Voucher');
    }

    public function test_dashboard_and_csv_export_work(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        GenerateVoucherJob::dispatchSync($this->payment(['status' => 'confirmed', 'paid_at' => now(), 'issued_by' => $admin->id]));

        $this->actingAs($admin);
        Livewire::test(Dashboard::class)->assertSee('Revenue by site this month')->assertSee($admin->name);
        Livewire::test(VouchersIndex::class)->call('export')->assertFileDownloaded('vouchers-'.now()->format('Y-m-d').'.csv');
    }

    public function test_disconnect_packet_is_valid_radius(): void
    {
        $packet = RadiusDisconnect::buildPacket(7, 'secret', 'ABCD2345', 'sess1');

        $this->assertSame(40, ord($packet[0]));
        $this->assertSame(7, ord($packet[1]));
        $this->assertSame(strlen($packet), unpack('n', substr($packet, 2, 2))[1]);
        $attrs = substr($packet, 20);
        $this->assertSame(md5(substr($packet, 0, 4).str_repeat("\0", 16).$attrs.'secret', true), substr($packet, 4, 16));
        $this->assertStringContainsString('ABCD2345', $attrs);
    }
}
