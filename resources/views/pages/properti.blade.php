@extends('layouts.app')
@section('title', 'Properti - Griya Kinasih')

@push('styles')
<meta name="turbo-cache-control" content="no-cache">
@endpush

@section('page-header')
    <h1>Pilih Properti yang Sesuai</h1>
    <p>Jelajahi kos dan ruko Griya Kinasih.</p>
@endsection

@section('content')
<section data-page="properti" style="max-width:1220px;margin:0 auto;padding:30px 20px 60px;min-height:600px">
    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <div class="filter-tabs" id="gk-prop-tabs">
            <button type="button" class="filter-tab active" data-type="">Semua</button>
            <button type="button" class="filter-tab" data-type="kos">Kos</button>
            <button type="button" class="filter-tab" data-type="ruko">Ruko</button>
        </div>
        <div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap">
            <input type="text" id="gk-prop-search" class="form-input" placeholder="Cari nama atau alamat..." style="height:40px;width:220px;font-size:13px">
            <div class="custom-dd" id="gk-prop-sort-dd">
                <button class="custom-dd-trigger" type="button">
                    <span id="gk-prop-sort-label">Urutkan: Terbaru</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
                </button>
                <div class="custom-dd-menu">
                    <button type="button" class="selected" data-value="">Urutkan: Terbaru</button>
                    <button type="button" data-value="asc">Urutkan: Termurah</button>
                    <button type="button" data-value="desc">Urutkan: Termahal</button>
                </div>
            </div>
        </div>
    </div>
    <div class="property-grid" style="margin-top:27px" id="property-list">
        <div style="grid-column:1/-1;text-align:center;padding:48px 20px;color:#667085;font-size:14px">Memuat daftar properti...</div>
    </div>
    <div id="gk-prop-pagination" style="display:flex;justify-content:center;gap:8px;margin-top:28px"></div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('[data-page="properti"]', function () {
        var state = { type: '', sort_price: '', search: '', page: 1 };
        var listEl = document.getElementById('property-list');
        var pagEl = document.getElementById('gk-prop-pagination');
        var searchEl = document.getElementById('gk-prop-search');
        var dd = document.getElementById('gk-prop-sort-dd');
        var searchTimer = null;

        async function loadProperties() {
            listEl.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:48px 20px;color:#667085;font-size:14px">Memuat daftar properti...</div>';
            var q = new URLSearchParams({ per_page: '12', page: String(state.page) });
            if (state.type) q.set('type', state.type);
            if (state.sort_price) q.set('sort_price', state.sort_price);
            if (state.search) q.set('search', state.search);

            var res = await GK.api('/properties?' + q.toString(), { clearOn401: false });
            if (!res.ok) {
                listEl.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:48px 20px;color:#b42318;font-size:14px">' + GK.esc(GK.firstError(res)) + '</div>';
                return;
            }
            var items = (res.data && res.data.data) ? res.data.data : [];
            var meta = (res.data && res.data.meta) ? res.data.meta : null;

            if (!items.length) {
                listEl.innerHTML = '<div style="grid-column:1/-1;background:#fff;border:1px solid #eceef2;border-radius:12px;padding:48px 24px;text-align:center;color:#667085;font-size:14px">Belum ada properti yang sesuai dengan filter.</div>';
                pagEl.innerHTML = '';
                return;
            }
            listEl.innerHTML = items.map(GK.propertyCardHtml).join('');

            if (meta && meta.last_page > 1) {
                var html = '';
                for (var i = 1; i <= meta.last_page; i++) {
                    var active = i === meta.current_page;
                    html += '<button type="button" data-page-num="' + i + '" class="' + (active ? 'btn-primary' : 'btn-outline') + '" style="height:36px;padding:0 14px;font-size:13px">' + i + '</button>';
                }
                pagEl.innerHTML = html;
                pagEl.querySelectorAll('button').forEach(function (b) {
                    b.addEventListener('click', function () {
                        state.page = Number(b.dataset.pageNum);
                        loadProperties();
                    });
                });
            } else {
                pagEl.innerHTML = '';
            }
        }

        document.querySelectorAll('#gk-prop-tabs .filter-tab').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('#gk-prop-tabs .filter-tab').forEach(function (t) { t.classList.remove('active'); });
                btn.classList.add('active');
                state.type = btn.dataset.type || '';
                state.page = 1;
                loadProperties();
            });
        });

        if (searchEl) {
            searchEl.addEventListener('input', function () {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(function () {
                    state.search = searchEl.value.trim();
                    state.page = 1;
                    loadProperties();
                }, 300);
            });
        }

        if (dd) {
            var trigger = dd.querySelector('.custom-dd-trigger');
            trigger.addEventListener('click', function (e) {
                e.stopPropagation();
                dd.classList.toggle('open');
            });
            dd.querySelectorAll('.custom-dd-menu button').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.getElementById('gk-prop-sort-label').textContent = btn.textContent;
                    dd.querySelectorAll('.custom-dd-menu button').forEach(function (b) { b.classList.remove('selected'); });
                    btn.classList.add('selected');
                    dd.classList.remove('open');
                    state.sort_price = btn.dataset.value || '';
                    state.page = 1;
                    loadProperties();
                });
            });
        }

        loadProperties();
    });

    if (!window._gkPropDdDocListener) {
        window._gkPropDdDocListener = true;
        document.addEventListener('click', function () {
            document.querySelectorAll('.custom-dd.open').forEach(function (d) { d.classList.remove('open'); });
        });
    }
})();
</script>
@endpush
