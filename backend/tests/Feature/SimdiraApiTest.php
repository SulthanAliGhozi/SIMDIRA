<?php

namespace Tests\Feature;

use App\Models\Aspiration;
use App\Models\Cabinet;
use App\Models\EventRegistration;
use App\Models\Inventory;
use App\Models\Letter;
use App\Models\MerchandiseOrder;
use App\Models\MerchandiseProduct;
use App\Models\ScheduleTag;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SimdiraApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function internalHeaders(?int $actorUserId = null): array
    {
        $headers = [
            'X-Internal-Api-Key' => (string) config('simdira.internal_api_key', 'simdira-internal-key-himadira-2026'),
        ];

        if ($actorUserId !== null) {
            $headers['X-Actor-User-Id'] = (string) $actorUserId;
        }

        return $headers;
    }

    public function test_health_and_core_read_endpoints_return_json_200(): void
    {
        $this->getJson('/api/health')->assertOk()->assertJsonPath('status', 'ok');
        $this->getJson('/api/dashboard/overview')->assertUnauthorized();
        $this->getJson('/api/dashboard/overview', $this->internalHeaders())
            ->assertOk()
            ->assertJsonStructure(['cabinet_name', 'stats', 'chart']);
        $this->getJson('/api/portal/home')->assertOk()->assertJsonStructure(['cabinet', 'stats', 'upcoming_events', 'divisions']);
        $this->getJson('/api/calendar')->assertOk()->assertJsonStructure(['cabinet', 'tags', 'events', 'meetings']);
        $this->getJson('/api/posts')->assertOk()->assertJsonStructure(['posts', 'categories', 'meta']);
        $this->getJson('/api/events')->assertOk()->assertJsonStructure(['events']);
        $this->getJson('/api/inventories')->assertOk()->assertJsonStructure(['inventories']);
        $this->getJson('/api/oprec')->assertOk()->assertJsonStructure(['batches', 'batch', 'divisions']);
        $this->getJson('/api/aspirations')->assertOk()->assertJsonStructure(['tracked', 'recent_resolved']);
        $this->getJson('/api/meetings/active')->assertOk()->assertJsonStructure(['meetings']);
        $this->getJson('/api/store')->assertOk()->assertJsonStructure(['products']);
        $this->getJson('/api/pemira')->assertOk()->assertJsonStructure(['election']);
    }

    public function test_internal_endpoints_reject_invalid_or_missing_api_key(): void
    {
        $this->postJson('/api/auth/login', ['login' => 'a@b.c', 'password' => '123456'])->assertUnauthorized();
        $this->getJson('/api/finance/summary', ['X-Internal-Api-Key' => 'wrong-key'])->assertUnauthorized();
        $this->postJson('/api/store/order', [])->assertUnauthorized();
    }

    public function test_calendar_conflict_api_blocks_blackout_and_overlap(): void
    {
        $cabinet = Cabinet::active();
        $divTag = ScheduleTag::where('slug', 'kegiatan-divisi')->firstOrFail();

        $this->postJson('/api/calendar/check-conflict', [
            'cabinet_id' => $cabinet->id,
            'start_at' => now()->addDays(19)->setTime(10, 0)->toDateTimeString(),
            'end_at' => now()->addDays(19)->setTime(12, 0)->toDateTimeString(),
            'schedule_tag_id' => $divTag->id,
        ], $this->internalHeaders())->assertOk()->assertJsonPath('has_conflict', true);

        $this->postJson('/api/calendar/check-conflict', [
            'cabinet_id' => $cabinet->id,
            'start_at' => now()->addDays(10)->setTime(14, 0)->toDateTimeString(),
            'end_at' => now()->addDays(10)->setTime(17, 0)->toDateTimeString(),
            'schedule_tag_id' => $divTag->id,
        ], $this->internalHeaders())->assertOk()->assertJsonPath('has_conflict', false);
    }

    public function test_event_registration_and_midtrans_webhook_flow(): void
    {
        Http::fake([
            '*midtrans*' => Http::response([
                'token' => 'snap-evt-token-123',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/evt',
            ], 200),
        ]);

        $regRes = $this->postJson('/api/events/seminar-nasional-himadira-2026/register', [
            'name' => 'Rina Kartika',
            'nim' => '240109999',
            'email' => 'rina@mahasiswa.test',
            'phone' => '081234500001',
        ], $this->internalHeaders())->assertCreated();

        // Duplicate registration by same NIM/email must be rejected
        $this->postJson('/api/events/seminar-nasional-himadira-2026/register', [
            'name' => 'Rina Kartika',
            'nim' => '240109999',
            'email' => 'rina@mahasiswa.test',
            'phone' => '081234500001',
        ], $this->internalHeaders())->assertStatus(422);

        $orderId = $regRes->json('midtrans_order_id');
        $code = $regRes->json('registration_code');

        // Reject invalid signature (fail-closed)
        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '25000',
            'transaction_status' => 'settlement',
            'signature_key' => 'invalid-signature',
        ])->assertForbidden();

        $serverKey = (string) config('simdira.midtrans.server_key', 'test-server-key');
        config()->set('simdira.midtrans.server_key', $serverKey);
        $validSignature = hash('sha512', $orderId . '200' . '25000' . $serverKey);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $orderId,
            'status_code' => '200',
            'gross_amount' => '25000',
            'transaction_status' => 'settlement',
            'signature_key' => $validSignature,
        ])->assertOk();

        $reg = EventRegistration::where('registration_code', $code)->firstOrFail();
        $this->assertSame('paid', $reg->payment_status);
        $this->assertTrue(Transaction::where('reference_id', $reg->id)->exists());

        // Case-insensitive ticket lookup
        $this->getJson('/api/events/tickets/' . strtolower($code))
            ->assertOk()
            ->assertJsonPath('registration.payment_status', 'paid');
    }

    public function test_dira_store_order_and_midtrans_webhook_settles_stock_and_cashflow(): void
    {
        Http::fake([
            '*midtrans*' => Http::response([
                'token' => 'snap-store-token-999',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/store',
            ], 200),
        ]);

        $product = MerchandiseProduct::where('is_active', true)->first();
        if (! $product) {
            $product = MerchandiseProduct::create([
                'name' => 'PDH HIMADIRA Test',
                'category' => 'PDH',
                'price' => 150000,
                'stock' => 10,
                'sizes' => ['M', 'L'],
                'is_active' => true,
            ]);
        }

        $initialStock = $product->stock;

        $res = $this->postJson('/api/store/order', [
            'merchandise_product_id' => $product->id,
            'buyer_name' => 'Budi Santoso',
            'buyer_nim' => '607062500111',
            'buyer_email' => 'budi@mahasiswa.test',
            'buyer_phone' => '081234567890',
            'size' => 'L',
            'quantity' => 2,
        ], $this->internalHeaders())->assertCreated();

        $orderCode = $res->json('order_code');
        $order = MerchandiseOrder::where('order_code', $orderCode)->firstOrFail();
        $this->assertNotNull($order->midtrans_order_id);
        $this->assertSame('snap-store-token-999', $order->midtrans_snap_token);

        $serverKey = (string) config('simdira.midtrans.server_key', 'test-server-key');
        config()->set('simdira.midtrans.server_key', $serverKey);
        $gross = (string) $order->total_amount;
        $sig = hash('sha512', $order->midtrans_order_id . '200' . $gross . $serverKey);

        $this->postJson('/api/webhooks/midtrans', [
            'order_id' => $order->midtrans_order_id,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'payment_type' => 'qris',
            'signature_key' => $sig,
        ])->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame($initialStock - 2, $product->fresh()->stock);
        $this->assertTrue(
            Transaction::where('reference_type', MerchandiseOrder::class)
                ->where('reference_id', $order->id)
                ->exists()
        );
    }

    public function test_anonymous_aspiration_hides_identity_and_email(): void
    {
        $res = $this->postJson('/api/aspirations', [
            'is_anonymous' => true,
            'sender_name' => 'Rahasia Mahasiswa',
            'sender_email' => 'rahasia@mahasiswa.test',
            'title' => 'WiFi Lab Lambat',
            'content' => 'Mohon perbaikan WiFi di ruang lab lantai 2.',
        ], $this->internalHeaders())->assertCreated();

        $ticketCode = $res->json('ticket_code');
        $asp = Aspiration::where('ticket_code', $ticketCode)->firstOrFail();
        $this->assertNull($asp->sender_name);
        $this->assertNull($asp->sender_email);

        $track = $this->getJson('/api/aspirations?code=' . $ticketCode)->assertOk();
        $track->assertJsonPath('tracked.sender_name', 'Anonim');
        $track->assertJsonMissingPath('tracked.sender_email');
    }

    public function test_inventory_loan_handover_and_return_updates_stock(): void
    {
        $inv = Inventory::where('code', 'BRG-002')->firstOrFail();
        $initialStock = $inv->available_stock;

        $loanRes = $this->postJson('/api/inventory-loans', [
            'inventory_id' => $inv->id,
            'quantity' => 2,
            'borrower_name' => 'Dina Lestari',
            'organization' => 'UKM Seni',
            'email' => 'dina@mahasiswa.test',
            'phone' => '081211223344',
            'loan_date' => now()->toDateString(),
            'expected_return_date' => now()->addDays(2)->toDateString(),
            'purpose' => 'Acara Pentas Seni',
        ], $this->internalHeaders())->assertCreated();

        $loanId = $loanRes->json('loan.id');

        $this->postJson("/api/inventory-loans/{$loanId}/handover", [], $this->internalHeaders())->assertOk();
        $this->assertSame($initialStock - 2, $inv->fresh()->available_stock);

        // Second handover on already borrowed loan must fail (422)
        $this->postJson("/api/inventory-loans/{$loanId}/handover", [], $this->internalHeaders())->assertStatus(422);

        $this->postJson("/api/inventory-loans/{$loanId}/return", [
            'return_condition' => 'baik',
        ], $this->internalHeaders())->assertOk();
        $this->assertSame($initialStock, $inv->fresh()->available_stock);

        // Second return on already returned loan must fail (422)
        $this->postJson("/api/inventory-loans/{$loanId}/return", [
            'return_condition' => 'baik',
        ], $this->internalHeaders())->assertStatus(422);
    }

    public function test_chatbot_api_returns_realtime_tracking_data(): void
    {
        config()->set('simdira.gemini.api_key', '');
        config()->set('simdira.gemini.api_keys', []);
        config()->set('simdira.openrouter.api_key', '');

        $this->postJson('/api/chatbot', ['message' => 'Lacak INV-2026-DEMO1'], $this->internalHeaders())
            ->assertOk()
            ->assertJsonStructure(['reply', 'powered_by']);
    }

    public function test_letter_auto_numbering(): void
    {
        $cabinet = Cabinet::active();
        $letter = Letter::create([
            'cabinet_id' => $cabinet->id,
            'type' => 'outgoing',
            'category_code' => 'SK',
            'subject' => 'SK Panitia Seminar',
            'sender_or_recipient' => 'Pengurus HIMADIRA',
            'letter_date' => Carbon::create(2026, 12, 9),
        ]);

        $this->assertMatchesRegularExpression('/^\d{3}\/SK\/HIMADIRA\/XII\/2026$/', $letter->letter_number);
    }

    public function test_student_can_register_login_reset_password_and_apply_to_kepanitiaan_oprec(): void
    {
        $reg = $this->postJson('/api/auth/register', [
            'name' => 'Mahasiswa Baru RPLA',
            'nim' => '607062530888',
            'email' => 'maba888@simdira.test',
            'phone' => '081234560888',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ], $this->internalHeaders())->assertCreated();

        $userId = $reg->json('user.id');
        $this->assertFalse($reg->json('user.is_pengurus'));

        $this->postJson('/api/auth/login', [
            'email' => 'maba888@simdira.test',
            'password' => 'secret123',
        ], $this->internalHeaders())->assertOk()->assertJsonPath('user.nim', '607062530888');

        // Profile includes store_orders and pemira_votes
        $this->getJson("/api/auth/profile/{$userId}", $this->internalHeaders())
            ->assertOk()
            ->assertJsonStructure(['user', 'stats', 'store_orders', 'pemira_votes']);

        // Password reset flow
        $this->postJson('/api/auth/forgot-password', [
            'email' => 'maba888@simdira.test',
        ], $this->internalHeaders())->assertOk();

        $tokenRow = DB::table('password_reset_tokens')->where('email', 'maba888@simdira.test')->first();
        $this->assertNotNull($tokenRow);

        $plainToken = 'test-reset-token-12345';
        DB::table('password_reset_tokens')
            ->where('email', 'maba888@simdira.test')
            ->update(['token' => Hash::make($plainToken), 'created_at' => now()]);

        $this->postJson('/api/auth/reset-password', [
            'email' => 'maba888@simdira.test',
            'token' => $plainToken,
            'password' => 'newpass123',
            'password_confirmation' => 'newpass123',
        ], $this->internalHeaders())->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'maba888@simdira.test',
            'password' => 'newpass123',
        ], $this->internalHeaders())->assertOk();

        $oprec = $this->getJson('/api/oprec')->assertOk();
        $kepanitiaan = collect($oprec->json('batches'))->firstWhere('oprec_type', 'kepanitiaan');
        $this->assertNotNull($kepanitiaan);
        $this->assertArrayHasKey('audience_label', $kepanitiaan);

        $applyRes = $this->postJson('/api/oprec/apply', [
            'oprec_batch_id' => $kepanitiaan['id'],
            'user_id' => $userId,
            'name' => 'Mahasiswa Baru RPLA',
            'nim' => '607062530888',
            'email' => 'maba888@simdira.test',
            'phone' => '081234560888',
            'committee_division_choice' => $kepanitiaan['committee_divisions'][0],
            'motivation' => 'Ingin ikut menyukseskan Kunjungan Industri HIMADIRA.',
        ], $this->internalHeaders())->assertCreated()->assertJsonStructure(['application_code']);

        // Duplicate application must be rejected
        $this->postJson('/api/oprec/apply', [
            'oprec_batch_id' => $kepanitiaan['id'],
            'user_id' => $userId,
            'name' => 'Mahasiswa Baru RPLA',
            'nim' => '607062530888',
            'email' => 'maba888@simdira.test',
            'phone' => '081234560888',
            'committee_division_choice' => $kepanitiaan['committee_divisions'][0],
            'motivation' => 'Coba daftar kedua kali.',
        ], $this->internalHeaders())->assertStatus(422);

        // Public check by NIM without requester_user_id must return null (anti-enumeration)
        $this->getJson('/api/oprec/check/607062530888')->assertOk()->assertJsonPath('application', null);
        // Check by application_code succeeds
        $this->getJson('/api/oprec/check/' . $applyRes->json('application_code'))
            ->assertOk()
            ->assertJsonPath('application.nim', '607062530888');
    }

    public function test_galleries_api_returns_albums_and_detail(): void
    {
        $list = $this->getJson('/api/galleries')
            ->assertOk()
            ->assertJsonStructure(['cabinet', 'stats' => ['total_albums', 'total_photos'], 'categories', 'galleries']);

        $this->assertGreaterThanOrEqual(3, $list->json('stats.total_albums'));
        $slug = $list->json('galleries.0.slug');

        $this->getJson("/api/galleries/{$slug}")
            ->assertOk()
            ->assertJsonStructure(['gallery' => ['id', 'title', 'slug', 'photos', 'photos_count'], 'related']);
    }
}
