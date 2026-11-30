<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create the `teacher_evaluations` table.
 *
 * Stores performance reviews, coaching notes, reprimands, and commendations
 * issued by school leadership (e.g., principal or supervisor) for teachers,
 * including follow-up action plans and acknowledgment timestamps.
 */
return new class extends Migration
{
    /**
     * Run the migrations to create the `teacher_evaluations` table.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('teacher_evaluations', function (Blueprint $table) {
            // Primary key and public UUID identifier
            $table->id();
            $table->char('uuid', 36)->unique();

            // Tenant school reference (indexed for fast per-school queries)
            $table->unsignedBigInteger('school_id')->index();

            // Teacher being evaluated and the school user (Principal / Supervisor) who created the evaluation
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            $table->foreignId('evaluated_by')->constrained('users')->onDelete('cascade'); // Principal / Supervisor

            // Academic period context for the evaluation
            $table->string('academic_year', 20)->nullable(); // e.g., 2026/2027
            $table->string('semester', 20)->nullable(); // e.g., Odd / Even (Ganjil / Genap)

            // Classification and numeric rating of the evaluation
            $table->enum('evaluation_type', ['pembinaan', 'kinerja_buruk', 'teguran', 'evaluasi_rutin', 'apresiasi'])->default('evaluasi_rutin');
            $table->tinyInteger('rating')->nullable(); // Score from 1 - 5 or 1 - 100

            // Evaluation subject, detailed feedback, and required follow-up steps
            $table->string('title', 255); // Evaluation or coaching topic
            $table->text('notes'); // Evaluation notes, feedback, or improvement guidance
            $table->text('action_plan')->nullable(); // Follow-up action plan required from the teacher

            // Publication workflow status and timestamp when the teacher acknowledged reading it
            $table->enum('status', ['published', 'draft', 'acknowledged'])->default('published');
            $table->timestamp('acknowledged_at')->nullable(); // When the teacher read or acknowledged the evaluation
            $table->timestamps();

            // Cascade delete evaluations if the parent school is removed
            $table->foreign('school_id')->references('id')->on('schools')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations by dropping the `teacher_evaluations` table.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('teacher_evaluations');
    }
};
