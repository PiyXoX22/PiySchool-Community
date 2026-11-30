<?php

namespace App\Modules\Academic\Models;

use App\Core\Traits\HasUuid;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Department Model
 *
 * Represents an academic department or vocational major (e.g., RPL, TKJ)
 * within a school. Groups related classrooms together and enforces school-level
 * tenant isolation via a global query scope.
 */
class Department extends Model
{
    use HasUuid;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'departments';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'school_id',
        'name',
        'code',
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

            // Super Admins can access departments across all schools; other roles are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter departments by the active user's school ID.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed outside unit tests if no school ID is available.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get all classrooms that belong to this department.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function classrooms()
    {
        // One department can contain many classrooms.
        return $this->hasMany(Classroom::class);
    }
}
