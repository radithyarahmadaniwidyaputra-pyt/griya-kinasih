<?php

namespace App\Http\Controllers\Web;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PageController extends Controller
{
    public function beranda()
    {
        return view('pages.beranda');
    }

    public function verifikasiWhatsapp(Request $request)
    {
        return view('pages.verifikasi-whatsapp', [
            'redirectTo' => (string) $request->query('redirect', ''),
            'changeMode' => $request->boolean('change'),
        ]);
    }

    public function properti()
    {
        return view('pages.properti');
    }

    public function detailProperti(string $slug)
    {
        $exists = Property::where('id', $slug)->exists();
        $statusCode = $exists ? 200 : 404;

        return response()->view('pages.detail-properti', [
            'propertyId' => $slug,
            'slug' => $slug,
        ], $statusCode);
    }

    public function review(string $slug)
    {
        return view('pages.review', ['propertyId' => $slug, 'slug' => $slug]);
    }

    public function kontak()
    {
        return view('pages.kontak');
    }

    public function profil()
    {
        return view('pages.profil');
    }

    public function editProfil()
    {
        return view('pages.edit-profil');
    }

    public function sewaan()
    {
        return view('pages.sewaan');
    }

    private function noCacheView(string $view, array $data = [])
    {
        return response()->view($view, $data)->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }

    public function booking(string $slug)
    {
        return $this->noCacheView('pages.booking', ['propertyId' => $slug, 'slug' => $slug]);
    }

    public function konfirmasi(string $slug)
    {
        return $this->noCacheView('pages.konfirmasi', ['propertyId' => $slug, 'slug' => $slug]);
    }

    public function pembayaran(string $slug)
    {
        return $this->noCacheView('pages.pembayaran', ['rentalId' => $slug, 'slug' => $slug]);
    }

    public function pembayaranBerhasil(string $slug)
    {
        return $this->noCacheView('pages.pembayaran-berhasil', ['rentalId' => $slug, 'slug' => $slug]);
    }

    public function pembayaranGagal(string $slug)
    {
        return $this->noCacheView('pages.pembayaran-gagal', ['rentalId' => $slug, 'slug' => $slug]);
    }

    public function detailBooking(string $id)
    {
        return view('pages.detail-booking', ['id' => $id]);
    }

    public function detailPembayaran(?string $id = null)
    {
        return $this->noCacheView('pages.detail-pembayaran', ['paymentId' => $id]);
    }

    public function notifikasi()
    {
        return view('pages.notifikasi');
    }

    public function detailTagihan(string $id)
    {
        return view('pages.detail-tagihan', ['id' => $id]);
    }

    public function tagihanBayar(string $id)
    {
        return $this->noCacheView('pages.tagihan-pembayaran', ['id' => $id]);
    }

    public function tagihanBerhasil(string $id)
    {
        return $this->noCacheView('pages.tagihan-berhasil', ['id' => $id]);
    }

    public function tagihanGagal(string $id)
    {
        return $this->noCacheView('pages.tagihan-gagal', ['id' => $id]);
    }

    public function waitingList()
    {
        return view('pages.waiting-list');
    }

    public function invoice(Request $request, Payment $payment)
    {
        $user = Auth::user() ?? auth('sanctum')->user();
        if (!$user) {
            return redirect()->route('login', ['redirect' => $request->fullUrl()]);
        }

        \App\Services\BookingExpiryService::processExpiredBookings();
        $payment->refresh()->load(['bill.rental.user', 'bill.rental.property']);

        if ($user->role !== Role::ADMIN && $payment->bill?->rental?->user_id !== $user->id) {
            abort(403, 'Anda tidak memiliki akses ke invoice ini.');
        }

        if ($payment->status !== \App\Enums\PaymentStatus::SUCCESS) {
            $fallback = $user->role === Role::ADMIN
                ? route('admin.pembayaran')
                : route('detail-pembayaran', ['id' => $payment->id]);

            return redirect($fallback)->with('error', 'Invoice hanya tersedia untuk transaksi pembayaran yang telah berhasil.');
        }

        return \App\Http\Controllers\Api\PaymentController::renderInvoice($request, $payment, $user);
    }
}
