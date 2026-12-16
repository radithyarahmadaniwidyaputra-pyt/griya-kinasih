<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyStatus;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Models\ActivityLog;
use App\Models\Facility;
use App\Models\Property;
use App\Models\Rental;
use App\Models\SystemNotification;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FullIntegrationFlowTest extends TestCase
{
    use DatabaseTransactions;

    protected User $admin;
    protected User $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::where('email', 'admin@griyakinasih.com')->firstOrFail();
        $this->tenant = User::where('email', 'penyewa@griyakinasih.com')->firstOrFail();
    }

    public function test_google_only_login_page_and_session_sync(): void
    {
        $page = $this->get('/login');
        $page->assertStatus(200)
            ->assertSee('Login ke Griya Kinasih')
            ->assertSee('gk-google-btn-wrap')
            ->assertDontSee('gk-email-login-form')
            ->assertDontSee('atau masuk dengan email')
            ->assertDontSee('gk-login-email')
            ->assertDontSee('gk-login-password');

        // Email+password API endpoint is disabled per client Google-only requirement
        $removed = $this->postJson('/api/auth/login', [
            'email' => 'admin@griyakinasih.com',
            'password' => 'password',
        ]);
        $this->assertTrue(in_array($removed->status(), [404, 405], true));

        $token = $this->admin->createToken('api_access_token')->plainTextToken;
        $this->assertNotEmpty($token);

        $sync = $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/auth/session-sync');
        $sync->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'admin@griyakinasih.com');
    }

    public function test_admin_property_crud_with_image_and_delete_protection(): void
    {
        Storage::fake('public');

        $fac = Facility::firstOrFail();
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $img = UploadedFile::fake()->createWithContent('kamar.png', $pngBytes);

        $res = $this->actingAs($this->admin, 'sanctum')->post('/api/properties', [
            'name' => 'Kos Test Integration',
            'type' => 'kos',
            'duration' => 'bulanan',
            'address' => 'Jl. Melati No. 1',
            'description' => 'Nyaman',
            'price' => 1250000,
            'unit' => 2,
            'status' => 'tersedia',
            'facilities' => [$fac->id],
            'images' => [$img],
        ]);

        $res->assertStatus(201)
            ->assertJsonPath('data.available_units', 2);

        $propId = $res->json('data.id');
        $imageUrl = $res->json('data.images.0.image_url');
        $imagePath = $res->json('data.images.0.image_path');
        $this->assertNotEmpty($imageUrl);
        Storage::disk('public')->assertExists($imagePath);

        // Tenant books 1 unit -> deleting property must return 409 and preserve image
        Notification::fake();
        $book = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $propId,
            'start_date' => Carbon::today()->toDateString(),
            'duration_count' => 2,
            'agreed' => true,
        ]);
        $book->assertStatus(201);

        $del = $this->actingAs($this->admin, 'sanctum')->deleteJson("/api/properties/{$propId}");
        $del->assertStatus(409)->assertJsonPath('success', false);
        Storage::disk('public')->assertExists($imagePath);
    }

    public function test_ruko_annual_booking_duration_and_end_date(): void
    {
        Notification::fake();

        $ruko = Property::create([
            'name' => 'Ruko Test Tahunan',
            'type' => 'ruko',
            'duration' => 'tahunan',
            'price' => 35000000,
            'address' => 'Jl. Raya',
            'unit' => 2,
            'occupied_unit' => 0,
            'status' => PropertyStatus::AVAILABLE,
        ]);

        $start = Carbon::today();
        $res = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $ruko->id,
            'start_date' => $start->toDateString(),
            'duration_count' => 2,
            'agreed' => true,
        ]);

        $res->assertStatus(201);
        $this->assertEquals(
            $start->copy()->addYears(2)->toDateString(),
            $res->json('data.end_date')
        );
    }

    public function test_payment_local_simulation_and_invoice_html_pdf(): void
    {
        Notification::fake();

        $kos = Property::create([
            'name' => 'Kos Payment Test',
            'type' => 'kos',
            'duration' => 'bulanan',
            'price' => 1500000,
            'address' => 'Jl. Mawar',
            'unit' => 1,
            'occupied_unit' => 0,
            'status' => PropertyStatus::AVAILABLE,
        ]);

        $book = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $kos->id,
            'start_date' => Carbon::today()->toDateString(),
            'duration_count' => 1,
            'agreed' => true,
        ]);
        $book->assertStatus(201);
        $rentalId = $book->json('data.id');
        $billId = $book->json('data.bills.0.id');
        $this->assertNotEmpty($billId);

        // Property unit became full automatically
        $this->assertEquals(PropertyStatus::FULL, $kos->fresh()->status);

        $pay = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/payments', [
            'bill_id' => $billId,
            'payment_preference' => 'qris',
        ]);
        $pay->assertStatus(201)->assertJsonPath('data.is_simulated', true);
        $payId = $pay->json('data.id');

        $sim = $this->actingAs($this->tenant, 'sanctum')->postJson("/api/payments/{$payId}/simulate", [
            'outcome' => 'success',
            'payment_type' => 'qris',
        ]);
        $sim->assertStatus(200)
            ->assertJsonPath('data.status', PaymentStatus::SUCCESS->value)
            ->assertJsonPath('data.bill.status', BillStatus::PAID->value)
            ->assertJsonPath('data.bill.rental.status', RentalStatus::ACTIVE->value);

        // Verify in-app SystemNotification & ActivityLog created
        $this->assertTrue(SystemNotification::where('rental_id', $rentalId)->exists());
        $this->assertTrue(ActivityLog::where('message', 'like', "%{$billId}%")->exists());

        // Invoice HTML & PDF (API + Web) must render Figma layout without errors
        $invApi = $this->actingAs($this->tenant, 'sanctum')->get("/api/payments/{$payId}/invoice");
        $invApi->assertStatus(200)
            ->assertSee('INVOICE PEMBAYARAN')
            ->assertSee('INV-')
            ->assertSee('Rincian biaya sewa')
            ->assertSee('Total pembayaran')
            ->assertSee('Cetak Invoice')
            ->assertSee('Unduh PDF')
            ->assertSee('status-success')
            ->assertSee('Pembayaran tercatat berhasil');

        $invPdf = $this->actingAs($this->tenant, 'sanctum')->get("/api/payments/{$payId}/invoice?format=pdf");
        $invPdf->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $invPdf->headers->get('content-type'));

        $invWeb = $this->actingAs($this->tenant)->get("/pembayaran/{$payId}/invoice");
        $invWeb->assertStatus(200)
            ->assertSee('INVOICE PEMBAYARAN')
            ->assertSee('Kembali ke Detail Pembayaran')
            ->assertSee('status-success');

        // Mark all notifications read route must NOT be shadowed by admin wildcard
        $readAll = $this->actingAs($this->tenant, 'sanctum')->patchJson('/api/system-notifications/read-all');
        $readAll->assertStatus(200)->assertJsonPath('success', true);
    }

    public function test_waiting_list_duplicate_guard_reviews_and_reports(): void
    {
        Notification::fake();

        $prop = Property::create([
            'name' => 'Kos Penuh Test',
            'type' => 'kos',
            'duration' => 'bulanan',
            'price' => 1000000,
            'address' => 'Jl. Anggrek',
            'unit' => 1,
            'occupied_unit' => 1,
            'status' => PropertyStatus::FULL,
        ]);

        $wl1 = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/waiting-lists', [
            'property_id' => $prop->id,
        ]);
        $wl1->assertStatus(201);

        $wlDup = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/waiting-lists', [
            'property_id' => $prop->id,
        ]);
        $wlDup->assertStatus(400);

        // Rental completed allows review once, blocks duplicate
        Rental::create([
            'user_id' => $this->tenant->id,
            'property_id' => $prop->id,
            'start_date' => Carbon::today()->subDays(35),
            'end_date' => Carbon::today()->subDays(5),
            'duration_count' => 1,
            'status' => RentalStatus::COMPLETED,
        ]);

        $rev1 = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/property-reviews', [
            'property_id' => $prop->id,
            'rating' => 5,
            'comment' => 'Sangat bersih!',
        ]);
        $rev1->assertStatus(201);

        $revDup = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/property-reviews', [
            'property_id' => $prop->id,
            'rating' => 4,
            'comment' => 'Duplikat',
        ]);
        $revDup->assertStatus(400);

        // Reports without year param must succeed
        $repStat = $this->actingAs($this->admin, 'sanctum')->getJson('/api/reports/statistics');
        $repStat->assertStatus(200);

        $repAnnual = $this->actingAs($this->admin, 'sanctum')->getJson('/api/reports/annual-summary');
        $repAnnual->assertStatus(200);
        $this->assertCount(12, $repAnnual->json('data.data'));

        $repCsv = $this->actingAs($this->admin, 'sanctum')->get('/api/reports/export/csv');
        $repCsv->assertStatus(200);
    }

    public function test_web_routes_and_admin_middleware_protection(): void
    {
        foreach (['/', '/properti', '/kontak', '/login', '/waiting-list'] as $uri) {
            $this->get($uri)->assertStatus(200);
        }

        $this->get('/')
            ->assertStatus(200)
            ->assertSee('gk-beranda-map')
            ->assertSee('renderLocationMap');

        $this->get('/kontak')
            ->assertStatus(200)
            ->assertSee('gk-k-map')
            ->assertSee('renderLocationMap');

        // Guest redirected away from /admin
        $this->get('/admin')->assertRedirect('/login?redirect=' . urlencode(url('/admin')));

        // Regular user redirected away from /admin
        $this->actingAs($this->tenant)->get('/admin')->assertRedirect('/');

        // Admin can access all admin pages
        $adminRoutes = [
            '/admin',
            '/admin/properti',
            '/admin/sewaan',
            '/admin/tagihan',
            '/admin/pembayaran',
            '/admin/waiting-list',
            '/admin/notifikasi',
            '/admin/notifikasi/pengguna',
            '/admin/review',
            '/admin/laporan',
            '/admin/pengaturan',
            '/admin/galeri',
            '/admin/galeri/tambah',
        ];
        foreach ($adminRoutes as $uri) {
            $this->actingAs($this->admin)->get($uri)->assertStatus(200);
        }
    }

    public function test_web_logout_invalidates_session_without_transient_token_error(): void
    {
        $token = $this->admin->createToken('api_access_token')->plainTextToken;

        $this->withHeaders(['Authorization' => "Bearer {$token}"])
            ->postJson('/auth/session-sync')
            ->assertStatus(200);

        $this->get('/admin')->assertStatus(200);

        $this->postJson('/logout')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertGuest();
        $this->get('/admin')->assertRedirect('/login?redirect=' . urlencode(url('/admin')));

        $this->actingAs($this->tenant)
            ->postJson('/logout')
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertGuest();
    }
}
