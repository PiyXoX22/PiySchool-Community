<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Anonymous Migration: Create Academic Phase 1 Tables
 *
 * Creates the Phase 1 academic operations and Learning Management System (LMS) tables:
 * - `attendances`: Polymorphic daily attendance records (usable for students, teachers, etc.).
 * - `grades`: Student academic grades per subject, academic year, and semester.
 * - `courses`: Course instances binding a subject, classroom, and assigned teacher.
 * - `materials`: Learning materials (text content or downloadable files) attached to a course.
 * - `assignments`: Coursework/homework tasks with due dates.
 * - `assignment_submissions`: Student submissions and grades for each assignment.
 */
return new class extends Migration {
    /**
     * Run the migrations to create Phase 1 attendance, grading, and LMS tables.
     *
     * @return void
     */
    public function up(): void
    {
        // Create polymorphic attendances table with indexes on date and attendable morph columns.
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            // Polymorphic relation columns (e.g., Student or Teacher model class + ID).
            $table->string('attendable_type');
            $table->unsignedBigInteger('attendable_id');
            $table->date('date');
            $table->enum('status', ['present', 'late', 'sick', 'permission', 'absent']);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            // Indexes to speed up date-range filters and polymorphic lookups.
            $table->index('date', 'idx_attendance_date');
            $table->index(['attendable_type', 'attendable_id'], 'idx_attendable');
        });

        // Create grades table storing knowledge, skill, and final scores with optional letter predicate.
        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('academic_year_id')->constrained('academic_years')->onDelete('cascade');
            $table->foreignId('semester_id')->constrained('semesters')->onDelete('cascade');
            $table->decimal('score_knowledge', 5, 2)->nullable();
            $table->decimal('score_skill', 5, 2)->nullable();
            $table->decimal('final_score', 5, 2);
            $table->string('predicate', 5)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            // Composite index for quickly looking up a student's grades in a subject.
            $table->index(['student_id', 'subject_id'], 'idx_grades_student_subject');
        });

        // Create courses table pairing a subject, classroom, and teaching instructor.
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('subject_id')->constrained('subjects')->onDelete('cascade');
            $table->foreignId('classroom_id')->constrained('classrooms')->onDelete('cascade');
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->timestamps();
        });

        // Create materials table storing lesson content or file attachments for a course.
        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->string('title');
            $table->longText('content')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        // Create assignments table for course tasks with a submission deadline.
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('due_date');
            $table->timestamps();
        });

        // Create assignment_submissions table tracking student uploads, timestamps, and grades.
        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_id')->constrained('assignments')->onDelete('cascade');
            $table->foreignId('student_id')->constrained('students')->onDelete('cascade');
            $table->string('file_path')->nullable();
            $table->dateTime('submitted_at');
            $table->decimal('grade', 5, 2)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations by dropping all Phase 1 academic tables in reverse dependency order.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('courses');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('attendances');
    }
};
