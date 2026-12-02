@extends('layouts.app')
@section('title', 'Pembayaran Berhasil - Griya Kinasih')

@section('page-header')
    <h1>Pembayaran</h1>
    <p>Status pembayaran Anda.</p>
@endsection

@section('content')
<section id="gk-page-pembayaran-ok" data-rental-id="{{ $rentalId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
                    <div style="width:64px;height:64px;border-radius:50%;background:#dff5e7;display:flex;align-items:center;justify-content:center">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1f653e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                    </div>
                    <div style="font-size:26px;line-height:36px;color:#182230;margin-top:14px">Pembayaran Berhasil</div>
                    <div style="font-size:14px;line-height:22px;color:#475467;margin-top:8px">Pembayaran sewa Anda telah diterima.</div>
                    <div style="margin-top:12px"><span class="badge badge-lg bg-kos-light text-kos" id="gk-pok-badge">-</span></div>
                </div>
                <div style="margin-top:22px">
                    <div class="detail-row"><span>ID Booking</span><strong id="gk-pok-id">-</strong></div>
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong id="gk-pok-start">-</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong id="gk-pok-dur">-</strong></div>
                    <div class="detail-row"><span>Harga sewa</span><strong id="gk-pok-price">-</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong id="gk-pok-total" class="text-kos" style="font-size:18px;font-weight:700">-</strong>
                    </div>
                    <div class="detail-row"><span>Status pembayaran</span><strong>Lunas</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Waktu pembayaran</span><strong id="gk-pok-time">-</strong></div>
                </div>
                <div class="info-box info-box-green" style="margin-top:16px">
                    <p>Booking Anda telah dikonfirmasi. Status sewaan akan otomatis Aktif sesuai tanggal mulai sewa.</p>
                </div>
            </div>
            <div class="info-box info-box-green">
                <div style="display:flex;align-items:center;gap:10px;font-size:13px;line-height:20px;font-weight:600;color:#182230">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#182230" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"></path><circle cx="16.5" cy="7.5" r=".5" fill="#182230"></circle></svg>
                    Informasi Pengambilan Kunci
                </div>
                <p style="margin-top:6px">Untuk pengambilan kunci dan serah terima properti, silakan hubungi kontak pengelola Griya Kinasih.</p>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
                <a id="gk-pok-detail-link" href="{{ route('detail-booking', $rentalId ?? $slug) }}" class="btn-primary btn-lg bg-kos" style="text-decoration:none;flex:1 1 180px;justify-content:center">Lihat Detail Booking</a>
                <a id="gk-pok-inv-link" href="#" target="_blank" class="btn-outline btn-lg" style="display:none;text-decoration:none;flex:1 1 180px;justify-content:center;align-items:center">Cetak Invoice</a>
                <a href="{{ route('beranda') }}" class="btn-outline btn-lg" style="text-decoration:none;flex:1 1 140px;justify-content:center;display:inline-flex;align-items:center">Ke Beranda</a>
            </div>
        </div>
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => ['name' => '-', 'locLabel' => '-', 'price' => '-', 'isKos' => true]])
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-pembayaran-ok', async function (page) {
        var rentalId = page.dataset.rentalId;
        if (!GK.getToken()) { window.location.href = '/login'; return; }

        var qsPay = new URLSearchParams(window.location.search).get('payment_id');
        if (qsPay) {
            await GK.api('/payments/' + encodeURIComponent(qsPay) + '/sync', { method: 'POST', clearOn401: false });
        }

        var res = await GK.api('/rentals/' + encodeURIComponent(rentalId));
        if (!res.ok || !res.data) return;
        var r = res.data;
        var p = r.property || {};
        var isAnnual = p.duration === 'tahunan';
        var isKos = p.type === 'kos';
        var meta = GK.rentalStatusMeta(r.status);
        var paidBill = (r.bills || []).find(function (b) { return b.status === 'lunas'; }) || (r.bills || [])[0];
        var paidPayment = (paidBill && paidBill.payments)
            ? (paidBill.payments.find(function (py) { return py.status === 'berhasil'; }) || paidBill.payments[0])
            : null;
        var invPayId = qsPay || (paidPayment ? paidPayment.id : null);

        document.getElementById('gk-pok-badge').textContent = meta.label;
        document.getElementById('gk-pok-id').textContent = r.id;
        document.getElementById('gk-pok-start').textContent = GK.date(r.start_date);
        document.getElementById('gk-pok-dur').textContent = (r.duration_count || 1) + (isAnnual ? ' Tahun' : ' Bulan');
        document.getElementById('gk-pok-price').textContent = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
        document.getElementById('gk-pok-total').textContent = GK.rupiah(paidBill ? paidBill.amount : p.price);
        document.getElementById('gk-pok-time').textContent = paidPayment ? GK.dateTime(paidPayment.settlement_time || paidPayment.created_at) : GK.dateTime(r.updated_at);

        if (invPayId) {
            var invLink = document.getElementById('gk-pok-inv-link');
            invLink.href = '/pembayaran/' + encodeURIComponent(invPayId) + '/invoice';
            invLink.style.display = 'inline-flex';
        }

        // Sidebar
        document.getElementById('gk-bs-name').textContent = p.name || '-';
        document.getElementById('gk-bs-loc').textContent = (isKos ? 'Kos' : 'Ruko') + ' · ' + (p.address || 'Griya Kinasih');
        document.getElementById('gk-bs-price').textContent = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
        document.getElementById('gk-bs-unit-price').textContent = GK.rupiah(p.price);
        document.getElementById('gk-bs-dur').textContent = (r.duration_count || 1) + (isAnnual ? ' Tahun' : ' Bulan');
        document.getElementById('gk-bs-first-bill').textContent = GK.rupiah(paidBill ? paidBill.amount : p.price);
        document.getElementById('gk-bs-total').textContent = GK.rupiah(Number(p.price) * Number(r.duration_count || 1));
    });
})();
</script>
@endpush
