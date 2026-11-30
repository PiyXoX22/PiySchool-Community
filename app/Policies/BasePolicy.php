<?php

namespace App\Policies;

use App\Core\Models\User;
use App\Core\Security\AccessControlService;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Auth\Access\Response;

/**
 * Abstract base policy inherited by all application authorization policies.
 *
 * Provides shared access-control helpers via AccessControlService and enforces
 * a global pre-authorization check so inactive/suspended accounts are always blocked.
 */
abstract class BasePolicy
{
    use HandlesAuthorization;

    /**
     * Centralized service for checking roles, permissions, rank hierarchy, and tenancy.
     */
    protected AccessControlService $ac;

    /**
     * Initialize the policy with an AccessControlService instance.
     *
     * @param AccessControlService|null $ac Optional injected service (falls back to Laravel container).
     */
    public function __construct(?AccessControlService $ac = null)
    {
        // Resolve from the service container if not explicitly passed (helpful for unit testing).
        $this->ac = $ac ?? app(AccessControlService::class);
    }

    /**
     * Global pre-check executed by Laravel before any specific policy method.
     *
     * Returning a Response denies/allows immediately; returning null lets the
     * specific policy method (e.g., view, update) decide.
     *
     * @param User   $user    The authenticated user requesting access.
     * @param string $ability Name of the policy ability being checked.
     * @return Response|null
     */
    public function before(User $user, string $ability): ?Response
    {
        // Immediately reject any action if the user's account has been deactivated.
        if (!$this->ac->isActiveAccount($user)) {
            return Response::deny('Akun Anda tidak aktif atau telah dinonaktifkan oleh administrator.');
        }

        // Returning null tells Laravel to proceed to the specific policy method.
        return null;
    }
}
