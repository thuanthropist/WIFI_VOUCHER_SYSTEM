<?php

namespace Database\Seeders;

use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

/**
 * Sample packages for the platform's own business, so main.<domain>/portal shows a
 * working shop to visitors. Production-safe: no logins, no routers, and running it
 * again changes nothing. Run with: php artisan db:seed --class=DemoPlansSeeder --force
 */
class DemoPlansSeeder extends Seeder
{
    public const PLANS = [
        ['name' => '1 Hour', 'price' => 500, 'duration_minutes' => 60, 'speed_limit_mbps' => 5, 'description' => 'Quick browsing access.'],
        ['name' => '3 Hours', 'price' => 1000, 'duration_minutes' => 180, 'speed_limit_mbps' => 10, 'description' => 'Great for a work session.'],
        ['name' => '24 Hours', 'price' => 2500, 'duration_minutes' => 1440, 'speed_limit_mbps' => 15, 'description' => 'Full day of unlimited access.'],
        ['name' => '7 Days', 'price' => 10000, 'duration_minutes' => 10080, 'speed_limit_mbps' => 20, 'description' => 'Weekly pass, best value.'],
        ['name' => '2 GB', 'price' => 2000, 'duration_minutes' => 10080, 'speed_limit_mbps' => 20, 'data_limit_mb' => 2048, 'description' => '2 GB to use within 7 days.'],
    ];

    public function run(): void
    {
        $tenant = Tenant::where('is_platform', true)->first()
            ?? Tenant::firstOrCreate(['slug' => 'main'], ['name' => config('app.name'), 'is_platform' => true]);

        $previous = Tenant::current();
        Tenant::setCurrent($tenant);

        foreach (self::PLANS as $plan) {
            Plan::firstOrCreate(['name' => $plan['name']], $plan + ['currency' => 'TZS', 'is_active' => true]);
        }

        Tenant::setCurrent($previous);
        $this->command?->info("Sample packages ready for {$tenant->name} ({$tenant->slug}).");
    }
}
