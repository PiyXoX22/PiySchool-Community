<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous Migration: Create Classroom, Subject, and Curriculum Tables
 *
 * Creates core academic structure tables that build on the base tables:
 * - `classrooms`: Classes/rombel linked to a department and grade level, with soft deletes.
 * - `subjects`: Master list of taught school subjects with unique codes and soft deletes.
 * - `curriculums`: Curriculum definitions (e.g., Kurikulum Merdeka) with active/inactive status.
 */
return new class extends Migration {
    /**
     * Run the migrations to create classrooms, subjects, and curriculums tables.
     *
     * @return void
     */
    public function up(): void
    {
        // Create classrooms table referencing departments and grade_levels.
        Schema::create('classrooms', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('department_id')->constrained('departments')->onDelete('cascade');
            $table->foreignId('grade_level_id')->constrained('grade_levels')->onDelete('cascade');
            $table->string('name', 100);
            $table->timestamps();
            $table->softDeletes();
        });

        // Create subjects table storing unique subject codes, names, and soft delete support.
        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->timestamps();
            $table->softDeletes();
        });

        // Create curriculums table to track available and active curriculum frameworks.
        Schema::create('curriculums', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->enum('status', ['active', 'inactive'])->default('inactive');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations by dropping curriculums, subjects, and classrooms tables.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('curriculums');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('classrooms');
    }
};
