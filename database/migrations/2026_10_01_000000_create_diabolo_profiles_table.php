<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The Diabololist directory (FR23 to FR26, FR30). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diabolo_profiles', function (Blueprint $table) {
            $table->id();

            // One profile per account; removing the account removes it.
            $table->foreignId('user_id')
                ->unique()
                ->constrained()
                ->cascadeOnDelete();

            $table->string('status', 20)->default('pending');

            /* -------- The listing itself (FR23) -------- */
            $table->string('display_name', 100);
            $table->string('headline', 150)->nullable();
            $table->string('skill_level', 20);
            $table->string('location', 100);
            $table->string('country', 100)->nullable();
            $table->unsignedSmallInteger('years_active')->nullable();
            $table->text('career_history');
            $table->text('achievements')->nullable();
            $table->boolean('available_for_events')->default(true);

            /* -------- Profile picture (FR24) -------- */
            $table->string('photo_path')->nullable();
            $table->string('photo_name')->nullable();

            /* -------- Contact details (FR23) -------- */
            $table->string('contact_email')->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('website_url')->nullable();
            $table->string('instagram_url')->nullable();
            $table->string('youtube_url')->nullable();

            /* -------- Moderation (FR30) -------- */
            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->string('review_note', 500)->nullable();

            $table->timestamps();

            // Indexes for the directory filters (FR26).
            $table->index('status');
            $table->index('skill_level');
            $table->index('location');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diabolo_profiles');
    }
};
