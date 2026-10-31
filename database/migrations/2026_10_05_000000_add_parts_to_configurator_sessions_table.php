<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The parts a diabolo is actually made of (FR21). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('configurator_sessions', function (Blueprint $table) {
            // Which model of that brand, as the catalogue spells it.
            $table->string('model', 40)->default('')->after('brand');

            // Stored as "#RRGGBB", like the three colours already here.
            $table->string('hub_hex', 7)->nullable()->after('axle_hex');
            $table->string('ring_hex', 7)->nullable()->after('hub_hex');
            $table->string('washer_hex', 7)->nullable()->after('ring_hex');
        });
    }

    public function down(): void
    {
        Schema::table('configurator_sessions', function (Blueprint $table) {
            $table->dropColumn(['model', 'hub_hex', 'ring_hex', 'washer_hex']);
        });
    }
};
