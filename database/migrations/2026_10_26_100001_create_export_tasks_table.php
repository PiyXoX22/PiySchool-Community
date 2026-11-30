<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create the `export_tasks` table.
 *
 * Tracks asynchronous document/report export jobs (such as universal PDF exports)
 * so background queue workers can update progress, output file paths, and any
 * failure details for the requesting user and school.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the `export_tasks` table to store queued export job metadata,
     * ownership references, output file locations, and processing statuses.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::create('export_tasks', function (Blueprint $table) {
            // Auto-incrementing primary key.
            $table->id();
            // Publicly safe unique identifier used to poll or download the export task.
            $table->uuid('uuid')->unique();
            // ID of the user who initiated the export (indexed for fast user history queries).
            $table->unsignedBigInteger('user_id')->nullable()->index();
            // ID of the school associated with the export (indexed for tenant filtering).
            $table->unsignedBigInteger('school_id')->nullable()->index();
            // Export format/handler type (defaults to universal PDF generation).
            $table->string('type')->default('pdf_universal');
            // Target Eloquent model or module name being exported.
            $table->string('model_name')->nullable();
            // Human-readable title shown in the export queue/history UI.
            $table->string('title')->nullable();
            // Storage path where the generated export file is saved.
            $table->string('file_path')->nullable();
            // Original or download filename presented to the user.
            $table->string('file_name')->nullable();
            // Lifecycle state of the background export job.
            $table->enum('status', ['pending', 'processing', 'completed', 'failed'])->default('pending');
            // Diagnostic error message recorded if the export job fails.
            $table->text('error_message')->nullable();
            // Created and updated timestamps.
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Drops the `export_tasks` table if it exists.
     *
     * @return void
     */
    public function down(): void
    {
        // Remove the export_tasks table completely on rollback.
        Schema::dropIfExists('export_tasks');
    }
};
