<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The platform owner becomes a separate account (own table, guard and login
 * at /super) instead of a flagged user inside a WiFi business. Current
 * platform admins are copied over with the same email and password.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('super_admins', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->rememberToken();
            $table->timestamp('last_login_at')->nullable();
            $table->timestamps();
        });

        Schema::create('super_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('super_admin_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('tenant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 64);
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['action', 'created_at']);
        });

        foreach (DB::table('users')->where('is_platform_admin', true)->get() as $user) {
            DB::table('super_admins')->insert([
                'name' => $user->name,
                'email' => $user->email,
                'password' => $user->password,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_platform_admin'));
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_platform_admin')->default(false)->after('role');
        });

        foreach (DB::table('super_admins')->pluck('email') as $email) {
            DB::table('users')->where('email', $email)->update(['is_platform_admin' => true]);
        }

        Schema::dropIfExists('super_audit_logs');
        Schema::dropIfExists('super_admins');
    }
};
