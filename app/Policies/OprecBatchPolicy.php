<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\OprecBatch;
use Illuminate\Auth\Access\HandlesAuthorization;

class OprecBatchPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OprecBatch');
    }

    public function view(AuthUser $authUser, OprecBatch $oprecBatch): bool
    {
        return $authUser->can('View:OprecBatch');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OprecBatch');
    }

    public function update(AuthUser $authUser, OprecBatch $oprecBatch): bool
    {
        return $authUser->can('Update:OprecBatch');
    }

    public function delete(AuthUser $authUser, OprecBatch $oprecBatch): bool
    {
        return $authUser->can('Delete:OprecBatch');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:OprecBatch');
    }

    public function restore(AuthUser $authUser, OprecBatch $oprecBatch): bool
    {
        return $authUser->can('Restore:OprecBatch');
    }

    public function forceDelete(AuthUser $authUser, OprecBatch $oprecBatch): bool
    {
        return $authUser->can('ForceDelete:OprecBatch');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OprecBatch');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OprecBatch');
    }

    public function replicate(AuthUser $authUser, OprecBatch $oprecBatch): bool
    {
        return $authUser->can('Replicate:OprecBatch');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OprecBatch');
    }

}