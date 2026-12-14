<?php

namespace App\Filament\Resources\EventResource\RelationManagers;

use App\Events\EventRegistrationPaid;
use App\Models\EventRegistration;
use App\Services\BackendApiClient;
use App\Services\WhatsAppLinkService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RegistrationsRelationManager extends RelationManager
{
    protected static string $relationship = 'registrations';

    protected static ?string $title = 'Daftar Peserta Event';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nama')->required(),
            TextInput::make('nim')->label('NIM')->required(),
            TextInput::make('email')->label('Email')->email()->required(),
            TextInput::make('phone')->label('No. WA')->required(),
            Select::make('payment_status')->label('Status Bayar')->options([
                'free' => 'Gratis',
                'pending' => 'Menunggu Bayar',
                'paid' => 'Lunas',
            ])->default('free'),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('registration_code')->label('Kode Tiket')->fontFamily('mono')->searchable(),
                TextColumn::make('name')->label('Nama')->searchable()->weight('semibold'),
                TextColumn::make('nim')->label('NIM')->searchable(),
                TextColumn::make('payment_status')->label('Pembayaran')->badge()->color(fn (string $state) => match ($state) {
                    'paid', 'free' => 'success',
                    'pending' => 'warning',
                    default => 'danger',
                }),
                IconColumn::make('is_attended')->label('Hadir')->boolean(),
                TextColumn::make('attended_at')->label('Waktu Check-in')->dateTime('d M Y H:i'),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah Peserta Manual')
                    ->mutateDataUsing(function (array $data): array {
                        $owner = $this->getOwnerRecord();
                        $data['amount_paid'] = (int) ($owner->ticket_price ?? 0);

                        return $data;
                    })
                    ->after(function (EventRegistration $record): void {
                        if (in_array($record->payment_status, ['paid', 'free'], true)) {
                            EventRegistrationPaid::dispatch($record);
                        }
                    }),
            ])
            ->recordActions([
                Action::make('checkin')
                    ->label('Check-in')
                    ->icon('heroicon-o-qr-code')
                    ->color('success')
                    ->visible(fn (EventRegistration $record) => ! $record->is_attended && (auth()->user()?->can('Update:Event') || auth()->user()?->can('View:QrCheckInPage')))
                    ->authorize(fn (): bool => (bool) (auth()->user()?->can('Update:Event') || auth()->user()?->can('View:QrCheckInPage')))
                    ->action(function (EventRegistration $record) {
                        try {
                            $res = BackendApiClient::post('events/check-in', ['code' => $record->registration_code]);
                            Notification::make()
                                ->title("{$record->name} berhasil check-in!")
                                ->body($res['message'] ?? 'Kehadiran tercatat & kode E-Sertifikat otomatis diterbitkan.')
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Check-in')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('wa')
                    ->label('WA')
                    ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                    ->color('success')
                    ->url(fn (EventRegistration $record) => WhatsAppLinkService::buildUrl(
                        $record->phone,
                        "Halo {$record->name}, terima kasih telah mendaftar event {$record->event?->title}. Kode E-Tiket kamu: {$record->registration_code}."
                    ), shouldOpenInNewTab: true),
                DeleteAction::make(),
            ]);
    }
}
