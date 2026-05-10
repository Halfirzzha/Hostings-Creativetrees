<?php

namespace App\Policies;

use App\Models\User;
use App\Models\ProvisioningJob;
use Illuminate\Auth\Access\HandlesAuthorization;

class ProvisioningJobPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_provisioning::job');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, ProvisioningJob $provisioningJob): bool
    {
        return $user->can('view_provisioning::job');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_provisioning::job');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, ProvisioningJob $provisioningJob): bool
    {
        return $user->can('update_provisioning::job');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, ProvisioningJob $provisioningJob): bool
    {
        return $user->can('delete_provisioning::job');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_provisioning::job');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, ProvisioningJob $provisioningJob): bool
    {
        return $user->can('force_delete_provisioning::job');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_provisioning::job');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, ProvisioningJob $provisioningJob): bool
    {
        return $user->can('restore_provisioning::job');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_provisioning::job');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, ProvisioningJob $provisioningJob): bool
    {
        return $user->can('replicate_provisioning::job');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_provisioning::job');
    }
}
