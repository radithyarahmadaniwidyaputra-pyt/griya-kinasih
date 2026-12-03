@extends('layouts.app')
@section('title', 'Sewaan Saya - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <span>Sewaan Saya</span>
    </div>
    <h1>Sewaan Saya</h1>
    <p>Informasi booking, sewaan yang akan aktif, dan riwayat sewa Anda.</p>
@endsection

@section('content')
<section id="gk-page-sewaan" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px;min-height:610px">
    <div class="profile-layout">
        @include('partials.profile-sidebar', ['active' => 'sewaan'])

        <div class="profile-content">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <div id="gk-sw-count" style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Semua Booking (0)</div>
                <div id="gk-sw-updated" style="font-size:11px;line-height:16px;color:#667085">-</div>
            </div>
            <div id="gk-sw-tabs" style="display:flex;gap:8px;flex-wrap:wrap;margin-top:15px">
                <button type="button" class="filter-tab active" data-tab="semua" style="height:36px;font-size:11px">Semua (0)</button>
                <button type="button" class="filter-tab" data-tab="menunggu" style="height:36px;font-size:11px">Menunggu Pembayaran (0)</button>
                <button type="button" class="filter-tab" data-tab="akan-aktif" style="height:36px;font-size:11px">Akan Aktif (0)</button>
                <button type="button" class="filter-tab" data-tab="aktif" style="height:36px;font-size:11px">Aktif (0)</button>
                <button type="button" class="filter-tab" data-tab="selesai" style="height:36px;font-size:11px">Selesai (0)</button>
                <button type="button" class="filter-tab" data-tab="kadaluarsa" style="height:36px;font-size:11px">Batal / Dihentikan (0)</button>
            </div>

            <div id="gk-sw-list" style="display:flex;flex-direction:column;gap:19px;margin-top:19px">
                <div style="background:#fff;border:1px solid #eceef2;border-radius:12px;padding:36px;text-align:center;color:#667085;font-size:14px">Memuat data sewaan...</div>
            </div>
        </div>
    </div>
</section>

{{-- Modal Beri Rating & Review --}}
<div id="gk-sw-review-modal" class="modal-overlay" style="display:none">
    <div class="modal-card" style="max-width:480px">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px">
            <h2 style="margin:0;font-size:18px;font-weight:600;color:#182230">Beri Rating &amp; Review</h2>
            <button type="button" id="gk-sw-rev-close" style="border:none;background:none;font-size:22px;line-height:1;color:#667085;cursor:pointer">&times;</button>
        </div>
        <p id="gk-sw-rev-prop" style="font-size:13px;color:#475467;margin:0 0 14px">-</p>
        <form id="gk-sw-rev-form" novalidate style="display:flex;flex-direction:column;gap:14px">
            <div>
                <div style="font-size:12px;font-weight:600;color:#344054;margin-bottom:6px">Pilih Rating Bintang</div>
                <div id="gk-sw-rev-stars" style="display:flex;gap:8px;align-items:center">
                    @for($star = 1; $star <= 5; $star++)
                        <button type="button" data-star="{{ $star }}" aria-label="{{ $star }} Bintang" style="width:40px;height:40px;border-radius:8px;border:1px solid #d0d5dd;background:#fff;color:#d0d5dd;font-size:22px;line-height:1;cursor:pointer">★</button>
                    @endfor
                </div>
            </div>
            <div>
                <label for="gk-sw-rev-comment" style="display:block;font-size:12px;font-weight:600;color:#344054;margin-bottom:6px">Ulasan Anda</label>
                <textarea id="gk-sw-rev-comment" class="form-input" rows="4" placeholder="Bagikan pengalaman Anda selama menyewa properti ini..." style="height:auto;padding:10px 12px"></textarea>
            </div>
            <div id="gk-sw-rev-error" role="alert" style="display:none;font-size:12px;color:#b42318;font-weight:500"></div>
            <div style="display:flex;gap:10px;justify-content:flex-end">
                <button type="button" id="gk-sw-rev-cancel" class="btn-outline" style="height:40px;padding:0 16px">Batal</button>
                <button type="submit" id="gk-sw-rev-submit" class="btn-primary" style="height:40px;padding:0 18px">Kirim</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-sewaan', function () {
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=/sewaan';
            return;
        }

        var allRentals = [];
        var currentTab = 'semua';
        var listEl = document.getElementById('gk-sw-list');

        var revModal = document.getElementById('gk-sw-review-modal');
        var revPropEl = document.getElementById('gk-sw-rev-prop');
        var revCommentEl = document.getElementById('gk-sw-rev-comment');
        var revErrorEl = document.getElementById('gk-sw-rev-error');
        var revSubmitBtn = document.getElementById('gk-sw-rev-submit');
        var activeReviewPropId = null;
        var selectedStars = 0;

        function paintStars(count) {
            document.querySelectorAll('#gk-sw-rev-stars [data-star]').forEach(function (btn) {
                var val = Number(btn.dataset.star);
                var filled = val <= count;
                btn.style.color = filled ? '#f59e0b' : '#d0d5dd';
                btn.style.borderColor = filled ? '#f59e0b' : '#d0d5dd';
                btn.style.background = filled ? '#fffbeb' : '#fff';
            });
        }

        function openReviewModal(propId, propName) {
            activeReviewPropId = propId;
            selectedStars = 0;
            paintStars(0);
            if (revPropEl) revPropEl.textContent = propName || 'Properti Griya Kinasih';
            if (revCommentEl) revCommentEl.value = '';
            if (revErrorEl) { revErrorEl.style.display = 'none'; revErrorEl.textContent = ''; }
            if (revModal) { revModal.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
        }

        function closeReviewModal() {
            if (revModal) { revModal.style.display = 'none'; document.body.style.overflow = ''; }
            activeReviewPropId = null;
        }

        document.querySelectorAll('#gk-sw-rev-stars [data-star]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                selectedStars = Number(btn.dataset.star);
                paintStars(selectedStars);
                if (revErrorEl) revErrorEl.style.display = 'none';
            });
        });

        var revCloseBtn = document.getElementById('gk-sw-rev-close');
        var revCancelBtn = document.getElementById('gk-sw-rev-cancel');
        if (revCloseBtn) revCloseBtn.addEventListener('click', closeReviewModal);
        if (revCancelBtn) revCancelBtn.addEventListener('click', closeReviewModal);
        if (revModal) revModal.addEventListener('click', function (e) { if (e.target === revModal) closeReviewModal(); });

        document.getElementById('gk-sw-rev-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            var comment = revCommentEl ? revCommentEl.value.trim() : '';
            if (!selectedStars || selectedStars < 1 || !comment) {
                if (revErrorEl) {
                    revErrorEl.textContent = 'Rating bintang (1-5) dan ulasan teks wajib diisi.';
                    revErrorEl.style.display = 'block';
                }
                GK.toast('Rating bintang dan ulasan wajib diisi.', 'error');
                return;
            }
            if (revErrorEl) revErrorEl.style.display = 'none';
            revSubmitBtn.disabled = true;
            revSubmitBtn.textContent = 'Mengirim...';
            var res = await GK.api('/property-reviews', {
                method: 'POST',
                body: { property_id: activeReviewPropId, rating: selectedStars, comment: comment }
            });
            revSubmitBtn.disabled = false;
            revSubmitBtn.textContent = 'Kirim';
            if (res.ok) {
                GK.toast('Rating dan review berhasil dikirim!', 'success');
                closeReviewModal();
                loadRentals();
            } else {
                var errMsg = GK.firstError(res);
                if (revErrorEl) { revErrorEl.textContent = errMsg; revErrorEl.style.display = 'block'; }
                GK.toast(errMsg, 'error');
            }
        });

        function tabCounts(items) {
            var counts = { semua: items.length, menunggu: 0, 'akan-aktif': 0, aktif: 0, selesai: 0, kadaluarsa: 0 };
            items.forEach(function (r) {
                var t = GK.rentalStatusMeta(r.status).tab;
                if (counts[t] !== undefined) counts[t]++;
            });
            return counts;
        }

        function updateTabLabels(counts) {
            var labels = {
                semua: 'Semua',
                menunggu: 'Menunggu Pembayaran',
                'akan-aktif': 'Akan Aktif',
                aktif: 'Aktif',
                selesai: 'Selesai',
                kadaluarsa: 'Batal / Dihentikan'
            };
            document.querySelectorAll('#gk-sw-tabs .filter-tab').forEach(function (btn) {
                var k = btn.dataset.tab;
                btn.textContent = labels[k] + ' (' + (counts[k] || 0) + ')';
            });
            document.getElementById('gk-sw-count').textContent = 'Semua Booking (' + counts.semua + ')';
            document.getElementById('gk-sw-updated').textContent = 'Diperbarui ' + GK.dateTime(new Date().toISOString());
        }

        function findPaidPaymentId(bills) {
            for (var i = 0; i < bills.length; i++) {
                var pays = Array.isArray(bills[i].payments) ? bills[i].payments : [];
                var paid = pays.find(function (py) { return py.status === 'berhasil'; });
                if (paid) return paid.id;
            }
            return null;
        }

        function renderList() {
            var filtered = allRentals.filter(function (r) {
                if (currentTab === 'semua') return true;
                return GK.rentalStatusMeta(r.status).tab === currentTab;
            });

            if (!filtered.length) {
                listEl.innerHTML = '<div style="background:#fff;border:1px solid #eceef2;border-radius:12px;padding:40px 24px;text-align:center;color:#667085;font-size:14px">Belum ada sewaan pada kategori ini. <a href="/properti" style="color:#1f653e;font-weight:600;text-decoration:none">Lihat Properti</a></div>';
                return;
            }

            listEl.innerHTML = filtered.map(function (r) {
                var p = r.property || {};
                var meta = GK.rentalStatusMeta(r.status);
                var isKos = p.type === 'kos';
                var isAnnual = p.duration === 'tahunan';
                var durText = (r.duration_count || 1) + (isAnnual ? ' tahun' : ' bulan');
                var imgUrl = (p.images && p.images.length) ? (p.images[0].image_url || GK.storageUrl(p.images[0].image_path)) : '';
                var imgStyle = imgUrl ? 'background-image:url(\'' + GK.esc(imgUrl) + '\');background-size:cover;background-position:center;' : '';
                var bills = Array.isArray(r.bills) ? r.bills : [];
                var activeBill = bills.find(function (b) { return b.status === 'menunggu' || b.status === 'terlambat'; }) || bills[0];
                var paidPaymentId = findPaidPaymentId(bills);

                var keyInfoBox = '';
                if (r.status === 'aktif' || r.status === 'menunggu') {
                    keyInfoBox = '<div style="margin-top:10px;padding:10px 12px;border-radius:8px;background:#f3fbf6;border:1px solid #cdeed9;font-size:12px;color:#1f653e">' +
                        '<strong>Info Pengambilan Kunci:</strong> Pembayaran awal telah diterima. Hubungi pengelola melalui halaman <a href="/kontak" style="color:#1f653e;font-weight:600;text-decoration:underline">Kontak</a> untuk koordinasi serah terima kunci.' +
                    '</div>';
                }

                var billBox = '';
                if (activeBill) {
                    var bMeta = GK.billStatusMeta(activeBill.status);
                    var billBtns = '<a href="/tagihan/' + encodeURIComponent(activeBill.id) + '" class="btn-outline" style="height:34px;padding:0 12px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center">Lihat Tagihan</a>';
                    if (activeBill.status === 'menunggu' || activeBill.status === 'terlambat') {
                        billBtns += '<a href="/tagihan/' + encodeURIComponent(activeBill.id) + '/bayar" class="btn-primary" style="height:34px;padding:0 12px;font-size:12px;text-decoration:none;display:inline-flex;align-items:center">Bayar Tagihan</a>';
                    }
                    billBox = '<div style="margin-top:12px;padding:12px 14px;border-radius:8px;background:#f9fafb;border:1px solid #eceef2;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">' +
                        '<div>' +
                            '<div style="font-size:11px;color:#667085">Tagihan Periode ' + GK.esc(GK.shortDate(activeBill.period_start)) + ' - ' + GK.esc(GK.shortDate(activeBill.period_end)) + '</div>' +
                            '<div style="font-size:13px;font-weight:700;color:#182230;margin-top:2px">' + GK.esc(GK.rupiah(activeBill.amount)) + ' · <span style="color:' + bMeta.color + '">' + GK.esc(bMeta.label) + '</span></div>' +
                        '</div>' +
                        '<div style="display:flex;gap:8px;flex-wrap:wrap">' + billBtns + '</div>' +
                    '</div>';
                }

                var actions = '<a href="/detail-booking/' + encodeURIComponent(r.id) + '" style="height:40px;padding:0 16px;border:1px solid #1f653e;border-radius:6px;background:#fff;color:#1f653e;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Lihat Detail</a>';
                if (paidPaymentId) {
                    actions += '<a href="/pembayaran/' + encodeURIComponent(paidPaymentId) + '/invoice" target="_blank" class="btn-outline" style="height:40px;padding:0 14px;font-size:13px;text-decoration:none;display:inline-flex;align-items:center">Cetak Bukti</a>';
                }
                if (r.status === 'pembayaran') {
                    actions += '<a href="/booking/' + encodeURIComponent(r.id) + '/pembayaran" class="btn-primary" style="height:40px;padding:0 16px;font-size:13px;text-decoration:none;display:inline-flex;align-items:center">Bayar Sekarang</a>';
                    actions += '<button type="button" data-cancel-id="' + GK.esc(r.id) + '" class="btn-outline" style="height:40px;padding:0 14px;font-size:13px;color:#b42318;border-color:#fecaca">Batalkan</button>';
                } else if (r.status === 'aktif') {
                    if (!activeBill || activeBill.status === 'lunas') {
                        actions += '<button type="button" data-next-bill-id="' + GK.esc(r.id) + '" class="btn-outline" style="height:40px;padding:0 14px;font-size:13px">Tagihan Berikutnya</button>';
                    }
                } else if (r.status === 'selesai') {
                    if (p.id && !r.has_reviewed) {
                        actions += '<button type="button" data-review-prop="' + GK.esc(p.id) + '" data-review-name="' + GK.esc(p.name || 'Properti') + '" class="btn-primary" style="height:40px;padding:0 14px;font-size:13px">Beri Rating &amp; Review</button>';
                    } else if (r.has_reviewed) {
                        actions += '<span class="badge" style="height:40px;padding:0 14px;display:inline-flex;align-items:center;background:#dff5e7;color:#1f653e;font-size:12px">Review Diberikan</span>';
                    }
                }

                return '<div class="booking-card">' +
                    '<div class="booking-card-img" style="' + imgStyle + '"></div>' +
                    '<div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column">' +
                        '<div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">' +
                            '<span class="badge badge-lg" style="background:' + meta.bg + ';color:' + meta.color + '">' + GK.esc(meta.label) + '</span>' +
                            '<span style="font-size:11px;color:#667085">' + GK.esc(r.id) + '</span>' +
                        '</div>' +
                        '<div style="font-size:16px;line-height:24px;font-weight:600;color:#182230;margin-top:6px">' + GK.esc(p.name || 'Properti') + '</div>' +
                        '<div style="font-size:12px;line-height:18px;color:#667085;margin-top:4px">' + GK.esc((isKos ? 'Kos' : 'Ruko') + ' · ' + (p.address || '-')) + '</div>' +
                        '<div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:8px">' +
                            '<div><div style="font-size:11px;color:#667085">Periode kontrak · Durasi</div><div style="font-size:12px;font-weight:700;color:#182230;margin-top:3px">' + GK.esc(GK.shortDate(r.start_date)) + ' - ' + GK.esc(GK.shortDate(r.end_date)) + ' · ' + GK.esc(durText) + '</div></div>' +
                            '<div style="min-width:140px"><div style="font-size:11px;color:#667085">Harga / periode</div><div style="font-size:16px;font-weight:700;color:' + (isKos ? '#1f653e' : '#b64426') + ';margin-top:1px">' + GK.esc(GK.rupiah(p.price)) + '</div></div>' +
                        '</div>' +
                        keyInfoBox +
                        billBox +
                        '<div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:14px">' + actions + '</div>' +
                    '</div>' +
                '</div>';
            }).join('');

            listEl.querySelectorAll('[data-review-prop]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    openReviewModal(btn.dataset.reviewProp, btn.dataset.reviewName);
                });
            });

            listEl.querySelectorAll('[data-cancel-id]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    if (!confirm('Batalkan pemesanan sewa ini?')) return;
                    var res = await GK.api('/rentals/' + encodeURIComponent(btn.dataset.cancelId) + '/cancel', { method: 'PATCH' });
                    if (res.ok) {
                        GK.toast('Pemesanan dibatalkan.', 'success');
                        loadRentals();
                    } else {
                        GK.toast(GK.firstError(res), 'error');
                    }
                });
            });

            listEl.querySelectorAll('[data-next-bill-id]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    btn.disabled = true;
                    var res = await GK.api('/rentals/' + encodeURIComponent(btn.dataset.nextBillId) + '/generate-next-bill', { method: 'POST' });
                    btn.disabled = false;
                    if (res.ok && res.data) {
                        GK.toast('Tagihan periode berikutnya siap dibayar.', 'success');
                        window.location.href = '/tagihan/' + encodeURIComponent(res.data.id);
                    } else {
                        GK.toast(GK.firstError(res), 'error');
                    }
                });
            });
        }

        async function loadRentals() {
            var res = await GK.api('/rentals?per_page=50');
            if (!res.ok) {
                listEl.innerHTML = '<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:24px;color:#b42318;font-size:14px">' + GK.esc(GK.firstError(res)) + '</div>';
                return;
            }
            allRentals = (res.data && res.data.data) ? res.data.data : [];
            updateTabLabels(tabCounts(allRentals));
            renderList();
        }

        document.querySelectorAll('#gk-sw-tabs .filter-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('#gk-sw-tabs .filter-tab').forEach(function (x) { x.classList.remove('active'); });
                btn.classList.add('active');
                currentTab = btn.dataset.tab;
                renderList();
            });
        });

        loadRentals();
    });
})();
</script>
@endpush
