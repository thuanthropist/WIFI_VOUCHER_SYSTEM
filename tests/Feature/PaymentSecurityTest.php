<?php

namespace Tests\Feature;

use App\Livewire\Portal\CaptivePortal;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Site;
use App\Models\Voucher;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function plan(): Plan
    {
        return Plan::create(['name' => '1 Hour', 'price' => 500, 'currency' => 'TZS', 'duration_minutes' => 60]);
    }

    protected function clickpesaPayment(): Payment
    {
        return Payment::create([
            'phone_number' => '0712345678', 'plan_id' => $this->plan()->id, 'amount' => 500, 'currency' => 'TZS',
            'gateway' => 'clickpesa', 'gateway_reference' => (string) Str::uuid(), 'status' => 'pending',
        ]);
    }

    protected function postWebhook(string $gateway, array $body, string $secret)
    {
        $json = json_encode($body);

        return $this->call('POST', "/api/payments/callback/{$gateway}", [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_CLICKPESA_SIGNATURE' => hash_hmac('sha256', $json, $secret),
        ], $json);
    }

    public function test_webhook_is_rejected_when_secret_is_not_configured(): void
    {
        config(['services.clickpesa.webhook_secret' => null]);
        $payment = $this->clickpesaPayment();

        // Attacker signs with an empty key — must not work.
        $this->postWebhook('clickpesa', ['orderReference' => $payment->gateway_reference, 'status' => 'SUCCESS'], '')
            ->assertForbidden();
        $this->assertSame('pending', $payment->fresh()->status);
    }

    public function test_signed_webhook_confirms_once_and_only_for_its_own_gateway(): void
    {
        config(['services.clickpesa.webhook_secret' => 'shh']);
        $payment = $this->clickpesaPayment();
        $body = ['orderReference' => $payment->gateway_reference, 'status' => 'SUCCESS', 'id' => 'T1'];

        $this->postWebhook('clickpesa', $body, 'shh')->assertOk();
        $this->postWebhook('clickpesa', $body, 'shh')->assertOk();
        $this->assertSame(1, Voucher::count());

        $this->postWebhook('manual', $body, 'shh')->assertNotFound();
    }

    public function test_phone_number_gets_at_most_three_prompts_per_ten_minutes(): void
    {
        Http::fake();
        $plan = $this->plan();
        $service = app(PaymentService::class);

        foreach (['0712345678', '255712345678', '0712345678'] as $phone) {
            $service->initiate($phone, $plan);
        }

        $this->expectException(ValidationException::class);
        $service->initiate('0712345678', $plan);
    }

    public function test_azampay_picks_network_from_number(): void
    {
        config(['services.payment.default' => 'azampay', 'services.azampay' => [
            'base_url' => 'https://auth.test', 'checkout_url' => 'https://pay.test',
            'app_name' => 'a', 'client_id' => 'b', 'client_secret' => 'c', 'webhook_secret' => 'd',
        ]]);
        Http::fake(['auth.test/*' => Http::response(['data' => ['accessToken' => 't']]), 'pay.test/*' => Http::response([])]);

        app(PaymentService::class)->initiate('0754000000', $this->plan());

        Http::assertSent(fn ($r) => str_contains($r->url(), 'checkout') && $r['provider'] === 'Mpesa');
    }

    public function test_portal_shows_swahili_validation_and_site_logo(): void
    {
        $tenant = \App\Models\Tenant::create(['name' => 'Cafe WiFi', 'slug' => 'cafe', 'is_platform' => true]);
        \App\Models\Tenant::setCurrent($tenant);
        $site = Site::create([
            'name' => 'Cafe', 'radius_nas_ip' => '10.0.0.1', 'shared_secret' => 'x',
            'device_vendor' => 'mikrotik', 'logo_path' => 'logos/cafe.png', 'brand_color' => '#123456',
        ]);
        $plan = $this->plan();
        \App\Models\Tenant::setCurrent(null);

        Livewire::test(CaptivePortal::class, ['site' => '10.0.0.1'])
            ->assertSee('/storage/logos/cafe.png')
            ->assertSee('#123456')
            ->call('selectPlan', $plan->id)
            ->set('phoneNumber', '123')
            ->call('submitPhone')
            ->assertSee('Weka namba sahihi');
    }
}
