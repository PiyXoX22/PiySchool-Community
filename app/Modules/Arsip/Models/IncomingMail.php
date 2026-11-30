<?php

namespace App\Modules\Arsip\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Eloquent model representing an incoming mail record (Surat Masuk).
 *
 * Automatically assigns UUID and `school_id` upon creation and applies a
 * multi-tenant `school` global scope for authenticated sessions.
 */
class IncomingMail extends Model
{
    /** @var string Database table associated with this model. */
    protected $table = 'incoming_mails';

    /** @var array<int, string> Attributes that are mass assignable. */
    protected $fillable = [
        'school_id',
        'uuid',
        'mail_number',
        'sender',
        'mail_date',
        'received_date',
        'subject',
        'file_path',
        'description'
    ];

    /**
     * Bootstrap model lifecycle events and multi-tenant global scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Auto-generate UUID and resolve default school_id when creating a record.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->school_id)) {
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? \App\Core\Models\School::first()?->id;
            }
        });

        // Apply tenant scoping for non-Super Admin users when logged in.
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
                    // Fail closed if tenant context cannot be determined.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }
}
