<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add a grade promotion status column to the `students` table.
 *
 * Tracks each student's end-of-year academic progression outcome (undecided,
 * promoted to the next grade, retained in the current grade, or graduated).
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Adds the `promotion_status` enum column to the `students` table if it does
     * not already exist, defaulting to `'Belum Ditentukan'` (Not Yet Determined).
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Store the student's promotion outcome using predefined Indonesian academic statuses.
            if (!Schema::hasColumn('students', 'promotion_status')) {
                $table->enum('promotion_status', ['Belum Ditentukan', 'Naik Kelas', 'Tinggal Kelas', 'Lulus'])
                    ->default('Belum Ditentukan');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * Removes the `promotion_status` column from the `students` table if present.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Safely drop the promotion status column during rollback.
            if (Schema::hasColumn('students', 'promotion_status')) {
                $table->dropColumn('promotion_status');
            }
        });
    }
};
