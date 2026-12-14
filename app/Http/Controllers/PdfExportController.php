<?php

namespace App\Http\Controllers;

use App\Models\Aspiration;
use App\Models\Cabinet;
use App\Models\CashDue;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\InventoryLoan;
use App\Models\Meeting;
use App\Models\OrganizationSetting;
use App\Models\Transaction;
use App\Services\BackendApiClient;
use App\Services\QrCodeService;
use Barryvdh\DomPDF\Facade\Pdf;

class PdfExportController extends Controller
{
    public function financialReport()
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:Transaction'), 403);

        // Strictly require Backend REST API (Port 8001) to be active
        BackendApiClient::get('finance/summary');

        $cabinet = Cabinet::active();
        $transactions = Transaction::with(['event', 'creator'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->orderBy('transaction_date')
            ->get();

        $totalIncome = $transactions->where('type', 'income')->sum('amount');
        $totalExpense = $transactions->where('type', 'expense')->sum('amount');
        $balance = $totalIncome - $totalExpense;

        $summary = [
            'income_count' => $transactions->where('type', 'income')->count(),
            'expense_count' => $transactions->where('type', 'expense')->count(),
            'by_category' => $transactions
                ->groupBy(fn ($tx) => $tx->category ?: 'Umum')
                ->map(fn ($group) => $group->sum('amount'))
                ->sortDesc()
                ->all(),
        ];

        $logos = $this->resolveLogoDataUris();

        $pdf = Pdf::loadView('pdf.financial-report', compact('cabinet', 'transactions', 'totalIncome', 'totalExpense', 'balance', 'summary', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream('Laporan-Keuangan-HIMADIRA.pdf');
    }

    public function cashDuesReport()
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:CashDue'), 403);
        BackendApiClient::assertHealthy();

        $cabinet = Cabinet::active();
        $dues = CashDue::with(['user.division'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->orderBy('id')
            ->get();

        $summary = [
            'paid_count' => $dues->where('status', 'paid')->count(),
            'pending_count' => $dues->where('status', 'pending')->count(),
            'unpaid_count' => $dues->where('status', 'unpaid')->count(),
            'total_collected' => $dues->where('status', 'paid')->sum('amount'),
            'total_outstanding' => $dues->where('status', '!=', 'paid')->sum('amount'),
            'total_target' => $dues->sum('amount'),
        ];

        $logos = $this->resolveLogoDataUris();

        $pdf = Pdf::loadView('pdf.cash-dues-report', compact('cabinet', 'dues', 'summary', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream('Rekap-Iuran-Kas-HIMADIRA.pdf');
    }

    public function inventoryLoan(string $loanRef)
    {
        BackendApiClient::assertHealthy();
        $cabinet = Cabinet::active();
        $ref = trim($loanRef);

        if (ctype_digit($ref)) {
            abort_unless(auth()->check() && auth()->user()->can('ViewAny:InventoryLoan'), 403);
            $loan = InventoryLoan::with('inventory')->findOrFail((int) $ref);
        } else {
            $loan = InventoryLoan::with('inventory')
                ->where('loan_code', strtoupper($ref))
                ->firstOrFail();
        }
        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
        $qrDataUri = QrCodeService::toDataUri("{$frontendUrl}/inventaris/lacak?code={$loan->loan_code}");
        $logos = $this->resolveLogoDataUris();

        $pdf = Pdf::loadView('pdf.inventory-loan', compact('cabinet', 'loan', 'qrDataUri', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream("Bukti-Peminjaman-{$loan->loan_code}.pdf");
    }

    public function eventAttendance(int $eventId)
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:Event'), 403);
        BackendApiClient::assertHealthy();
        $event = Event::with(['cabinet', 'division', 'registrations' => fn ($q) => $q->orderBy('name')])->findOrFail($eventId);
        $cabinet = $event->cabinet ?? Cabinet::active();
        $logos = $this->resolveLogoDataUris($cabinet);

        $pdf = Pdf::loadView('pdf.event-attendance', compact('cabinet', 'event', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream("Daftar-Hadir-{$event->slug}.pdf");
    }

    public function eventTicket(string $code)
    {
        BackendApiClient::assertHealthy();
        $registration = EventRegistration::with(['event.division', 'event.cabinet'])
            ->where('registration_code', strtoupper(trim($code)))
            ->firstOrFail();

        if (! in_array($registration->payment_status, ['free', 'paid'], true)) {
            abort(403, 'E-Tiket PDF hanya tersedia setelah pembayaran terkonfirmasi LUNAS.');
        }

        $cabinet = $registration->event?->cabinet ?? Cabinet::active();
        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
        $qrDataUri = QrCodeService::toDataUri("{$frontendUrl}/event/tiket/{$registration->registration_code}");
        $logos = $this->resolveLogoDataUris($cabinet);

        $pdf = Pdf::loadView('pdf.event-ticket', compact('cabinet', 'registration', 'qrDataUri', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream("E-Tiket-{$registration->registration_code}.pdf");
    }

    public function eventCertificate(string $code)
    {
        BackendApiClient::assertHealthy();
        $registration = EventRegistration::with(['event.division', 'event.cabinet'])
            ->where('registration_code', strtoupper(trim($code)))
            ->firstOrFail();

        if (! $registration->is_attended || ! in_array($registration->payment_status, ['free', 'paid'], true)) {
            abort(403, 'E-Sertifikat hanya tersedia untuk peserta yang sudah lunas dan tercatat hadir (Check-In).');
        }

        $cabinet = $registration->event?->cabinet ?? Cabinet::active();

        if (blank($registration->certificate_code)) {
            $registration->update([
                'certificate_code' => 'CERT-' . now()->format('Y') . '-' . strtoupper(\Illuminate\Support\Str::random(6)),
            ]);
        }

        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
        $qrDataUri = QrCodeService::toDataUri("{$frontendUrl}/verifikasi-sertifikat/{$registration->certificate_code}");
        $logos = $this->resolveLogoDataUris($cabinet);

        $pdf = Pdf::loadView('pdf.event-certificate', compact('cabinet', 'registration', 'qrDataUri', 'logos'))
            ->setPaper('a4', 'landscape');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream("E-Sertifikat-{$registration->certificate_code}.pdf");
    }

    public function meetingMinutes(int $meetingId)
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:Meeting'), 403);
        BackendApiClient::assertHealthy();
        $meeting = Meeting::with(['cabinet', 'creator', 'attendances.user.division'])
            ->findOrFail($meetingId);
        $cabinet = $meeting->cabinet ?? Cabinet::active();
        $logos = $this->resolveLogoDataUris($cabinet);

        $pdf = Pdf::loadView('pdf.meeting-minutes', compact('cabinet', 'meeting', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream("Notulensi-Rapat-{$meeting->attendance_code}.pdf");
    }

    public function aspirationTicket(string $ticketCode)
    {
        BackendApiClient::assertHealthy();
        $cabinet = Cabinet::active();
        $aspiration = Aspiration::with('responder')
            ->where('ticket_code', strtoupper(trim($ticketCode)))
            ->firstOrFail();
        $frontendUrl = rtrim((string) config('simdira.midtrans.frontend_url', 'http://127.0.0.1:8000'), '/');
        $qrDataUri = QrCodeService::toDataUri("{$frontendUrl}/aspirasi?code={$aspiration->ticket_code}");
        $logos = $this->resolveLogoDataUris();

        $pdf = Pdf::loadView('pdf.aspiration-ticket', compact('cabinet', 'aspiration', 'qrDataUri', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream("Lapor-Dira-{$aspiration->ticket_code}.pdf");
    }

    public function aspirationReport()
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:Aspiration'), 403);
        BackendApiClient::assertHealthy();
        $cabinet = Cabinet::active();
        $aspirations = Aspiration::with('responder')
            ->orderByDesc('created_at')
            ->get();

        $summary = [
            'total' => $aspirations->count(),
            'received' => $aspirations->where('status', 'received')->count(),
            'reviewed' => $aspirations->where('status', 'reviewed')->count(),
            'escalated' => $aspirations->where('status', 'escalated')->count(),
            'resolved' => $aspirations->where('status', 'resolved')->count(),
            'high_urgency' => $aspirations->where('ai_urgency', 'Tinggi')->count(),
            'medium_urgency' => $aspirations->where('ai_urgency', 'Sedang')->count(),
            'low_urgency' => $aspirations->where('ai_urgency', 'Rendah')->count(),
            'positive' => $aspirations->where('ai_sentiment', 'Positif')->count(),
            'neutral' => $aspirations->where('ai_sentiment', 'Netral')->count(),
            'negative' => $aspirations->where('ai_sentiment', 'Negatif')->count(),
            'anonymous' => $aspirations->where('is_anonymous', true)->count(),
            'by_category' => $aspirations->groupBy(fn ($a) => $a->ai_category ?: 'Umum')->map->count()->sortDesc()->all(),
        ];

        $logos = $this->resolveLogoDataUris();

        $pdf = Pdf::loadView('pdf.aspiration-report', compact('cabinet', 'aspirations', 'summary', 'logos'))
            ->setPaper('a4', 'landscape');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream('Rekap-Lapor-Dira-HIMADIRA.pdf');
    }

    public function pengurusKpiReport(\Illuminate\Http\Request $request)
    {
        abort_unless(auth()->check() && auth()->user()->can('View:PengurusKpiPage'), 403);
        BackendApiClient::assertHealthy();
        $cabinet = $request->query('cabinet_id')
            ? Cabinet::find((int) $request->query('cabinet_id'))
            : Cabinet::active();

        $rows = \App\Filament\Pages\PengurusKpiPage::computeKpiRows($cabinet);
        $logos = $this->resolveLogoDataUris();

        $pdf = Pdf::loadView('pdf.pengurus-kpi', compact('cabinet', 'rows', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream('Rapor-KPI-Pengurus-HIMADIRA.pdf');
    }

    public function pemiraReport(int $electionId)
    {
        abort_unless(auth()->check() && auth()->user()->can('View:PemiraDashboardPage'), 403);
        BackendApiClient::assertHealthy();
        $cabinet = Cabinet::active();
        $election = \App\Models\Election::with(['candidates' => fn ($q) => $q->withCount('votes')->orderBy('candidate_number')])
            ->findOrFail($electionId);
        $totalVotes = $election->votes()->count();
        $totalDpt = $election->voter_scope === 'pengurus_only'
            ? \App\Models\User::where('is_active', true)->whereNotNull('division_id')->count()
            : \App\Models\User::where('is_active', true)->count();
        $turnoutPct = $totalDpt > 0 ? round(($totalVotes / $totalDpt) * 100, 1) : 0.0;
        $logos = $this->resolveLogoDataUris();

        $pdf = Pdf::loadView('pdf.pemira-report', compact('cabinet', 'election', 'totalVotes', 'totalDpt', 'turnoutPct', 'logos'))
            ->setPaper('a4', 'portrait');
        $pdf->setOption('isPhpEnabled', false);

        return $pdf->stream("Berita-Acara-Pemira-{$election->slug}.pdf");
    }

    /**
     * @return array{himadira: string|null, resonansi: string|null}
     */
    protected function resolveLogoDataUris(?Cabinet $cabinet = null): array
    {
        // Logo diperkecil otomatis (maks 260px) & di-cache agar PDF ringan (<300KB) dan tidak memory exhausted
        $encode = static function (string $relative): ?string {
            $full = storage_path('app/public/' . ltrim($relative, '/'));
            if (! is_file($full)) {
                return null;
            }

            $cacheDir = storage_path('app/pdf-logo-cache');
            $cacheFile = $cacheDir . '/' . md5($full . '|' . filemtime($full)) . '.png';
            if (! is_file($cacheFile) && function_exists('imagecreatefromstring')) {
                $img = @imagecreatefromstring((string) file_get_contents($full));
                if ($img !== false) {
                    $w = imagesx($img);
                    $h = imagesy($img);
                    $scale = min(1, 260 / max($w, $h, 1));
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));
                    $dst = imagecreatetruecolor($nw, $nh);
                    imagealphablending($dst, false);
                    imagesavealpha($dst, true);
                    imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
                    imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
                    if (! is_dir($cacheDir)) {
                        @mkdir($cacheDir, 0755, true);
                    }
                    @imagepng($dst, $cacheFile, 9);
                }
            }

            if (is_file($cacheFile)) {
                return 'data:image/png;base64,' . base64_encode((string) file_get_contents($cacheFile));
            }

            $ext = strtolower(pathinfo($full, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'jpg', 'jpeg' => 'image/jpeg',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                default => 'image/png',
            };

            return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($full));
        };

        // Kop historis: pakai logo kabinet milik dokumen, bukan selalu kabinet yang aktif saat ini
        $docCabinet = $cabinet ?? Cabinet::active();
        $himadiraPath = OrganizationSetting::getValue('logo_himadira', 'himadira/logos/logo-himadira.png') ?: 'himadira/logos/logo-himadira.png';
        $cabinetPath = $docCabinet?->logo_path
            ?: (OrganizationSetting::getValue('logo_cabinet', 'himadira/logos/logo-resonansi.png') ?: 'himadira/logos/logo-resonansi.png');

        return [
            'himadira' => $encode($himadiraPath) ?? $encode('himadira/logos/logo-himadira.png'),
            'resonansi' => $encode($cabinetPath) ?? $encode('himadira/logos/logo-resonansi.png'),
        ];
    }
}
