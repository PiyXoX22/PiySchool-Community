<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add multi-tenant school scoping to the `roles` table.
 *
 * By adding a nullable `school_id` foreign key, roles can be assigned to a
 * specific school tenant while still allowing global/system-wide roles
 * (where `school_id` is null).
 */
return new class extends Migration {
    /**
     * Run the migrations to add the `school_id` column to the `roles` table.
     *
     * @return void
     */
    public function up(): void
    {
        // Guard against missing table or duplicate column if the migration is re-run
        if (Schema::hasTable('roles') && !Schema::hasColumn('roles', 'school_id')) {
            Schema::table('roles', function (Blueprint $table) {
                // Nullable foreign key pointing to `schools.id`; sets to NULL if the school is deleted
                $table->foreignId('school_id')->nullable()->after('uuid')->constrained('schools')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations by removing the `school_id` foreign key and column.
     *
     * @return void
     */
    public function down(): void
    {
        // Only drop the foreign key and column if both the table and column currently exist
        if (Schema::hasTable('roles') && Schema::hasColumn('roles', 'school_id')) {
            Schema::table('roles', function (Blueprint $table) {
                // Drop the foreign key constraint before dropping the column itself
                $table->dropForeign(['school_id']);
                $table->dropColumn('school_id');
            });
        }
    }
};
