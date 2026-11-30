@extends('layouts.app')
@section('title', 'Pembayaran Tagihan Gagal - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Pembayaran Tagihan</span>
    </div>
    <h1>Pembayaran Belum Berhasil</h1>
    <p>Transaksi tagihan belum selesai atau dibatalkan.</p>
@endsection

@section('content')
<section id="gk-page-tb-fail" data-bill-id="{{ $id }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="detail-card" style="max-width:640px;margin:0 auto;padding:28px 24px">
        <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
            <div style="width:64px;height:64px;border-radius:50%;background:#fddcd9;display:flex;align-items:center;justify-content:center">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#e5484d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
            </div>
            <h2 style="font-size:24px;color:#182230;margin-top:14px">Pembayaran Tagihan Gagal</h2>
            <span class="badge badge-lg bg-ruko-light text-ruko" style="margin-top:8px">Belum Lunas</span>
        </div>

        <div style="margin-top:22px">
            <div class="detail-row"><span>Nomor Tagihan</span><strong>{{ $id }}</strong></div>
            <div class="detail-row"><span>Properti</span><strong id="gk-tbf-prop">-</strong></div>
            <div class="detail-row" style="border-bottom:none"><span>Total Tagihan</span><strong id="gk-tbf-amount" class="text-ruko" style="font-size:18px;font-weight:700">-</strong></div>
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:22px">
            <a href="{{ route('tagihan-bayar', $id) }}" class="btn-primary btn-lg bg-ruko" style="flex:1 1 180px;text-decoration:none;justify-content:center">Coba Bayar Lagi</a>
            <a href="{{ route('detail-tagihan', $id) }}" class="btn-outline btn-lg" style="flex:1 1 160px;text-decoration:none;justify-content:center;display:inline-flex;align-items:center">Lihat Tagihan</a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-tb-fail', async function (page) {
        if (!GK.getToken()) { window.location.href = '/login'; return; }
        var res = await GK.api('/bills/' + encodeURIComponent(page.dataset.billId));
        if (!res.ok || !res.data) return;
        var b = res.data;
        var p = (b.rental && b.rental.property) ? b.rental.property : {};
        document.getElementById('gk-tbf-prop').textContent = p.name || '-';
        document.getElementById('gk-tbf-amount').textContent = GK.rupiah(b.amount);
    });
})();
</script>
@endpush
