<?php

namespace App\Core\Security;

use App\Core\Models\SecurityAuditLog;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Immutable Security & Authorization Observability Logger.
 *
 * Records:
 * - Authorization denials (403 / Policy Denied)
 * - Super Admin Break-Glass sensitive cross-tenant actions
 * - Critical security & financial mutations (role changes, salary updates, RAB approvals, fee waivers, branch switches)
 */
class SecurityAuditService
{
    /**
     * In-memory cache indicating whether the `security_audit_logs` table exists.
     *
     * @var bool|null
     */
    private static ?bool $tableExistsCache = null;

    /**
     * Check whether security audit logs can be persisted to the database.
     *
     * Caches the table existence check to avoid repeated schema queries per request/worker.
     *
     * @return bool
     */
    protected function canPersist(): bool
    {
        if (self::$tableExistsCache !== null) {
            return self::$tableExistsCache;
        }

        try {
            self::$tableExistsCache = Schema::hasTable('security_audit_logs');
        } catch (\Throwable $e) {
            return false;
        }

        return self::$tableExistsCache;
    }

    /**
     * Clear the cached schema existence state (useful in tests or after migrations).
     *
     * @return void
     */
    public static function resetSchemaCache(): void
    {
        self::$tableExistsCache = null;
        SecurityAuditLog::resetSchemaCache();
    }

    /**
     * Persist an immutable security audit log entry with actor, resource, and request context.
     *
     * @param string $eventType High-level event category (e.g., 'authorization_denied', 'sensitive_mutation').
     * @param string $action The specific ability or action attempted/performed.
     * @param string $decision Outcome decision ('allowed', 'denied', or 'break_glass').
     * @param User|null $user Optional acting user; defaults to the currently authenticated user.
     * @param mixed $resource Optional affected Eloquent model or resource name string.
     * @param string|null $reason Optional human-readable explanation or denial reason.
     * @param string $severity Log severity level ('info', 'warning', 'critical').
     * @param array<string, mixed> $metadata Optional structured extra context stored as JSON.
     * @return SecurityAuditLog|null The created audit log record, or null if skipped/failed.
     */
    public function record(
        string $eventType,
        string $action,
        string $decision = 'allowed',
        ?User $user = null,
        mixed $resource = null,
        ?string $reason = null,
        string $severity = 'info',
        array $metadata = []
    ): ?SecurityAuditLog {
        try {
            // Skip persistence safely if the audit log table is unavailable (e.g., fresh install).
            if (!$this->canPersist()) {
                return null;
            }

            $ac = app(AccessControlService::class);
            $actor = $user ?? (auth()->hasUser() ? auth()->user() : null);

            $resourceType = null;
            $resourceId = null;
            $resourceSchoolId = null;

            // Extract class name, primary key, and school ID if the target resource is an Eloquent model.
            if ($resource instanceof Model) {
                $resourceType = $resource::class;
                $resourceId = (string) $resource->getKey();
                if (isset($resource->school_id) && $resource->school_id) {
                    $resourceSchoolId = (int) $resource->school_id;
                }
            } elseif (is_string($resource)) {
                $resourceType = $resource;
            }

            // Resolve school context and actor role(s) for traceability.
            $schoolId = $resourceSchoolId ?? ($actor ? $ac->activeSchoolId($actor) : null);
            $userRole = $actor ? implode(',', $ac->resolveRoles($actor)) : null;

            // Capture HTTP request metadata when running inside a web/API request.
            $req = app()->bound('request') ? request() : null;

            // Create the immutable log entry, truncating string fields to fit column limits safely.
            return SecurityAuditLog::create([
                'school_id' => $schoolId,
                'user_id' => $actor?->id,
                'user_role' => $userRole ? mb_substr($userRole, 0, 100) : null,
                'event_type' => $eventType,
                'severity' => $severity,
                'resource_type' => $resourceType ? mb_substr($resourceType, 0, 150) : null,
                'resource_id' => $resourceId ? mb_substr($resourceId, 0, 64) : null,
                'action' => mb_substr($action, 0, 100),
                'decision' => $decision,
                'reason' => $reason,
                'metadata' => empty($metadata) ? null : $metadata,
                'ip_address' => $req?->ip(),
                'user_agent' => $req ? mb_substr((string) $req->userAgent(), 0, 500) : null,
            ]);
        } catch (\Throwable $e) {
            // Never break primary business flows if audit logging fails; write a warning instead.
            Log::warning('SecurityAuditService write failed: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Record an authorization denial event (e.g., policy rejection or 403 Forbidden).
     *
     * @param User $user The user whose action was denied.
     * @param string $ability The denied ability or permission name.
     * @param mixed $resource Optional target model or resource name.
     * @param string|null $reason Optional explanation for the denial.
     * @return SecurityAuditLog|null
     */
    public function logDenied(User $user, string $ability, mixed $resource = null, ?string $reason = null): ?SecurityAuditLog
    {
        return $this->record(
            eventType: 'authorization_denied',
            action: $ability,
            decision: 'denied',
            user: $user,
            resource: $resource,
            reason: $reason,
            severity: 'warning'
        );
    }

    /**
     * Record a critical Super Admin break-glass override event.
     *
     * @param User $user The Super Admin performing the override.
     * @param string $ability The sensitive ability invoked.
     * @param mixed $resource Optional target model or resource name.
     * @return SecurityAuditLog|null
     */
    public function logSuperAdminBreakGlass(User $user, string $ability, mixed $resource = null): ?SecurityAuditLog
    {
        return $this->record(
            eventType: 'super_admin_break_glass',
            action: $ability,
            decision: 'break_glass',
            user: $user,
            resource: $resource,
            reason: 'Super Admin accessed sensitive tenant action via global override',
            severity: 'critical'
        );
    }

    /**
     * Record a sensitive security, administrative, or financial state mutation.
     *
     * @param string $action Name of the mutation performed (e.g., 'role_updated', 'fee_waived').
     * @param User|null $user Optional acting user; defaults to the authenticated user.
     * @param mixed $resource Optional affected model or resource identifier.
     * @param array<string, mixed> $metadata Optional extra details about the change.
     * @param string $severity Severity level ('info', 'warning', 'critical').
     * @return SecurityAuditLog|null
     */
    public function logSensitiveMutation(string $action, ?User $user = null, mixed $resource = null, array $metadata = [], string $severity = 'info'): ?SecurityAuditLog
    {
        return $this->record(
            eventType: 'sensitive_mutation',
            action: $action,
            decision: 'allowed',
            user: $user,
            resource: $resource,
            reason: null,
            severity: $severity,
            metadata: $metadata
        );
    }
}
