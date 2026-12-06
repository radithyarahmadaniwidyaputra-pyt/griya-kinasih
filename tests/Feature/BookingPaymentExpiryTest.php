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
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BookingPaymentExpiryTest extends TestCase
{
    use RefreshDatabase;

    private function seedBookingOver24Hours(): array
    {
        Setting::set('openwa_enabled', 'false', 'whatsapp');
        config()->set('services.midtrans.server_key', '');

        $user = User::create([
            'name' => 'Penyewa Uji',
            'email' => 'uji.expiry@example.com',
            'phone_number' => '081234567890',
            'phone_verified_at' => now(),
            'role' => Role::USER,
        ]);

        $admin = User::create([
            'name' => 'Admin Uji',
            'email' => 'admin.expiry@example.com',
            'phone_number' => '081299999999',
            'phone_verified_at' => now(),
            'role' => Role::ADMIN,
        ]);

        $property = Property::create([
            'name' => 'Ruko Simulasi Expiry',
            'type' => PropertyType::RUKO,
            'price' => 35000000,
            'address' => 'Jl. MT Haryono Brebes',
            'description' => 'Ruko 1 unit untuk uji expiry 24 jam',
            'status' => PropertyStatus::FULL,
            'unit' => 1,
            'occupied_unit' => 1,
            'duration' => PropertyDuration::ANNUAL,
        ]);

        $expiredAt = Carbon::now()->subHours(25);

        $rental = Rental::create([
            'user_id' => $user->id,
            'property_id' => $property->id,
            'start_date' => Carbon::today(),
            'end_date' => Carbon::today()->addYear(),
            'duration_count' => 1,
            'status' => RentalStatus::PAYMENT,
        ]);

        $bill = Bill::create([
            'rental_id' => $rental->id,
            'amount' => 35000000,
            'due_date' => Carbon::today(),
            'period_start' => Carbon::today(),
            'period_end' => Carbon::today()->addYear(),
            'status' => BillStatus::PENDING,
        ]);

        $payment = Payment::create([
            'bill_id' => $bill->id,
            'amount' => 35000000,
            'status' => PaymentStatus::PENDING,
            'payment_type' => 'midtrans',
            'midtrans_status' => 'local_simulation',
        ]);

        DB::table('rentals')->where('id', $rental->id)->update([
            'created_at' => $expiredAt->format('Y-m-d H:i:s'),
            'updated_at' => $expiredAt->format('Y-m-d H:i:s'),
        ]);
        DB::table('bills')->where('id', $bill->id)->update([
            'created_at' => $expiredAt->format('Y-m-d H:i:s'),
            'updated_at' => $expiredAt->format('Y-m-d H:i:s'),
        ]);
        DB::table('payments')->where('id', $payment->id)->update([
            'created_at' => $expiredAt->format('Y-m-d H:i:s'),
            'updated_at' => $expiredAt->format('Y-m-d H:i:s'),
        ]);

        return [$user, $admin, $property, $rental, $bill, $payment];
    }

    public function test_payment_over_24_hours_auto_fails_cancels_booking_and_restores_property_unit(): void
    {
        [$user, $admin, $property, $rental, $bill, $payment] = $this->seedBookingOver24Hours();

        // User membuka detail pembayaran -> otomatis ter-expire dan berstatus gagal
        Sanctum::actingAs($user);
        $payRes = $this->getJson("/api/payments/{$payment->id}");
        $payRes->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::FAILED->value)
            ->assertJsonPath('data.midtrans_status', 'expire')
            ->assertJsonPath('data.bill.status', BillStatus::CANCELLED->value)
            ->assertJsonPath('data.bill.rental.status', RentalStatus::CANCELLED->value);

        // Unit properti otomatis kembali tersedia (occupied_unit = 0, status = tersedia)
        $property->refresh();
        $this->assertSame(0, (int) $property->occupied_unit);
        $this->assertSame(PropertyStatus::AVAILABLE, $property->status);

        // User tidak bisa lagi membayar tagihan yang sudah melewati 24 jam
        $retryRes = $this->postJson('/api/payments', ['bill_id' => $bill->id]);
        $retryRes->assertStatus(400);

        // Admin melihat status sudah tersinkron di Kelola Pembayaran, Tagihan, Sewaan, Properti, & Laporan
        Sanctum::actingAs($admin);
        $this->getJson('/api/payments')
            ->assertOk()
            ->assertJsonPath('data.data.0.status', PaymentStatus::FAILED->value);

        $this->getJson('/api/properties')
            ->assertOk()
            ->assertJsonPath('data.data.0.status', PropertyStatus::AVAILABLE->value)
            ->assertJsonPath('data.data.0.occupied_unit', 0)
            ->assertJsonPath('data.data.0.available_units', 1);

        $this->getJson('/api/reports/statistics')
            ->assertOk()
            ->assertJsonPath('data.occupied_units', 0)
            ->assertJsonPath('data.pending_bills', 0);
    }

    public function test_public_properties_endpoint_also_releases_unit_when_booking_exceeds_24_hours(): void
    {
        [, , $property, $rental, $bill, $payment] = $this->seedBookingOver24Hours();

        $res = $this->getJson("/api/properties/{$property->id}");
        $res->assertOk()
            ->assertJsonPath('data.status', PropertyStatus::AVAILABLE->value)
            ->assertJsonPath('data.occupied_unit', 0)
            ->assertJsonPath('data.available_units', 1);

        $this->assertSame(PaymentStatus::FAILED, $payment->fresh()->status);
        $this->assertSame(BillStatus::CANCELLED, $bill->fresh()->status);
        $this->assertSame(RentalStatus::CANCELLED, $rental->fresh()->status);
    }

    public function test_payment_failure_under_24_hours_allows_retry_without_cancelling_booking(): void
    {
        Setting::set('openwa_enabled', 'false', 'whatsapp');
        config()->set('services.midtrans.server_key', '');

        $user = User::create([
            'name' => 'Penyewa Retry',
            'email' => 'retry@example.com',
            'phone_number' => '081211112222',
            'phone_verified_at' => now(),
            'role' => Role::USER,
        ]);

        $property = Property::create([
            'name' => 'Kos Retry',
            'type' => PropertyType::KOS,
            'price' => 1200000,
            'address' => 'Brebes',
            'description' => 'Kos uji retry',
            'status' => PropertyStatus::FULL,
            'unit' => 1,
            'occupied_unit' => 1,
            'duration' => PropertyDuration::MONTHLY,
        ]);

        $rental = Rental::create([
            'user_id' => $user->id,
            'property_id' => $property->id,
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

        Sanctum::actingAs($user);

        // Buat pembayaran pertama lalu simulasikan gagal (< 24 jam)
        $p1 = $this->postJson('/api/payments', ['bill_id' => $bill->id])->assertCreated();
        $payId = $p1->json('data.id');

        $this->postJson("/api/payments/{$payId}/simulate", ['outcome' => 'failed'])
            ->assertOk()
            ->assertJsonPath('data.status', PaymentStatus::FAILED->value);

        // Booking masih aktif menunggu pembayaran (< 24 jam) sehingga user bisa Coba Bayar Lagi
        $this->assertSame(RentalStatus::PAYMENT, $rental->fresh()->status);
        $this->assertSame(BillStatus::PENDING, $bill->fresh()->status);
        $this->assertSame(1, (int) $property->fresh()->occupied_unit);

        $p2 = $this->postJson('/api/payments', ['bill_id' => $bill->id]);
        $p2->assertCreated()->assertJsonPath('data.status', PaymentStatus::PENDING->value);
    }
}
