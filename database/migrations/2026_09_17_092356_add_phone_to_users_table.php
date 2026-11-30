<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add a `phone` column to the `users` table.
 *
 * Allows storing an optional contact phone number for user accounts right
 * after the `email` column.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Adds a nullable `phone` string column (max 20 characters) after `email`
     * on the `users` table if it does not already exist.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add the phone number column after email only if it is not already present.
            if (!Schema::hasColumn('users', 'phone')) {
                $table->string('phone', 20)->nullable()->after('email');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * Drops the `phone` column from the `users` table if it exists.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Safely remove the phone column during rollback.
            if (Schema::hasColumn('users', 'phone')) {
                $table->dropColumn('phone');
            }
        });
    }
};
