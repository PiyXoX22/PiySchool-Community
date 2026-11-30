<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing model-level data change audit logs (`audit_logs` table).
 *
 * Tracks create, update, and delete events on auditable Eloquent models,
 * preserving snapshots of `old_values` and `new_values` along with the acting
 * user's ID, IP address, and browser user agent. Includes a global `school`
 * scope for multi-tenant isolation.
 */
class AuditLog extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'audit_logs';

    /**
     * Disable automatic `created_at` and `updated_at` timestamps because
     * audit logs are append-only and rely on the database `created_at` default.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'user_id',
        'event',
        'auditable_type',
        'auditable_id',
        'old_values',
        'new_values',
        'ip_address',
        'user_agent'
    ];

    /**
     * Attribute type casting definitions.
     * Converts JSON snapshots of before/after model states into PHP arrays.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Get the user responsible for triggering the audited event.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Bootstrap the model and apply the multi-tenant `school` global query scope.
     *
     * Prevents non-Super Admin users from reading audit logs belonging to other
     * schools. Fails closed (`1 = 0`) if a tenant-scoped session has no `school_id`
     * outside unit testing.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when there is no active logged-in session.
            if (!session('logged_in')) {
                return;
            }

            // Determine the current user's role and school context.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins have cross-tenant visibility; other roles are restricted to their school.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Scope query to the authenticated user's school.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Block access when school context cannot be resolved outside unit tests.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
