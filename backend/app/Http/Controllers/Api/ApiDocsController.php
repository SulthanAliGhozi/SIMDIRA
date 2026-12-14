<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Route;

class ApiDocsController extends Controller
{
    public function ui()
    {
        $specUrl = url('/docs/api.json');

        $html = <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SIMDIRA REST API Docs · OpenAPI 3.0 (Port 8001)</title>
    <link rel="stylesheet" href="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui.css">
    <style>
        body { margin: 0; background: #F4F7FA; font-family: system-ui, -apple-system, sans-serif; }
        .sd-doc-bar {
            background: linear-gradient(120deg, #001D36 0%, #005DA3 100%);
            color: #fff;
            padding: 16px 28px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            border-bottom: 3px solid #FACC15;
        }
        .sd-doc-bar h1 { margin: 0; font-size: 18px; font-weight: 800; }
        .sd-doc-bar p { margin: 3px 0 0; font-size: 12.5px; color: #CBD5E1; }
        .sd-doc-badge {
            padding: 5px 12px;
            border-radius: 9999px;
            background: #FACC15;
            color: #001D36;
            font-size: 11.5px;
            font-weight: 800;
            text-decoration: none;
        }
        .swagger-ui .topbar { display: none; }
    </style>
</head>
<body>
    <div class="sd-doc-bar">
        <div>
            <h1>SIMDIRA Backend REST API · Dokumentasi Interaktif OpenAPI 3.0</h1>
            <p>HIMADIRA Telkom University · Pure JSON REST Service (Port 8001) — Klik endpoint lalu "Try it out" untuk uji langsung.</p>
        </div>
        <a href="{$specUrl}" target="_blank" class="sd-doc-badge">Unduh OpenAPI JSON</a>
    </div>
    <div id="swagger-ui"></div>
    <script src="https://unpkg.com/swagger-ui-dist@5.17.14/swagger-ui-bundle.js"></script>
    <script>
        window.onload = function () {
            SwaggerUIBundle({
                url: '{$specUrl}',
                dom_id: '#swagger-ui',
                deepLinking: true,
                defaultModelsExpandDepth: 0,
                docExpansion: 'list',
                filter: true,
            });
        };
    </script>
</body>
</html>
HTML;

        return response($html, 200)->header('Content-Type', 'text/html; charset=UTF-8');
    }

    public function spec()
    {
        $paths = [];
        $tagMap = [
            'health' => 'System & Health',
            'auth' => 'Autentikasi & Profil',
            'dashboard' => 'Dashboard Admin',
            'portal' => 'Portal & Kabinet',
            'calendar' => 'Kalender Anti-Bentrok',
            'posts' => 'Berita & Publikasi',
            'galleries' => 'Galeri Dokumentasi',
            'events' => 'Event, E-Tiket & Check-In QR',
            'certificates' => 'Verifikasi E-Sertifikat',
            'meetings' => 'Rapat & Presensi',
            'attendance' => 'Rapat & Presensi',
            'finance' => 'Keuangan & Iuran Kas',
            'cash-dues' => 'Keuangan & Iuran Kas',
            'inventories' => 'Inventaris & Peminjaman',
            'inventory-loans' => 'Inventaris & Peminjaman',
            'oprec' => 'Open Recruitment (Oprec)',
            'aspirations' => 'Lapor Dira (Aspirasi)',
            'store' => 'Dira Store (Merchandise Ekraf)',
            'pemira' => 'Pemira E-Voting HIMADIRA',
            'chatbot' => 'AI Gemini & Webhooks',
            'ai' => 'AI Gemini & Webhooks',
            'webhooks' => 'AI Gemini & Webhooks',
            'midtrans' => 'AI Gemini & Webhooks',
        ];

        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/')) {
                continue;
            }

            $openApiPath = '/' . $uri;
            $firstSegment = explode('/', substr($uri, 4))[0] ?? 'other';
            $tag = $tagMap[$firstSegment] ?? 'Lainnya';

            preg_match_all('/\{([^}]+)\}/', $uri, $paramMatches);
            $parameters = [];
            foreach ($paramMatches[1] ?? [] as $paramName) {
                $parameters[] = [
                    'name' => $paramName,
                    'in' => 'path',
                    'required' => true,
                    'schema' => ['type' => 'string'],
                ];
            }

            foreach ($route->methods() as $method) {
                $m = strtolower($method);
                if (in_array($m, ['head', 'options'], true)) {
                    continue;
                }

                $op = [
                    'tags' => [$tag],
                    'summary' => strtoupper($m) . ' ' . $openApiPath,
                    'responses' => [
                        '200' => ['description' => 'Sukses (JSON Response)'],
                        '422' => ['description' => 'Validasi gagal'],
                    ],
                ];

                if (! empty($parameters)) {
                    $op['parameters'] = $parameters;
                }
                if (in_array($m, ['post', 'put', 'patch'], true)) {
                    $op['requestBody'] = [
                        'required' => false,
                        'content' => [
                            'application/json' => [
                                'schema' => ['type' => 'object'],
                            ],
                        ],
                    ];
                }

                $paths[$openApiPath][$m] = $op;
            }
        }

        return response()->json([
            'openapi' => '3.0.3',
            'info' => [
                'title' => 'SIMDIRA Backend REST API — HIMADIRA Telkom University',
                'version' => '2.0.0',
                'description' => 'Pure JSON REST API Service untuk Sistem Informasi Manajemen HIMADIRA (Port 8001). Seluruh portal mahasiswa (:8000), aplikasi admin Filament, E-Tiket Midtrans, Scanner QR, Dira Store, Pemira E-Voting, dan AI Gemini mengonsumsi endpoint ini.',
            ],
            'servers' => [
                ['url' => rtrim(url('/'), '/'), 'description' => 'SIMDIRA Backend API Server (Port 8001)'],
            ],
            'paths' => $paths,
        ]);
    }
}
