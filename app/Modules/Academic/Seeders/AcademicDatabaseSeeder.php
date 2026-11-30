<?php

namespace App\Modules\Academic\Seeders;

use Illuminate\Database\Seeder;
use App\Modules\Academic\Models\AcademicYear;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Models\Department;
use App\Modules\Academic\Models\GradeLevel;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\Curriculum;
use Illuminate\Support\Str;

/**
 * Database seeder for initial Academic module master data.
 *
 * Populates baseline academic years, semesters, vocational departments,
 * grade levels, classrooms, subjects, and curriculums using firstOrCreate()
 * so running the seeder multiple times remains idempotent (safe without duplicates).
 */
class AcademicDatabaseSeeder extends Seeder
{
    /**
     * Run the Academic module database seeds.
     *
     * @return void
     */
    public function run(): void
    {
        // 1. Seed Academic Years (one active current year and one inactive past year).
        $ayActive = AcademicYear::firstOrCreate(
            ['name' => '2025/2026'],
            ['uuid' => (string) Str::uuid(), 'status' => 'active']
        );

        $ayInactive = AcademicYear::firstOrCreate(
            ['name' => '2024/2025'],
            ['uuid' => (string) Str::uuid(), 'status' => 'inactive']
        );

        // 2. Seed Semesters for the Active Academic Year (Odd semester starts active, Even starts inactive).
        Semester::firstOrCreate(
            ['academic_year_id' => $ayActive->id, 'name' => 'Odd'],
            ['status' => 'active']
        );
        Semester::firstOrCreate(
            ['academic_year_id' => $ayActive->id, 'name' => 'Even'],
            ['status' => 'inactive']
        );

        // Seed Semesters for the Inactive Academic Year (both remain inactive).
        Semester::firstOrCreate(
            ['academic_year_id' => $ayInactive->id, 'name' => 'Odd'],
            ['status' => 'inactive']
        );
        Semester::firstOrCreate(
            ['academic_year_id' => $ayInactive->id, 'name' => 'Even'],
            ['status' => 'inactive']
        );

        // 3. Seed Vocational Departments (RPL and TKJ).
        $deptRPL = Department::firstOrCreate(
            ['code' => 'RPL'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Rekayasa Perangkat Lunak']
        );
        $deptTKJ = Department::firstOrCreate(
            ['code' => 'TKJ'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Teknik Komputer & Jaringan']
        );

        // 4. Seed High School / Vocational Grade Levels (X, XI, XII).
        $gradeX = GradeLevel::firstOrCreate(
            ['level' => 'X'],
            ['name' => 'Kelas 10']
        );
        $gradeXI = GradeLevel::firstOrCreate(
            ['level' => 'XI'],
            ['name' => 'Kelas 11']
        );
        $gradeXII = GradeLevel::firstOrCreate(
            ['level' => 'XII'],
            ['name' => 'Kelas 12']
        );

        // 5. Seed Sample Classrooms combining departments and grade levels.
        Classroom::firstOrCreate(
            ['department_id' => $deptRPL->id, 'grade_level_id' => $gradeX->id, 'name' => 'X RPL 1'],
            ['uuid' => (string) Str::uuid()]
        );
        Classroom::firstOrCreate(
            ['department_id' => $deptRPL->id, 'grade_level_id' => $gradeXI->id, 'name' => 'XI RPL 1'],
            ['uuid' => (string) Str::uuid()]
        );
        Classroom::firstOrCreate(
            ['department_id' => $deptTKJ->id, 'grade_level_id' => $gradeX->id, 'name' => 'X TKJ 1'],
            ['uuid' => (string) Str::uuid()]
        );

        // 6. Seed Default Subjects (general core and vocational subjects).
        Subject::firstOrCreate(
            ['code' => 'MAT-CORE'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Matematika Wajib']
        );
        Subject::firstOrCreate(
            ['code' => 'BIO-CORE'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Biologi']
        );
        Subject::firstOrCreate(
            ['code' => 'RPL-DEV'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Dasar Pemrograman Web']
        );

        // 7. Seed National Curriculums (Kurikulum Merdeka active by default, K-13 inactive).
        Curriculum::firstOrCreate(
            ['code' => 'K-MERDEKA'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Kurikulum Merdeka', 'status' => 'active']
        );
        Curriculum::firstOrCreate(
            ['code' => 'K-13'],
            ['uuid' => (string) Str::uuid(), 'name' => 'Kurikulum 2013', 'status' => 'inactive']
        );
    }
}
