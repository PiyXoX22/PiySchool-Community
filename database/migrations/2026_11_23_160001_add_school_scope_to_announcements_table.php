<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add multi-tenant scoping and audience targeting to `announcements`.
 *
 * Allows announcements to belong to a specific school (`school_id`), target a
 * specific user group (`target_audience`, such as `all`, `teachers`, or `students`),
 * and record which user authored the announcement (`created_by`).
 */
return new class extends Migration
{
    /**
     * Run the migrations to add `school_id`, `target_audience`, and `created_by` columns.
     *
     * @return void
     */
    public function up(): void
    {
        // Skip cleanly if the announcements table has not been created yet
        if (!Schema::hasTable('announcements')) {
            return;
        }

        Schema::table('announcements', function (Blueprint $table) {
            // Nullable school ID (null represents a global platform-wide announcement)
            if (!Schema::hasColumn('announcements', 'school_id')) {
                $table->unsignedBigInteger('school_id')->nullable()->index()->after('id');
            }
            // Audience filter determining which roles/users can see the announcement
            if (!Schema::hasColumn('announcements', 'target_audience')) {
                $table->string('target_audience', 30)->default('all')->after('content');
            }
            // ID of the user who created or published the announcement
            if (!Schema::hasColumn('announcements', 'created_by')) {
                $table->unsignedBigInteger('created_by')->nullable()->after('is_active');
            }
        });
    }

    /**
     * Reverse the migrations by dropping `created_by`, `target_audience`, and `school_id`.
     *
     * @return void
     */
    public function down(): void
    {
        // Skip cleanly if the announcements table does not exist
        if (!Schema::hasTable('announcements')) {
            return;
        }

        Schema::table('announcements', function (Blueprint $table) {
            // Remove each added column only if it exists
            foreach (['created_by', 'target_audience', 'school_id'] as $col) {
                if (Schema::hasColumn('announcements', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
