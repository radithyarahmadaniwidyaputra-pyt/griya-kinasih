<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\NotificationType;
use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\WaitingListStatus;
use App\Models\Bill;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UatHighMediumFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $userA;
    protected User $userB;
    protected User $outsider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin UAT Verifier',
            'email' => 'admin.uat.' . uniqid() . '@griyakinasih.test',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'phone_number' => '081100001111',
            'phone_verified_at' => now(),
        ]);

        $this->userA = User::create([
            'name' => 'Pengantre Pertama',
            'email' => 'waiter1.uat.' . uniqid() . '@gmail.com',
            'password' => bcrypt('password'),
            'role' => Role::USER,
            'phone_number' => '081200001111',
            'phone_verified_at' => now(),
        ]);

        $this->userB = User::create([
            'name' => 'Pengantre Kedua',
            'email' => 'waiter2.uat.' . uniqid() . '@gmail.com',
            'password' => bcrypt('password'),
            'role' => Role::USER,
            'phone_number' => '081200002222',
            'phone_verified_at' => now(),
        ]);

        $this->outsider = User::create([
            'name' => 'User Luar Antrean',
            'email' => 'outsider.uat.' . uniqid() . '@gmail.com',
            'password' => bcrypt('password'),
            'role' => Role::USER,
            'phone_number' => '081200003333',
            'phone_verified_at' => now(),
        ]);
    }

    public function test_r14_login_page_uses_oauth2_token_client_popup_closed_and_verifies_access_token(): void
    {
        config(['services.google.client_id' => 'test-client-id.apps.googleusercontent.com']);

        $res = $this->get('/login');
        $res->assertStatus(200)
            ->assertDontSee('google.accounts.id.initialize', false)
            ->assertSee('google.accounts.oauth2.initTokenClient', false)
            ->assertSee('popup_closed')
            ->assertSee('popup_failed_to_open')
            ->assertSee('Login dibatalkan');

        // Valid access_token belonging to our GOOGLE_CLIENT_ID succeeds
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'test-client-id.apps.googleusercontent.com',
                'azp' => 'test-client-id.apps.googleusercontent.com',
                'expires_in' => '3599',
                'email' => 'oauth.popup@gmail.com',
                'email_verified' => 'true',
                'sub' => 'google-sub-999111',
            ], 200),
            'https://openidconnect.googleapis.com/v1/userinfo*' => Http::response([
                'sub' => 'google-sub-999111',
                'name' => 'Popup OAuth User',
                'email' => 'oauth.popup@gmail.com',
                'email_verified' => true,
                'picture' => 'https://lh3.googleusercontent.com/a/default-user',
            ], 200),
        ]);

        $authOk = $this->postJson('/api/auth/google', [
            'access_token' => 'ya29.valid-test-access-token',
        ]);
        $authOk->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'oauth.popup@gmail.com');
        $this->assertNotEmpty($authOk->json('data.token'));
    }

    public function test_r40_r36_fifo_offered_unit_is_locked_against_outsiders_and_queue_jumpers(): void
    {
        Notification::fake();

        $property = Property::create([
            'name' => 'Kos FIFO Lock Test',
            'type' => PropertyType::KOS,
            'duration' => PropertyDuration::MONTHLY,
            'price' => 1350000,
            'address' => 'Jl. MT Haryono Brebes',
            'unit' => 1,
            'occupied_unit' => 1,
            'status' => PropertyStatus::FULL,
        ]);

        // UserA & UserB join waiting list in FIFO order while property is full
        $wl1Res = $this->actingAs($this->userA, 'sanctum')
            ->postJson('/api/waiting-lists', ['property_id' => $property->id])
            ->assertStatus(201);
        $wl1 = WaitingList::findOrFail($wl1Res->json('data.id'));
        $wl1->forceFill(['created_at' => Carbon::now()->subMinutes(10)])->save();

        $wl2Res = $this->actingAs($this->userB, 'sanctum')
            ->postJson('/api/waiting-lists', ['property_id' => $property->id])
            ->assertStatus(201);
        $wl2 = WaitingList::findOrFail($wl2Res->json('data.id'));
        $wl2->forceFill(['created_at' => Carbon::now()->subMinutes(5)])->save();

        // Simulate existing tenant cancelling initial unpaid booking -> releases unit & offers to WL-1
        $prevTenant = User::create([
            'name' => 'Penyewa Batal',
            'email' => 'prev.uat.' . uniqid() . '@gmail.com',
            'password' => bcrypt('password'),
            'role' => Role::USER,
            'phone_number' => '081200004444',
            'phone_verified_at' => now(),
        ]);
        $prevRental = Rental::create([
            'user_id' => $prevTenant->id,
            'property_id' => $property->id,
            'start_date' => Carbon::today(),
            'end_date' => Carbon::today()->addMonth(),
            'duration_count' => 1,
            'status' => RentalStatus::PAYMENT,
        ]);
        Bill::create([
            'rental_id' => $prevRental->id,
            'amount' => $property->price,
            'due_date' => Carbon::now()->addHours(24),
            'period_start' => Carbon::today(),
            'period_end' => Carbon::today()->addMonth(),
            'status' => BillStatus::PENDING,
        ]);

        $this->actingAs($prevTenant, 'sanctum')
            ->patchJson("/api/rentals/{$prevRental->id}/cancel")
            ->assertStatus(200);

        $wl1->refresh();
        $this->assertSame(WaitingListStatus::OFFERED, $wl1->status);

        // Public property detail shows 0 available_units because the 1 free unit is locked for WL-1
        $this->getJson("/api/properties/{$property->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.available_units', 0)
            ->assertJsonPath('data.offered_units', 1);

        // Outsider CANNOT steal the offered unit via POST /api/rentals
        $outsiderSteal = $this->actingAs($this->outsider, 'sanctum')
            ->postJson('/api/rentals', [
                'property_id' => $property->id,
                'start_date' => Carbon::today()->toDateString(),
                'duration_count' => 1,
                'agreed' => true,
            ]);
        $outsiderSteal->assertStatus(400);
        $this->assertStringContainsString('Waiting List', (string) $outsiderSteal->json('message'));

        // Queue-jumper UserB (still WAITING behind UserA) ALSO cannot bypass UserA via POST /api/rentals
        $jumperSteal = $this->actingAs($this->userB, 'sanctum')
            ->postJson('/api/rentals', [
                'property_id' => $property->id,
                'start_date' => Carbon::today()->toDateString(),
                'duration_count' => 1,
                'agreed' => true,
            ]);
        $jumperSteal->assertStatus(400);

        // Outsider CAN join the waiting list behind UserB while the unit is reserved
        $this->actingAs($this->outsider, 'sanctum')
            ->postJson('/api/waiting-lists', ['property_id' => $property->id])
            ->assertStatus(201);

        // If UserA's 24h offer expires, an outsider booking attempt auto-promotes UserB (FIFO) and still blocks outsider
        $wl1->update(['confirmation_deadline_at' => Carbon::now()->subMinute()]);

        $outsiderAfterExpiry = $this->actingAs($this->outsider, 'sanctum')
            ->postJson('/api/rentals', [
                'property_id' => $property->id,
                'start_date' => Carbon::today()->toDateString(),
                'duration_count' => 1,
                'agreed' => true,
            ]);
        $outsiderAfterExpiry->assertStatus(400);

        $this->assertSame(WaitingListStatus::EXPIRED, $wl1->fresh()->status);
        $this->assertSame(WaitingListStatus::OFFERED, $wl2->fresh()->status);

        // UserB confirms their FIFO offer -> succeeds & locks property as FULL
        $confirmRes = $this->actingAs($this->userB, 'sanctum')
            ->postJson("/api/waiting-lists/{$wl2->id}/confirm", [
                'start_date' => Carbon::today()->toDateString(),
            ]);
        $confirmRes->assertStatus(200);

        $this->assertSame(WaitingListStatus::CONFIRMED, $wl2->fresh()->status);
        $this->assertSame(PropertyStatus::FULL, $property->fresh()->status);
        $this->assertSame(1, (int) $property->fresh()->occupied_unit);
    }

    public function test_r72_indonesian_validation_messages_prevent_raw_translation_keys(): void
    {
        Storage::fake('public');

        $pdf = UploadedFile::fake()->create('dokumen.pdf', 120, 'application/pdf');

        // Property non-image upload
        $propRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/properties', [
            'name' => 'Kos Validasi Gambar',
            'type' => 'kos',
            'duration' => 'bulanan',
            'address' => 'Jl. Brebes',
            'price' => 1000000,
            'unit' => 2,
            'status' => 'tersedia',
            'images' => [$pdf],
        ]);
        $propRes->assertStatus(422);
        $rawJsonProp = json_encode($propRes->json());
        $this->assertStringNotContainsString('validation.', (string) $rawJsonProp);
        $this->assertStringContainsString('gambar', strtolower((string) $rawJsonProp));

        // Gallery non-image upload
        $galRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/galleries', [
            'title' => 'Galeri PDF Salah',
            'image' => $pdf,
        ]);
        $galRes->assertStatus(422);
        $rawJsonGal = json_encode($galRes->json());
        $this->assertStringNotContainsString('validation.', (string) $rawJsonGal);

        // Verify validation.uploaded key translates cleanly in Indonesian
        $uploadedMsg = __('validation.uploaded', ['attribute' => 'foto']);
        $this->assertNotSame('validation.uploaded', $uploadedMsg);
        $this->assertStringContainsString('gagal diunggah', $uploadedMsg);
    }

    public function test_r80_r90_r98_whatsapp_endpoints_report_failure_accurately_when_openwa_is_down(): void
    {
        foreach ([
            'openwa_enabled' => 'true',
            'openwa_api_key' => 'test-key',
            'notify_bill' => 'true',
            'notify_waiting_list' => 'true',
        ] as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v, 'group' => 'notification', 'is_public' => false]);
        }

        // Simulate OpenWA offline / 500 failure
        Http::fake([
            '*/api/messages/sendText' => Http::response(['success' => false, 'error' => 'Connection refused'], 500),
            '*' => Http::response([], 500),
        ]);

        $property = Property::create([
            'name' => 'Kos OpenWA Down Test',
            'type' => PropertyType::KOS,
            'duration' => PropertyDuration::MONTHLY,
            'price' => 1200000,
            'address' => 'Brebes',
            'unit' => 1,
            'occupied_unit' => 1,
            'status' => PropertyStatus::FULL,
        ]);

        $rental = Rental::create([
            'user_id' => $this->userA->id,
            'property_id' => $property->id,
            'start_date' => Carbon::today(),
            'end_date' => Carbon::today()->addMonth(),
            'duration_count' => 1,
            'status' => RentalStatus::ACTIVE,
        ]);
        $bill = Bill::create([
            'rental_id' => $rental->id,
            'amount' => 1200000,
            'due_date' => Carbon::today()->addDays(3),
            'period_start' => Carbon::today(),
            'period_end' => Carbon::today()->addMonth(),
            'status' => BillStatus::PENDING,
        ]);

        // R80: Bill remind when OpenWA fails
        $r80 = $this->actingAs($this->admin, 'sanctum')->postJson("/api/bills/{$bill->id}/remind");
        $r80->assertStatus(200)
            ->assertJsonPath('data.whatsapp_delivered', false)
            ->assertJsonPath('data.whatsapp_status', 'failed');
        $this->assertStringNotContainsString('berhasil dikirimkan via WhatsApp', (string) $r80->json('message'));
        $this->assertStringContainsString('gagal dikirim via WhatsApp', (string) $r80->json('message'));

        // R90: Waiting list notify & notify-all when OpenWA fails
        $wl = WaitingList::create([
            'user_id' => $this->userB->id,
            'property_id' => $property->id,
            'status' => WaitingListStatus::WAITING,
        ]);

        $r90Single = $this->actingAs($this->admin, 'sanctum')->postJson("/api/waiting-lists/{$wl->id}/notify");
        $r90Single->assertStatus(200)
            ->assertJsonPath('data.whatsapp_delivered', false)
            ->assertJsonPath('data.whatsapp_status', 'failed');
        $this->assertStringNotContainsString('berhasil dikirimkan via WhatsApp', (string) $r90Single->json('message'));

        $r90All = $this->actingAs($this->admin, 'sanctum')->postJson('/api/waiting-lists/notify-all', [
            'property_id' => $property->id,
        ]);
        $r90All->assertStatus(200)
            ->assertJsonPath('data.whatsapp_delivered', false)
            ->assertJsonPath('data.whatsapp_status', 'failed');
        $this->assertStringNotContainsString('berhasil dikirimkan via WhatsApp', (string) $r90All->json('message'));

        // R98: Broadcast send when OpenWA fails
        $sysNotif = SystemNotification::create([
            'title' => 'Broadcast Uji OpenWA Mati',
            'message' => 'Tes pesan broadcast.',
            'type' => NotificationType::SYSTEM_ANNOUNCEMENT,
            'target_audience' => 'waiting_list',
        ]);

        $r98 = $this->actingAs($this->admin, 'sanctum')->postJson("/api/system-notifications/{$sysNotif->id}/send");
        $r98->assertStatus(200)
            ->assertJsonPath('data.whatsapp_delivered', false)
            ->assertJsonPath('data.whatsapp_status', 'failed');
        $this->assertStringNotContainsString('berhasil dikirimkan via WhatsApp', (string) $r98->json('message'));
        $this->assertStringContainsString('gagal dikirim via WhatsApp', (string) $r98->json('message'));
    }

    public function test_r38_rental_store_requires_agreed_field(): void
    {
        Notification::fake();

        $property = Property::create([
            'name' => 'Kos Agreed Guard',
            'type' => PropertyType::KOS,
            'duration' => PropertyDuration::MONTHLY,
            'price' => 1100000,
            'address' => 'Brebes',
            'unit' => 2,
            'occupied_unit' => 0,
            'status' => PropertyStatus::AVAILABLE,
        ]);

        // Omitting agreed -> 422
        $missing = $this->actingAs($this->userA, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $property->id,
            'start_date' => Carbon::today()->toDateString(),
            'duration_count' => 1,
        ]);
        $missing->assertStatus(422)
            ->assertJsonStructure(['data' => ['agreed']]);

        // agreed = false -> 422
        $falseAgreed = $this->actingAs($this->userA, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $property->id,
            'start_date' => Carbon::today()->toDateString(),
            'duration_count' => 1,
            'agreed' => false,
        ]);
        $falseAgreed->assertStatus(422);

        // agreed = true -> 201
        $ok = $this->actingAs($this->userA, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $property->id,
            'start_date' => Carbon::today()->toDateString(),
            'duration_count' => 1,
            'agreed' => true,
        ]);
        $ok->assertStatus(201);
    }

    public function test_r49_recurring_and_next_period_bills_create_in_app_system_notifications(): void
    {
        Notification::fake();

        $property = Property::create([
            'name' => 'Kos Tagihan Lanjutan',
            'type' => PropertyType::KOS,
            'duration' => PropertyDuration::MONTHLY,
            'price' => 1250000,
            'address' => 'Brebes',
            'unit' => 3,
            'occupied_unit' => 2,
            'status' => PropertyStatus::AVAILABLE,
        ]);

        // 1. Test artisan bills:generate-recurring (H-10)
        $rental1 = Rental::create([
            'user_id' => $this->userA->id,
            'property_id' => $property->id,
            'start_date' => Carbon::today()->subDays(25),
            'end_date' => Carbon::today()->subDays(25)->addMonths(3),
            'duration_count' => 3,
            'status' => RentalStatus::ACTIVE,
        ]);
        Bill::create([
            'rental_id' => $rental1->id,
            'amount' => 1250000,
            'due_date' => Carbon::today()->subDays(24),
            'period_start' => Carbon::today()->subDays(25),
            'period_end' => Carbon::today()->addDays(5), // within H-10
            'status' => BillStatus::PAID,
        ]);

        Artisan::call('bills:generate-recurring');

        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->userA->id,
            'rental_id' => $rental1->id,
            'title' => 'Tagihan Sewa Periode Baru Telah Terbit',
        ]);

        // Verify visible in userA's in-app notifications API
        $bellRes = $this->actingAs($this->userA, 'sanctum')->getJson('/api/system-notifications');
        $bellRes->assertStatus(200);
        $titles = collect($bellRes->json('data.data'))->pluck('title')->all();
        $this->assertContains('Tagihan Sewa Periode Baru Telah Terbit', $titles);

        // 2. Test manual generateNextBill endpoint
        $rental2 = Rental::create([
            'user_id' => $this->userB->id,
            'property_id' => $property->id,
            'start_date' => Carbon::today()->subDays(20),
            'end_date' => Carbon::today()->subDays(20)->addMonths(2),
            'duration_count' => 2,
            'status' => RentalStatus::ACTIVE,
        ]);
        Bill::create([
            'rental_id' => $rental2->id,
            'amount' => 1250000,
            'due_date' => Carbon::today()->subDays(19),
            'period_start' => Carbon::today()->subDays(20),
            'period_end' => Carbon::today()->addDays(10),
            'status' => BillStatus::PAID,
        ]);

        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/rentals/{$rental2->id}/generate-next-bill")
            ->assertStatus(201);

        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->userB->id,
            'rental_id' => $rental2->id,
            'title' => 'Tagihan Sewa Baru Diterbitkan',
        ]);
    }

    public function test_r101_save_contact_settings_does_not_overwrite_admin_profile(): void
    {
        $page = $this->actingAs($this->admin)->get('/admin/pengaturan');
        $page->assertStatus(200);
        $html = $page->getContent();
        $this->assertStringNotContainsString("GK.api('/profile'", (string) $html);

        $originalName = $this->admin->name;
        $originalPhone = $this->admin->phone_number;

        $this->actingAs($this->admin, 'sanctum')->patchJson('/api/settings', [
            'settings' => [
                'contact_name' => 'Pengelola Griya Kinasih Brebes',
                'contact_phone' => '089988887777',
                'contact_email' => 'kontak@griyakinasih.com',
            ],
        ])->assertStatus(200);

        $this->admin->refresh();
        $this->assertSame($originalName, $this->admin->name);
        $this->assertSame($originalPhone, $this->admin->phone_number);
        $this->assertSame('Pengelola Griya Kinasih Brebes', Setting::get('contact_name'));
        $this->assertSame('089988887777', Setting::get('contact_phone'));
    }

    public function test_audit_edge_cases_fifo_admin_update_terminate_restore_and_property_expiry(): void
    {
        Notification::fake();

        $property = Property::create([
            'name' => 'Kos Audit Secondary Paths',
            'type' => PropertyType::KOS,
            'duration' => PropertyDuration::MONTHLY,
            'price' => 1400000,
            'address' => 'Brebes',
            'unit' => 1,
            'occupied_unit' => 1,
            'status' => PropertyStatus::FULL,
        ]);

        $activeRental = Rental::create([
            'user_id' => $this->outsider->id,
            'property_id' => $property->id,
            'start_date' => Carbon::today()->subDays(5),
            'end_date' => Carbon::today()->addDays(25),
            'duration_count' => 1,
            'status' => RentalStatus::ACTIVE,
        ]);

        // userA & userB enter FIFO queue
        $wlA = WaitingList::create([
            'user_id' => $this->userA->id,
            'property_id' => $property->id,
            'status' => WaitingListStatus::WAITING,
        ]);
        $wlA->forceFill(['created_at' => Carbon::now()->subMinutes(10)])->save();

        $wlB = WaitingList::create([
            'user_id' => $this->userB->id,
            'property_id' => $property->id,
            'status' => WaitingListStatus::WAITING,
        ]);
        $wlB->forceFill(['created_at' => Carbon::now()->subMinutes(5)])->save();

        // 1. Admin terminates with inspect_unit=true -> MAINTENANCE (must NOT offer yet)
        $this->actingAs($this->admin, 'sanctum')
            ->postJson("/api/rentals/{$activeRental->id}/terminate", [
                'reason' => 'Inspeksi rutin kamar kos.',
                'inspect_unit' => true,
            ])->assertStatus(200);

        $this->assertSame(PropertyStatus::MAINTENANCE, $property->fresh()->status);
        $this->assertSame(WaitingListStatus::WAITING, $wlA->fresh()->status);

        // Admin cannot manually force-offer while property is in MAINTENANCE
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/waiting-lists/{$wlA->id}", ['status' => WaitingListStatus::OFFERED->value])
            ->assertStatus(400);

        // 2. Admin restores property from perlu_pemeriksaan -> tersedia -> auto-offers to userA (FIFO)
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/properties/{$property->id}", ['status' => PropertyStatus::AVAILABLE->value])
            ->assertStatus(200);

        $wlA->refresh();
        $this->assertSame(WaitingListStatus::OFFERED, $wlA->status);
        $this->assertNotNull($wlA->confirmation_deadline_at);

        // 3. When wlA's offer expires, GET /api/properties/{id} auto-advances FIFO to wlB so available_units stays 0
        $wlA->update(['confirmation_deadline_at' => Carbon::now()->subMinute()]);

        $this->getJson("/api/properties/{$property->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.available_units', 0)
            ->assertJsonPath('data.offered_units', 1);

        $this->assertSame(WaitingListStatus::EXPIRED, $wlA->fresh()->status);
        $this->assertSame(WaitingListStatus::OFFERED, $wlB->fresh()->status);

        // 4. Admin manually cancels wlB via PATCH /api/waiting-lists/{id} -> frees unit; then Admin manually offers wlA -> sets non-null deadline & allows confirm!
        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/waiting-lists/{$wlB->id}", ['status' => WaitingListStatus::CANCELLED->value])
            ->assertStatus(200);

        $this->actingAs($this->admin, 'sanctum')
            ->patchJson("/api/waiting-lists/{$wlA->id}", ['status' => WaitingListStatus::OFFERED->value])
            ->assertStatus(200);

        $wlA->refresh();
        $this->assertSame(WaitingListStatus::OFFERED, $wlA->status);
        $this->assertNotNull($wlA->confirmation_deadline_at);

        // UserA can confirm without null < Carbon::now() bug, then self-cancels booking -> creates in-app SystemNotification
        $confirmRes = $this->actingAs($this->userA, 'sanctum')
            ->postJson("/api/waiting-lists/{$wlA->id}/confirm", [
                'start_date' => Carbon::today()->toDateString(),
            ])->assertStatus(200);

        $newRentalId = $confirmRes->json('data.id');
        $this->actingAs($this->userA, 'sanctum')
            ->patchJson("/api/rentals/{$newRentalId}/cancel")
            ->assertStatus(200);

        $this->assertDatabaseHas('system_notifications', [
            'user_id' => $this->userA->id,
            'rental_id' => $newRentalId,
            'title' => 'Pemesanan Kamar Dibatalkan',
        ]);
    }

    public function test_audit_edge_cases_r14_r72_gallery_and_r80_whitelist_reasons(): void
    {
        // R14: OAuth2 access_token issued to a foreign client_id (wrong aud) must be rejected 401
        config(['services.google.client_id' => 'test-client-id.apps.googleusercontent.com']);
        Http::fake([
            'https://oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'attacker-other-app.apps.googleusercontent.com',
                'azp' => 'attacker-other-app.apps.googleusercontent.com',
                'expires_in' => '3599',
                'email' => 'victim@gmail.com',
                'email_verified' => 'true',
                'sub' => 'google-sub-victim',
            ], 200),
        ]);
        $this->postJson('/api/auth/google', ['access_token' => 'ya29.foreign-app-token'])
            ->assertStatus(401);

        // R72: forced Indonesian locale & GaleriFotoController attributes via Validator
        $this->assertSame('id', app()->getLocale());
        $pdf = UploadedFile::fake()->create('bukan-foto.pdf', 50, 'application/pdf');
        $galValidator = \Illuminate\Support\Facades\Validator::make(
            ['photos' => [$pdf], 'titles' => ['']],
            ['photos.*' => 'image', 'titles.*' => 'required']
        );
        $this->assertTrue($galValidator->fails());
        $this->assertStringContainsString('foto galeri', $galValidator->errors()->first('photos.0'));
        $this->assertStringContainsString('judul foto', $galValidator->errors()->first('titles.0'));

        // R80-R98: strict whitelist returns false on null when Notification::fake() is NOT active, and summarizes 401 reason
        $this->assertFalse(\App\Notifications\Channels\WhatsAppChannel::wasDelivered(null));
        $this->assertFalse(\App\Notifications\Channels\WhatsAppChannel::wasDelivered(['success' => false]));
        $this->assertTrue(\App\Notifications\Channels\WhatsAppChannel::wasDelivered(['success' => true]));

        $reason401 = \App\Notifications\Channels\WhatsAppChannel::summarizeFailureReason(['error' => 'Status HTTP 401 Unauthorized']);
        $this->assertStringContainsString('API Key OpenWA', $reason401);
    }
}
