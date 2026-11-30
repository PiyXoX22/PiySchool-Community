<?php

namespace App\Modules\Arsip\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Eloquent model representing an outgoing mail record (Surat Keluar).
 *
 * Automatically populates UUID and `school_id` during creation and enforces
 * multi-tenant isolation via a global `school` query scope.
 */
class OutgoingMail extends Model
{
    /** @var string Database table associated with this model. */
    protected $table = 'outgoing_mails';

    /** @var array<int, string> Attributes that are mass assignable. */
    protected $fillable = [
        'school_id',
        'uuid',
        'mail_number',
        'recipient',
        'mail_date',
        'subject',
        'file_path',
        'description'
    ];

    /**
     * Bootstrap model event listeners and multi-tenant global query scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Populate UUID and tenant school_id automatically if not explicitly supplied.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->school_id)) {
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? \App\Core\Models\School::first()?->id;
            }
        });

        // Restrict query results to the user's school unless the user is Super Admin.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Deny access to rows if no school_id is available outside unit tests.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }
}
