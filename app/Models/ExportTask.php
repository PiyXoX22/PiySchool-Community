<?php

namespace App\Models;

use App\Core\Traits\HasUuid;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Eloquent model representing a background data export task (e.g., PDF or Excel reports).
 *
 * Tracks who requested the export, which school it belongs to, its processing status,
 * the generated file location, and any error details if the export failed.
 */
class ExportTask extends Model
{
    use HasFactory, HasUuid;

    /**
     * Attributes that can be mass-assigned when creating or updating an export task.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'user_id',
        'school_id',
        'type',
        'model_name',
        'title',
        'file_path',
        'file_name',
        'status',
        'error_message',
    ];

    /**
     * Get the user who initiated this export task.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        // Link back to the core User model via the user_id foreign key.
        return $this->belongsTo(\App\Core\Models\User::class, 'user_id');
    }

    /**
     * Get the school (tenant) that owns this export task.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        // Link back to the School model to support multi-tenant isolation.
        return $this->belongsTo(\App\Core\Models\School::class, 'school_id');
    }

    /**
     * Check whether the export task has finished successfully and the file is ready.
     *
     * @return bool
     */
    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    /**
     * Check whether the export task terminated with an error.
     *
     * @return bool
     */
    public function isFailed(): bool
    {
        return $this->status === 'failed';
    }

    /**
     * Check whether the export task is still queued or currently being processed.
     *
     * @return bool
     */
    public function isPending(): bool
    {
        // Both 'pending' (waiting in queue) and 'processing' (actively running) are incomplete states.
        return in_array($this->status, ['pending', 'processing']);
    }
}
