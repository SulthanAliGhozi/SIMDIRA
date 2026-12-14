<?php

namespace App\Listeners;

use App\Events\AspirationSubmitted;
use App\Models\User;
use App\Services\BrevoEmailService;
use App\Services\GeminiAiService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\InteractsWithQueue;

class AnalyzeAspirationWithAi implements ShouldQueue
{
    use InteractsWithQueue;

    public int $tries = 3;

    public function handle(AspirationSubmitted $payload): void
    {
        $aspiration = $payload->aspiration->fresh();
        if (! $aspiration) {
            return;
        }

        $analysis = app(GeminiAiService::class)->analyzeAspiration(
            $aspiration->title,
            $aspiration->content
        );

        $aspiration->updateQuietly([
            'ai_category' => $analysis['category'],
            'ai_sentiment' => $analysis['sentiment'],
            'ai_urgency' => $analysis['urgency'],
        ]);

        // Notify Pimpinan / Super Admin via Brevo if High Urgency
        if ($analysis['urgency'] === 'Tinggi') {
            $bph = User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'pimpinan']))
                ->where('is_active', true)
                ->first();

            if ($bph?->email) {
                $ticketCode = e((string) $aspiration->ticket_code);
                $title = e((string) $aspiration->title);
                $category = e((string) $analysis['category']);
                $sentiment = e((string) $analysis['sentiment']);
                $content = nl2br(e((string) $aspiration->content));

                $html = "<h2>Alert Aspirasi Urgensi Tinggi - SIMDIRA</h2>"
                    . "<p><strong>Kode Tiket:</strong> {$ticketCode}<br>"
                    . "<strong>Judul:</strong> {$title}<br>"
                    . "<strong>Kategori AI:</strong> {$category} | <strong>Sentimen:</strong> {$sentiment}</p>"
                    . "<p>{$content}</p>";

                app(BrevoEmailService::class)->send(
                    $bph->email,
                    $bph->name,
                    "[SIMDIRA][URGENT] Aspirasi Baru {$aspiration->ticket_code}",
                    $html
                );
            }
        }
    }
}
