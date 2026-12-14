<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\OprecApplication;
use Illuminate\Auth\Access\HandlesAuthorization;

class OprecApplicationPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OprecApplication');
    }

    public function view(AuthUser $authUser, OprecApplication $oprecApplication): bool
    {
        return $authUser->can('View:OprecApplication');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OprecApplication');
    }

    public function update(AuthUser $authUser, OprecApplication $oprecApplication): bool
    {
        return $authUser->can('Update:OprecApplication');
    }

    public function delete(AuthUser $authUser, OprecApplication $oprecApplication): bool
    {
        return $authUser->can('Delete:OprecApplication');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OprecApplication');
    }

    public function restore(AuthUser $authUser, OprecApplication $oprecApplication): bool
    {
        return $authUser->can('Restore:OprecApplication');
    }

    public function forceDelete(AuthUser $authUser, OprecApplication $oprecApplication): bool
    {
        return $authUser->can('ForceDelete:OprecApplication');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OprecApplication');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OprecApplication');
    }

    public function replicate(AuthUser $authUser, OprecApplication $oprecApplication): bool
    {
        return $authUser->can('Replicate:OprecApplication');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OprecApplication');
    }

}