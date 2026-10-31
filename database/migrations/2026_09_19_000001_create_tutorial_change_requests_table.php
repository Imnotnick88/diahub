<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The moderation queue behind the Admin Panel module (FR29/FR30). */
    public function up(): void
    {
        Schema::create('tutorial_change_requests', function (Blueprint $table) {
            $table->id();

            $table->enum('type', ['create', 'update', 'delete']);

            // Null for create requests and after an approved delete.
            $table->foreignId('tutorial_id')
                ->nullable()
                ->constrained('tutorials')
                ->nullOnDelete();

            $table->foreignId('requested_by')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->json('payload')->nullable();
            $table->text('reason')->nullable();

            $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('reviewed_at')->nullable();
            $table->text('review_note')->nullable();

            $table->timestamps();

            $table->index(['status', 'type']);
            $table->index('requested_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tutorial_change_requests');
    }
};
