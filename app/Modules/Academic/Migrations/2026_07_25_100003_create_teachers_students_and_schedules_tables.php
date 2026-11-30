<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous Migration: Create Teachers, Students, and Schedules Tables
 *
 * Creates the primary actor and timetabling tables for the Academic module:
 * - `teachers`: Teacher profiles linked to user accounts, storing NIP, gender, and contact info.
 * - `students`: Student profiles linked to user accounts and classrooms, storing NISN, NIS, birth info, and audit columns.
 * - `schedules`: Lesson timetable slots binding academic year, semester, classroom, subject, teacher, day, and time range.
 */
return new class extends Migration {
    /**
     * Run the migrations to create teachers, students, and schedules tables.
     *
     * @return void
     */
    public function up(): void
    {
        // Create teachers table linked to users with optional unique NIP and soft deletes.
        Schema::create('teachers', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('nip', 50)->nullable()->unique();
            $table->enum('gender', ['male', 'female']);
            $table->string('phone', 20)->nullable();
            $table->text('address')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->timestamps();
            $table->softDeletes();
        });

        // Create students table linked to users and optionally classrooms, with audit user tracking.
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            // Set classroom_id to null if the classroom is permanently deleted instead of deleting the student.
            $table->foreignId('classroom_id')->nullable()->constrained('classrooms')->onDelete('set null');
            $table->string('nisn', 20)->nullable()->unique();
            $table->string('nis', 20)->nullable()->unique();
            $table->enum('gender', ['male', 'female']);
            $table->string('birth_place', 100)->nullable();
            $table->date('birth_date')->nullable();
            $table->enum('status', ['active', 'inactive', 'graduated', 'transferred'])->default('active');
            // Audit columns recording which user created, updated, or soft-deleted the student record.
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('deleted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();
        });

        // Create schedules table linking academic period, classroom, subject, teacher, and weekly time slot.
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade');
            $table->foreignId('semester_id')->constrained('semesters')->onDelete('cascade');
            $table->foreignId('classroom_id')->constrained('classrooms')->onDelete('cascade');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->enum('day', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']);
            $table->time('start_time');
            $table->time('end_time');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations by dropping schedules, students, and teachers tables in reverse dependency order.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('schedules');
        Schema::dropIfExists('students');
        Schema::dropIfExists('teachers');
    }
};
