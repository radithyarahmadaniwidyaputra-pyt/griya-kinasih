@extends('layouts.app')
@section('title', 'Pembayaran Tagihan Berhasil - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Pembayaran Tagihan</span>
    </div>
    <h1>Pembayaran Berhasil</h1>
    <p>Tagihan sewa Anda telah berhasil dilunasi.</p>
@endsection

@section('content')
<section id="gk-page-tb-ok" data-bill-id="{{ $id }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="detail-card" style="max-width:640px;margin:0 auto;padding:28px 24px">
        <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
            <div style="width:64px;height:64px;border-radius:50%;background:#dff5e7;display:flex;align-items:center;justify-content:center">
                <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1f653e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
            </div>
            <h2 style="font-size:24px;color:#182230;margin-top:14px">Pembayaran Tagihan Lunas</h2>
            <span class="badge badge-lg bg-kos-light text-kos" style="margin-top:8px">Lunas</span>
        </div>

        <div style="margin-top:22px">
            <div class="detail-row"><span>Nomor Tagihan</span><strong id="gk-tbo-id">{{ $id }}</strong></div>
            <div class="detail-row"><span>Properti</span><strong id="gk-tbo-prop">-</strong></div>
            <div class="detail-row"><span>Periode Sewa</span><strong id="gk-tbo-period">-</strong></div>
            <div class="detail-row" style="border-bottom:none"><span>Total Dibayar</span><strong id="gk-tbo-amount" class="text-kos" style="font-size:18px;font-weight:700">-</strong></div>
        </div>

        <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:22px">
            <a href="{{ route('detail-tagihan', $id) }}" class="btn-primary btn-lg" style="flex:1 1 160px;text-decoration:none;justify-content:center">Lihat Tagihan</a>
            <a id="gk-tbo-inv" href="#" target="_blank" class="btn-outline btn-lg" style="display:none;flex:1 1 160px;text-decoration:none;justify-content:center;align-items:center">Cetak Invoice</a>
            <a href="{{ route('sewaan') }}" class="btn-soft" style="flex:1 1 140px;text-decoration:none;justify-content:center;display:inline-flex;align-items:center">Sewaan Saya</a>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-tb-ok', async function (page) {
        if (!GK.getToken()) { window.location.href = '/login'; return; }
        var qsPay = new URLSearchParams(window.location.search).get('payment_id');
        if (qsPay) {
            await GK.api('/payments/' + encodeURIComponent(qsPay) + '/sync', { method: 'POST', clearOn401: false });
        }
        var res = await GK.api('/bills/' + encodeURIComponent(page.dataset.billId));
        if (!res.ok || !res.data) return;
        var b = res.data;
        var p = (b.rental && b.rental.property) ? b.rental.property : {};
        document.getElementById('gk-tbo-prop').textContent = p.name || '-';
        document.getElementById('gk-tbo-period').textContent = GK.shortDate(b.period_start) + ' - ' + GK.shortDate(b.period_end);
        document.getElementById('gk-tbo-amount').textContent = GK.rupiah(b.amount);

        var paid = (b.payments || []).find(function (py) { return py.status === 'berhasil'; });
        var invId = qsPay || (paid ? paid.id : null);
        if (invId) {
            var inv = document.getElementById('gk-tbo-inv');
            inv.href = '/pembayaran/' + encodeURIComponent(invId) + '/invoice';
            inv.style.display = 'inline-flex';
        }
    });
})();
</script>
@endpush
