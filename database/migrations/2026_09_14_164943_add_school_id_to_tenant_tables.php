<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add multi-tenant `school_id` isolation to the `classrooms` table.
 *
 * Links each classroom record to its owning school in the `schools` table
 * so classrooms from different schools remain cleanly separated.
 */
return new class extends Migration {
    /**
     * Run the migrations to add the `school_id` foreign key to `classrooms`.
     *
     * @return void
     */
    public function up(): void
    {
        // Only alter `classrooms` if it exists and does not already have `school_id`.
        if (Schema::hasTable('classrooms') && !Schema::hasColumn('classrooms', 'school_id')) {
            Schema::table('classrooms', function (Blueprint $table) {
                // Nullable foreign key referencing `schools.id`; sets null if the school is deleted.
                $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations by dropping the `school_id` foreign key and column.
     *
     * @return void
     */
    public function down(): void
    {
        // Safely drop the constraint and column only if both the table and column exist.
        if (Schema::hasTable('classrooms') && Schema::hasColumn('classrooms', 'school_id')) {
            Schema::table('classrooms', function (Blueprint $table) {
                $table->dropForeign(['school_id']);
                $table->dropColumn('school_id');
            });
        }
    }
};
