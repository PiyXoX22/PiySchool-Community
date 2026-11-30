<?php

namespace App\Core\Models;

use App\Core\Traits\HasUuid;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing a granular access permission (`permissions` table).
 *
 * Permissions define specific actions a user can perform within a module
 * (for example, viewing students or editing grades) and are assigned to users
 * indirectly through `Role` relationships. Uses `HasUuid` to automatically
 * generate a unique UUID on creation.
 */
class Permission extends Model
{
    use HasUuid;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'permissions';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'module',
        'name',
        'guard_name'
    ];

    /**
     * Get all roles that have been granted this permission.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function roles()
    {
        // Links via the `permission_role` pivot table.
        return $this->belongsToMany(Role::class, 'permission_role', 'permission_id', 'role_id');
    }
}
