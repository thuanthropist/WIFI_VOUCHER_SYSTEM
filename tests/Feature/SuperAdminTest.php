<?php

namespace Tests\Feature;

use App\Livewire\Super\Tenants;
use App\Models\SuperAdmin;
use App\Models\SuperAuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SuperAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function super(): SuperAdmin
    {
        return SuperAdmin::create(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => 'secret-pass-123']);
    }

    public function test_control_center_has_its_own_login_and_business_users_cannot_enter(): void
    {
        $this->super();
        $owner = User::factory()->create(['role' => 'admin']);

        $this->get('/super')->assertRedirect(route('super.login'));
        $this->get(route('super.login'))->assertOk()->assertSee('Control center');

        // A business admin's password does not open the control center, and is logged.
        $this->post(route('super.login.store'), ['email' => $owner->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertSame('login.failed', SuperAuditLog::sole()->action);
        $this->actingAs($owner)->get('/super')->assertRedirect(route('super.login'));

        $this->post(route('super.login.store'), ['email' => 'boss@example.test', 'password' => 'secret-pass-123'])
            ->assertRedirect(route('super.dashboard'));
        $this->get(route('super.dashboard'))->assertOk()->assertSee('SUPER ADMIN')->assertSee('WiFi businesses')->assertSee('Audit log');
        $this->get(route('super.tenants'))->assertOk();
        $this->get(route('super.audit'))->assertOk()->assertSee('login');
    }

    public function test_settings_business_name_renames_the_business(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);
        Tenant::setCurrent($owner->tenant);

        Livewire::actingAs($owner)->test(\App\Livewire\Admin\Settings\Index::class)
            ->assertSet('app_name', $owner->tenant->name)
            ->set('app_name', 'Kahawa WiFi')->call('save')->assertHasNoErrors();

        $this->assertSame('Kahawa WiFi', $owner->tenant->fresh()->name);
    }

    public function test_business_admin_panel_has_no_platform_pages(): void
    {
        $owner = User::factory()->create(['role' => 'admin']);

        $this->actingAs($owner)->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Admin · '.$owner->tenant->name)
            ->assertDontSee('Super Admin')->assertDontSee('Businesses')->assertDontSee('/super');
    }

    public function test_super_admin_creates_business_and_opens_it_as_owner_then_returns(): void
    {
        $super = $this->super();
        $this->actingAs($super, 'super');
        $this->app['auth']->shouldUse('web'); // actingAs() made 'super' the default guard; the real app keeps 'web'

        Livewire::test(Tenants::class)
            ->call('openCreate')
            ->set('business', 'Duka WiFi')->set('phone', '0712345678')->set('name', 'Juma')
            ->set('email', 'juma@example.test')->set('password', 'temp-pass-123')->set('trialDays', '30')
            ->call('create')->assertHasNoErrors();

        $tenant = Tenant::where('name', 'Duka WiFi')->sole();
        $this->assertTrue($tenant->paid_until->between(now()->addDays(30)->subMinute(), now()->addDays(30)->addMinute()));
        $this->assertSame('admin', User::where('email', 'juma@example.test')->sole()->role);

        Livewire::test(Tenants::class)->call('openAsOwner', $tenant->id)->assertRedirect(route('admin.dashboard'));
        $this->assertSame('juma@example.test', auth('web')->user()->email);

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Back to control center');
        $this->post(route('impersonate.stop'))->assertRedirect(route('super.tenants'));
        $this->assertNull(auth('web')->user());
        $this->assertTrue(auth('super')->check()); // still in the control center

        $this->assertEqualsCanonicalizing(
            ['tenant.created', 'tenant.opened_as_owner', 'tenant.left_owner_view'],
            SuperAuditLog::pluck('action')->all()
        );
    }
}
