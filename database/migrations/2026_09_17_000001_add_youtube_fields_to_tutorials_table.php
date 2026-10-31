<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Records where an imported tutorial came from. */
    public function up(): void
    {
        Schema::table('tutorials', function (Blueprint $table) {
            $table->string('youtube_video_id')->nullable()->unique()->after('video_url');
            $table->string('youtube_playlist_id')->nullable()->after('youtube_video_id');
            $table->string('playlist_title')->nullable()->after('youtube_playlist_id');
            $table->string('source_channel')->nullable()->after('playlist_title');
            $table->string('source_channel_url')->nullable()->after('source_channel');
            $table->timestamp('published_at')->nullable()->after('source_channel_url');

            $table->index('youtube_playlist_id');
        });
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::table('tutorials', function (Blueprint $table) {
            $table->dropIndex(['youtube_playlist_id']);
            $table->dropUnique(['youtube_video_id']);
            $table->dropColumn([
                'youtube_video_id',
                'youtube_playlist_id',
                'playlist_title',
                'source_channel',
                'source_channel_url',
                'published_at',
            ]);
        });
    }
};
