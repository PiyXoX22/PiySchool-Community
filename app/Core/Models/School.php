<?php

namespace App\Core\Models;

use App\Core\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Eloquent model representing a school tenant (`schools` table).
 *
 * Stores institutional profile details (name, subdomain, contact info, logo,
 * official letterhead/government header, headmaster details, signature path,
 * and active status). Automatically assigns a UUID via `HasUuid` and generates
 * a unique school code (`SCH-XXXXXX`) if none is provided during creation.
 */
class School extends Model
{
    use HasUuid;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'schools';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'code',
        'name',
        'subdomain',
        'address',
        'postal_code',
        'phone',
        'email',
        'logo',
        'government_header',
        'headmaster_name',
        'headmaster_nip',
        'signature_path',
        'status',
    ];

    /**
     * Bootstrap the model and register lifecycle event hooks.
     *
     * Automatically generates a unique-looking 6-character uppercase school code
     * prefixed with `SCH-` whenever a new school is created without an explicit code.
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function ($model) {
            // Assign a default random code (e.g., "SCH-A1B2C3") if the caller omitted it.
            if (empty($model->code)) {
                $model->code = 'SCH-' . strtoupper(Str::random(6));
            }
        });
    }

    /**
     * Get all user accounts belonging to this school.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function users()
    {
        return $this->hasMany(User::class, 'school_id');
    }
}
