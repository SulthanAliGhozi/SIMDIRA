<?php

namespace App\Services;

use App\Models\Aspiration;
use App\Models\Cabinet;
use App\Models\Division;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\Inventory;
use App\Models\InventoryLoan;
use App\Models\OprecBatch;
use App\Models\Post;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiAiService
{
    /**
     * @return array<int, string>
     */
    protected function geminiKeys(): array
    {
        $keys = config('simdira.gemini.api_keys', []);
        if (! is_array($keys)) {
            $keys = [];
        }

        $single = trim((string) config('simdira.gemini.api_key', ''));
        if ($single !== '' && ! in_array($single, $keys, true)) {
            array_unshift($keys, $single);
        }

        return array_values(array_filter(array_map('trim', $keys)));
    }

    public function isConfigured(): bool
    {
        return count($this->geminiKeys()) > 0 || filled(config('simdira.openrouter.api_key'));
    }

    /**
     * Chatbot Asisten HIMADIRA grounded with live database context (RAG / Tool data).
     */
    public function chatWithAssistant(string $userMessage): string
    {
        $contextData = $this->gatherLiveOrganizationContext($userMessage);

        if (! $this->isConfigured()) {
            return $this->buildSmartLocalReply($userMessage, $contextData);
        }

        $systemPrompt = "Kamu adalah Asisten Virtual resmi SIMDIRA (Sistem Informasi Manajemen HIMADIRA - Himpunan Mahasiswa D3 Rekayasa Perangkat Lunak Aplikasi, Fakultas Ilmu Terapan, Telkom University, Kabinet Resonansi). "
            . "Jawablah pertanyaan mahasiswa atau pengurus dengan ramah, ringkas, akurat, dan dalam Bahasa Indonesia. "
            . "ATURAN FORMAT: Tulis teks biasa yang rapi (boleh memakai daftar poin dengan tanda '- '), JANGAN gunakan format markdown seperti **tebal**, ### heading, atau backtick. "
            . "Gunakan HANYA data real-time dari database SIMDIRA berikut ini agar tidak mengarang fakta:\n\n"
            . json_encode($contextData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        $reply = $this->callAi($systemPrompt, $userMessage);

        if ($reply) {
            return $this->cleanChatOutput($reply);
        }

        return $this->buildSmartLocalReply($userMessage, $contextData);
    }

    /**
     * Summarize raw meeting notes into structured summary & action items.
     *
     * @return array{summary: string, action_items: array<int, array{task: string, pic: string, deadline: string}>}
     */
    public function summarizeMeeting(string $title, string $rawNotes): array
    {
        if (! $this->isConfigured()) {
            $sentences = array_values(array_filter(array_map('trim', preg_split('/[\n\.]+/', $rawNotes))));
            $summary = "Ringkasan Rapat \"{$title}\": " . implode('. ', array_slice($sentences, 0, 3)) . '.';
            $actionItems = [];
            foreach (array_slice($sentences, 0, 3) as $idx => $line) {
                $actionItems[] = [
                    'task' => $line,
                    'pic' => 'Pengurus Terkait',
                    'deadline' => now()->addDays(($idx + 1) * 2)->toDateString(),
                ];
            }

            return ['summary' => $summary, 'action_items' => $actionItems];
        }

        $systemPrompt = 'Kamu adalah sekretaris AI profesional. Rangkum catatan rapat berikut dan keluarkan HANYA JSON valid dengan format: '
            . '{"summary": "ringkasan 2-4 kalimat Bahasa Indonesia", "action_items": [{"task": "...", "pic": "...", "deadline": "YYYY-MM-DD"}]}. '
            . 'Tanpa markdown backticks.';

        $raw = $this->callAi($systemPrompt, "Judul Rapat: {$title}\n\nCatatan Mentah:\n{$rawNotes}");
        $decoded = $this->extractJson($raw);

        if (is_array($decoded) && isset($decoded['summary'])) {
            return [
                'summary' => (string) $decoded['summary'],
                'action_items' => is_array($decoded['action_items'] ?? null) ? $decoded['action_items'] : [],
            ];
        }

        return [
            'summary' => $raw ?: "Ringkasan rapat {$title}: {$rawNotes}",
            'action_items' => [],
        ];
    }

    /**
     * Classify student aspiration into category, sentiment, and urgency.
     *
     * @return array{category: string, sentiment: string, urgency: string}
     */
    public function analyzeAspiration(string $title, string $content): array
    {
        $text = strtolower($title . ' ' . $content);

        if (! $this->isConfigured()) {
            $category = match (true) {
                str_contains($text, 'ac') || str_contains($text, 'wifi') || str_contains($text, 'lab') || str_contains($text, 'ruang') => 'Fasilitas',
                str_contains($text, 'kuliah') || str_contains($text, 'dosen') || str_contains($text, 'ujian') || str_contains($text, 'lomba') || str_contains($text, 'workshop') => 'Akademik',
                str_contains($text, 'proker') || str_contains($text, 'pengurus') || str_contains($text, 'himpunan') => 'Internal Himpunan',
                default => 'Umum',
            };

            $sentiment = match (true) {
                str_contains($text, 'rusak') || str_contains($text, 'putus') || str_contains($text, 'kecewa') || str_contains($text, 'lambat') || str_contains($text, 'segera') => 'Negatif',
                str_contains($text, 'terima kasih') || str_contains($text, 'bagus') || str_contains($text, 'apresiasi') || str_contains($text, 'keren') => 'Positif',
                default => 'Netral',
            };

            $urgency = ($sentiment === 'Negatif' || str_contains($text, 'segera') || str_contains($text, 'darurat')) ? 'Tinggi' : 'Sedang';

            return compact('category', 'sentiment', 'urgency');
        }

        $systemPrompt = 'Klasifikasikan aspirasi mahasiswa berikut ke dalam JSON valid tanpa markdown: '
            . '{"category": "Akademik|Fasilitas|Internal Himpunan|Kemahasiswaan|Umum", '
            . '"sentiment": "Positif|Netral|Negatif", '
            . '"urgency": "Rendah|Sedang|Tinggi"}.';

        $raw = $this->callAi($systemPrompt, "Judul: {$title}\nIsi: {$content}");
        $decoded = $this->extractJson($raw);

        if (is_array($decoded)) {
            return [
                'category' => (string) ($decoded['category'] ?? 'Umum'),
                'sentiment' => (string) ($decoded['sentiment'] ?? 'Netral'),
                'urgency' => (string) ($decoded['urgency'] ?? 'Sedang'),
            ];
        }

        return ['category' => 'Umum', 'sentiment' => 'Netral', 'urgency' => 'Sedang'];
    }

    /**
     * Generate official letter draft or event announcement post.
     */
    public function generateDraft(string $type, string $topic, string $recipientOrAudience = ''): string
    {
        if (! $this->isConfigured()) {
            if ($type === 'letter') {
                return "Dengan hormat,\n\nSehubungan dengan akan dilaksanakannya kegiatan {$topic} oleh Himpunan Mahasiswa HIMADIRA, kami memohon perhatian dan kerja sama dari {$recipientOrAudience} untuk mendukung kelancaran kegiatan tersebut.\n\nDemikian surat ini kami sampaikan. Atas perhatian dan kerja sama yang diberikan, kami ucapkan terima kasih.\n\nHormat kami,\nPengurus Himpunan Mahasiswa HIMADIRA";
            }

            return "Halo Mahasiswa HIMADIRA!\n\nYuk ikuti {$topic}! Kegiatan ini hadir untuk menambah wawasan, relasi, dan pengalaman seru bersama keluarga besar HIMADIRA. Jangan sampai kehabisan kuota ya, segera daftarkan dirimu langsung melalui Portal SIMDIRA sekarang juga!";
        }

        $systemPrompt = $type === 'letter'
            ? 'Kamu adalah Sekretaris Himpunan Mahasiswa HIMADIRA. Buat draf isi surat resmi Bahasa Indonesia yang sopan, rapi, dan siap pakai tanpa header nomor surat.'
            : 'Kamu adalah tim Biro Media Informasi HIMADIRA. Buat draf pengumuman/berita event Bahasa Indonesia yang menarik, informatif, dan ramah mahasiswa.';

        $prompt = "Topik: {$topic}" . ($recipientOrAudience !== '' ? "\nTujuan/Audiens: {$recipientOrAudience}" : '');

        return $this->callAi($systemPrompt, $prompt)
            ?: "Draf untuk {$topic} siap disunting.";
    }

    protected function gatherLiveOrganizationContext(string $userMessage): array
    {
        $cabinet = Cabinet::active();

        $divisions = Division::withCount('users')
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Division $d) => [
                'nama' => $d->name,
                'kode' => $d->code,
                'tipe' => $d->unit_type,
                'jumlah_pengurus' => $d->users_count,
                'program_kerja' => $d->work_programs ?? [],
            ])->toArray();

        $events = Event::with(['division', 'scheduleTag'])
            ->whereIn('status', ['approved'])
            ->where('end_at', '>=', now()->subDay())
            ->orderBy('start_at')
            ->limit(8)
            ->get()
            ->map(fn (Event $e) => [
                'judul' => $e->title,
                'divisi' => $e->division?->name ?? 'HIMADIRA',
                'kategori' => $e->scheduleTag?->name,
                'mulai' => $e->start_at->translatedFormat('d M Y H:i'),
                'selesai' => $e->end_at->translatedFormat('d M Y H:i'),
                'full_day' => $e->is_full_day,
                'lokasi' => $e->location,
                'harga_tiket' => $e->ticket_price > 0 ? 'Rp ' . number_format($e->ticket_price, 0, ',', '.') : 'Gratis',
                'sisa_kuota' => $e->quota > 0 ? $e->remaining_quota : 'Tidak dibatasi',
            ])->toArray();

        $inventories = Inventory::where('is_borrowable', true)
            ->orderBy('name')
            ->get()
            ->map(fn (Inventory $i) => [
                'kode' => $i->code,
                'nama' => $i->name,
                'stok_tersedia' => $i->available_stock,
                'stok_total' => $i->total_stock,
                'kondisi' => $i->condition,
            ])->toArray();

        $oprecs = OprecBatch::with(['picDivision', 'picUser'])
            ->where('is_active', true)
            ->get()
            ->map(fn (OprecBatch $b) => [
                'judul' => $b->title,
                'jenis' => $b->oprec_type === 'kepanitiaan' ? 'Oprec Kepanitiaan' : 'Oprec Pengurus',
                'pic_unit' => $b->picDivision?->name,
                'pic_staff' => $b->picUser?->name,
                'terbuka_untuk' => $b->audience === 'pengurus_saja' ? 'Khusus Pengurus' : 'Semua Mahasiswa D3 RPLA',
                'divisi_kepanitiaan' => $b->committee_divisions ?? [],
                'dibuka' => $b->start_date->translatedFormat('d M Y'),
                'ditutup' => $b->end_date->translatedFormat('d M Y'),
                'sedang_buka' => $b->is_open,
                'catatan' => 'Wajib login/daftar akun mahasiswa di portal untuk mendaftar Oprec.',
            ])->toArray();

        $posts = Post::where('is_published', true)
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Post $p) => [
                'judul' => $p->title,
                'kategori' => $p->category,
                'tanggal' => $p->published_at?->translatedFormat('d M Y'),
            ])->toArray();

        $galleries = Gallery::where('is_published', true)
            ->orderByDesc('event_date')
            ->limit(6)
            ->get()
            ->map(fn (Gallery $g) => [
                'judul' => $g->title,
                'kategori' => $g->category,
                'tanggal' => $g->event_date?->translatedFormat('d M Y'),
                'jumlah_foto' => count($g->allPhotos()),
                'google_drive' => $g->google_drive_url,
            ])->toArray();

        $ticketInfo = null;
        if (preg_match('/\b(INV-\d{4}-[A-Z0-9]+)\b/i', $userMessage, $m)) {
            $loan = InventoryLoan::with('inventory')->where('loan_code', strtoupper($m[1]))->first();
            $ticketInfo = $loan ? [
                'tipe' => 'Peminjaman Inventaris',
                'kode' => $loan->loan_code,
                'barang' => $loan->inventory?->name,
                'peminjam' => $loan->borrower_name,
                'status' => $loan->status,
                'tanggal_kembali' => $loan->expected_return_date?->translatedFormat('d M Y'),
            ] : ['pesan' => "Kode peminjaman {$m[1]} tidak ditemukan."];
        } elseif (preg_match('/\b(ASP-\d{4}-[A-Z0-9]+)\b/i', $userMessage, $m)) {
            $asp = Aspiration::where('ticket_code', strtoupper($m[1]))->first();
            $ticketInfo = $asp ? [
                'tipe' => 'Tiket Aspirasi (Lapor Dira)',
                'kode' => $asp->ticket_code,
                'judul' => $asp->title,
                'status' => $asp->status,
                'tanggapan_resmi' => $asp->official_response ?? 'Belum ada tanggapan resmi.',
            ] : ['pesan' => "Kode aspirasi {$m[1]} tidak ditemukan."];
        }

        $dateCheck = null;
        if (preg_match('/\b(20\d{2}-\d{2}-\d{2})\b/', $userMessage, $dm)) {
            $dateCheck = app(ScheduleConflictService::class)->inspectDate($dm[1]);
        }

        return [
            'kabinet_aktif' => [
                'nama' => $cabinet?->name,
                'visi' => $cabinet?->vision,
                'misi' => $cabinet?->mission,
            ],
            'struktur_biro_dan_departemen' => $divisions,
            'event_dan_kalender_terdekat' => $events,
            'stok_inventaris' => $inventories,
            'info_oprec' => $oprecs,
            'berita_terbaru' => $posts,
            'galeri_dokumentasi' => $galleries,
            'layanan_portal' => [
                'Galeri Dokumentasi' => 'Menu Galeri (/galeri) berisi album dokumentasi resmi HIMADIRA selama 1 periode Kabinet Resonansi beserta tautan folder Google Drive Full HD.',
                'Lapor Dira' => 'Menu Lapor Dira untuk mengirim aspirasi atau keluhan fasilitas/akademik (bisa anonim) dan mendapat kode tiket ASP-....',
                'Presensi Rapat' => 'Menu Presensi untuk pengurus yang sudah login menggunakan kode rapat dari Biro MO.',
                'Open Recruitment' => 'Menu Oprec untuk melamar menjadi pengurus atau panitia proker (login akun mahasiswa terlebih dahulu).',
                'Peminjaman Inventaris' => 'Menu Inventaris yang dikelola Departemen Ekraf untuk cek stok dan pinjam barang sekretariat.',
            ],
            'hasil_lacak_tiket' => $ticketInfo,
            'cek_tanggal' => $dateCheck,
        ];
    }

    protected function buildSmartLocalReply(string $message, array $ctx): string
    {
        $lower = strtolower($message);
        $cabinetName = $ctx['kabinet_aktif']['nama'] ?? 'HIMADIRA Kabinet Resonansi';

        if (! empty($ctx['hasil_lacak_tiket'])) {
            $t = $ctx['hasil_lacak_tiket'];
            if (isset($t['pesan'])) {
                return $t['pesan'];
            }
            if ($t['tipe'] === 'Peminjaman Inventaris') {
                return "Status Peminjaman {$t['kode']} ({$t['barang']} oleh {$t['peminjam']}): {$t['status']}. Rencana kembali: {$t['tanggal_kembali']}.";
            }

            return "Status Aspirasi {$t['kode']} (\"{$t['judul']}\"): {$t['status']}. Tanggapan resmi: {$t['tanggapan_resmi']}";
        }

        if (! empty($ctx['cek_tanggal'])) {
            $c = $ctx['cek_tanggal'];
            if ($c['available_full_day']) {
                return "Tanggal {$c['date']} masih kosong penuh di kalender {$cabinetName}. Silakan ajukan kegiatan melalui pengurus terkait.";
            }
            $list = collect($c['items'])->map(fn ($i) => "- {$i['title']} ({$i['type']}, {$i['time']})")->implode("\n");

            return "Pada tanggal {$c['date']} sudah terdapat jadwal:\n{$list}";
        }

        if (str_contains($lower, 'inventaris') || str_contains($lower, 'pinjam') || str_contains($lower, 'proyektor') || str_contains($lower, 'mic') || str_contains($lower, 'ht') || str_contains($lower, 'stok')) {
            $lines = collect($ctx['stok_inventaris'])->map(fn ($i) => "- {$i['nama']} ({$i['kode']}): tersedia {$i['stok_tersedia']}/{$i['stok_total']} unit ({$i['kondisi']})")->implode("\n");

            return "Berikut ketersediaan inventaris sekretariat HIMADIRA saat ini:\n{$lines}\n\nKamu bisa langsung mengajukan peminjaman di menu Inventaris.";
        }

        if (str_contains($lower, 'oprec') || str_contains($lower, 'daftar pengurus') || str_contains($lower, 'rekrutmen') || str_contains($lower, 'panitia')) {
            if (empty($ctx['info_oprec'])) {
                return 'Saat ini belum ada gelombang Open Recruitment yang dibuka.';
            }
            $lines = collect($ctx['info_oprec'])->map(fn ($b) => "- {$b['judul']} [{$b['jenis']}] ({$b['dibuka']} s.d. {$b['ditutup']})")->implode("\n");

            return "Gelombang Open Recruitment HIMADIRA yang aktif:\n{$lines}\n\nSilakan login atau daftar akun mahasiswa lalu buka menu Oprec di portal ini.";
        }

        if (str_contains($lower, 'lapor') || str_contains($lower, 'aspirasi')) {
            return "Untuk mengirim aspirasi atau keluhan melalui Lapor Dira:\n- Buka menu Lapor Dira di navigasi atas.\n- Isi judul dan detail aspirasi (bisa pilih mode Anonim).\n- Setelah terkirim, simpan kode tiket ASP-... untuk melacak tanggapan resmi Departemen Internal.";
        }

        if (str_contains($lower, 'event') || str_contains($lower, 'proker') || str_contains($lower, 'jadwal') || str_contains($lower, 'acara') || str_contains($lower, 'seminar') || str_contains($lower, 'workshop')) {
            $lines = collect($ctx['event_dan_kalender_terdekat'])->map(fn ($e) => "- {$e['judul']} ({$e['mulai']}, {$e['harga_tiket']}, sisa kuota: {$e['sisa_kuota']})")->implode("\n");

            return "Berikut agenda dan event terdekat {$cabinetName}:\n{$lines}\n\nCek selengkapnya di menu Event atau Kalender.";
        }

        return "Halo! Saya Asisten AI SIMDIRA ({$cabinetName}). Saya bisa membantu cek:\n"
            . "- Jadwal event dan proker terdekat\n"
            . "- Cek tanggal kosong (ketik format YYYY-MM-DD)\n"
            . "- Stok inventaris Departemen Ekraf\n"
            . "- Info Open Recruitment Pengurus & Kepanitiaan\n"
            . "- Lacak kode tiket INV-... atau ASP-...";
    }

    /**
     * Call Google Gemini API with automatic multi-key rotation, falling back to OpenRouter if configured.
     */
    protected function callAi(string $systemInstruction, string $userPrompt): ?string
    {
        $geminiReply = $this->callGemini($systemInstruction, $userPrompt);
        if ($geminiReply !== null) {
            return $geminiReply;
        }

        return $this->callOpenRouter($systemInstruction, $userPrompt);
    }

    protected function callGemini(string $systemInstruction, string $userPrompt): ?string
    {
        $keys = $this->geminiKeys();
        if (empty($keys)) {
            return null;
        }

        $model = (string) config('simdira.gemini.model', 'gemini-flash-lite-latest');
        $endpoint = rtrim((string) config('simdira.gemini.endpoint', 'https://generativelanguage.googleapis.com/v1beta/models'), '/');

        foreach ($keys as $idx => $apiKey) {
            $url = "{$endpoint}/{$model}:generateContent?key={$apiKey}";

            try {
                $response = Http::timeout(15)
                    ->acceptJson()
                    ->post($url, [
                        'system_instruction' => [
                            'parts' => [['text' => $systemInstruction]],
                        ],
                        'contents' => [
                            [
                                'role' => 'user',
                                'parts' => [['text' => $userPrompt]],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.4,
                            'maxOutputTokens' => 600,
                        ],
                    ]);

                if ($response->successful()) {
                    $text = $response->json('candidates.0.content.parts.0.text');
                    if (is_string($text) && trim($text) !== '') {
                        return trim($text);
                    }
                }

                Log::warning('[SIMDIRA][Gemini Key Rotation]', [
                    'key_index' => $idx,
                    'status' => $response->status(),
                ]);
            } catch (\Throwable $e) {
                Log::warning('[SIMDIRA][Gemini Exception]', [
                    'key_index' => $idx,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return null;
    }

    protected function callOpenRouter(string $systemInstruction, string $userPrompt): ?string
    {
        $apiKey = trim((string) config('simdira.openrouter.api_key', ''));
        if ($apiKey === '') {
            return null;
        }

        $model = (string) config('simdira.openrouter.model', 'openrouter/auto');
        $endpoint = rtrim((string) config('simdira.openrouter.endpoint', 'https://openrouter.ai/api/v1'), '/');

        try {
            $response = Http::timeout(18)
                ->withToken($apiKey)
                ->acceptJson()
                ->post("{$endpoint}/chat/completions", [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemInstruction],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                ]);

            if ($response->successful()) {
                $text = $response->json('choices.0.message.content');
                if (is_string($text) && trim($text) !== '') {
                    return trim($text);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('[SIMDIRA][OpenRouter Exception] ' . $e->getMessage());
        }

        return null;
    }

    protected function cleanChatOutput(string $text): string
    {
        $clean = str_replace(['**', '__', '```'], '', $text);
        $clean = preg_replace('/^#{1,6}\s*/m', '', $clean) ?? $clean;

        return trim($clean);
    }

    protected function extractJson(?string $text): ?array
    {
        if (! $text) {
            return null;
        }

        $clean = trim(preg_replace('/^```(?:json)?|```$/m', '', $text));
        $decoded = json_decode($clean, true);

        return is_array($decoded) ? $decoded : null;
    }
}
