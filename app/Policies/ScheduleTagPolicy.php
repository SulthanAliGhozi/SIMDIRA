<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\ScheduleTag;
use Illuminate\Auth\Access\HandlesAuthorization;

class ScheduleTagPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ScheduleTag');
    }

    public function view(AuthUser $authUser, ScheduleTag $scheduleTag): bool
    {
        return $authUser->can('View:ScheduleTag');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ScheduleTag');
    }

    public function update(AuthUser $authUser, ScheduleTag $scheduleTag): bool
    {
        return $authUser->can('Update:ScheduleTag');
    }

    public function delete(AuthUser $authUser, ScheduleTag $scheduleTag): bool
    {
        return $authUser->can('Delete:ScheduleTag');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ScheduleTag');
    }

    public function restore(AuthUser $authUser, ScheduleTag $scheduleTag): bool
    {
        return $authUser->can('Restore:ScheduleTag');
    }

    public function forceDelete(AuthUser $authUser, ScheduleTag $scheduleTag): bool
    {
        return $authUser->can('ForceDelete:ScheduleTag');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ScheduleTag');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ScheduleTag');
    }

    public function replicate(AuthUser $authUser, ScheduleTag $scheduleTag): bool
    {
        return $authUser->can('Replicate:ScheduleTag');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ScheduleTag');
    }

}