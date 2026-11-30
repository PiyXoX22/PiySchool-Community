<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add encrypted national identity (PII) columns and audit logging.
 *
 * Adds encrypted `nik` (National ID) and `no_kk` (Family Card number) text columns
 * alongside indexed 64-character blind-index hash columns (`nik_hash`, `no_kk_hash`)
 * on `students`, `teachers`, and `users` so sensitive numbers can be stored encrypted
 * while remaining searchable via deterministic hashes. Also creates the `pii_access_logs`
 * table to audit every access to sensitive personal data.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Adds encrypted identity columns and blind-index hashes to `students`, `teachers`,
     * and `users`, and creates the `pii_access_logs` audit table.
     *
     * @return void
     */
    public function up(): void
    {
        // Add encrypted NIK and Family Card (No. KK) columns plus searchable hashes to students.
        if (Schema::hasTable('students')) {
            Schema::table('students', function (Blueprint $table) {
                if (!Schema::hasColumn('students', 'nik')) {
                    // Encrypted NIK payload stored as TEXT because ciphertext is longer than 16 digits.
                    $table->text('nik')->nullable()->after('nis');
                    // SHA-256 blind index hash (64 hex chars) for exact-match lookups without decrypting.
                    $table->string('nik_hash', 64)->nullable()->index()->after('nik');
                }
                if (!Schema::hasColumn('students', 'no_kk')) {
                    // Encrypted Family Card (No. KK) payload.
                    $table->text('no_kk')->nullable()->after('nik_hash');
                    // Indexed SHA-256 hash of No. KK for fast equality searches.
                    $table->string('no_kk_hash', 64)->nullable()->index()->after('no_kk');
                }
            });
        }

        // Add encrypted NIK and blind-index hash columns to teachers.
        if (Schema::hasTable('teachers')) {
            Schema::table('teachers', function (Blueprint $table) {
                if (!Schema::hasColumn('teachers', 'nik')) {
                    // Encrypted NIK payload stored after the teacher's NIP column.
                    $table->text('nik')->nullable()->after('nip');
                    // Indexed SHA-256 blind index hash for teacher NIK lookups.
                    $table->string('nik_hash', 64)->nullable()->index()->after('nik');
                }
            });
        }

        // Add encrypted NIK and blind-index hash columns to users.
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (!Schema::hasColumn('users', 'nik')) {
                    // Encrypted NIK payload stored after the user's email column.
                    $table->text('nik')->nullable()->after('email');
                    // Indexed SHA-256 blind index hash for user NIK lookups.
                    $table->string('nik_hash', 64)->nullable()->index()->after('nik');
                }
            });
        }

        // Create an audit trail table recording who viewed or modified sensitive PII records.
        if (!Schema::hasTable('pii_access_logs')) {
            Schema::create('pii_access_logs', function (Blueprint $table) {
                $table->id();
                // Owning school; cascade delete cleans up logs if the school tenant is removed.
                $table->foreignId('school_id')->nullable()->constrained('schools')->onDelete('cascade');
                // Acting user who accessed PII; preserved as NULL if the user account is deleted.
                $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
                // Action performed (e.g., view, export, decrypt, update).
                $table->string('action', 50);
                // Polymorphic-style target model class or entity type name.
                $table->string('target_type', 100);
                // Primary key ID of the target record whose PII was accessed.
                $table->unsignedBigInteger('target_id');
                // Client IP address (45 chars supports both IPv4 and IPv6).
                $table->string('ip_address', 45)->nullable();
                // Browser or client User-Agent string for forensic context.
                $table->text('user_agent')->nullable();
                // Optional justification or context for accessing sensitive data.
                $table->text('reason')->nullable();
                $table->timestamps();

                // Composite indexes to speed up record audit history and per-school action reports.
                $table->index(['target_type', 'target_id']);
                $table->index(['school_id', 'action']);
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * Drops the `pii_access_logs` table and removes the encrypted identity
     * and hash columns from `users`, `teachers`, and `students`.
     *
     * @return void
     */
    public function down(): void
    {
        // Drop the PII audit log table first.
        Schema::dropIfExists('pii_access_logs');

        // Remove NIK and hash columns from users if present.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'nik')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['nik', 'nik_hash']);
            });
        }

        // Remove NIK and hash columns from teachers if present.
        if (Schema::hasTable('teachers') && Schema::hasColumn('teachers', 'nik')) {
            Schema::table('teachers', function (Blueprint $table) {
                $table->dropColumn(['nik', 'nik_hash']);
            });
        }

        // Remove NIK, No. KK, and their hash columns from students if present.
        if (Schema::hasTable('students') && Schema::hasColumn('students', 'nik')) {
            Schema::table('students', function (Blueprint $table) {
                $table->dropColumn(['nik', 'nik_hash', 'no_kk', 'no_kk_hash']);
            });
        }
    }
};
