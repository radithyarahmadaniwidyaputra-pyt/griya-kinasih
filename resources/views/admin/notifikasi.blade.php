@extends('layouts.admin')
@section('title','Kelola Notifikasi - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Kelola Notifikasi</h1>
        <p class="admin-page-sub">Kelola informasi pembayaran, masa sewa, dan ketersediaan.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap">
        <a href="{{ route('admin.notifikasi-pengguna') }}" class="btn-admin-outline" style="text-decoration:none">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="16" x="2" y="4" rx="2"/><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"/></svg>
            Kanal &amp; email pengguna
        </a>
        <button class="btn-admin-primary" onclick="openModal('modal-buat-notif')">+ Buat Notifikasi</button>
    </div>
</div>

<div class="notif-list" id="notif-container">
    {{-- Notif 1: Pembayaran berhasil --}}
    <div class="notif-card unread" id="notif-1">
        <div class="notif-icon" style="background:#dff5e7;color:#1f653e">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <div class="notif-body">
            <div class="notif-title">Pembayaran berhasil</div>
            <div class="notif-text">Pembayaran Alya Pratama sebesar Rp1.200.000 berhasil diproses.</div>
            <div class="notif-time">2 jam yang lalu</div>
        </div>
        <div class="notif-actions">
            <a href="{{ route('admin.pembayaran') }}" class="btn-action">Lihat</a>
            <button class="btn-action btn-tandai-dibaca" onclick="tandaiDibaca(this)">Tandai dibaca</button>
            <button class="btn-action red" onclick="hapusNotif(this)">Hapus</button>
        </div>
    </div>

    {{-- Notif 2: Masa sewa mendekati akhir --}}
    <div class="notif-card unread" id="notif-2">
        <div class="notif-icon warning" style="color:#b64426">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div class="notif-body">
            <div class="notif-title">Masa sewa mendekati akhir</div>
            <div class="notif-text">Masa sewa Raka Wijaya berakhir pada 31 Des 2026, segera hubungi penghuni.</div>
            <div class="notif-time">5 jam yang lalu</div>
        </div>
        <div class="notif-actions">
            <a href="{{ route('admin.sewaan') }}" class="btn-action">Lihat</a>
            <button class="btn-action btn-tandai-dibaca" onclick="tandaiDibaca(this)">Tandai dibaca</button>
            <button class="btn-action red" onclick="hapusNotif(this)">Hapus</button>
        </div>
    </div>

    {{-- Notif 3: Tagihan terlambat --}}
    <div class="notif-card unread" id="notif-3">
        <div class="notif-icon warning" style="color:#b64426">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
        <div class="notif-body">
            <div class="notif-title">Tagihan terlambat</div>
            <div class="notif-text">Tagihan INV-260904 Sari Dewi melewati jatuh tempo 10 Sep 2026.</div>
            <div class="notif-time">1 hari yang lalu</div>
        </div>
        <div class="notif-actions">
            <a href="{{ route('admin.tagihan') }}" class="btn-action">Lihat</a>
            <button class="btn-action btn-tandai-dibaca" onclick="tandaiDibaca(this)">Tandai dibaca</button>
            <button class="btn-action red" onclick="hapusNotif(this)">Hapus</button>
        </div>
    </div>

    {{-- Notif 4: Waiting list baru --}}
    <div class="notif-card" id="notif-4">
        <div class="notif-icon info" style="color:#0284c7">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
        </div>
        <div class="notif-body">
            <div class="notif-title">Waiting list baru</div>
            <div class="notif-text">Gina Aulia mendaftar pada waiting list Kos Griya Kinasih A.</div>
            <div class="notif-time">2 hari yang lalu</div>
        </div>
        <div class="notif-actions">
            <a href="{{ route('admin.waiting-list') }}" class="btn-action">Lihat</a>
            <button class="btn-action red" onclick="hapusNotif(this)">Hapus</button>
        </div>
    </div>

    {{-- Notif 5: Properti tersedia --}}
    <div class="notif-card" id="notif-5">
        <div class="notif-icon" style="background:#dff5e7;color:#1f653e">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg>
        </div>
        <div class="notif-body">
            <div class="notif-title">Properti tersedia</div>
            <div class="notif-text">Kos Griya Kinasih B kini memiliki 2 unit kamar yang tersedia.</div>
            <div class="notif-time">3 hari yang lalu</div>
        </div>
        <div class="notif-actions">
            <a href="{{ route('admin.properti') }}" class="btn-action">Lihat</a>
            <button class="btn-action red" onclick="hapusNotif(this)">Hapus</button>
        </div>
    </div>

    {{-- Notif 6: Pembayaran gagal --}}
    <div class="notif-card" id="notif-6">
        <div class="notif-icon warning" style="color:#b64426">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        </div>
        <div class="notif-body">
            <div class="notif-title">Pembayaran gagal</div>
            <div class="notif-text">Pembayaran PAY-92028 Gina Aulia gagal diproses oleh payment gateway.</div>
            <div class="notif-time">4 hari yang lalu</div>
        </div>
        <div class="notif-actions">
            <a href="{{ route('admin.pembayaran') }}" class="btn-action">Lihat</a>
            <button class="btn-action red" onclick="hapusNotif(this)">Hapus</button>
        </div>
    </div>
</div>

{{-- Modal Buat Notifikasi --}}
<div class="modal-overlay" id="modal-buat-notif">
    <div class="modal-card">
        <div class="modal-header">
            <h2 class="modal-title">Buat Notifikasi</h2>
            <button class="modal-close" onclick="closeModal('modal-buat-notif')">&times;</button>
        </div>
        <div class="modal-field">
            <label>Judul</label>
            <input type="text" id="notif-input-judul" placeholder="Contoh: Properti tersedia">
        </div>
        <div class="modal-field">
            <label>Pesan</label>
            <textarea id="notif-input-pesan" placeholder="Tulis isi notifikasi..."></textarea>
        </div>
        <div class="modal-field">
            <label>Target</label>
            <div class="custom-dropdown" style="width:100%" id="dropdown-notif-target">
                <div class="custom-dropdown-trigger" style="width:100%;height:44px"><span id="label-notif-target">Semua Pengguna</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-notif-target','label-notif-target','Semua Pengguna')">Semua Pengguna</button>
                    <button onclick="selectDropdown('dropdown-notif-target','label-notif-target','Penghuni Aktif')">Penghuni Aktif</button>
                    <button onclick="selectDropdown('dropdown-notif-target','label-notif-target','Waiting List')">Waiting List</button>
                </div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-buat-notif')">Batal</button>
            <button class="btn-admin-primary" onclick="submitBuatNotif()">Kirim</button>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
// Interaktivitas sesuai Tandai dibaca.png
function tandaiDibaca(btn) {
    const card = btn.closest('.notif-card');
    card.classList.remove('unread');
    btn.remove(); // Tombol tandai dibaca dihilangkan sesuai desain Tandai dibaca.png
}

function hapusNotif(btn) {
    const card = btn.closest('.notif-card');
    card.style.opacity = '0';
    setTimeout(() => card.remove(), 200);
}

function submitBuatNotif() {
    const judul = document.getElementById('notif-input-judul').value || 'Notifikasi Baru';
    const pesan = document.getElementById('notif-input-pesan').value || 'Pesan notifikasi baru berhasil dikirim.';
    
    const container = document.getElementById('notif-container');
    const newCard = document.createElement('div');
    newCard.className = 'notif-card unread';
    newCard.innerHTML = `
        <div class="notif-icon" style="background:#dff5e7;color:#1f653e">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        </div>
        <div class="notif-body">
            <div class="notif-title">${judul}</div>
            <div class="notif-text">${pesan}</div>
            <div class="notif-time">Baru saja</div>
        </div>
        <div class="notif-actions">
            <button class="btn-action btn-tandai-dibaca" onclick="tandaiDibaca(this)">Tandai dibaca</button>
            <button class="btn-action red" onclick="hapusNotif(this)">Hapus</button>
        </div>
    `;
    container.insertBefore(newCard, container.firstChild);
    closeModal('modal-buat-notif');
    document.getElementById('notif-input-judul').value = '';
    document.getElementById('notif-input-pesan').value = '';
}
</script>
@endpush
