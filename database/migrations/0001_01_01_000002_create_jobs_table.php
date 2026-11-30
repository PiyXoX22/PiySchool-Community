<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create Laravel's database queue and job tracking tables.
 *
 * Sets up three tables for asynchronous background processing:
 * - `jobs`: holds pending and reserved queued jobs.
 * - `job_batches`: tracks progress and failure counts for grouped job batches.
 * - `failed_jobs`: archives jobs that threw uncaught exceptions after retries.
 */
return new class extends Migration
{
    /**
     * Run the migrations to create `jobs`, `job_batches`, and `failed_jobs`.
     *
     * @return void
     */
    public function up(): void
    {
        // Create the queue table storing serialized background jobs.
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedTinyInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        // Create the batch metadata table for tracking multi-job batches.
        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        // Create the table that logs failed jobs and their stack traces for inspection.
        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->text('connection');
            $table->text('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations by dropping all queue-related tables.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }
};
