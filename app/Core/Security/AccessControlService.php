<?php

namespace App\Core\Security;

use App\Core\Models\School;
use App\Core\Models\User;
use App\Core\Tenancy\TenantContext;
use App\Modules\Academic\Models\Student;
use Illuminate\Auth\Access\Response;
use Illuminate\Support\Facades\DB;

/**
 * Single-School Community Authorization Service (RBAC + ABAC).
 *
 * - RBAC: Supports system Community roles AND custom school roles via `permission_role`.
 * - ABAC: School context isolation, account status, resource ownership,
 *         role hierarchy rank, teacher classroom assignment, and semester lock.
 */
class AccessControlService
{
    /**
     * Check whether the given user matches the active web session user ID.
     *
     * @param User $user The user model to compare against the current session.
     * @return bool
     */
    protected function isCurrentSessionUser(User $user): bool
    {
        if (!app()->bound('session') || !session()->isStarted()) {
            return false;
        }

        $sessionUserId = session('user_id');

        return $sessionUserId !== null && (int) $sessionUserId === (int) $user->id;
    }

    /**
     * Check whether the given user matches the user bound in TenantContext.
     *
     * @param User $user The user model to compare against the current TenantContext.
     * @return bool
     */
    protected function isCurrentContextUser(User $user): bool
    {
        if (!app()->bound(TenantContext::class)) {
            return false;
        }

        $ctx = app(TenantContext::class);

        return $ctx->isInitialized() && $ctx->userId() !== null && $ctx->userId() === (int) $user->id;
    }

    /**
     * Resolve all effective role names for a user (TenantContext + session + DB roles).
     *
     * @param User $user The user whose effective roles should be collected.
     * @return array<int, string>
     */
    public function resolveRoles(User $user): array
    {
        $roles = [];

        // Include the active role from TenantContext if this user is the current context actor.
        if ($this->isCurrentContextUser($user)) {
            $ctxRole = app(TenantContext::class)->role();
            if (is_string($ctxRole) && $ctxRole !== '') {
                $roles[] = $ctxRole;
            }
        }

        // Include the active role stored in the HTTP session when applicable.
        if ($this->isCurrentSessionUser($user) && is_string(session('role')) && session('role') !== '') {
            $roles[] = session('role');
        }

        // Append all roles assigned in the database, avoiding redundant queries if already eager-loaded.
        if ($user->relationLoaded('roles')) {
            foreach ($user->roles as $role) {
                if (!empty($role->name)) {
                    $roles[] = $role->name;
                }
            }
        } else {
            $dbRoles = $user->roles()->pluck('name')->all();
            foreach ($dbRoles as $name) {
                if (!empty($name)) {
                    $roles[] = $name;
                }
            }
        }

        // Return a clean, zero-indexed list of unique role names.
        return array_values(array_unique($roles));
    }

    /**
     * Resolve all DB permissions granted via the user's roles (`permission_role`).
     *
     * @param User $user The user whose granted permissions should be retrieved.
     * @return array<int, string>
     */
    public function resolvePermissions(User $user): array
    {
        try {
            // Collect role IDs from eager-loaded relationship or via a direct pluck query.
            if ($user->relationLoaded('roles')) {
                $roleIds = $user->roles->pluck('id')->filter()->all();
            } else {
                $roleIds = $user->roles()->pluck('roles.id')->all();
            }

            if (empty($roleIds)) {
                return [];
            }

            // Query permissions linked to those roles and normalize them to lowercase trimmed strings.
            return DB::table('permissions')
                ->join('permission_role', 'permissions.id', '=', 'permission_role.permission_id')
                ->whereIn('permission_role.role_id', $roleIds)
                ->pluck('permissions.name')
                ->filter()
                ->map(fn ($p) => strtolower(trim((string) $p)))
                ->unique()
                ->values()
                ->all();
        } catch (\Throwable $e) {
            // Fail gracefully (e.g., if permission tables are not yet migrated during setup).
            return [];
        }
    }

    /**
     * Determine whether the user has a specific permission name.
     *
     * @param User $user The user to check.
     * @param string $permission The permission key (case-insensitive).
     * @return bool
     */
    public function hasPermission(User $user, string $permission): bool
    {
        return in_array(strtolower(trim($permission)), $this->resolvePermissions($user), true);
    }

    /**
     * Determine whether the user holds at least one permission from the given list.
     *
     * @param User $user The user to check.
     * @param array<int, string> $permissions List of candidate permission names.
     * @return bool
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        if (empty($permissions)) {
            return false;
        }

        $userPerms = $this->resolvePermissions($user);
        foreach ($permissions as $perm) {
            if (in_array(strtolower(trim($perm)), $userPerms, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user has any permission defined under a configured permission group.
     *
     * @param User $user The user to check.
     * @param string $permissionKey Config key under `access_control.permissions`.
     * @return bool
     */
    public function hasPermissionGroup(User $user, string $permissionKey): bool
    {
        $perms = config("access_control.permissions.{$permissionKey}", []);

        return !empty($perms) && $this->hasAnyPermission($user, $perms);
    }

    /**
     * Determine whether the user holds at least one of the allowed roles.
     *
     * @param User $user The user to check.
     * @param array<int, string> $allowedRoles Role names permitted for the action.
     * @return bool
     */
    public function hasAnyRole(User $user, array $allowedRoles): bool
    {
        $userRoles = $this->resolveRoles($user);
        foreach ($userRoles as $role) {
            if (in_array($role, $allowedRoles, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Determine whether the user belongs to a configured role group.
     *
     * @param User $user The user to check.
     * @param string $groupKey Config key under `access_control.roles`.
     * @return bool
     */
    public function hasRoleGroup(User $user, string $groupKey): bool
    {
        $allowed = config("access_control.roles.{$groupKey}", []);

        return !empty($allowed) && $this->hasAnyRole($user, $allowed);
    }

    /**
     * Check if the user matches either a configured role group or an optional permission group.
     *
     * Useful for supporting both built-in system roles and custom granular school roles.
     *
     * @param User $user The user to check.
     * @param string $roleGroup Config key under `access_control.roles`.
     * @param string|null $permissionGroup Optional config key under `access_control.permissions`.
     * @return bool
     */
    public function hasRoleGroupOrPermission(User $user, string $roleGroup, ?string $permissionGroup = null): bool
    {
        if ($this->hasRoleGroup($user, $roleGroup)) {
            return true;
        }

        if ($permissionGroup !== null && $this->hasPermissionGroup($user, $permissionGroup)) {
            return true;
        }

        return false;
    }

    /**
     * Check whether the user is a multi-tenant Super Admin.
     *
     * Always returns false in Single-School Community Edition.
     *
     * @param User $user The user to check.
     * @return bool
     */
    public function isSuperAdmin(User $user): bool
    {
        return false;
    }

    /**
     * Calculate the user's highest role hierarchy rank for anti-privilege-escalation checks.
     *
     * @param User $user The user whose roles are evaluated.
     * @return int The highest numeric rank found (defaults to 30 per unknown role, or 0 if no roles).
     */
    public function highestRoleRank(User $user): int
    {
        $ranks = config('access_control.role_ranks', []);
        $max = 0;
        foreach ($this->resolveRoles($user) as $role) {
            $rank = (int) ($ranks[$role] ?? 30);
            if ($rank > $max) {
                $max = $rank;
            }
        }

        return $max;
    }

    /**
     * Look up the configured hierarchy rank for a single role name.
     *
     * @param string $roleName The role name to evaluate.
     * @return int The configured rank, defaulting to 30 for custom/unlisted roles.
     */
    public function roleRank(string $roleName): int
    {
        $ranks = config('access_control.role_ranks', []);

        return (int) ($ranks[$roleName] ?? 30);
    }

    /**
     * Verify that the user's account status is active (or unset for legacy records).
     *
     * @param User $user The user account to check.
     * @return bool
     */
    public function isActiveAccount(User $user): bool
    {
        if (!isset($user->status) || $user->status === null || $user->status === '') {
            return true;
        }

        return strtolower((string) $user->status) === 'active';
    }

    /**
     * Resolve the active school ID for a user from TenantContext, session, or the user's model attribute.
     *
     * @param User $user The user whose active school context is requested.
     * @return int|null
     */
    public function activeSchoolId(User $user): ?int
    {
        // Priority 1: Stateless TenantContext if initialized for this user.
        if ($this->isCurrentContextUser($user)) {
            $ctxSchoolId = app(TenantContext::class)->schoolId();
            if ($ctxSchoolId) {
                return $ctxSchoolId;
            }
        }

        // Priority 2: Active web session school ID if this user matches the session.
        if ($this->isCurrentSessionUser($user) && session('school_id')) {
            return (int) session('school_id');
        }

        // Priority 3: Fallback to the user's own `school_id` column.
        return $user->school_id ? (int) $user->school_id : null;
    }

    /**
     * Verify that a resource's `school_id` matches the user's active school ID.
     *
     * @param User $user The acting user.
     * @param int|null $resourceSchoolId The school ID stored on the target resource.
     * @return bool
     */
    public function belongsToSameSchool(User $user, ?int $resourceSchoolId): bool
    {
        $activeSchoolId = $this->activeSchoolId($user);
        if (!$activeSchoolId || !$resourceSchoolId) {
            return false;
        }

        return $activeSchoolId === (int) $resourceSchoolId;
    }

    /**
     * Determine whether the user belongs to and manages the specified target school.
     *
     * @param User $user The user to check.
     * @param School $targetSchool The school record being accessed.
     * @return bool
     */
    public function ownsOrManagesSchool(User $user, School $targetSchool): bool
    {
        return $user->school_id && (int) $user->school_id === (int) $targetSchool->id;
    }

    /**
     * Find the Student record linked to the given user within their active school.
     *
     * @param User $user The student user account.
     * @return Student|null
     */
    public function resolveStudentRecord(User $user): ?Student
    {
        $schoolId = $this->activeSchoolId($user);

        // Bypass the global school scope and apply an explicit school filter if resolved.
        return Student::withoutGlobalScope('school')
            ->where('user_id', $user->id)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->first();
    }

    /**
     * Check whether a parent user is the registered guardian of a specific student record ID.
     *
     * @param User $user The parent user account.
     * @param int $studentId The primary key ID in the `students` table.
     * @return bool
     */
    public function parentOwnsStudent(User $user, int $studentId): bool
    {
        $schoolId = $this->activeSchoolId($user);

        return DB::table('students')
            ->where('id', $studentId)
            ->where('parent_user_id', $user->id)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->exists();
    }

    /**
     * Check whether a parent user is the registered guardian of a student identified by user ID.
     *
     * @param User $user The parent user account.
     * @param int $studentUserId The student's `users.id` value.
     * @return bool
     */
    public function parentOwnsStudentUser(User $user, int $studentUserId): bool
    {
        $schoolId = $this->activeSchoolId($user);

        return DB::table('students')
            ->where('user_id', $studentUserId)
            ->where('parent_user_id', $user->id)
            ->when($schoolId, fn ($q) => $q->where('school_id', $schoolId))
            ->exists();
    }

    /**
     * Community Edition: all included modules are always unlocked with no paywall.
     *
     * @param User $user The user requesting module access.
     * @param string $moduleKey The module identifier being checked.
     * @return Response
     */
    public function checkModulePlanAccess(User $user, string $moduleKey): Response
    {
        return Response::allow();
    }

    /**
     * Reset any internal schema cache (no-op in Community Edition).
     *
     * @return void
     */
    public static function resetSchemaCache(): void
    {
        // No external governance/addon schema cache in Community Edition.
    }
}
