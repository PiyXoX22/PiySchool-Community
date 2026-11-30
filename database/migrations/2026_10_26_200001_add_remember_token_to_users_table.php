<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add Laravel's `remember_token` column to the `users` table.
 *
 * Supports persistent "Remember Me" authentication sessions when users
 * opt to stay signed in across browser restarts.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Adds the `remember_token` column after `status` on the `users` table
     * if it does not already exist.
     *
     * @return void
     */
    public function up(): void
    {
        // Check column existence first to make the migration safe on pre-configured tables.
        if (!Schema::hasColumn('users', 'remember_token')) {
            Schema::table('users', function (Blueprint $table) {
                // Create Laravel's standard nullable VARCHAR(100) remember_token column.
                $table->rememberToken()->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * Removes the `remember_token` column from the `users` table if present.
     *
     * @return void
     */
    public function down(): void
    {
        // Only drop the column when it exists to avoid errors during rollback.
        if (Schema::hasColumn('users', 'remember_token')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropRememberToken();
            });
        }
    }
};
