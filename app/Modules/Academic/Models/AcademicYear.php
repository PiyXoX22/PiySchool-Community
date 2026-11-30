<?php

namespace App\Modules\Academic\Models;

use App\Core\Traits\HasUuid;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * AcademicYear Model
 *
 * Represents a school academic year (e.g., "2025/2026") within the Academic module.
 * Supports soft deletes so historical academic records remain intact, and uses
 * multi-tenant global scoping to isolate data per school.
 */
class AcademicYear extends Model
{
    use SoftDeletes, HasUuid;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'academic_years';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'school_id',
        'name',
        'status'
    ];

    /**
     * Get all semesters belonging to this academic year.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function semesters()
    {
        // One academic year typically contains multiple semesters (e.g., Odd/Even).
        return $this->hasMany(Semester::class);
    }

    /**
     * Bootstrap the model and register the multi-tenant `school` global scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Automatically restrict queries to the active user's school for tenant isolation.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no authenticated session is active (e.g., CLI/seeders).
            if (!session('logged_in')) {
                return;
            }

            // Read the current user's role and resolve their school ID from session or auth user.
            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can view records across all schools; regular users are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    // Filter records to only those belonging to the user's school.
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows if a non-admin lacks a school ID.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }
}
