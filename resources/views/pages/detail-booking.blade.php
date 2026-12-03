@extends('layouts.app')
@section('title', 'Detail Booking - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Detail Booking</span>
    </div>
    <h1>Detail Booking</h1>
    <p>Informasi lengkap mengenai booking dan riwayat tagihan Anda.</p>
@endsection

@section('content')
<section id="gk-page-detail-booking" data-rental-id="{{ $id }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <a href="{{ route('sewaan') }}" class="btn-soft" style="text-decoration:none;display:inline-flex;align-items:center">&larr; Kembali</a>
        <span id="gk-db-updated" style="font-size:11px;color:#475467">-</span>
        <span id="gk-db-badge" class="badge badge-lg">-</span>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start;margin-top:25px">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Informasi Booking</div>
                <div style="margin-top:12px">
                    <div class="detail-row"><span>ID Booking</span><strong id="gk-db-id">{{ $id }}</strong></div>
                    <div class="detail-row"><span>Status Booking</span><strong id="gk-db-status">-</strong></div>
                    <div class="detail-row"><span>Tanggal booking</span><strong id="gk-db-created">-</strong></div>
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong id="gk-db-start">-</strong></div>
                    <div class="detail-row"><span>Tanggal selesai sewa</span><strong id="gk-db-end">-</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong id="gk-db-dur">-</strong></div>
                    <div class="detail-row"><span>Harga per periode</span><strong id="gk-db-price">-</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Nama penyewa</span><strong id="gk-db-user">-</strong></div>
                </div>
                <div id="gk-db-notice" class="info-box info-box-green" style="margin-top:16px;display:none"></div>
                <div id="gk-db-actions" style="display:flex;gap:10px;flex-wrap:wrap;margin-top:16px"></div>
            </div>

            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230;margin-bottom:12px">Daftar Tagihan Sewa</div>
                <div id="gk-db-bills" style="display:flex;flex-direction:column;gap:10px">
                    <div style="color:#667085;font-size:13px">Memuat tagihan...</div>
                </div>
            </div>

            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230;margin-bottom:14px">Status Sewaan</div>
                <div id="gk-db-stepper" style="display:flex;gap:12px;flex-wrap:wrap"></div>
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
    GK.onPage('#gk-page-detail-booking', async function (page) {
        var rentalId = page.dataset.rentalId;
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }

        async function loadDetail() {
            var res = await GK.api('/rentals/' + encodeURIComponent(rentalId));
            if (!res.ok || !res.data) {
                GK.toast(GK.firstError(res), 'error');
                window.location.href = '/sewaan';
                return;
            }
            var r = res.data;
            var p = r.property || {};
            var u = r.user || {};
            var isKos = p.type === 'kos';
            var isAnnual = p.duration === 'tahunan';
            var meta = GK.rentalStatusMeta(r.status);
            var bills = r.bills || [];

            if (!isKos) page.classList.add('ruko-page');

            var badge = document.getElementById('gk-db-badge');
            badge.textContent = meta.label;
            badge.style.background = meta.bg;
            badge.style.color = meta.color;

            document.getElementById('gk-db-updated').textContent = 'Diperbarui ' + GK.dateTime(r.updated_at);
            document.getElementById('gk-db-id').textContent = r.id;
            document.getElementById('gk-db-status').textContent = meta.label;
            document.getElementById('gk-db-created').textContent = GK.date(r.created_at);
            document.getElementById('gk-db-start').textContent = GK.date(r.start_date);
            document.getElementById('gk-db-end').textContent = GK.date(r.end_date);
            document.getElementById('gk-db-dur').textContent = (r.duration_count || 1) + (isAnnual ? ' Tahun' : ' Bulan');
            document.getElementById('gk-db-price').textContent = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
            document.getElementById('gk-db-user').textContent = u.name || '-';

            // Notice box
            var notice = document.getElementById('gk-db-notice');
            if (r.status === 'dihentikan') {
                notice.style.display = 'block';
                notice.className = 'info-box info-box-red';
                notice.innerHTML = '<h4>Sewaan Dihentikan</h4><p>' + GK.esc(r.termination_reason || 'Dihentikan oleh pengelola.') + '</p>';
            } else if (r.status === 'pembayaran') {
                notice.style.display = 'block';
                notice.className = 'info-box info-box-green';
                notice.innerHTML = '<h4>Menunggu Pembayaran Pertama</h4><p>Selesaikan pembayaran tagihan pertama dalam 24 jam agar unit tidak dilepas kembali.</p>';
            } else if (r.status === 'aktif' || r.status === 'menunggu') {
                notice.style.display = 'block';
                notice.className = 'info-box info-box-green';
                notice.innerHTML = '<h4>Informasi Kunci &amp; Kontrak</h4><p>Pembayaran awal telah diterima. Hubungi pengelola untuk koordinasi serah terima kunci.</p>';
            }

            // Actions
            var actEl = document.getElementById('gk-db-actions');
            var actHtml = '';
            if (r.status === 'pembayaran') {
                actHtml += '<a href="/booking/' + encodeURIComponent(r.id) + '/pembayaran" class="btn-primary" style="text-decoration:none;height:40px;padding:0 18px">Bayar Sekarang</a>';
                actHtml += '<button type="button" id="gk-db-cancel" class="btn-outline" style="height:40px;padding:0 16px;color:#b42318;border-color:#fecaca">Batalkan Booking</button>';
            } else if (r.status === 'aktif') {
                actHtml += '<button type="button" id="gk-db-next-bill" class="btn-primary" style="height:40px;padding:0 18px">Terbitkan Tagihan Berikutnya</button>';
                if (p.id) actHtml += '<a href="/properti/' + encodeURIComponent(p.id) + '/review" class="btn-outline" style="text-decoration:none;height:40px;padding:0 16px;display:inline-flex;align-items:center">Tulis Review</a>';
            } else if (r.status === 'selesai' && p.id) {
                actHtml += '<a href="/properti/' + encodeURIComponent(p.id) + '/review" class="btn-primary" style="text-decoration:none;height:40px;padding:0 18px">Tulis Review</a>';
                actHtml += '<a href="/booking/' + encodeURIComponent(p.id) + '" class="btn-outline" style="text-decoration:none;height:40px;padding:0 16px;display:inline-flex;align-items:center">Booking Lagi</a>';
            } else if ((r.status === 'batal' || r.status === 'dihentikan') && p.id) {
                actHtml += '<a href="/booking/' + encodeURIComponent(p.id) + '" class="btn-primary" style="text-decoration:none;height:40px;padding:0 18px">Booking Lagi</a>';
            }
            actEl.innerHTML = actHtml;

            var cBtn = document.getElementById('gk-db-cancel');
            if (cBtn) {
                cBtn.addEventListener('click', async function () {
                    if (!confirm('Batalkan booking ini?')) return;
                    var cr = await GK.api('/rentals/' + encodeURIComponent(r.id) + '/cancel', { method: 'PATCH' });
                    if (cr.ok) { GK.toast('Booking dibatalkan.', 'success'); loadDetail(); }
                    else GK.toast(GK.firstError(cr), 'error');
                });
            }
            var nBtn = document.getElementById('gk-db-next-bill');
            if (nBtn) {
                nBtn.addEventListener('click', async function () {
                    nBtn.disabled = true;
                    var nr = await GK.api('/rentals/' + encodeURIComponent(r.id) + '/generate-next-bill', { method: 'POST' });
                    nBtn.disabled = false;
                    if (nr.ok && nr.data) {
                        GK.toast('Tagihan tersedia.', 'success');
                        window.location.href = '/tagihan/' + encodeURIComponent(nr.data.id);
                    } else {
                        GK.toast(GK.firstError(nr), 'error');
                    }
                });
            }

            // Bills list
            var billsEl = document.getElementById('gk-db-bills');
            if (!bills.length) {
                billsEl.innerHTML = '<div style="color:#667085;font-size:13px">Belum ada tagihan tercatat.</div>';
            } else {
                billsEl.innerHTML = bills.map(function (b) {
                    var bm = GK.billStatusMeta(b.status);
                    var payBtn = (b.status === 'menunggu' || b.status === 'terlambat')
                        ? '<a href="/tagihan/' + encodeURIComponent(b.id) + '/bayar" class="btn-primary" style="height:34px;padding:0 12px;font-size:12px;text-decoration:none">Bayar</a>'
                        : '';
                    return '<div style="border:1px solid #eceef2;border-radius:10px;padding:12px 14px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">' +
                        '<div>' +
                            '<div style="font-size:13px;font-weight:600;color:#182230">' + GK.esc(b.id) + '</div>' +
                            '<div style="font-size:12px;color:#475467;margin-top:2px">' + GK.esc(GK.shortDate(b.period_start)) + ' - ' + GK.esc(GK.shortDate(b.period_end)) + ' · Jatuh tempo: ' + GK.esc(GK.shortDate(b.due_date)) + '</div>' +
                        '</div>' +
                        '<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap">' +
                            '<strong style="font-size:14px;color:#182230">' + GK.esc(GK.rupiah(b.amount)) + '</strong>' +
                            '<span class="badge" style="background:' + bm.bg + ';color:' + bm.color + '">' + GK.esc(bm.label) + '</span>' +
                            '<a href="/tagihan/' + encodeURIComponent(b.id) + '" class="btn-outline" style="height:34px;padding:0 12px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center">Detail</a>' +
                            payBtn +
                        '</div>' +
                    '</div>';
                }).join('');
            }

            // Stepper
            var steps = [
                { key: 'pembayaran', label: 'Menunggu Pembayaran' },
                { key: 'menunggu', label: 'Akan Aktif' },
                { key: 'aktif', label: 'Aktif' },
                { key: 'selesai', label: 'Selesai' }
            ];
            var order = { pembayaran: 0, menunggu: 1, aktif: 2, selesai: 3 };
            var curIdx = order[r.status] !== undefined ? order[r.status] : -1;
            var stepEl = document.getElementById('gk-db-stepper');
            if (curIdx === -1) {
                stepEl.innerHTML = '<div style="padding:10px 14px;border-radius:8px;background:#fee4e2;color:#b42318;font-size:13px;font-weight:600">Kontrak berstatus: ' + GK.esc(meta.label) + '</div>';
            } else {
                stepEl.innerHTML = steps.map(function (st, idx) {
                    var done = idx <= curIdx;
                    return '<div style="flex:1 1 120px;padding:10px 12px;border-radius:8px;border:1px solid ' + (done ? '#1f653e' : '#eceef2') + ';background:' + (done ? '#f3fbf6' : '#fff') + '">' +
                        '<div style="font-size:11px;color:#667085">Tahap ' + (idx + 1) + '</div>' +
                        '<div style="font-size:12px;font-weight:600;color:' + (done ? '#1f653e' : '#98a2b3') + ';margin-top:2px">' + st.label + '</div>' +
                    '</div>';
                }).join('');
            }

            // Sidebar
            document.getElementById('gk-bs-name').textContent = p.name || '-';
            document.getElementById('gk-bs-loc').textContent = (isKos ? 'Kos' : 'Ruko') + ' · ' + (p.address || 'Griya Kinasih');
            document.getElementById('gk-bs-price').textContent = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
            document.getElementById('gk-bs-unit-price').textContent = GK.rupiah(p.price);
            document.getElementById('gk-bs-dur').textContent = (r.duration_count || 1) + (isAnnual ? ' Tahun' : ' Bulan');
            document.getElementById('gk-bs-first-bill').textContent = GK.rupiah(p.price);
            document.getElementById('gk-bs-total').textContent = GK.rupiah(Number(p.price) * Number(r.duration_count || 1));
            if (p.images && p.images.length) {
                var imgBox = document.getElementById('gk-bs-img');
                imgBox.style.backgroundImage = 'url("' + (p.images[0].image_url || GK.storageUrl(p.images[0].image_path)) + '")';
                imgBox.style.backgroundSize = 'cover';
                imgBox.style.backgroundPosition = 'center';
            }
        }

        loadDetail();
    });
})();
</script>
@endpush
