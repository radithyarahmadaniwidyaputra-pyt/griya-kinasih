<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Enums\WaitingListStatus;
use App\Models\Bill;
use App\Models\Gallery;
use App\Models\Property;
use App\Models\Rental;
use App\Models\Setting;
use App\Models\SystemNotification;
use App\Models\User;
use App\Models\WaitingList;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UseCasesAuditTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $tenant;
    protected Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Griya Kinasih',
            'email' => 'admin_test@griyakinasih.com',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
        ]);

        $this->tenant = User::create([
            'name' => 'Tenant Griya Kinasih',
            'email' => 'tenant_test@griyakinasih.com',
            'password' => bcrypt('password'),
            'role' => Role::USER,
        ]);

        $this->property = Property::create([
            'name' => 'Kamar Standard A1',
            'type' => PropertyType::KOS,
            'address' => 'Jl. Babarsari No. 12',
            'description' => 'Kamar standard nyaman',
            'price' => 1200000,
            'unit' => 5,
            'occupied_unit' => 1,
            'status' => PropertyStatus::AVAILABLE,
            'duration' => PropertyDuration::MONTHLY,
        ]);
    }

    public function test_settings_api_public_and_admin_update(): void
    {
        // Public/Tenant get public settings
        $response = $this->actingAs($this->tenant, 'sanctum')->getJson('/api/settings');
        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'data' => ['dictionary', 'items']]);

        // Admin update settings
        $updateResponse = $this->actingAs($this->admin, 'sanctum')->patchJson('/api/settings', [
            'settings' => [
                'contact_phone' => '+6281299998888',
                'notify_bill' => 'false',
            ],
        ]);
        $updateResponse->assertStatus(200);

        $this->assertEquals('+6281299998888', Setting::get('contact_phone'));
        $this->assertEquals('false', Setting::get('notify_bill'));
    }

    public function test_galleries_api(): void
    {
        Gallery::create([
            'title' => 'Taman Belakang',
            'caption' => 'Taman asri',
            'image_path' => 'galleries/test.jpg',
            'order' => 1,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->tenant, 'sanctum')->getJson('/api/galleries');
        $response->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'data' => ['data']]);
    }

    public function test_bill_remind_feature(): void
    {
        Notification::fake();

        $rental = Rental::create([
            'user_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addMonth(),
            'status' => RentalStatus::ACTIVE,
            'duration_count' => 1,
        ]);

        $bill = Bill::create([
            'rental_id' => $rental->id,
            'amount' => 1200000,
            'due_date' => Carbon::now()->addDays(3),
            'period_start' => Carbon::now(),
            'period_end' => Carbon::now()->addMonth(),
            'status' => BillStatus::PENDING,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/bills/{$bill->id}/remind");
        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_waiting_list_notify(): void
    {
        Notification::fake();

        $waitingList = WaitingList::create([
            'user_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'status' => WaitingListStatus::WAITING,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/waiting-lists/{$waitingList->id}/notify", [
            'title' => 'Kabar Kamar Tersedia',
            'message' => 'Kamar siap huni.',
        ]);
        $response->assertStatus(200)
            ->assertJson(['success' => true]);
    }

    public function test_system_notification_read_and_broadcast(): void
    {
        Notification::fake();

        $notif = SystemNotification::create([
            'title' => 'Pengumuman Maintenance',
            'message' => 'Akan ada perbaikan.',
            'target_audience' => 'all',
        ]);

        // Send broadcast
        $sendResponse = $this->actingAs($this->admin, 'sanctum')->postJson("/api/system-notifications/{$notif->id}/send");
        $sendResponse->assertStatus(200);

        // Mark as read by tenant
        $readResponse = $this->actingAs($this->tenant, 'sanctum')->patchJson("/api/system-notifications/{$notif->id}/read");
        $readResponse->assertStatus(200);

        $notif->refresh();
        $this->assertTrue($notif->is_read);
        $this->assertNotNull($notif->read_at);
    }

    public function test_rental_termination_by_admin(): void
    {
        $rental = Rental::create([
            'user_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'start_date' => Carbon::now(),
            'end_date' => Carbon::now()->addMonth(),
            'status' => RentalStatus::ACTIVE,
            'duration_count' => 1,
        ]);

        $response = $this->actingAs($this->admin, 'sanctum')->postJson("/api/rentals/{$rental->id}/terminate", [
            'reason' => 'Penyewa melanggar tata tertib ketertiban.',
            'inspect_unit' => true,
        ]);

        $response->assertStatus(200);

        $rental->refresh();
        $this->assertEquals(RentalStatus::TERMINATED, $rental->status);
        $this->assertEquals('Penyewa melanggar tata tertib ketertiban.', $rental->termination_reason);

        $this->property->refresh();
        $this->assertEquals(PropertyStatus::MAINTENANCE, $this->property->status);

        // Admin updates property status back to AVAILABLE after inspection
        $propUpdateResponse = $this->actingAs($this->admin, 'sanctum')->patchJson("/api/properties/{$this->property->id}", [
            'status' => PropertyStatus::AVAILABLE->value,
        ]);
        $propUpdateResponse->assertStatus(200);

        $this->property->refresh();
        $this->assertEquals(PropertyStatus::AVAILABLE, $this->property->status);
    }

    public function test_whatsapp_service_and_status_endpoints(): void
    {
        $this->assertEquals('6281234567890@c.us', \App\Services\WhatsAppService::formatChatId('081234567890'));
        $this->assertEquals('6281234567890@c.us', \App\Services\WhatsAppService::formatChatId('+6281234567890'));
        $this->assertEquals('6281234567890@c.us', \App\Services\WhatsAppService::formatChatId('6281234567890@c.us'));

        $statusResponse = $this->actingAs($this->admin, 'sanctum')->getJson('/api/settings/whatsapp-status');
        $statusResponse->assertStatus(200)
            ->assertJsonStructure(['success', 'message', 'data' => ['connected', 'server_reachable']]);
    }

    public function test_guest_can_access_landing_page_endpoints(): void
    {
        // Unauthenticated visitor (Guest)
        $this->getJson('/api/properties')->assertStatus(200);
        $this->getJson("/api/properties/{$this->property->id}")->assertStatus(200);
        $this->getJson('/api/facilities')->assertStatus(200);
        $this->getJson('/api/galleries')->assertStatus(200);
        $this->getJson('/api/settings')->assertStatus(200);
    }

    public function test_user_can_cancel_rental_booking_before_payment(): void
    {
        Notification::fake();

        $initialOccupied = $this->property->occupied_unit;

        // User books room
        $rental = Rental::create([
            'user_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'start_date' => Carbon::now()->addDays(2),
            'end_date' => Carbon::now()->addMonths(2),
            'status' => RentalStatus::PAYMENT,
            'duration_count' => 2,
        ]);
        $this->property->increment('occupied_unit');

        $bill = Bill::create([
            'rental_id' => $rental->id,
            'amount' => 1200000,
            'due_date' => Carbon::now()->addHours(24),
            'period_start' => Carbon::now()->addDays(2),
            'period_end' => Carbon::now()->addMonths(2),
            'status' => BillStatus::PENDING,
        ]);

        // User cancels booking before payment
        $response = $this->actingAs($this->tenant, 'sanctum')->patchJson("/api/rentals/{$rental->id}/cancel");
        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $rental->refresh();
        $this->assertEquals(RentalStatus::CANCELLED, $rental->status);

        $bill->refresh();
        $this->assertEquals(BillStatus::CANCELLED, $bill->status);

        $this->property->refresh();
        $this->assertEquals($initialOccupied, $this->property->occupied_unit);
    }
}
