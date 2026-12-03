<?php

namespace Tests\Feature;

use App\Jobs\GenerateVoucherJob;
use App\Livewire\Admin\Clients\Index as Clients;
use App\Models\BlockedDevice;
use App\Models\Device;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RadAcct;
use App\Models\RadCheck;
use App\Models\RadReply;
use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Voucher;
use App\Services\RadiusDisconnect;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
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

    public function test_block_kicks_the_device_and_unblock_lets_it_back(): void
    {
        [$cafe, $admin, , $session] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'aa-aa-aa-aa-aa-01');
        $this->mock(RadiusDisconnect::class)->shouldReceive('send')->once()->andReturn(RadiusDisconnect::ACK);

        Tenant::setCurrent($cafe);
        Livewire::actingAs($admin)->test(Clients::class)->call('block', 'aa-aa-aa-aa-aa-01')->assertSee('blocked')->assertSee('taken offline');
        $this->assertSame('AAAAAAAAAA01', BlockedDevice::sole()->mac);

        Livewire::actingAs($admin)->test(Clients::class)->call('unblock', 'AAAAAAAAAA01');
        $this->assertSame(0, BlockedDevice::count());
    }

    public function test_freeradius_policy_rejects_a_blocked_mac_only_at_that_business(): void
    {
        [$cafe] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        $this->businessWithOnlineDevice('duka', '10.0.0.2', 'BB:BB:BB:BB:BB:02');
        BlockedDevice::create(['tenant_id' => $cafe->id, 'mac' => 'AAAAAAAAAA01']);

        preg_match('/%\{sql:(.+?)\}" > 0/', file_get_contents(base_path('deploy/freeradius/wifi_block_mac')), $m);
        $count = fn (string $nasIp, string $mac) => (int) array_values((array) DB::selectOne(str_replace(
            ['%{Packet-Src-IP-Address}', '%{Calling-Station-Id}'], [$nasIp, $mac], $m[1])))[0];

        $this->assertSame(1, $count('10.0.0.1', 'aa-aa-aa-aa-aa-01')); // Omada style
        $this->assertSame(1, $count('10.0.0.1', 'AA:AA:AA:AA:AA:01')); // MikroTik style
        $this->assertSame(0, $count('10.0.0.2', 'AA:AA:AA:AA:AA:01')); // another business's router
        $this->assertSame(0, $count('10.0.0.1', 'AA:AA:AA:AA:AA:09'));
    }

    public function test_portal_remembers_devices_and_refuses_to_sell_to_a_blocked_one(): void
    {
        [$cafe] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');

        $this->get('/portal?site=10.0.0.1&clientMac=11-22-33-44-55-66&ssidName=Cafe%20WiFi')->assertOk()->assertDontSee('Kifaa hiki kimezuiwa');
        $this->get('/portal?site=10.0.0.1&clientMac=11-22-33-44-55-66');
        $device = Device::withoutGlobalScopes()->sole();
        $this->assertSame(['112233445566', 2, 'Cafe WiFi', $cafe->id], [$device->mac, $device->visits, $device->ssid, $device->tenant_id]);

        BlockedDevice::create(['tenant_id' => $cafe->id, 'mac' => '112233445566']);
        $this->get('/portal?site=10.0.0.1&mac=11:22:33:44:55:66')->assertSee('Kifaa hiki kimezuiwa'); // portal speaks Swahili by default
    }

    public function test_all_devices_tab_includes_portal_visitors_without_a_voucher(): void
    {
        [$cafe, $admin] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        Tenant::setCurrent($cafe);
        Device::seen('112233445566', null, '10.5.50.9', null, 'Cafe WiFi');

        Livewire::actingAs($admin)->test(Clients::class)->set('view', 'devices')
            ->assertSee('11:22:33:44:55:66')->assertSee('No voucher')
            ->assertSee('AA:AA:AA:AA:AA:01')->assertSee('Online');
    }

    public function test_extend_adds_time_and_brings_an_ended_voucher_back(): void
    {
        [$cafe, $admin, $voucher, $session] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        Artisan::call('radius:sync-voucher-sessions'); // first login 20 min ago: active, ends in 40 min
        $end = $voucher->fresh()->expires_at;

        Tenant::setCurrent($cafe);
        Livewire::actingAs($admin)->test(Clients::class)
            ->call('openExtend', $voucher->id)->set('extendMinutes', '60')->call('extend')->assertHasNoErrors()->assertSee('1 hour more');
        $this->assertEquals($end->addHour()->timestamp, $voucher->fresh()->expires_at->timestamp);
        $this->assertSame('7200', RadReply::where('username', $voucher->radius_username)->where('attribute', 'Session-Timeout')->value('value'));

        Livewire::actingAs($admin)->test(Clients::class)->call('endVoucher', $session->radacctid);
        $this->assertFalse(RadCheck::where('username', $voucher->radius_username)->exists());

        Livewire::actingAs($admin)->test(Clients::class)->call('openExtend', $voucher->id)->set('extendMinutes', '30')->call('extend');
        $voucher->refresh();
        $this->assertSame('active', $voucher->status);
        $this->assertTrue(RadCheck::where('username', $voucher->radius_username)->exists()); // can log in again
        $this->assertEqualsWithDelta(now()->addMinutes(30)->timestamp, $voucher->expires_at->timestamp, 5);

        Livewire::actingAs($admin)->test(Clients::class)->call('openExtend', $voucher->id)->set('extendMinutes', '999')->call('extend')->assertHasErrors('extendMinutes');
    }

    public function test_extra_minutes_on_an_unused_voucher_count_once_it_is_used(): void
    {
        [$cafe, , $voucher] = $this->businessWithOnlineDevice('cafe', '10.0.0.1', 'AA:AA:AA:AA:AA:01');
        Tenant::setCurrent($cafe);
        $voucher->load('plan', 'site')->extend(30);
        Tenant::setCurrent(null);

        Artisan::call('radius:sync-voucher-sessions');
        $voucher->refresh();
        $this->assertEqualsWithDelta($voucher->activated_at->addMinutes(90)->timestamp, $voucher->expires_at->timestamp, 1);
    }
}
