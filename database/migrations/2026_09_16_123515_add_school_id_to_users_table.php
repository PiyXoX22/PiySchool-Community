<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add `school_id` to the `users` table.
 *
 * Associates user accounts with a specific school tenant in `schools`,
 * while keeping the column nullable so Super Admin or unassigned accounts
 * can exist without being bound to a single school.
 */
return new class extends Migration {
    /**
     * Run the migrations to add the `school_id` column and foreign key to `users`.
     *
     * @return void
     */
    public function up(): void
    {
        // Only alter `users` if the table exists and `school_id` is not yet present.
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'school_id')) {
            Schema::table('users', function (Blueprint $table) {
                // Place `school_id` right after `uuid` and set null if the referenced school is deleted.
                $table->foreignId('school_id')->nullable()->after('uuid')->constrained('schools')->nullOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations by removing `school_id` from the `users` table.
     *
     * @return void
     */
    public function down(): void
    {
        // Safely drop the foreign key constraint before dropping the `school_id` column.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'school_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropForeign(['school_id']);
                $table->dropColumn('school_id');
            });
        }
    }
};
