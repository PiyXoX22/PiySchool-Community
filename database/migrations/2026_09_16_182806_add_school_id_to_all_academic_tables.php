<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add a `school_id` foreign key to core academic tables.
 *
 * Enables multi-school (tenant) data isolation across academic years,
 * departments, semesters, courses, and schedules by linking each record
 * to its owning row in the `schools` table.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Iterates over the core academic tables and adds a nullable `school_id`
     * foreign key referencing `schools.id` (set to NULL if the school is deleted).
     *
     * @return void
     */
    public function up(): void
    {
        // List of academic tables that should be scoped to a specific school.
        $tables = ['academic_years', 'departments', 'semesters', 'courses', 'schedules'];

        foreach ($tables as $tableName) {
            // Only alter tables that exist and do not already have a `school_id` column.
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'school_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    // Add a nullable foreign key; nullOnDelete prevents cascading deletion of historical records.
                    $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
                });
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * Drops the `school_id` foreign key constraint and column from each
     * academic table that contains it.
     *
     * @return void
     */
    public function down(): void
    {
        // Same list of academic tables updated in up().
        $tables = ['academic_years', 'departments', 'semesters', 'courses', 'schedules'];

        foreach ($tables as $tableName) {
            // Drop the foreign key constraint first, then remove the `school_id` column.
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'school_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['school_id']);
                    $table->dropColumn('school_id');
                });
            }
        }
    }
};
