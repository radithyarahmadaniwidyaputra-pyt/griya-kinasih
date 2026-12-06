@extends('layouts.app')
@section('title', 'Pembayaran - Griya Kinasih')

@push('styles')
<meta name="turbo-cache-control" content="no-cache">
@endpush

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <span>Pembayaran</span>
    </div>
    <h1>Pembayaran</h1>
    <p>Selesaikan transaksi Anda melalui Midtrans.</p>
@endsection

@section('content')
<section id="gk-page-pembayaran" data-rental-id="{{ $rentalId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="booking-steps">
        <div class="step-item"><span class="step-circle" id="gk-pm-s1-c" style="background:#e8f8f0;color:#1f653e">✓</span><span class="step-label" id="gk-pm-s1-l" style="color:#1f653e;font-weight:600">Booking</span></div>
        <div class="step-item"><span class="step-circle" id="gk-pm-s2-c" style="background:#e8f8f0;color:#1f653e">✓</span><span class="step-label" id="gk-pm-s2-l" style="color:#1f653e;font-weight:600">Konfirmasi</span></div>
        <div class="step-item"><span class="step-circle" id="gk-pm-s3-c" style="background:#1f653e;color:#fff">3</span><span class="step-label" id="gk-pm-s3-l" style="color:#1f653e;font-weight:700">Pembayaran</span></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start;margin-top:32px">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Booking telah dibuat</div>
                <div style="margin-top:14px"><span class="badge badge-lg bg-kos-light text-kos" id="gk-pm-status-badge">Menunggu Pembayaran</span></div>
                <div style="font-size:13px;line-height:20px;color:#475467;margin-top:14px">Booking sudah dikonfirmasi. Selesaikan pembayaran melalui Midtrans untuk mengamankan sewa Anda.</div>
                <div style="margin-top:12px">
                    <div class="detail-row"><span>ID Booking</span><strong id="gk-pm-rental-id">-</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>ID Tagihan</span><strong id="gk-pm-bill-id">-</strong></div>
                </div>
                <div class="info-box info-box-green" id="gk-pm-due-box" style="margin-top:16px">
                    <h4>Batas pembayaran · 24 jam</h4>
                    <p id="gk-pm-due-text">Memuat batas pembayaran...</p>
                </div>
            </div>

            <div class="detail-card" style="padding:22px 21px">
                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap">
                    <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Metode Pembayaran (Midtrans)</div>
                    <span id="gk-pm-gw-badge" class="badge" style="background:#f3fbf6;color:#1f653e">Memuat...</span>
                </div>
                <div style="font-size:13px;line-height:20px;color:#475467;margin-top:10px">Pembayaran diproses aman melalui Midtrans. Anda dapat memilih metode langsung di jendela Midtrans setelah klik Bayar Sekarang.</div>
                <div style="display:flex;flex-direction:column;gap:16px;margin-top:16px" id="gk-pm-methods" role="radiogroup" aria-label="Metode pembayaran Midtrans">
                    <div class="payment-method selected" data-pref="">
                        <span class="text-kos" style="display:flex"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"></rect><line x1="2" x2="22" y1="10" y2="10"></line></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;line-height:20px;font-weight:600;color:#182230">Semua Metode Midtrans</div><div style="font-size:11px;line-height:16px;color:#475467;margin-top:6px">Virtual Account, QRIS, E-Wallet, Kartu Kredit, dan kanal pembayaran Midtrans lainnya</div></div>
                        <span class="payment-radio"></span>
                    </div>
                </div>

                <div id="gk-pm-closed-notice" style="display:none;margin-top:16px;padding:14px 16px;border-radius:10px;background:#e8f8f0;border:1px solid #a7f3d0;color:#1f653e;font-size:13px;line-height:20px;font-weight:500"></div>

                <div id="gk-pm-actions" style="display:flex;flex-direction:column;gap:12px;margin-top:16px">
                    <button type="button" id="gk-pm-pay-btn" class="btn-primary btn-lg btn-full bg-kos" style="justify-content:center" disabled>Memeriksa status pembayaran...</button>
                    <button type="button" id="gk-pm-cancel-btn" class="btn-outline btn-lg btn-full" style="justify-content:center;color:#b42318;border-color:#fecaca">Batalkan Booking</button>
                </div>

                {{-- Sandbox Simulation Box (tampil otomatis jika MIDTRANS_SERVER_KEY kosong di lokal) --}}
                <div id="gk-pm-sim-box" style="display:none;margin-top:18px;padding:16px;border-radius:10px;background:#f8fafc;border:1px solid #cbd5e1">
                    <div style="font-size:14px;font-weight:600;color:#0f172a">Simulasi Midtrans Sandbox (Mode Lokal)</div>
                    <p style="font-size:12px;color:#475467;margin-top:4px"><code>MIDTRANS_SERVER_KEY</code> belum diisi di <code>.env</code>, sehingga transaksi berjalan pada simulasi Sandbox lokal. Pilih hasil transaksi di bawah ini:</p>
                    <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:12px">
                        <button type="button" data-outcome="success" class="btn-primary gk-sim-btn" style="height:38px;padding:0 14px">Simulasikan Berhasil</button>
                        <button type="button" data-outcome="failed" class="btn-outline gk-sim-btn" style="height:38px;padding:0 14px;color:#b42318;border-color:#fecaca">Simulasikan Gagal</button>
                        <button type="button" data-outcome="expired" class="btn-outline gk-sim-btn" style="height:38px;padding:0 14px">Simulasikan Kedaluwarsa</button>
                    </div>
                </div>
            </div>
        </div>

        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Ringkasan Booking</div>
                <div id="gk-pm-img" style="height:130px;border-radius:10px;background:#e8eeea;margin-top:16px"></div>
                <div id="gk-pm-prop-name" style="font-size:16px;line-height:24px;color:#182230;margin-top:12px">-</div>
                <div id="gk-pm-prop-loc" style="font-size:11px;line-height:16px;color:#475467;margin-top:8px">-</div>
                <div id="gk-pm-prop-price" class="text-kos" style="font-size:16px;line-height:24px;font-weight:700;margin-top:8px">-</div>
                <div style="margin-top:20px">
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong id="gk-pm-start">-</strong></div>
                    <div class="detail-row"><span>Durasi kontrak</span><strong id="gk-pm-dur">-</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Total tagihan</span>
                        <strong id="gk-pm-total" class="text-kos" style="font-size:18px;font-weight:700">-</strong>
                    </div>
                </div>
                <a href="{{ route('sewaan') }}" class="btn-soft" style="text-decoration:none;display:inline-flex;align-items:center;margin-top:16px">← Ke Sewaan Saya</a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-pembayaran', async function (page) {
        var rentalId = page.dataset.rentalId;
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }

        var [rentalRes, setRes] = await Promise.all([
            GK.api('/rentals/' + encodeURIComponent(rentalId)),
            GK.api('/settings?group=payment', { clearOn401: false })
        ]);

        if (!rentalRes.ok || !rentalRes.data) {
            GK.toast(GK.firstError(rentalRes), 'error');
            window.location.href = '/sewaan';
            return;
        }

        var r = rentalRes.data;
        var p = r.property || {};
        var isKos = p.type === 'kos';
        var isAnnual = p.duration === 'tahunan';
        var accent = isKos ? '#1f653e' : '#b64426';
        var accentLight = isKos ? '#e8f8f0' : '#fdeee8';

        if (!isKos) page.classList.add('ruko-page');
        ['gk-pm-s1-c', 'gk-pm-s2-c'].forEach(function (id) {
            var el = document.getElementById(id);
            el.style.background = accentLight;
            el.style.color = accent;
        });
        ['gk-pm-s1-l', 'gk-pm-s2-l', 'gk-pm-s3-l'].forEach(function (id) {
            document.getElementById(id).style.color = accent;
        });
        document.getElementById('gk-pm-s3-c').style.background = accent;
        document.getElementById('gk-pm-due-box').className = 'info-box ' + (isKos ? 'info-box-green' : 'info-box-red');

        var bills = r.bills || [];
        var pendingBill = bills.find(function (b) { return b.status === 'menunggu' || b.status === 'terlambat'; }) || bills[0];
        var payBtn = document.getElementById('gk-pm-pay-btn');
        var cancelBtn = document.getElementById('gk-pm-cancel-btn');
        var actionsWrap = document.getElementById('gk-pm-actions');
        var closedNotice = document.getElementById('gk-pm-closed-notice');
        var isOrderClosed = false;

        function lockClosedOrder(message, redirectUrl) {
            isOrderClosed = true;
            if (payBtn) {
                payBtn.disabled = true;
                payBtn.textContent = 'Order Pembayaran Ditutup';
            }
            if (cancelBtn) cancelBtn.style.display = 'none';
            if (actionsWrap) actionsWrap.style.display = 'none';
            var simBox = document.getElementById('gk-pm-sim-box');
            if (simBox) simBox.style.display = 'none';
            if (closedNotice) {
                closedNotice.textContent = message;
                closedNotice.style.display = 'block';
            }
            if (redirectUrl) {
                window.location.replace(redirectUrl);
            }
        }

        if (r.status === 'aktif' || r.status === 'menunggu' || (pendingBill && pendingBill.status === 'lunas')) {
            var settledPay = (pendingBill && pendingBill.payments)
                ? pendingBill.payments.find(function (py) { return py.status === 'berhasil'; })
                : null;
            var okUrl = '/booking/' + encodeURIComponent(r.id) + '/pembayaran/berhasil' + (settledPay ? ('?payment_id=' + encodeURIComponent(settledPay.id)) : '');
            lockClosedOrder('Pembayaran sudah lunas dan order telah ditutup. Mengalihkan ke halaman konfirmasi...', okUrl);
            return;
        }

        if (r.status === 'batal' || r.status === 'dihentikan' || r.status === 'selesai' || !pendingBill || pendingBill.status === 'batal') {
            GK.toast('Order booking ini sudah ditutup atau dibatalkan.', 'info');
            lockClosedOrder('Order booking ini sudah ditutup atau dibatalkan.', '/sewaan');
            return;
        }

        var pendingPayments = (pendingBill && pendingBill.payments)
            ? pendingBill.payments.filter(function (py) { return py.status === 'menunggu' && py.snap_token && !py.is_simulated; })
            : [];
        for (var pi = 0; pi < pendingPayments.length; pi++) {
            var preSync = await GK.api('/payments/' + encodeURIComponent(pendingPayments[pi].id) + '/sync', { method: 'POST' });
            if (preSync.ok && preSync.data && preSync.data.status === 'berhasil') {
                lockClosedOrder(
                    'Pembayaran telah dikonfirmasi lunas dan order ditutup. Mengalihkan...',
                    '/booking/' + encodeURIComponent(r.id) + '/pembayaran/berhasil?payment_id=' + encodeURIComponent(preSync.data.id)
                );
                return;
            }
        }

        if (!window._gkPmPageshowBound) {
            window._gkPmPageshowBound = true;
            window.addEventListener('pageshow', function (ev) {
                if (ev.persisted && document.getElementById('gk-page-pembayaran')) {
                    window.location.reload();
                }
            });
        }

        document.getElementById('gk-pm-rental-id').textContent = r.id;
        document.getElementById('gk-pm-bill-id').textContent = pendingBill ? pendingBill.id : '-';
        var deadlineLabel = pendingBill ? GK.date(pendingBill.due_date) : '';
        var expDate = null;
        if (pendingBill && pendingBill.created_at) {
            expDate = new Date(new Date(pendingBill.created_at).getTime() + 24 * 60 * 60 * 1000);
            if (!isNaN(expDate.getTime())) {
                deadlineLabel = GK.dateTime(expDate.toISOString());
            } else {
                expDate = null;
            }
        }
        if (expDate && Date.now() >= expDate.getTime()) {
            GK.toast('Batas waktu pembayaran 24 jam telah berakhir. Booking dibatalkan otomatis.', 'error');
            lockClosedOrder('Batas waktu pembayaran 24 jam telah berakhir. Booking dibatalkan otomatis dan unit kembali tersedia.', '/sewaan');
            return;
        }
        if (expDate) {
            var expiryTimer = setInterval(function () {
                if (!document.getElementById('gk-page-pembayaran') || isOrderClosed) {
                    clearInterval(expiryTimer);
                    return;
                }
                if (Date.now() >= expDate.getTime()) {
                    clearInterval(expiryTimer);
                    window.location.reload();
                }
            }, 10000);
        }
        document.getElementById('gk-pm-due-text').textContent = pendingBill
            ? ('Batas waktu 24 jam: ' + deadlineLabel + '. Selesaikan pembayaran sebelum batas waktu berakhir.')
            : 'Selesaikan pembayaran dalam 24 jam.';

        document.getElementById('gk-pm-prop-name').textContent = p.name || '-';
        document.getElementById('gk-pm-prop-loc').textContent = (isKos ? 'Kos' : 'Ruko') + ' · ' + (p.address || 'Griya Kinasih');
        var priceTxt = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
        document.getElementById('gk-pm-prop-price').textContent = priceTxt;
        document.getElementById('gk-pm-prop-price').className = isKos ? 'text-kos' : 'text-ruko';
        document.getElementById('gk-pm-start').textContent = GK.shortDate(r.start_date);
        document.getElementById('gk-pm-dur').textContent = (r.duration_count || 1) + (isAnnual ? ' Tahun' : ' Bulan');
        document.getElementById('gk-pm-total').textContent = GK.rupiah(pendingBill ? pendingBill.amount : p.price);
        document.getElementById('gk-pm-total').className = isKos ? 'text-kos' : 'text-ruko';

        if (p.images && p.images.length) {
            var iu = p.images[0].image_url || GK.storageUrl(p.images[0].image_path);
            var imEl = document.getElementById('gk-pm-img');
            imEl.style.backgroundImage = 'url("' + GK.esc(iu) + '")';
            imEl.style.backgroundSize = 'cover';
            imEl.style.backgroundPosition = 'center';
        }

        var payPref = '';
        GK.bindPaymentMethods(document.getElementById('gk-pm-methods'), function (pref) {
            payPref = pref;
        });

        payBtn.className = 'btn-primary btn-lg btn-full ' + (isKos ? 'bg-kos' : 'bg-ruko');
        payBtn.disabled = false;
        payBtn.textContent = 'Bayar Sekarang';
        var activePaymentId = null;
        var paySettings = (setRes.ok && setRes.data && setRes.data.dictionary) ? setRes.data.dictionary : {};

        var gwBadge = document.getElementById('gk-pm-gw-badge');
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
            if (isOrderClosed) return;
            if (!pendingBill) {
                GK.toast('Tagihan tidak ditemukan.', 'error');
                return;
            }
            payBtn.disabled = true;
            payBtn.textContent = 'Membuat Transaksi...';

            var payBody = payPref
                ? { bill_id: pendingBill.id, payment_preference: payPref }
                : { bill_id: pendingBill.id };

            var pRes = await GK.api('/payments', {
                method: 'POST',
                body: payBody
            });

            if (pRes.status === 409) {
                GK.toast(GK.firstError(pRes), 'info');
                lockClosedOrder(
                    'Tagihan ini sudah lunas dan order pembayaran telah ditutup.',
                    '/booking/' + encodeURIComponent(r.id) + '/pembayaran/berhasil'
                );
                return;
            }

            payBtn.disabled = false;
            payBtn.textContent = 'Bayar Sekarang';

            if (!pRes.ok || !pRes.data) {
                GK.toast(GK.firstError(pRes), 'error');
                return;
            }

            var payment = pRes.data;
            activePaymentId = payment.id;

            if (payment.status === 'berhasil' || (payment.bill && payment.bill.status === 'lunas')) {
                lockClosedOrder(
                    'Pembayaran sudah berhasil dan order telah ditutup.',
                    '/booking/' + encodeURIComponent(r.id) + '/pembayaran/berhasil?payment_id=' + encodeURIComponent(payment.id)
                );
                return;
            }

            if (payment.is_simulated || !payment.snap_token) {
                document.getElementById('gk-pm-sim-box').style.display = 'block';
                GK.toast('Mode Simulasi Lokal aktif. Silakan pilih hasil transaksi.', 'info');
                return;
            }

            await GK.openMidtransSnap(payment, {
                clientKey: paySettings.midtrans_client_key,
                snapUrl: paySettings.midtrans_snap_url,
                onSuccess: function () {
                    lockClosedOrder(
                        'Pembayaran berhasil diterima dan order telah ditutup.',
                        '/booking/' + encodeURIComponent(r.id) + '/pembayaran/berhasil?payment_id=' + encodeURIComponent(payment.id)
                    );
                },
                onPending: function () {
                    GK.toast('Pembayaran sedang menunggu penyelesaian.', 'info');
                    window.location.replace('/detail-pembayaran/' + encodeURIComponent(payment.id));
                },
                onError: function () {
                    window.location.replace('/booking/' + encodeURIComponent(r.id) + '/pembayaran/gagal?payment_id=' + encodeURIComponent(payment.id));
                }
            });
        });

        document.querySelectorAll('.gk-sim-btn').forEach(function (sb) {
            sb.addEventListener('click', async function () {
                if (isOrderClosed || !activePaymentId) return;
                var outcome = this.dataset.outcome;
                this.disabled = true;
                var sRes = await GK.api('/payments/' + encodeURIComponent(activePaymentId) + '/simulate', {
                    method: 'POST',
                    body: { outcome: outcome, payment_type: payPref || 'midtrans' }
                });
                this.disabled = false;
                if (sRes.status === 409) {
                    GK.toast(GK.firstError(sRes), 'info');
                    lockClosedOrder(
                        'Tagihan ini sudah lunas dan order pembayaran telah ditutup.',
                        '/booking/' + encodeURIComponent(r.id) + '/pembayaran/berhasil?payment_id=' + encodeURIComponent(activePaymentId)
                    );
                    return;
                }
                if (!sRes.ok) {
                    GK.toast(GK.firstError(sRes), 'error');
                    return;
                }
                if (outcome === 'success') {
                    lockClosedOrder(
                        'Pembayaran berhasil diterima dan order telah ditutup.',
                        '/booking/' + encodeURIComponent(r.id) + '/pembayaran/berhasil?payment_id=' + encodeURIComponent(activePaymentId)
                    );
                } else {
                    window.location.replace('/booking/' + encodeURIComponent(r.id) + '/pembayaran/gagal?payment_id=' + encodeURIComponent(activePaymentId));
                }
            });
        });

        document.getElementById('gk-pm-cancel-btn').addEventListener('click', async function () {
            if (isOrderClosed) return;
            if (!confirm('Batalkan booking ini?')) return;
            var cRes = await GK.api('/rentals/' + encodeURIComponent(r.id) + '/cancel', { method: 'PATCH' });
            if (cRes.ok) {
                GK.toast('Booking dibatalkan.', 'success');
                window.location.replace('/sewaan');
            } else {
                GK.toast(GK.firstError(cRes), 'error');
            }
        });
    });
})();
</script>
@endpush
