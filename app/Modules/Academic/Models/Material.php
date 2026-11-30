<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Eloquent model representing learning materials uploaded for an academic course.
 *
 * A material belongs to a specific course and school (tenant), can store rich-text
 * content or an attached file path, and automatically receives a UUID upon creation.
 */
class Material extends Model
{
    /** @var string The database table associated with this model. */
    protected $table = 'materials';

    /** @var array<int, string> Mass-assignable attributes for learning materials. */
    protected $fillable = [
        'school_id',
'uuid',
        'course_id',
        'title',
        'content',
        'file_path'
    ];

    /**
     * Register Eloquent model boot hooks.
     *
     * Automatically assigns a unique UUID before inserting a new material record
     * if one was not explicitly provided.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Ensure every new material gets a public-safe UUID identifier on creation.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Get the course that this learning material belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function course()
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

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

            // Isolate records by school_id for all non-Super Admin users.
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
