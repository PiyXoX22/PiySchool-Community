<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration to add `school_id` to all remaining module and core tables.
 *
 * Ensures complete multi-tenant data isolation across activity/audit logs,
 * academic records, archive/mail documents, and library tables by linking
 * each table to `schools.id`.
 */
return new class extends Migration {
    /**
     * List of database tables that need a `school_id` tenant foreign key.
     *
     * @var array<int, string>
     */
    private array $tables = [
        'activity_logs',
        'audit_logs',
        'assignments',
        'assignment_submissions',
        'attendances',
        'attendance_tokens',
        'curriculums',
        'grades',
        'grade_levels',
        'materials',
        'students',
        'subjects',
        'teachers',
        'archive_categories',
        'archive_documents',
        'incoming_mails',
        'outgoing_mails',
        'library_books',
        'library_categories',
        'library_borrowings',
    ];

    /**
     * Run the migrations to add `school_id` to each listed table.
     *
     * @return void
     */
    public function up(): void
    {
        // Loop through every target table and add `school_id` if missing.
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, 'school_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    // Nullable foreign key referencing `schools.id`; sets null if the school is deleted.
                    $table->foreignId('school_id')->nullable()->constrained('schools')->nullOnDelete();
                });
            }
        }
    }

    /**
     * Reverse the migrations by removing `school_id` from each listed table.
     *
     * @return void
     */
    public function down(): void
    {
        // Loop through every target table and cleanly drop the foreign key then the column.
        foreach ($this->tables as $tableName) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, 'school_id')) {
                Schema::table($tableName, function (Blueprint $table) {
                    $table->dropForeign(['school_id']);
                    $table->dropColumn('school_id');
                });
            }
        }
    }
};
