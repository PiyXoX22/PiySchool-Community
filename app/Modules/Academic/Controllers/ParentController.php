<?php

namespace App\Modules\Academic\Controllers;

use App\Http\Controllers\Controller;
use App\Core\Models\User;
use App\Core\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

use App\Modules\Academic\Models\Student;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

/**
 * Controller for managing Parent / Guardian (Orang Tua / Wali) user accounts.
 *
 * Handles creating, listing, updating, and deleting Parent accounts, as well as
 * linking or unlinking one or more student records to each parent account.
 * Restricted strictly to school administrators and academic staff.
 */
class ParentController extends Controller implements HasMiddleware
{
    /**
     * Register middleware to restrict all parent account management routes to authorized roles.
     *
     * @return array<int, Middleware>
     */
    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                // Allow only administrative and academic management roles.
                if (!in_array(session('role'), ['Super Admin', 'Admin', 'Kepala Sekolah', 'Akademik', 'Owner', 'Yayasan'])) {
                    abort(403, 'Aksi ini tidak diizinkan untuk peran Anda.');
                }
                return $next($request);
            }),
        ];
    }

    /**
     * Display a paginated, searchable, and sortable list of Parent accounts.
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Query users who hold the "Parent" role.
        $query = User::whereHas('roles', function ($q) {
            $q->where('name', 'Parent');
        });

        // Apply optional name or email search filter.
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Whitelist sortable columns to prevent SQL injection through query strings.
        $allowedSorts = ['id', 'name', 'email', 'phone', 'status', 'created_at'];
        $sort = in_array($request->get('sort'), $allowedSorts, true) ? $request->get('sort') : 'name';
        $direction = strtolower($request->get('direction', 'asc')) === 'desc' ? 'desc' : 'asc';
        $parents = $query->orderBy($sort, $direction)->paginate(10);

        return view('academic::parents.index', compact('parents'));
    }

    /**
     * Show the form for creating a new Parent account and linking students.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        // Load classrooms and students so admins can select which children belong to this parent.
        $classrooms = \App\Modules\Academic\Models\Classroom::orderBy('name')->get();
        $students = Student::with(['user', 'classroom'])->get();
        return view('academic::parents.create', compact('classrooms', 'students'));
    }

    /**
     * Validate and create a new Parent account, assign the Parent role, and link selected students.
     *
     * @param Request $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        // Validate account credentials, numeric phone format, and optional student IDs.
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'password' => 'required|string|min:8|max:12|confirmed',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        $schoolId = session('school_id') ?? auth()->user()?->school_id;

        // Run user creation, role assignment, and student linking atomically inside a transaction.
        DB::transaction(function () use ($request, $schoolId) {
            // Ensure the "Parent" role exists in the roles table.
            $role = Role::firstOrCreate(
                ['name' => 'Parent'],
                ['uuid' => (string) Str::uuid(), 'guard_name' => 'web']
            );

            // Create the active Parent user record.
            $user = User::create([
                'uuid' => (string) Str::uuid(),
                'school_id' => $schoolId,
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'status' => 'active',
            ]);

            // Attach the Parent role to the newly created user.
            $user->roles()->sync([$role->id]);

            // Link selected students to this parent (scoped by school for non-Super Admins).
            if ($request->filled('student_ids')) {
                Student::whereIn('id', $request->student_ids)
                    ->when(session('role') !== 'Super Admin' && $schoolId, function ($q) use ($schoolId) {
                        $q->where('school_id', $schoolId);
                    })
                    ->update(['parent_user_id' => $user->id]);
            }
        });

        return redirect()->route('users.index-parent')->with('success', 'Akun Orang Tua berhasil dibuat.');
    }

    /**
     * Show the form for editing an existing Parent account and its linked students.
     *
     * @param int|string $id
     * @return \Illuminate\View\View
     */
    public function edit($id)
    {
        // Scope the lookup to users with the Parent role and the active school (unless Super Admin).
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $parent = User::whereHas('roles', function ($q) {
            $q->where('name', 'Parent');
        })
        ->when(session('role') !== 'Super Admin', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })
        ->findOrFail($id);

        // Load classrooms and students to render the child-linking checklist.
        $classrooms = \App\Modules\Academic\Models\Classroom::orderBy('name')->get();
        $students = Student::with(['user', 'classroom'])->get();

        return view('academic::parents.edit', compact('parent', 'students', 'classrooms'));
    }

    /**
     * Validate and update a Parent account and synchronize its linked students.
     *
     * @param Request $request
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function update(Request $request, $id)
    {
        // Locate the Parent user scoped to the current school (unless Super Admin).
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $parent = User::whereHas('roles', function ($q) {
            $q->where('name', 'Parent');
        })
        ->when(session('role') !== 'Super Admin', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })
        ->findOrFail($id);

        // Validate updated profile fields, optional password, status, and linked student IDs.
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $parent->id,
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]+$/'],
            'password' => 'nullable|string|min:8|max:12|confirmed',
            'status' => 'required|in:active,inactive',
            'student_ids' => 'nullable|array',
            'student_ids.*' => 'exists:students,id',
        ]);

        // Prepare profile attributes to update.
        $data = [
            'name' => $request->name,
            'email' => $request->email,
            'status' => $request->status,
        ];

        // Only overwrite the password hash when a new password was explicitly provided.
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        // Update the parent record and re-sync linked students inside a database transaction.
        DB::transaction(function () use ($parent, $request, $data, $schoolId) {
            $parent->update($data);

            // Detach previous students linked to this parent.
            Student::where('parent_user_id', $parent->id)
                ->when(session('role') !== 'Super Admin' && $schoolId, function ($q) use ($schoolId) {
                    $q->where('school_id', $schoolId);
                })
                ->update(['parent_user_id' => null]);

            // Link the newly selected student list to this parent.
            if ($request->filled('student_ids')) {
                Student::whereIn('id', $request->student_ids)
                    ->when(session('role') !== 'Super Admin' && $schoolId, function ($q) use ($schoolId) {
                        $q->where('school_id', $schoolId);
                    })
                    ->update(['parent_user_id' => $parent->id]);
            }
        });

        return redirect()->route('users.index-parent')->with('success', 'Data Orang Tua berhasil diperbarui.');
    }

    /**
     * Delete a Parent account.
     *
     * @param int|string $id
     * @return \Illuminate\Http\RedirectResponse
     */
    public function destroy($id)
    {
        // Locate the Parent user scoped to the current school (unless Super Admin) and delete it.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $parent = User::whereHas('roles', function ($q) {
            $q->where('name', 'Parent');
        })
        ->when(session('role') !== 'Super Admin', function ($q) use ($schoolId) {
            $q->where('school_id', $schoolId);
        })
        ->findOrFail($id);

        $parent->delete();

        return redirect()->route('users.index-parent')->with('success', 'Data Orang Tua berhasil dihapus.');
    }
}
