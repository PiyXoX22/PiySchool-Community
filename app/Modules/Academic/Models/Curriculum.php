<?php

namespace App\Modules\Academic\Models;

use App\Core\Traits\HasUuid;

use Illuminate\Database\Eloquent\Model;

/**
 * Curriculum Model
 *
 * Represents an educational curriculum standard (e.g., "Kurikulum Merdeka")
 * configured for a school, identified by a code, name, and active status.
 */
class Curriculum extends Model
{
    use HasUuid;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'curriculums';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'uuid',
        'code',
        'name',
        'status'
    ];

    /**
     * Bootstrap the model and register the multi-tenant `school` global scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Automatically restrict queries to the active user's school for tenant isolation.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no authenticated session is active.
            if (!session('logged_in')) {
                return;
            }

            // Read the user's role and resolve their school ID from session or auth user.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can view curriculums across all schools; other users are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter curriculums by the current user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

}
