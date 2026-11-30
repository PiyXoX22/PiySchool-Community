<?php

namespace App\Modules\Academic\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use App\Core\Models\School;
use App\Core\Models\User;

/**
 * Eloquent model representing daily attendance records for teachers and school staff.
 *
 * Stores check-in/check-out times, attendance status, capture method (e.g., manual, QR, IP),
 * IP address metadata, and which user recorded the entry, all scoped per school.
 */
class StaffAttendance extends Model
{
    /** @var string The database table associated with this model. */
    protected $table = 'staff_attendances';

    /** @var array<int, string> Mass-assignable attributes for staff attendance logs. */
    protected $fillable = [
        'school_id',
        'uuid',
        'user_id',
        'date',
        'check_in_time',
        'check_out_time',
        'status',
        'notes',
        'ip_address',
        'method',
        'recorded_by',
    ];

    /** @var array<string, string> Attribute type casts. */
    protected $casts = [
    ];

    /**
     * Register Eloquent model boot hooks.
     *
     * Automatically generates a UUID when creating a new staff attendance record
     * if none has been set yet.
     *
     * @return void
     */
    protected static function boot()
    {
        parent::boot();

        // Populate UUID automatically before inserting into the database.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }

    /**
     * Bootstrap the model and register the multi-tenant global school scope.
     *
     * Qualifies `staff_attendances.school_id` explicitly to avoid ambiguous column
     * errors when joining with users or other tenant-scoped tables.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('school', function (Builder $builder) {
            // Skip tenant filtering when no web session is logged in.
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Restrict non-Super Admin queries to the active school using a table-qualified column.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('staff_attendances.school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows when school_id cannot be resolved.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get the school that this attendance record belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        return $this->belongsTo(School::class);
    }

    /**
     * Get the staff/teacher user whose attendance is being tracked.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the admin or operator user who recorded or updated this attendance entry.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
