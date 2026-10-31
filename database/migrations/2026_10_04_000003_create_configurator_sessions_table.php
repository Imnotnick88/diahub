<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Saved configurator designs (FR20 to FR22, and FR17 to FR19). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('configurator_sessions', function (Blueprint $table) {
            $table->id();

            // Deleting an account deletes the designs saved under it.
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            // The address a design is shared by.
            $table->string('token', 32)->unique();

            $table->string('name', 80);

            /* -------- The design (FR21) -------- */

            // The brand key as the catalogue spells it, for example "diabolo-design".
            $table->string('brand', 40);

            // Stored as "#RRGGBB".
            $table->string('cup_hex', 7);
            $table->string('axle_hex', 7);
            $table->string('string_hex', 7);

            /* -------- Where it came from (FR17, FR18) -------- */

            // Set only for Gemini recommendations: the request, purpose and reason.
            $table->string('ai_wanted', 200)->nullable();
            $table->string('ai_purpose', 40)->nullable();
            $table->string('ai_reason', 400)->nullable();

            $table->timestamps();

            // The owner's own list, newest first.
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('configurator_sessions');
    }
};
