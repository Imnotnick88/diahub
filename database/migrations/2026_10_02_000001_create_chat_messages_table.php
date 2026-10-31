<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The individual turns of a conversation (FR16). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('conversation_id')
                ->constrained('chat_conversations')
                ->cascadeOnDelete();

            // 'user' or 'assistant'.
            $table->string('role', 16);

            $table->text('content');

            // Real reply time, so NFR02 can be measured.
            $table->unsignedInteger('latency_ms')->nullable();

            // Model that produced the answer.
            $table->string('model', 60)->nullable();

            $table->timestamps();

            $table->index(['conversation_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
    }
};
