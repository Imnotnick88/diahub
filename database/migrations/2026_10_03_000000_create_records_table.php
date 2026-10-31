<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Community Records (FR27, FR28). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('records', function (Blueprint $table) {
            $table->id();

            // Removing an account removes the records logged under it.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('status', 20)->default('pending');

            /* -------- The record itself (FR27) -------- */

            // Trick name as typed, plus a folded key for grouping.
            $table->string('trick', 100);
            $table->string('trick_key', 100);

            $table->unsignedInteger('catches');
            $table->date('achieved_on');

            /* -------- The evidence (Section 4.3.10) -------- */

            $table->string('video_url', 255);
            $table->string('video_id', 20)->nullable();

            $table->string('note', 500)->nullable();

            /* -------- Moderation (Table 3.4) -------- */

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();

            $table->timestamps();

            // The leaderboard reads one board at a time, best first.
            $table->index(['trick_key', 'status', 'catches']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('records');
    }
};
