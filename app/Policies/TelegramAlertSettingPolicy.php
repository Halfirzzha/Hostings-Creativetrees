<?php

namespace App\Policies;

use App\Models\User;
use App\Models\TelegramAlertSetting;
use Illuminate\Auth\Access\HandlesAuthorization;

class TelegramAlertSettingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_telegram::alert::setting');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, TelegramAlertSetting $telegramAlertSetting): bool
    {
        return $user->can('view_telegram::alert::setting');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_telegram::alert::setting');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, TelegramAlertSetting $telegramAlertSetting): bool
    {
        return $user->can('update_telegram::alert::setting');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, TelegramAlertSetting $telegramAlertSetting): bool
    {
        return $user->can('delete_telegram::alert::setting');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_telegram::alert::setting');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, TelegramAlertSetting $telegramAlertSetting): bool
    {
        return $user->can('force_delete_telegram::alert::setting');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_telegram::alert::setting');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, TelegramAlertSetting $telegramAlertSetting): bool
    {
        return $user->can('restore_telegram::alert::setting');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_telegram::alert::setting');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, TelegramAlertSetting $telegramAlertSetting): bool
    {
        return $user->can('replicate_telegram::alert::setting');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_telegram::alert::setting');
    }
}
