<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MerchandiseOrder;
use Illuminate\Auth\Access\HandlesAuthorization;

class MerchandiseOrderPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MerchandiseOrder');
    }

    public function view(AuthUser $authUser, MerchandiseOrder $merchandiseOrder): bool
    {
        return $authUser->can('View:MerchandiseOrder');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MerchandiseOrder');
    }

    public function update(AuthUser $authUser, MerchandiseOrder $merchandiseOrder): bool
    {
        return $authUser->can('Update:MerchandiseOrder');
    }

    public function delete(AuthUser $authUser, MerchandiseOrder $merchandiseOrder): bool
    {
        return $authUser->can('Delete:MerchandiseOrder');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MerchandiseOrder');
    }

    public function restore(AuthUser $authUser, MerchandiseOrder $merchandiseOrder): bool
    {
        return $authUser->can('Restore:MerchandiseOrder');
    }

    public function forceDelete(AuthUser $authUser, MerchandiseOrder $merchandiseOrder): bool
    {
        return $authUser->can('ForceDelete:MerchandiseOrder');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MerchandiseOrder');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MerchandiseOrder');
    }

    public function replicate(AuthUser $authUser, MerchandiseOrder $merchandiseOrder): bool
    {
        return $authUser->can('Replicate:MerchandiseOrder');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MerchandiseOrder');
    }

}