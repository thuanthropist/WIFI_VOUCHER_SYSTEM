<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->string('brand_color', 7)->nullable()->after('omada_auth_type');
            $table->string('welcome_message')->nullable()->after('brand_color');
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropColumn(['brand_color', 'welcome_message']);
        });
    }
};
