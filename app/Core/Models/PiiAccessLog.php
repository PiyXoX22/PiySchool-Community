<?php

namespace App\Core\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Request;

/**
 * Eloquent model for logging access to Personally Identifiable Information (PII).
 *
 * Supports privacy compliance (e.g., UU PDP / GDPR) by recording whenever a user
 * views, exports, or modifies sensitive personal data (such as student or staff
 * records), capturing the acting user, school, target entity, IP, user agent,
 * and optional reason.
 */
class PiiAccessLog extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'pii_access_logs';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'school_id',
        'user_id',
        'action',
        'target_type',
        'target_id',
        'ip_address',
        'user_agent',
        'reason',
    ];

    /**
     * Record an audit log entry for PII access.
     *
     * Automatically resolves the current school ID, authenticated user ID,
     * client IP address, and truncated user-agent header from the active request.
     *
     * @param string $action Description of the PII operation (e.g., "view", "export", "decrypt").
     * @param \Illuminate\Database\Eloquent\Model|string $targetType Target Eloquent model instance or class/type name.
     * @param int|string $targetId Primary key ID of the accessed target record.
     * @param string|null $reason Optional business justification for accessing the PII.
     * @return self The newly persisted PII access log record.
     */
    public static function log(string $action, Model|string $targetType, int|string $targetId, ?string $reason = null): self
    {
        // Resolve tenant and actor context from session first, falling back to Laravel auth.
        $schoolId = session('school_id') ?? auth()->user()?->school_id;
        $userId = auth()->id() ?? session('user_id');

        // Extract just the short class name (e.g., "Student") if an Eloquent model object was passed.
        $typeName = is_object($targetType) ? class_basename($targetType) : $targetType;

        // Persist the PII access event along with request metadata (capping user-agent to 500 chars).
        return self::create([
            'school_id' => $schoolId,
            'user_id' => $userId,
            'action' => $action,
            'target_type' => $typeName,
            'target_id' => (int) $targetId,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500),
            'reason' => $reason,
        ]);
    }

    /**
     * Get the user who accessed the PII record.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Get the school associated with this PII access event.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function school()
    {
        return $this->belongsTo(School::class, 'school_id');
    }
}
