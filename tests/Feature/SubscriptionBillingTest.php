<?php

namespace Tests\Feature;

use App\Livewire\Admin\Sites\Index as SitesIndex;
use App\Livewire\Signup;
use App\Livewire\Super\Invoices;
use App\Livewire\Super\Plans;
use App\Models\Site;
use App\Models\SubscriptionPlan;
use App\Models\SuperAdmin;
use App\Models\SuperAuditLog;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function asSuper(): void
    {
        $this->actingAs(SuperAdmin::create(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => 'secret-pass-123']), 'super');
        $this->app['auth']->shouldUse('web');
    }

    protected function business(array $attrs = []): Tenant
    {
        $tenant = Tenant::create($attrs + ['name' => 'Cafe '.Str::random(4), 'slug' => Str::random(8), 'phone' => '0712345678', 'paid_until' => now()->addMonth()]);
        User::factory()->create(['tenant_id' => $tenant->id, 'role' => 'admin', 'email' => Str::random(6).'@owner.test']);

        return $tenant;
    }

    public function test_super_admin_sets_plans_and_new_signups_get_the_first_one(): void
    {
        $this->asSuper();
        SubscriptionPlan::where('name', 'Standard')->update(['is_active' => false]); // the migration's plan; hidden plans are not offered

        Livewire::test(Plans::class)->call('create')
            ->set('name', 'Basic')->set('price_per_site', '7000')->set('max_sites', '1')->set('trial_days', '30')
            ->call('save')->assertHasNoErrors();

        Livewire::test(Signup::class)
            ->set('business', 'Duka')->set('name', 'Juma')->set('email', 'juma@example.test')->set('phone', '0712345678')
            ->set('password', 'secret-pass-123')->set('password_confirmation', 'secret-pass-123')
            ->call('register');

        $tenant = Tenant::where('slug', 'duka')->sole();
        $this->assertSame('Basic', $tenant->plan->name);
        $this->assertSame(7000.0, $tenant->monthlyFee());
        $this->assertTrue($tenant->paid_until->between(now()->addDays(30)->subMinute(), now()->addDays(30)->addMinute()));
        $this->assertSame('plan.created', SuperAuditLog::sole()->action);
    }

    public function test_plan_site_limit_blocks_extra_sites(): void
    {
        $plan = SubscriptionPlan::create(['name' => 'Basic', 'price_per_site' => 7000, 'max_sites' => 1]);
        $tenant = $this->business(['subscription_plan_id' => $plan->id]);
        $owner = User::withoutGlobalScopes()->where('tenant_id', $tenant->id)->sole();
        Tenant::setCurrent($tenant);

        $add = fn ($ip) => Livewire::actingAs($owner)->test(SitesIndex::class)->call('create')
            ->set('name', "Site {$ip}")->set('radius_nas_ip', $ip)->call('save');

        $add('10.0.0.1')->assertHasNoErrors();
        $add('10.0.0.2')->assertHasErrors('name');
        $this->assertSame(1, Site::count());
    }

    public function test_super_admin_marks_invoice_paid_by_hand_changes_amount_and_voids(): void
    {
        $this->asSuper();
        $tenant = $this->business(['paid_until' => now()->subDay()]);
        $invoice = $tenant->openInvoice();

        Livewire::test(Invoices::class)
            ->call('start', $invoice->id, 'amount')->set('amount', '5000')->set('note', 'Launch discount')->call('confirm')
            ->call('start', $invoice->id, 'paid')->call('confirm')->assertHasErrors('note') // must say how it was paid
            ->set('note', 'Cash at office')->call('confirm')->assertHasNoErrors();

        $invoice->refresh();
        $this->assertSame(['paid', 'manual', '5000.00'], [$invoice->status, $invoice->paid_via, $invoice->amount]);
        $this->assertTrue($tenant->fresh()->paid_until->between(now()->addMonth()->subMinute(), now()->addMonth()->addMinute()));

        // Paid invoices are closed to changes; a new open one can be voided.
        $this->expectException(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
        try {
            Livewire::test(Invoices::class)->call('void', $invoice->id);
        } finally {
            $next = $tenant->openInvoice();
            Livewire::test(Invoices::class)->call('void', $next->id);
            $this->assertSame('void', $next->fresh()->status);
            $this->assertEqualsCanonicalizing(
                ['invoice.amount_changed', 'invoice.marked_paid', 'invoice.voided'],
                SuperAuditLog::pluck('action')->all()
            );
        }
    }

    public function test_daily_billing_raises_invoices_a_week_early_and_reminds_owners(): void
    {
        $due = $this->business(['paid_until' => now()->addDays(5)]);
        $this->business(['paid_until' => now()->addDays(20)]); // not yet
        Tenant::create(['name' => 'Platform', 'slug' => 'platform', 'is_platform' => true]); // never billed

        $this->artisan('billing:invoices')->expectsOutputToContain('Issued 1 invoice(s), sent 1 reminder(s)')->assertSuccessful();
        $this->artisan('billing:invoices')->expectsOutputToContain('Issued 0 invoice(s), sent 0 reminder(s)')->assertSuccessful();

        $invoice = $due->invoices()->sole();
        $this->assertSame('open', $invoice->status);
        $this->assertNotNull($invoice->reminded_at);

        $sent = Mail::mailer()->getSymfonyTransport()->messages();
        $this->assertCount(1, $sent);
        $this->assertStringContainsString("Invoice #{$invoice->id}", $sent[0]->getOriginalMessage()->getSubject());
    }
}
