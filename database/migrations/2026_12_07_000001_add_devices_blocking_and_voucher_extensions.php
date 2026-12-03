<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Every phone/laptop that opened a business's portal, voucher or not.
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->char('mac', 12); // upper-case hex, no separators
            $table->string('ip', 45)->nullable();
            $table->string('ap_mac', 17)->nullable();
            $table->string('ssid', 64)->nullable();
            $table->unsignedInteger('visits')->default(1);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->timestamps();
            $table->unique(['tenant_id', 'mac']);
        });

        // Read by FreeRADIUS (deploy/freeradius/wifi_block_mac) to refuse these devices at login.
        Schema::create('blocked_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->char('mac', 12);
            $table->string('note')->nullable();
            $table->foreignId('blocked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['tenant_id', 'mac']);
            $table->index('mac');
        });

        Schema::table('vouchers', function (Blueprint $table) {
            $table->unsignedInteger('extra_minutes')->default(0)->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('vouchers', fn (Blueprint $table) => $table->dropColumn('extra_minutes'));
        Schema::dropIfExists('blocked_devices');
        Schema::dropIfExists('devices');
    }
};
