<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Role Groups (PiySchool Community Edition — Single-School RBAC)
    |--------------------------------------------------------------------------
    */
    'roles' => [
        'leadership' => ['Kepala Sekolah'],
        'school_admin' => ['Kepala Sekolah', 'Admin'],
        'teacher' => ['Teacher', 'Guru'],
        'academic_staff' => ['Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru'],
        'academic_grade' => ['Kepala Sekolah', 'Admin', 'Akademik', 'Teacher', 'Guru'],
        'library' => ['Kepala Sekolah', 'Admin', 'Pustakawan'],
        'arsip' => ['Kepala Sekolah', 'Admin', 'Petugas Arsip'],
        'user_management' => ['Kepala Sekolah', 'Admin'],
        'student' => ['Student', 'Siswa'],
        'parent' => ['Parent', 'Orang Tua', 'Wali'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Role Hierarchy Ranks (Anti-Privilege Escalation)
    |--------------------------------------------------------------------------
    */
    'role_ranks' => [
        'Kepala Sekolah' => 80,
        'Admin' => 70,
        'Akademik' => 50,
        'Petugas Arsip' => 45,
        'Pustakawan' => 45,
        'Teacher' => 35,
        'Guru' => 35,
        'Parent' => 20,
        'Orang Tua' => 20,
        'Wali' => 20,
        'Student' => 10,
        'Siswa' => 10,
    ],

    /*
    |--------------------------------------------------------------------------
    | Canonical Permission Mapping (Permission-First RBAC for Custom Roles)
    |--------------------------------------------------------------------------
    */
    'permissions' => [
        'grades_manage' => ['grades.manage', 'grades.update', 'manage_grades'],
        'grades_override_lock' => ['grades.override_lock', 'semester.unlock'],
        'library_manage' => ['library.manage', 'manage_library'],
        'arsip_manage' => ['arsip.manage', 'archive.manage', 'manage_archives'],
        'users_manage' => ['users.manage', 'employees.manage', 'manage_users'],
    ],

    /*
    |--------------------------------------------------------------------------
    | Module Tiers (All Open in Community Edition)
    |--------------------------------------------------------------------------
    */
    'module_tiers' => [
        'academic' => ['tier' => 1, 'label' => 'Community Edition'],
        'library' => ['tier' => 1, 'label' => 'Community Edition'],
        'arsip' => ['tier' => 1, 'label' => 'Community Edition'],
    ],

    'sensitive_audit_abilities' => [
        'updateRole',
        'delete',
        'overrideLockedSemester',
    ],
];
