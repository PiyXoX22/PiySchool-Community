<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add headmaster identity and digital signature columns to the `schools` table.
 *
 * These columns allow each school profile to store the principal's (headmaster's) name,
 * employee identification number (NIP), and signature image path for official documents
 * such as report cards and certificates.
 */
return new class extends Migration {
    /**
     * Run the migrations.
     *
     * Adds `headmaster_name`, `headmaster_nip`, and `signature_path` columns
     * to the `schools` table so school reports can render official sign-offs.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Store the headmaster/principal's full name (nullable if not yet configured).
            $table->string('headmaster_name')->nullable();
            // Store the headmaster's official NIP / employee ID number.
            $table->string('headmaster_nip')->nullable();
            // Store the relative file path or URL to the headmaster's signature image.
            $table->text('signature_path')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     *
     * Removes the headmaster identity and signature columns from the `schools` table.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('schools', function (Blueprint $table) {
            // Drop the three headmaster-related columns added in up().
            $table->dropColumn(['headmaster_name', 'headmaster_nip', 'signature_path']);
        });
    }
};
