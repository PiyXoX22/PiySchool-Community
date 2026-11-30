<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create enterprise governance structures.
 *
 * Sets up the `security_audit_logs` table to record security-sensitive actions,
 * authorization decisions, and actor metadata, and adds an `is_locked` flag to
 * `semesters` so closed academic semesters can be frozen against grade tampering.
 */
return new class extends Migration
{
    /**
     * Run the migrations to create `security_audit_logs` and add `is_locked` to `semesters`.
     *
     * @return void
     */
    public function up(): void
    {
        // Create the security audit log table if it does not already exist
        if (!Schema::hasTable('security_audit_logs')) {
            Schema::create('security_audit_logs', function (Blueprint $table) {
                // Primary key and unique UUID for external log correlation
                $table->id();
                $table->uuid('uuid')->unique();

                // Tenant and actor context (nullable for unauthenticated or system-level events)
                $table->unsignedBigInteger('school_id')->nullable()->index();
                $table->unsignedBigInteger('user_id')->nullable()->index();
                $table->string('user_role', 100)->nullable();

                // Event classification and severity level (e.g., info, warning, critical)
                $table->string('event_type', 80)->index();
                $table->string('severity', 20)->default('info')->index();

                // Target resource affected by the action (e.g., model class and ID)
                $table->string('resource_type', 150)->nullable();
                $table->string('resource_id', 64)->nullable();

                // Action name, access control outcome (allowed/denied), and optional explanation
                $table->string('action', 100)->index();
                $table->string('decision', 30)->default('allowed');
                $table->text('reason')->nullable();

                // Structured JSON payload and HTTP request fingerprint for forensics
                $table->json('metadata')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();

                // Immutable creation timestamp indexed for chronological audit queries
                $table->timestamp('created_at')->useCurrent()->index();
            });
        }

        // Add semester lock flag so finalized grading periods cannot be modified
        if (Schema::hasTable('semesters') && !Schema::hasColumn('semesters', 'is_locked')) {
            Schema::table('semesters', function (Blueprint $table) {
                $table->boolean('is_locked')->default(false)->after('status');
            });
        }
    }

    /**
     * Reverse the migrations by dropping `security_audit_logs` and removing `semesters.is_locked`.
     *
     * @return void
     */
    public function down(): void
    {
        // Remove the security audit log table
        Schema::dropIfExists('security_audit_logs');

        // Remove the lock column from semesters if present
        if (Schema::hasTable('semesters') && Schema::hasColumn('semesters', 'is_locked')) {
            Schema::table('semesters', function (Blueprint $table) {
                $table->dropColumn('is_locked');
            });
        }
    }
};
