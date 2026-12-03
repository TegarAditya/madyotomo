<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MaterialSupplier;
use Illuminate\Auth\Access\HandlesAuthorization;

class MaterialSupplierPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MaterialSupplier');
    }

    public function view(AuthUser $authUser, MaterialSupplier $materialSupplier): bool
    {
        return $authUser->can('View:MaterialSupplier');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MaterialSupplier');
    }

    public function update(AuthUser $authUser, MaterialSupplier $materialSupplier): bool
    {
        return $authUser->can('Update:MaterialSupplier');
    }

    public function delete(AuthUser $authUser, MaterialSupplier $materialSupplier): bool
    {
        return $authUser->can('Delete:MaterialSupplier');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MaterialSupplier');
    }

    public function restore(AuthUser $authUser, MaterialSupplier $materialSupplier): bool
    {
        return $authUser->can('Restore:MaterialSupplier');
    }

    public function forceDelete(AuthUser $authUser, MaterialSupplier $materialSupplier): bool
    {
        return $authUser->can('ForceDelete:MaterialSupplier');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MaterialSupplier');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MaterialSupplier');
    }

    public function replicate(AuthUser $authUser, MaterialSupplier $materialSupplier): bool
    {
        return $authUser->can('Replicate:MaterialSupplier');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MaterialSupplier');
    }

}