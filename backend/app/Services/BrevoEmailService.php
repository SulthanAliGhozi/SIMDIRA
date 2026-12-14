<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class BrevoEmailService
{
    public function send(string $toEmail, string $toName, string $subject, string $htmlContent): bool
    {
        $apiKey = (string) config('simdira.brevo.api_key');
        $senderEmail = (string) config('simdira.brevo.sender_email');
        $senderName = (string) config('simdira.brevo.sender_name');

        if ($apiKey === '' || $senderEmail === '') {
            Log::info('[SIMDIRA][Brevo Fallback Log] Email tercatat (BREVO_API_KEY belum diisi)', [
                'to' => "{$toName} <{$toEmail}>",
                'subject' => $subject,
            ]);

            return true;
        }

        $response = Http::timeout(15)
            ->withHeaders([
                'api-key' => $apiKey,
                'accept' => 'application/json',
                'content-type' => 'application/json',
            ])
            ->post(config('simdira.brevo.endpoint'), [
                'sender' => [
                    'name' => $senderName,
                    'email' => $senderEmail,
                ],
                'to' => [
                    [
                        'email' => $toEmail,
                        'name' => $toName,
                    ],
                ],
                'subject' => $subject,
                'htmlContent' => $htmlContent,
            ]);

        if ($response->failed()) {
            Log::error('[SIMDIRA][Brevo API Error]', [
                'status' => $response->status(),
                'body' => $response->body(),
                'to' => $toEmail,
            ]);

            return false;
        }

        Log::info('[SIMDIRA][Brevo API Sent]', [
            'to' => $toEmail,
            'subject' => $subject,
            'messageId' => $response->json('messageId'),
        ]);

        return true;
    }
}
