<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Paper;
use Illuminate\Auth\Access\HandlesAuthorization;

class PaperPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Paper');
    }

    public function view(AuthUser $authUser, Paper $paper): bool
    {
        return $authUser->can('View:Paper');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Paper');
    }

    public function update(AuthUser $authUser, Paper $paper): bool
    {
        return $authUser->can('Update:Paper');
    }

    public function delete(AuthUser $authUser, Paper $paper): bool
    {
        return $authUser->can('Delete:Paper');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Paper');
    }

    public function restore(AuthUser $authUser, Paper $paper): bool
    {
        return $authUser->can('Restore:Paper');
    }

    public function forceDelete(AuthUser $authUser, Paper $paper): bool
    {
        return $authUser->can('ForceDelete:Paper');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Paper');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Paper');
    }

    public function replicate(AuthUser $authUser, Paper $paper): bool
    {
        return $authUser->can('Replicate:Paper');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Paper');
    }

}