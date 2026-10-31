<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Adapts Laravel's default users table for the User Management module. */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('firebase_uid')->nullable()->unique()->after('id');
            $table->enum('role', ['user', 'tutor', 'admin'])->default('user')->after('email');
            $table->string('photo_url')->nullable()->after('role');
            $table->string('password')->nullable()->change();
        });
    }

    /** Reverse the migrations. */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['firebase_uid']);
            $table->dropColumn(['firebase_uid', 'role', 'photo_url']);
        });
    }
};
