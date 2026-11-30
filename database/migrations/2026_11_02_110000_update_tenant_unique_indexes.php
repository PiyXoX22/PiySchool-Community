<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

/**
 * Migration to convert global unique indexes into tenant-scoped composite unique indexes.
 *
 * In a multi-tenant school system, two different schools should be allowed to use
 * the same academic year name (e.g., "2026/2027") or department/subject/curriculum code
 * (e.g., "RPL" or "MTK"). This migration first assigns any orphaned seed rows
 * (`school_id IS NULL`) to the primary school, then replaces single-column unique
 * constraints with `(school_id, ...)` composite unique constraints.
 */
return new class extends Migration {
    /**
     * Disable wrapping this migration in a single database transaction.
     *
     * DDL statements (like dropping/creating indexes) in MySQL cause implicit commits,
     * which can break transaction-wrapped migrations.
     *
     * @var bool
     */
    public $withinTransaction = false;

    /**
     * Check whether a given index exists on a database table across SQLite, PostgreSQL, and MySQL.
     *
     * @param  string  $table      The name of the database table to inspect.
     * @param  string  $indexName  The exact name of the index to look for.
     * @return bool                True if the index exists, false otherwise (or on error).
     */
    private function hasIndex($table, $indexName): bool
    {
        try {
            // Detect the active database driver so we can run the right metadata query
            $driver = DB::getDriverName();
            if ($driver === 'sqlite') {
                // SQLite stores index metadata via PRAGMA index_list
                $indexes = DB::select("PRAGMA index_list('{$table}')");
                return collect($indexes)->contains('name', $indexName);
            }
            if ($driver === 'pgsql') {
                // PostgreSQL exposes table indexes in the pg_indexes system view
                $indexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = ? AND indexname = ?", [$table, $indexName]);
                return count($indexes) > 0;
            }
            // Default to MySQL/MariaDB SHOW INDEX query
            return collect(DB::select("SHOW INDEX FROM `{$table}` WHERE Key_name = '{$indexName}'"))->isNotEmpty();
        } catch (\Throwable $e) {
            // Return false safely if the table does not exist or the driver query fails
            return false;
        }
    }

    /**
     * Run the migrations to backfill orphaned tenant rows and apply composite unique indexes.
     *
     * @return void
     */
    public function up(): void
    {
        // 1. Assign orphaned seed records (where school_id IS NULL) to primary school (ID 8 or first available school)
        $primarySchool = DB::table('schools')->where('id', 8)->first() ?? DB::table('schools')->first();
        $primarySchoolId = $primarySchool ? $primarySchool->id : 1;

        // Backfill all core academic tenant tables so no rows remain unassigned before enforcing composite uniqueness
        $tenantTables = ['academic_years', 'departments', 'subjects', 'curriculums', 'classrooms', 'semesters'];
        foreach ($tenantTables as $tbl) {
            if (Schema::hasTable($tbl) && Schema::hasColumn($tbl, 'school_id')) {
                DB::table($tbl)->whereNull('school_id')->update(['school_id' => $primarySchoolId]);
            }
        }

        // 2. Adjust unique indexes to be composite per tenant: (school_id, column)

        // academic_years: drop global name uniqueness, then add composite (school_id, name) uniqueness
        if (Schema::hasTable('academic_years')) {
            if ($this->hasIndex('academic_years', 'academic_years_name_unique')) {
                Schema::table('academic_years', function (Blueprint $table) {
                    $table->dropUnique('academic_years_name_unique');
                });
            }
            if (!$this->hasIndex('academic_years', 'academic_years_school_id_name_unique')) {
                Schema::table('academic_years', function (Blueprint $table) {
                    $table->unique(['school_id', 'name'], 'academic_years_school_id_name_unique');
                });
            }
        }

        // departments: drop global code uniqueness, then add composite (school_id, code) uniqueness
        if (Schema::hasTable('departments')) {
            if ($this->hasIndex('departments', 'departments_code_unique')) {
                Schema::table('departments', function (Blueprint $table) {
                    $table->dropUnique('departments_code_unique');
                });
            }
            if (!$this->hasIndex('departments', 'departments_school_id_code_unique')) {
                Schema::table('departments', function (Blueprint $table) {
                    $table->unique(['school_id', 'code'], 'departments_school_id_code_unique');
                });
            }
        }

        // subjects: drop global code uniqueness, then add composite (school_id, code) uniqueness
        if (Schema::hasTable('subjects')) {
            if ($this->hasIndex('subjects', 'subjects_code_unique')) {
                Schema::table('subjects', function (Blueprint $table) {
                    $table->dropUnique('subjects_code_unique');
                });
            }
            if (!$this->hasIndex('subjects', 'subjects_school_id_code_unique')) {
                Schema::table('subjects', function (Blueprint $table) {
                    $table->unique(['school_id', 'code'], 'subjects_school_id_code_unique');
                });
            }
        }

        // curriculums: drop global code uniqueness, then add composite (school_id, code) uniqueness
        if (Schema::hasTable('curriculums')) {
            if ($this->hasIndex('curriculums', 'curriculums_code_unique')) {
                Schema::table('curriculums', function (Blueprint $table) {
                    $table->dropUnique('curriculums_code_unique');
                });
            }
            if (!$this->hasIndex('curriculums', 'curriculums_school_id_code_unique')) {
                Schema::table('curriculums', function (Blueprint $table) {
                    $table->unique(['school_id', 'code'], 'curriculums_school_id_code_unique');
                });
            }
        }
    }

    /**
     * Reverse the migrations by restoring single-column unique indexes.
     *
     * @return void
     */
    public function down(): void
    {
        // Revert composite unique indexes back to single-column unique indexes if needed
        if (Schema::hasTable('academic_years')) {
            if ($this->hasIndex('academic_years', 'academic_years_school_id_name_unique')) {
                Schema::table('academic_years', function (Blueprint $table) {
                    $table->dropUnique('academic_years_school_id_name_unique');
                    $table->unique('name', 'academic_years_name_unique');
                });
            }
        }

        if (Schema::hasTable('departments')) {
            if ($this->hasIndex('departments', 'departments_school_id_code_unique')) {
                Schema::table('departments', function (Blueprint $table) {
                    $table->dropUnique('departments_school_id_code_unique');
                    $table->unique('code', 'departments_code_unique');
                });
            }
        }

        if (Schema::hasTable('subjects')) {
            if ($this->hasIndex('subjects', 'subjects_school_id_code_unique')) {
                Schema::table('subjects', function (Blueprint $table) {
                    $table->dropUnique('subjects_school_id_code_unique');
                    $table->unique('code', 'subjects_code_unique');
                });
            }
        }

        if (Schema::hasTable('curriculums')) {
            if ($this->hasIndex('curriculums', 'curriculums_school_id_code_unique')) {
                Schema::table('curriculums', function (Blueprint $table) {
                    $table->dropUnique('curriculums_school_id_code_unique');
                    $table->unique('code', 'curriculums_code_unique');
                });
            }
        }
    }
};
