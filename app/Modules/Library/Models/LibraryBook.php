<?php

namespace App\Modules\Library\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * Eloquent model representing a book in the School Library catalog.
 *
 * Automatically populates UUID, `school_id`, default category, and default author
 * on creation, normalizes legacy alias attributes on save, and enforces multi-tenant
 * isolation via a global `school` query scope.
 */
class LibraryBook extends Model
{
    /** @var string Database table associated with this model. */
    protected $table = 'library_books';

    /** @var array<int, string> Attributes that are mass assignable (including legacy aliases). */
    protected $fillable = [
        'school_id',
        'uuid',
        'category_id',
        'title',
        'author',
        'publisher',
        'publish_year',
        'isbn',
        'barcode',
        'total_copies',
        'available_copies',
        'location_rack',
        'status',
        // Legacy / alias field support
        'stock',
        'available_stock',
        'location_shelf',
        'cover_image'
    ];

    /**
     * Bootstrap model lifecycle hooks and multi-tenant global scope.
     *
     * @return void
     */
    protected static function booted()
    {
        // Populate default identifiers and fallback metadata when creating a new book.
        static::creating(function ($model) {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->school_id)) {
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? \App\Core\Models\School::first()?->id;
            }
            // Fall back to a per-school "Umum" category if category_id was not supplied.
            if (empty($model->category_id)) {
                $cat = LibraryBookCategory::firstOrCreate(
                    ['name' => 'Umum', 'school_id' => $model->school_id],
                    ['uuid' => (string) Str::uuid(), 'description' => 'Kategori Buku Umum']
                );
                $model->category_id = $cat->id;
            }
            if (empty($model->author)) {
                $model->author = 'Anonim';
            }
        });

        // Map legacy alias attributes to canonical column names before saving.
        static::saving(function ($model) {
            $attrs = $model->getAttributes();
            if (array_key_exists('stock', $attrs)) {
                if (!isset($attrs['total_copies'])) {
                    $model->total_copies = $attrs['stock'];
                }
                unset($model->stock);
            }
            if (array_key_exists('available_stock', $attrs)) {
                if (!isset($attrs['available_copies'])) {
                    $model->available_copies = $attrs['available_stock'];
                }
                unset($model->available_stock);
            }
            if (array_key_exists('location_shelf', $attrs)) {
                if (!isset($attrs['location_rack'])) {
                    $model->location_rack = $attrs['location_shelf'];
                }
                unset($model->location_shelf);
            }
            // Drop virtual cover_image attribute if passed, as it has no database column.
            if (array_key_exists('cover_image', $attrs)) {
                unset($model->cover_image);
            }
        });

        // Apply multi-tenant school filtering for authenticated non-Super Admin users.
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
                    // Fail closed outside unit tests if school context is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get the library category this book belongs to.
     *
     * @return BelongsTo
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(LibraryBookCategory::class, 'category_id');
    }

    /**
     * Get all borrowing transactions associated with this book.
     *
     * @return HasMany
     */
    public function borrowings(): HasMany
    {
        return $this->hasMany(LibraryBorrowing::class, 'book_id');
    }
}
