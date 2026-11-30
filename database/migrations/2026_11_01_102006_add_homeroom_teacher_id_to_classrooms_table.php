<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add a `homeroom_teacher_id` foreign key to the `classrooms` table.
 *
 * Links each classroom to an assigned homeroom teacher (wali kelas) in the
 * `teachers` table while allowing classrooms without an assigned teacher.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Adds the nullable `homeroom_teacher_id` column after `grade_level_id`
     * and attaches a foreign key referencing `teachers.id` with `nullOnDelete`.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            // Only add the column and foreign key if `homeroom_teacher_id` does not already exist.
            if (!Schema::hasColumn('classrooms', 'homeroom_teacher_id')) {
                $table->unsignedBigInteger('homeroom_teacher_id')->nullable()->after('grade_level_id');
                // Set homeroom_teacher_id to NULL if the referenced teacher record is deleted.
                $table->foreign('homeroom_teacher_id')->references('id')->on('teachers')->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * Drops the `homeroom_teacher_id` foreign key constraint and column from
     * the `classrooms` table if present.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('classrooms', function (Blueprint $table) {
            // Drop the foreign key constraint before dropping the column.
            if (Schema::hasColumn('classrooms', 'homeroom_teacher_id')) {
                $table->dropForeign(['homeroom_teacher_id']);
                $table->dropColumn('homeroom_teacher_id');
            }
        });
    }
};
