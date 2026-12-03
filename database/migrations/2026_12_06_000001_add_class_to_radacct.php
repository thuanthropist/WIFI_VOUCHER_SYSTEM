<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** FreeRADIUS 3.2 (Ubuntu 24.04) writes the Class attribute on every accounting packet. */
return new class extends Migration
{
    public $connection = 'radius';

    public function up(): void
    {
        if (Schema::connection($this->connection)->hasColumn('radacct', 'class')) {
            return; // added by hand on servers set up before this migration
        }

        Schema::connection($this->connection)->table('radacct', function (Blueprint $table) {
            $table->string('class', 64)->nullable()->after('framedinterfaceid');
        });
    }

    public function down(): void
    {
        Schema::connection($this->connection)->table('radacct', function (Blueprint $table) {
            $table->dropColumn('class');
        });
    }
};
