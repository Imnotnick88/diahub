<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Session bookings (FR12, FR13). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();

            $table->foreignId('availability_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();

            $table->string('status', 20)->default('pending');

            // Whichever of the two the student picked, within what the slot allows (FR12).
            $table->string('mode', 20);

            $table->string('message', 500)->nullable();

            /* -------- Holding the slot -------- */

            // The slot's id while live; null once declined or cancelled.
            $table->unsignedBigInteger('held_slot')->nullable()->unique();

            /* -------- The tutor's answer (FR13) -------- */

            $table->timestamp('reviewed_at')->nullable();
            $table->string('response_note', 500)->nullable();

            // When the student last looked at the outcome.
            $table->timestamp('student_seen_at')->nullable();

            $table->timestamps();

            $table->index(['tutor_id', 'status']);
            $table->index(['student_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
