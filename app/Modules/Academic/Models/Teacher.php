<?php

namespace App\Modules\Academic\Models;

use App\Core\Traits\HasSearchableEncryptedAttributes;
use App\Core\Traits\HasUuid;
use App\Helpers\DataMasker;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Core\Models\User;

/**
 * Eloquent model representing a teacher employed at a school.
 *
 * Uses soft deletes, automatic UUID assignment (`HasUuid`), and AES-256 encrypted
 * searchable attributes (`HasSearchableEncryptedAttributes`) for the teacher's national
 * identity number (NIK), with masked output accessors for privacy compliance.
 */
class Teacher extends Model
{
    use SoftDeletes, HasUuid, HasSearchableEncryptedAttributes;

    /** @var string The database table associated with this model. */
    protected $table = 'teachers';

    /** @var array<int, string> Mass-assignable attributes for teacher profiles. */
    protected $fillable = [
        'school_id',
        'uuid',
        'user_id',
        'nik',
        'nik_hash',
        'nip',
        'gender',
        'phone',
        'address',
        'status'
    ];

    /**
     * Database-level AES-256 attribute encryption.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'nik' => 'encrypted',
    ];

    /**
     * Searchable encrypted fields with automatic blind-index hash synchronization.
     *
     * @var array<int, string>
     */
    protected array $searchableEncrypted = ['nik'];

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
     * Get the user account associated with this teacher.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get all classrooms for which this teacher serves as the homeroom teacher (wali kelas).
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function homeroomClassrooms()
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    /**
     * Get all courses taught by this teacher.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function courses()
    {
        return $this->hasMany(Course::class, 'teacher_id');
    }

    /** @var array<string, mixed> Default attribute values for new teacher instances. */
    protected $attributes = [
        'gender' => 'male',
        'status' => 'active',
    ];

    /**
     * Bootstrap the model and register creation defaults and the global school scope.
     *
     * Ensures `gender` and `status` fallback to safe defaults and isolates queries
     * by `school_id` for non-Super Admin users.
     *
     * @return void
     */
    protected static function booted()
    {
        // Populate default gender and status if empty values are passed during creation.
        static::creating(function ($teacher) {
            if (empty($teacher->gender)) {
                $teacher->gender = 'male';
            }
            if (empty($teacher->status)) {
                $teacher->status = 'active';
            }
        });

        // Register multi-tenant global scope to isolate teacher records per school.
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
}
