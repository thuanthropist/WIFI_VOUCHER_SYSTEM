<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Billing like a real SaaS: subscription plans (price per site, site limit,
 * trial) set by the super admin, and invoices that stay open until paid by
 * mobile money or marked paid by hand, or are voided.
 * Invoice statuses become: open | paid | void.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->unsignedInteger('price_per_site'); // TZS per active site per month
            $table->unsignedInteger('max_sites')->nullable(); // null = unlimited
            $table->unsignedSmallInteger('trial_days')->default(14);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $standard = DB::table('subscription_plans')->insertGetId([
            'name' => 'Standard',
            'price_per_site' => (int) config('services.subscription.price_per_site', 10000),
            'trial_days' => (int) config('services.subscription.trial_days', 14),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Schema::table('tenants', function (Blueprint $table) {
            $table->foreignId('subscription_plan_id')->nullable()->after('paid_until')->constrained()->nullOnDelete();
        });
        DB::table('tenants')->where('is_platform', false)->update(['subscription_plan_id' => $standard]);

        Schema::table('tenant_invoices', function (Blueprint $table) {
            $table->foreignId('subscription_plan_id')->nullable()->after('tenant_id')->constrained()->nullOnDelete();
            $table->string('phone_number')->nullable()->change();
            $table->string('gateway')->nullable()->change();
            $table->string('gateway_reference')->nullable()->change();
            $table->string('paid_via', 20)->nullable()->after('paid_at'); // mobile_money | manual
            $table->string('note')->nullable()->after('paid_via');
            $table->timestamp('due_at')->nullable()->after('note');
            $table->timestamp('reminded_at')->nullable()->after('due_at');
        });

        DB::table('tenant_invoices')->where('status', 'confirmed')->update(['status' => 'paid', 'paid_via' => 'mobile_money']);
        DB::table('tenant_invoices')->where('status', 'pending')->update(['status' => 'open']);
        DB::table('tenant_invoices')->where('status', 'failed')->update(['status' => 'void', 'note' => 'Payment prompt failed']);
    }

    public function down(): void
    {
        DB::table('tenant_invoices')->where('status', 'paid')->update(['status' => 'confirmed']);
        DB::table('tenant_invoices')->where('status', 'open')->update(['status' => 'pending']);
        DB::table('tenant_invoices')->where('status', 'void')->update(['status' => 'failed']);

        Schema::table('tenant_invoices', function (Blueprint $table) {
            $table->dropConstrainedForeignId('subscription_plan_id');
            $table->dropColumn(['paid_via', 'note', 'due_at', 'reminded_at']);
        });

        Schema::table('tenants', fn (Blueprint $table) => $table->dropConstrainedForeignId('subscription_plan_id'));
        Schema::dropIfExists('subscription_plans');
    }
};
