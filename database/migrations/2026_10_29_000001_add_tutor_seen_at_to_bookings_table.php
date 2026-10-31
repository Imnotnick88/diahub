<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// When the tutor last saw a booking the student called off, so the bell can tell them.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->timestamp('tutor_seen_at')->nullable()->after('student_seen_at');
        });

        // Cancellations from before this column existed are treated as already seen.
        DB::table('bookings')->where('status', 'cancelled')->update(['tutor_seen_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropColumn('tutor_seen_at');
        });
    }
};
