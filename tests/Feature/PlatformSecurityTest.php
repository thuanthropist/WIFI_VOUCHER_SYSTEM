<?php

namespace Tests\Feature;

use App\Livewire\Super\Settings;
use App\Models\Setting;
use App\Models\SuperAdmin;
use App\Models\SuperAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class PlatformSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function super(): SuperAdmin
    {
        return SuperAdmin::create(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => 'secret-pass-123']);
    }

    protected function signIn(): void
    {
        $this->post(route('super.login.store'), ['email' => 'boss@example.test', 'password' => 'secret-pass-123']);
    }

    public function test_two_step_sign_in_is_mandatory_codes_work_once_and_recovery_codes_work(): void
    {
        config(['auth.super_two_factor' => true]);
        $admin = $this->super();

        $this->signIn();
        $this->get(route('super.dashboard'))->assertRedirect(route('super.2fa.setup'));
        $this->get(route('super.2fa.setup'))->assertOk()->assertSee('<svg', false);

        $secret = session('super_2fa_pending');
        $this->post(route('super.2fa.confirm'), ['code' => '000000'])->assertSessionHasErrors('code');
        $recovery = $this->post(route('super.2fa.confirm'), ['code' => Totp::code($secret, intdiv(time(), 30))])
            ->assertOk()->assertSee('Save your recovery codes')->viewData('codes');
        $this->get(route('super.dashboard'))->assertOk();

        // New session: password alone is not enough.
        $this->post(route('super.logout'));
        $this->signIn();
        $this->get(route('super.dashboard'))->assertRedirect(route('super.2fa.challenge'));

        // The code used at set-up cannot be replayed; the next one works.
        $this->post(route('super.2fa.verify'), ['code' => Totp::code($secret, intdiv(time(), 30))])->assertSessionHasErrors('code');
        $this->travel(31)->seconds();
        $this->post(route('super.2fa.verify'), ['code' => Totp::code($secret, intdiv(time(), 30))])->assertRedirect(route('super.dashboard'));

        // Recovery code: once.
        $this->post(route('super.logout'));
        $this->signIn();
        $this->post(route('super.2fa.verify'), ['code' => strtoupper($recovery[0])])->assertRedirect(route('super.dashboard'));
        $this->post(route('super.logout'));
        $this->signIn();
        $this->post(route('super.2fa.verify'), ['code' => $recovery[0]])->assertSessionHasErrors('code');
        $this->assertCount(7, $admin->fresh()->two_factor_recovery_codes);

        $this->assertNull($admin->fresh()->getAttributes()['two_factor_secret'] === $secret ? 'stored in plain text' : null);
        $this->assertContains('2fa.failed', SuperAuditLog::pluck('action'));
    }

    public function test_ip_allowlist_hides_control_center_and_cannot_lock_yourself_out(): void
    {
        $this->actingAs($this->super(), 'super');

        Livewire::test(Settings::class)->set('ipAllowlist', '41.59.10.20')->call('save')->assertHasErrors('ipAllowlist');
        Livewire::test(Settings::class)->set('ipAllowlist', "127.0.0.1\nnot-an-ip")->call('save')->assertHasErrors('ipAllowlist');
        Livewire::test(Settings::class)->set('ipAllowlist', "127.0.0.1\n10.0.0.0/8")->call('save')->assertHasNoErrors();

        $this->get(route('super.dashboard'))->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '10.2.3.4'])->get(route('super.dashboard'))->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '41.59.10.20'])->get(route('super.login'))->assertNotFound();
        $this->assertContains('ip.blocked', SuperAuditLog::pluck('action'));

        $this->artisan('super:create', ['email' => 'boss@example.test', '--clear-ip-allowlist' => true])
            ->expectsConfirmation('Also set a new password?', 'no')->assertSuccessful();
        $this->withServerVariables(['REMOTE_ADDR' => '41.59.10.20'])->get(route('super.login'))->assertRedirect(); // signed in already: sent on to the dashboard
    }

    public function test_maintenance_mode_closes_portals_and_admins_but_not_the_control_center(): void
    {
        Setting::set('maintenance_on', '1');
        Setting::set('maintenance_message', 'Tunarudi saa 3 usiku');
        $owner = User::factory()->create(['role' => 'admin']);

        $this->get('/portal')->assertStatus(503)->assertSee('Tunarudi saa 3 usiku');
        $this->actingAs($owner)->get(route('admin.dashboard'))->assertStatus(503);
        $this->get(route('super.login'))->assertOk();

        $this->actingAs($this->super(), 'super');
        $this->app['auth']->shouldUse('web');
        $this->get('/portal')->assertOk(); // super admins can still look
    }

    public function test_unpaid_business_sees_suspended_page_but_its_admin_can_pay(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe WiFi', 'slug' => 'cafe', 'paid_until' => now()->subDays(Tenant::GRACE_DAYS + 1)]);
        $admin = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'admin']);
        $staff = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'staff']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertForbidden()->assertSee('Pay now to reopen');
        $this->get(route('admin.billing'))->assertOk();
        $this->actingAs($staff)->get(route('admin.vouchers.index'))->assertForbidden()->assertSee('Ask your business admin');

        $tenant->update(['status' => 'suspended', 'paid_until' => now()->addMonth()]);
        $this->actingAs($admin->fresh())->get(route('admin.billing'))->assertForbidden()->assertSee('suspended by the platform'); // fresh(): drop the cached tenant
    }

    public function test_domain_check_reports_missing_dns(): void
    {
        config(['app.tenant_domain' => 'example.invalid']); // .invalid never resolves
        Tenant::create(['name' => 'Cafe', 'slug' => 'cafe', 'paid_until' => now()->addMonth()]);

        $this->artisan('domains:check')
            ->expectsOutputToContain('does not resolve')
            ->assertFailed();

        config(['app.tenant_domain' => null]);
        $this->artisan('domains:check')->expectsOutputToContain('nothing to check')->assertSuccessful();
    }

    public function test_router_setup_shows_walled_garden_for_the_business_host(): void
    {
        config(['app.tenant_domain' => 'wifi.test']);
        $tenant = Tenant::create(['name' => 'Cafe', 'slug' => 'cafe', 'is_platform' => true]);
        $owner = User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'admin']);
        $site = \App\Models\Site::create(['tenant_id' => $tenant->id, 'name' => 'Main', 'radius_nas_ip' => '10.9.0.1', 'shared_secret' => 's', 'device_vendor' => 'mikrotik']);
        Tenant::setCurrent($tenant);

        Livewire::actingAs($owner)->test(\App\Livewire\Admin\Sites\Index::class)
            ->set('setupId', $site->id)
            ->assertSee('walled-garden add dst-host=cafe.wifi.test', false)
            ->assertSee('walled-garden ip add dst-host=cafe.wifi.test', false)
            ->assertSee('http://cafe.wifi.test/portal?site=10.9.0.1');
    }

    public function test_each_business_gets_its_own_subdomain(): void
    {
        config(['app.tenant_domain' => 'wifi.test']);
        $cafe = Tenant::create(['name' => 'Cafe WiFi', 'slug' => 'cafe', 'is_platform' => true]);
        Tenant::create(['name' => 'Other', 'slug' => 'other', 'paid_until' => now()->addMonth()]);
        $cafeAdmin = User::factory()->create(['tenant_id' => $cafe->id, 'role' => 'admin', 'email' => 'cafe@example.test']);
        $outsider = User::factory()->create(['role' => 'admin', 'email' => 'out@example.test']);

        $this->assertSame('http://cafe.wifi.test/portal', $cafe->portalUrl());
        config(['app.url' => 'http://wifi.test:8123']);
        $this->assertSame('http://cafe.wifi.test:8123/portal', $cafe->portalUrl()); // keeps APP_URL's port
        config(['app.url' => 'http://localhost']);

        // Its sign-in page carries its name and no platform sign-up link.
        $this->get('http://cafe.wifi.test/login')->assertOk()->assertSee('Cafe WiFi')->assertDontSee('Create an account');
        $this->get('http://localhost/login')->assertSee('Create an account');
        $this->get('http://cafe.wifi.test/portal')->assertOk()->assertSee('Cafe WiFi');
        $this->get('http://nope.wifi.test/portal')->assertNotFound();
        $this->get('http://cafe.wifi.test/super/login')->assertNotFound();
        $this->get('http://cafe.wifi.test/signup')->assertNotFound();

        $this->post('http://cafe.wifi.test/login', ['email' => 'out@example.test', 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('http://cafe.wifi.test/login', ['email' => 'cafe@example.test', 'password' => 'password']);
        $this->assertAuthenticatedAs($cafeAdmin);

        $this->actingAs($outsider)->get('http://cafe.wifi.test/admin')->assertForbidden();
    }
}
