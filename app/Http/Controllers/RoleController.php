<?php

namespace App\Http\Controllers;

use App\Core\Models\Permission;
use App\Core\Models\Role;
use App\Core\Models\School;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;

/**
 * Manages custom school roles and their assigned permissions.
 *
 * In PiySchool Community Edition, built-in system roles (such as Kepala Sekolah,
 * Admin, Guru, and Siswa) are protected, while the principal (Kepala Sekolah)
 * can create, update, and delete custom roles scoped to their own school.
 */
class RoleController extends Controller implements HasMiddleware
{
    /**
     * Normalized lowercase names of built-in system roles that cannot be
     * duplicated as custom roles or deleted by users.
     *
     * @var array<int, string>
     */
    private const RESERVED_SYSTEM_ROLES = [
        'kepala sekolah',
        'admin',
        'akademik',
        'guru',
        'teacher',
        'siswa',
        'student',
        'parent',
        'pustakawan',
        'petugas arsip',
    ];

    /**
     * Define controller-level middleware for role management routes.
     *
     * @return array<int, callable> List of middleware closures applied to every action.
     */
    public static function middleware(): array
    {
        return [
            function ($request, $next) {
                // Only the school principal (Kepala Sekolah) is allowed to manage roles and permissions.
                $allowed = ['Kepala Sekolah'];
                abort_if(!in_array(session('role'), $allowed, true), 403, 'Akses ditolak. Hanya Kepala Sekolah yang dapat mengelola jabatan & hak akses.');

                return $next($request);
            },
        ];
    }

    /**
     * Display a paginated list of global and school-specific roles along with statistics.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request (may contain pagination query params).
     * @return \Illuminate\View\View Rendered roles management index view.
     */
    public function index(Request $request)
    {
        // Resolve the active school context from session first, falling back to the authenticated user.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $school = $schoolId ? School::find($schoolId) : School::first();
        $showPaywall = false;
        $selectedSchoolId = (string) ($school?->id ?? '');

        // Fetch roles belonging to the current school as well as shared global roles (school_id is null).
        $roles = Role::where(function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId)->orWhereNull('school_id');
        })->with(['permissions', 'school'])->withCount('users')
            ->orderBy('school_id', 'desc')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        // Prepare dropdown/reference data needed by the index view.
        $schools = collect($school ? [$school] : []);
        $permissions = Permission::orderBy('name')->get();

        // Group the paginated roles by school ID or 'global' for organized display in the UI.
        $groupedRoles = $roles->groupBy(function ($r) {
            return $r->school_id ? (string) $r->school_id : 'global';
        });

        // Compute summary counters for the role overview cards.
        $stats = [
            'total_roles' => Role::where(fn ($q) => $q->where('school_id', $schoolId)->orWhereNull('school_id'))->count(),
            'global_roles' => Role::whereNull('school_id')->count(),
            'custom_roles' => Role::where('school_id', $schoolId)->count(),
            'total_schools' => 1,
        ];

        return view('roles.index', compact('roles', 'groupedRoles', 'permissions', 'schools', 'selectedSchoolId', 'showPaywall', 'stats'));
    }

    /**
     * Show the form for creating a new custom role for the current school.
     *
     * @return \Illuminate\View\View Rendered role creation form view.
     */
    public function create()
    {
        // Load the current school and all available permissions to populate the creation form.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $school = $schoolId ? School::find($schoolId) : School::first();
        $schools = collect($school ? [$school] : []);
        $permissions = Permission::orderBy('name')->get();

        return view('roles.create', compact('schools', 'permissions'));
    }

    /**
     * Validate and store a newly created custom role for the active school.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request containing role name and permissions.
     * @return \Illuminate\Http\RedirectResponse Redirect back on duplicate or to roles index on success.
     */
    public function store(Request $request)
    {
        // Validate the submitted role name and optional permission list.
        $request->validate([
            'name' => 'required|string|max:100',
            'permissions' => 'nullable|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        // Prevent creating a custom role that collides with a reserved system role name.
        $normalizedName = strtolower(trim($request->name));
        if (in_array($normalizedName, self::RESERVED_SYSTEM_ROLES, true)) {
            abort(403, 'Akses ditolak. Nama jabatan bawaan sistem tidak dapat dibuat secara kustom.');
        }

        // Ensure a valid school tenant context exists before persisting the role.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        abort_if(!$schoolId, 403, 'Akses ditolak. Konteks sekolah tidak valid.');

        // Reject duplicate role names within the same school.
        $exists = Role::where('name', trim($request->name))->where('school_id', $schoolId)->exists();
        if ($exists) {
            return back()->with('error', 'Nama Jabatan "' . $request->name . '" sudah terdaftar!');
        }

        // Create the custom role scoped to the current school.
        $role = Role::create([
            'name' => trim($request->name),
            'guard_name' => 'web',
            'school_id' => $schoolId,
        ]);

        // Attach selected permissions (supports either permission IDs or permission names).
        if ($request->has('permissions')) {
            $permissionIds = Permission::whereIn('id', $request->permissions)
                ->orWhereIn('name', $request->permissions)
                ->pluck('id');
            $role->syncPermissions($permissionIds);
        }

        return redirect()->route('roles.index')->with('success', 'Jabatan baru "' . $role->name . '" berhasil ditambahkan.');
    }

    /**
     * Update an existing custom school role's name and assigned permissions.
     *
     * @param  \Illuminate\Http\Request  $request  Incoming HTTP request with updated role details.
     * @param  \App\Core\Models\Role     $role     Route-model-bound Role instance to update.
     * @return \Illuminate\Http\RedirectResponse Redirect back with status message.
     */
    public function update(Request $request, Role $role)
    {
        // Validate the incoming role name and optional permissions array.
        $request->validate([
            'name' => 'required|string|max:100',
            'permissions' => 'nullable|array',
        ]);

        // Verify tenant ownership: users may only modify custom roles belonging to their own school.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        abort_if(!$schoolId || $role->school_id != $schoolId, 403, 'Akses ditolak. Anda hanya dapat mengubah jabatan kustom sekolah.');

        // Determine if the role is a reserved system role (its name cannot be renamed).
        $isCore = in_array(strtolower($role->name), self::RESERVED_SYSTEM_ROLES, true);
        $newName = trim($request->name);

        // Rename the custom role only if it is not a core role and the name actually changed.
        if (!$isCore && $newName !== $role->name) {
            if (in_array(strtolower($newName), self::RESERVED_SYSTEM_ROLES, true)) {
                abort(403, 'Akses ditolak. Nama jabatan tidak boleh menggunakan nama jabatan sistem.');
            }

            // Ensure the new name does not conflict with another role in the same school.
            $exists = Role::where('name', $newName)
                ->where('school_id', $role->school_id)
                ->where('id', '!=', $role->id)
                ->exists();

            if ($exists) {
                return back()->with('error', 'Nama Jabatan "' . $newName . '" sudah digunakan!');
            }

            $role->update(['name' => $newName]);
        }

        // Synchronize permissions, or clear all permissions if none were submitted.
        if ($request->has('permissions')) {
            $permissionIds = Permission::whereIn('id', $request->permissions)
                ->orWhereIn('name', $request->permissions)
                ->pluck('id');
            $role->syncPermissions($permissionIds);
        } else {
            $role->syncPermissions([]);
        }

        // Record an audit log entry because modifying role permissions is security-sensitive.
        app(\App\Core\Security\SecurityAuditService::class)->logSensitiveMutation(
            action: 'role.update_permissions',
            user: auth()->user(),
            resource: $role,
            metadata: ['role_name' => $role->name, 'permissions' => $request->input('permissions', [])],
            severity: 'warning'
        );

        return back()->with('success', 'Hak akses untuk jabatan "' . $role->name . '" berhasil diperbarui.');
    }

    /**
     * Delete a custom role belonging to the active school.
     *
     * @param  \App\Core\Models\Role  $role  Route-model-bound Role instance to delete.
     * @return \Illuminate\Http\RedirectResponse Redirect back with error or success message.
     */
    public function destroy(Role $role)
    {
        // Enforce tenant isolation so a principal can only delete roles from their own school.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        abort_if(!$schoolId || $role->school_id != $schoolId, 403, 'Akses ditolak. Anda tidak dapat menghapus jabatan ini.');

        // Protect global roles and built-in system roles from deletion.
        if ($role->school_id === null || in_array(strtolower($role->name), self::RESERVED_SYSTEM_ROLES, true)) {
            return back()->with('error', 'Jabatan standar sistem tidak dapat dihapus.');
        }

        // Store the name for the flash message before removing the record.
        $roleName = $role->name;
        $role->delete();

        return back()->with('success', 'Jabatan "' . $roleName . '" berhasil dihapus.');
    }
}
