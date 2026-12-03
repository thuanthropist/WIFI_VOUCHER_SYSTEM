<?php

namespace Tests\Feature;

use App\Jobs\GenerateVoucherJob;
use App\Livewire\Admin\Clients\Index as Clients;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RadAcct;
use App\Models\RadCheck;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Voucher;
use App\Services\RadiusDisconnect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ClientsTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Tenant, 1: User, 2: Voucher, 3: RadAcct} a business with one device online */
    protected function businessWithOnlineDevice(string $slug, string $nasIp, string $mac): array
    {
        $tenant = Tenant::create(['name' => ucfirst($slug), 'slug' => $slug, 'paid_until' => now()->addMonth()]);
        Tenant::setCurrent($tenant);
        $admin = User::factory()->create(['role' => 'admin']);
        $site = Site::create(['name' => "{$slug} site", 'radius_nas_ip' => $nasIp, 'shared_secret' => 'sec', 'device_vendor' => 'mikrotik']);
        $site->syncRadiusNasEntry();
        $plan = Plan::create(['name' => '1 Hour', 'price' => 500, 'duration_minutes' => 60]);
        GenerateVoucherJob::dispatchSync(Payment::create([
            'phone_number' => '0712345678', 'plan_id' => $plan->id, 'site_id' => $site->id, 'amount' => 500,
            'gateway' => 'manual', 'gateway_reference' => (string) Str::uuid(), 'status' => 'confirmed', 'paid_at' => now(),
        ]));
        $voucher = Voucher::latest('id')->first();
        Tenant::setCurrent(null);

        $session = RadAcct::forceCreate([ // only FreeRADIUS writes radacct, so the model has no fillable list
            'acctsessionid' => Str::random(8), 'acctuniqueid' => Str::random(32), 'username' => $voucher->radius_username,
            'nasipaddress' => $nasIp, 'acctstarttime' => now()->subMinutes(20), 'acctsessiontime' => 1200,
            'acctinputoctets' => 5_000_000, 'acctoutputoctets' => 80_000_000,
            'calledstationid' => 'hotspot', 'callingstationid' => $mac, 'framedipaddress' => '10.5.50.7',
        ]);

        return [$tenant, $admin, $voucher, $session];
    }

    public function test_owner_sees_only_their_own_connected_devices(): void
    {
        [$cafe, $cafeAdmin, $cafeVoucher] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        [, , $dukaVoucher] = $this->businessWithOnlineDevice('duka', '10.0.0.2', 'BB:BB:BB:BB:BB:02');

        Tenant::setCurrent($cafe);
        Livewire::actingAs($cafeAdmin)->test(Clients::class)
            ->assertSee('AA:AA:AA:AA:AA:01')->assertSee($cafeVoucher->code)->assertSee('0712345678')->assertSee('40m') // 1h plan, 20 min used
            ->assertDontSee('BB:BB:BB:BB:BB:02')->assertDontSee($dukaVoucher->code)
            ->set('search', 'nothing-like-this')->assertDontSee('AA:AA:AA:AA:AA:01');
    }

    public function test_disconnect_kicks_the_device_but_keeps_the_code(): void
    {
        [$cafe, $admin, $voucher, $session] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        $radius = $this->mock(RadiusDisconnect::class);
        $radius->shouldReceive('send')->once()->with('10.0.0.1', 'sec', $voucher->radius_username, $session->acctsessionid)->andReturn(RadiusDisconnect::ACK);

        Tenant::setCurrent($cafe);
        Livewire::actingAs($admin)->test(Clients::class)->call('disconnect', $session->radacctid)->assertSee('disconnected');

        $this->assertTrue(RadCheck::where('username', $voucher->radius_username)->exists());
        $this->assertNotSame('expired', $voucher->fresh()->status);
    }

    public function test_end_voucher_kicks_and_revokes_for_good(): void
    {
        [$cafe, $admin, $voucher, $session] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        $this->mock(RadiusDisconnect::class)->shouldReceive('send')->once()->andReturn(null); // router silent

        Tenant::setCurrent($cafe);
        Livewire::actingAs($admin)->test(Clients::class)->call('endVoucher', $session->radacctid)->assertSee('can no longer connect');

        $this->assertSame('expired', $voucher->fresh()->status);
        $this->assertFalse(RadCheck::where('username', $voucher->radius_username)->exists());
    }

    public function test_cannot_touch_another_business_session(): void
    {
        [$cafe, $cafeAdmin] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        [, , $dukaVoucher, $dukaSession] = $this->businessWithOnlineDevice('duka', '10.0.0.2', 'BB:BB:BB:BB:BB:02');
        $this->mock(RadiusDisconnect::class)->shouldNotReceive('send');

        Tenant::setCurrent($cafe);
        Livewire::actingAs($cafeAdmin)->test(Clients::class)->call('endVoucher', $dukaSession->radacctid)->assertNotFound();

        $this->assertTrue(RadCheck::where('username', $dukaVoucher->radius_username)->exists());
    }
}
