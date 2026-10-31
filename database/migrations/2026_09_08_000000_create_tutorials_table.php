<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Run the migrations. */
    public function up(): void
    {
        Schema::create('tutorials', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('skill_level', ['beginner', 'intermediate', 'advanced']);
            $table->string('video_url')->nullable();
            $table->string('duration')->nullable();
            $table->string('contributor_name')->nullable();
            $table->string('contributor_country')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();

            $table->index('skill_level');
            $table->index('contributor_name');
        });
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::dropIfExists('tutorials');
    }
};
