<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Database migration for core application settings, logging, and notifications.
 *
 * This migration creates four core infrastructure tables:
 * - `settings`: Key-value store for global or system configuration options.
 * - `audit_logs`: Records model-level data mutations (old vs. new values).
 * - `activity_logs`: Records human-readable user actions and contextual metadata.
 * - `notifications`: Stores per-user in-app notifications and read timestamps.
 */
return new class extends Migration {
    /**
     * Run the migrations to create settings, audit/activity logs, and notifications tables.
     *
     * @return void
     */
    public function up(): void
    {
        // Create the `settings` key-value configuration table.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            // Unique setting identifier (e.g., "school_name", "academic_year").
            $table->string('key', 100)->unique();
            // Stored configuration value (nullable in case a setting is cleared).
            $table->text('value')->nullable();
            $table->timestamps();
        });

        // Create the `audit_logs` table for tracking detailed record changes (before/after state).
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            // Nullable user reference; keeps the audit record if the user account is later deleted.
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            // Action type such as "created", "updated", or "deleted".
            $table->string('event', 50);
            // Polymorphic target model class name (e.g., "App\Core\Models\User").
            $table->string('auditable_type', 255);
            // Primary key ID of the target record that was audited.
            $table->unsignedBigInteger('auditable_id');
            // JSON snapshot of attributes before the change (null for creations).
            $table->json('old_values')->nullable();
            // JSON snapshot of attributes after the change (null for deletions).
            $table->json('new_values')->nullable();
            // Client IP address (supports both IPv4 and IPv6 up to 45 chars).
            $table->string('ip_address', 45)->nullable();
            // Browser or HTTP client user-agent string for forensic context.
            $table->text('user_agent')->nullable();
            // Append-only timestamp automatically set when the log row is inserted.
            $table->timestamp('created_at')->useCurrent();
        });

        // Create the `activity_logs` table for general user activity feeds and history.
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            // Nullable user reference; retains activity history even if the user is deleted.
            $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
            // Human-readable summary of what happened (e.g., "Logged into the dashboard").
            $table->text('description');
            // Optional structured JSON payload with extra context about the action.
            $table->json('properties')->nullable();
            // Client IP address where the action originated.
            $table->string('ip_address', 45)->nullable();
            // Append-only timestamp automatically set at insert time.
            $table->timestamp('created_at')->useCurrent();
        });

        // Create the `notifications` table for user-facing alerts and inbox messages.
        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            // Publicly safe UUID identifier for referencing notifications in URLs or APIs.
            $table->char('uuid', 36)->unique();
            // Recipient user; notifications are removed automatically if the user is deleted.
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            // Short notification headline shown in notification lists.
            $table->string('title', 255);
            // Full notification body text.
            $table->text('message');
            // Timestamp indicating when the user read the notification (null = unread).
            $table->timestamp('read_at')->nullable();
            // Creation timestamp automatically populated on insert.
            $table->timestamp('created_at')->useCurrent();
        });
    }

    /**
     * Reverse the migrations by dropping notifications, logs, and settings tables.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('settings');
    }
};
