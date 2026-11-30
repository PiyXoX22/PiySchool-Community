<?php

namespace App\Core\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Centralized cache management helper for tenant-scoped operational data.
 *
 * Provides methods to invalidate cached dashboard counters and metrics
 * whenever underlying school records (students, teachers, classes, etc.) change.
 */
class CacheService
{
    /**
     * Invalidate cached operational metrics for the active school.
     *
     * @param int|string|null $schoolId The school ID whose cached dashboard metrics should be cleared.
     * @return void
     */
    public static function clearTenantMetrics($schoolId): void
    {
        // Guard against missing school IDs so we do not touch invalid cache keys.
        if (!$schoolId) {
            return;
        }

        try {
            // List all dashboard metric cache keys scoped to this school.
            $keys = [
                "tenant_{$schoolId}_metric_siswa",
                "tenant_{$schoolId}_metric_guru",
                "tenant_{$schoolId}_metric_kelas",
                "tenant_{$schoolId}_metric_library",
                "tenant_{$schoolId}_metric_arsip",
            ];

            // Remove each metric key so the next dashboard load recalculates fresh totals.
            foreach ($keys as $key) {
                Cache::forget($key);
            }
        } catch (\Throwable $e) {
            // Log cache driver failures without interrupting the user's primary request.
            Log::warning("Failed clearing school metrics cache for School ID {$schoolId}: " . $e->getMessage());
        }
    }
}
