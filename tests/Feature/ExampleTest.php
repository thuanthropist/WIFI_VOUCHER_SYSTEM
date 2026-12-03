<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_main_domain_home_is_the_public_page_with_live_prices(): void
    {
        SubscriptionPlan::create(['name' => 'Starter', 'price_per_site' => 15000, 'trial_days' => 7]);
        SubscriptionPlan::create(['name' => 'Hidden', 'price_per_site' => 1, 'is_active' => false]);

        $this->get('/')->assertOk()
            ->assertSee('Uza WiFi kwa vocha')
            ->assertSee('TZS 15,000')
            ->assertDontSee('Hidden')
            ->assertSee(route('signup'));
        $this->get('/portal')->assertOk()->assertDontSee('fonts.bunny.net');
    }

    public function test_home_language_switch_sticks(): void
    {
        $this->get('/?lang=en')->assertOk()->assertSee('Sell WiFi with vouchers.')->assertSee('lang="en"', false);
        $this->get('/')->assertSee('Sell WiFi with vouchers.'); // remembered for the visit
        $this->get('/?lang=sw')->assertSee('Uza WiFi kwa vocha.');
        $this->get('/?lang=fr')->assertSee('Uza WiFi kwa vocha.'); // unknown codes are ignored
    }

    public function test_business_address_home_goes_to_its_portal(): void
    {
        config(['app.tenant_domain' => 'wifi.test']);
        Tenant::create(['name' => 'Cafe', 'slug' => 'cafe']);

        $this->get('http://cafe.wifi.test/')->assertRedirect(route('portal.home'));
    }
}
