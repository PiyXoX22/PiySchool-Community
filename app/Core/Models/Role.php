<?php

namespace App\Core\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing a user role in the RBAC system (`roles` table).
 *
 * A role groups a set of `Permission` records and can be assigned to one or
 * more `User` accounts. Roles may optionally belong to a specific `School`
 * for tenant-scoped role definitions, and automatically generate a UUID via
 * the `HasUuid` trait.
 */
class Role extends Model
{
    use HasUuid;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'roles';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'school_id',
        'name',
        'guard_name'
    ];

    /**
     * Get the school that owns this role (if tenant-specific).
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * Get all users assigned to this role.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function users()
    {
        // Links via the `role_user` pivot table.
        return $this->belongsToMany(User::class, 'role_user', 'role_id', 'user_id');
    }

    /**
     * Get all permissions granted to this role.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function permissions()
    {
        // Links via the `permission_role` pivot table.
        return $this->belongsToMany(Permission::class, 'permission_role', 'role_id', 'permission_id');
    }

    /**
     * Replace the role's current permissions with the given list of permission IDs.
     *
     * Uses Laravel's `sync()` to attach new permissions and detach any permissions
     * not present in the provided collection/array.
     *
     * @param \Illuminate\Support\Collection|array<int, int|string> $permissions Permission IDs to sync.
     * @return array<string, array<int, mixed>> Summary of attached, detached, and updated pivot IDs.
     */
    public function syncPermissions($permissions)
    {
        return $this->permissions()->sync($permissions);
    }
}
