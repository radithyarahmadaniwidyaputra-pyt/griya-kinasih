@extends('layouts.app')
@section('title', 'Detail Properti - Griya Kinasih')

@push('styles')
<meta name="turbo-cache-control" content="no-cache">
@endpush

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span><span>Detail</span>
    </div>
    <h1 id="gk-dp-title">Detail Properti</h1>
    <p id="gk-dp-subtitle">Memuat informasi properti...</p>
@endsection

@section('content')
<section data-page="detail-properti" data-property-id="{{ $propertyId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 65px">
    <div id="gk-dp-error" style="display:none;background:#fef2f2;border:1px solid #fecaca;color:#b42318;padding:16px 20px;border-radius:12px;margin-bottom:20px;font-size:14px"></div>

    <div class="detail-layout">
        {{-- Main --}}
        <div class="detail-main">
            <div class="card">
                <div class="detail-img" id="gk-dp-main-img"></div>
                <div id="gk-dp-thumbs" style="display:none;padding:12px 24px 0;gap:10px;flex-wrap:wrap"></div>
                <div class="detail-info">
                    <div id="gk-dp-badge"></div>
                    <div id="gk-dp-name" style="font-size:16px;font-weight:600;line-height:24px;color:#182230;margin-top:12px">-</div>
                    <div id="gk-dp-price" style="font-size:18px;line-height:26px;font-weight:700;margin-top:4px" class="card-price kos">-</div>
                    <div style="font-size:14px;line-height:22px;color:#182230;margin-top:16px;font-weight:600">Fasilitas</div>
                    <div class="card-facilities" id="gk-dp-facilities" style="margin-top:9px;font-size:12px;flex-wrap:wrap"></div>
                    <div style="font-size:14px;line-height:22px;color:#182230;margin-top:26px;font-weight:600">Tentang Properti</div>
                    <p id="gk-dp-desc" style="font-size:14px;line-height:21px;color:#475467;white-space:pre-line">-</p>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="detail-sidebar">
            <div class="detail-card" id="gk-dp-cta-card">
                <div style="font-size:14px;color:#667085">Memuat ketersediaan...</div>
            </div>
            <div class="detail-card">
                <div style="font-size:14px;line-height:22px;color:#182230;margin-bottom:8px;font-weight:600">Detail</div>
                <div class="detail-row"><span>Tipe</span><strong id="gk-dp-type">-</strong></div>
                <div class="detail-row"><span>Lokasi</span><strong id="gk-dp-address" style="text-align:right">-</strong></div>
                <div class="detail-row"><span>Unit Tersedia</span><strong id="gk-dp-units">-</strong></div>
                <div class="detail-row" style="border-bottom:none"><span>Durasi</span><strong id="gk-dp-duration">-</strong></div>
            </div>
        </div>
    </div>

    {{-- Review Section --}}
    <div id="gk-dp-reviews-section">
        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-top:66px">
            <div>
                <div class="section-label">REVIEW</div>
                <h2 style="margin-top:4px;font-size:clamp(26px,3vw,32px);line-height:42px;font-weight:400;color:#182230">Ulasan Pengguna</h2>
                <div id="gk-dp-avg-rating" style="display:none;margin-top:4px;font-size:14px;color:#475467;font-weight:600"></div>
            </div>
            <a href="{{ route('review', $propertyId ?? $slug) }}" class="btn-outline btn-lg" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;width:140px;margin-bottom:-2px">Lihat Semua</a>
        </div>
        <div id="gk-dp-reviews" style="display:flex;flex-direction:column;gap:12px;margin-top:20px">
            <div class="review-card"><div class="review-text">Memuat ulasan...</div></div>
        </div>
    </div>
</section>

{{-- Modal Login Diperlukan --}}
<div id="login-modal" class="modal-overlay" style="display:none">
    <div class="modal-card">
        <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
            <div style="width:54px;height:54px;border-radius:50%;background:#e8f8f0;display:flex;align-items:center;justify-content:center;color:#1f653e">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
            </div>
            <div style="font-size:18px;line-height:26px;font-weight:600;color:#182230;margin-top:16px">Login Terlebih Dahulu</div>
            <p style="font-size:13px;line-height:20px;color:#475467;margin-top:8px">Silakan login ke akun Anda terlebih dahulu sebelum melanjutkan proses sewa atau waiting list.</p>
            <div style="display:flex;gap:12px;margin-top:22px;width:100%">
                <button type="button" id="gk-login-modal-close" class="btn-outline btn-lg" style="flex:1;justify-content:center">Batal</button>
                <a href="{{ route('login', ['redirect' => request()->fullUrl()]) }}" class="btn-primary btn-lg" style="flex:1;text-decoration:none;justify-content:center">Login</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('[data-page="detail-properti"]', async function (root) {
        var propId = root.dataset.propertyId;
        var modal = document.getElementById('login-modal');
        var closeBtn = document.getElementById('gk-login-modal-close');

        function openLoginModal() {
            if (modal) { modal.style.display = 'flex'; document.body.style.overflow = 'hidden'; }
        }
        function closeLoginModal() {
            if (modal) { modal.style.display = 'none'; document.body.style.overflow = ''; }
        }
        if (closeBtn) closeBtn.addEventListener('click', closeLoginModal);
        if (modal) modal.addEventListener('click', function (e) { if (e.target === modal) closeLoginModal(); });

        var [propRes, revRes] = await Promise.all([
            GK.api('/properties/' + encodeURIComponent(propId), { clearOn401: false }),
            GK.api('/properties/' + encodeURIComponent(propId) + '/reviews?per_page=3', { clearOn401: false })
        ]);

        if (!propRes.ok || !propRes.data) {
            document.title = 'Properti Tidak Ditemukan - Griya Kinasih';
            var subEl = document.getElementById('gk-dp-subtitle');
            if (subEl) subEl.textContent = 'Properti tidak ditemukan.';
            var layoutEl = root.querySelector('.detail-layout');
            if (layoutEl) layoutEl.style.display = 'none';
            var revSectionEl = document.getElementById('gk-dp-reviews-section');
            if (revSectionEl) revSectionEl.style.display = 'none';
            var errEl = document.getElementById('gk-dp-error');
            errEl.innerHTML = '<div>Properti tidak ditemukan atau sudah tidak tersedia.</div><div style="margin-top:12px"><a href="/properti" class="btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;height:38px;padding:0 16px">Kembali ke Katalog Properti</a></div>';
            errEl.style.display = 'block';
            return;
        }

        var p = propRes.data;
        var isKos = p.type === 'kos';
        var accent = isKos ? 'kos' : 'ruko';
        var availUnits = p.available_units !== undefined ? Number(p.available_units) : Math.max(0, Number(p.unit || 0) - Number(p.occupied_unit || 0));
        var isAvailable = p.status === 'tersedia' && availUnits > 0;
        var durLabel = p.duration === 'tahunan' ? '/ tahun' : '/ bulan';

        document.title = p.name + ' - Griya Kinasih';
        document.getElementById('gk-dp-title').textContent = p.name;
        document.getElementById('gk-dp-subtitle').textContent = (isKos ? 'Kos' : 'Ruko') + ' · ' + (p.address || '-');
        document.getElementById('gk-dp-name').textContent = p.name;
        var priceEl = document.getElementById('gk-dp-price');
        priceEl.textContent = GK.rupiah(p.price) + ' ' + durLabel;
        priceEl.className = 'card-price ' + accent;
        document.getElementById('gk-dp-desc').textContent = p.description || 'Belum ada deskripsi tambahan.';
        document.getElementById('gk-dp-type').textContent = isKos ? 'Kos' : 'Ruko';
        document.getElementById('gk-dp-address').textContent = p.address || '-';
        document.getElementById('gk-dp-units').textContent = availUnits + ' dari ' + (p.unit || 0) + ' unit';
        document.getElementById('gk-dp-duration').textContent = p.duration === 'tahunan' ? 'Tahunan' : 'Bulanan';

        // Images
        var mainImg = document.getElementById('gk-dp-main-img');
        var thumbs = document.getElementById('gk-dp-thumbs');
        if (Array.isArray(p.images) && p.images.length) {
            var firstUrl = p.images[0].image_url || GK.storageUrl(p.images[0].image_path);
            mainImg.style.backgroundImage = 'url("' + firstUrl + '")';
            mainImg.style.backgroundSize = 'cover';
            mainImg.style.backgroundPosition = 'center';
            if (p.images.length > 1) {
                thumbs.style.display = 'flex';
                thumbs.innerHTML = p.images.map(function (img, idx) {
                    var u = img.image_url || GK.storageUrl(img.image_path);
                    return '<button type="button" data-img="' + GK.esc(u) + '" style="width:72px;height:54px;border-radius:8px;border:2px solid ' + (idx === 0 ? '#1f653e' : '#eceef2') + ';background-image:url(\'' + GK.esc(u) + '\');background-size:cover;background-position:center;cursor:pointer"></button>';
                }).join('');
                thumbs.querySelectorAll('button').forEach(function (b) {
                    b.addEventListener('click', function () {
                        mainImg.style.backgroundImage = 'url("' + b.dataset.img + '")';
                        thumbs.querySelectorAll('button').forEach(function (x) { x.style.borderColor = '#eceef2'; });
                        b.style.borderColor = '#1f653e';
                    });
                });
            }
        }

        // Badge
        document.getElementById('gk-dp-badge').innerHTML = isAvailable
            ? '<span class="badge badge-lg badge-available">Tersedia (' + availUnits + ' unit)</span>'
            : '<span class="badge badge-lg badge-unavailable">' + (p.status === 'perlu_pemeriksaan' ? 'Perlu Pemeriksaan' : 'Belum tersedia') + '</span>';

        // Facilities
        var facEl = document.getElementById('gk-dp-facilities');
        if (Array.isArray(p.facilities) && p.facilities.length) {
            facEl.innerHTML = p.facilities.map(function (f) {
                return '<span style="background:#f3fbf6;border:1px solid #d0e8d9;padding:4px 10px;border-radius:999px;color:#1f653e">' + GK.esc(f.name) + '</span>';
            }).join('');
        } else {
            facEl.innerHTML = '<span style="color:#667085">Belum ada data fasilitas.</span>';
        }

        // CTA
        var ctaCard = document.getElementById('gk-dp-cta-card');
        if (isAvailable) {
            ctaCard.innerHTML = '<div style="font-size:14px;line-height:22px;color:#182230;font-weight:600">Properti tersedia</div>' +
                '<p style="margin-top:8px;font-size:12px;line-height:18px;color:#475467">Tersisa ' + availUnits + ' unit kosong. Kamu dapat melanjutkan proses sewa.</p>' +
                '<button type="button" id="gk-btn-sewa" class="card-btn ' + accent + ' btn-full" style="display:flex;align-items:center;justify-content:center;margin-top:12px;cursor:pointer">Sewa Sekarang</button>';
            document.getElementById('gk-btn-sewa').addEventListener('click', function () {
                if (!GK.getToken()) { openLoginModal(); return; }
                window.location.href = '/booking/' + encodeURIComponent(p.id);
            });
        } else if (p.status === 'perlu_pemeriksaan') {
            ctaCard.innerHTML = '<div style="font-size:14px;line-height:22px;color:#182230;font-weight:600">Sedang Pemeriksaan</div>' +
                '<p style="margin-top:8px;font-size:12px;line-height:18px;color:#475467">Unit sedang dalam inspeksi atau pemeliharaan oleh pengelola.</p>';
        } else {
            ctaCard.innerHTML = '<div style="font-size:14px;line-height:22px;color:#182230;font-weight:600">Properti belum tersedia</div>' +
                '<p style="margin-top:8px;font-size:12px;line-height:18px;color:#475467">Semua unit sedang terisi. Daftar waiting list untuk mendapat pemberitahuan saat unit tersedia.</p>' +
                '<button type="button" id="gk-btn-wl" class="card-btn ' + accent + ' btn-full" style="display:flex;align-items:center;justify-content:center;margin-top:12px;cursor:pointer">Masuk Waiting List</button>';
            document.getElementById('gk-btn-wl').addEventListener('click', function () {
                if (!GK.getToken()) { openLoginModal(); return; }
                GK.joinWaitingList(p.id, p.name);
            });
        }

        // Reviews
        var avgRatingEl = document.getElementById('gk-dp-avg-rating');
        if (avgRatingEl && Number(p.reviews_count || 0) > 0) {
            avgRatingEl.textContent = '★ ' + Number(p.average_rating || 0).toFixed(1) + ' (' + p.reviews_count + ' ulasan)';
            avgRatingEl.style.display = 'block';
        }
        var revWrap = document.getElementById('gk-dp-reviews');
        var reviews = (revRes.ok && revRes.data && revRes.data.data) ? revRes.data.data : [];
        if (!reviews.length) {
            revWrap.innerHTML = '<div class="review-card"><div class="review-text" style="color:#667085">Belum ada ulasan untuk properti ini.</div></div>';
        } else {
            revWrap.innerHTML = reviews.map(function (r) {
                var stars = '★'.repeat(r.rating) + '☆'.repeat(Math.max(0, 5 - r.rating));
                return '<div class="review-card">' +
                    '<div class="review-stars">' + stars + '</div>' +
                    '<div class="review-name">' + GK.esc((r.user && r.user.name) ? r.user.name : 'Penyewa Griya Kinasih') + '</div>' +
                    '<div class="review-text">' + GK.esc(r.comment || '-') + '</div>' +
                '</div>';
            }).join('');
        }
    });
})();
</script>
@endpush
