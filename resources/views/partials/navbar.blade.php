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
            <a href="{{ route('admin.dashboard') }}" id="gk-nav-admin-link" data-turbo="false" class="btn-outline" style="display:{{ (session('user.role') === 'admin') ? 'inline-flex' : 'none' }};align-items:center;height:36px;padding:0 12px;font-size:12px;text-decoration:none">Panel Admin</a>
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

            {{-- User Account Dropdown --}}
            <div class="account-dd-wrap" id="navbarAccountWrap" style="position:relative">
                <button type="button" id="gk-nav-account-btn" onclick="toggleAccountDropdown()" class="avatar-pill-btn" aria-haspopup="true" aria-expanded="false">
                    <span id="gk-nav-avatar" class="avatar-btn" style="display:inline-flex;align-items:center;justify-content:center;width:36px;height:36px;font-size:13px;overflow:hidden;flex:none">
                        @if(session('user.avatar'))
                            <img src="{{ session('user.avatar') }}" alt="{{ session('user.name', 'Profil') }}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
                        @else
                            {{ session('user.initials', 'GK') }}
                        @endif
                    </span>
                    <span id="gk-nav-user-name" class="nav-user-name">{{ session('user.name', 'Akun') }}</span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="flex:none;color:#667085"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="account-dropdown" id="navbarAccountDropdown">
                    <div style="padding:12px 14px;border-bottom:1px solid #f2f4f7">
                        <div id="gk-nav-dd-name" style="font-size:13px;font-weight:600;color:#182230">{{ session('user.name', 'Akun') }}</div>
                        <div id="gk-nav-dd-email" style="font-size:11px;color:#667085;overflow-wrap:anywhere">{{ session('user.email', '') }}</div>
                    </div>
                    <a href="{{ route('profil') }}" class="account-dd-item">Profil Saya</a>
                    <a href="{{ route('sewaan') }}" class="account-dd-item">Sewaan Saya</a>
                    <a href="{{ route('waiting-list') }}" class="account-dd-item">Waiting List Saya</a>
                    <a href="{{ route('detail-pembayaran') }}" class="account-dd-item">Riwayat Pembayaran</a>
                    <a href="{{ route('admin.dashboard') }}" id="gk-nav-dd-admin" data-turbo="false" class="account-dd-item" style="display:{{ (session('user.role') === 'admin') ? 'block' : 'none' }};color:#1f653e;font-weight:600">Buka Panel Admin</a>
                    <button type="button" onclick="GK.logout()" class="account-dd-item" style="width:100%;text-align:left;border:none;background:none;color:#b42318;border-top:1px solid #f2f4f7;cursor:pointer;font-family:inherit">Logout</button>
                </div>
            </div>
        </div>

        <a href="{{ route('login') }}" id="gk-nav-guest" class="btn-login" style="display:{{ session('user') ? 'none' : 'inline-flex' }};align-items:center;justify-content:center">Login</a>
    </div>
</header>
