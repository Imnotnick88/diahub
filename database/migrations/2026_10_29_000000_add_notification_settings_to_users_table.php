<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Each person chooses how booking updates reach them, from My profile.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('notify_bell')->default(true)->after('photo_url');
            $table->boolean('notify_email')->default(true)->after('notify_bell');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['notify_bell', 'notify_email']);
        });
    }
};
