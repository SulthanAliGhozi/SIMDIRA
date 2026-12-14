<?php

namespace App\Filament\Pages;

use App\Models\EventRegistration;
use App\Services\BackendApiClient;
use BackedEnum;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use UnitEnum;

class QrCheckInPage extends Page
{
    use HasPageShield;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-qr-code';

    protected static string | UnitEnum | null $navigationGroup = 'Kalender & Proker';

    protected static ?string $navigationLabel = 'Scan QR Check-In';

    protected static ?string $title = 'Scanner QR Check-In Peserta Event';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.qr-check-in-page';

    public string $manualCode = '';

    public ?array $lastResult = null;

    public function getBreadcrumbs(): array
    {
        return [
            url('/admin') => 'Dashboard',
            url('/admin/qr-check-in-page') => 'Scan QR Check-In',
        ];
    }

    public function processCheckIn(?string $scannedCode = null): void
    {
        $code = trim((string) ($scannedCode ?? $this->manualCode));
        if ($code === '') {
            Notification::make()->title('Masukkan atau pindai kode E-Tiket / E-Sertifikat terlebih dahulu.')->warning()->send();

            return;
        }

        // Mode 1: Jika yang dipindai adalah QR E-Sertifikat (CERT-...) -> otomatis verifikasi keaslian sertifikat
        if (preg_match('/(CERT-[A-Z0-9\-]+)/i', $code, $certMatch)) {
            $certCode = strtoupper($certMatch[1]);
            try {
                $res = BackendApiClient::get("certificates/{$certCode}");
                $cert = $res['certificate'] ?? [];
                $this->lastResult = [
                    'status' => 'certificate_verified',
                    'message' => sprintf(
                        'Sertifikat resmi & sah atas nama %s (NIM %s) pada kegiatan "%s" (%s).',
                        $cert['recipient_name'] ?? '-',
                        $cert['recipient_nim'] ?: '-',
                        $cert['event_title'] ?? '-',
                        $cert['event_date_label'] ?? '-'
                    ),
                    'certificate' => $cert,
                    'registration' => [
                        'registration_code' => $cert['registration_code'] ?? null,
                    ],
                ];
                $this->manualCode = '';

                Notification::make()
                    ->title('E-Sertifikat Asli Terverifikasi!')
                    ->body(($cert['recipient_name'] ?? '-') . ' · ' . $certCode)
                    ->success()
                    ->send();
            } catch (\Throwable $e) {
                $this->lastResult = [
                    'status' => 'error',
                    'message' => "Sertifikat {$certCode} tidak valid atau tidak terdaftar di sistem.",
                ];
                Notification::make()
                    ->title('Sertifikat Tidak Valid')
                    ->body($this->lastResult['message'])
                    ->danger()
                    ->send();
            }

            return;
        }

        // Mode 2: QR E-Tiket Event (EVT-...) -> proses Check-In kehadiran
        try {
            $res = BackendApiClient::post('events/check-in', ['code' => $code]);
            $this->lastResult = $res;
            $this->manualCode = '';

            $status = $res['status'] ?? 'checked_in';
            if ($status === 'checked_in') {
                Notification::make()
                    ->title('Check-In Berhasil!')
                    ->body($res['message'] ?? 'Peserta tercatat hadir.')
                    ->success()
                    ->send();
            } else {
                Notification::make()
                    ->title('Peserta Sudah Check-In')
                    ->body($res['message'] ?? '')
                    ->warning()
                    ->send();
            }
        } catch (\Throwable $e) {
            $this->lastResult = [
                'status' => 'error',
                'message' => $e->getMessage(),
            ];
            Notification::make()
                ->title('Gagal Check-In')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function getRecentCheckInsProperty()
    {
        return EventRegistration::with('event')
            ->where('is_attended', true)
            ->latest('attended_at')
            ->limit(15)
            ->get();
    }
}
