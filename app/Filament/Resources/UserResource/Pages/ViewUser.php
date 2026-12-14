<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Services\WhatsAppLinkService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string
    {
        return 'Profil · ' . ($this->record->name ?? 'Pengurus');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('wa')
                ->label('Hubungi WhatsApp')
                ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                ->color('success')
                ->visible(fn () => filled($this->record->phone))
                ->url(fn () => WhatsAppLinkService::buildUrl(
                    $this->record->phone,
                    "Halo {$this->record->name}, "
                ), shouldOpenInNewTab: true),
            EditAction::make()
                ->label('Ubah Data Pengurus'),
        ];
    }
}
