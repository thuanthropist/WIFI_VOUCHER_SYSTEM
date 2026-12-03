<?php

namespace Tests\Feature;

use App\Livewire\Portal\CaptivePortal;
use App\Models\Site;
use App\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** The auto-login form follows TP-Link's External Web Portal + RADIUS API (Omada document 13025). */
class OmadaPortalTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_form_posts_what_the_omada_controller_expects(): void
    {
        $tenant = Tenant::create(['name' => 'Cafe', 'slug' => 'cafe', 'paid_until' => now()->addMonth()]);
        Tenant::setCurrent($tenant);
        Site::create(['name' => 'Cafe', 'radius_nas_ip' => '31.97.183.69', 'shared_secret' => 's', 'device_vendor' => 'omada',
            'login_url' => 'https://omada.wifi.test:8843/portal/radius/browserauth']);
        Tenant::setCurrent(null);

        $query = 'site=31.97.183.69&target=31.97.183.69&targetPort=8843&clientMac=AA-BB-CC-DD-EE-FF&clientIp=10.0.0.9'
            .'&apMac=11-22-33-44-55-66&gatewayMac=77-88-99-AA-BB-CC&ssidName==Cafe%20WiFi&radioId=1&vid=0&originUrl=http%3A%2F%2Fexample.com';
        $this->get('/portal?'.$query)->assertOk();

        parse_str($query, $params);
        $html = Livewire::withQueryParams($params)->test(CaptivePortal::class, ['site' => '31.97.183.69'])
            ->set('voucherCode', 'K7M29QXA')->set('step', 'connecting')->html();

        $this->assertStringContainsString('action="https://omada.wifi.test:8843/portal/radius/browserauth"', $html);
        foreach (['clientMac' => 'AA-BB-CC-DD-EE-FF', 'apMac' => '11-22-33-44-55-66', 'ssidName' => 'Cafe WiFi', 'radioId' => '1', 'authType' => '2', 'username' => 'K7M29QXA'] as $field => $value) {
            $this->assertStringContainsString("name=\"{$field}\" value=\"{$value}\"", $html, $field);
        }
        $this->assertStringNotContainsString('name="gatewayMac"', $html); // never together with apMac
    }
}
