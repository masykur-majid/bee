<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\WordBench;
use Illuminate\Auth\Access\HandlesAuthorization;

class WordBenchPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WordBench');
    }

    public function view(AuthUser $authUser, WordBench $wordBench): bool
    {
        return $authUser->can('View:WordBench');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WordBench');
    }

    public function update(AuthUser $authUser, WordBench $wordBench): bool
    {
        return $authUser->can('Update:WordBench');
    }

    public function delete(AuthUser $authUser, WordBench $wordBench): bool
    {
        return $authUser->can('Delete:WordBench');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:WordBench');
    }

    public function restore(AuthUser $authUser, WordBench $wordBench): bool
    {
        return $authUser->can('Restore:WordBench');
    }

    public function forceDelete(AuthUser $authUser, WordBench $wordBench): bool
    {
        return $authUser->can('ForceDelete:WordBench');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WordBench');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WordBench');
    }

    public function replicate(AuthUser $authUser, WordBench $wordBench): bool
    {
        return $authUser->can('Replicate:WordBench');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WordBench');
    }

}