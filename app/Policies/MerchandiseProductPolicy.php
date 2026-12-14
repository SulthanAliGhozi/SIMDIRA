<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\MerchandiseProduct;
use Illuminate\Auth\Access\HandlesAuthorization;

class MerchandiseProductPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MerchandiseProduct');
    }

    public function view(AuthUser $authUser, MerchandiseProduct $merchandiseProduct): bool
    {
        return $authUser->can('View:MerchandiseProduct');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MerchandiseProduct');
    }

    public function update(AuthUser $authUser, MerchandiseProduct $merchandiseProduct): bool
    {
        return $authUser->can('Update:MerchandiseProduct');
    }

    public function delete(AuthUser $authUser, MerchandiseProduct $merchandiseProduct): bool
    {
        return $authUser->can('Delete:MerchandiseProduct');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MerchandiseProduct');
    }

    public function restore(AuthUser $authUser, MerchandiseProduct $merchandiseProduct): bool
    {
        return $authUser->can('Restore:MerchandiseProduct');
    }

    public function forceDelete(AuthUser $authUser, MerchandiseProduct $merchandiseProduct): bool
    {
        return $authUser->can('ForceDelete:MerchandiseProduct');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MerchandiseProduct');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MerchandiseProduct');
    }

    public function replicate(AuthUser $authUser, MerchandiseProduct $merchandiseProduct): bool
    {
        return $authUser->can('Replicate:MerchandiseProduct');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MerchandiseProduct');
    }

}