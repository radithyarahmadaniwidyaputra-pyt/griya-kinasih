@extends('layouts.app')
@section('title', 'Detail Tagihan - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Detail Tagihan</span>
    </div>
    <h1>Detail Tagihan</h1>
    <p id="gk-dt-subtitle">Memuat rincian tagihan...</p>
@endsection

@section('content')
<section id="gk-page-detail-tagihan" data-bill-id="{{ $id }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:20px">
        <a href="{{ route('sewaan') }}" class="btn-soft" style="text-decoration:none;display:inline-flex;align-items:center">&larr; Sewaan Saya</a>
        <span id="gk-dt-badge" class="badge badge-lg">-</span>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
        <div style="flex:1 1 540px;min-width:0;display:flex;flex-direction:column;gap:18px">
            <div class="detail-card" style="padding:22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Informasi Tagihan</div>
                <div style="margin-top:12px">
                    <div class="detail-row"><span>Nomor Tagihan</span><strong id="gk-dt-id">{{ $id }}</strong></div>
                    <div class="detail-row"><span>ID Sewaan</span><strong id="gk-dt-rental">-</strong></div>
                    <div class="detail-row"><span>Properti</span><strong id="gk-dt-prop">-</strong></div>
                    <div class="detail-row"><span>Periode Sewa</span><strong id="gk-dt-period">-</strong></div>
                    <div class="detail-row"><span>Jatuh Tempo</span><strong id="gk-dt-due">-</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Total Tagihan</span><strong id="gk-dt-amount" class="text-kos" style="font-size:18px;font-weight:700">-</strong></div>
                </div>
                <div id="gk-dt-actions" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px"></div>
            </div>

            <div class="detail-card" style="padding:22px">
                <div style="font-size:16px;font-weight:600;color:#182230;margin-bottom:12px">Riwayat Pembayaran Tagihan</div>
                <div id="gk-dt-payments" style="display:flex;flex-direction:column;gap:10px">
                    <div style="color:#667085;font-size:13px">Memuat riwayat...</div>
                </div>
            </div>
        </div>

        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            <div class="detail-card" style="padding:22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Ringkasan Properti</div>
                <div id="gk-dt-img" style="height:150px;border-radius:10px;background:#e8eeea;margin-top:14px"></div>
                <div id="gk-dt-side-prop" style="font-size:15px;font-weight:600;color:#182230;margin-top:12px">-</div>
                <div id="gk-dt-side-addr" style="font-size:12px;color:#475467;margin-top:4px">-</div>
                <div id="gk-dt-side-price" class="text-kos" style="font-size:15px;font-weight:700;margin-top:8px">-</div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-detail-tagihan', async function (page) {
        var billId = page.dataset.billId;
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }

        async function loadBill(allowAutoSync) {
            var res = await GK.api('/bills/' + encodeURIComponent(billId));
            if (!res.ok || !res.data) {
                GK.toast(GK.firstError(res), 'error');
                window.location.href = '/sewaan';
                return;
            }
            var b = res.data;
            var payments = b.payments || [];
            var pendingMidtransPay = payments.find(function (py) {
                return py.status === 'menunggu' && !py.is_simulated && py.snap_token;
            });

            if (allowAutoSync && b.status !== 'lunas' && pendingMidtransPay) {
                var preSync = await GK.api('/payments/' + encodeURIComponent(pendingMidtransPay.id) + '/sync', { method: 'POST' });
                if (preSync.ok && preSync.data && preSync.data.status === 'berhasil') {
                    return loadBill(false);
                }
            }

            var r = b.rental || {};
            var p = r.property || {};
            var bm = GK.billStatusMeta(b.status);
            var paidPayment = payments.find(function (py) { return py.status === 'berhasil'; });

            document.getElementById('gk-dt-subtitle').textContent = 'Tagihan ' + b.id + ' · ' + (p.name || 'Griya Kinasih');
            var badge = document.getElementById('gk-dt-badge');
            badge.textContent = bm.label;
            badge.style.background = bm.bg;
            badge.style.color = bm.color;

            document.getElementById('gk-dt-id').textContent = b.id;
            document.getElementById('gk-dt-rental').textContent = r.id || '-';
            document.getElementById('gk-dt-prop').textContent = p.name || '-';
            document.getElementById('gk-dt-period').textContent = GK.shortDate(b.period_start) + ' - ' + GK.shortDate(b.period_end);
            document.getElementById('gk-dt-due').textContent = GK.date(b.due_date);
            document.getElementById('gk-dt-amount').textContent = GK.rupiah(b.amount);

            var actEl = document.getElementById('gk-dt-actions');
            if (b.status === 'lunas' && paidPayment) {
                actEl.innerHTML = '<a href="/detail-pembayaran/' + encodeURIComponent(paidPayment.id) + '" class="btn-primary" style="text-decoration:none;height:44px;padding:0 18px">Lihat Pembayaran</a>' +
                    '<a href="/pembayaran/' + encodeURIComponent(paidPayment.id) + '/invoice?format=pdf" class="btn-outline" style="text-decoration:none;height:44px;padding:0 16px;display:inline-flex;align-items:center">Unduh Invoice PDF</a>';
            } else if (b.status === 'menunggu' || b.status === 'terlambat') {
                var btns = '<a href="/tagihan/' + encodeURIComponent(b.id) + '/bayar" class="btn-primary" style="text-decoration:none;height:44px;padding:0 18px">Bayar Tagihan</a>';
                if (pendingMidtransPay) {
                    btns += '<button type="button" id="gk-dt-sync-btn" class="btn-outline" style="height:44px;padding:0 16px">Cek Status Midtrans</button>';
                }
                actEl.innerHTML = btns;
                var dtSyncBtn = document.getElementById('gk-dt-sync-btn');
                if (dtSyncBtn && pendingMidtransPay) {
                    dtSyncBtn.addEventListener('click', async function () {
                        dtSyncBtn.disabled = true;
                        dtSyncBtn.textContent = 'Memeriksa...';
                        var sr = await GK.api('/payments/' + encodeURIComponent(pendingMidtransPay.id) + '/sync', { method: 'POST' });
                        dtSyncBtn.disabled = false;
                        dtSyncBtn.textContent = 'Cek Status Midtrans';
                        if (sr.ok && sr.data) {
                            GK.toast('Status transaksi: ' + GK.paymentStatusMeta(sr.data.status).label, sr.data.status === 'berhasil' ? 'success' : 'info');
                            loadBill(false);
                        } else {
                            GK.toast(GK.firstError(sr), 'error');
                        }
                    });
                }
            } else {
                actEl.innerHTML = '<span style="font-size:13px;color:#667085">Tagihan ini sudah dibatalkan.</span>';
            }

            var payWrap = document.getElementById('gk-dt-payments');
            if (!payments.length) {
                payWrap.innerHTML = '<div style="color:#667085;font-size:13px">Belum ada percobaan pembayaran untuk tagihan ini.</div>';
            } else {
                payWrap.innerHTML = payments.map(function (py) {
                    var pm = GK.paymentStatusMeta(py.status);
                    return '<div style="border:1px solid #eceef2;border-radius:8px;padding:12px;display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">' +
                        '<div><div style="font-size:13px;font-weight:600;color:#182230">' + GK.esc(py.id) + '</div><div style="font-size:11px;color:#667085">' + GK.esc((py.payment_type || 'Midtrans').toUpperCase()) + ' · ' + GK.esc(GK.dateTime(py.created_at)) + '</div></div>' +
                        '<div style="display:flex;align-items:center;gap:10px"><span class="badge" style="background:' + pm.bg + ';color:' + pm.color + '">' + GK.esc(pm.label) + '</span><a href="/detail-pembayaran/' + encodeURIComponent(py.id) + '" class="btn-outline" style="height:36px;padding:0 12px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center">Detail</a></div>' +
                    '</div>';
                }).join('');
            }

            document.getElementById('gk-dt-side-prop').textContent = p.name || '-';
            document.getElementById('gk-dt-side-addr').textContent = p.address || '-';
            document.getElementById('gk-dt-side-price').textContent = GK.rupiah(p.price) + (p.duration === 'tahunan' ? ' / tahun' : ' / bulan');
            if (p.images && p.images.length) {
                var img = document.getElementById('gk-dt-img');
                img.style.backgroundImage = 'url("' + (p.images[0].image_url || GK.storageUrl(p.images[0].image_path)) + '")';
                img.style.backgroundSize = 'cover';
                img.style.backgroundPosition = 'center';
            }
        }

        await loadBill(true);
    });
})();
</script>
@endpush
