<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\EducationClass;
use Illuminate\Auth\Access\HandlesAuthorization;

class EducationClassPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:EducationClass');
    }

    public function view(AuthUser $authUser, EducationClass $educationClass): bool
    {
        return $authUser->can('View:EducationClass');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:EducationClass');
    }

    public function update(AuthUser $authUser, EducationClass $educationClass): bool
    {
        return $authUser->can('Update:EducationClass');
    }

    public function delete(AuthUser $authUser, EducationClass $educationClass): bool
    {
        return $authUser->can('Delete:EducationClass');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:EducationClass');
    }

    public function restore(AuthUser $authUser, EducationClass $educationClass): bool
    {
        return $authUser->can('Restore:EducationClass');
    }

    public function forceDelete(AuthUser $authUser, EducationClass $educationClass): bool
    {
        return $authUser->can('ForceDelete:EducationClass');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:EducationClass');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:EducationClass');
    }

    public function replicate(AuthUser $authUser, EducationClass $educationClass): bool
    {
        return $authUser->can('Replicate:EducationClass');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:EducationClass');
    }

}