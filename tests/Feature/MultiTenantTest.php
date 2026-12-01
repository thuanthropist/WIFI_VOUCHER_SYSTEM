<?php

namespace Tests\Feature;

use App\Livewire\Admin\Billing;
use App\Livewire\Admin\Vouchers\Index as VouchersIndex;
use App\Livewire\Signup;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantInvoice;
use App\Models\User;
use App\Models\Voucher;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MultiTenantTest extends TestCase
{
    use RefreshDatabase;

    protected function owner(array $tenant = []): User
    {
        $t = Tenant::create($tenant + ['name' => 'Owner '.Str::random(4), 'slug' => Str::random(8), 'paid_until' => now()->addMonth()]);

        return User::factory()->create(['tenant_id' => $t->id, 'role' => 'admin']);
    }

    protected function planFor(User $owner): Plan
    {
        return Plan::create(['tenant_id' => $owner->tenant_id, 'name' => '1 Hour', 'price' => 500, 'currency' => 'TZS', 'duration_minutes' => 60]);
    }

    public function test_owners_never_see_or_use_each_others_data(): void
    {
        [$a, $b] = [$this->owner(), $this->owner()];
        $planB = $this->planFor($b);
        $this->planFor($a);

        Tenant::setCurrent($b->tenant);
        Livewire::actingAs($b)->test(VouchersIndex::class)
            ->set('issuePlanId', (string) $planB->id)->call('issueVouchers');
        $codeB = Voucher::sole()->code;

        // Owner A: B's voucher is invisible, and B's plan can't be used to issue vouchers.
        Tenant::setCurrent($a->tenant);
        $this->assertSame(0, Voucher::count());
        $this->actingAs($a)->get(route('admin.vouchers.print', ['codes' => $codeB]))->assertDontSee($codeB);
        try {
            Livewire::actingAs($a)->test(VouchersIndex::class)->set('issuePlanId', (string) $planB->id)->call('issueVouchers');
            $this->fail("Owner A issued a voucher on owner B's plan.");
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException) {
        }

        Tenant::setCurrent(null);
        $this->assertSame(1, Voucher::count());
    }

    public function test_super_admin_and_owner_admin_see_different_panels(): void
    {
        $super = $this->owner(['name' => 'Platform HQ', 'is_platform' => true]);
        $super->forceFill(['is_platform_admin' => true])->save();
        $owner = $this->owner(['name' => 'Cafe WiFi']);

        $this->actingAs($super)->get('/dashboard')->assertRedirect(route('admin.platform.dashboard'));
        $this->get(route('admin.platform.dashboard'))->assertOk()
            ->assertSee('Super Admin')->assertSee('Platform overview')->assertSee('WiFi businesses')
            ->assertDontSee(route('admin.billing'));
        $this->get(route('admin.billing'))->assertNotFound(); // the platform owner is never billed

        $this->actingAs($owner)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Admin · Cafe WiFi')->assertSee(route('admin.billing'))
            ->assertDontSee('Super Admin')->assertDontSee('Platform overview');
        $this->get(route('admin.platform.dashboard'))->assertForbidden();
    }

    public function test_signup_creates_business_with_trial_and_admin(): void
    {
        Livewire::test(Signup::class)
            ->set('business', 'Mama Lishe WiFi')->set('name', 'Asha')->set('email', 'asha@example.test')
            ->set('phone', '0712345678')->set('password', 'secret-pass-123')->set('password_confirmation', 'secret-pass-123')
            ->call('register')
            ->assertRedirect(route('admin.dashboard'));

        $tenant = Tenant::where('slug', 'mama-lishe-wifi')->sole();
        $this->assertTrue($tenant->canSell());
        $this->assertFalse($tenant->is_platform);
        $this->assertSame('admin', User::where('email', 'asha@example.test')->sole()->role);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.platform.tenants'))->assertForbidden();
    }

    public function test_customer_money_goes_to_owners_own_gateway_never_the_platforms(): void
    {
        config(['services.clickpesa' => ['base_url' => 'https://cp.test', 'client_id' => 'PLATFORM', 'api_key' => 'PLATFORM', 'webhook_secret' => 'platform']]);
        Http::fake(['cp.test/*' => Http::response(['token' => 't'])]);

        $noGateway = $this->owner();
        $this->expectExceptionObject(new \RuntimeException("Tenant {$noGateway->tenant_id} has not set up a payment gateway."));

        try {
            app(PaymentService::class)->initiate('0712345678', $this->planFor($noGateway));
        } finally {
            Http::assertNothingSent();

            $owner = $this->owner(['gateway' => 'clickpesa', 'gateway_config' => ['client_id' => 'OWNER', 'api_key' => 'OWNER-KEY', 'webhook_secret' => 'owner']]);
            $payment = app(PaymentService::class)->initiate('0754000000', $this->planFor($owner));

            Http::assertSent(fn ($r) => str_contains($r->url(), 'generate-token') && $r['client_id'] === 'OWNER');
            Http::assertNotSent(fn ($r) => ($r['client_id'] ?? null) === 'PLATFORM');

            // Webhook signed with the platform's secret is rejected; the owner's secret works.
            $body = json_encode(['orderReference' => $payment->gateway_reference, 'status' => 'SUCCESS']);
            $post = fn ($secret) => $this->call('POST', '/api/payments/callback/clickpesa', [], [], [], [
                'CONTENT_TYPE' => 'application/json', 'HTTP_X_CLICKPESA_SIGNATURE' => hash_hmac('sha256', $body, $secret),
            ], $body);

            $post('platform')->assertForbidden();
            $post('owner')->assertOk();
            $this->assertSame('confirmed', $payment->fresh()->status);
            $this->assertSame($owner->tenant_id, Voucher::withoutGlobalScopes()->sole()->tenant_id);
        }
    }

    public function test_unpaid_owner_stops_selling_until_subscription_is_paid(): void
    {
        config(['services.payment.default' => 'clickpesa', 'services.subscription.price_per_site' => 10000,
            'services.clickpesa' => ['base_url' => 'https://cp.test', 'client_id' => 'P', 'api_key' => 'P', 'webhook_secret' => 'platform']]);
        Http::fake(['cp.test/*' => Http::response(['token' => 't'])]);

        $owner = $this->owner(['paid_until' => now()->subDays(Tenant::GRACE_DAYS + 1), 'gateway' => 'clickpesa', 'gateway_config' => ['client_id' => 'O', 'api_key' => 'O', 'webhook_secret' => 'o']]);
        $plan = $this->planFor($owner);

        try {
            app(PaymentService::class)->initiate('0712345678', $plan);
            $this->fail('An unpaid owner must not sell.');
        } catch (ValidationException) {
        }

        Tenant::setCurrent($owner->tenant);
        Livewire::actingAs($owner)->test(Billing::class)->set('phone', '0713000000')->call('pay');
        Tenant::setCurrent(null);

        $invoice = TenantInvoice::sole();
        $this->assertSame('10000.00', $invoice->amount); // 1 site minimum × price

        // The platform's secret confirms the invoice; one month is added from today.
        $body = json_encode(['orderReference' => $invoice->gateway_reference, 'status' => 'SUCCESS']);
        $this->call('POST', '/api/payments/callback/clickpesa', [], [], [], [
            'CONTENT_TYPE' => 'application/json', 'HTTP_X_CLICKPESA_SIGNATURE' => hash_hmac('sha256', $body, 'platform'),
        ], $body)->assertOk();

        $tenant = $owner->tenant->fresh();
        $this->assertTrue($tenant->canSell());
        $this->assertTrue($tenant->paid_until->between(now()->addMonth()->subMinute(), now()->addMonth()->addMinute()));
        $this->assertInstanceOf(Payment::class, app(PaymentService::class)->initiate('0714000000', $plan->fresh()));
    }
}
