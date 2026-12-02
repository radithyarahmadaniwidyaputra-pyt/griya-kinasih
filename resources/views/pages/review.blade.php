@extends('layouts.app')
@section('title', 'Semua Review - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <a href="{{ route('properti.detail', $propertyId ?? $slug) }}">Detail</a><span>/</span>
        <span>Review</span>
    </div>
    <h1 id="gk-rev-heading">Semua Review</h1>
    <p id="gk-rev-sub">Ulasan pengguna mengenai properti.</p>
@endsection

@section('content')
<section data-page="review" data-property-id="{{ $propertyId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 60px;min-height:608px">
    <div id="gk-rev-notfound" style="display:none;background:#fef2f2;border:1px solid #fecaca;color:#b42318;padding:16px 20px;border-radius:12px;margin-bottom:20px;font-size:14px">
        <div>Properti tidak ditemukan.</div>
        <div style="margin-top:12px"><a href="{{ route('properti') }}" class="btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;height:38px;padding:0 16px">Kembali ke Katalog Properti</a></div>
    </div>

    <div id="gk-rev-main">
        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
            <a href="{{ route('properti.detail', $propertyId ?? $slug) }}" class="btn-soft" style="text-decoration:none;display:inline-flex;align-items:center;height:44px;padding:0 17px">&larr; Kembali ke Properti</a>
            <div class="filter-tabs" id="gk-rev-filter">
                <button type="button" class="filter-tab active" data-rating="">Semua</button>
                <button type="button" class="filter-tab" data-rating="5">5 ★</button>
                <button type="button" class="filter-tab" data-rating="4">4 ★</button>
                <button type="button" class="filter-tab" data-rating="3">3 ★</button>
                <button type="button" class="filter-tab" data-rating="2">2 ★</button>
                <button type="button" class="filter-tab" data-rating="1">1 ★</button>
            </div>
        </div>

        {{-- Form tulis ulasan untuk penyewa yang telah menyelesaikan sewaan --}}
        <div id="gk-rev-form-card" class="detail-card" style="display:none;margin-top:20px;padding:22px">
            <div style="font-size:16px;font-weight:600;color:#182230">Beri Rating &amp; Review</div>
            <p style="font-size:12px;color:#475467;margin-top:4px">Bagikan pengalaman Anda setelah menyelesaikan masa sewa di properti ini.</p>
            <form id="gk-rev-form" novalidate style="margin-top:14px;display:flex;flex-direction:column;gap:12px">
                <div>
                    <div style="font-size:13px;color:#344054;margin-bottom:6px">Rating Bintang:</div>
                    <div id="gk-rev-stars" style="display:flex;gap:8px;align-items:center">
                        @for($star = 1; $star <= 5; $star++)
                            <button type="button" data-star="{{ $star }}" aria-label="{{ $star }} Bintang" style="width:38px;height:38px;border-radius:8px;border:1px solid #d0d5dd;background:#fff;color:#d0d5dd;font-size:20px;line-height:1;cursor:pointer">★</button>
                        @endfor
                    </div>
                </div>
                <textarea id="gk-rev-comment" class="form-input" rows="3" placeholder="Tulis komentar ulasan Anda..." style="height:auto;padding:10px 12px"></textarea>
                <div id="gk-rev-form-err" role="alert" style="display:none;font-size:12px;color:#b42318;font-weight:500"></div>
                <div>
                    <button type="submit" class="btn-primary" style="height:40px;padding:0 18px">Kirim</button>
                </div>
            </form>
        </div>

        <div id="gk-rev-done-banner" style="display:none;margin-top:16px;padding:12px 16px;border-radius:10px;background:#dff5e7;color:#1f653e;font-size:13px;font-weight:600">Review Diberikan - Terima kasih telah mengulas properti ini.</div>

        <div id="gk-rev-list" style="display:flex;flex-direction:column;gap:13px;margin-top:20px">
            <div class="review-card"><div class="review-text">Memuat ulasan...</div></div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('[data-page="review"]', async function (root) {
        var propId = root.dataset.propertyId;
        var listEl = document.getElementById('gk-rev-list');
        var currentRating = '';
        var currentUser = GK.getUser();
        var selectedStars = 0;

        var propRes = await GK.api('/properties/' + encodeURIComponent(propId), { clearOn401: false });
        if (!propRes.ok || !propRes.data) {
            document.getElementById('gk-rev-heading').textContent = 'Properti Tidak Ditemukan';
            document.getElementById('gk-rev-sub').textContent = 'Data properti tidak tersedia.';
            document.getElementById('gk-rev-main').style.display = 'none';
            document.getElementById('gk-rev-notfound').style.display = 'block';
            return;
        }
        document.getElementById('gk-rev-heading').textContent = 'Review ' + propRes.data.name;

        function paintStars(count) {
            document.querySelectorAll('#gk-rev-stars [data-star]').forEach(function (b) {
                var val = Number(b.dataset.star);
                var filled = val <= count;
                b.style.color = filled ? '#f59e0b' : '#d0d5dd';
                b.style.borderColor = filled ? '#f59e0b' : '#d0d5dd';
                b.style.background = filled ? '#fffbeb' : '#fff';
            });
        }

        document.querySelectorAll('#gk-rev-stars [data-star]').forEach(function (b) {
            b.addEventListener('click', function () {
                selectedStars = Number(b.dataset.star);
                paintStars(selectedStars);
                var errEl = document.getElementById('gk-rev-form-err');
                if (errEl) errEl.style.display = 'none';
            });
        });

        async function loadReviews() {
            var q = new URLSearchParams({ per_page: '30' });
            if (currentRating) q.set('rating', currentRating);
            var res = await GK.api('/properties/' + encodeURIComponent(propId) + '/reviews?' + q.toString(), { clearOn401: false });
            var items = (res.ok && res.data && res.data.data) ? res.data.data : [];

            if (!items.length) {
                listEl.innerHTML = '<div class="review-card"><div class="review-text" style="color:#667085">Belum ada ulasan untuk filter ini.</div></div>';
                return;
            }
            listEl.innerHTML = items.map(function (r) {
                var stars = '★'.repeat(r.rating) + '☆'.repeat(Math.max(0, 5 - r.rating));
                var canDel = currentUser && ((r.user && r.user.id === currentUser.id) || currentUser.role === 'admin');
                return '<div class="review-card">' +
                    '<div style="display:flex;justify-content:space-between;align-items:center">' +
                        '<div class="review-stars">' + stars + '</div>' +
                        '<span style="font-size:11px;color:#667085">' + GK.esc(GK.date(r.created_at)) + '</span>' +
                    '</div>' +
                    '<div class="review-name">' + GK.esc((r.user && r.user.name) ? r.user.name : 'Penyewa') + '</div>' +
                    '<div class="review-text">' + GK.esc(r.comment || '-') + '</div>' +
                    (canDel ? '<div style="margin-top:10px"><button type="button" data-del-rev="' + GK.esc(r.id) + '" class="btn-outline" style="height:30px;padding:0 12px;font-size:12px;color:#b42318;border-color:#fecaca">Hapus Ulasan</button></div>' : '') +
                '</div>';
            }).join('');

            listEl.querySelectorAll('[data-del-rev]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    if (!confirm('Hapus ulasan ini?')) return;
                    var delRes = await GK.api('/property-reviews/' + encodeURIComponent(btn.dataset.delRev), { method: 'DELETE' });
                    if (delRes.ok) {
                        GK.toast('Ulasan dihapus.', 'success');
                        loadReviews();
                        checkEligibility();
                    } else {
                        GK.toast(GK.firstError(delRes), 'error');
                    }
                });
            });
        }

        async function checkEligibility() {
            var card = document.getElementById('gk-rev-form-card');
            var doneEl = document.getElementById('gk-rev-done-banner');
            if (!GK.getToken() || !card) return;
            var rRes = await GK.api('/rentals?per_page=50', { clearOn401: false });
            var rentals = (rRes.ok && rRes.data && rRes.data.data) ? rRes.data.data : [];
            var completed = rentals.find(function (rt) {
                return rt.property && rt.property.id === propId && rt.status === 'selesai';
            });
            if (!completed) {
                card.style.display = 'none';
                if (doneEl) doneEl.style.display = 'none';
                return;
            }
            if (completed.has_reviewed) {
                card.style.display = 'none';
                if (doneEl) doneEl.style.display = 'block';
            } else {
                card.style.display = 'block';
                if (doneEl) doneEl.style.display = 'none';
            }
        }

        document.querySelectorAll('#gk-rev-filter .filter-tab').forEach(function (b) {
            b.addEventListener('click', function () {
                document.querySelectorAll('#gk-rev-filter .filter-tab').forEach(function (x) { x.classList.remove('active'); });
                b.classList.add('active');
                currentRating = b.dataset.rating || '';
                loadReviews();
            });
        });

        var form = document.getElementById('gk-rev-form');
        if (form) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                var comment = document.getElementById('gk-rev-comment').value.trim();
                var errEl = document.getElementById('gk-rev-form-err');
                if (!selectedStars || selectedStars < 1 || !comment) {
                    if (errEl) {
                        errEl.textContent = 'Rating bintang (1-5) dan ulasan teks wajib diisi.';
                        errEl.style.display = 'block';
                    }
                    GK.toast('Rating bintang dan ulasan wajib diisi.', 'error');
                    return;
                }
                if (errEl) errEl.style.display = 'none';
                var res = await GK.api('/property-reviews', {
                    method: 'POST',
                    body: { property_id: propId, rating: selectedStars, comment: comment }
                });
                if (res.ok) {
                    GK.toast('Ulasan berhasil dikirim!', 'success');
                    document.getElementById('gk-rev-comment').value = '';
                    selectedStars = 0;
                    paintStars(0);
                    loadReviews();
                    checkEligibility();
                } else {
                    var errMsg = GK.firstError(res);
                    if (errEl) { errEl.textContent = errMsg; errEl.style.display = 'block'; }
                    GK.toast(errMsg, 'error');
                }
            });
        }

        loadReviews();
        checkEligibility();
    });
})();
</script>
@endpush
