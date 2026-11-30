<?php

namespace App\Core\Traits;

use App\Services\Security\BlindIndexService;
use Illuminate\Database\Eloquent\Builder;

/**
 * Eloquent trait enabling exact-match lookups on encrypted database attributes.
 *
 * Because Laravel's `encrypted` cast produces randomized ciphertext each time,
 * encrypted columns cannot be queried directly with `WHERE column = value`.
 * This trait automatically computes a deterministic HMAC blind index (`<field>_hash`)
 * whenever the model is saved and provides a `whereEncrypted()` query scope.
 */
trait HasSearchableEncryptedAttributes
{
    /**
     * Boot the trait and register the saving listener to auto-generate blind indexes.
     *
     * @return void
     */
    public static function bootHasSearchableEncryptedAttributes(): void
    {
        // Hook into model saving (both create and update) to keep blind index hashes synchronized.
        static::saving(function ($model) {
            $searchableFields = $model->getSearchableEncryptedFields();

            foreach ($searchableFields as $field) {
                $hashField = $field . '_hash';

                // Recompute the HMAC blind index only if the encrypted field is present or modified.
                if (array_key_exists($field, $model->getAttributes()) || $model->isDirty($field)) {
                    $plainValue = $model->{$field};
                    $model->{$hashField} = BlindIndexService::hash($plainValue);
                }
            }
        });
    }

    /**
     * Default list of encrypted fields that have blind index counterparts.
     * Override `$searchableEncrypted` in the model if needed.
     *
     * @return array<int, string>
     */
    public function getSearchableEncryptedFields(): array
    {
        return property_exists($this, 'searchableEncrypted') 
            ? $this->searchableEncrypted 
            : ['nik', 'no_kk'];
    }

    /**
     * Query scope to search by plaintext value using the blind index HMAC column.
     *
     * @param Builder $query The Eloquent query builder instance.
     * @param string $field The base encrypted attribute name (without `_hash`).
     * @param string|null $value The plaintext value to hash and match against.
     * @return Builder
     */
    public function scopeWhereEncrypted(Builder $query, string $field, ?string $value): Builder
    {
        $hashField = $field . '_hash';
        $hashed = BlindIndexService::hash($value);

        return $query->where($hashField, $hashed);
    }
}
