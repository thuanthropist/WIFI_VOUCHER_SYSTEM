<?php

namespace Database\Seeders;

use App\Models\Site;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // The platform owner's own WiFi business: uses the .env gateway and is never billed.
        $tenant = Tenant::firstOrCreate(['slug' => 'main'], ['name' => config('app.name'), 'is_platform' => true]);
        Tenant::setCurrent($tenant);

        User::firstOrCreate(
            ['email' => 'admin@wifi-billing.local'],
            [
                'name' => 'Admin',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // Control center login at /super (separate from the business admin above).
        \App\Models\SuperAdmin::firstOrCreate(
            ['email' => 'super@wifi-billing.local'],
            ['name' => 'Platform Admin', 'password' => 'password']
        );

        $this->call(DemoPlansSeeder::class);

        $site = Site::firstOrCreate(
            ['radius_nas_ip' => '10.10.0.1'],
            [
                'name' => 'Demo Branch',
                'location' => 'Dar es Salaam',
                'shared_secret' => 'demo-shared-secret-change-me',
                'device_vendor' => 'mikrotik',
                'is_active' => true,
            ]
        );

        $site->syncRadiusNasEntry();
    }
}
