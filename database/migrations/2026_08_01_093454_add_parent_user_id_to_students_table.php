<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to link student records to a parent/guardian user account.
 *
 * Adds a nullable `parent_user_id` column on the `students` table that
 * references `users.id`, allowing parents to view their child's academic data.
 */
return new class extends Migration {
    /**
     * Run the migrations to add `parent_user_id` and its foreign key to `students`.
     *
     * @return void
     */
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Place parent_user_id right after user_id; nullable so existing records stay valid.
            $table->unsignedBigInteger('parent_user_id')->nullable()->after('user_id');
            // Clear the reference (set null) rather than deleting the student if a parent user is deleted.
            $table->foreign('parent_user_id')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations by removing the foreign key and `parent_user_id` column.
     *
     * @return void
     */
    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            // Always drop the foreign key constraint before dropping the column.
            $table->dropForeign(['parent_user_id']);
            $table->dropColumn('parent_user_id');
        });
    }
};
