<?php

namespace App\Modules\Library\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use App\Core\Models\User;

/**
 * Eloquent model representing a book borrowing transaction in the Library module.
 *
 * Maps to the `library_borrowings` table and tracks which member borrowed
 * which book, along with borrow/due/return dates, loan status, and late fines.
 * Includes automatic UUID assignment and multi-tenant `school_id` scoping.
 */
class LibraryBorrowing extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'library_borrowings';

    /**
     * The attributes that are mass-assignable when creating or updating a borrowing record.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'uuid',
        'book_id',
        'member_id',
        'borrow_date',
        'due_date',
        'return_date',
        'status',
        'fine_amount'
    ];

    /**
     * Register model lifecycle hooks and global query scopes.
     *
     * Runs automatically when the model boots to populate missing identifiers
     * and enforce school-level multi-tenancy isolation.
     *
     * @return void
     */
    protected static function booted()
    {
        // Populate uuid and school_id automatically before saving a new borrowing record.
        static::creating(function ($model) {
            // Generate a UUID string if one was not explicitly provided.
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            // Resolve school_id from session, authenticated user, related book, or default school.
            if (empty($model->school_id)) {
                $model->school_id = session('school_id') ?? auth()->user()?->school_id ?? $model->book?->school_id ?? \App\Core\Models\School::first()?->id;
            }
        });

        // Apply a global scope so users only see borrowing records for their own school.
        static::addGlobalScope('school', function (\Illuminate\Database\Eloquent\Builder $builder) {
            // Do not restrict queries if there is no active logged-in session.
            if (!session('logged_in')) {
                return;
            }

            $role = session('role');
            $schoolId = session('school_id') ?? auth()->user()?->school_id;

            // Only Super Admins can access borrowing records across all schools.
            if ($role !== 'Super Admin') {
                if ($schoolId) {
                    $builder->where('school_id', $schoolId);
                } elseif (!app()->runningUnitTests()) {
                    // Fail closed by returning an empty result set when school_id is missing.
                    $builder->whereRaw('1 = 0');
                }
            }
        });
    }

    /**
     * Get the book associated with this borrowing transaction.
     *
     * @return BelongsTo<LibraryBook, $this>
     */
    public function book(): BelongsTo
    {
        // Foreign key `book_id` references the `library_books` table.
        return $this->belongsTo(LibraryBook::class, 'book_id');
    }

    /**
     * Get the user (student, teacher, or staff member) who borrowed the book.
     *
     * @return BelongsTo<User, $this>
     */
    public function member(): BelongsTo
    {
        // Foreign key `member_id` references the `users` table.
        return $this->belongsTo(User::class, 'member_id');
    }
}
