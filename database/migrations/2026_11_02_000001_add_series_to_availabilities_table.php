<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Groups the slots a tutor opened together as a weekly repeat. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('availabilities', function (Blueprint $table) {
            $table->string('series', 36)->nullable()->after('note');
            $table->index(['tutor_profile_id', 'series']);
        });
    }

    public function down(): void
    {
        Schema::table('availabilities', function (Blueprint $table) {
            $table->dropIndex(['tutor_profile_id', 'series']);
            $table->dropColumn('series');
        });
    }
};
