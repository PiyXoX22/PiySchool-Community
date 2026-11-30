<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create the `announcements` table.
 *
 * Stores school-wide or portal announcements with a title, body content,
 * and an active visibility toggle.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Creates the `announcements` table with primary key, title, content,
     * active flag, and standard timestamps.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            // Auto-incrementing primary key.
            $table->id();
            // Short headline for the announcement (up to 150 characters).
            $table->string('title', 150);
            // Full body text of the announcement.
            $table->text('content');
            // Flag controlling whether the announcement is currently visible to users.
            $table->boolean('is_active')->default(true);
            // Created and updated timestamps.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Drops the `announcements` table if it exists.
     *
     * @return void
     */
    public function down(): void
    {
        // Remove the announcements table completely on rollback.
        Schema::dropIfExists('announcements');
    }
};
