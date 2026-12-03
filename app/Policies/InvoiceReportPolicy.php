<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\InvoiceReport;
use Illuminate\Auth\Access\HandlesAuthorization;

class InvoiceReportPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:InvoiceReport');
    }

    public function view(AuthUser $authUser, InvoiceReport $invoiceReport): bool
    {
        return $authUser->can('View:InvoiceReport');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:InvoiceReport');
    }

    public function update(AuthUser $authUser, InvoiceReport $invoiceReport): bool
    {
        return $authUser->can('Update:InvoiceReport');
    }

    public function delete(AuthUser $authUser, InvoiceReport $invoiceReport): bool
    {
        return $authUser->can('Delete:InvoiceReport');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:InvoiceReport');
    }

    public function restore(AuthUser $authUser, InvoiceReport $invoiceReport): bool
    {
        return $authUser->can('Restore:InvoiceReport');
    }

    public function forceDelete(AuthUser $authUser, InvoiceReport $invoiceReport): bool
    {
        return $authUser->can('ForceDelete:InvoiceReport');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:InvoiceReport');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:InvoiceReport');
    }

    public function replicate(AuthUser $authUser, InvoiceReport $invoiceReport): bool
    {
        return $authUser->can('Replicate:InvoiceReport');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:InvoiceReport');
    }

}