<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Uploaded photos are re-encoded asynchronously: until processed_at is set
     * the row points to the private original and is never shown publicly.
     */
    public function up(): void
    {
        Schema::table('recipe_images', function (Blueprint $table) {
            $table->json('variants')->nullable()->after('height');
            $table->timestamp('processed_at')->nullable()->after('source');
            $table->index(['recipe_id', 'processed_at']);
        });
    }

    public function down(): void
    {
        Schema::table('recipe_images', function (Blueprint $table) {
            $table->dropIndex(['recipe_id', 'processed_at']);
            $table->dropColumn(['variants', 'processed_at']);
        });
    }
};
