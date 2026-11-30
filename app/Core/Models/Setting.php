<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Eloquent model representing a key-value application setting.
 *
 * Stores global or system-wide configuration entries in the `settings` table
 * so administrators can persist runtime preferences in the database.
 */
class Setting extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'settings';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'key',
        'value'
    ];
}
