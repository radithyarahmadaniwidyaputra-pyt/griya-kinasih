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
            <div id="gk-dpay-icon-wrap" style="width:60px;height:60px;border-radius:50%;background:#dff5e7;display:flex;align-items:center;justify-content:center;color:#1f653e">
                <svg id="gk-dpay-icon" width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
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

        <div id="gk-dpay-midtrans-actions" style="display:none;margin-top:20px;padding:16px;border-radius:10px;background:#f3fbf6;border:1px solid #d1e9da">
            <div style="font-size:14px;font-weight:600;color:#182230">Transaksi Midtrans Menunggu Pembayaran</div>
            <p style="font-size:12px;color:#475467;margin-top:4px;line-height:1.5">Selesaikan pembayaran melalui popup Midtrans Snap atau periksa status terbaru jika Anda baru menyelesaikan pembayaran di simulator.</p>
            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
                <button type="button" id="gk-dpay-resume-btn" class="btn-primary btn-lg" style="flex:1 1 220px;justify-content:center">Lanjutkan Pembayaran (Midtrans)</button>
                <button type="button" id="gk-dpay-sync-btn" class="btn-outline btn-lg" style="flex:1 1 180px;justify-content:center">Cek Status Midtrans</button>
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

        if (pay.status === 'menunggu' && !pay.is_simulated && pay.snap_token) {
            var initSync = await GK.api('/payments/' + encodeURIComponent(pay.id) + '/sync', { method: 'POST' });
            if (initSync.ok && initSync.data) pay = initSync.data;
        }

        function renderPay(p) {
            var pm = GK.paymentStatusMeta(p.status);
            var badge = document.getElementById('gk-dp-status-badge');
            badge.textContent = pm.label;
            badge.style.background = pm.bg;
            badge.style.color = pm.color;

            var iconWrap = document.getElementById('gk-dpay-icon-wrap');
            var iconSvg = document.getElementById('gk-dpay-icon');
            if (iconWrap && iconSvg) {
                if (p.status === 'berhasil') {
                    iconWrap.style.background = '#dff5e7';
                    iconWrap.style.color = '#1f653e';
                    iconSvg.innerHTML = '<circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path>';
                } else if (p.status === 'menunggu') {
                    iconWrap.style.background = '#fef3c7';
                    iconWrap.style.color = '#92400e';
                    iconSvg.innerHTML = '<circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline>';
                } else {
                    iconWrap.style.background = '#fdeee8';
                    iconWrap.style.color = '#b42318';
                    iconSvg.innerHTML = '<circle cx="12" cy="12" r="10"></circle><line x1="15" x2="9" y1="9" y2="15"></line><line x1="9" x2="15" y1="9" y2="15"></line>';
                }
            }

            document.getElementById('gk-dpay-id').textContent = p.id;
            document.getElementById('gk-dpay-tx').textContent = p.transaction_id || '-';
            document.getElementById('gk-dpay-time').textContent = GK.dateTime(p.settlement_time || p.transaction_time || p.created_at);
            document.getElementById('gk-dpay-bill').textContent = p.bill ? p.bill.id : '-';
            document.getElementById('gk-dpay-prop').textContent = (p.bill && p.bill.rental && p.bill.rental.property) ? p.bill.rental.property.name : '-';
            document.getElementById('gk-dpay-method').textContent = (p.payment_type || 'Midtrans').toUpperCase();
            document.getElementById('gk-dpay-amount').textContent = GK.rupiah(p.amount);

            document.getElementById('gk-dpay-print').href = '/pembayaran/' + encodeURIComponent(p.id) + '/invoice';
            document.getElementById('gk-dpay-pdf').href = '/pembayaran/' + encodeURIComponent(p.id) + '/invoice?format=pdf';

            var midtransBox = document.getElementById('gk-dpay-midtrans-actions');
            if (midtransBox) {
                midtransBox.style.display = (p.status === 'menunggu' && !p.is_simulated && (p.snap_token || p.redirect_url))
                    ? 'block'
                    : 'none';
            }
        }

        renderPay(pay);

        var resumeBtn = document.getElementById('gk-dpay-resume-btn');
        if (resumeBtn) {
            resumeBtn.addEventListener('click', async function () {
                await GK.openMidtransSnap(pay, {
                    onSuccess: function (syncRes) {
                        if (syncRes && syncRes.ok && syncRes.data) pay = syncRes.data;
                        renderPay(pay);
                        GK.toast('Pembayaran berhasil dikonfirmasi.', 'success');
                    },
                    onPending: function (syncRes) {
                        if (syncRes && syncRes.ok && syncRes.data) pay = syncRes.data;
                        renderPay(pay);
                        GK.toast('Pembayaran masih menunggu penyelesaian.', 'info');
                    },
                    onError: function (syncRes) {
                        if (syncRes && syncRes.ok && syncRes.data) pay = syncRes.data;
                        renderPay(pay);
                        GK.toast('Pembayaran gagal diproses.', 'error');
                    }
                });
            });
        }

        var syncBtn = document.getElementById('gk-dpay-sync-btn');
        if (syncBtn) {
            syncBtn.addEventListener('click', async function () {
                syncBtn.disabled = true;
                syncBtn.textContent = 'Memeriksa...';
                var sr = await GK.api('/payments/' + encodeURIComponent(pay.id) + '/sync', { method: 'POST' });
                syncBtn.disabled = false;
                syncBtn.textContent = 'Cek Status Midtrans';
                if (sr.ok && sr.data) {
                    pay = sr.data;
                    renderPay(pay);
                    if (pay.status === 'berhasil') {
                        GK.toast('Pembayaran tercatat berhasil.', 'success');
                    } else if (pay.status === 'menunggu') {
                        GK.toast('Status transaksi masih menunggu pembayaran di Midtrans.', 'info');
                    } else {
                        GK.toast('Status transaksi diperbarui: ' + GK.paymentStatusMeta(pay.status).label, 'info');
                    }
                } else {
                    GK.toast(GK.firstError(sr), 'error');
                }
            });
        }
    });
})();
</script>
@endpush
