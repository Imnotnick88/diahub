<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// A student's rating of a finished lesson, one per booking.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tutor_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('tutor_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating');
            $table->string('comment', 500)->nullable();

            // Anonymous reviews hide the student's name from everyone except administrators.
            $table->boolean('is_anonymous')->default(false);
            $table->timestamps();

            $table->index(['tutor_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutor_reviews');
    }
};
