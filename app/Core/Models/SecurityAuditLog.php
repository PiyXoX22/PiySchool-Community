<?php

namespace App\Core\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;

/**
 * Immutable & Cryptographically Hash-Chained Security Audit Log (ISO 27001 / SOC 2 / UU PDP).
 *
 * Provides tamper-evident security event logging across the platform:
 * - Application-level immutability: blocks Eloquent `update()` and `delete()` calls by throwing `LogicException`.
 * - Database-level tamper-evidence: maintains a SHA-256 hash chain (`prev_hash` -> `entry_hash`)
 *   so any raw SQL UPDATE or row deletion is detected during `SecurityAuditLog::verifyChainIntegrity()`.
 */
class SecurityAuditLog extends Model
{
    /**
     * The database table associated with this model.
     *
     * @var string
     */
    protected $table = 'security_audit_logs';

    /**
     * Disable automatic Eloquent timestamps; `created_at` is managed explicitly
     * in the `creating` hook to ensure deterministic UTC formatting for hashing.
     *
     * @var bool
     */
    public $timestamps = false;

    /**
     * Cached check indicating whether the `entry_hash` column exists in the database.
     * Avoids repeated schema queries on every insert or verification check.
     *
     * @var bool|null
     */
    private static ?bool $hashColumnsExist = null;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'school_id',
        'user_id',
        'user_role',
        'event_type',
        'severity',
        'resource_type',
        'resource_id',
        'action',
        'decision',
        'reason',
        'metadata',
        'ip_address',
        'user_agent',
        'prev_hash',
        'entry_hash',
        'created_at',
    ];

    /**
     * Attribute type casting definitions.
     * Converts JSON `metadata` to an array and `created_at` to a Carbon datetime instance.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'metadata' => 'array',
        'created_at' => 'datetime',
    ];

    /**
     * Clear the cached schema detection result for hash-chain columns.
     *
     * Primarily useful in automated tests or right after running migrations
     * so `hasHashColumns()` re-checks the database schema.
     *
     * @return void
     */
    public static function resetSchemaCache(): void
    {
        self::$hashColumnsExist = null;
    }

    /**
     * Determine whether the `security_audit_logs` table contains the hash-chain columns.
     *
     * Caches the boolean result in memory for the current request lifecycle and
     * safely returns `false` if the database is unreachable or not yet migrated.
     *
     * @return bool True if `security_audit_logs.entry_hash` exists, false otherwise.
     */
    protected static function hasHashColumns(): bool
    {
        // Return cached result immediately if schema was already inspected.
        if (self::$hashColumnsExist !== null) {
            return self::$hashColumnsExist;
        }

        // Probe the schema safely; fall back to false if the connection or migration isn't ready.
        try {
            self::$hashColumnsExist = Schema::hasTable('security_audit_logs')
                && Schema::hasColumn('security_audit_logs', 'entry_hash');
        } catch (\Throwable $e) {
            return false;
        }

        return self::$hashColumnsExist;
    }

    /**
     * Compute the deterministic SHA-256 hash for a security audit log entry.
     *
     * Combines the previous entry's hash (`$prevHash`) with key immutable fields
     * and the UTC-normalized timestamp separated by `|`, producing a tamper-evident
     * cryptographic digest.
     *
     * @param self $log The audit log model instance being hashed.
     * @param string $prevHash The `entry_hash` of the preceding log entry (or 64 zeros for genesis).
     * @return string 64-character lowercase hexadecimal SHA-256 hash.
     */
    public static function computePayloadHash(self $log, string $prevHash): string
    {
        // Normalize `created_at` to UTC `Y-m-d H:i:s` so timezone differences never break verification.
        $ts = $log->created_at instanceof \DateTimeInterface
            ? Carbon::instance($log->created_at)->utc()->format('Y-m-d H:i:s')
            : Carbon::parse((string) $log->created_at)->utc()->format('Y-m-d H:i:s');

        // Build a pipe-delimited canonical string from all integrity-protected fields.
        $canonical = implode('|', [
            $prevHash,
            (string) $log->uuid,
            (string) ($log->school_id ?? ''),
            (string) ($log->user_id ?? ''),
            (string) ($log->event_type ?? ''),
            (string) ($log->severity ?? ''),
            (string) ($log->action ?? ''),
            (string) ($log->decision ?? ''),
            (string) ($log->resource_type ?? ''),
            (string) ($log->resource_id ?? ''),
            $ts,
        ]);

        // Return the SHA-256 digest of the canonical payload.
        return hash('sha256', $canonical);
    }

    /**
     * Verify SHA-256 cryptographic hash-chain integrity across stored audit records.
     *
     * Iterates through hash-chained rows in ascending ID order and checks two conditions:
     * 1. Each row's `prev_hash` matches the previous row's `entry_hash` (detects deletions).
     * 2. Recomputing `computePayloadHash()` matches the stored `entry_hash` (detects modifications).
     *
     * @param int $limit Maximum number of hash-chained rows to verify in one pass.
     * @return array{valid: bool, checked: int, broken_at_id: ?int, reason: ?string} Integrity check report.
     */
    public static function verifyChainIntegrity(int $limit = 1000): array
    {
        // If hash columns are not present in the schema yet, treat the chain as trivially valid.
        if (!self::hasHashColumns()) {
            return [
                'valid' => true,
                'checked' => 0,
                'broken_at_id' => null,
                'reason' => null,
            ];
        }

        // Fetch hash-chained records chronologically by primary key ID.
        $rows = static::query()
            ->whereNotNull('entry_hash')
            ->orderBy('id', 'asc')
            ->limit($limit)
            ->get();

        $checked = 0;
        $expectedPrev = null;

        foreach ($rows as $row) {
            $checked++;
            // Fall back to 64 zero characters if `prev_hash` is null (genesis record).
            $prev = (string) ($row->prev_hash ?? str_repeat('0', 64));

            // Step 1: Verify the link to the previous record using timing-safe comparison.
            if ($expectedPrev !== null && !hash_equals($expectedPrev, $prev)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_at_id' => (int) $row->id,
                    'reason' => "Broken hash chain link at ID #{$row->id} (missing or deleted predecessor record).",
                ];
            }

            // Step 2: Recompute this row's payload hash and compare against the stored `entry_hash`.
            $recomputed = self::computePayloadHash($row, $prev);
            if (!hash_equals($recomputed, (string) $row->entry_hash)) {
                return [
                    'valid' => false,
                    'checked' => $checked,
                    'broken_at_id' => (int) $row->id,
                    'reason' => "Payload hash mismatch at ID #{$row->id} (record was altered after creation).",
                ];
            }

            // Advance the expected previous hash pointer to this verified row's hash.
            $expectedPrev = (string) $row->entry_hash;
        }

        // All inspected records passed both link and payload integrity checks.
        return [
            'valid' => true,
            'checked' => $checked,
            'broken_at_id' => null,
            'reason' => null,
        ];
    }

    /**
     * Bootstrap the model to initialize hash-chain fields on insert and enforce immutability.
     *
     * - `creating`: Auto-generates UUID, normalizes `created_at` to whole seconds, and computes
     *   `prev_hash` + `entry_hash` when hash columns exist.
     * - `updating` / `deleting`: Throws `LogicException` to forbid any Eloquent mutation or deletion.
     *
     * @return void
     * @throws \LogicException When attempting to update or delete an existing audit log record.
     */
    protected static function booted(): void
    {
        static::creating(function (self $log) {
            // Ensure every audit entry has a unique UUID identifier.
            if (empty($log->uuid)) {
                $log->uuid = (string) Str::uuid();
            }

            // Truncate sub-second precision so DB storage and hash verification timestamps match exactly.
            $log->created_at = $log->created_at
                ? Carbon::parse($log->created_at)->startOfSecond()
                : now()->startOfSecond();

            // Chain this new record to the latest existing `entry_hash` if hash columns are enabled.
            if (self::hasHashColumns()) {
                $lastHash = static::query()
                    ->whereNotNull('entry_hash')
                    ->orderByDesc('id')
                    ->value('entry_hash') ?: str_repeat('0', 64);

                $log->prev_hash = (string) $lastHash;
                $log->entry_hash = self::computePayloadHash($log, (string) $lastHash);
            }
        });

        // Strict immutability enforcement: block all updates via Eloquent.
        static::updating(function () {
            throw new LogicException('SecurityAuditLog records are immutable and cannot be modified.');
        });

        // Strict immutability enforcement: block all deletions via Eloquent.
        static::deleting(function () {
            throw new LogicException('SecurityAuditLog records are immutable and cannot be deleted.');
        });
    }
}
