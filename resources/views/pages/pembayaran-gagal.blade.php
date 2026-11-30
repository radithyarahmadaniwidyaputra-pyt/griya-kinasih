@extends('layouts.app')
@section('title', 'Pembayaran Gagal - Griya Kinasih')

@section('page-header')
    <h1>Pembayaran</h1>
    <p>Status pembayaran Anda.</p>
@endsection

@section('content')
<section id="gk-page-pembayaran-fail" data-rental-id="{{ $rentalId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
                    <div style="width:64px;height:64px;border-radius:50%;background:#fddcd9;display:flex;align-items:center;justify-content:center">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#e5484d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
                    </div>
                    <div style="font-size:26px;line-height:36px;color:#182230;margin-top:14px">Pembayaran Gagal / Dibatalkan</div>
                    <div style="font-size:14px;line-height:22px;color:#475467;margin-top:8px">Transaksi pembayaran tidak berhasil diselesaikan.</div>
                    <div style="margin-top:12px"><span class="badge badge-lg bg-ruko-light text-ruko" id="gk-pfail-badge">-</span></div>
                </div>
                <div style="margin-top:22px">
                    <div class="detail-row"><span>ID Booking</span><strong id="gk-pfail-id">-</strong></div>
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong id="gk-pfail-start">-</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong id="gk-pfail-dur">-</strong></div>
                    <div class="detail-row"><span>Total tagihan</span><strong id="gk-pfail-total" class="text-ruko" style="font-size:18px;font-weight:700">-</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Status pembayaran</span><strong>Belum Lunas</strong></div>
                </div>
                <div class="info-box info-box-red" style="margin-top:16px">
                    <h4 style="color:#a1271a">Status Booking Diperbarui</h4>
                    <p id="gk-pfail-msg" style="color:#b42318">Jika booking dibatalkan karena transaksi gagal, Anda dapat membuat pemesanan ulang kapan saja.</p>
                </div>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
                <a id="gk-pfail-retry" href="{{ route('properti') }}" class="btn-primary btn-lg bg-ruko" style="text-decoration:none;flex:1 1 200px;justify-content:center">Booking Ulang / Bayar Lagi</a>
                <a href="{{ route('detail-booking', $rentalId ?? $slug) }}" class="btn-outline btn-lg border-ruko text-ruko" style="text-decoration:none;flex:1 1 200px;justify-content:center;display:inline-flex;align-items:center">Lihat Detail Booking</a>
            </div>
        </div>
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => ['name' => '-', 'locLabel' => '-', 'price' => '-', 'isKos' => false]])
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-pembayaran-fail', async function (page) {
        var rentalId = page.dataset.rentalId;
        if (!GK.getToken()) { window.location.href = '/login'; return; }

        var res = await GK.api('/rentals/' + encodeURIComponent(rentalId));
        if (!res.ok || !res.data) return;
        var r = res.data;
        var p = r.property || {};
        var isAnnual = p.duration === 'tahunan';
        var meta = GK.rentalStatusMeta(r.status);
        var bill = (r.bills || [])[0];

        document.getElementById('gk-pfail-badge').textContent = meta.label;
        document.getElementById('gk-pfail-id').textContent = r.id;
        document.getElementById('gk-pfail-start').textContent = GK.date(r.start_date);
        document.getElementById('gk-pfail-dur').textContent = (r.duration_count || 1) + (isAnnual ? ' Tahun' : ' Bulan');
        document.getElementById('gk-pfail-total').textContent = GK.rupiah(bill ? bill.amount : p.price);

        var retryBtn = document.getElementById('gk-pfail-retry');
        if (r.status === 'pembayaran') {
            retryBtn.href = '/booking/' + encodeURIComponent(r.id) + '/pembayaran';
            retryBtn.textContent = 'Coba Bayar Lagi';
        } else if (p.id) {
            retryBtn.href = '/booking/' + encodeURIComponent(p.id);
            retryBtn.textContent = 'Booking Ulang Properti Ini';
        }

        document.getElementById('gk-bs-name').textContent = p.name || '-';
        document.getElementById('gk-bs-loc').textContent = (p.type === 'kos' ? 'Kos' : 'Ruko') + ' · ' + (p.address || 'Griya Kinasih');
        document.getElementById('gk-bs-price').textContent = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
        document.getElementById('gk-bs-unit-price').textContent = GK.rupiah(p.price);
        document.getElementById('gk-bs-dur').textContent = (r.duration_count || 1) + (isAnnual ? ' Tahun' : ' Bulan');
        document.getElementById('gk-bs-first-bill').textContent = GK.rupiah(bill ? bill.amount : p.price);
        document.getElementById('gk-bs-total').textContent = GK.rupiah(Number(p.price) * Number(r.duration_count || 1));
    });
})();
</script>
@endpush
