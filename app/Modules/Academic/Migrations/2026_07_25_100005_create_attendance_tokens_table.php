<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration: Create the `attendance_tokens` table.
 *
 * Stores short, unique check-in tokens generated for specific courses and dates
 * so students can verify their attendance during class sessions.
 */
return new class extends Migration {
    /**
     * Run the database migration to create the `attendance_tokens` table.
     *
     * @return void
     */
    public function up(): void
    {
        // Define the schema for course attendance verification tokens.
        Schema::create('attendance_tokens', function (Blueprint $table) {
            // Auto-incrementing primary key.
            $table->id();

            // Publicly safe UUID identifier used in URLs or API responses.
            $table->char('uuid', 36)->unique();

            // Reference to the course that owns this attendance token.
            $table->unsignedBigInteger('course_id');

            // Calendar date on which this token is valid.
            $table->date('date');

            // Short unique code (up to 10 chars) that students enter to check in.
            $table->string('token', 10)->unique();

            // Indicates whether the token can still be used for attendance check-in.
            $table->boolean('is_active')->default(true);

            // Standard `created_at` and `updated_at` timestamps.
            $table->timestamps();

            // Cascade delete tokens when their parent course is deleted.
            $table->foreign('course_id')->references('id')->on('courses')->onDelete('cascade');
        });
    }

    /**
     * Reverse the database migration by dropping the `attendance_tokens` table.
     *
     * @return void
     */
    public function down(): void
    {
        // Remove the table if the migration is rolled back.
        Schema::dropIfExists('attendance_tokens');
    }
};
