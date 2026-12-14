<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Spatie\Permission\Models\Role;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function beforeCreate(): void
    {
        $actor = auth()->user();

        if (! $actor?->hasAnyRole(['super_admin', 'pimpinan'])) {
            unset($this->data['roles']);

            return;
        }

        if (! $actor->hasRole('super_admin')) {
            $superAdminRoleId = Role::where('name', 'super_admin')->value('id');
            $submittedRoles = array_map('intval', (array) ($this->data['roles'] ?? []));

            if ($superAdminRoleId && in_array((int) $superAdminRoleId, $submittedRoles, true)) {
                abort(403, 'Hanya Super Admin yang berwenang menetapkan role super_admin.');
            }
        }
    }

    protected function afterCreate(): void
    {
        $actor = auth()->user();

        if (! $actor?->hasRole('super_admin') && $this->record->hasRole('super_admin')) {
            $this->record->removeRole('super_admin');
            abort(403, 'Hanya Super Admin yang berwenang menetapkan role super_admin.');
        }
    }
}
