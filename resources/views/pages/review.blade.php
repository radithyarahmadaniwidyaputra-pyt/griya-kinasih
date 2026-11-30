@extends('layouts.app')
@section('title', 'Semua Review - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <a href="{{ route('properti.detail', $propertyId ?? $slug) }}">Detail</a><span>/</span>
        <span>Review</span>
    </div>
    <h1 id="gk-rev-heading">Semua Review</h1>
    <p>Ulasan pengguna mengenai properti.</p>
@endsection

@section('content')
<section data-page="review" data-property-id="{{ $propertyId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 60px;min-height:608px">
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

    {{-- Form tulis ulasan untuk penyewa yang sedang/pernah menyewa --}}
    <div id="gk-rev-form-card" class="detail-card" style="display:none;margin-top:20px;padding:22px">
        <div style="font-size:16px;font-weight:600;color:#182230">Tulis Ulasan Anda</div>
        <p style="font-size:12px;color:#475467;margin-top:4px">Bagikan pengalaman Anda menyewa properti ini.</p>
        <form id="gk-rev-form" style="margin-top:14px;display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;gap:8px;align-items:center">
                <span style="font-size:13px;color:#344054">Rating:</span>
                <select id="gk-rev-rating" class="form-input" style="width:160px;height:38px">
                    <option value="5">★★★★★ (5)</option>
                    <option value="4">★★★★☆ (4)</option>
                    <option value="3">★★★☆☆ (3)</option>
                    <option value="2">★★☆☆☆ (2)</option>
                    <option value="1">★☆☆☆☆ (1)</option>
                </select>
            </div>
            <textarea id="gk-rev-comment" class="form-input" rows="3" placeholder="Tulis komentar ulasan Anda..." style="height:auto;padding:10px 12px"></textarea>
            <div>
                <button type="submit" class="btn-primary" style="height:40px;padding:0 18px">Kirim Ulasan</button>
            </div>
        </form>
    </div>

    <div id="gk-rev-list" style="display:flex;flex-direction:column;gap:13px;margin-top:20px">
        <div class="review-card"><div class="review-text">Memuat ulasan...</div></div>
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

        var propRes = await GK.api('/properties/' + encodeURIComponent(propId), { clearOn401: false });
        if (propRes.ok && propRes.data) {
            document.getElementById('gk-rev-heading').textContent = 'Review ' + propRes.data.name;
        }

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
            if (!GK.getToken() || !card) return;
            var rRes = await GK.api('/rentals?per_page=50', { clearOn401: false });
            var rentals = (rRes.ok && rRes.data && rRes.data.data) ? rRes.data.data : [];
            var eligible = rentals.some(function (rt) {
                return rt.property && rt.property.id === propId && (rt.status === 'aktif' || rt.status === 'selesai');
            });
            card.style.display = eligible ? 'block' : 'none';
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
                var rating = Number(document.getElementById('gk-rev-rating').value);
                var comment = document.getElementById('gk-rev-comment').value.trim();
                var res = await GK.api('/property-reviews', {
                    method: 'POST',
                    body: { property_id: propId, rating: rating, comment: comment }
                });
                if (res.ok) {
                    GK.toast('Ulasan berhasil dikirim!', 'success');
                    document.getElementById('gk-rev-comment').value = '';
                    loadReviews();
                } else {
                    GK.toast(GK.firstError(res), 'error');
                }
            });
        }

        loadReviews();
        checkEligibility();
    });
})();
</script>
@endpush
