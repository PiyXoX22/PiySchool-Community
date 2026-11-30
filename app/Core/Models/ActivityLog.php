<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing general user activity logs (`activity_logs` table).
 *
 * Stores human-readable descriptions of user actions (e.g., logins, exports,
 * profile updates) along with optional JSON metadata and client IP addresses.
 * Automatically enforces multi-tenant school isolation via a global scope so
 * non-Super Admin users only view activity logs belonging to their own school.
 */
class ActivityLog extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'activity_logs';

    /**
     * Disable automatic `created_at` and `updated_at` management because
     * the table uses a database-default `created_at` column with no `updated_at`.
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
        'description',
        'properties',
        'ip_address'
    ];

    /**
     * Attribute type casting definitions.
     * Automatically converts the JSON `properties` column into a PHP array.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'properties' => 'array'
    ];

    /**
     * Get the user who performed the logged activity.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Bootstrap the model and register the multi-tenant `school` global query scope.
     *
     * Ensures that authenticated non-Super Admin users can only query activity logs
     * belonging to their active school. If no school context is available outside
     * unit tests, the scope forces an empty result set (`1 = 0`) as a fail-safe.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip scoping for unauthenticated requests or CLI/seeder contexts without a login session.
            if (!session('logged_in')) {
                return;
            }

            // Read the active role and resolve the current school ID from session or authenticated user.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can inspect logs across all schools; everyone else is tenant-restricted.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Restrict query results to records matching the user's school.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed if school_id is missing in production/web context to prevent data leaks.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
