<header class="navbar">
    <div class="navbar-inner">
        <a href="{{ route('beranda') }}" class="navbar-logo">
            <img src="{{ asset('assets/logo-full.png') }}" alt="Griya Kinasih" width="132" height="52">
        </a>
        <nav class="navbar-menu">
            <a href="{{ route('beranda') }}" class="{{ request()->routeIs('beranda') ? 'active' : '' }}">Beranda</a>
            <a href="{{ route('properti') }}" class="{{ request()->routeIs('properti*') ? 'active' : '' }}">Properti</a>
            <a href="{{ route('kontak') }}" class="{{ request()->routeIs('kontak') ? 'active' : '' }}">Kontak</a>
        </nav>

        <div id="gk-nav-user" style="display:{{ session('user') ? 'flex' : 'none' }};align-items:center;gap:10px">
            <a href="{{ route('admin.dashboard') }}" id="gk-nav-admin-link" class="btn-outline" style="display:{{ (session('user.role') === 'admin') ? 'inline-flex' : 'none' }};align-items:center;height:36px;padding:0 12px;font-size:12px;text-decoration:none">Panel Admin</a>
            {{-- Notifikasi Bell --}}
            <div class="notif-bell-wrap" id="navbarNotifWrap">
                <button type="button" class="notif-bell-btn" onclick="toggleNotifDropdown()" aria-label="Notifikasi">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span class="notif-bell-badge" id="notifBadge" style="display:none">0</span>
                </button>
                <div class="notif-dropdown" id="navbarNotifDropdown">
                    <div class="notif-dd-header">
                        <span class="notif-dd-title">Notifikasi</span>
                        <button type="button" class="notif-dd-close" onclick="toggleNotifDropdown()">Tutup</button>
                    </div>
                    <div class="notif-dd-count" id="notifDdCount">0 notifikasi belum dibaca</div>
                    <div class="notif-dd-list" id="gk-notif-dd-list">
                        <div style="padding:20px 12px;text-align:center;color:#667085;font-size:12px">Memuat notifikasi...</div>
                    </div>
                    <div class="notif-dd-footer">
                        <button type="button" class="notif-dd-btn-outline" onclick="tandaiSemuaDibacaNavbar()">Tandai semua dibaca</button>
                        <a href="{{ route('notifikasi') }}" class="notif-dd-btn-solid">Lihat semua notifikasi</a>
                    </div>
                </div>
            </div>
            <a href="{{ route('profil') }}" id="gk-nav-avatar" class="avatar-btn" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">{{ session('user.initials', 'GK') }}</a>
        </div>

        <a href="{{ route('login') }}" id="gk-nav-guest" class="btn-login" style="display:{{ session('user') ? 'none' : 'inline-flex' }};align-items:center;justify-content:center">Login</a>
    </div>
</header>
