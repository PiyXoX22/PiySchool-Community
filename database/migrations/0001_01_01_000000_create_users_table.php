<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create core authentication and session tables.
 *
 * Sets up three foundational tables:
 * - `users`: stores user accounts, credentials, account status, soft deletes, and audit columns.
 * - `password_reset_tokens`: stores temporary tokens for password recovery emails.
 * - `sessions`: stores active HTTP session payloads when using the database session driver.
 */
return new class extends Migration {
    /**
     * Run the migrations to create `users`, `password_reset_tokens`, and `sessions`.
     *
     * @return void
     */
    public function up(): void
    {
        // Create the main users table with soft-delete and audit trail support.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->enum('status', ['active', 'inactive', 'blocked'])->default('active');
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();
            // Track which user IDs created, updated, or soft-deleted this account.
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->unsignedBigInteger('deleted_by')->nullable();
        });

        // Create the table for storing email-based password reset verification tokens.
        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // Create the database session storage table used by Laravel's session manager.
        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            // Supports both IPv4 and IPv6 addresses (up to 45 characters).
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations by dropping the authentication and session tables.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
