<?php

namespace Tests\Feature;

use App\Enums\BillStatus;
use App\Enums\PaymentStatus;
use App\Enums\PropertyDuration;
use App\Enums\PropertyStatus;
use App\Enums\PropertyType;
use App\Enums\RentalStatus;
use App\Enums\Role;
use App\Models\Bill;
use App\Models\Gallery;
use App\Models\Payment;
use App\Models\Property;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class GalleryInvoiceDoublePayGuardTest extends TestCase
{
    use DatabaseTransactions;

    private User $tenant;
    private User $otherTenant;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => '']);

        $this->tenant = User::create([
            'name' => 'Tenant Uji Double Pay',
            'email' => 'tenant.doublepay.' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => Role::USER,
            'phone_number' => '081234567890',
            'phone_verified_at' => now(),
        ]);

        $this->otherTenant = User::create([
            'name' => 'Tenant Lain Uji Penuh',
            'email' => 'other.doublepay.' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => Role::USER,
            'phone_number' => '081299988877',
            'phone_verified_at' => now(),
        ]);

        $this->admin = User::create([
            'name' => 'Admin Uji Invoice',
            'email' => 'admin.doublepay.' . uniqid() . '@example.com',
            'password' => 'password',
            'role' => Role::ADMIN,
            'phone_number' => '081200000001',
            'phone_verified_at' => now(),
        ]);
    }

    public function test_gallery_resource_uses_active_request_origin_not_portless_storage_url(): void
    {
        $gallery = Gallery::create([
            'title' => 'GK Ruko Uji',
            'caption' => 'Jalan Babarsari',
            'image_path' => 'galleries/sample-ruko.jpg',
            'order' => -1,
            'is_active' => true,
        ]);

        $response = $this->getJson('http://localhost:8000/api/galleries?public_only=1&per_page=50');
        $response->assertStatus(200);

        $items = collect($response->json('data.data'));
        $matched = $items->firstWhere('id', $gallery->id);
        $this->assertNotNull($matched);
        $this->assertSame('http://localhost:8000/storage/galleries/sample-ruko.jpg', $matched['image_url']);
    }

    public function test_payment_pages_only_show_midtrans_all_methods_and_disable_cache(): void
    {
        $bookingPay = $this->get('/booking/RENTAL-123/pembayaran');
        $bookingPay->assertStatus(200)
            ->assertSee('Semua Metode Midtrans')
            ->assertSee('turbo-cache-control')
            ->assertDontSee('data-pref="bank_transfer"', false)
            ->assertDontSee('data-pref="qris"', false)
            ->assertDontSee('data-pref="ewallet"', false);
        $this->assertStringContainsString('no-store', (string) $bookingPay->headers->get('Cache-Control'));

        $billPay = $this->get('/tagihan/BILL-123/bayar');
        $billPay->assertStatus(200)
            ->assertSee('Semua Metode Midtrans')
            ->assertSee('turbo-cache-control')
            ->assertDontSee('data-pref="bank_transfer"', false)
            ->assertDontSee('data-pref="qris"', false)
            ->assertDontSee('data-pref="ewallet"', false);
        $this->assertStringContainsString('no-store', (string) $billPay->headers->get('Cache-Control'));
    }

    public function test_double_payment_is_blocked_and_property_availability_locks_immediately(): void
    {
        Notification::fake();

        $property = Property::create([
            'name' => 'Kos Uji Tunggal',
            'type' => PropertyType::KOS,
            'duration' => PropertyDuration::MONTHLY,
            'price' => 1500000,
            'unit' => 1,
            'occupied_unit' => 0,
            'address' => 'Jl. Babarsari No. 12',
            'status' => PropertyStatus::AVAILABLE,
        ]);

        // 1. Tenant pertama booking unit terakhir -> property langsung terkunci penuh
        $bookingRes = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $property->id,
            'start_date' => Carbon::today()->toDateString(),
            'duration_count' => 1,
            'agreed' => true,
        ]);
        $bookingRes->assertStatus(201);
        $billId = $bookingRes->json('data.bills.0.id');

        $property->refresh();
        $this->assertSame(1, (int) $property->occupied_unit);
        $this->assertSame(PropertyStatus::FULL, $property->status);

        // 2. Orang lain tidak bisa booking properti yang sudah penuh
        $otherBooking = $this->actingAs($this->otherTenant, 'sanctum')->postJson('/api/rentals', [
            'property_id' => $property->id,
            'start_date' => Carbon::today()->toDateString(),
            'duration_count' => 1,
            'agreed' => true,
        ]);
        $otherBooking->assertStatus(400);

        // 3. Pembuatan pembayaran pertama (201) dan permintaan kedua saat masih pending me-reuse order yang sama (200)
        $firstPay = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/payments', [
            'bill_id' => $billId,
        ]);
        $firstPay->assertStatus(201);
        $payId = $firstPay->json('data.id');

        $secondPayWhilePending = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/payments', [
            'bill_id' => $billId,
        ]);
        $secondPayWhilePending->assertStatus(200)
            ->assertJsonPath('data.id', $payId);
        $this->assertSame(1, Payment::where('bill_id', $billId)->count());

        // Simulasikan ada percobaan pending tambahan yang tertinggal -> harus otomatis ditutup saat salah satu berhasil
        $stalePending = Payment::create([
            'bill_id' => $billId,
            'amount' => 1500000,
            'status' => PaymentStatus::PENDING,
            'midtrans_status' => 'pending',
        ]);

        // 4. Pembayaran berhasil -> order & tagihan langsung ditutup, stale pending dibatalkan, properti tetap penuh
        $simOk = $this->actingAs($this->tenant, 'sanctum')->postJson("/api/payments/{$payId}/simulate", [
            'outcome' => 'success',
        ]);
        $simOk->assertStatus(200)
            ->assertJsonPath('data.status', PaymentStatus::SUCCESS->value)
            ->assertJsonPath('data.bill.status', BillStatus::PAID->value)
            ->assertJsonPath('data.bill.rental.status', RentalStatus::ACTIVE->value);

        $stalePending->refresh();
        $this->assertSame(PaymentStatus::CANCELLED, $stalePending->status);

        $property->refresh();
        $this->assertSame(1, (int) $property->occupied_unit);
        $this->assertSame(PropertyStatus::FULL, $property->status);

        // 5. Percobaan bayar ulang setelah lunas (tombol Back / retry API) langsung ditolak 409
        $doublePay = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/payments', [
            'bill_id' => $billId,
        ]);
        $doublePay->assertStatus(409);

        $doubleSimulate = $this->actingAs($this->tenant, 'sanctum')->postJson("/api/payments/{$payId}/simulate", [
            'outcome' => 'success',
        ]);
        $doubleSimulate->assertStatus(409);

        // 6. Invoice PDF menggunakan font Poppins dan A4 margin valid tanpa error
        $pdfRes = $this->actingAs($this->admin)->get("/pembayaran/{$payId}/invoice?format=pdf");
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $pdfBinary = $pdfRes->getContent();
        $this->assertStringStartsWith('%PDF-', $pdfBinary);
        $this->assertStringContainsString('Poppins', $pdfBinary);
    }
}
