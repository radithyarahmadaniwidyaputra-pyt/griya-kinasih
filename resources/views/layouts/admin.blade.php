<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin - Griya Kinasih')</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}?v=2" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/favicon-32x32.png') }}?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('assets/apple-touch-icon.png') }}?v=2">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="preload" href="{{ asset('css/admin.css') }}?v=2" as="style">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}?v=2">
    <script>
        window.__GK_SESSION_USER__ = @json(session('user'));
    </script>
    <script src="{{ asset('js/gk-api.js') }}?v=2"></script>
    <script type="module">import"https://cdn.jsdelivr.net/npm/@hotwired/turbo@8.0.4/dist/turbo.es2017-esm.min.js";</script>
    <style>.turbo-progress-bar{height:3px;background:#1f653e}</style>
    @stack('css')
</head>
<body>
<div class="admin-wrap">
    {{-- Sidebar --}}
    <aside class="admin-sidebar" id="admin-sidebar" data-turbo-permanent>
        <div class="sidebar-brand">
            <div class="brand-title">GK Admin</div>
            <div class="brand-sub">Griya Kinasih</div>
        </div>
        <nav class="sidebar-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ ($active ?? '') === 'dashboard' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                <span>Dashboard</span>
            </a>
            <a href="{{ route('admin.properti') }}" class="{{ ($active ?? '') === 'properti' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8"/></svg>
                <span>Kelola Properti</span>
            </a>
            <a href="{{ route('admin.sewaan') }}" class="{{ ($active ?? '') === 'sewaan' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span>Sewaan</span>
            </a>
            <a href="{{ route('admin.tagihan') }}" class="{{ ($active ?? '') === 'tagihan' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                <span>Tagihan</span>
            </a>
            <a href="{{ route('admin.pembayaran') }}" class="{{ ($active ?? '') === 'pembayaran' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
                <span>Pembayaran</span>
            </a>
            <a href="{{ route('admin.waiting-list') }}" class="{{ ($active ?? '') === 'waiting-list' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                <span>Waiting List</span>
            </a>
            <a href="{{ route('admin.notifikasi') }}" class="{{ ($active ?? '') === 'notifikasi' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span>Notifikasi</span>
            </a>
            <a href="{{ route('admin.review') }}" class="{{ ($active ?? '') === 'review' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                <span>Review</span>
            </a>
            <a href="{{ route('admin.laporan') }}" class="{{ ($active ?? '') === 'laporan' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                <span>Laporan</span>
            </a>
            <a href="{{ route('admin.pengaturan') }}" class="{{ ($active ?? '') === 'pengaturan' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                <span>Pengaturan</span>
            </a>
            <a href="{{ route('admin.galeri') }}" class="{{ ($active ?? '') === 'galeri' ? 'active' : '' }}">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                <span>Kelola Galeri Foto</span>
            </a>
        </nav>
    </aside>

    {{-- Main Container --}}
    <div class="admin-main">
        <header class="admin-header" id="admin-header" style="justify-content:space-between">
            <a href="{{ route('beranda') }}" data-turbo="false" class="btn-admin-outline" style="height:34px;font-size:12px">Lihat Website</a>
            <div class="header-user">
                <div class="header-avatar" id="gk-admin-avatar">{{ session('user.initials', 'A') }}</div>
                <span id="gk-admin-name">{{ session('user.name', 'Admin Griya Kinasih') }}</span>
                <button type="button" onclick="GK.logout()" class="btn-admin-outline" style="height:32px;padding:0 12px;font-size:12px;margin-left:8px">Logout</button>
            </div>
        </header>

        <main class="admin-page">
            @yield('content')
        </main>
    </div>
</div>

<script>
function updateSidebarActive() {
    var path = window.location.pathname;
    document.querySelectorAll('#admin-sidebar .sidebar-nav a').forEach(function(a) {
        var href;
        try {
            href = new URL(a.href, window.location.origin).pathname;
        } catch (e) {
            href = a.getAttribute('href');
        }
        if (!href) return;
        var isActive = (href === '/admin')
            ? (path === '/admin' || path === '/admin/')
            : (path === href || path.startsWith(href + '/'));
        a.classList.toggle('active', isActive);
    });
}

function initPageListeners() {
    document.querySelectorAll('.custom-dropdown-trigger').forEach(function(btn) {
        if (btn._ddInited) return;
        btn._ddInited = true;
        btn.addEventListener('click', function(e) {
            e.stopPropagation();
            var dd = this.closest('.custom-dropdown');
            document.querySelectorAll('.custom-dropdown.open').forEach(function(d) {
                if (d !== dd) d.classList.remove('open');
            });
            dd.classList.toggle('open');
        });
    });

    document.querySelectorAll('.modal-overlay').forEach(function(m) {
        if (m._modalInited) return;
        m._modalInited = true;
        m.addEventListener('click', function(e) {
            if (e.target === m) {
                m.classList.remove('show');
                document.body.style.overflow = '';
            }
        });
    });

    document.querySelectorAll('.toggle-switch').forEach(function(t) {
        if (t._toggleInited) return;
        t._toggleInited = true;
        t.addEventListener('click', function() { this.classList.toggle('on'); });
    });
}

function selectDropdown(dropdownId, labelId, value, callback) {
    var dd = document.getElementById(dropdownId);
    if (dd) {
        document.getElementById(labelId).textContent = value;
        dd.querySelectorAll('button').forEach(function(b) {
            b.classList.toggle('selected', b.textContent.trim() === value.trim());
        });
        dd.classList.remove('open');
    }
    if (typeof callback === 'function') callback(value);
}

function cleanupCrossLayoutStyles() {
    document.querySelectorAll('link[rel="stylesheet"], link[rel="preload"]').forEach(function(link) {
        var href = link.getAttribute('href') || '';
        if (href.indexOf('css/app.css') !== -1) {
            link.remove();
        }
    });
}

function openModal(id) {
    var m = document.getElementById(id);
    if (m) {
        m.style.display = '';
        m.classList.add('show');
    }
    document.body.style.overflow = 'hidden';
}

function closeModal(id) {
    var m = document.getElementById(id);
    if (m) {
        m.classList.remove('show');
        m.style.display = '';
    }
    if (!document.querySelector('.modal-overlay.show')) {
        document.body.style.overflow = '';
    }
}

if (!window._gkAdminListenersInited) {
    window._gkAdminListenersInited = true;

    document.addEventListener('click', function(e) {
        document.querySelectorAll('.custom-dropdown.open').forEach(function(d) {
            if (!d.contains(e.target)) d.classList.remove('open');
        });
    });

    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.modal-overlay.show').forEach(function(m) {
                m.classList.remove('show');
                m.style.display = '';
            });
            document.body.style.overflow = '';
        }
    });

    document.addEventListener('DOMContentLoaded', function() {
        cleanupCrossLayoutStyles();
        updateSidebarActive();
        initPageListeners();
    });

    document.addEventListener('turbo:load', function() {
        cleanupCrossLayoutStyles();
        updateSidebarActive();
        initPageListeners();
        document.body.style.overflow = '';
    });

    document.addEventListener('turbo:before-render', function() {
        document.querySelectorAll('.modal-overlay.show').forEach(function(m) {
            m.classList.remove('show');
        });
        document.querySelectorAll('.custom-dropdown.open').forEach(function(d) {
            d.classList.remove('open');
        });
        document.body.style.overflow = '';
    });
}
</script>
@stack('js')
</body>
</html>
