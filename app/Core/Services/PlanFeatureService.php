<?php

namespace App\Core\Services;

use App\Modules\Academic\Models\Student;
use Illuminate\Http\Request;

/**
 * Community Edition plan feature stub.
 *
 * PiySchool Community Edition operates in Single-School self-hosted mode
 * with no paywalls, subscription locks, or artificial student quotas.
 * Preserves the PlanFeatureService interface so shared modules can query
 * plan metadata and student counts consistently.
 */
class PlanFeatureService
{
    /** @var string Identifier key for the Community Edition plan. */
    public const PLAN_COMMUNITY = 'community';

    /** @var string Alias mapped to the Community Edition plan. */
    public const PLAN_FREE = 'community';

    /** @var string Alias mapped to the Community Edition plan. */
    public const PLAN_STARTER = 'community';

    /** @var string Alias mapped to the Community Edition plan. */
    public const PLAN_STANDARD = 'community';

    /** @var string Alias mapped to the Community Edition plan. */
    public const PLAN_ENTERPRISE = 'community';

    /**
     * Normalize any legacy or requested plan identifier to the Community plan key.
     *
     * @param string|null $plan Optional plan identifier string.
     * @return string
     */
    public static function normalizePlan(?string $plan): string
    {
        return self::PLAN_COMMUNITY;
    }

    /**
     * Return the available plan definitions for Community Edition.
     *
     * @param int|string|null $schoolId Optional school identifier (unused in Community Edition).
     * @return array<string, array<string, mixed>>
     */
    public static function getPlans($schoolId = null): array
    {
        return [
            self::PLAN_COMMUNITY => [
                'key' => self::PLAN_COMMUNITY,
                'name' => 'Community Edition',
                'badge' => 'Open Source (AGPL-3.0)',
                'tier' => 1,
                'max_students' => null,
                'allows_overage' => true,
                'extra_student_price' => 0,
                'price' => 0.00,
                'price_formatted' => 'Gratis',
                'description' => 'Versi Open Source Single-School tanpa batas kuota siswa.',
                'locked_routes' => [],
                'required_for' => null,
            ],
        ];
    }

    /**
     * Get the active plan details and subscription status for a school.
     *
     * @param int|string|null $schoolId Optional school identifier.
     * @return array<string, mixed>
     */
    public static function getSchoolPlanDetails($schoolId = null): array
    {
        $plans = self::getPlans($schoolId);
        $details = $plans[self::PLAN_COMMUNITY];
        $details['is_active_subscription'] = true;
        $details['subscription'] = null;

        return $details;
    }

    /**
     * Get the maximum allowed student count for the school (`null` means unlimited).
     *
     * @param int|string|null $schoolId Optional school identifier.
     * @return int|null
     */
    public static function getMaxStudents($schoolId = null): ?int
    {
        return null;
    }

    /**
     * Count the number of students currently registered under the school.
     *
     * @param int|string|null $schoolId Optional school ID; falls back to session or authenticated user.
     * @return int
     */
    public static function getCurrentStudentCount($schoolId = null): int
    {
        // Resolve the target school ID from parameter, session, or current user.
        $schoolId = $schoolId ?? session('school_id') ?? auth()->user()?->school_id;
        if (!$schoolId) {
            return 0;
        }

        // Bypass the global scope and explicitly filter by the resolved school ID.
        return Student::withoutGlobalScope('school')
            ->where('school_id', $schoolId)
            ->count();
    }

    /**
     * Determine whether the school can add new students (always true in Community Edition).
     *
     * @param int|string|null $schoolId Optional school identifier.
     * @param int $quantity Number of students being added.
     * @return bool
     */
    public static function canAddStudent($schoolId = null, int $quantity = 1): bool
    {
        return true;
    }

    /**
     * Build a summary of student quota usage for display in dashboards or settings.
     *
     * @param int|string|null $schoolId Optional school identifier.
     * @return array<string, mixed>
     */
    public static function getStudentQuotaInfo($schoolId = null): array
    {
        $current = self::getCurrentStudentCount($schoolId);

        return [
            'plan_key' => self::PLAN_COMMUNITY,
            'plan_name' => 'Community Edition',
            'current' => $current,
            'max' => null,
            'max_formatted' => 'Unlimited',
            'allows_overage' => true,
            'extra_students' => 0,
            'extra_student_price' => 0,
            'estimated_overage_monthly' => 0,
            'is_full' => false,
            'percentage' => 0,
            'remaining' => null,
            'is_active_subscription' => true,
        ];
    }

    /**
     * Evaluate whether a route is blocked by a subscription plan (always allowed in Community Edition).
     *
     * @param int|string|null $schoolId The active school identifier.
     * @param Request $request The incoming HTTP request.
     * @return array<string, mixed>|null Always null (no route restrictions).
     */
    public static function evaluateRouteAccess($schoolId, Request $request): ?array
    {
        return null;
    }
}
