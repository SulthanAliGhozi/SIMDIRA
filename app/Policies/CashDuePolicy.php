<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CashDue;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashDuePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CashDue');
    }

    public function view(AuthUser $authUser, CashDue $cashDue): bool
    {
        return $authUser->can('View:CashDue');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CashDue');
    }

    public function update(AuthUser $authUser, CashDue $cashDue): bool
    {
        return $authUser->can('Update:CashDue');
    }

    public function delete(AuthUser $authUser, CashDue $cashDue): bool
    {
        return $authUser->can('Delete:CashDue');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CashDue');
    }

    public function restore(AuthUser $authUser, CashDue $cashDue): bool
    {
        return $authUser->can('Restore:CashDue');
    }

    public function forceDelete(AuthUser $authUser, CashDue $cashDue): bool
    {
        return $authUser->can('ForceDelete:CashDue');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CashDue');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CashDue');
    }

    public function replicate(AuthUser $authUser, CashDue $cashDue): bool
    {
        return $authUser->can('Replicate:CashDue');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CashDue');
    }

}