@extends('layouts.admin')
@section('title','Pengaturan - Admin Griya Kinasih')

@section('content')
<div class="admin-page-label">ADMIN</div>
<h1 class="admin-page-title">Pengaturan</h1>
<p class="admin-page-sub">Pengaturan akun dan sistem.</p>

<div class="settings-grid">
    {{-- Left Column: Info Admin + Pengaturan Pembayaran sesuai PENGATURAN.png --}}
    <div style="display:flex;flex-direction:column;gap:24px">
        {{-- Info Admin --}}
        <div class="settings-panel">
            <div class="settings-panel-title">Informasi Admin</div>
            <div class="settings-panel-sub">Kelola informasi akun administrator.</div>
            <div class="settings-field">
                <label>Nama Admin</label>
                <input type="text" id="setting-nama" value="Admin Griya Kinasih">
            </div>
            <div class="settings-field">
                <label>Email</label>
                <input type="email" id="setting-email" value="admin@griyakinasih.id">
            </div>
            <div class="settings-field">
                <label>No. WhatsApp</label>
                <input type="text" id="setting-wa" value="0812-3456-7890">
            </div>
            <div style="display:flex;justify-content:flex-end;align-items:center;gap:12px;margin-top:24px;flex-wrap:wrap">
                <form method="POST" action="{{ route('logout') }}" style="margin:0">
                    @csrf
                    <button type="submit" style="height:40px;padding:0 16px;border:1.5px solid #d92d20;border-radius:8px;background:#fff;color:#d92d20;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:7px;transition:background .15s" onmouseover="this.style.background='#fff5f5'" onmouseout="this.style.background='#fff'">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                        Logout
                    </button>
                </form>
                <button class="btn-admin-primary" onclick="simpanInfoAdmin()">Simpan Perubahan</button>
            </div>
        </div>

        {{-- Pengaturan Pembayaran (Sesuai PENGATURAN.png & STATUS GATEWAY AKTIF.png) --}}
        <div class="settings-panel">
            <div class="settings-panel-title">Pengaturan Pembayaran</div>
            <div class="settings-panel-sub">Kelola integrasi payment gateway.</div>
            <div style="margin-top:16px">
                <div class="toggle-item" style="border-bottom:none">
                    <div class="toggle-info">
                        <div class="toggle-label">Payment Gateway</div>
                        <div class="toggle-desc">Aktifkan integrasi payment gateway untuk transaksi online.</div>
                    </div>
                    <div class="toggle-switch" id="toggle-gateway"></div>
                </div>
            </div>

            {{-- Kartu Status Gateway Interaktif (Active vs Inactive) --}}
            <div class="gateway-card inactive" id="gateway-card-status">
                <div class="gateway-title" id="gateway-card-title">Status Gateway</div>
                <div class="gateway-status">
                    <div class="gateway-dot" id="gateway-card-dot"></div>
                    <span id="gateway-card-text" style="color:#667085;font-weight:600">Tidak Aktif</span>
                </div>
            </div>
        </div>
    </div>

    {{-- Right Column: Pengaturan Notifikasi --}}
    <div>
        <div class="settings-panel">
            <div class="settings-panel-title">Pengaturan Notifikasi</div>
            <div class="settings-panel-sub">Atur perilaku notifikasi sistem.</div>
            <div style="margin-top:16px">
                <div class="notif-item">
                    <div class="notif-item-label">Notifikasi Pembayaran</div>
                    <div class="notif-item-desc">Terima notifikasi saat pembayaran berhasil atau gagal.</div>
                </div>
                <div class="notif-item">
                    <div class="notif-item-label">Notifikasi Tagihan</div>
                    <div class="notif-item-desc">Kirim pengingat sebelum tagihan jatuh tempo.</div>
                </div>
                <div class="notif-item">
                    <div class="notif-item-label">Notifikasi Masa Sewa</div>
                    <div class="notif-item-desc">Beritahu saat masa sewa mendekati akhir.</div>
                </div>
                <div class="notif-item" style="border-bottom:none">
                    <div class="notif-item-label">Notifikasi Waiting List</div>
                    <div class="notif-item-desc">Beritahu pengguna saat properti yang diminati tersedia.</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
function simpanInfoAdmin() {
    alert('Informasi admin berhasil disimpan.');
}

function updateGatewayCard(isOn) {
    const card = document.getElementById('gateway-card-status');
    const dot = document.getElementById('gateway-card-dot');
    const text = document.getElementById('gateway-card-text');
    if (!card) return;
    if (isOn) {
        card.className = 'gateway-card';
        dot.className = 'gateway-dot active';
        text.innerHTML = '● Terhubung &amp; Aktif';
        text.style.color = '#1f653e';
    } else {
        card.className = 'gateway-card inactive';
        dot.className = 'gateway-dot';
        text.innerHTML = 'Tidak aktif';
        text.style.color = '#667085';
    }
}

function initGatewayToggle() {
    var t = document.getElementById('toggle-gateway');
    if (!t || t._gatewayInited) return;
    t._gatewayInited = true;
    t.addEventListener('click', function() {
        // class sudah di-toggle oleh initPageListeners() di layout
        updateGatewayCard(this.classList.contains('on'));
    });
}

document.addEventListener('DOMContentLoaded', initGatewayToggle);
document.addEventListener('turbo:load', initGatewayToggle);
</script>
@endpush
