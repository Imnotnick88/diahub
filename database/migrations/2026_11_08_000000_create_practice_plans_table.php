<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Saved four-week Personal Practice Plans (Tutorial Hub, AI and Dashboard). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('practice_plans', function (Blueprint $table) {
            $table->id();

            // Deleting an account deletes the plans saved under it.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('title', 120);

            /* -------- What the person asked for -------- */

            $table->enum('level', ['beginner', 'intermediate', 'advanced']);
            $table->string('goal', 150);
            $table->unsignedSmallInteger('minutes_per_week');

            /* -------- The plan -------- */

            // A short overview of the four weeks.
            $table->text('summary')->nullable();

            // Four weeks, each with a focus and its sessions. Every session points at
            // a tutorial in the library by id, with a copy of its title in case the
            // tutorial is later removed.
            $table->json('weeks');

            // The keys of the sessions the person has ticked off, such as "w1-2".
            $table->json('completed')->nullable();

            /* -------- Where it came from -------- */

            // "gemini" or "fallback" (DiaHub's own rules), and the model that answered.
            $table->string('source', 20);
            $table->string('model', 60)->nullable();

            $table->timestamps();

            // The owner's own list, newest first.
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('practice_plans');
    }
};
