<?php

namespace App\Modules\Arsip\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use App\Core\Models\User;

/**
 * Eloquent model representing a stored digital archive document.
 *
 * Handles automatic UUID/tenant/date defaults, legacy virtual attribute mapping
 * on save, and multi-tenant isolation through a global `school` scope.
 */
class ArchiveDocument extends Model
{
    /** @var string Database table associated with this model. */
    protected $table = 'archive_documents';

    /** @var array<int, string> Attributes that are mass assignable. */
    protected $fillable = [
        'school_id',
        'uuid',
        'category_id',
        'title',
        'document_number',
        'document_date',
        'file_path',
        'file_size',
        'file_extension',
        'description',
        'tags',
        'uploaded_by'
    ];

    /**
     * Bootstrap model lifecycle hooks and multi-tenant global query scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Populate default UUID, school_id, and today's date if omitted during creation.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->school_id)) {
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? \App\Core\Models\School::first()?->id;
            }
            if (empty($model->document_date)) {
                $model->document_date = now()->toDateString();
            }
        });

        // Normalize legacy/virtual attributes before persisting to the database.
        static::saving(function ($model) {
            $attrs = $model->getAttributes();
            // Map legacy `document_number` input onto `reference_number` and remove virtual fields.
            if (array_key_exists('document_number', $attrs)) {
                if (!isset($attrs['reference_number'])) {
                    $model->reference_number = $attrs['document_number'];
                }
                unset($model->document_number);
            }
            if (array_key_exists('file_size', $attrs)) {
                unset($model->file_size);
            }
            if (array_key_exists('file_extension', $attrs)) {
                unset($model->file_extension);
            }
        });

        // Enforce tenant isolation by filtering rows to the active school_id for non-Super Admins.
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
                    // Prevent cross-tenant leaks when tenant context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get the archive category that this document belongs to.
     *
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ArchiveCategory::class, 'category_id');
    }

    /**
     * Get the User account that uploaded this archive document.
     *
     * @return BelongsTo
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
