<?php

namespace App\Core\Traits;

use Illuminate\Support\Str;

/**
 * Automatically assigns a UUID (Universally Unique Identifier) to Eloquent models.
 *
 * Any model that uses this trait will automatically receive a generated UUID v4
 * string in its `uuid` column right before it is inserted into the database,
 * provided that `uuid` has not already been set manually.
 */
trait HasUuid
{
    /**
     * Boot the HasUuid trait for the model.
     *
     * Laravel automatically invokes methods named `boot{TraitName}` when an
     * Eloquent model boots. We hook into the `creating` model event to
     * populate the `uuid` attribute if it is currently empty.
     *
     * @return void
     */
    protected static function bootHasUuid(): void
    {
        // Listen for the Eloquent "creating" event before the record is saved to the DB.
        static::creating(function ($model) {
            // Only generate a new UUID if one was not explicitly provided.
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
        });
    }
}
