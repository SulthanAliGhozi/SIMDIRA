<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimdiraFeatureTest extends TestCase
{
    public function test_all_frontend_and_admin_pages_return_502_when_backend_port_8001_is_offline(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Connection refused to http://127.0.0.1:8001');
        });

        $pages = [
            '/',
            '/kabinet',
            '/kalender',
            '/event',
            '/inventaris',
            '/inventaris/lacak',
            '/oprec',
            '/oprec/cek-status',
            '/aspirasi',
            '/presensi',
            '/login',
            '/register',
            '/admin',
            '/admin/login',
        ];

        foreach ($pages as $uri) {
            $res = $this->get($uri);
            $res->assertStatus(502);
            $res->assertSee('Backend REST API (Port 8001) Tidak Aktif');
        }

        $this->postJson('/api/chatbot', ['message' => 'halo'])
            ->assertStatus(502)
            ->assertJsonPath('code', 502);
    }

    public function test_frontend_home_renders_data_exclusively_from_backend_api(): void
    {
        Http::fake([
            '*/api/portal/home' => Http::response([
                'cabinet' => ['id' => 1, 'name' => 'Kabinet Uji API 8001', 'vision' => 'Visi dari API 8001'],
                'settings' => ['about' => 'Deskripsi dari Backend API Port 8001'],
                'stats' => ['pengurus' => 40, 'biro' => 3, 'departemen' => 5, 'divisi' => 8, 'proker' => 9, 'inventaris' => 15],
                'hero_slides' => [
                    [
                        'id' => 1,
                        'title' => 'Slide Dinamis Admin Panel 8001',
                        'subtitle' => 'Diambil langsung dari Backend REST API',
                        'image_path' => 'himadira/teams/kabinet.jpg',
                        'cta_label' => 'Lihat Profil Kabinet',
                        'cta_url' => '/kabinet',
                    ],
                ],
                'active_oprecs' => [],
                'active_oprec' => null,
                'pimpinan' => [],
                'upcoming_events' => [],
                'latest_posts' => [],
                'divisions' => [],
            ], 200),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Slide Dinamis Admin Panel 8001')
            ->assertSee('Visi dari API 8001');
    }

    public function test_guest_is_redirected_to_login_when_submitting_attendance_or_oprec(): void
    {
        $this->post('/presensi', [
            'attendance_code' => 'RPT-PLENO1',
            'status' => 'hadir',
        ])->assertRedirect(route('portal.login', ['redirect' => '/presensi']));

        $this->post('/oprec/daftar', [
            'oprec_batch_id' => 1,
            'motivation' => 'Test',
        ])->assertRedirect(route('portal.login', ['redirect' => '/oprec']));
    }

    public function test_chatbot_proxies_request_to_backend_api_8001(): void
    {
        Http::fake([
            '*/api/chatbot' => Http::response([
                'reply' => 'Jawaban asli dari Backend REST API 8001',
                'powered_by' => 'SIMDIRA Backend REST API (:8001)',
            ], 200),
        ]);

        $this->postJson('/api/chatbot', ['message' => 'Event terdekat'])
            ->assertOk()
            ->assertJsonPath('reply', 'Jawaban asli dari Backend REST API 8001');
    }
}
