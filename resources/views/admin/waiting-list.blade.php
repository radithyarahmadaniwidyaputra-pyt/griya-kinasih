@extends('layouts.admin')
@section('title','Kelola Waiting List - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Kelola Waiting List</h1>
        <p class="admin-page-sub">Lihat pengguna yang menunggu properti tertentu.</p>
    </div>
    <button class="btn-admin-primary" id="btn-kirim-notif-semua" onclick="kirimNotifSemua()">Kirim Notifikasi Semua</button>
</div>

<div class="data-panel">
    <div class="data-panel-header">
        <div class="data-panel-title">Data Waiting List</div>
        <div class="data-filters">
            <input type="text" id="search-wl" class="search-input" placeholder="Cari data..." oninput="filterWaitingList()">
            <div class="custom-dropdown" id="dropdown-wl-status">
                <div class="custom-dropdown-trigger"><span id="label-wl-status">Semua status</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-wl-status','label-wl-status','Semua status',filterWaitingList)">Semua status</button>
                    <button onclick="selectDropdown('dropdown-wl-status','label-wl-status','Menunggu',filterWaitingList)">Menunggu</button>
                    <button onclick="selectDropdown('dropdown-wl-status','label-wl-status','Dihubungi',filterWaitingList)">Dihubungi</button>
                    <button onclick="selectDropdown('dropdown-wl-status','label-wl-status','Selesai',filterWaitingList)">Selesai</button>
                    <button onclick="selectDropdown('dropdown-wl-status','label-wl-status','Gagal',filterWaitingList)">Gagal</button>
                </div>
            </div>
        </div>
    </div>

    <div class="table-wrap"><table class="data-table" id="wl-table">
        <thead>
            <tr>
                <th>NAMA / KONTAK</th>
                <th>PROPERTI YANG DIMINATI</th>
                <th>TIPE</th>
                <th>TANGGAL</th>
                <th>STATUS</th>
                <th>AKSI</th>
            </tr>
        </thead>
        <tbody>
            <tr data-status="Menunggu" id="row-gina">
                <td><div class="td-name">Gina Aulia</div><div class="td-sub">0812-2233-4455</div></td>
                <td>Kos Griya Kinasih A</td>
                <td>Kos</td>
                <td>03 Sep 2026</td>
                <td><span class="badge-sm badge-menunggu" id="badge-gina">Menunggu</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailWL('Gina Aulia','0812-2233-4455','Kos Griya Kinasih A','Kos','03 Sep 2026','Menunggu')">Detail</button>
                    <button class="btn-action" onclick="ubahStatusWL(this)">Ubah Status</button>
                    <button class="btn-action" onclick="kirimNotifWL(this,'Gina Aulia')">Notifikasi</button>
                </td>
            </tr>
            <tr data-status="Menunggu" id="row-tiara">
                <td><div class="td-name">Tiara Maharani</div><div class="td-sub">0819-8877-6655</div></td>
                <td>Ruko Griya Kinasih 01</td>
                <td>Ruko</td>
                <td>01 Sep 2026</td>
                <td><span class="badge-sm badge-menunggu" id="badge-tiara">Menunggu</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailWL('Tiara Maharani','0819-8877-6655','Ruko Griya Kinasih 01','Ruko','01 Sep 2026','Menunggu')">Detail</button>
                    <button class="btn-action" onclick="ubahStatusWL(this)">Ubah Status</button>
                    <button class="btn-action" onclick="kirimNotifWL(this,'Tiara Maharani')">Notifikasi</button>
                </td>
            </tr>
            <tr data-status="Dihubungi">
                <td><div class="td-name">Rizky Ramadhan</div><div class="td-sub">0857-1122-3344</div></td>
                <td>Kos Griya Kinasih B</td>
                <td>Kos</td>
                <td>28 Agu 2026</td>
                <td><span class="badge-sm badge-dihubungi">Dihubungi</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailWL('Rizky Ramadhan','0857-1122-3344','Kos Griya Kinasih B','Kos','28 Agu 2026','Dihubungi')">Detail</button>
                    <button class="btn-action" onclick="ubahStatusWL(this)">Ubah Status</button>
                    <button class="btn-action" onclick="kirimNotifWL(this,'Rizky Ramadhan')">Notifikasi</button>
                </td>
            </tr>
            <tr data-status="Selesai">
                <td><div class="td-name">Putri Lestari</div><div class="td-sub">0813-9988-7766</div></td>
                <td>Kos Griya Kinasih C</td>
                <td>Kos</td>
                <td>20 Agu 2026</td>
                <td><span class="badge-sm badge-selesai">Selesai</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailWL('Putri Lestari','0813-9988-7766','Kos Griya Kinasih C','Kos','20 Agu 2026','Selesai')">Detail</button>
                    <button class="btn-action" onclick="ubahStatusWL(this)">Ubah Status</button>
                    <button class="btn-action" onclick="kirimNotifWL(this,'Putri Lestari')">Notifikasi</button>
                </td>
            </tr>
            <tr data-status="Gagal">
                <td><div class="td-name">Reyca Nabilala</div><div class="td-sub">0878-3344-5566</div></td>
                <td>Kos Griya Kinasih B</td>
                <td>Kos</td>
                <td>15 Agu 2026</td>
                <td><span class="badge-sm badge-gagal">Gagal</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailWL('Reyca Nabilala','0878-3344-5566','Kos Griya Kinasih B','Kos','15 Agu 2026','Gagal')">Detail</button>
                    <button class="btn-action" onclick="ubahStatusWL(this)">Ubah Status</button>
                    <button class="btn-action" onclick="kirimNotifWL(this,'Reyca Nabilala')">Notifikasi</button>
                </td>
            </tr>
        </tbody>
    </table></div>

    <div class="pagination">
        <span>Menampilkan 1-5 dari 5 antrian</span>
        <div class="pagination-pages">
            <button class="active">1</button>
        </div>
    </div>
</div>

{{-- Modal Detail Waiting List (Sesuai DETAIL WAITING LIST.png) --}}
<div class="modal-overlay" id="modal-detail-wl">
    <div class="modal-card">
        <div class="modal-header">
            <h2 class="modal-title">Detail Waiting List</h2>
            <button class="modal-close" onclick="closeModal('modal-detail-wl')">&times;</button>
        </div>
        <div class="modal-field">
            <label>Nama</label>
            <input type="text" id="detail-wl-nama" value="Gina Aulia" readonly>
        </div>
        <div class="modal-field">
            <label>Kontak</label>
            <input type="text" id="detail-wl-kontak" value="0812-2233-4455" readonly>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Properti Diminati</label>
                <input type="text" id="detail-wl-properti" value="Kos Griya Kinasih A" readonly>
            </div>
            <div class="modal-field">
                <label>Tipe</label>
                <input type="text" id="detail-wl-tipe" value="Kos" readonly>
            </div>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Tanggal Daftar</label>
                <input type="text" id="detail-wl-tanggal" value="03 Sep 2026" readonly>
            </div>
            <div class="modal-field">
                <label>Status</label>
                <input type="text" id="detail-wl-status" value="Menunggu" readonly style="font-weight:600">
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-detail-wl')">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
function filterWaitingList() {
    const q = document.getElementById('search-wl').value.toLowerCase();
    const status = document.getElementById('label-wl-status').textContent;
    const rows = document.querySelectorAll('#wl-table tbody tr');

    rows.forEach(tr => {
        const text = tr.textContent.toLowerCase();
        const rStatus = tr.getAttribute('data-status');

        const matchQ = !q || text.includes(q);
        const matchStatus = (status === 'Semua status' || rStatus === status);

        tr.style.display = (matchQ && matchStatus) ? '' : 'none';
    });
}

function showDetailWL(nama, kontak, properti, tipe, tanggal, status) {
    document.getElementById('detail-wl-nama').value = nama;
    document.getElementById('detail-wl-kontak').value = kontak;
    document.getElementById('detail-wl-properti').value = properti;
    document.getElementById('detail-wl-tipe').value = tipe;
    document.getElementById('detail-wl-tanggal').value = tanggal;
    document.getElementById('detail-wl-status').value = status;
    openModal('modal-detail-wl');
}

// Interaktivitas sesuai KIRIM NOTIF SEMUA.png
function kirimNotifSemua() {
    const gina = document.getElementById('row-gina');
    const tiara = document.getElementById('row-tiara');
    const badgeGina = document.getElementById('badge-gina');
    const badgeTiara = document.getElementById('badge-tiara');

    gina.setAttribute('data-status', 'Dihubungi');
    badgeGina.className = 'badge-sm badge-dihubungi';
    badgeGina.textContent = 'Dihubungi';

    tiara.setAttribute('data-status', 'Dihubungi');
    badgeTiara.className = 'badge-sm badge-dihubungi';
    badgeTiara.textContent = 'Dihubungi';

    const btn = document.getElementById('btn-kirim-notif-semua');
    btn.textContent = 'Notifikasi Terkirim ✓';
    btn.style.background = '#174d2f';

    alert('Notifikasi ketersediaan kamar berhasil dikirim ke semua calon penyewa. Status diubah menjadi "Dihubungi" (Sesuai KIRIM NOTIF SEMUA.png)');
}

function ubahStatusWL(btn) {
    const tr = btn.closest('tr');
    const badge = tr.querySelector('.badge-sm');
    const current = tr.getAttribute('data-status');
    const next = current === 'Menunggu' ? 'Dihubungi' : (current === 'Dihubungi' ? 'Selesai' : 'Menunggu');

    tr.setAttribute('data-status', next);
    badge.textContent = next;
    badge.className = 'badge-sm ' + (next === 'Menunggu' ? 'badge-menunggu' : (next === 'Dihubungi' ? 'badge-dihubungi' : 'badge-selesai'));
}

function kirimNotifWL(btn, nama) {
    alert('Notifikasi terkirim ke ' + nama);
}
</script>
@endpush
