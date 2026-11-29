<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\BeeWord;
use Illuminate\Auth\Access\HandlesAuthorization;

class BeeWordPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:BeeWord');
    }

    public function view(AuthUser $authUser, BeeWord $beeWord): bool
    {
        return $authUser->can('View:BeeWord');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:BeeWord');
    }

    public function update(AuthUser $authUser, BeeWord $beeWord): bool
    {
        return $authUser->can('Update:BeeWord');
    }

    public function delete(AuthUser $authUser, BeeWord $beeWord): bool
    {
        return $authUser->can('Delete:BeeWord');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:BeeWord');
    }

    public function restore(AuthUser $authUser, BeeWord $beeWord): bool
    {
        return $authUser->can('Restore:BeeWord');
    }

    public function forceDelete(AuthUser $authUser, BeeWord $beeWord): bool
    {
        return $authUser->can('ForceDelete:BeeWord');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:BeeWord');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:BeeWord');
    }

    public function replicate(AuthUser $authUser, BeeWord $beeWord): bool
    {
        return $authUser->can('Replicate:BeeWord');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:BeeWord');
    }

}