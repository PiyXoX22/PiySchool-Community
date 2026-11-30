<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add profile and contact detail columns to the `schools` table.
 *
 * Adds optional school branding and contact information (`logo`, `address`,
 * `postal_code`, `phone`, and `email`) with existence checks so the migration
 * safely handles tables where some columns may already exist.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Conditionally adds school logo and contact columns to the `schools` table
     * if they do not already exist.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Add the school logo path column if missing.
            if (!Schema::hasColumn('schools', 'logo')) {
                $table->string('logo')->nullable();
            }
            // Add the full street address column if missing.
            if (!Schema::hasColumn('schools', 'address')) {
                $table->text('address')->nullable();
            }
            // Add the postal/ZIP code column (max 10 characters) if missing.
            if (!Schema::hasColumn('schools', 'postal_code')) {
                $table->string('postal_code', 10)->nullable();
            }
            // Add the school telephone number column (max 20 characters) if missing.
            if (!Schema::hasColumn('schools', 'phone')) {
                $table->string('phone', 20)->nullable();
            }
            // Add the official school contact email column (max 150 characters) if missing.
            if (!Schema::hasColumn('schools', 'email')) {
                $table->string('email', 150)->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * Conditionally drops the school logo and contact columns from the `schools` table
     * if they exist.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Remove each profile/contact column only when it exists to avoid rollback errors.
            if (Schema::hasColumn('schools', 'logo')) {
                $table->dropColumn('logo');
            }
            if (Schema::hasColumn('schools', 'address')) {
                $table->dropColumn('address');
            }
            if (Schema::hasColumn('schools', 'postal_code')) {
                $table->dropColumn('postal_code');
            }
            if (Schema::hasColumn('schools', 'phone')) {
                $table->dropColumn('phone');
            }
            if (Schema::hasColumn('schools', 'email')) {
                $table->dropColumn('email');
            }
        });
    }
};
