<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AssessmentDetail;
use Illuminate\Auth\Access\HandlesAuthorization;

class AssessmentDetailPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssessmentDetail');
    }

    public function view(AuthUser $authUser, AssessmentDetail $assessmentDetail): bool
    {
        return $authUser->can('View:AssessmentDetail');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AssessmentDetail');
    }

    public function update(AuthUser $authUser, AssessmentDetail $assessmentDetail): bool
    {
        return $authUser->can('Update:AssessmentDetail');
    }

    public function delete(AuthUser $authUser, AssessmentDetail $assessmentDetail): bool
    {
        return $authUser->can('Delete:AssessmentDetail');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssessmentDetail');
    }

    public function restore(AuthUser $authUser, AssessmentDetail $assessmentDetail): bool
    {
        return $authUser->can('Restore:AssessmentDetail');
    }

    public function forceDelete(AuthUser $authUser, AssessmentDetail $assessmentDetail): bool
    {
        return $authUser->can('ForceDelete:AssessmentDetail');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssessmentDetail');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssessmentDetail');
    }

    public function replicate(AuthUser $authUser, AssessmentDetail $assessmentDetail): bool
    {
        return $authUser->can('Replicate:AssessmentDetail');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssessmentDetail');
    }

}