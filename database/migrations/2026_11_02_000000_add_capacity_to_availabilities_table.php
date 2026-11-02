<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets one slot take more than one student (a group lesson).
 *
 * A booking's held_slot becomes "slot id x 100 + place number", so the unique
 * index still stops two students taking the same place at the same moment.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('availabilities', function (Blueprint $table) {
            $table->unsignedSmallInteger('capacity')->default(1)->after('minutes');
        });

        // Every existing hold becomes place 1 of its slot.
        DB::table('bookings')
            ->whereNotNull('held_slot')
            ->update(['held_slot' => DB::raw('held_slot * 100 + 1')]);
    }

    public function down(): void
    {
        // Only place 1 fits the old one-student scheme; other holds are released.
        DB::table('bookings')
            ->whereNotNull('held_slot')
            ->whereRaw('MOD(held_slot, 100) <> 1')
            ->update(['held_slot' => null]);

        DB::table('bookings')
            ->whereNotNull('held_slot')
            ->update(['held_slot' => DB::raw('FLOOR(held_slot / 100)')]);

        Schema::table('availabilities', function (Blueprint $table) {
            $table->dropColumn('capacity');
        });
    }
};
