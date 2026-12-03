<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\EducationSubject;
use Illuminate\Auth\Access\HandlesAuthorization;

class EducationSubjectPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EducationSubject');
    }

    public function view(AuthUser $authUser, EducationSubject $educationSubject): bool
    {
        return $authUser->can('View:EducationSubject');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EducationSubject');
    }

    public function update(AuthUser $authUser, EducationSubject $educationSubject): bool
    {
        return $authUser->can('Update:EducationSubject');
    }

    public function delete(AuthUser $authUser, EducationSubject $educationSubject): bool
    {
        return $authUser->can('Delete:EducationSubject');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EducationSubject');
    }

    public function restore(AuthUser $authUser, EducationSubject $educationSubject): bool
    {
        return $authUser->can('Restore:EducationSubject');
    }

    public function forceDelete(AuthUser $authUser, EducationSubject $educationSubject): bool
    {
        return $authUser->can('ForceDelete:EducationSubject');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EducationSubject');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EducationSubject');
    }

    public function replicate(AuthUser $authUser, EducationSubject $educationSubject): bool
    {
        return $authUser->can('Replicate:EducationSubject');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EducationSubject');
    }

}