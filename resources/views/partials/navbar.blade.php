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
        @if(session('user'))
            <div style="display:flex;align-items:center;gap:10px">
                {{-- Notifikasi Bell --}}
                <div class="notif-bell-wrap" id="navbarNotifWrap">
                    <button class="notif-bell-btn" onclick="toggleNotifDropdown()" aria-label="Notifikasi">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                        <span class="notif-bell-badge" id="notifBadge">3</span>
                    </button>
                    <div class="notif-dropdown" id="navbarNotifDropdown">
                        <div class="notif-dd-header">
                            <span class="notif-dd-title">Notifikasi</span>
                            <button class="notif-dd-close" onclick="toggleNotifDropdown()">Tutup</button>
                        </div>
                        <div class="notif-dd-count" id="notifDdCount">3 notifikasi belum dibaca</div>
                        <div class="notif-dd-list">
                            {{-- Item 1 --}}
                            <div class="notif-dd-item">
                                <div class="notif-dd-item-title">Booking berhasil dibuat</div>
                                <div class="notif-dd-unread-label">Belum dibaca</div>
                                <div class="notif-dd-item-text">Booking Kos Tipe B berhasil dibuat. Selesaikan pembayaran sebelum 29 September 2026, 10.20 WIB.</div>
                                <div class="notif-dd-item-time">28 September 2026 · 10.20 WIB</div>
                                <a href="{{ route('detail-booking', 'BK-20260928-001') }}" class="notif-dd-item-btn">Lihat Booking</a>
                            </div>
                            {{-- Item 2 --}}
                            <div class="notif-dd-item">
                                <div class="notif-dd-item-title">Pengingat pembayaran sewa</div>
                                <div class="notif-dd-unread-label">Belum dibaca</div>
                                <div class="notif-dd-item-text">Tagihan Kos Tipe A periode 1–31 Oktober 2026 sebesar Rp1.200.000 jatuh tempo pada 1 Oktober 2026.</div>
                                <div class="notif-dd-item-time">28 September 2026 · 09.00 WIB</div>
                                <a href="{{ route('sewaan') }}" class="notif-dd-item-btn">Lihat Tagihan</a>
                            </div>
                            {{-- Item 3 --}}
                            <div class="notif-dd-item">
                                <div class="notif-dd-item-title">Tagihan baru telah diterbitkan</div>
                                <div class="notif-dd-unread-label">Belum dibaca</div>
                                <div class="notif-dd-item-text">Tagihan sewa Kos Tipe A untuk 1–31 Oktober 2026 sudah tersedia. Periksa rincian melalui Sewaan Saya.</div>
                                <div class="notif-dd-item-time">25 September 2026 · 08.00 WIB</div>
                                <a href="{{ route('sewaan') }}" class="notif-dd-item-btn">Lihat Tagihan</a>
                            </div>
                        </div>
                        <div class="notif-dd-footer">
                            <button class="notif-dd-btn-outline" onclick="tandaiSemuaDibacaNavbar()">Tandai semua dibaca</button>
                            <a href="{{ route('notifikasi') }}" class="notif-dd-btn-solid">Lihat semua notifikasi</a>
                        </div>
                    </div>
                </div>
                <a href="{{ route('profil') }}" class="avatar-btn" style="display:inline-flex;align-items:center;justify-content:center;text-decoration:none">{{ session('user.initials') }}</a>
            </div>
        @else
            <a href="{{ route('login') }}" class="btn-login" style="display:inline-flex;align-items:center;justify-content:center">Login</a>
        @endif
    </div>
</header>
