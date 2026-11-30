<?php

namespace App\Modules\Academic\Models;

use App\Core\Traits\HasSearchableEncryptedAttributes;
use App\Core\Traits\HasUuid;
use App\Helpers\DataMasker;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Eloquent model representing an enrolled student in a school.
 *
 * Uses soft deletes, automatic UUID generation (`HasUuid`), and AES-256 encrypted
 * searchable attributes (`HasSearchableEncryptedAttributes`) for sensitive personal
 * identity numbers (NIK and Family Card / No KK) in compliance with Indonesia's
 * Personal Data Protection Law (UU PDP).
 */
class Student extends Model
{
    use SoftDeletes, HasUuid, HasSearchableEncryptedAttributes;

    /** @var array<string, mixed> Default attribute values for new student instances. */
    protected $attributes = [
        'gender' => 'male',
        'status' => 'active',
    ];

    /**
     * Bootstrap the model and register lifecycle defaults and the global school scope.
     *
     * Ensures `gender` and `status` always have safe defaults before insert and isolates
     * all queries by `school_id` for non-Super Admin users.
     *
     * @return void
     */
    protected static function booted()
    {
        // Guarantee non-empty defaults on creation even if callers pass null or empty strings.
        static::creating(function ($student) {
            if (empty($student->gender)) {
                $student->gender = 'male';
            }
            if (empty($student->status)) {
                $student->status = 'active';
            }
        });

        // Register multi-tenant global scope to isolate student records per school.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no web session is logged in.
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Restrict non-Super Admin queries to the active school_id.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows when school_id cannot be resolved.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /** @var string The database table associated with this model. */
    protected $table = 'students';

    /** @var array<int, string> Mass-assignable attributes for student profiles and audit tracking. */
    protected $fillable = [
        'uuid',
        'school_id',
        'user_id',
        'parent_user_id',
        'classroom_id',
        'nik',
        'nik_hash',
        'no_kk',
        'no_kk_hash',
        'nisn',
        'nis',
        'gender',
        'birth_place',
        'birth_date',
        'status',
        'promotion_status',
        'created_by',
        'updated_by',
        'deleted_by'
    ];

    /**
     * Database-level AES-256 attribute encryption and date casting.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'nik' => 'encrypted',
        'no_kk' => 'encrypted',
        'birth_date' => 'date',
    ];

    /**
     * Searchable encrypted fields with automatic blind-index hash synchronization.
     *
     * @var array<int, string>
     */
    protected array $searchableEncrypted = ['nik', 'no_kk'];

    /**
     * Accessor returning a masked NIK string for safe UI display (UU PDP data masking).
     *
     * @return string
     */
    public function getMaskedNikAttribute(): string
    {
        return DataMasker::maskNik($this->nik);
    }

    /**
     * Accessor returning a masked Family Card number (No KK) for safe UI display.
     *
     * @return string
     */
    public function getMaskedNoKkAttribute(): string
    {
        return DataMasker::maskKk($this->no_kk);
    }

    /**
     * Get the user account associated with this student.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the parent/guardian user account linked to this student.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function parent()
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    /**
     * Get the classroom in which this student is currently enrolled.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function classroom()
    {
        return $this->belongsTo(Classroom::class, 'classroom_id');
    }

    /**
     * Get the school (tenant) that this student belongs to.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        return $this->belongsTo(\App\Core\Models\School::class, 'school_id');
    }

    /**
     * Get all academic grade records belonging to this student.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function grades()
    {
        return $this->hasMany(\App\Modules\Academic\Models\Grade::class, 'student_id');
    }

    /**
     * Get all polymorphic attendance records for this student.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function attendances()
    {
        return $this->morphMany(\App\Modules\Academic\Models\Attendance::class, 'attendable');
    }
}
