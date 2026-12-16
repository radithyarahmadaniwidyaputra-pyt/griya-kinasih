<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Helpers\GeneralNotification;
use App\Models\Bill;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\User;
use App\Notifications\Channels\WhatsAppChannel;
use App\Services\WhatsAppService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WhatsAppNotificationToggleTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $tenant;
    protected Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Toggle Test',
            'email' => 'admin.toggle.' . uniqid() . '@griyakinasih.test',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'phone_number' => '081111111111',
            'phone_verified_at' => now(),
        ]);

        $this->tenant = User::create([
            'name' => 'Penyewa Toggle Test',
            'email' => 'tenant.toggle.' . uniqid() . '@gmail.com',
            'password' => bcrypt('password'),
            'role' => Role::USER,
            'phone_number' => '087869222283',
            'phone_verified_at' => now(),
        ]);

        $this->property = Property::create([
            'name' => 'Kamar Toggle Test A1',
            'type' => PropertyType::KOS,
            'address' => 'Jl. Kaliurang KM 5',
            'description' => 'Kamar uji notifikasi OpenWA',
            'price' => 1500000,
            'unit' => 2,
            'occupied_unit' => 1,
            'status' => PropertyStatus::AVAILABLE,
            'duration' => PropertyDuration::MONTHLY,
        ]);

        foreach ([
            'openwa_enabled' => 'true',
            'openwa_api_key' => 'test-openwa-key',
            'notify_payment' => 'true',
            'notify_bill' => 'true',
            'notify_rental_expiry' => 'true',
            'notify_waiting_list' => 'true',
        ] as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => $key === 'openwa_enabled' || $key === 'openwa_api_key' ? 'whatsapp' : 'notification', 'is_public' => false]
            );
        }
    }

    public function test_general_notification_uses_synchronous_whatsapp_channel_only_without_queue_or_mail(): void
    {
        $jobsBefore = DB::table('jobs')->count();

        Http::fake([
            '*/api/messages/sendText' => Http::response(['success' => true, 'data' => 'msg-wa-ok'], 200),
        ]);

        $notification = new GeneralNotification('Tes Judul WA', 'Isi pesan tes.', 'notify_payment');
        $this->assertSame([WhatsAppChannel::class], $notification->via($this->tenant));

        $this->tenant->notify($notification);

        $this->assertSame($jobsBefore, DB::table('jobs')->count());

        Http::assertSent(function ($request) {
            return str_contains($request->url(), '/api/messages/sendText')
                && $request['to'] === '6287869222283@c.us'
                && str_contains((string) $request['content'], 'Tes Judul WA')
                && !str_contains((string) $request['content'], "\u{2014}");
        });
    }

    public function test_four_admin_notification_toggles_control_openwa_delivery(): void
    {
        $cases = [
            'notify_payment' => function () {
                $prop = Property::create([
                    'name' => 'Kamar Payment ' . uniqid(),
                    'type' => PropertyType::KOS,
                    'address' => 'Jl. Kaliurang KM 5',
                    'description' => 'Kamar uji notifikasi pembayaran',
                    'price' => 1500000,
                    'unit' => 2,
                    'occupied_unit' => 0,
                    'status' => PropertyStatus::AVAILABLE,
                    'duration' => PropertyDuration::MONTHLY,
                ]);
                $this->actingAs($this->tenant, 'sanctum')
                    ->postJson('/api/rentals', [
                        'property_id' => $prop->id,
                        'start_date' => Carbon::today()->toDateString(),
                        'duration_count' => 1,
                        'agreed' => true,
                    ])->assertStatus(201);
            },
            'notify_bill' => function () {
                $rental = Rental::create([
                    'user_id' => $this->tenant->id,
                    'property_id' => $this->property->id,
                    'start_date' => Carbon::today(),
                    'end_date' => Carbon::today()->addMonth(),
                    'status' => RentalStatus::ACTIVE,
                    'duration_count' => 1,
                ]);
                $bill = Bill::create([
                    'rental_id' => $rental->id,
                    'amount' => 1500000,
                    'due_date' => Carbon::today()->addDays(3),
                    'period_start' => Carbon::today(),
                    'period_end' => Carbon::today()->addMonth(),
                    'status' => BillStatus::PENDING,
                ]);
                $this->actingAs($this->admin, 'sanctum')
                    ->postJson("/api/bills/{$bill->id}/remind")
                    ->assertStatus(200);
            },
            'notify_rental_expiry' => function () {
                $rental = Rental::create([
                    'user_id' => $this->tenant->id,
                    'property_id' => $this->property->id,
                    'start_date' => Carbon::today(),
                    'end_date' => Carbon::today()->addMonth(),
                    'status' => RentalStatus::ACTIVE,
                    'duration_count' => 1,
                ]);
                $this->actingAs($this->admin, 'sanctum')
                    ->postJson("/api/rentals/{$rental->id}/terminate", [
                        'reason' => 'Kontrak berakhir untuk uji toggle.',
                    ])->assertStatus(200);
            },
            'notify_waiting_list' => function () {
                $fullProperty = Property::create([
                    'name' => 'Kamar Penuh Test',
                    'type' => PropertyType::KOS,
                    'address' => 'Jl. Kaliurang KM 6',
                    'description' => 'Kamar penuh uji waiting list',
                    'price' => 1400000,
                    'unit' => 1,
                    'occupied_unit' => 1,
                    'status' => PropertyStatus::FULL,
                    'duration' => PropertyDuration::MONTHLY,
                ]);
                $this->actingAs($this->tenant, 'sanctum')
                    ->postJson('/api/waiting-lists', [
                        'property_id' => $fullProperty->id,
                    ])->assertStatus(201);
            },
        ];

        $sendCount = 0;
        Http::fake(function ($request) use (&$sendCount) {
            if (str_contains($request->url(), '/api/messages/sendText')) {
                $sendCount++;
                return Http::response(['success' => true, 'data' => 'ok'], 200);
            }

            return Http::response([], 404);
        });

        foreach ($cases as $toggleKey => $triggerAction) {
            // 1. Toggle OFF -> 0 OpenWA sends
            $sendCount = 0;
            Setting::updateOrCreate(['key' => $toggleKey], ['value' => 'false', 'group' => 'notification', 'is_public' => false]);
            $triggerAction();
            $this->assertSame(0, $sendCount, "Toggle {$toggleKey}=false must suppress OpenWA send.");

            // 2. Toggle ON -> 1 OpenWA send
            $sendCount = 0;
            Setting::updateOrCreate(['key' => $toggleKey], ['value' => 'true', 'group' => 'notification', 'is_public' => false]);
            $triggerAction();
            $this->assertSame(1, $sendCount, "Toggle {$toggleKey}=true must trigger OpenWA send.");
        }
    }

    public function test_master_openwa_disabled_blocks_all_category_notifications(): void
    {
        $sendCount = 0;
        Http::fake(function ($request) use (&$sendCount) {
            if (str_contains($request->url(), '/api/messages/sendText')) {
                $sendCount++;
            }

            return Http::response(['success' => true], 200);
        });

        Setting::updateOrCreate(['key' => 'openwa_enabled'], ['value' => 'false', 'group' => 'whatsapp', 'is_public' => false]);

        $this->tenant->notify(new GeneralNotification('Judul', 'Pesan', 'notify_payment'));
        $this->tenant->notify(new GeneralNotification('Judul', 'Pesan', 'notify_bill'));
        $this->tenant->notify(new GeneralNotification('Judul', 'Pesan', 'notify_rental_expiry'));
        $this->tenant->notify(new GeneralNotification('Judul', 'Pesan', 'notify_waiting_list'));

        $this->assertSame(0, $sendCount);
    }

    public function test_send_message_falls_back_to_lid_when_openwa_v5_rejects_cus(): void
    {
        $targets = [];

        Http::fake(function ($request) use (&$targets) {
            $url = $request->url();
            if (str_contains($url, '/api/messages/sendText')) {
                $to = (string) ($request['to'] ?? '');
                $targets[] = $to;
                if ($to === '6287869222283@c.us') {
                    return Http::response(['success' => true, 'data' => 'ERROR: Chat not found'], 200);
                }

                return Http::response(['success' => true, 'data' => 'msg-lid-ok'], 200);
            }
            if (str_contains($url, '/api/contacts/checkNumberStatus')) {
                return Http::response([
                    'success' => true,
                    'data' => [
                        'id' => '110342055170224@lid',
                        'numberExists' => true,
                        'canReceiveMessage' => true,
                    ],
                ], 200);
            }

            return Http::response([], 404);
        });

        $result = WhatsAppService::sendMessage('087869222283', 'Tes fallback LID', 'notify_bill');

        $this->assertTrue($result['success']);
        $this->assertSame(['6287869222283@c.us', '110342055170224@lid'], $targets);
    }

    public function test_waiting_list_store_creates_system_notification_and_settings_status_exposes_toggles(): void
    {
        Http::fake([
            '*/health' => Http::response(['connected' => true, 'session' => ['state' => 'READY', 'ready' => true]], 200),
            '*/api/session/getHostNumber' => Http::response(['success' => true, 'data' => '6285133230617'], 200),
            '*/api/messages/sendText' => Http::response(['success' => true, 'data' => 'ok'], 200),
        ]);

        $fullProperty = Property::create([
            'name' => 'Kamar WL Notif',
            'type' => PropertyType::KOS,
            'address' => 'Jl. Seturan',
            'description' => 'Kamar penuh',
            'price' => 1100000,
            'unit' => 1,
            'occupied_unit' => 1,
            'status' => PropertyStatus::FULL,
            'duration' => PropertyDuration::MONTHLY,
        ]);

        $this->actingAs($this->tenant, 'sanctum')
            ->postJson('/api/waiting-lists', ['property_id' => $fullProperty->id])
            ->assertStatus(201);

        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->tenant->id,
            'title' => 'Terdaftar di Waiting List: Kamar WL Notif',
        ]);

        Setting::updateOrCreate(['key' => 'notify_bill'], ['value' => 'false', 'group' => 'notification', 'is_public' => false]);

        $this->actingAs($this->admin, 'sanctum')
            ->getJson('/api/settings/whatsapp-status')
            ->assertStatus(200)
            ->assertJsonPath('data.notification_toggles.openwa_enabled', true)
            ->assertJsonPath('data.notification_toggles.notify_payment', true)
            ->assertJsonPath('data.notification_toggles.notify_bill', false)
            ->assertJsonPath('data.notification_toggles.notify_rental_expiry', true)
            ->assertJsonPath('data.notification_toggles.notify_waiting_list', true);
    }
}
