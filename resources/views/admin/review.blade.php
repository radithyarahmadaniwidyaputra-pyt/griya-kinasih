@extends('layouts.admin')
@section('title','Review - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-review">
    <div class="admin-header-flex">
        <div>
            <div class="admin-page-label">ADMIN</div>
            <h1 class="admin-page-title">Review</h1>
            <p class="admin-page-sub">Review dan rating dari penyewa.</p>
        </div>
        <button type="button" class="btn-admin-outline" id="gk-ar-refresh">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/></svg>
            Refresh
        </button>
    </div>

    <div class="stat-cards">
        <div class="stat-card">
            <div class="stat-card-label">Total Review</div>
            <div class="stat-card-value" id="stat-total-review">0</div>
            <div class="stat-card-sub">ulasan masuk</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Rating Rata-rata</div>
            <div class="stat-card-value" id="stat-avg-rating">0.0</div>
            <div class="stat-card-sub" id="stat-sub-avg">0 review total</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Rating 5 Bintang</div>
            <div class="stat-card-value" id="stat-5star">0</div>
            <div class="stat-card-sub">sangat puas</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Rating &lt; 3 Bintang</div>
            <div class="stat-card-value" id="stat-below-3">0</div>
            <div class="stat-card-sub muted">perlu perhatian</div>
        </div>
    </div>

    <div class="panel" style="margin-top:24px">
        <div class="panel-title">Distribusi Rating</div>
        <div class="rating-dist">
            <div class="rating-row"><div class="stars">★★★★★</div><div class="bar-track"><div class="bar-fill" id="bar-5" style="width:0%"></div></div><div class="count" id="count-5">0</div></div>
            <div class="rating-row"><div class="stars">★★★★☆</div><div class="bar-track"><div class="bar-fill" id="bar-4" style="width:0%"></div></div><div class="count" id="count-4">0</div></div>
            <div class="rating-row"><div class="stars">★★★☆☆</div><div class="bar-track"><div class="bar-fill" id="bar-3" style="width:0%"></div></div><div class="count" id="count-3">0</div></div>
            <div class="rating-row"><div class="stars">★★☆☆☆</div><div class="bar-track"><div class="bar-fill" id="bar-2" style="width:0%"></div></div><div class="count" id="count-2">0</div></div>
            <div class="rating-row"><div class="stars">★☆☆☆☆</div><div class="bar-track"><div class="bar-fill" id="bar-1" style="width:0%"></div></div><div class="count" id="count-1">0</div></div>
        </div>
    </div>

    <div class="review-grid" id="review-grid">
        <div style="grid-column:1/-1;background:#fff;border:1px solid #eceef2;border-radius:12px;padding:36px;text-align:center;color:#667085;font-size:14px">Memuat ulasan...</div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-review', function () {
        async function loadAll() {
            var [statRes, listRes] = await Promise.all([
                GK.api('/property-reviews/statistics'),
                GK.api('/property-reviews?per_page=50')
            ]);

            if (statRes.ok && statRes.data) {
                var s = statRes.data;
                var total = Number(s.total_reviews || 0);
                document.getElementById('stat-total-review').textContent = total;
                document.getElementById('stat-avg-rating').textContent = Number(s.average_rating || 0).toFixed(1);
                document.getElementById('stat-sub-avg').textContent = total + ' review total';
                document.getElementById('stat-5star').textContent = s.five_star_reviews || 0;
                document.getElementById('stat-below-3').textContent = s.below_three_reviews || 0;

                var dist = s.rating_distribution || {};
                for (var i = 1; i <= 5; i++) {
                    var rawVal = Array.isArray(dist) ? dist[5 - i] : (dist[i] !== undefined ? dist[i] : dist[String(i)]);
                    var cnt = Number(rawVal || 0);
                    var pct = total > 0 ? Math.round((cnt / total) * 100) : 0;
                    document.getElementById('count-' + i).textContent = cnt;
                    document.getElementById('bar-' + i).style.width = pct + '%';
                }
            }

            var grid = document.getElementById('review-grid');
            var items = (listRes.ok && listRes.data && listRes.data.data) ? listRes.data.data : [];
            if (!items.length) {
                grid.innerHTML = '<div style="grid-column:1/-1;background:#fff;border:1px solid #eceef2;border-radius:12px;padding:40px;text-align:center;color:#667085;font-size:14px">Belum ada review dari penyewa.</div>';
                return;
            }

            grid.innerHTML = items.map(function (r) {
                var uname = (r.user && r.user.name) ? r.user.name : 'Penyewa';
                var pname = (r.property && r.property.name) ? r.property.name : 'Properti';
                var stars = '★'.repeat(r.rating) + '☆'.repeat(Math.max(0, 5 - r.rating));
                return '<div class="review-card">' +
                    '<div>' +
                        '<div class="review-card-header">' +
                            '<div class="review-user">' +
                                '<div class="review-avatar">' + GK.esc(GK.initials(uname)) + '</div>' +
                                '<div>' +
                                    '<div class="review-name">' + GK.esc(uname) + '</div>' +
                                    '<div class="review-meta">' + GK.esc(pname) + ' · ' + GK.esc(GK.shortDate(r.created_at)) + '</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="review-stars">' + stars + '</div>' +
                        '</div>' +
                        '<div class="review-text">' + GK.esc(r.comment || '-') + '</div>' +
                    '</div>' +
                    '<div class="review-card-footer">' +
                        '<button type="button" class="btn-action red" data-del-rev="' + GK.esc(r.id) + '">Hapus</button>' +
                    '</div>' +
                '</div>';
            }).join('');

            grid.querySelectorAll('[data-del-rev]').forEach(function (b) {
                b.addEventListener('click', async function () {
                    if (!confirm('Hapus ulasan ini?')) return;
                    var dr = await GK.api('/property-reviews/' + encodeURIComponent(b.dataset.delRev), { method: 'DELETE' });
                    if (dr.ok) { GK.toast('Review dihapus.', 'success'); loadAll(); }
                    else GK.toast(GK.firstError(dr), 'error');
                });
            });
        }

        document.getElementById('gk-ar-refresh').addEventListener('click', loadAll);
        loadAll();
    });
})();
</script>
@endpush
