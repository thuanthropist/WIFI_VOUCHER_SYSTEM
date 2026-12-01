<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Turns the single-owner system into a platform: each WiFi owner (tenant)
 * has their own sites, plans, vouchers, payments, staff and settings, takes
 * customer payments on their own gateway account, and pays the platform a
 * monthly fee per site. Existing data becomes the platform owner's tenant.
 */
return new class extends Migration
{
    protected array $owned = ['users', 'sites', 'plans', 'vouchers', 'payments', 'settings'];

    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('phone')->nullable();
            $table->string('status')->default('active'); // active | suspended
            $table->timestamp('paid_until')->nullable();
            $table->boolean('is_platform')->default(false); // platform owner: uses .env gateway, never billed
            $table->string('gateway')->nullable();
            $table->text('gateway_config')->nullable(); // encrypted JSON
            $table->timestamps();
        });

        Schema::create('tenant_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sites_count');
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('TZS');
            $table->string('phone_number');
            $table->string('gateway');
            $table->string('gateway_reference')->unique();
            $table->string('gateway_transaction_id')->nullable();
            $table->string('status')->default('pending'); // pending | confirmed | failed
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        foreach ($this->owned as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
            });
        }

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false)->after('role');
        });

        // Settings keys are now unique per tenant, not globally.
        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['key']);
            $table->unique(['tenant_id', 'key']);
        });

        $hasData = collect(['users', 'sites', 'plans'])->contains(fn ($t) => DB::table($t)->exists());

        if ($hasData) {
            $tenantId = DB::table('tenants')->insertGetId([
                'name' => config('app.name', 'Main'),
                'slug' => 'main',
                'status' => 'active',
                'is_platform' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($this->owned as $name) {
                DB::table($name)->update(['tenant_id' => $tenantId]);
            }

            $firstAdmin = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
            DB::table('users')->where('id', $firstAdmin)->update(['is_platform_admin' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropUnique(['tenant_id', 'key']);
            $table->unique('key');
        });

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_platform_admin'));

        foreach ($this->owned as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('tenant_id');
            });
        }

        Schema::dropIfExists('tenant_invoices');
        Schema::dropIfExists('tenants');
    }
};
