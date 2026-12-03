<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\DemoPlansSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoPlansSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_fills_only_the_platform_portal_and_is_safe_to_rerun(): void
    {
        config(['app.tenant_domain' => 'wifi.test']);
        $main = Tenant::create(['name' => 'HQ', 'slug' => 'main', 'is_platform' => true]);
        $cafe = Tenant::create(['name' => 'Cafe', 'slug' => 'cafe']);
        Tenant::setCurrent($cafe);
        Plan::create(['name' => '1 Hour', 'price' => 700, 'duration_minutes' => 60]);
        Tenant::setCurrent(null);

        $this->seed(DemoPlansSeeder::class);
        $this->seed(DemoPlansSeeder::class);

        $count = count(DemoPlansSeeder::PLANS);
        $this->assertSame($count, Plan::where('tenant_id', $main->id)->count());
        $this->assertSame(700, (int) Plan::where('tenant_id', $cafe->id)->sole()->price); // owner's own plan untouched
        $this->assertSame(0, User::count()); // no logins created
        $this->get('http://main.wifi.test/portal')->assertOk()->assertSee('24 Hours')->assertSee('2 GB');
    }
}
