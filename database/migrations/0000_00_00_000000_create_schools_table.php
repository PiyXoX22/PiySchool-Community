<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to create the `schools` master table.
 *
 * Each row represents a school tenant in PiySchool Community Edition,
 * storing its public identifier (UUID), unique school code, optional
 * subdomain, physical address, and operational status.
 */
return new class extends Migration {
    /**
     * Run the migrations to create the `schools` table.
     *
     * @return void
     */
    public function up(): void
    {
        // Guard against re-creating the table if it already exists.
        if (!Schema::hasTable('schools')) {
            Schema::create('schools', function (Blueprint $table) {
                $table->id();
                // Public 36-character UUID used for safe external references.
                $table->char('uuid', 36)->unique();
                // Unique short identifier for the school (e.g., NPSN or internal code).
                $table->string('code')->unique();
                $table->string('name');
                // Optional unique subdomain for tenant-based routing.
                $table->string('subdomain')->unique()->nullable();
                $table->text('address')->nullable();
                // Controls whether the school tenant can actively access the system.
                $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations by dropping the `schools` table.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::dropIfExists('schools');
    }
};
