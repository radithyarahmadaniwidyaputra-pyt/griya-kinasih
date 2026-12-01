@extends('layouts.app')
@section('title', 'Pembayaran Tagihan - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Tagihan</span>
    </div>
    <h1>Pembayaran Tagihan</h1>
    <p id="gk-tp-subtitle">Selesaikan tagihan {{ $id }}.</p>
@endsection

@section('content')
<section id="gk-page-tagihan-bayar" data-bill-id="{{ $id }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="booking-steps" style="margin-bottom:28px">
        <div class="step-item"><span class="step-circle inactive">1</span><span class="step-label" style="color:#667085">Sewaan Saya</span></div>
        <div class="step-item"><span class="step-circle inactive">2</span><span class="step-label" style="color:#667085">Detail Tagihan</span></div>
        <div class="step-item"><span class="step-circle active">3</span><span class="step-label" style="color:#1f653e;font-weight:700">Pembayaran</span></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">
        <div style="flex:1 1 520px;min-width:0;display:flex;flex-direction:column;gap:18px">
            <div class="detail-card" style="padding:22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Tagihan telah diterbitkan</div>
                <div style="margin-top:12px"><span id="gk-tp-badge" class="badge badge-lg badge-pending">Menunggu Pembayaran</span></div>
                <div style="margin-top:14px">
                    <div class="detail-row"><span>Nomor tagihan</span><strong id="gk-tp-id">{{ $id }}</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Periode sewa</span><strong id="gk-tp-period">-</strong></div>
                </div>
                <div class="info-box info-box-green" style="margin-top:14px">
                    <h4>Tanggal jatuh tempo</h4>
                    <p id="gk-tp-due">Memuat tanggal jatuh tempo...</p>
                </div>
            </div>

            <div class="detail-card" style="padding:22px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <div style="font-size:16px;font-weight:600;color:#182230">Metode Pembayaran (Midtrans)</div>
                    <span id="gk-tp-gw-badge" class="badge" style="background:#f3fbf6;color:#1f653e">Memuat...</span>
                </div>
                <div style="font-size:13px;color:#475467;margin-top:10px">Pilih preferensi metode pembayaran lalu klik Bayar Sekarang.</div>
                <div style="display:flex;flex-direction:column;gap:12px;margin-top:16px" id="gk-tp-methods" role="radiogroup" aria-label="Pilih metode pembayaran">
                    <div class="payment-method selected" data-pref="qris">
                        <span style="display:flex;color:#1f653e"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;font-weight:600;color:#182230">QRIS</div><div style="font-size:11px;color:#475467;margin-top:4px">Scan QR melalui aplikasi pembayaran Anda.</div></div>
                        <span class="payment-radio"></span>
                    </div>
                    <div class="payment-method" data-pref="bank_transfer">
                        <span style="display:flex;color:#1f653e"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;font-weight:600;color:#182230">Virtual Account</div><div style="font-size:11px;color:#475467;margin-top:4px">Transfer melalui virtual account bank.</div></div>
                        <span class="payment-radio"></span>
                    </div>
                    <div class="payment-method" data-pref="ewallet">
                        <span style="display:flex;color:#1f653e"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;font-weight:600;color:#182230">E-Wallet</div><div style="font-size:11px;color:#475467;margin-top:4px">GoPay, OVO, Dana, ShopeePay.</div></div>
                        <span class="payment-radio"></span>
                    </div>
                    <div class="payment-method" data-pref="">
                        <span style="display:flex;color:#1f653e"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;font-weight:600;color:#182230">Semua Metode Midtrans</div><div style="font-size:11px;color:#475467;margin-top:4px">Pilih Virtual Account, QRIS, E-Wallet, atau Kartu Kredit di Midtrans.</div></div>
                        <span class="payment-radio"></span>
                    </div>
                </div>

                <div style="display:flex;gap:12px;margin-top:20px;flex-wrap:wrap">
                    <button type="button" id="gk-tp-pay-btn" class="btn-primary btn-lg" style="flex:1 1 200px;justify-content:center">Bayar Sekarang</button>
                    <a href="{{ route('detail-tagihan', $id) }}" class="btn-outline btn-lg" style="text-decoration:none;flex:1 1 140px;justify-content:center;display:inline-flex;align-items:center">Kembali</a>
                </div>

                <div id="gk-tp-sim-box" style="display:none;margin-top:18px;padding:16px;border-radius:10px;background:#f8fafc;border:1px solid #cbd5e1">
                    <div style="font-size:14px;font-weight:600;color:#0f172a">Simulasi Midtrans Sandbox (Mode Lokal)</div>
                    <p style="font-size:12px;color:#475467;margin-top:4px"><code>MIDTRANS_SERVER_KEY</code> belum diisi di <code>.env</code>. Pilih simulasi hasil pembayaran:</p>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
                        <button type="button" data-outcome="success" class="btn-primary gk-tp-sim-btn" style="height:38px;padding:0 14px">Simulasikan Berhasil</button>
                        <button type="button" data-outcome="failed" class="btn-outline gk-tp-sim-btn" style="height:38px;padding:0 14px;color:#b42318;border-color:#fecaca">Simulasikan Gagal</button>
                        <button type="button" data-outcome="expired" class="btn-outline gk-tp-sim-btn" style="height:38px;padding:0 14px">Simulasikan Kedaluwarsa</button>
                    </div>
                </div>
            </div>
        </div>

        <div style="flex:1 1 320px;min-width:0">
            <div class="detail-card" style="padding:22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Ringkasan Tagihan</div>
                <div style="margin-top:14px">
                    <div class="detail-row"><span>Properti</span><strong id="gk-tp-prop">-</strong></div>
                    <div class="detail-row"><span>Periode</span><strong id="gk-tp-side-period">-</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;min-height:52px;font-size:13px">
                        <span style="color:#475467">Total Bayar</span>
                        <strong id="gk-tp-total" class="text-kos" style="font-size:18px;font-weight:700">-</strong>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-tagihan-bayar', async function (page) {
        var billId = page.dataset.billId;
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }

        var [bRes, setRes] = await Promise.all([
            GK.api('/bills/' + encodeURIComponent(billId)),
            GK.api('/settings?group=payment', { clearOn401: false })
        ]);

        if (!bRes.ok || !bRes.data) {
            GK.toast(GK.firstError(bRes), 'error');
            window.location.href = '/sewaan';
            return;
        }
        var b = bRes.data;
        if (b.status === 'lunas') {
            window.location.href = '/tagihan/' + encodeURIComponent(b.id) + '/bayar/berhasil';
            return;
        }

        var existingPendingPay = (b.payments || []).find(function (py) {
            return py.status === 'menunggu' && py.snap_token && !py.is_simulated;
        });
        if (existingPendingPay) {
            var preSync = await GK.api('/payments/' + encodeURIComponent(existingPendingPay.id) + '/sync', { method: 'POST' });
            if (preSync.ok && preSync.data && preSync.data.status === 'berhasil') {
                window.location.href = '/tagihan/' + encodeURIComponent(b.id) + '/bayar/berhasil?payment_id=' + encodeURIComponent(preSync.data.id);
                return;
            }
        }

        var r = b.rental || {};
        var p = r.property || {};
        var bm = GK.billStatusMeta(b.status);
        document.getElementById('gk-tp-badge').textContent = bm.label;
        document.getElementById('gk-tp-subtitle').textContent = 'Tagihan ' + b.id + ' · ' + (p.name || 'Griya Kinasih');
        document.getElementById('gk-tp-period').textContent = GK.shortDate(b.period_start) + ' - ' + GK.shortDate(b.period_end);
        document.getElementById('gk-tp-side-period').textContent = GK.shortDate(b.period_start) + ' - ' + GK.shortDate(b.period_end);
        document.getElementById('gk-tp-due').textContent = 'Jatuh tempo pada ' + GK.date(b.due_date) + '.';
        document.getElementById('gk-tp-prop').textContent = p.name || '-';
        document.getElementById('gk-tp-total').textContent = GK.rupiah(b.amount);

        var payPref = 'qris';
        GK.bindPaymentMethods(document.getElementById('gk-tp-methods'), function (pref) {
            payPref = pref;
        });

        var payBtn = document.getElementById('gk-tp-pay-btn');
        var activePaymentId = null;
        var paySettings = (setRes.ok && setRes.data && setRes.data.dictionary) ? setRes.data.dictionary : {};

        var gwBadge = document.getElementById('gk-tp-gw-badge');
        if (gwBadge) {
            if (paySettings.midtrans_configured === 'true') {
                var isProd = String(paySettings.midtrans_snap_url || '').indexOf('sandbox') === -1;
                gwBadge.textContent = isProd ? 'Midtrans Aktif' : 'Midtrans Sandbox Aktif';
                gwBadge.style.background = '#e8f8f0';
                gwBadge.style.color = '#1f653e';
                GK.loadMidtransSnap(paySettings.midtrans_client_key, paySettings.midtrans_snap_url).catch(function () {});
            } else {
                gwBadge.textContent = 'Mode Simulasi Lokal';
                gwBadge.style.background = '#fef3c7';
                gwBadge.style.color = '#92400e';
            }
        }

        payBtn.addEventListener('click', async function () {
            payBtn.disabled = true;
            payBtn.textContent = 'Membuat Transaksi...';
            var payBody = payPref
                ? { bill_id: b.id, payment_preference: payPref }
                : { bill_id: b.id };
            var pRes = await GK.api('/payments', {
                method: 'POST',
                body: payBody
            });
            payBtn.disabled = false;
            payBtn.textContent = 'Bayar Sekarang';

            if (!pRes.ok || !pRes.data) {
                GK.toast(GK.firstError(pRes), 'error');
                return;
            }
            var payment = pRes.data;
            activePaymentId = payment.id;

            if (payment.is_simulated || !payment.snap_token) {
                document.getElementById('gk-tp-sim-box').style.display = 'block';
                GK.toast('Mode Simulasi Lokal aktif. Pilih hasil transaksi.', 'info');
                return;
            }

            await GK.openMidtransSnap(payment, {
                clientKey: paySettings.midtrans_client_key,
                snapUrl: paySettings.midtrans_snap_url,
                onSuccess: function () {
                    window.location.href = '/tagihan/' + encodeURIComponent(b.id) + '/bayar/berhasil?payment_id=' + encodeURIComponent(payment.id);
                },
                onPending: function () {
                    GK.toast('Pembayaran sedang menunggu penyelesaian.', 'info');
                    window.location.href = '/detail-pembayaran/' + encodeURIComponent(payment.id);
                },
                onError: function () {
                    window.location.href = '/tagihan/' + encodeURIComponent(b.id) + '/bayar/gagal?payment_id=' + encodeURIComponent(payment.id);
                }
            });
        });

        document.querySelectorAll('.gk-tp-sim-btn').forEach(function (sb) {
            sb.addEventListener('click', async function () {
                if (!activePaymentId) return;
                var outcome = this.dataset.outcome;
                this.disabled = true;
                var sRes = await GK.api('/payments/' + encodeURIComponent(activePaymentId) + '/simulate', {
                    method: 'POST',
                    body: { outcome: outcome, payment_type: payPref }
                });
                this.disabled = false;
                if (!sRes.ok) { GK.toast(GK.firstError(sRes), 'error'); return; }
                if (outcome === 'success') {
                    window.location.href = '/tagihan/' + encodeURIComponent(b.id) + '/bayar/berhasil?payment_id=' + encodeURIComponent(activePaymentId);
                } else {
                    window.location.href = '/tagihan/' + encodeURIComponent(b.id) + '/bayar/gagal?payment_id=' + encodeURIComponent(activePaymentId);
                }
            });
        });
    });
})();
</script>
@endpush
