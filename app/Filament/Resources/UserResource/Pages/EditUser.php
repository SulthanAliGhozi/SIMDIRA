<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Spatie\Permission\Models\Role;

class EditUser extends EditRecord
{
    protected static string $resource = UserResource::class;

    protected bool $targetWasSuperAdmin = false;

    /** @var array<int, int> */
    protected array $previousRoleIds = [];

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }

    protected function beforeSave(): void
    {
        $actor = auth()->user();
        $this->targetWasSuperAdmin = $this->record->hasRole('super_admin');
        $this->previousRoleIds = $this->record->roles()->pluck('id')->map(fn ($id) => (int) $id)->all();

        if (! $actor?->hasAnyRole(['super_admin', 'pimpinan'])) {
            unset($this->data['roles']);

            return;
        }

        if (! $actor->hasRole('super_admin')) {
            $superAdminRoleId = Role::where('name', 'super_admin')->value('id');
            $submittedRoles = array_map('intval', (array) ($this->data['roles'] ?? []));

            if ($superAdminRoleId && in_array((int) $superAdminRoleId, $submittedRoles, true) && ! $this->targetWasSuperAdmin) {
                abort(403, 'Hanya Super Admin yang berwenang menetapkan role super_admin.');
            }
        }
    }

    protected function afterSave(): void
    {
        $actor = auth()->user();

        if (! $actor?->hasAnyRole(['super_admin', 'pimpinan'])) {
            $this->record->syncRoles($this->previousRoleIds);

            return;
        }

        if (! $actor->hasRole('super_admin')) {
            if (! $this->targetWasSuperAdmin && $this->record->hasRole('super_admin')) {
                $this->record->removeRole('super_admin');
                abort(403, 'Hanya Super Admin yang berwenang menetapkan role super_admin.');
            }

            if ($this->targetWasSuperAdmin && ! $this->record->hasRole('super_admin')) {
                $this->record->assignRole('super_admin');
            }
        }
    }
}
