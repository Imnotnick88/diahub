<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tutor availability (FR11). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('availabilities', function (Blueprint $table) {
            $table->id();

            // Removing a tutor profile removes the slots it opened.
            $table->foreignId('tutor_profile_id')->constrained()->cascadeOnDelete();

            $table->dateTime('starts_at');
            $table->unsignedSmallInteger('minutes');

            // What this particular slot is offered as.
            $table->string('mode', 20);

            // Venue or meeting details, e.g. "Taman Desa community hall".
            $table->string('note', 160)->nullable();

            $table->timestamps();

            // The calendar reads one tutor's slots within one week.
            $table->index(['tutor_profile_id', 'starts_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('availabilities');
    }
};
