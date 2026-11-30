<?php

namespace App\Policies;

use App\Core\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Course;
use App\Modules\Academic\Models\Grade;
use App\Modules\Academic\Models\Semester;
use App\Modules\Academic\Models\Student;
use App\Modules\Academic\Models\Teacher;
use Illuminate\Auth\Access\Response;

/**
 * Enterprise Hybrid RBAC + ABAC + PBAC Policy for Academic Grades & Report Cards (E-Rapor).
 *
 * Combines Role-Based (RBAC), Attribute-Based (ABAC), and Permission-Based (PBAC) access control:
 * - Permission-first custom roles (`grades_manage`, `grades_override_lock`)
 * - Same-school tenant isolation
 * - Teacher subject/classroom or homeroom assignment ABAC
 * - Semester Lock ABAC (`semester.is_locked`) preventing silent mutation of closed semesters
 * - Student / Parent self-and-child-only report card access
 */
class GradePolicy extends BasePolicy
{
    /**
     * Determine whether the user can access the grade management module in general.
     *
     * @param User $user The authenticated user.
     * @return Response
     */
    public function viewAny(User $user): Response
    {
        // Require either the 'academic_grade' role group or explicit 'grades_manage' permission.
        return $this->ac->hasRoleGroupOrPermission($user, 'academic_grade', 'grades_manage')
            ? Response::allow()
            : Response::deny('Akses pengelolaan nilai rapor ditolak.');
    }

    /**
     * Authorize modifying or saving grades for a specific Classroom, Subject, and Semester.
     *
     * @param User      $user      The authenticated user attempting to input/edit grades.
     * @param Classroom $classroom Target classroom where grades are being recorded.
     * @param int       $subjectId Target subject ID being graded.
     * @param Semester  $semester  Target academic semester.
     * @return Response
     */
    public function manageForClass(User $user, Classroom $classroom, int $subjectId, Semester $semester): Response
    {
        // Step 1: Check baseline role group or permission for managing grades.
        if (!$this->ac->hasRoleGroupOrPermission($user, 'academic_grade', 'grades_manage')) {
            return Response::deny('Anda tidak memiliki izin mengelola nilai rapor.');
        }

        // Step 2: Verify the target classroom belongs to the user's school.
        if (!$this->ac->belongsToSameSchool($user, $classroom->school_id)) {
            return Response::deny('Akses ditolak. Kelas tujuan bukan milik sekolah Anda.');
        }

        // Step 3: Verify the target semester belongs to the user's school (when scoped to a school).
        if ($semester->school_id && !$this->ac->belongsToSameSchool($user, $semester->school_id)) {
            return Response::deny('Akses ditolak. Semester bukan milik sekolah Anda.');
        }

        // Step 4: ABAC Lifecycle Lock — closed/locked semesters cannot be edited by regular teachers.
        if ((bool) ($semester->is_locked ?? false)) {
            $canOverride = $this->ac->hasRoleGroupOrPermission($user, 'leadership', 'grades_override_lock');
            if (!$canOverride) {
                return Response::deny('Semester ini telah dikunci (Semester Lock). Perubahan nilai hanya dapat dilakukan dengan otorisasi Kepala Sekolah.');
            }
        }

        // Step 5: School Admins, Leadership, or custom roles with explicit grades_manage can manage all classes.
        if ($this->ac->hasRoleGroup($user, 'school_admin') || $this->ac->hasPermissionGroup($user, 'grades_manage')) {
            return Response::allow();
        }

        // Step 6: Academic and Administration (TU) staff within the same school can manage all classes.
        if ($this->ac->hasAnyRole($user, ['Akademik', 'Tata Usaha'])) {
            return Response::allow();
        }

        // Step 7: ABAC for Teachers — must teach this classroom/subject OR be the homeroom teacher.
        // Bypass global 'school' scope temporarily to fetch the teacher record reliably by user_id and classroom school.
        $teacher = Teacher::withoutGlobalScope('school')
            ->where('user_id', $user->id)
            ->when($classroom->school_id, fn ($q) => $q->where('school_id', $classroom->school_id))
            ->first();

        if (!$teacher) {
            return Response::deny('Profil guru tidak ditemukan untuk validasi pengampuan kelas.');
        }

        // Allow if the teacher is assigned as homeroom teacher (wali kelas) or teaches this specific course.
        $isHomeroom = (int) $classroom->homeroom_teacher_id === (int) $teacher->id;
        $teachesCourse = Course::withoutGlobalScope('school')
            ->where('teacher_id', $teacher->id)
            ->where('classroom_id', $classroom->id)
            ->where('subject_id', $subjectId)
            ->exists();

        if ($isHomeroom || $teachesCourse) {
            return Response::allow();
        }

        return Response::deny('Akses ditolak. Anda bukan guru pengampu mata pelajaran atau wali kelas untuk kelas ini.');
    }

    /**
     * Authorize printing or downloading a student's official E-Rapor PDF.
     *
     * @param User    $user    The authenticated user requesting the report card.
     * @param Student $student The student whose report card is being downloaded.
     * @return Response
     */
    public function printReportCard(User $user, Student $student): Response
    {
        // Step 1: Enforce same-school tenant isolation.
        if (!$this->ac->belongsToSameSchool($user, $student->school_id)) {
            return Response::deny('Akses ditolak. Siswa bukan bagian dari sekolah Anda.');
        }

        // Step 2: Students may only download their own report card.
        if ($this->ac->hasRoleGroup($user, 'student')) {
            return (int) $student->user_id === (int) $user->id
                ? Response::allow()
                : Response::deny('Akses ditolak. Anda hanya dapat mengunduh E-Rapor milik Anda sendiri.');
        }

        // Step 3: Parents may only download report cards of their linked children.
        if ($this->ac->hasRoleGroup($user, 'parent')) {
            return (int) $student->parent_user_id === (int) $user->id
                ? Response::allow()
                : Response::deny('Akses ditolak. Anda hanya dapat mengunduh E-Rapor milik anak Anda.');
        }

        // Step 4: Staff/teachers must hold the academic_grade role group or grades_manage permission.
        return $this->ac->hasRoleGroupOrPermission($user, 'academic_grade', 'grades_manage')
            ? Response::allow()
            : Response::deny('Akses cetak E-Rapor ditolak.');
    }

    /**
     * Determine whether the user can update an individual Grade record.
     *
     * @param User  $user  The authenticated user attempting the update.
     * @param Grade $grade The grade record being modified.
     * @return Response
     */
    public function update(User $user, Grade $grade): Response
    {
        // Step 1: Ensure the grade belongs to the user's school.
        if (!$this->ac->belongsToSameSchool($user, $grade->school_id)) {
            return Response::deny('Akses ditolak. Data nilai bukan milik sekolah Anda.');
        }

        // Step 2: Enforce Semester Lock if the grade is tied to a locked semester.
        if ($grade->semester_id) {
            $semester = Semester::withoutGlobalScope('school')->find($grade->semester_id);
            if ($semester && (bool) ($semester->is_locked ?? false)) {
                if (!$this->ac->hasRoleGroupOrPermission($user, 'leadership', 'grades_override_lock')) {
                    return Response::deny('Semester ini telah dikunci (Semester Lock).');
                }
            }
        }

        // Step 3: Verify the user has grade management role group or permission.
        return $this->ac->hasRoleGroupOrPermission($user, 'academic_grade', 'grades_manage')
            ? Response::allow()
            : Response::deny('Anda tidak memiliki izin mengubah nilai.');
    }
}

