@extends('layouts.admin')
@section('title','Kelola Tagihan - Admin Griya Kinasih')

@section('content')
<div class="admin-page-label">ADMIN</div>
<h1 class="admin-page-title">Kelola Tagihan</h1>
<p class="admin-page-sub">Kelola tagihan dan jatuh tempo penghuni.</p>

<div class="data-panel">
    <div class="data-panel-header">
        <div class="data-panel-title">Data Tagihan</div>
        <div class="data-filters">
            <input type="text" id="search-tagihan" class="search-input" placeholder="Cari data..." oninput="filterTagihan()">
            <div class="custom-dropdown" id="dropdown-tagihan-status">
                <div class="custom-dropdown-trigger"><span id="label-tagihan-status">Semua status</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-tagihan-status','label-tagihan-status','Semua status',filterTagihan)">Semua status</button>
                    <button onclick="selectDropdown('dropdown-tagihan-status','label-tagihan-status','Menunggu',filterTagihan)">Menunggu</button>
                    <button onclick="selectDropdown('dropdown-tagihan-status','label-tagihan-status','Lunas',filterTagihan)">Lunas</button>
                    <button onclick="selectDropdown('dropdown-tagihan-status','label-tagihan-status','Terlambat',filterTagihan)">Terlambat</button>
                </div>
            </div>
        </div>
    </div>

    <div class="table-wrap"><table class="data-table" id="tagihan-table">
        <thead>
            <tr>
                <th>ID TAGIHAN</th>
                <th>PENYEWA</th>
                <th>PROPERTI</th>
                <th>PERIODE</th>
                <th>JUMLAH</th>
                <th>JATUH TEMPO</th>
                <th>STATUS</th>
                <th>AKSI</th>
            </tr>
        </thead>
        <tbody>
            <tr data-status="Menunggu">
                <td><strong style="color:#1f653e">INV-260901</strong></td>
                <td>Alya Pratama</td>
                <td>Kos Griya Kinasih A</td>
                <td>September 2026</td>
                <td>Rp1.200.000</td>
                <td>05 Sep 2026</td>
                <td><span class="badge-sm badge-menunggu">Menunggu</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTagihan('INV-260901','Alya Pratama','Kos Griya Kinasih A','September 2026','Rp1.200.000','05 Sep 2026','Menunggu')">Detail</button>
                    <button class="btn-action" onclick="kirimPengingat(this,'Alya Pratama')">Kirim Pengingat</button>
                </td>
            </tr>
            <tr data-status="Menunggu">
                <td><strong style="color:#1f653e">INV-260902</strong></td>
                <td>Dimas Ardiansyah</td>
                <td>Kos Griya Kinasih B</td>
                <td>September 2026</td>
                <td>Rp1.350.000</td>
                <td>07 Sep 2026</td>
                <td><span class="badge-sm badge-menunggu">Menunggu</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTagihan('INV-260902','Dimas Ardiansyah','Kos Griya Kinasih B','September 2026','Rp1.350.000','07 Sep 2026','Menunggu')">Detail</button>
                    <button class="btn-action" onclick="kirimPengingat(this,'Dimas Ardiansyah')">Kirim Pengingat</button>
                </td>
            </tr>
            <tr data-status="Lunas">
                <td><strong style="color:#1f653e">INV-260903</strong></td>
                <td>Naya Putri</td>
                <td>Ruko Griya Kinasih 02</td>
                <td>Mar 2026 — Feb 2027</td>
                <td>Rp40.000.000</td>
                <td>01 Mar 2027</td>
                <td><span class="badge-sm badge-lunas">Lunas</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTagihan('INV-260903','Naya Putri','Ruko Griya Kinasih 02','Mar 2026 — Feb 2027','Rp40.000.000','01 Mar 2027','Lunas')">Detail</button>
                </td>
            </tr>
            <tr data-status="Terlambat">
                <td><strong style="color:#1f653e">INV-260904</strong></td>
                <td>Sari Dewi</td>
                <td>Kos Griya Kinasih C</td>
                <td>September 2026</td>
                <td>Rp1.100.000</td>
                <td>10 Sep 2026</td>
                <td><span class="badge-sm badge-terlambat">Terlambat</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTagihan('INV-260904','Sari Dewi','Kos Griya Kinasih C','September 2026','Rp1.100.000','10 Sep 2026','Terlambat')">Detail</button>
                    <button class="btn-action" onclick="kirimPengingat(this,'Sari Dewi')">Kirim Pengingat</button>
                </td>
            </tr>
            <tr data-status="Lunas">
                <td><strong style="color:#1f653e">INV-260905</strong></td>
                <td>Alya Pratama</td>
                <td>Kos Griya Kinasih A</td>
                <td>Agustus 2026</td>
                <td>Rp1.200.000</td>
                <td>05 Agu 2026</td>
                <td><span class="badge-sm badge-lunas">Lunas</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTagihan('INV-260905','Alya Pratama','Kos Griya Kinasih A','Agustus 2026','Rp1.200.000','05 Agu 2026','Lunas')">Detail</button>
                </td>
            </tr>
        </tbody>
    </table></div>

    <div class="pagination">
        <span>Menampilkan 1-5 dari 5 tagihan</span>
        <div class="pagination-pages">
            <button class="active">1</button>
        </div>
    </div>
</div>

{{-- Modal Detail Tagihan (Sesuai DETAIL TAGIHAN.png) --}}
<div class="modal-overlay" id="modal-detail-tagihan">
    <div class="modal-card">
        <div class="modal-header">
            <h2 class="modal-title">Detail Tagihan</h2>
            <button class="modal-close" onclick="closeModal('modal-detail-tagihan')">&times;</button>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>ID Tagihan</label>
                <input type="text" id="detail-tagihan-id" value="INV-260901" readonly>
            </div>
            <div class="modal-field">
                <label>Status</label>
                <input type="text" id="detail-tagihan-status" value="Menunggu" readonly style="font-weight:600">
            </div>
        </div>
        <div class="modal-field">
            <label>Penyewa</label>
            <input type="text" id="detail-tagihan-penyewa" value="Alya Pratama" readonly>
        </div>
        <div class="modal-field">
            <label>Properti</label>
            <input type="text" id="detail-tagihan-properti" value="Kos Griya Kinasih A" readonly>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Periode</label>
                <input type="text" id="detail-tagihan-periode" value="September 2026" readonly>
            </div>
            <div class="modal-field">
                <label>Jatuh Tempo</label>
                <input type="text" id="detail-tagihan-tempo" value="05 Sep 2026" readonly>
            </div>
        </div>
        <div class="modal-field">
            <label>Jumlah</label>
            <input type="text" id="detail-tagihan-jumlah" value="Rp1.200.000" readonly style="font-weight:700;font-size:16px;color:#182230">
        </div>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-detail-tagihan')">Tutup</button>
            <button class="btn-admin-primary" id="btn-modal-kirim-pengingat" onclick="kirimPengingatFromModal()">Kirim Pengingat</button>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
function filterTagihan() {
    const q = document.getElementById('search-tagihan').value.toLowerCase();
    const status = document.getElementById('label-tagihan-status').textContent;
    const rows = document.querySelectorAll('#tagihan-table tbody tr');

    rows.forEach(tr => {
        const text = tr.textContent.toLowerCase();
        const rStatus = tr.getAttribute('data-status');

        const matchQ = !q || text.includes(q);
        const matchStatus = (status === 'Semua status' || rStatus === status);

        tr.style.display = (matchQ && matchStatus) ? '' : 'none';
    });
}

function showDetailTagihan(id, penyewa, properti, periode, jumlah, tempo, status) {
    document.getElementById('detail-tagihan-id').value = id;
    document.getElementById('detail-tagihan-penyewa').value = penyewa;
    document.getElementById('detail-tagihan-properti').value = properti;
    document.getElementById('detail-tagihan-periode').value = periode;
    document.getElementById('detail-tagihan-jumlah').value = jumlah;
    document.getElementById('detail-tagihan-tempo').value = tempo;
    document.getElementById('detail-tagihan-status').value = status;
    openModal('modal-detail-tagihan');
}

function kirimPengingat(btn, nama) {
    btn.textContent = 'Terkirim ✓';
    btn.style.color = '#1f653e';
    btn.style.borderColor = '#1f653e';
    setTimeout(() => {
        alert('Pengingat pembayaran telah dikirim ke ' + nama);
    }, 100);
}

function kirimPengingatFromModal() {
    const penyewa = document.getElementById('detail-tagihan-penyewa').value;
    alert('Pengingat pembayaran telah dikirim ke ' + penyewa);
    closeModal('modal-detail-tagihan');
}
</script>
@endpush
