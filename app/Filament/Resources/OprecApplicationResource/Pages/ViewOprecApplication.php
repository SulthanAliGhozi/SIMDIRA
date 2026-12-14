<?php

namespace App\Filament\Resources\OprecApplicationResource\Pages;

use App\Events\OprecStatusUpdated;
use App\Filament\Resources\OprecApplicationResource;
use App\Models\Division;
use App\Services\BackendApiClient;
use App\Services\WhatsAppLinkService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOprecApplication extends ViewRecord
{
    protected static string $resource = OprecApplicationResource::class;

    public function getTitle(): string
    {
        return 'Dossier Pelamar · ' . ($this->record->name ?? 'Oprec');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('evaluate')
                ->label('Nilai & Ubah Tahap')
                ->icon('heroicon-o-clipboard-document-check')
                ->color('primary')
                ->visible(fn (): bool => auth()->user()?->can('Update:OprecApplication') ?? false)
                ->authorize(fn (): bool => auth()->user()?->can('Update:OprecApplication') ?? false)
                ->fillForm(fn (): array => [
                    'status' => $this->record->status,
                    'interview_score' => $this->record->interview_score,
                    'accepted_division_id' => $this->record->accepted_division_id,
                    'interview_notes' => $this->record->interview_notes,
                ])
                ->form([
                    Select::make('status')
                        ->label('Tahap Seleksi')
                        ->options([
                            'submitted' => 'Daftar Masuk',
                            'document_passed' => 'Lolos Berkas',
                            'interview' => 'Wawancara',
                            'accepted' => 'Diterima',
                            'rejected' => 'Ditolak',
                        ])
                        ->required(),
                    TextInput::make('interview_score')
                        ->label('Skor Wawancara (0-100)')
                        ->numeric()
                        ->minValue(0)
                        ->maxValue(100),
                    Select::make('accepted_division_id')
                        ->label('Divisi Penempatan (Untuk Oprec Pengurus)')
                        ->options(fn () => Division::orderBy('sort_order')->pluck('name', 'id'))
                        ->searchable()
                        ->visible(fn () => ($this->record->batch?->oprec_type ?? 'pengurus') === 'pengurus'),
                    Textarea::make('interview_notes')
                        ->label('Catatan Pewawancara')
                        ->rows(4),
                ])
                ->action(function (array $data): void {
                    $oldStatus = $this->record->status;
                    $this->record->update($data);
                    $this->record->refresh();
                    if ($oldStatus !== $this->record->status) {
                        OprecStatusUpdated::dispatch($this->record, null);
                    }
                    Notification::make()
                        ->title('Hasil seleksi pelamar berhasil diperbarui.')
                        ->success()
                        ->send();
                }),

            Action::make('promote')
                ->label('Jadikan Pengurus')
                ->icon('heroicon-o-academic-cap')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Jadikan Pendaftar Sebagai Pengurus Aktif?')
                ->modalDescription('Sistem akan otomatis mengaktifkan akun pengurus baru, menetapkan role "pengurus", dan mengirim kredensial via Brevo Email API.')
                ->visible(fn () => $this->record->status === 'accepted'
                    && ! $this->record->promoted_user_id
                    && ($this->record->batch?->oprec_type ?? 'pengurus') === 'pengurus'
                    && (auth()->user()?->can('Update:OprecApplication') ?? false))
                ->authorize(fn (): bool => auth()->user()?->can('Update:OprecApplication') ?? false)
                ->action(function (): void {
                    $res = BackendApiClient::post("oprec/{$this->record->id}/promote");
                    $plainPassword = $res['initial_password'] ?? '-';
                    $this->record->refresh();

                    Notification::make()
                        ->title("{$this->record->name} berhasil diaktifkan sebagai Pengurus!")
                        ->body("Password awal: {$plainPassword}")
                        ->success()
                        ->persistent()
                        ->send();
                }),

            Action::make('wa')
                ->label('WhatsApp')
                ->icon('heroicon-o-chat-bubble-oval-left-ellipsis')
                ->color('success')
                ->visible(fn () => filled($this->record->phone))
                ->url(fn () => WhatsAppLinkService::buildUrl(
                    $this->record->phone,
                    "Halo {$this->record->name}, terkait pendaftaran Oprec HIMADIRA ({$this->record->application_code})."
                ), shouldOpenInNewTab: true),

            EditAction::make()
                ->label('Edit Lengkap'),
        ];
    }
}
