@extends('layouts.admin')
@section('title','Kelola Sewaan - Admin Griya Kinasih')

@section('content')
<div class="admin-page-label">ADMIN</div>
<h1 class="admin-page-title">Kelola Sewaan</h1>
<p class="admin-page-sub">Kelola data penghuni dan periode sewa.</p>

<div class="data-panel">
    <div class="data-panel-header">
        <div class="data-panel-title">Data Penyewa</div>
        <div class="data-filters">
            <input type="text" id="search-penyewa" class="search-input" placeholder="Cari data..." oninput="filterPenyewa()">
            <div class="custom-dropdown" id="dropdown-sewaan-status">
                <div class="custom-dropdown-trigger"><span id="label-sewaan-status">Semua Status</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-sewaan-status','label-sewaan-status','Semua Status',filterPenyewa)">Semua Status</button>
                    <button onclick="selectDropdown('dropdown-sewaan-status','label-sewaan-status','Aktif',filterPenyewa)">Aktif</button>
                    <button onclick="selectDropdown('dropdown-sewaan-status','label-sewaan-status','Selesai',filterPenyewa)">Selesai</button>
                </div>
            </div>
        </div>
    </div>

    <div class="table-wrap"><table class="data-table" id="penyewa-table">
        <thead>
            <tr>
                <th>NAMA / INFORMASI</th>
                <th>PROPERTI</th>
                <th>TIPE</th>
                <th>PERIODE SEWA</th>
                <th>STATUS</th>
                <th>AKSI</th>
            </tr>
        </thead>
        <tbody>
            <tr data-status="Aktif">
                <td><div class="td-name">Alya Pratama</div><div class="td-sub">0812-3456-7890</div></td>
                <td>Kos Griya Kinasih A — Kamar 03</td>
                <td>Kos</td>
                <td>01 Jan 2026 — 31 Des 2026</td>
                <td><span class="badge-sm badge-aktif">Aktif</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailPenyewa('Alya Pratama','Kos Griya Kinasih A — Kamar 03','Kos','01 Jan 2026 — 31 Des 2026','0812-3456-7890','Aktif','Rp1.200.000','Rp2.400.000','3301012345678901','01 Jan 2026')">Detail</button>
                    <button class="btn-action btn-action-stop" onmousedown="startStop(this,'Alya Pratama','Kos Griya Kinasih A — Kamar 03')" onmouseup="cancelStop()" onmouseleave="cancelStop()">Stop</button>
                </td>
            </tr>
            <tr data-status="Aktif">
                <td><div class="td-name">Dimas Ardiansyah</div><div class="td-sub">0857-9876-5432</div></td>
                <td>Kos Griya Kinasih B — Kamar 02</td>
                <td>Kos</td>
                <td>01 Feb 2026 — 31 Jan 2027</td>
                <td><span class="badge-sm badge-aktif">Aktif</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailPenyewa('Dimas Ardiansyah','Kos Griya Kinasih B — Kamar 02','Kos','01 Feb 2026 — 31 Jan 2027','0857-9876-5432','Aktif','Rp1.350.000','Rp2.700.000','3374098765432100','01 Feb 2026')">Detail</button>
                    <button class="btn-action btn-action-stop" onmousedown="startStop(this,'Dimas Ardiansyah','Kos Griya Kinasih B — Kamar 02')" onmouseup="cancelStop()" onmouseleave="cancelStop()">Stop</button>
                </td>
            </tr>
            <tr data-status="Aktif">
                <td><div class="td-name">Naya Putri</div><div class="td-sub">0821-1234-5678</div></td>
                <td>Ruko Griya Kinasih 02</td>
                <td>Ruko</td>
                <td>01 Mar 2026 — 28 Feb 2027</td>
                <td><span class="badge-sm badge-aktif">Aktif</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailPenyewa('Naya Putri','Ruko Griya Kinasih 02','Ruko','01 Mar 2026 — 28 Feb 2027','0821-1234-5678','Aktif','Rp40.000.000','Rp80.000.000','3578021234567890','01 Mar 2026')">Detail</button>
                    <button class="btn-action btn-action-stop" onmousedown="startStop(this,'Naya Putri','Ruko Griya Kinasih 02')" onmouseup="cancelStop()" onmouseleave="cancelStop()">Stop</button>
                </td>
            </tr>
            <tr data-status="Selesai">
                <td><div class="td-name">Raka Wijaya</div><div class="td-sub">0838-7654-3210</div></td>
                <td>Kos Griya Kinasih A — Kamar 08</td>
                <td>Kos</td>
                <td>01 Jan 2025 — 31 Des 2025</td>
                <td><span class="badge-sm badge-selesai">Selesai</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailPenyewa('Raka Wijaya','Kos Griya Kinasih A — Kamar 08','Kos','01 Jan 2025 — 31 Des 2025','0838-7654-3210','Selesai','Rp1.100.000','Rp2.200.000','3273087654321000','01 Jan 2025')">Detail</button>
                </td>
            </tr>
            <tr data-status="Aktif">
                <td><div class="td-name">Sari Dewi</div><div class="td-sub">0895-5555-4444</div></td>
                <td>Kos Griya Kinasih C — Kamar 05</td>
                <td>Kos</td>
                <td>01 Agu 2026 — 31 Jul 2027</td>
                <td><span class="badge-sm badge-aktif">Aktif</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailPenyewa('Sari Dewi','Kos Griya Kinasih C — Kamar 05','Kos','01 Agu 2026 — 31 Jul 2027','0895-5555-4444','Aktif','Rp1.100.000','Rp2.200.000','3374095555444400','01 Agu 2026')">Detail</button>
                    <button class="btn-action btn-action-stop" onmousedown="startStop(this,'Sari Dewi','Kos Griya Kinasih C — Kamar 05')" onmouseup="cancelStop()" onmouseleave="cancelStop()">Stop</button>
                </td>
            </tr>
            <tr data-status="Selesai">
                <td><div class="td-name">Hendra Santoso</div><div class="td-sub">0813-2222-1111</div></td>
                <td>Ruko Griya Kinasih 01</td>
                <td>Ruko</td>
                <td>01 Apr 2025 — 31 Mar 2026</td>
                <td><span class="badge-sm badge-selesai">Selesai</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailPenyewa('Hendra Santoso','Ruko Griya Kinasih 01','Ruko','01 Apr 2025 — 31 Mar 2026','0813-2222-1111','Selesai','Rp35.000.000','Rp70.000.000','3578022222111100','01 Apr 2025')">Detail</button>
                </td>
            </tr>
        </tbody>
    </table></div>

    <div class="pagination">
        <span>Menampilkan 1-6 dari 6 penyewa</span>
        <div class="pagination-pages">
            <button class="active">1</button>
        </div>
    </div>
</div>

{{-- Hint tahan stop --}}
<p id="stop-hint" style="display:none;margin-top:12px;font-size:13px;color:#667085">
    Tahan Stop selama 2 detik untuk melanjutkan. Lepaskan lebih awal untuk membatalkan.
</p>

{{-- Modal Detail Penyewa --}}
<div class="modal-overlay" id="modal-detail-penyewa">
    <div class="modal-card" style="max-width:520px">
        <div class="modal-header">
            <h2 class="modal-title">Detail Penyewa</h2>
            <button class="modal-close" onclick="closeModal('modal-detail-penyewa')">&times;</button>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Nama</label>
                <input type="text" id="detail-penyewa-nama" readonly>
            </div>
            <div class="modal-field">
                <label>No. WhatsApp</label>
                <input type="text" id="detail-penyewa-wa" readonly>
            </div>
        </div>
        <div class="modal-field">
            <label>Properti / Unit</label>
            <input type="text" id="detail-penyewa-properti" readonly>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Tipe</label>
                <input type="text" id="detail-penyewa-tipe" readonly>
            </div>
            <div class="modal-field">
                <label>Status</label>
                <input type="text" id="detail-penyewa-status" readonly style="font-weight:600">
            </div>
        </div>
        <div class="modal-field">
            <label>Periode Sewa</label>
            <input type="text" id="detail-penyewa-periode" readonly>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Tanggal Mulai</label>
                <input type="text" id="detail-penyewa-mulai" readonly>
            </div>
            <div class="modal-field">
                <label>Harga Sewa / Bulan</label>
                <input type="text" id="detail-penyewa-harga" readonly>
            </div>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Deposit</label>
                <input type="text" id="detail-penyewa-deposit" readonly>
            </div>
            <div class="modal-field">
                <label>No. KTP</label>
                <input type="text" id="detail-penyewa-ktp" readonly>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-detail-penyewa')">Tutup</button>
        </div>
    </div>
</div>

{{-- Modal Hentikan Sewaan --}}
<div class="modal-overlay" id="modal-stop-sewaan">
    <div class="modal-card" style="max-width:520px">
        <div class="modal-header">
            <h2 class="modal-title">Hentikan Sewaan?</h2>
            <button class="modal-close" onclick="closeModal('modal-stop-sewaan')">&times;</button>
        </div>
        <p style="font-size:13px;color:#667085;margin-bottom:16px">Tindakan ini akan mengubah status sewaan dan data terkait. Pastikan sewaan yang dipilih sudah benar.</p>
        <div class="modal-field">
            <label>Nama penyewa</label>
            <input type="text" id="stop-penyewa-nama" readonly>
        </div>
        <div class="modal-field">
            <label>Properti / unit</label>
            <input type="text" id="stop-penyewa-properti" readonly>
        </div>
        <div style="background:#fff8ed;border:1px solid #fde8b4;border-radius:8px;padding:12px 16px;margin:4px 0 16px;font-size:13px;color:#667085;line-height:1.7">
            Sewaan → Dihentikan &bull; Penyewa → Nonaktif<br>
            Unit → Perlu Pemeriksaan, bukan Tersedia.<br>
            Data penyewa dan riwayat pembayaran tetap disimpan.
        </div>
        <div class="modal-field">
            <label>Alasan penghentian <span style="color:#dc2626">*</span></label>
            <textarea id="stop-alasan" rows="3" placeholder="[Alasan yang diisi admin]" style="width:100%;padding:10px 12px;border:1px solid #d0d5dd;border-radius:8px;font-family:inherit;font-size:13px;color:#344054;resize:vertical;outline:none"></textarea>
        </div>
        <p style="font-size:12px;color:#667085;margin-bottom:20px">Alasan dan waktu konfirmasi akan dicatat dalam riwayat sewaan.</p>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-stop-sewaan')">Batal</button>
            <button class="btn-admin-danger" id="btn-konfirmasi-stop" onclick="konfirmasiStop()">Konfirmasi Stop</button>
        </div>
    </div>
</div>
@endsection

@push('css')
<style>
.btn-action-stop { color: #dc2626; border-color: #fecaca; }
.btn-action-stop:hover { background: #fef2f2; border-color: #dc2626; }
.btn-admin-danger { background: #dc2626; color: #fff; border: none; padding: 9px 20px; border-radius: 8px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; transition: background .2s; }
.btn-admin-danger:hover { background: #b91c1c; }
.btn-action-stop.holding { background: #fef2f2; border-color: #dc2626; position: relative; overflow: hidden; }
.btn-action-stop.holding::after {
    content: '';
    position: absolute;
    left: 0; top: 0; bottom: 0;
    background: rgba(220,38,38,.15);
    animation: stopProgress 2s linear forwards;
    width: 0%;
}
@keyframes stopProgress { from { width: 0% } to { width: 100% } }
</style>
@endpush

@push('js')
<script>
var stopTimer = null;

function startStop(btn, nama, properti) {
    btn.classList.add('holding');
    document.getElementById('stop-hint').style.display = 'block';
    stopTimer = setTimeout(function() {
        btn.classList.remove('holding');
        document.getElementById('stop-hint').style.display = 'none';
        document.getElementById('stop-penyewa-nama').value = nama;
        document.getElementById('stop-penyewa-properti').value = properti;
        document.getElementById('stop-alasan').value = '';
        openModal('modal-stop-sewaan');
    }, 2000);
}

function cancelStop() {
    if (stopTimer) { clearTimeout(stopTimer); stopTimer = null; }
    document.querySelectorAll('.btn-action-stop.holding').forEach(function(b){ b.classList.remove('holding'); });
    document.getElementById('stop-hint').style.display = 'none';
}

function konfirmasiStop() {
    var alasan = document.getElementById('stop-alasan').value.trim();
    if (!alasan) {
        document.getElementById('stop-alasan').style.borderColor = '#dc2626';
        document.getElementById('stop-alasan').focus();
        return;
    }
    closeModal('modal-stop-sewaan');
    alert('Sewaan berhasil dihentikan.\nAlasan: ' + alasan);
}

function filterPenyewa() {
    const q = document.getElementById('search-penyewa').value.toLowerCase();
    const status = document.getElementById('label-sewaan-status').textContent;
    const rows = document.querySelectorAll('#penyewa-table tbody tr');
    rows.forEach(tr => {
        const text = tr.textContent.toLowerCase();
        const rStatus = tr.getAttribute('data-status');
        const matchQ = !q || text.includes(q);
        const matchStatus = (status === 'Semua Status' || rStatus === status);
        tr.style.display = (matchQ && matchStatus) ? '' : 'none';
    });
}

function showDetailPenyewa(nama, properti, tipe, periode, wa, status, harga, deposit, ktp, mulai) {
    document.getElementById('detail-penyewa-nama').value     = nama;
    document.getElementById('detail-penyewa-properti').value = properti;
    document.getElementById('detail-penyewa-tipe').value     = tipe;
    document.getElementById('detail-penyewa-periode').value  = periode;
    document.getElementById('detail-penyewa-wa').value       = wa;
    document.getElementById('detail-penyewa-status').value   = status;
    document.getElementById('detail-penyewa-harga').value    = harga;
    document.getElementById('detail-penyewa-deposit').value  = deposit;
    document.getElementById('detail-penyewa-ktp').value      = ktp;
    document.getElementById('detail-penyewa-mulai').value    = mulai;

    var statusEl = document.getElementById('detail-penyewa-status');
    statusEl.style.color = status === 'Aktif' ? '#1f653e' : '#667085';

    openModal('modal-detail-penyewa');
}

// Reset border warna textarea saat diketik
document.addEventListener('DOMContentLoaded', function() {
    var el = document.getElementById('stop-alasan');
    if (el) el.addEventListener('input', function(){ this.style.borderColor = '#d0d5dd'; });
});
document.addEventListener('turbo:load', function() {
    var el = document.getElementById('stop-alasan');
    if (el) el.addEventListener('input', function(){ this.style.borderColor = '#d0d5dd'; });
});
</script>
@endpush
