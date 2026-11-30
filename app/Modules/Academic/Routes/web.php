<?php

/**
 * Academic Module Web Routes.
 *
 * Defines all HTTP web routes for academic master data, LMS (courses,
 * materials, assignments), student promotions, attendances, report cards
 * (grades), teacher performance evaluations, and staff attendance.
 * All routes are protected by the 'auth.session' middleware.
 */

use App\Modules\Academic\Controllers\AcademicYearController;
use App\Modules\Academic\Controllers\SemesterController;
use App\Modules\Academic\Controllers\DepartmentController;
use App\Modules\Academic\Controllers\ClassroomController;
use App\Modules\Academic\Controllers\SubjectController;
use App\Modules\Academic\Controllers\CurriculumController;
use App\Modules\Academic\Controllers\TeacherController;
use App\Modules\Academic\Controllers\StudentController;
use App\Modules\Academic\Controllers\ParentController;
use App\Modules\Academic\Controllers\ScheduleController;
use App\Modules\Academic\Controllers\CourseController;
use App\Modules\Academic\Controllers\MaterialController;
use App\Modules\Academic\Controllers\AssignmentController;
use App\Modules\Academic\Controllers\AttendanceController;
use App\Modules\Academic\Controllers\GradeController;
use Illuminate\Support\Facades\Route;

// Group all Academic module routes behind authenticated session verification.
Route::middleware('auth.session')->group(function () {
    // Master Data CRUD Resources (omitting 'show' since views use index/create/edit).
    Route::resource('academic/academic-years', AcademicYearController::class)->except(['show'])->names('academic-years');
    Route::resource('academic/semesters', SemesterController::class)->except(['show'])->names('semesters');
    Route::resource('academic/departments', DepartmentController::class)->except(['show'])->names('departments');
    Route::resource('academic/classrooms', ClassroomController::class)->except(['show'])->names('classrooms');
    Route::resource('academic/subjects', SubjectController::class)->except(['show'])->names('subjects');
    Route::resource('academic/curriculums', CurriculumController::class)->except(['show'])->names('curriculums');

    // Custom Teacher & Student Import and Template Download routes (must be registered before resource routes to avoid wildcard conflicts).
    Route::get('/teachers/template', [TeacherController::class, 'downloadTemplate'])->name('teachers.template');
    Route::post('/teachers/import', [TeacherController::class, 'import'])->name('teachers.import');
    Route::resource('academic/teachers', TeacherController::class)->except(['show'])->names('teachers');
    Route::get('/students/template', [StudentController::class, 'downloadTemplate'])->name('students.template');
    Route::post('/students/import', [StudentController::class, 'import'])->name('students.import');
    Route::resource('academic/students', StudentController::class)->except(['show'])->names('students');

    // Lesson Schedules and LMS (Courses, Materials, Assignments, and Grading Submissions).
    Route::resource('academic/schedules', ScheduleController::class)->except(['show'])->names('schedules');
    Route::resource('academic/courses', CourseController::class)->except(['show'])->names('courses');
    Route::resource('academic/courses/{course}/materials', MaterialController::class)->except(['show'])->names('materials');
    Route::resource('academic/courses/{course}/assignments', AssignmentController::class)->except(['show'])->names('assignments');
    Route::get('academic/courses/{course}/assignments/{assignment}/submissions', [AssignmentController::class, 'submissions'])->name('assignments.submissions');
    Route::post('academic/courses/{course}/assignments/{assignment}/submissions/{student}/grade', [AssignmentController::class, 'gradeSubmission'])->name('assignments.grade');

    // Grade Promotion & Graduation (Promotions).
    Route::get('academic/promotions', [\App\Modules\Academic\Controllers\PromotionController::class, 'index'])->name('promotions.index');
    Route::post('academic/promotions', [\App\Modules\Academic\Controllers\PromotionController::class, 'store'])->name('promotions.store');

    // Classroom & Token-Based Course Attendances.
    Route::get('academic/attendances', [AttendanceController::class, 'index'])->name('attendances.index');
    Route::get('academic/attendances/classroom/{classroom}', [AttendanceController::class, 'manage'])->name('attendances.manage');
    Route::post('academic/attendances/classroom/{classroom}', [AttendanceController::class, 'store'])->name('attendances.store');
    Route::post('academic/courses/{course}/open-attendance', [AttendanceController::class, 'openAttendance'])->name('courses.open-attendance');
    Route::post('academic/courses/{course}/close-attendance', [AttendanceController::class, 'closeAttendance'])->name('courses.close-attendance');
    Route::post('academic/courses/{course}/submit-attendance-token', [AttendanceController::class, 'submitAttendanceToken'])->name('courses.submit-attendance');
    Route::get('academic/student-attendance', [AttendanceController::class, 'studentPortal'])->name('attendances.student-portal');

    // Student Grades & E-Report Cards.
    Route::get('academic/grades', [GradeController::class, 'index'])->name('grades.index');
    Route::get('academic/grades/manage', [GradeController::class, 'manage'])->name('grades.manage');
    Route::post('academic/grades', [GradeController::class, 'store'])->name('grades.store');
    Route::get('academic/grades/report-cards', [GradeController::class, 'reportCards'])->name('grades.report-cards');
    Route::get('academic/grades/report-card/{student}', [GradeController::class, 'printReportCard'])->name('grades.report-card.print');

    // Teacher Performance Evaluation (Principal & Teacher Portal).
    Route::get('academic/teacher-evaluations', [\App\Modules\Academic\Controllers\TeacherEvaluationController::class, 'index'])->name('teacher-evaluations.index');
    Route::get('academic/teacher-evaluations/create', [\App\Modules\Academic\Controllers\TeacherEvaluationController::class, 'create'])->name('teacher-evaluations.create');
    Route::post('academic/teacher-evaluations', [\App\Modules\Academic\Controllers\TeacherEvaluationController::class, 'store'])->name('teacher-evaluations.store');
    Route::post('academic/teacher-evaluations/{uuid}/acknowledge', [\App\Modules\Academic\Controllers\TeacherEvaluationController::class, 'acknowledge'])->name('teacher-evaluations.acknowledge');

    // Staff & Teacher Attendance (Batch Input & Self Check-In).
    Route::get('academic/staff-attendances', [\App\Modules\Academic\Controllers\StaffAttendanceController::class, 'index'])->name('staff-attendances.index');
    Route::post('academic/staff-attendances/batch', [\App\Modules\Academic\Controllers\StaffAttendanceController::class, 'storeBatch'])->name('staff-attendances.batch');
    Route::post('academic/staff-attendances/self-checkin', [\App\Modules\Academic\Controllers\StaffAttendanceController::class, 'selfCheckIn'])->name('staff-attendances.self-checkin');
});
