<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\TaskType;
use Illuminate\Auth\Access\HandlesAuthorization;

class TaskTypePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:TaskType');
    }

    public function view(AuthUser $authUser, TaskType $taskType): bool
    {
        return $authUser->can('View:TaskType');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:TaskType');
    }

    public function update(AuthUser $authUser, TaskType $taskType): bool
    {
        return $authUser->can('Update:TaskType');
    }

    public function delete(AuthUser $authUser, TaskType $taskType): bool
    {
        return $authUser->can('Delete:TaskType');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:TaskType');
    }

    public function restore(AuthUser $authUser, TaskType $taskType): bool
    {
        return $authUser->can('Restore:TaskType');
    }

    public function forceDelete(AuthUser $authUser, TaskType $taskType): bool
    {
        return $authUser->can('ForceDelete:TaskType');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:TaskType');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:TaskType');
    }

    public function replicate(AuthUser $authUser, TaskType $taskType): bool
    {
        return $authUser->can('Replicate:TaskType');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:TaskType');
    }

}