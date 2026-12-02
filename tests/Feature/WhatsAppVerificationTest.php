<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappVerification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppVerificationTest extends TestCase
{
    use DatabaseTransactions;

    protected User $unverifiedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->unverifiedUser = User::create([
            'name' => 'Google User Baru',
            'email' => 'google.baru.' . uniqid() . '@gmail.com',
            'google_id' => 'gid-' . uniqid(),
            'phone_number' => null,
            'phone_verified_at' => null,
            'role' => Role::USER,
        ]);

        Setting::updateOrCreate(
            ['key' => 'openwa_api_key'],
            ['value' => 'test-openwa-key', 'group' => 'whatsapp', 'is_public' => false]
        );
        Setting::updateOrCreate(
            ['key' => 'openwa_enabled'],
            ['value' => 'true', 'group' => 'whatsapp', 'is_public' => false]
        );
        Setting::updateOrCreate(
            ['key' => 'openwa_bot_number'],
            ['value' => '6287869222283', 'group' => 'whatsapp', 'is_public' => false]
        );
    }

    public function test_verification_page_renders_and_validates_phone_formats(): void
    {
        $this->get('/verifikasi-whatsapp')
            ->assertStatus(200)
            ->assertSee('Verifikasi Nomor WhatsApp')
            ->assertSee('Verifikasi melalui WhatsApp');

        // Empty phone
        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '   '])
            ->assertStatus(422)
            ->assertJsonPath('data.phone_number.0', 'Nomor WhatsApp wajib diisi.');

        // Too short / invalid format
        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '08123'])
            ->assertStatus(422)
            ->assertJsonPath('data.phone_number.0', 'Format nomor tidak valid. Gunakan 08 diikuti 8-11 digit.');

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '1234567890'])
            ->assertStatus(422);

        // Valid 08 format & +62 format
        Http::fake([
            '*/health' => Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200),
        ]);

        $start1 = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '+62 812-3456-7890']);

        $start1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.phone_number', '081234567890')
            ->assertJsonPath('data.chat_id', '6281234567890@c.us')
            ->assertJsonPath('data.status', 'pending');

        $token = $start1->json('data.token');
        $this->assertMatchesRegularExpression('/^GK-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $token);
        $this->assertStringContainsString('https://wa.me/6287869222283?text=', (string) $start1->json('data.wa_url'));
        $this->assertStringContainsString($token, (string) $start1->json('data.message_text'));
    }

    public function test_openwa_webhook_authentication_and_successful_verification(): void
    {
        Http::fake([
            '*/health' => Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200),
            '*/api/messages/sendText' => Http::response(['success' => true], 200),
        ]);

        $start = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '081234567890'])
            ->assertStatus(200);

        $token = $start->json('data.token');
        $messageText = $start->json('data.message_text');

        // Wrong OpenWA API key rejected
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281234567890@c.us',
            'body' => $messageText,
        ], ['X-API-Key' => 'wrong-key'])->assertStatus(401);

        // Valid OpenWA webhook verifies user and triggers confirmation message
        $webhook = $this->postJson('/api/whatsapp/webhook', [
            'from' => '6281234567890@c.us',
            'body' => $messageText,
        ], ['X-API-Key' => 'test-openwa-key']);

        $webhook->assertStatus(200)
            ->assertJsonPath('data.outcome', 'verified')
            ->assertJsonPath('data.phone_number', '081234567890');

        $this->unverifiedUser->refresh();
        $this->assertEquals('081234567890', $this->unverifiedUser->phone_number);
        $this->assertNotNull($this->unverifiedUser->phone_verified_at);
        $this->assertTrue($this->unverifiedUser->isWhatsappVerified());

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->getJson('/api/whatsapp-verification/status')
            ->assertStatus(200)
            ->assertJsonPath('data.is_whatsapp_verified', true)
            ->assertJsonPath('data.user.is_whatsapp_verified', true);

        Http::assertSent(function ($request) use ($token) {
            return str_contains($request->url(), '/api/messages/sendText')
                && $request['to'] === '6281234567890@c.us'
                && str_contains((string) $request['content'], 'berhasil diverifikasi')
                && !str_contains((string) $request['content'], $token);
        });
    }

    public function test_openwa_webhook_mismatch_and_expired_token_failures(): void
    {
        Http::fake([
            '*/health' => Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200),
            '*/api/messages/sendText' => Http::response(['success' => true], 200),
        ]);

        $start = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '081234567890'])
            ->assertStatus(200);

        $verificationId = $start->json('data.verification_id');
        $messageText = $start->json('data.message_text');

        // Different sender triggers mismatch failure
        $this->postJson('/api/whatsapp/webhook', [
            'from' => '6289999999999@c.us',
            'body' => $messageText,
        ], ['X-API-Key' => 'test-openwa-key'])
            ->assertStatus(200)
            ->assertJsonPath('data.outcome', 'failed')
            ->assertJsonPath('data.reason', 'mismatch');

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/check', ['verification_id' => $verificationId])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.failure_code', 'mismatch');

        $this->assertFalse($this->unverifiedUser->fresh()->isWhatsappVerified());

        // New attempt that expires before check
        $start2 = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '081234567890'])
            ->assertStatus(200);
        $v2 = WhatsappVerification::findOrFail($start2->json('data.verification_id'));
        $v2->update(['expires_at' => now()->subMinute()]);

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/check', ['verification_id' => $v2->id])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.failure_code', 'expired');
    }

    public function test_openwa_active_pull_polling_verifies_without_webhook(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/health')) {
                return Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200);
            }
            if (str_contains($url, '/getAllMessagesInChat')) {
                $token = WhatsappVerification::where('user_id', $this->unverifiedUser->id)
                    ->where('status', 'pending')
                    ->value('token');

                return Http::response([
                    'response' => [
                        [
                            'fromMe' => false,
                            'from' => '6281234567890@c.us',
                            'body' => "Kode verifikasi: {$token}",
                            'timestamp' => now()->timestamp,
                        ],
                    ],
                ], 200);
            }
            if (str_contains($url, '/api/messages/sendText')) {
                return Http::response(['success' => true], 200);
            }

            return Http::response([], 404);
        });

        $start = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '081234567890'])
            ->assertStatus(200);

        $check = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/check', [
                'verification_id' => $start->json('data.verification_id'),
            ]);

        $check->assertStatus(200)
            ->assertJsonPath('data.status', 'verified')
            ->assertJsonPath('data.user.is_whatsapp_verified', true)
            ->assertJsonPath('data.user.phone_number', '081234567890');

        $this->assertTrue($this->unverifiedUser->fresh()->isWhatsappVerified());
    }

    public function test_openwa_v5_nested_payload_message_and_lid_sender_resolution(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/health')) {
                return Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200);
            }
            if (str_contains($url, '/api/session/getHostNumber')) {
                return Http::response(['success' => true, 'data' => '6285133230617'], 200);
            }
            if (str_contains($url, '/api/contacts/checkNumberStatus')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => '110342055170224@lid',
                        'status' => 200,
                        'numberExists' => true,
                        'canReceiveMessage' => true,
                    ],
                ], 200);
            }
            if (str_contains($url, '/api/messages/sendText')) {
                return Http::response(['success' => true, 'data' => 'msg-ok'], 200);
            }

            return Http::response([], 404);
        });

        Setting::updateOrCreate(
            ['key' => 'openwa_bot_number'],
            ['value' => '6285133230617', 'group' => 'whatsapp', 'is_public' => false]
        );

        $start = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '087869222283'])
            ->assertStatus(200);

        $this->assertStringContainsString('https://wa.me/6285133230617?text=', (string) $start->json('data.wa_url'));
        $messageText = $start->json('data.message_text');

        // Exact OpenWA v5.15.0 webhook envelope with @lid sender
        $webhook = $this->postJson('/api/whatsapp/webhook?api_key=test-openwa-key', [
            'webhookId' => 'wh-001',
            'sessionId' => 'session',
            'event' => 'message.received',
            'timestamp' => now()->timestamp * 1000,
            'payload' => [
                'ctx' => ['correlationId' => 'corr-1', 'ts' => now()->timestamp * 1000],
                'message' => [
                    'id' => 'false_110342055170224@lid_3EB0XYZ',
                    'from' => '110342055170224@lid',
                    'senderId' => '110342055170224@lid',
                    'chatId' => '110342055170224@lid',
                    'fromMe' => false,
                    'isGroupMsg' => false,
                    'body' => $messageText,
                ],
            ],
        ]);

        $webhook->assertStatus(200)
            ->assertJsonPath('data.outcome', 'verified')
            ->assertJsonPath('data.phone_number', '087869222283');

        $this->assertTrue($this->unverifiedUser->fresh()->isWhatsappVerified());
    }

    public function test_openwa_active_pull_detects_cross_number_mismatch_without_webhook(): void
    {
        Http::fake(function ($request) {
            $url = $request->url();
            if (str_contains($url, '/health')) {
                return Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200);
            }
            if (str_contains($url, '/api/contacts/checkNumberStatus')) {
                return Http::response(['success' => true, 'data' => ['id' => '62878626565551@c.us', 'status' => 404, 'canReceiveMessage' => false]], 200);
            }
            if (str_contains($url, '/api/chats/getAll')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        ['id' => '110342055170224@lid', 't' => now()->timestamp, 'unreadCount' => 1, 'isGroup' => false],
                    ],
                ], 200);
            }
            if (str_contains($url, '/api/messages/getAll')) {
                if (str_contains($url, '110342055170224%40lid') || str_contains($url, '110342055170224@lid')) {
                    $token = WhatsappVerification::where('user_id', $this->unverifiedUser->id)
                        ->where('status', 'pending')
                        ->value('token');

                    return Http::response([
                        'success' => true,
                        'data' => [
                            [
                                'fromMe' => false,
                                'from' => '110342055170224@lid',
                                'chatId' => '110342055170224@lid',
                                'body' => "Kode verifikasi: {$token}",
                                'timestamp' => now()->timestamp,
                            ],
                        ],
                    ], 200);
                }

                return Http::response(['success' => true, 'data' => 'ERROR: Chat not found'], 200);
            }
            if (str_contains($url, '/api/messages/sendText')) {
                return Http::response(['success' => true, 'data' => 'msg-reply-ok'], 200);
            }

            return Http::response([], 404);
        });

        $start = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '0878626565551'])
            ->assertStatus(200);

        $check = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/check', [
                'verification_id' => $start->json('data.verification_id'),
            ]);

        $check->assertStatus(200)
            ->assertJsonPath('data.status', 'failed')
            ->assertJsonPath('data.failure_code', 'mismatch');

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/api/messages/sendText')
                && $request['to'] === '110342055170224@lid'
                && str_contains((string) $request['content'], 'tidak cocok');
        });
    }

    public function test_changing_phone_generates_new_token_and_never_spams_on_old_failed_messages(): void
    {
        Setting::updateOrCreate(
            ['key' => 'openwa_bot_number'],
            ['value' => '6285133230617', 'group' => 'whatsapp', 'is_public' => false]
        );

        $sendTextCount = 0;

        Http::fake(function ($request) use (&$sendTextCount) {
            $url = $request->url();
            if (str_contains($url, '/health')) {
                return Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200);
            }
            if (str_contains($url, '/api/contacts/checkNumberStatus')) {
                if (str_contains($url, '6287869222283')) {
                    return Http::response(['success' => true, 'data' => ['id' => '110342055170224@lid', 'status' => 200, 'numberExists' => true, 'canReceiveMessage' => true]], 200);
                }

                return Http::response(['success' => true, 'data' => ['id' => '62878626565551@c.us', 'status' => 404, 'canReceiveMessage' => false]], 200);
            }
            if (str_contains($url, '/api/chats/getAll')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        ['id' => '110342055170224@lid', 't' => now()->timestamp, 'unreadCount' => 2, 'isGroup' => false],
                    ],
                ], 200);
            }
            if (str_contains($url, '/api/messages/getAll')) {
                $oldFailedToken = WhatsappVerification::where('user_id', $this->unverifiedUser->id)
                    ->where('status', 'failed')
                    ->value('token');
                $currentPendingToken = WhatsappVerification::where('user_id', $this->unverifiedUser->id)
                    ->where('status', 'pending')
                    ->value('token');

                $msgs = [];
                if ($oldFailedToken) {
                    $msgs[] = [
                        'fromMe' => false,
                        'from' => '110342055170224@lid',
                        'chatId' => '110342055170224@lid',
                        'body' => "Kode verifikasi: {$oldFailedToken}",
                        'timestamp' => now()->subSeconds(2)->timestamp,
                    ];
                }
                if ($currentPendingToken) {
                    $msgs[] = [
                        'fromMe' => false,
                        'from' => '110342055170224@lid',
                        'chatId' => '110342055170224@lid',
                        'body' => "Kode verifikasi: {$currentPendingToken}",
                        'timestamp' => now()->timestamp,
                    ];
                }

                return Http::response(['success' => true, 'data' => $msgs], 200);
            }
            if (str_contains($url, '/api/messages/sendText')) {
                $sendTextCount++;
                return Http::response(['success' => true, 'data' => 'ok'], 200);
            }

            return Http::response([], 404);
        });

        // 1. User first submits wrong phone -> mismatch fails once
        $first = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '0878626565551'])
            ->assertStatus(200);
        $firstToken = $first->json('data.token');

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/check', ['verification_id' => $first->json('data.verification_id')])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'failed');

        // Re-checking the same failed verification must NOT re-send bot reply
        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/check', ['verification_id' => $first->json('data.verification_id')])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'failed');

        $this->assertEquals(1, $sendTextCount);

        // 2. User cancels an active pending session when clicking "Ubah Nomor WhatsApp" -> old pending becomes superseded
        $temp = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '08785262854'])
            ->assertStatus(200);
        $tempToken = $temp->json('data.token');
        $this->assertNotEquals($firstToken, $tempToken);

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/cancel', ['verification_id' => $temp->json('data.verification_id')])
            ->assertStatus(200)
            ->assertJsonPath('data.cancelled', 1);

        $this->assertEquals('superseded', WhatsappVerification::findOrFail($temp->json('data.verification_id'))->status);

        // 3. User changes phone to real number -> brand new token generated & old failed message in chat must NOT spam or block verification
        $second = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', ['phone_number' => '087869222283'])
            ->assertStatus(200);
        $secondToken = $second->json('data.token');

        $this->assertNotEquals($firstToken, $secondToken);
        $this->assertNotEquals($tempToken, $secondToken);

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/check', ['verification_id' => $second->json('data.verification_id')])
            ->assertStatus(200)
            ->assertJsonPath('data.status', 'verified')
            ->assertJsonPath('data.user.phone_number', '087869222283');

        // Only 1 failure reply + 1 success reply total (zero spam)
        $this->assertEquals(2, $sendTextCount);
    }

    public function test_start_verification_saves_full_name_and_validates_empty_name(): void
    {
        $this->get('/verifikasi-whatsapp')
            ->assertStatus(200)
            ->assertSee('Verifikasi Nomor WhatsApp')
            ->assertSee('Nama Lengkap')
            ->assertSee('gk-wa-name');

        $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', [
                'name' => '   ',
                'phone_number' => '081234567890',
            ])
            ->assertStatus(422)
            ->assertJsonPath('data.name.0', 'Nama lengkap wajib diisi minimal 2 karakter.');

        Setting::updateOrCreate(
            ['key' => 'openwa_bot_number'],
            ['value' => '6285133230617', 'group' => 'whatsapp', 'is_public' => false]
        );

        Http::fake([
            '*/health' => Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200),
            '*/api/contacts/checkNumberStatus*' => Http::response(['success' => true, 'data' => ['id' => '6281234567890@c.us', 'numberExists' => true]], 200),
        ]);

        $res = $this->actingAs($this->unverifiedUser, 'sanctum')
            ->postJson('/api/whatsapp-verification/start', [
                'name' => '  Budi Santoso  ',
                'phone_number' => '081234567890',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.user.name', 'Budi Santoso')
            ->assertJsonPath('data.phone_number', '081234567890');

        $this->assertEquals('Budi Santoso', $this->unverifiedUser->fresh()->name);
        $this->assertSame($res->json('data.user.name'), 'Budi Santoso');
    }
}
