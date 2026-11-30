<?php

namespace App\Modules\Academic\Models;

use App\Core\Traits\HasUuid;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Eloquent model representing an academic subject (e.g., Mathematics, Web Programming).
 *
 * Uses soft deletes, automatic UUID assignment (`HasUuid`), and a global school
 * scope so each tenant manages its own subject catalog.
 */
class Subject extends Model
{
    use SoftDeletes, HasUuid;

    /** @var string The database table associated with this model. */
    protected $table = 'subjects';

    /** @var array<int, string> Mass-assignable attributes for subjects. */
    protected $fillable = [
        'school_id',
'uuid',
        'code',
        'name'
    ];

    /**
     * Bootstrap the model and register the multi-tenant global school scope.
     *
     * Restricts queries to the logged-in user's school unless the user is a Super Admin.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no web session is logged in.
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Isolate subject records by school_id for non-Super Admin users.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows when school_id cannot be determined.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
