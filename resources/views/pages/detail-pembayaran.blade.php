@extends('layouts.app')
@section('title', 'Detail Pembayaran - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Detail Pembayaran</span>
    </div>
    <h1>Detail Pembayaran</h1>
    <p>Rincian transaksi pembayaran Anda.</p>
@endsection

@section('content')
<section id="gk-page-detail-pembayaran" data-payment-id="{{ $paymentId ?? '' }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="detail-card" style="max-width:640px;margin:0 auto;padding:28px 24px">
        <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
            <div style="width:60px;height:60px;border-radius:50%;background:#dff5e7;display:flex;align-items:center;justify-content:center">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#1f653e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
            </div>
            <h2 style="font-size:22px;font-weight:600;color:#182230;margin-top:14px">Rincian Transaksi</h2>
            <span id="gk-dp-status-badge" class="badge badge-lg" style="margin-top:8px">-</span>
        </div>

        <div style="margin-top:24px">
            <div class="detail-row"><span>ID Pembayaran</span><strong id="gk-dpay-id">-</strong></div>
            <div class="detail-row"><span>ID Transaksi Midtrans</span><strong id="gk-dpay-tx">-</strong></div>
            <div class="detail-row"><span>Waktu Transaksi</span><strong id="gk-dpay-time">-</strong></div>
            <div class="detail-row"><span>ID Tagihan</span><strong id="gk-dpay-bill">-</strong></div>
            <div class="detail-row"><span>Properti</span><strong id="gk-dpay-prop">-</strong></div>
            <div class="detail-row"><span>Metode Pembayaran</span><strong id="gk-dpay-method">-</strong></div>
            <div style="display:flex;justify-content:space-between;align-items:center;min-height:48px;border-bottom:1px solid #eceef2;font-size:13px">
                <span style="color:#475467">Jumlah Dibayar</span>
                <strong id="gk-dpay-amount" class="text-kos" style="font-size:18px;font-weight:700">-</strong>
            </div>
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:24px">
            <a id="gk-dpay-print" href="#" target="_blank" class="btn-primary btn-lg" style="flex:1 1 180px;text-decoration:none;justify-content:center">Cetak Bukti (A4)</a>
            <a id="gk-dpay-pdf" href="#" class="btn-outline btn-lg" style="flex:1 1 180px;text-decoration:none;justify-content:center;display:inline-flex;align-items:center">Unduh PDF</a>
            <a href="{{ route('sewaan') }}" class="btn-soft" style="flex:1 1 120px;text-decoration:none;justify-content:center;display:inline-flex;align-items:center">Kembali</a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-detail-pembayaran', async function (page) {
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }
        var payId = page.dataset.paymentId;
        var pay = null;

        if (payId) {
            var res = await GK.api('/payments/' + encodeURIComponent(payId));
            if (res.ok && res.data) pay = res.data;
        } else {
            var listRes = await GK.api('/payments?per_page=1');
            if (listRes.ok && listRes.data && listRes.data.data && listRes.data.data.length) {
                pay = listRes.data.data[0];
            }
        }

        if (!pay) {
            GK.toast('Belum ada data pembayaran.', 'info');
            window.location.href = '/sewaan';
            return;
        }

        var pm = GK.paymentStatusMeta(pay.status);
        var badge = document.getElementById('gk-dp-status-badge');
        badge.textContent = pm.label;
        badge.style.background = pm.bg;
        badge.style.color = pm.color;

        document.getElementById('gk-dpay-id').textContent = pay.id;
        document.getElementById('gk-dpay-tx').textContent = pay.transaction_id || '-';
        document.getElementById('gk-dpay-time').textContent = GK.dateTime(pay.settlement_time || pay.transaction_time || pay.created_at);
        document.getElementById('gk-dpay-bill').textContent = pay.bill ? pay.bill.id : '-';
        document.getElementById('gk-dpay-prop').textContent = (pay.bill && pay.bill.rental && pay.bill.rental.property) ? pay.bill.rental.property.name : '-';
        document.getElementById('gk-dpay-method').textContent = (pay.payment_type || 'Midtrans').toUpperCase();
        document.getElementById('gk-dpay-amount').textContent = GK.rupiah(pay.amount);

        document.getElementById('gk-dpay-print').href = '/pembayaran/' + encodeURIComponent(pay.id) + '/invoice';
        document.getElementById('gk-dpay-pdf').href = '/pembayaran/' + encodeURIComponent(pay.id) + '/invoice?format=pdf';
    });
})();
</script>
@endpush
