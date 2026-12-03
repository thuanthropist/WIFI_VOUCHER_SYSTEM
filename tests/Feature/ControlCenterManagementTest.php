<?php

namespace Tests\Feature;

use App\Jobs\GenerateVoucherJob;
use App\Livewire\Admin\Plans\Index as PlansIndex;
use App\Livewire\Super\Plans as SubscriptionPlans;
use App\Livewire\Super\Team;
use App\Livewire\Super\TenantShow;
use App\Models\Nas;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\RadCheck;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\SuperAdmin;
use App\Models\SuperAuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Models\Voucher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ControlCenterManagementTest extends TestCase
{
    use RefreshDatabase;

    protected SuperAdmin $super;

    protected function setUp(): void
    {
        parent::setUp();
        $this->super = SuperAdmin::create(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => 'secret-pass-123']);
        $this->actingAs($this->super, 'super');
        $this->app['auth']->shouldUse('web');
    }

    protected function business(string $slug): Tenant
    {
        $tenant = Tenant::create(['name' => ucfirst($slug), 'slug' => $slug, 'paid_until' => now()->addMonth()]);
        User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'admin']);

        return $tenant;
    }

    public function test_every_page_of_a_business_opens_in_the_control_center(): void
    {
        $cafe = $this->business('cafe');

        foreach (['show', 'dashboard', 'plans', 'sites', 'vouchers', 'clients', 'users', 'settings'] as $page) {
            $this->get(route("super.tenants.{$page}", $cafe))->assertOk()->assertSee('Businesses / Cafe')->assertSee('SUPER ADMIN');
        }
    }

    public function test_changes_made_from_the_control_center_land_in_that_business(): void
    {
        $cafe = $this->business('cafe');
        $this->business('duka');

        Tenant::setCurrent($cafe); // what SuperTenantScope does for /super/businesses/{cafe}/...
        Livewire::test(PlansIndex::class)
            ->call('create')->set('name', 'Siku 1')->set('price', '2000')->set('duration_minutes', '1440')
            ->call('save')->assertHasNoErrors();
        Tenant::setCurrent(null);

        $this->assertSame($cafe->id, Plan::where('name', 'Siku 1')->sole()->tenant_id);
    }

    public function test_super_admin_edits_a_business(): void
    {
        $cafe = $this->business('cafe');
        $pro = SubscriptionPlan::create(['name' => 'Pro', 'price_per_site' => 20000]);
        Tenant::setCurrent($cafe);

        Livewire::test(TenantShow::class)
            ->set('slug', 'Bad Slug')->call('save')->assertHasErrors('slug')
            ->set('name', 'Cafe Bora')->set('slug', 'cafe-bora')->set('status', 'suspended')
            ->set('paidUntil', '2027-03-31')->set('planId', (string) $pro->id)
            ->call('save')->assertHasNoErrors();

        $cafe->refresh();
        $this->assertSame(['Cafe Bora', 'cafe-bora', 'suspended', 'Pro', '2027-03-31'],
            [$cafe->name, $cafe->slug, $cafe->status, $cafe->plan->name, $cafe->paid_until->toDateString()]);
        $this->assertSame('tenant.updated', SuperAuditLog::latest('id')->value('action'));
    }

    public function test_deleting_a_business_removes_its_data_and_radius_logins_only(): void
    {
        $cafe = $this->business('cafe');
        $duka = $this->business('duka');

        foreach ([$cafe, $duka] as $i => $tenant) {
            Tenant::setCurrent($tenant);
            $site = Site::create(['name' => 'S', 'radius_nas_ip' => "10.0.0.{$i}", 'shared_secret' => 'x', 'device_vendor' => 'mikrotik']);
            $site->syncRadiusNasEntry();
            $plan = Plan::create(['name' => 'P', 'price' => 500, 'duration_minutes' => 60]);
            GenerateVoucherJob::dispatchSync(Payment::create([
                'phone_number' => '0712345678', 'plan_id' => $plan->id, 'site_id' => $site->id, 'amount' => 500,
                'gateway' => 'manual', 'gateway_reference' => (string) Str::uuid(), 'status' => 'confirmed', 'paid_at' => now(),
            ]));
        }
        Tenant::setCurrent(null);
        $cafeCode = Voucher::where('tenant_id', $cafe->id)->value('code');

        Tenant::setCurrent($cafe);
        Livewire::test(TenantShow::class)
            ->set('confirmSlug', 'wrong')->call('delete')->assertHasErrors('confirmSlug')
            ->set('confirmSlug', 'cafe')->call('delete')->assertRedirect(route('super.tenants'));
        Tenant::setCurrent(null);

        $this->assertNull(Tenant::find($cafe->id));
        $this->assertSame(0, Voucher::where('tenant_id', $cafe->id)->count());
        $this->assertFalse(RadCheck::where('username', $cafeCode)->exists()); // its customers can't log in any more
        $this->assertFalse(Nas::where('nasname', '10.0.0.0')->exists());
        $this->assertSame(1, Voucher::where('tenant_id', $duka->id)->count()); // the other business is untouched
        $this->assertTrue(Nas::where('nasname', '10.0.0.1')->exists());
        $this->assertSame('tenant.deleted', SuperAuditLog::latest('id')->value('action'));
    }

    public function test_platform_business_cannot_be_deleted(): void
    {
        $platform = Tenant::create(['name' => 'HQ', 'slug' => 'hq', 'is_platform' => true]);
        Tenant::setCurrent($platform);

        Livewire::test(TenantShow::class)->set('confirmSlug', 'hq')->call('delete')->assertForbidden();
        $this->assertNotNull($platform->fresh());
    }

    public function test_subscription_plan_in_use_cannot_be_deleted(): void
    {
        $used = SubscriptionPlan::create(['name' => 'Used', 'price_per_site' => 1]);
        $unused = SubscriptionPlan::create(['name' => 'Unused', 'price_per_site' => 1]);
        Tenant::create(['name' => 'Cafe', 'slug' => 'cafe', 'subscription_plan_id' => $used->id]);

        Livewire::test(SubscriptionPlans::class)->call('delete', $used->id)->call('delete', $unused->id);

        $this->assertNotNull($used->fresh());
        $this->assertNull($unused->fresh());
    }

    public function test_team_add_edit_reset_and_remove_but_never_yourself(): void
    {
        Livewire::test(Team::class)
            ->call('create')->set('name', 'Neema')->set('email', 'neema@example.test')->set('password', 'short')
            ->call('save')->assertHasErrors('password')
            ->set('password', 'long-enough-pass')->call('save')->assertHasNoErrors();

        $neema = SuperAdmin::where('email', 'neema@example.test')->sole();
        $neema->enableTwoFactor(\App\Support\Totp::generateSecret(), 1);

        Livewire::test(Team::class)
            ->call('edit', $neema->id)->set('name', 'Neema J')->call('save')
            ->call('resetTwoFactor', $neema->id);
        $this->assertSame('Neema J', $neema->fresh()->name);
        $this->assertFalse($neema->fresh()->hasTwoFactor());

        Livewire::test(Team::class)->call('delete', $neema->id);
        $this->assertNull($neema->fresh());

        Livewire::test(Team::class)->call('delete', $this->super->id)->assertForbidden();
        $this->assertNotNull($this->super->fresh());
    }
}
