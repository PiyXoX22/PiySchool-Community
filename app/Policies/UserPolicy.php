<?php

namespace App\Policies;

use App\Core\Models\User;
use Illuminate\Auth\Access\Response;

/**
 * Authorization policy for User Management.
 *
 * Enforces permission checks, same-school tenant isolation, and privilege-escalation
 * protection so users cannot create, modify, promote, or delete accounts whose role
 * rank is equal to or higher than their own.
 */
class UserPolicy extends BasePolicy
{
    /**
     * Determine whether the user can view the list of users.
     *
     * @param User $user The authenticated user requesting access.
     * @return Response
     */
    public function viewAny(User $user): Response
    {
        // Allow access for the 'user_management' role group or explicit 'users_manage' permission.
        return $this->ac->hasRoleGroupOrPermission($user, 'user_management', 'users_manage')
            ? Response::allow()
            : Response::deny('Akses manajemen pengguna ditolak.');
    }

    /**
     * Determine whether the user can create a new user account, optionally with a target role.
     *
     * @param User        $user           The authenticated user creating the account.
     * @param string|null $targetRoleName Optional role name to be assigned to the new user.
     * @return Response
     */
    public function create(User $user, ?string $targetRoleName = null): Response
    {
        // Step 1: Check baseline permission to manage users.
        if (!$this->ac->hasRoleGroupOrPermission($user, 'user_management', 'users_manage')) {
            return Response::deny('Anda tidak memiliki izin menambah pengguna baru.');
        }

        // Step 2: Prevent privilege escalation — cannot create an account with an equal or higher role rank.
        if ($targetRoleName !== null) {
            $actorRank = $this->ac->highestRoleRank($user);
            $targetRank = $this->ac->roleRank($targetRoleName);

            if ($targetRank >= $actorRank) {
                return Response::deny("Proteksi eskalasi hak akses: peran Anda tidak berwenang membuat akun dengan jabatan {$targetRoleName}.");
            }
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can update an existing target user's profile or status.
     *
     * @param User $user   The authenticated user attempting the update.
     * @param User $target The target user account being edited.
     * @return Response
     */
    public function update(User $user, User $target): Response
    {
        // Step 1: Check baseline permission to manage users.
        if (!$this->ac->hasRoleGroupOrPermission($user, 'user_management', 'users_manage')) {
            return Response::deny('Anda tidak memiliki izin mengubah data pengguna.');
        }

        // Step 2: Enforce same-school tenant isolation.
        if (!$this->ac->belongsToSameSchool($user, $target->school_id)) {
            return Response::deny('Akses ditolak. Pengguna target bukan milik sekolah Anda.');
        }

        // Step 3: When editing someone else, block editing accounts with equal or higher role rank.
        if ((int) $user->id !== (int) $target->id) {
            $actorRank = $this->ac->highestRoleRank($user);
            $targetRank = $this->ac->highestRoleRank($target);

            if ($targetRank >= $actorRank) {
                return Response::deny('Proteksi eskalasi hak akses: Anda tidak dapat mengubah akun dengan jabatan setara atau lebih tinggi.');
            }
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can change another user's role to a new role.
     *
     * @param User   $user        The authenticated user performing the role change.
     * @param User   $target      The target user whose role is changing.
     * @param string $newRoleName The new role name being assigned.
     * @return Response
     */
    public function updateRole(User $user, User $target, string $newRoleName): Response
    {
        // Step 1: Never allow users to change or promote their own role.
        if ((int) $user->id === (int) $target->id) {
            return Response::deny('Proteksi eskalasi hak akses: Anda tidak diperbolehkan mengubah jabatan akun Anda sendiri.');
        }

        // Step 2: Verify general update authorization (permission, school match, and target rank check).
        $base = $this->update($user, $target);
        if ($base->denied()) {
            return $base;
        }

        // Step 3: Verify the newly assigned role is strictly lower in rank than the actor's role.
        $actorRank = $this->ac->highestRoleRank($user);
        $newRank = $this->ac->roleRank($newRoleName);
        if ($newRank >= $actorRank) {
            return Response::deny("Proteksi eskalasi hak akses: Anda tidak berwenang menetapkan jabatan {$newRoleName}.");
        }

        return Response::allow();
    }

    /**
     * Determine whether the user can delete a target user account.
     *
     * @param User $user   The authenticated user attempting deletion.
     * @param User $target The target user account to delete.
     * @return Response
     */
    public function delete(User $user, User $target): Response
    {
        // Prevent self-deletion so admins cannot accidentally lock themselves out.
        if ((int) $user->id === (int) $target->id) {
            return Response::deny('Anda tidak diperbolehkan menghapus akun Anda sendiri.');
        }

        // Reuse update authorization rules (permission, same school, and rank hierarchy).
        return $this->update($user, $target);
    }
}
