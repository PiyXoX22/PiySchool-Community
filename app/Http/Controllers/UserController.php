<?php

namespace App\Http\Controllers;

use App\Core\Models\Role;
use App\Core\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Manages operational school employee accounts (Admin, Akademik, Pustakawan, Petugas Arsip).
 *
 * Accessible only to the school principal (Kepala Sekolah) and school Admins, with strict
 * tenant isolation, policy checks, and audit logging on sensitive changes.
 */
class UserController extends Controller
{
    /**
     * List of operational employee roles supported in PiySchool Community Edition.
     *
     * @var array<int, string>
     */
    private const EMPLOYEE_ROLES = [
        'Admin',
        'Akademik',
        'Pustakawan',
        'Petugas Arsip',
    ];

    /**
     * Display a searchable, sortable, paginated list of operational school employees.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request with optional `search`, `sort`, and `direction` params.
     * @return \Illuminate\View\View Rendered employee listing view.
     */
    public function indexEmployee(Request $request)
    {
        // Only Kepala Sekolah and Admin can view the employee directory.
        if (!in_array(session('role'), ['Kepala Sekolah', 'Admin'], true)) {
            abort(403);
        }

        // Filter users to only those holding one of the operational employee roles.
        $query = User::whereHas('roles', function ($q) {
            $q->whereIn('name', self::EMPLOYEE_ROLES);
        });

        // Apply keyword search against employee name or email if provided.
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Whitelist sortable columns and direction to prevent SQL injection via query parameters.
        $allowedSorts = ['name', 'email', 'status', 'created_at'];
        $sort = in_array($request->get('sort'), $allowedSorts, true) ? $request->get('sort') : 'name';
        $direction = strtolower((string) $request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $employees = $query->with('roles')->orderBy($sort, $direction)->paginate(10);

        return view('users.index_employee', compact('employees'));
    }

    /**
     * Find an operational employee within the current school while excluding Kepala Sekolah accounts.
     *
     * @param  int|string  $id  Target employee user ID.
     * @return \App\Core\Models\User The authorized employee User model.
     */
    private function findAuthorizedEmployee($id): User
    {
        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        return User::with('roles')
            ->where('school_id', $schoolId)
            ->whereHas('roles', function ($q) {
                $q->whereIn('name', self::EMPLOYEE_ROLES);
            })
            ->whereDoesntHave('roles', function ($q) {
                // Prevent editing or deleting a principal account via employee endpoints.
                $q->whereIn('name', ['Kepala Sekolah']);
            })
            ->findOrFail($id);
    }

    /**
     * Show the form for creating a new operational employee account.
     *
     * @return \Illuminate\View\View Rendered employee creation form view.
     */
    public function createEmployee()
    {
        if (!in_array(session('role'), ['Kepala Sekolah', 'Admin'], true)) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return view('users.create_employee');
    }

    /**
     * Validate and create a new operational employee account with an assigned role.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request with employee credentials and role.
     * @return \Illuminate\Http\RedirectResponse Redirect to the employee list with a success message.
     */
    public function storeEmployee(Request $request)
    {
        // Authorize caller role and verify active school tenant context.
        if (!in_array(session('role'), ['Kepala Sekolah', 'Admin'], true)) {
            abort(403);
        }

        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        abort_if(!$schoolId, 403, 'Konteks sekolah tidak valid.');

        // Validate employee profile fields, password confirmation, and allowed role.
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'password' => 'required|string|min:8|max:128|confirmed',
            'role' => 'required|in:' . implode(',', self::EMPLOYEE_ROLES),
        ]);

        $roleName = $request->input('role', 'Admin');

        // Create the user and assign their role atomically inside a database transaction.
        DB::transaction(function () use ($request, $roleName, $schoolId) {
            $role = Role::firstOrCreate(
                ['name' => $roleName],
                ['uuid' => (string) Str::uuid(), 'guard_name' => 'web']
            );

            $user = User::create([
                'uuid' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'name' => $request->name,
                'email' => strtolower(trim($request->email)),
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'status' => 'active',
            ]);

            $user->roles()->sync([$role->id]);
        });

        return redirect()->route('users.index-employee')->with('success', 'Akun karyawan berhasil dibuat.');
    }

    /**
     * Show the edit form for an existing operational employee.
     *
     * @param  int|string  $id  Target employee user ID.
     * @return \Illuminate\View\View Rendered employee edit form view.
     */
    public function editEmployee($id)
    {
        if (!in_array(session('role'), ['Kepala Sekolah', 'Admin'], true)) {
            abort(403);
        }

        $employee = $this->findAuthorizedEmployee($id);
        $this->authorize('update', $employee);

        return view('users.edit_employee', compact('employee'));
    }

    /**
     * Update an operational employee's profile, optional password, status, and role.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request with updated employee data.
     * @param  int|string                $id       Target employee user ID.
     * @return \Illuminate\Http\RedirectResponse Redirect to the employee list with a success message.
     */
    public function updateEmployee(Request $request, $id)
    {
        if (!in_array(session('role'), ['Kepala Sekolah', 'Admin'], true)) {
            abort(403);
        }

        // Load the employee within the current school and verify Laravel policy authorization.
        $employee = $this->findAuthorizedEmployee($id);
        $this->authorize('update', $employee);

        // Validate updated profile fields; password is optional when keeping the existing one.
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $employee->id,
            'password' => 'nullable|string|min:8|max:128|confirmed',
            'role' => 'required|in:' . implode(',', self::EMPLOYEE_ROLES),
            'status' => 'required|in:active,inactive',
        ]);

        $data = [
            'name' => $request->name,
            'email' => strtolower(trim($request->email)),
            'status' => $request->status,
        ];

        // Only hash and overwrite the password if a new password was provided.
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $roleName = $request->input('role', 'Admin');

        // Persist user attribute updates and sync the assigned role atomically.
        DB::transaction(function () use ($employee, $data, $roleName) {
            $employee->update($data);

            $role = Role::firstOrCreate(
                ['name' => $roleName],
                ['uuid' => (string) Str::uuid(), 'guard_name' => 'web']
            );

            $employee->roles()->sync([$role->id]);
        });

        // Log this sensitive account/role modification for security auditing.
        app(\App\Core\Security\SecurityAuditService::class)->logSensitiveMutation(
            action: 'user.update_employee',
            user: auth()->user(),
            resource: $employee,
            metadata: ['assigned_role' => $roleName, 'status' => $request->status],
            severity: 'warning'
        );

        return redirect()->route('users.index-employee')->with('success', 'Data karyawan berhasil diperbarui.');
    }

    /**
     * Delete an operational employee account after checking safety and relationship constraints.
     *
     * @param  int|string  $id  Target employee user ID.
     * @return \Illuminate\Http\RedirectResponse Redirect to the employee list with an error or success message.
     */
    public function destroyEmployee($id)
    {
        if (!in_array(session('role'), ['Kepala Sekolah', 'Admin'], true)) {
            abort(403);
        }

        $employee = $this->findAuthorizedEmployee($id);

        // Prevent administrators from accidentally deleting their own active login account.
        if ((int) $employee->id === (int) (auth()->id() ?? session('user_id'))) {
            return redirect()->route('users.index-employee')
                ->with('error', 'Anda tidak dapat menghapus akun milik Anda sendiri yang sedang aktif login.');
        }

        $this->authorize('delete', $employee);

        // Block deletion if the user account is still linked to a student's parent or a teacher profile.
        $isParent = \App\Modules\Academic\Models\Student::where('parent_user_id', $employee->id)->exists();
        $isTeacher = \App\Modules\Academic\Models\Teacher::where('user_id', $employee->id)->exists();

        if ($isParent || $isTeacher) {
            return redirect()->route('users.index-employee')
                ->with('error', 'Akun karyawan tidak dapat dihapus karena masih terhubung sebagai Orang Tua Siswa atau memiliki profil Guru aktif.');
        }

        // Delete the employee record and write an audit log entry.
        $employee->delete();

        app(\App\Core\Security\SecurityAuditService::class)->logSensitiveMutation(
            action: 'user.delete_employee',
            user: auth()->user(),
            resource: $employee,
            metadata: ['deleted_email' => $employee->email],
            severity: 'warning'
        );

        return redirect()->route('users.index-employee')->with('success', 'Data karyawan berhasil dihapus.');
    }
}
