<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to track onboarding tour completion on the `users` table.
 *
 * Adds a nullable `tour_completed_at` timestamp column so the UI knows whether
 * a user has already finished or dismissed the guided product walkthrough.
 */
return new class extends Migration
{
    /**
     * Run the migrations to add `tour_completed_at` to the `users` table.
     *
     * @return void
     */
    public function up(): void
    {
        // Skip cleanly if the users table does not exist
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Null indicates the user has not completed the onboarding tour yet
            if (!Schema::hasColumn('users', 'tour_completed_at')) {
                $table->timestamp('tour_completed_at')->nullable()->after('status');
            }
        });
    }

    /**
     * Reverse the migrations by removing `tour_completed_at` from the `users` table.
     *
     * @return void
     */
    public function down(): void
    {
        // Skip cleanly if the users table does not exist
        if (!Schema::hasTable('users')) {
            return;
        }

        Schema::table('users', function (Blueprint $table) {
            // Drop the column only if it currently exists
            if (Schema::hasColumn('users', 'tour_completed_at')) {
                $table->dropColumn('tour_completed_at');
            }
        });
    }
};
