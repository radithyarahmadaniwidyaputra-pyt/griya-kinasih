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
use App\Models\Payment;
use App\Models\Property;
use App\Models\Rental;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UatLowRiskFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $tenant;
    protected Property $property;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Low Risk Verifier',
            'email' => 'admin.lowrisk.' . uniqid() . '@griyakinasih.test',
            'password' => bcrypt('password'),
            'role' => Role::ADMIN,
            'phone_number' => '081199990000',
            'phone_verified_at' => now(),
        ]);

        $this->tenant = User::create([
            'name' => 'Penyewa Low Risk Verifier',
            'email' => 'tenant.lowrisk.' . uniqid() . '@gmail.com',
            'password' => bcrypt('password'),
            'role' => Role::USER,
            'phone_number' => '081299990000',
            'phone_verified_at' => now(),
        ]);

        $this->property = Property::create([
            'name' => 'Kos Low Risk Test',
            'type' => PropertyType::KOS,
            'duration' => PropertyDuration::MONTHLY,
            'price' => 1200000,
            'address' => 'Jl. MT Haryono Brebes',
            'unit' => 1,
            'occupied_unit' => 1,
            'status' => PropertyStatus::FULL,
        ]);
    }

    public function test_r8_and_r13_whatsapp_verification_auto_redirects_and_uses_buat_ulang_kode_label(): void
    {
        $res = $this->get('/verifikasi-whatsapp');
        $res->assertStatus(200)
            ->assertSee('Buat Ulang Kode')
            ->assertDontSee('<span>Coba Lagi</span>', false)
            ->assertSee('Mengalihkan ke Beranda secara otomatis...')
            ->assertSee('redirectTimer = setTimeout');
    }

    public function test_r35_waiting_list_button_has_confirmation_dialog(): void
    {
        $jsContent = file_get_contents(public_path('js/gk-api.js'));
        $this->assertNotFalse($jsContent);
        $this->assertStringContainsString('window.confirm(', $jsContent);
        $this->assertStringContainsString('Apakah Anda yakin ingin masuk ke antrean Waiting List', $jsContent);

        $detailRes = $this->get("/properti/{$this->property->id}");
        $detailRes->assertStatus(200)
            ->assertSee('Masuk Waiting List')
            ->assertSee('GK.joinWaitingList(p.id, p.name)', false);
    }

    public function test_r52_unauthorized_review_returns_indonesian_message_not_english(): void
    {
        // Tenant only has an ACTIVE rental (not COMPLETED yet)
        Rental::create([
            'user_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'start_date' => Carbon::today()->subDays(5),
            'end_date' => Carbon::today()->addDays(25),
            'duration_count' => 1,
            'status' => RentalStatus::ACTIVE,
        ]);

        $res = $this->actingAs($this->tenant, 'sanctum')->postJson('/api/property-reviews', [
            'property_id' => $this->property->id,
            'rating' => 5,
            'comment' => 'Kamar bagus sekali!',
        ]);

        $res->assertStatus(403);
        $msg = (string) $res->json('message');
        $this->assertStringNotContainsString('This action is unauthorized.', $msg);
        $this->assertStringContainsString('belum memiliki riwayat sewa yang telah selesai', $msg);
    }

    public function test_r68_facility_checkbox_sizing_is_uniform_in_css_and_modal(): void
    {
        $css = file_get_contents(public_path('css/admin.css'));
        $this->assertNotFalse($css);
        $this->assertStringContainsString('.modal-field input:not([type="checkbox"]):not([type="radio"])', $css);
        $this->assertStringContainsString('.modal-field input[type="checkbox"]', $css);

        $propAdmin = $this->actingAs($this->admin)->get('/admin/properti');
        $propAdmin->assertStatus(200)
            ->assertSee('width:16px;height:16px;min-width:16px;flex:0 0 16px', false);
    }

    public function test_r70_gallery_upload_displays_5mb_limit_and_enforces_5mb_on_web_and_api(): void
    {
        Storage::fake('public');

        $tambahPage = $this->actingAs($this->admin)->get('/admin/galeri/tambah');
        $tambahPage->assertStatus(200)
            ->assertSee('Maksimal 5 MB per foto')
            ->assertDontSee('Maksimal 10 MB per foto');

        $oversizedFile = UploadedFile::fake()->create('terlalu-besar.jpg', 5500, 'image/jpeg');

        // API enforces max 5120 KB
        $apiRes = $this->actingAs($this->admin, 'sanctum')->postJson('/api/galleries', [
            'title' => 'Foto Lebih 5MB',
            'image' => $oversizedFile,
        ]);
        $apiRes->assertStatus(422);

        // Web controller also enforces max 5120 KB consistently
        $webRes = $this->actingAs($this->admin)->post('/admin/galeri', [
            'photos' => [$oversizedFile],
            'titles' => ['Foto Web Lebih 5MB'],
        ]);
        $webRes->assertSessionHasErrors('photos.0');
    }

    public function test_r78_admin_penyewa_redirects_to_sewaan_and_failed_payment_blocks_invoice(): void
    {
        // /admin/penyewa redirects cleanly to /admin/sewaan
        $aliasRes = $this->actingAs($this->admin)->get('/admin/penyewa');
        $aliasRes->assertRedirect(route('admin.sewaan'));

        $sewaanPage = $this->actingAs($this->admin)->get('/admin/sewaan');
        $sewaanPage->assertStatus(200)
            ->assertSee("var canInvoice = py.status === 'berhasil';", false);

        $pembayaranPage = $this->actingAs($this->admin)->get('/admin/pembayaran');
        $pembayaranPage->assertStatus(200)
            ->assertSee("p.status === 'berhasil' ? (", false);

        $rental = Rental::create([
            'user_id' => $this->tenant->id,
            'property_id' => $this->property->id,
            'start_date' => Carbon::today(),
            'end_date' => Carbon::today()->addMonth(),
            'duration_count' => 1,
            'status' => RentalStatus::PAYMENT,
        ]);
        $bill = Bill::create([
            'rental_id' => $rental->id,
            'amount' => 1200000,
            'due_date' => Carbon::tomorrow(),
            'period_start' => Carbon::today(),
            'period_end' => Carbon::today()->addMonth(),
            'status' => BillStatus::PENDING,
        ]);
        $failedPayment = Payment::create([
            'bill_id' => $bill->id,
            'amount' => 1200000,
            'status' => PaymentStatus::FAILED,
            'payment_type' => 'midtrans',
            'midtrans_status' => 'deny',
        ]);

        // API invoice rejected for failed payment
        $this->actingAs($this->admin, 'sanctum')
            ->getJson("/api/payments/{$failedPayment->id}/invoice")
            ->assertStatus(400);

        // Web invoice redirects away for failed payment
        $this->actingAs($this->admin)
            ->get("/pembayaran/{$failedPayment->id}/invoice")
            ->assertRedirect(route('admin.pembayaran'));

        // Once payment succeeds, invoice works normally
        $failedPayment->update(['status' => PaymentStatus::SUCCESS, 'settlement_time' => now()]);
        $this->actingAs($this->admin, 'sanctum')
            ->get("/api/payments/{$failedPayment->id}/invoice")
            ->assertStatus(200)
            ->assertSee('INVOICE PEMBAYARAN');
    }

    public function test_r101_openwa_api_key_input_is_masked_as_password(): void
    {
        $page = $this->actingAs($this->admin)->get('/admin/pengaturan');
        $page->assertStatus(200)
            ->assertSee('type="password" id="setting-openwa-key"', false)
            ->assertDontSee('type="text" id="setting-openwa-key"', false)
            ->assertSee('id="gk-toggle-openwa-key"', false);
    }
}
