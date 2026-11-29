<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TeachingLog;
use Illuminate\Auth\Access\HandlesAuthorization;

class TeachingLogPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TeachingLog');
    }

    public function view(AuthUser $authUser, TeachingLog $teachingLog): bool
    {
        return $authUser->can('View:TeachingLog');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TeachingLog');
    }

    public function update(AuthUser $authUser, TeachingLog $teachingLog): bool
    {
        return $authUser->can('Update:TeachingLog');
    }

    public function delete(AuthUser $authUser, TeachingLog $teachingLog): bool
    {
        return $authUser->can('Delete:TeachingLog');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TeachingLog');
    }

    public function restore(AuthUser $authUser, TeachingLog $teachingLog): bool
    {
        return $authUser->can('Restore:TeachingLog');
    }

    public function forceDelete(AuthUser $authUser, TeachingLog $teachingLog): bool
    {
        return $authUser->can('ForceDelete:TeachingLog');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TeachingLog');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TeachingLog');
    }

    public function replicate(AuthUser $authUser, TeachingLog $teachingLog): bool
    {
        return $authUser->can('Replicate:TeachingLog');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TeachingLog');
    }

}