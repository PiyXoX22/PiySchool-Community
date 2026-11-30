<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add a government header title column to the `schools` table.
 *
 * Used on printed letterheads, academic transcripts, and official school exports
 * to display the supervising government body or foundation name above the school name.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Adds the nullable `government_header` column to the `schools` table
     * if it does not already exist.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Store the supervising institution/government header line (e.g., Dinas Pendidikan).
            if (!Schema::hasColumn('schools', 'government_header')) {
                $table->string('government_header')->nullable();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * Drops the `government_header` column from the `schools` table if present.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Safely remove the column only if it exists.
            if (Schema::hasColumn('schools', 'government_header')) {
                $table->dropColumn('government_header');
            }
        });
    }
};
