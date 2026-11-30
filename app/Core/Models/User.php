<?php

namespace App\Core\Models;

use App\Core\Traits\HasSearchableEncryptedAttributes;
use App\Core\Traits\HasUuid;
use App\Helpers\DataMasker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * Core authenticatable User model for PiySchool.
 *
 * Represents every user account in the system (admins, teachers, staff,
 * students, and parents). Includes soft deletion, automatic UUID generation,
 * searchable blind-indexed encryption for sensitive fields like NIK, and
 * automatic global scoping to isolate data per active school.
 */
class User extends Authenticatable
{
    use SoftDeletes, HasUuid, HasSearchableEncryptedAttributes;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'users';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'school_id',
        'name',
        'email',
        'password',
        'phone',
        'nik',
        'nik_hash',
        'status',
        'tour_completed_at',
        'created_by',
        'updated_by',
        'deleted_by',
    ];

    /**
     * The attributes that should be hidden when serializing the model to arrays or JSON.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
    ];

    /**
     * The attributes that should be cast to native types or custom encrypted casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'nik' => 'encrypted',
        'tour_completed_at' => 'datetime',
    ];

    /**
     * Encrypted attributes that maintain a corresponding HMAC blind index (`_hash`) column.
     *
     * @var array<int, string>
     */
    protected array $searchableEncrypted = ['nik'];

    /**
     * Accessor returning a partially masked version of the user's NIK for safe UI display.
     *
     * @return string
     */
    public function getMaskedNikAttribute(): string
    {
        return DataMasker::maskNik($this->nik);
    }

    /**
     * Bootstrap the model and register the global school-isolation scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Global Scope to isolate queries to the currently active school.
        static::addGlobalScope('school', function (Builder $builder) {
            // Priority 1: Use the stateless request-scoped TenantContext when initialized (API/Queue/Octane safe).
            if (app()->bound(\App\Core\Tenancy\TenantContext::class)) {
                $ctx = app(\App\Core\Tenancy\TenantContext::class);
                if ($ctx->isInitialized()) {
                    if ($ctx->schoolId()) {
                        $builder->where('school_id', $ctx->schoolId());
                    } elseif (!app()->runningUnitTests()) {
                        // Fail-closed: return no rows if context is initialized without a school ID outside tests.
                        $builder->whereRaw('1 = 0');
                    }
                    return;
                }
            }

            // Skip session-based filtering when no web login session is active (e.g., login or CLI flows).
            if (!session('logged_in')) {
                return;
            }

            // Priority 2: Resolve the school ID from the legacy session or authenticated user.
            $authUser = auth()->hasUser() ? auth()->user() : null;
            $schoolId = session('school_id') ?? $authUser?->school_id;

            if ($schoolId) {
                $builder->where('school_id', $schoolId);
            } elseif (!app()->runningUnitTests()) {
                // Fail-closed: prevent cross-tenant leakage if a logged-in session lacks a school ID.
                $builder->whereRaw('1 = 0');
            }
        });
    }

    /**
     * Get the school that this user belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }

    /**
     * Get the student records linked to this user as a parent/guardian.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function children()
    {
        return $this->hasMany(\App\Modules\Academic\Models\Student::class, 'parent_user_id');
    }

    /**
     * Get all authorization roles assigned to this user via the `role_user` pivot table.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsToMany
     */
    public function roles()
    {
        return $this->belongsToMany(\App\Core\Models\Role::class, 'role_user', 'user_id', 'role_id');
    }

    /**
     * Determine whether the user holds a specific role by name.
     *
     * @param string $roleName The role name to check (e.g., 'Admin Sekolah').
     * @return bool
     */
    public function hasRole($roleName)
    {
        return $this->roles->contains('name', $roleName);
    }

    /**
     * Determine whether the user has already completed the onboarding product tour.
     *
     * @return bool
     */
    public function hasCompletedProductTour(): bool
    {
        return !is_null($this->tour_completed_at);
    }
}
