<?php

namespace App\Core\Tenancy;

use App\Core\Models\User;

/**
 * Request-Scoped Stateless Tenant Context (Octane, Queue, & Stateless Sanctum API Safe).
 *
 * Replaces fragile direct session() lookups inside Eloquent Global Scopes and Services
 * by storing the active school, user, and role explicitly for the current execution lifecycle.
 */
class TenantContext
{
    /** @var int|null Active school ID for tenant isolation. */
    protected ?int $schoolId = null;

    /** @var int|null ID of the currently acting user. */
    protected ?int $userId = null;

    /** @var string|null Active role name for the current user/request. */
    protected ?string $role = null;

    /** @var bool Whether the current actor holds Super Admin privileges. */
    protected bool $isSuperAdmin = false;

    /** @var bool Tracks whether the context has been explicitly initialized. */
    protected bool $initialized = false;

    /**
     * Populate the tenant context with explicit values and mark it as initialized.
     *
     * @param int|null $schoolId Active school ID (or null when operating globally).
     * @param int|null $userId Acting user ID.
     * @param string|null $role Active role name.
     * @param bool $isSuperAdmin Whether the user has Super Admin privileges.
     * @return void
     */
    public function set(?int $schoolId, ?int $userId = null, ?string $role = null, bool $isSuperAdmin = false): void
    {
        $this->schoolId = $schoolId;
        $this->userId = $userId;
        $this->role = $role;
        $this->isSuperAdmin = $isSuperAdmin || ($role === 'Super Admin');
        $this->initialized = true;
    }

    /**
     * Initialize the tenant context from an authenticated User model, with optional overrides.
     *
     * @param User $user The authenticated user model.
     * @param int|null $overrideSchoolId Optional school ID to override `$user->school_id`.
     * @param string|null $overrideRole Optional role name to override the user's primary role.
     * @return void
     */
    public function setFromUser(User $user, ?int $overrideSchoolId = null, ?string $overrideRole = null): void
    {
        // Resolve the primary role name from override, eager-loaded roles, or a direct query.
        $role = $overrideRole ?? ($user->relationLoaded('roles')
            ? $user->roles->first()?->name
            : $user->roles()->value('name'));

        // Determine Super Admin status from the resolved role or the user's assigned roles.
        $isSuper = ($role === 'Super Admin')
            || ($user->relationLoaded('roles')
                ? $user->roles->contains('name', 'Super Admin')
                : $user->roles()->where('name', 'Super Admin')->exists());

        // Prefer an explicit school override; otherwise fall back to the user's assigned school.
        $schoolId = $overrideSchoolId ?? ($user->school_id ? (int) $user->school_id : null);

        $this->set($schoolId, (int) $user->id, $role, $isSuper);
    }

    /**
     * Reset all tenant context state back to uninitialized defaults.
     *
     * Should be called between requests or queued jobs in long-running workers.
     *
     * @return void
     */
    public function clear(): void
    {
        $this->schoolId = null;
        $this->userId = null;
        $this->role = null;
        $this->isSuperAdmin = false;
        $this->initialized = false;
    }

    /**
     * Check whether the tenant context has been initialized for the current lifecycle.
     *
     * @return bool
     */
    public function isInitialized(): bool
    {
        return $this->initialized;
    }

    /**
     * Get the active school ID, or null if none is set.
     *
     * @return int|null
     */
    public function schoolId(): ?int
    {
        return $this->schoolId;
    }

    /**
     * Get the active user ID, or null if none is set.
     *
     * @return int|null
     */
    public function userId(): ?int
    {
        return $this->userId;
    }

    /**
     * Get the active role name, or null if none is set.
     *
     * @return string|null
     */
    public function role(): ?string
    {
        return $this->role;
    }

    /**
     * Determine whether the current context represents a Super Admin actor.
     *
     * @return bool
     */
    public function isSuperAdmin(): bool
    {
        return $this->isSuperAdmin;
    }
}
