<?php

namespace App\Policies;

use App\Core\Models\School;
use App\Core\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization policy for School profile and settings management.
 *
 * Ensures users can only view or modify settings for the school they belong to,
 * and restricts configuration changes to school administrators/principals.
 */
class SchoolPolicy extends BasePolicy
{
    /**
     * Determine whether the user can view the target school's details.
     *
     * @param User   $user         The authenticated user requesting access.
     * @param School $targetSchool The school record being viewed.
     * @return Response
     */
    public function view(User $user, School $targetSchool): Response
    {
        // Only allow users who belong to the same school tenant.
        return $this->ac->belongsToSameSchool($user, $targetSchool->id)
            ? Response::allow()
            : Response::deny('Akses ditolak.');
    }

    /**
     * Determine whether the user can update the target school's settings.
     *
     * @param User   $user         The authenticated user attempting the update.
     * @param School $targetSchool The school record being modified.
     * @return Response
     */
    public function update(User $user, School $targetSchool): Response
    {
        // Step 1: Restrict school settings changes to users in the 'school_admin' role group.
        if (!$this->ac->hasRoleGroup($user, 'school_admin')) {
            return Response::deny('Akses pengaturan sekolah khusus Kepala Sekolah dan Admin.');
        }

        // Step 2: Ensure the administrator belongs to the target school (tenant isolation).
        return $this->ac->belongsToSameSchool($user, $targetSchool->id)
            ? Response::allow()
            : Response::deny('Akses ditolak.');
    }
}
