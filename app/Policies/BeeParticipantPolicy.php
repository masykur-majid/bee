<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BeeParticipant;
use Illuminate\Auth\Access\HandlesAuthorization;

class BeeParticipantPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BeeParticipant');
    }

    public function view(AuthUser $authUser, BeeParticipant $beeParticipant): bool
    {
        return $authUser->can('View:BeeParticipant');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BeeParticipant');
    }

    public function update(AuthUser $authUser, BeeParticipant $beeParticipant): bool
    {
        return $authUser->can('Update:BeeParticipant');
    }

    public function delete(AuthUser $authUser, BeeParticipant $beeParticipant): bool
    {
        return $authUser->can('Delete:BeeParticipant');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:BeeParticipant');
    }

    public function restore(AuthUser $authUser, BeeParticipant $beeParticipant): bool
    {
        return $authUser->can('Restore:BeeParticipant');
    }

    public function forceDelete(AuthUser $authUser, BeeParticipant $beeParticipant): bool
    {
        return $authUser->can('ForceDelete:BeeParticipant');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BeeParticipant');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BeeParticipant');
    }

    public function replicate(AuthUser $authUser, BeeParticipant $beeParticipant): bool
    {
        return $authUser->can('Replicate:BeeParticipant');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BeeParticipant');
    }

}