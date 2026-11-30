<?php

namespace App\Policies;

use App\Core\Models\User;
use App\Modules\Arsip\Models\ArchiveDocument;
use Illuminate\Auth\Access\Response;

/**
 * Authorization policy for School Archive & Correspondence documents (Arsip module).
 *
 * Ensures users have the appropriate archive role group or permission and restricts
 * access to documents belonging to the user's own school (tenant isolation).
 */
class ArchiveDocumentPolicy extends BasePolicy
{
    /**
     * Determine whether the user can list or browse archive documents.
     *
     * @param User $user The authenticated user attempting the action.
     * @return Response
     */
    public function viewAny(User $user): Response
    {
        // Allow users belonging to the 'arsip' role group or holding the 'arsip_manage' permission.
        return $this->ac->hasRoleGroupOrPermission($user, 'arsip', 'arsip_manage')
            ? Response::allow()
            : Response::deny('Akses modul Arsip & Persuratan Sekolah ditolak.');
    }

    /**
     * Determine whether the user can upload or create a new archive document.
     *
     * @param User $user The authenticated user attempting the action.
     * @return Response
     */
    public function create(User $user): Response
    {
        // Creation requires the same module-level access as viewing the archive list.
        return $this->viewAny($user);
    }

    /**
     * Determine whether the user can view a specific archive document.
     *
     * @param User            $user     The authenticated user attempting the action.
     * @param ArchiveDocument $document The target archive document record.
     * @return Response
     */
    public function view(User $user, ArchiveDocument $document): Response
    {
        // First verify the user has general permission to access the archive module.
        $base = $this->viewAny($user);
        if ($base->denied()) {
            return $base;
        }

        // Enforce multi-tenant isolation: the document must belong to the user's school.
        return $this->ac->belongsToSameSchool($user, $document->school_id)
            ? Response::allow()
            : Response::deny('Akses ditolak. Dokumen arsip bukan milik sekolah Anda.');
    }

    /**
     * Determine whether the user can update an existing archive document.
     *
     * @param User            $user     The authenticated user attempting the action.
     * @param ArchiveDocument $document The target archive document record.
     * @return Response
     */
    public function update(User $user, ArchiveDocument $document): Response
    {
        // Updating uses the same role/permission and same-school checks as viewing.
        return $this->view($user, $document);
    }

    /**
     * Determine whether the user can delete an archive document.
     *
     * @param User            $user     The authenticated user attempting the action.
     * @param ArchiveDocument $document The target archive document record.
     * @return Response
     */
    public function delete(User $user, ArchiveDocument $document): Response
    {
        // Deleting uses the same role/permission and same-school checks as viewing.
        return $this->view($user, $document);
    }
}
