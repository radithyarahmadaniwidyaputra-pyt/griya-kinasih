@extends('layouts.admin')
@section('title','Kelola Properti - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Kelola Properti</h1>
        <p class="admin-page-sub">Tambah, ubah, dan pantau status properti.</p>
    </div>
    <button class="btn-admin-primary" onclick="openModal('modal-tambah-properti')">+ Tambah Properti</button>
</div>

<div class="data-panel">
    <div class="data-panel-header">
        <div class="data-panel-title">Data Properti</div>
        <div class="data-filters">
            <input type="text" id="search-properti" class="search-input" placeholder="Cari data..." oninput="filterProperti()">
            <div class="custom-dropdown" id="dropdown-tipe">
                <div class="custom-dropdown-trigger"><span id="label-tipe">Semua Tipe</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-tipe','label-tipe','Semua Tipe',filterProperti)">Semua Tipe</button>
                    <button onclick="selectDropdown('dropdown-tipe','label-tipe','Kos',filterProperti)">Kos</button>
                    <button onclick="selectDropdown('dropdown-tipe','label-tipe','Ruko',filterProperti)">Ruko</button>
                </div>
            </div>
            <div class="custom-dropdown" id="dropdown-status">
                <div class="custom-dropdown-trigger"><span id="label-status">Semua Status</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-status','label-status','Semua Status',filterProperti)">Semua Status</button>
                    <button onclick="selectDropdown('dropdown-status','label-status','Tersedia',filterProperti)">Tersedia</button>
                    <button onclick="selectDropdown('dropdown-status','label-status','Penuh',filterProperti)">Penuh</button>
                </div>
            </div>
        </div>
    </div>

    <div class="table-wrap"><table class="data-table" id="properti-table">
        <thead>
            <tr>
                <th>Properti</th>
                <th>Tipe</th>
                <th>Harga</th>
                <th>Total Unit</th>
                <th>Tersedia</th>
                <th>Status</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <tr data-tipe="Kos" data-status="Tersedia">
                <td><div class="td-name">Kos Griya Kinasih A</div><div class="td-sub">Brebes</div></td>
                <td>Kos</td>
                <td>Rp1.200.000 / bulan</td>
                <td>12</td>
                <td>4</td>
                <td><span class="badge-sm badge-tersedia">Tersedia</span></td>
                <td>
                    <button class="btn-action" onclick="editProperti('Kos Griya Kinasih A','Kos','Rp1.200.000 / bulan',12,4,'Tersedia')">Edit</button>
                    <button class="btn-action red" onclick="hapusRow(this)">Hapus</button>
                </td>
            </tr>
            <tr data-tipe="Kos" data-status="Tersedia">
                <td><div class="td-name">Kos Griya Kinasih B</div><div class="td-sub">Brebes</div></td>
                <td>Kos</td>
                <td>Rp1.350.000 / bulan</td>
                <td>10</td>
                <td>2</td>
                <td><span class="badge-sm badge-tersedia">Tersedia</span></td>
                <td>
                    <button class="btn-action" onclick="editProperti('Kos Griya Kinasih B','Kos','Rp1.350.000 / bulan',10,2,'Tersedia')">Edit</button>
                    <button class="btn-action red" onclick="hapusRow(this)">Hapus</button>
                </td>
            </tr>
            <tr data-tipe="Ruko" data-status="Penuh">
                <td><div class="td-name">Ruko Griya Kinasih 01</div><div class="td-sub">Brebes</div></td>
                <td>Ruko</td>
                <td>Rp35.000.000 / tahun</td>
                <td>4</td>
                <td>0</td>
                <td><span class="badge-sm badge-penuh">Penuh</span></td>
                <td>
                    <button class="btn-action" onclick="editProperti('Ruko Griya Kinasih 01','Ruko','Rp35.000.000 / tahun',4,0,'Penuh')">Edit</button>
                    <button class="btn-action red" onclick="hapusRow(this)">Hapus</button>
                </td>
            </tr>
            <tr data-tipe="Ruko" data-status="Tersedia">
                <td><div class="td-name">Ruko Griya Kinasih 02</div><div class="td-sub">Brebes</div></td>
                <td>Ruko</td>
                <td>Rp40.000.000 / tahun</td>
                <td>3</td>
                <td>1</td>
                <td><span class="badge-sm badge-tersedia">Tersedia</span></td>
                <td>
                    <button class="btn-action" onclick="editProperti('Ruko Griya Kinasih 02','Ruko','Rp40.000.000 / tahun',3,1,'Tersedia')">Edit</button>
                    <button class="btn-action red" onclick="hapusRow(this)">Hapus</button>
                </td>
            </tr>
            <tr data-tipe="Kos" data-status="Tersedia">
                <td><div class="td-name">Kos Griya Kinasih C</div><div class="td-sub">Brebes</div></td>
                <td>Kos</td>
                <td>Rp1.100.000 / bulan</td>
                <td>8</td>
                <td>3</td>
                <td><span class="badge-sm badge-tersedia">Tersedia</span></td>
                <td>
                    <button class="btn-action" onclick="editProperti('Kos Griya Kinasih C','Kos','Rp1.100.000 / bulan',8,3,'Tersedia')">Edit</button>
                    <button class="btn-action red" onclick="hapusRow(this)">Hapus</button>
                </td>
            </tr>
        </tbody>
    </table></div>

    <div class="pagination">
        <span>Menampilkan 1-5 dari 5 properti</span>
        <div class="pagination-pages">
            <button class="active">1</button>
        </div>
    </div>
</div>

{{-- Modal Tambah Properti (Sesuai TAMBAH PROPERTI.png) --}}
<div class="modal-overlay" id="modal-tambah-properti">
    <div class="modal-card">
        <div class="modal-header">
            <h2 class="modal-title">Tambah Properti</h2>
            <button class="modal-close" onclick="closeModal('modal-tambah-properti')">&times;</button>
        </div>
        <div class="modal-field">
            <label>Nama Properti</label>
            <input type="text" placeholder="Nama properti">
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Tipe</label>
                <div class="custom-dropdown" style="width:100%" id="modal-add-tipe">
                    <div class="custom-dropdown-trigger" style="width:100%;height:44px"><span id="modal-add-tipe-label">Kos</span></div>
                    <div class="custom-dropdown-menu">
                        <button class="selected" onclick="selectDropdown('modal-add-tipe','modal-add-tipe-label','Kos')">Kos</button>
                        <button onclick="selectDropdown('modal-add-tipe','modal-add-tipe-label','Ruko')">Ruko</button>
                    </div>
                </div>
            </div>
            <div class="modal-field">
                <label>Lokasi</label>
                <input type="text" value="Brebes" placeholder="Brebes">
            </div>
        </div>
        <div class="modal-field">
            <label>Harga</label>
            <input type="text" placeholder="Contoh: Rp1.200.000 / bulan">
        </div>
        <div class="modal-row-3">
            <div class="modal-field">
                <label>Total Unit</label>
                <input type="number" placeholder="10">
            </div>
            <div class="modal-field">
                <label>Tersedia</label>
                <input type="number" placeholder="4">
            </div>
            <div class="modal-field">
                <label>Status</label>
                <div class="custom-dropdown" style="width:100%" id="modal-add-status">
                    <div class="custom-dropdown-trigger" style="width:100%;height:44px"><span id="modal-add-status-label">Tersedia</span></div>
                    <div class="custom-dropdown-menu">
                        <button class="selected" onclick="selectDropdown('modal-add-status','modal-add-status-label','Tersedia')">Tersedia</button>
                        <button onclick="selectDropdown('modal-add-status','modal-add-status-label','Penuh')">Penuh</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-field">
            <label>Fasilitas</label>
            <div class="facility-chips">
                <span class="facility-chip">Kamar mandi <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
                <span class="facility-chip">Wi-Fi <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
                <span class="facility-chip">AC <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
                <span class="facility-chip">Kasur <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
                <span class="facility-chip">Water heater <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
            </div>
            <div style="font-size:12px;font-weight:600;color:#344054;margin-top:12px">Pilih fasilitas lainnya</div>
            <div class="facility-list">
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> Kamar mandi</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> Wi-Fi</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> AC</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> Kasur</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> Water heater</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check"></div> Lemari</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check"></div> Meja belajar</div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-tambah-properti')">Batal</button>
            <button class="btn-admin-primary" onclick="closeModal('modal-tambah-properti')">Simpan</button>
        </div>
    </div>
</div>

{{-- Modal Edit Properti (Sesuai EDIT PROPERTI.png) --}}
<div class="modal-overlay" id="modal-edit-properti">
    <div class="modal-card">
        <div class="modal-header">
            <h2 class="modal-title">Edit Properti</h2>
            <button class="modal-close" onclick="closeModal('modal-edit-properti')">&times;</button>
        </div>
        <div class="modal-field">
            <label>Nama Properti</label>
            <input type="text" id="edit-nama" value="Kos Griya Kinasih A">
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Tipe</label>
                <div class="custom-dropdown" style="width:100%" id="modal-edit-tipe">
                    <div class="custom-dropdown-trigger" style="width:100%;height:44px"><span id="modal-edit-tipe-label">Kos</span></div>
                    <div class="custom-dropdown-menu">
                        <button class="selected" onclick="selectDropdown('modal-edit-tipe','modal-edit-tipe-label','Kos')">Kos</button>
                        <button onclick="selectDropdown('modal-edit-tipe','modal-edit-tipe-label','Ruko')">Ruko</button>
                    </div>
                </div>
            </div>
            <div class="modal-field">
                <label>Lokasi</label>
                <input type="text" id="edit-lokasi" value="Brebes">
            </div>
        </div>
        <div class="modal-field">
            <label>Harga</label>
            <input type="text" id="edit-harga" value="Rp1.200.000 / bulan">
        </div>
        <div class="modal-row-3">
            <div class="modal-field">
                <label>Total Unit</label>
                <input type="number" id="edit-unit" value="12">
            </div>
            <div class="modal-field">
                <label>Tersedia</label>
                <input type="number" id="edit-tersedia" value="4">
            </div>
            <div class="modal-field">
                <label>Status</label>
                <div class="custom-dropdown" style="width:100%" id="modal-edit-status">
                    <div class="custom-dropdown-trigger" style="width:100%;height:44px"><span id="modal-edit-status-label">Tersedia</span></div>
                    <div class="custom-dropdown-menu">
                        <button class="selected" onclick="selectDropdown('modal-edit-status','modal-edit-status-label','Tersedia')">Tersedia</button>
                        <button onclick="selectDropdown('modal-edit-status','modal-edit-status-label','Penuh')">Penuh</button>
                    </div>
                </div>
            </div>
        </div>
        <div class="modal-field">
            <label>Fasilitas</label>
            <div class="facility-chips">
                <span class="facility-chip">Kamar mandi <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
                <span class="facility-chip">Wi-Fi <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
                <span class="facility-chip">AC <button class="facility-chip-remove" onclick="this.parentElement.remove()">&times;</button></span>
            </div>
            <div style="font-size:12px;font-weight:600;color:#344054;margin-top:12px">Pilih fasilitas lainnya</div>
            <div class="facility-list">
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> Kamar mandi</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> Wi-Fi</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check checked"></div> AC</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check"></div> Kasur</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check"></div> Water heater</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check"></div> Lemari</div>
                <div class="facility-item" onclick="toggleFacilityItem(this)"><div class="check"></div> Meja belajar</div>
            </div>
        </div>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-edit-properti')">Batal</button>
            <button class="btn-admin-primary" onclick="closeModal('modal-edit-properti')">Simpan</button>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
function filterProperti() {
    const q = document.getElementById('search-properti').value.toLowerCase();
    const tipe = document.getElementById('label-tipe').textContent;
    const status = document.getElementById('label-status').textContent;
    const rows = document.querySelectorAll('#properti-table tbody tr');

    rows.forEach(tr => {
        const text = tr.textContent.toLowerCase();
        const rTipe = tr.getAttribute('data-tipe');
        const rStatus = tr.getAttribute('data-status');

        const matchQ = !q || text.includes(q);
        const matchTipe = (tipe === 'Semua Tipe' || rTipe === tipe);
        const matchStatus = (status === 'Semua Status' || rStatus === status);

        tr.style.display = (matchQ && matchTipe && matchStatus) ? '' : 'none';
    });
}

function editProperti(nama, tipe, harga, unit, tersedia, status) {
    document.getElementById('edit-nama').value = nama;
    document.getElementById('modal-edit-tipe-label').textContent = tipe;
    document.getElementById('edit-harga').value = harga;
    document.getElementById('edit-unit').value = unit;
    document.getElementById('edit-tersedia').value = tersedia;
    document.getElementById('modal-edit-status-label').textContent = status;
    openModal('modal-edit-properti');
}

function hapusRow(btn) {
    if (confirm('Hapus properti ini?')) {
        const row = btn.closest('tr');
        row.remove();
    }
}

function toggleFacilityItem(el) {
    const check = el.querySelector('.check');
    check.classList.toggle('checked');
}
</script>
@endpush
