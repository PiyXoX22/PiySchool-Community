<?php

namespace App\Modules\Arsip\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Eloquent model representing a category for digital archive documents.
 *
 * Automatically assigns a UUID and `school_id` on creation, and enforces
 * multi-tenant isolation via a global `school` query scope.
 */
class ArchiveCategory extends Model
{
    /** @var string Database table associated with this model. */
    protected $table = 'archive_categories';

    /** @var array<int, string> Attributes that are mass assignable. */
    protected $fillable = [
        'school_id',
        'uuid',
        'name',
        'description'
    ];

    /**
     * Bootstrap model event hooks and multi-tenant global scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Populate default UUID and tenant school_id before inserting a new record.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->school_id)) {
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? \App\Core\Models\School::first()?->id;
            }
        });

        // Restrict queries to the logged-in user's school unless they are Super Admin.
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
                    // Fail closed when no school_id is present outside unit tests.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get all archive documents belonging to this category.
     *
     * @return HasMany
     */
    public function documents(): HasMany
    {
        return $this->hasMany(ArchiveDocument::class, 'category_id');
    }
}
