<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing school-wide or audience-targeted announcements (`announcements` table).
 *
 * Used to publish informational notices to specific groups (such as students,
 * teachers, parents, or all users) within a school, with an active/inactive flag
 * controlling visibility.
 */
class Announcement extends Model
{
    use HasFactory;

    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'announcements';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = ['school_id', 'title', 'content', 'target_audience', 'is_active', 'created_by'];

    /**
     * Attribute type casting definitions.
     * Ensures `is_active` is always treated as a native PHP boolean.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_active' => 'boolean',
    ];
}
