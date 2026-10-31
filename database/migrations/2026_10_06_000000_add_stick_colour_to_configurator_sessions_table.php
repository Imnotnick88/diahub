<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The handstick colour (FR21). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configurator_sessions', function (Blueprint $table) {
            // Defaults so older designs still open with sticks.
            $table->string('stick_hex', 7)->default('#1C1C1C')->after('string_hex');
        });
    }

    public function down(): void
    {
        Schema::table('configurator_sessions', function (Blueprint $table) {
            $table->dropColumn('stick_hex');
        });
    }
};
