<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add cryptographic hash-chaining columns to `security_audit_logs`.
 *
 * By storing `prev_hash` (the hash of the preceding log row) and `entry_hash`
 * (a SHA-256 hash of the current row combined with `prev_hash`), the audit log
 * forms a tamper-evident chain where retroactive edits or deletions can be detected.
 */
return new class extends Migration
{
    /**
     * Run the migrations to add `prev_hash` and `entry_hash` to `security_audit_logs`.
     *
     * @return void
     */
    public function up(): void
    {
        // Only alter the table if it already exists
        if (Schema::hasTable('security_audit_logs')) {
            Schema::table('security_audit_logs', function (Blueprint $table) {
                // SHA-256 hex digest (64 chars) of the previous audit entry in the chain
                if (!Schema::hasColumn('security_audit_logs', 'prev_hash')) {
                    $table->string('prev_hash', 64)->nullable();
                }
                // SHA-256 hex digest (64 chars) of this entry, indexed for chain verification lookups
                if (!Schema::hasColumn('security_audit_logs', 'entry_hash')) {
                    $table->string('entry_hash', 64)->nullable()->index();
                }
            });
        }
    }

    /**
     * Reverse the migrations by dropping `entry_hash` and `prev_hash` from `security_audit_logs`.
     *
     * @return void
     */
    public function down(): void
    {
        // Drop each hash-chain column safely if the table and column exist
        if (Schema::hasTable('security_audit_logs')) {
            Schema::table('security_audit_logs', function (Blueprint $table) {
                foreach (['entry_hash', 'prev_hash'] as $col) {
                    if (Schema::hasColumn('security_audit_logs', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
