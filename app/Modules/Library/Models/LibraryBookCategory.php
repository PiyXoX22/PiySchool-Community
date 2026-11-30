<?php

namespace App\Modules\Library\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Eloquent model representing a book category in the Library module.
 *
 * Maps to the `library_categories` table and automatically handles:
 * - Generating a unique UUID when a category is created.
 * - Assigning the active school tenant (`school_id`) on creation.
 * - Filtering queries by the logged-in user's school (multi-tenancy isolation).
 */
class LibraryBookCategory extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'library_categories';

    /**
     * The attributes that are mass-assignable when creating or updating a category.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'uuid',
        'name',
        'description'
    ];

    /**
     * Register model lifecycle hooks and global query scopes.
     *
     * Runs automatically when the model boots to enforce UUID generation
     * and multi-tenant school isolation on every query.
     *
     * @return void
     */
    protected static function booted()
    {
        // Automatically fill in uuid and school_id before inserting a new record.
        static::creating(function ($model) {
            // Generate a UUID string if one was not explicitly provided.
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            // Fall back to the session school, authenticated user's school, or first available school.
            if (empty($model->school_id)) {
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? \App\Core\Models\School::first()?->id;
            }
        });

        // Apply a global scope so users only see categories belonging to their school.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Skip tenant filtering when no user session is active (e.g., CLI or seeding).
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Super Admins can view categories across all schools; all other roles are scoped.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning zero rows if a non-admin user has no school_id.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get all library books that belong to this category.
     *
     * @return HasMany<LibraryBook, $this>
     */
    public function books(): HasMany
    {
        // Link `library_books.category_id` back to this category's primary key.
        return $this->hasMany(LibraryBook::class, 'category_id');
    }
}
