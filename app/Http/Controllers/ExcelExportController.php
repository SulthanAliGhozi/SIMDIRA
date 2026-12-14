<?php

namespace App\Http\Controllers;

use App\Models\Aspiration;
use App\Models\Cabinet;
use App\Models\CashDue;
use App\Models\Event;
use App\Models\OprecApplication;
use App\Models\Transaction;
use App\Services\BackendApiClient;
use App\Services\XlsxExportService;

class ExcelExportController extends Controller
{
    public function transactions()
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:Transaction'), 403);
        BackendApiClient::assertHealthy();
        $cabinet = Cabinet::active();
        $items = Transaction::with(['event', 'creator'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->orderBy('transaction_date')
            ->get();

        $rows = $items->values()->map(fn (Transaction $tx, int $i) => [
            $i + 1,
            $tx->transaction_date?->format('Y-m-d') ?? '-',
            $tx->type === 'income' ? 'Pemasukan' : 'Pengeluaran',
            $tx->category ?: 'Umum',
            $tx->description,
            $tx->event?->title ?? '-',
            (int) $tx->amount,
        ])->all();

        return XlsxExportService::download(
            'Laporan-Keuangan-HIMADIRA.xlsx',
            'Arus Kas HIMADIRA',
            ['No', 'Tanggal', 'Tipe', 'Kategori', 'Keterangan', 'Program Kerja', 'Nominal (Rp)'],
            $rows
        );
    }

    public function cashDues()
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:CashDue'), 403);
        BackendApiClient::assertHealthy();
        $cabinet = Cabinet::active();
        $dues = CashDue::with(['user.division'])
            ->when($cabinet, fn ($q) => $q->where('cabinet_id', $cabinet->id))
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        $rows = $dues->values()->map(fn (CashDue $d, int $i) => [
            $i + 1,
            $d->user?->name ?? '-',
            $d->user?->nim ?? '-',
            $d->user?->division?->name ?? '-',
            $d->period_label,
            (int) $d->amount,
            strtoupper($d->status),
            $d->payment_method ?? '-',
            $d->paid_at?->format('Y-m-d H:i') ?? '-',
        ])->all();

        return XlsxExportService::download(
            'Monitoring-Iuran-Kas-HIMADIRA.xlsx',
            'Iuran Kas Pengurus',
            ['No', 'Nama Pengurus', 'NIM', 'Biro / Dept', 'Periode', 'Nominal (Rp)', 'Status', 'Metode', 'Tanggal Bayar'],
            $rows
        );
    }

    public function eventRegistrations(int $eventId)
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:Event'), 403);
        BackendApiClient::assertHealthy();
        $event = Event::with(['registrations' => fn ($q) => $q->orderBy('name')])->findOrFail($eventId);

        $rows = $event->registrations->values()->map(fn ($r, int $i) => [
            $i + 1,
            $r->registration_code,
            $r->nim,
            $r->name,
            $r->email,
            $r->phone,
            (int) $r->amount_paid,
            strtoupper($r->payment_status),
            $r->is_attended ? 'HADIR' : 'BELUM',
            $r->attended_at?->format('Y-m-d H:i') ?? '-',
            $r->certificate_code ?? '-',
        ])->all();

        return XlsxExportService::download(
            "Peserta-Event-{$event->slug}.xlsx",
            'Peserta Event',
            ['No', 'Kode Tiket', 'NIM', 'Nama', 'Email', 'WhatsApp', 'HTM (Rp)', 'Pembayaran', 'Kehadiran', 'Waktu Check-In', 'No. Sertifikat'],
            $rows
        );
    }

    public function oprecApplications()
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:OprecApplication'), 403);
        BackendApiClient::assertHealthy();
        $apps = OprecApplication::with(['batch', 'firstDivision', 'secondDivision', 'acceptedDivision'])
            ->latest()
            ->get();

        $rows = $apps->values()->map(fn (OprecApplication $a, int $i) => [
            $i + 1,
            $a->application_code,
            $a->batch?->title ?? '-',
            $a->batch?->oprec_type ?? 'pengurus',
            $a->nim,
            $a->name,
            $a->email,
            $a->phone,
            $a->committee_division_choice ?: ($a->firstDivision?->name ?? '-'),
            $a->secondDivision?->name ?? '-',
            $a->acceptedDivision?->name ?? '-',
            $a->interview_score ?? '-',
            strtoupper($a->status),
        ])->all();

        return XlsxExportService::download(
            'Rekap-Pelamar-Oprec-HIMADIRA.xlsx',
            'Pelamar Oprec',
            ['No', 'Kode', 'Gelombang', 'Jenis', 'NIM', 'Nama', 'Email', 'WA', 'Pilihan 1 / Panitia', 'Pilihan 2', 'Penempatan', 'Skor', 'Status'],
            $rows
        );
    }

    public function aspirations()
    {
        abort_unless(auth()->check() && auth()->user()->can('ViewAny:Aspiration'), 403);
        BackendApiClient::assertHealthy();
        $items = Aspiration::latest()->get();

        $rows = $items->values()->map(fn (Aspiration $a, int $i) => [
            $i + 1,
            $a->ticket_code,
            $a->created_at?->format('Y-m-d H:i') ?? '-',
            $a->is_anonymous ? 'Anonim' : ($a->sender_name ?: 'Mahasiswa'),
            $a->ai_category ?: 'Umum',
            $a->ai_urgency ?: 'Sedang',
            $a->ai_sentiment ?: 'Netral',
            strtoupper($a->status),
            $a->title,
            $a->content,
            $a->official_response ?: '-',
        ])->all();

        return XlsxExportService::download(
            'Rekap-Lapor-Dira-HIMADIRA.xlsx',
            'Lapor Dira',
            ['No', 'Kode Tiket', 'Tanggal', 'Pelapor', 'Kategori', 'Urgensi', 'Sentimen', 'Status', 'Judul', 'Uraian', 'Tanggapan Resmi'],
            $rows
        );
    }

    public function pengurusKpi(\Illuminate\Http\Request $request)
    {
        abort_unless(auth()->check() && auth()->user()->can('View:PengurusKpiPage'), 403);
        BackendApiClient::assertHealthy();
        $cabinet = $request->query('cabinet_id')
            ? Cabinet::find((int) $request->query('cabinet_id'))
            : Cabinet::active();

        $kpiRows = \App\Filament\Pages\PengurusKpiPage::computeKpiRows($cabinet);
        $rows = [];
        foreach ($kpiRows as $i => $r) {
            $rows[] = [
                $i + 1,
                $r['name'],
                $r['nim'],
                $r['position'],
                $r['division'],
                $r['att_pct'],
                $r['kas_pct'],
                $r['score'],
                $r['grade'],
            ];
        }

        return XlsxExportService::download(
            'Rapor-KPI-Pengurus-HIMADIRA.xlsx',
            'Rapor KPI Pengurus',
            ['Rank', 'Nama', 'NIM', 'Jabatan', 'Biro / Departemen', 'Kehadiran (%)', 'Ketepatan Kas (%)', 'Skor KPI', 'Predikat'],
            $rows
        );
    }

    public function pemiraDpt(int $electionId)
    {
        abort_unless(auth()->check() && auth()->user()->can('View:PemiraDashboardPage'), 403);
        BackendApiClient::assertHealthy();
        $election = \App\Models\Election::findOrFail($electionId);
        $votes = \App\Models\ElectionVote::where('election_id', $election->id)
            ->orderBy('voted_at')
            ->get(['receipt_code', 'voter_name', 'voter_nim', 'voter_unit', 'voted_at']);

        $rows = $votes->values()->map(fn ($v, int $i) => [
            $i + 1,
            $v->receipt_code ?: ('VOTE-' . $v->id),
            $v->voter_name,
            $v->voter_nim,
            $v->voter_unit ?: 'Mahasiswa D3 RPLA',
            $v->voted_at?->format('Y-m-d H:i:s') ?? '-',
        ])->all();

        return XlsxExportService::download(
            "DPT-Hadir-Pemira-{$election->slug}.xlsx",
            'DPT Hadir Pemira',
            ['No', 'Kode Bukti Partisipasi', 'Nama Pemilih', 'NIM', 'Unit / Status', 'Waktu Coblos'],
            $rows
        );
    }
}
