@extends('layouts.app')
@section('title', 'Riwayat Notifikasi - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <span>Notifikasi</span>
    </div>
    <h1>Riwayat Notifikasi</h1>
    <p>Pemberitahuan booking, tagihan, dan penyewaan yang terkait dengan akun Anda.</p>
@endsection

@section('content')
<section id="gk-page-notifikasi" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px;min-height:560px">
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <a href="{{ route('sewaan') }}" style="height:38px;padding:0 14px;border:1px solid #d0d5dd;border-radius:8px;background:#fff;color:#344054;font-size:13px;font-weight:500;text-decoration:none;display:inline-flex;align-items:center;gap:6px">
            &larr; Sewaan Saya
        </a>
        <button type="button" class="filter-tab active" style="height:38px;font-size:13px" id="gk-rn-tab-all">Semua</button>
        <button type="button" class="filter-tab" style="height:38px;font-size:13px" id="gk-rn-tab-unread">Belum dibaca</button>
        <button type="button" id="gk-rn-mark-all" style="height:38px;padding:0 14px;border:1px solid #d0d5dd;border-radius:8px;background:#fff;color:#344054;font-size:13px;font-weight:500;cursor:pointer">Tandai semua dibaca</button>
    </div>

    <div style="margin-top:24px">
        <div style="font-size:14px;font-weight:600;color:#182230">Notifikasi Anda</div>
        <div id="gk-rn-sub" style="font-size:12px;color:#667085;margin-top:3px">Memuat riwayat notifikasi...</div>
    </div>

    <div style="display:flex;flex-direction:column;gap:10px;margin-top:16px" id="rnList">
        <div class="rn-card"><div class="rn-text">Memuat notifikasi...</div></div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-notifikasi', function () {
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=/notifikasi';
            return;
        }
        var u = GK.getUser();
        if (u && u.name) {
            document.getElementById('gk-rn-sub').textContent = 'Aktivitas dan pengumuman untuk akun ' + u.name + '.';
        }

        var listEl = document.getElementById('rnList');
        var allNotifs = [];
        var mode = 'all';

        function render() {
            var filtered = allNotifs.filter(function (n) {
                return mode === 'all' ? true : !n.is_read;
            });
            if (!filtered.length) {
                listEl.innerHTML = '<div style="text-align:center;padding:48px 20px;color:#667085;font-size:14px;background:#fff;border:1px solid #eceef2;border-radius:12px">Tidak ada notifikasi ' + (mode === 'unread' ? 'yang belum dibaca' : '') + '.</div>';
                return;
            }
            listEl.innerHTML = filtered.map(function (n) {
                var rentalId = (n.rental && n.rental.id) ? n.rental.id : null;
                var linkHref = rentalId ? '/detail-booking/' + encodeURIComponent(rentalId) : '/sewaan';
                return '<div class="rn-card ' + (n.is_read ? '' : 'unread') + '">' +
                    '<div class="rn-header">' +
                        '<div class="rn-title">' + GK.esc(n.title) + '</div>' +
                        (n.is_read ? '<div class="rn-status-read">Sudah dibaca</div>' : '<div class="rn-status-unread">Belum dibaca</div>') +
                    '</div>' +
                    '<div class="rn-text">' + GK.esc(n.message) + '</div>' +
                    '<div class="rn-meta">' + GK.esc((n.type || 'sistem').replace(/_/g, ' ')) + ' · ' + GK.esc(GK.dateTime(n.created_at)) + '</div>' +
                    '<div class="rn-actions">' +
                        '<a href="' + linkHref + '" class="rn-btn-lihat">Lihat Detail</a>' +
                        (n.is_read ? '' : '<button type="button" data-read-id="' + GK.esc(n.id) + '" class="rn-btn-tandai">Tandai dibaca</button>') +
                    '</div>' +
                '</div>';
            }).join('');

            listEl.querySelectorAll('[data-read-id]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    var res = await GK.api('/system-notifications/' + encodeURIComponent(btn.dataset.readId) + '/read', { method: 'PATCH' });
                    if (res.ok) {
                        await loadNotifs();
                        GK.hydrateNavbar();
                    }
                });
            });
        }

        async function loadNotifs() {
            var res = await GK.api('/system-notifications?per_page=50');
            if (!res.ok) {
                listEl.innerHTML = '<div style="color:#b42318;padding:20px">' + GK.esc(GK.firstError(res)) + '</div>';
                return;
            }
            allNotifs = (res.data && res.data.data) ? res.data.data : [];
            render();
        }

        document.getElementById('gk-rn-tab-all').addEventListener('click', function () {
            mode = 'all';
            this.classList.add('active');
            document.getElementById('gk-rn-tab-unread').classList.remove('active');
            render();
        });
        document.getElementById('gk-rn-tab-unread').addEventListener('click', function () {
            mode = 'unread';
            this.classList.add('active');
            document.getElementById('gk-rn-tab-all').classList.remove('active');
            render();
        });
        document.getElementById('gk-rn-mark-all').addEventListener('click', async function () {
            await GK.markAllNotifRead();
            loadNotifs();
        });

        loadNotifs();
    });
})();
</script>
@endpush
