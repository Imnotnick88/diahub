<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Tutor profiles (FR10). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutor_profiles', function (Blueprint $table) {
            $table->id();

            // One profile per account (ERD: User 1 — 1 TutorProfile).
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            /* -------- Who the tutor is (FR10) -------- */

            // Display name, e.g. "Coach Priya".
            $table->string('display_name', 80);
            $table->string('headline', 120)->nullable();
            $table->text('bio');
            $table->string('skill_level', 20);
            $table->string('location', 80);

            $table->unsignedSmallInteger('years_teaching')->nullable();

            /* -------- How lessons are given (FR12) -------- */

            // A tutor must offer at least one of the two.
            $table->boolean('offers_online')->default(true);
            $table->boolean('offers_in_person')->default(false);

            // Indicative hourly rate in whole ringgit.
            $table->unsignedInteger('hourly_rate')->nullable();

            // Lets a tutor hide from the directory without losing data.
            $table->boolean('is_listed')->default(true);

            $table->timestamps();

            // Indexes for the directory filters (level and location).
            $table->index(['is_listed', 'skill_level']);
            $table->index(['is_listed', 'location']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_profiles');
    }
};
