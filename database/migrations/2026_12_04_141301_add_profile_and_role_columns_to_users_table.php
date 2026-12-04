<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 40)->nullable()->unique()->after('name');
            $table->string('role', 20)->default('member')->index()->after('password');
            $table->string('locale', 5)->nullable()->after('role');
            $table->text('bio')->nullable()->after('locale');
            $table->string('avatar_path')->nullable()->after('bio');
            $table->timestamp('banned_at')->nullable()->after('avatar_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropIndex(['role']);
            $table->dropColumn(['username', 'role', 'locale', 'bio', 'avatar_path', 'banned_at']);
        });
    }
};
