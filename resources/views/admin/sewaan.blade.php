@extends('layouts.admin')
@section('title','Kelola Sewaan - Admin Griya Kinasih')

@push('css')
<style>
.btn-action-stop { border-color:#d92d20!important; color:#d92d20!important; position:relative; overflow:hidden; transition:all .2s; }
.btn-action-stop.holding { background:#fee4e2!important; }
.btn-action-stop.holding::after { content:''; position:absolute; left:0; bottom:0; height:3px; background:#d92d20; animation:stopProgress 1.5s linear forwards; }
@keyframes stopProgress { from{width:0} to{width:100%} }
.btn-admin-danger { height:40px; padding:0 18px; border:none; border-radius:8px; background:#d92d20; color:#fff; font-size:13px; font-weight:600; font-family:inherit; cursor:pointer; }
.btn-admin-danger:hover { background:#b42318; }
</style>
@endpush

@section('content')
<div id="gk-admin-sewaan">
    <div class="admin-page-label">ADMIN</div>
    <h1 class="admin-page-title">Kelola Sewaan</h1>
    <p class="admin-page-sub">Kelola data penghuni dan periode sewa.</p>

    <div class="data-panel">
        <div class="data-panel-header">
            <div class="data-panel-title">Data Penyewa</div>
            <div class="data-filters">
                <input type="text" id="search-penyewa" class="search-input" placeholder="Cari penyewa atau properti...">
                <div class="custom-dropdown" id="dropdown-sewaan-status">
                    <div class="custom-dropdown-trigger"><span id="label-sewaan-status">Semua Status</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua Status</button>
                        <button type="button" data-val="pembayaran">Menunggu Pembayaran</button>
                        <button type="button" data-val="menunggu">Akan Aktif</button>
                        <button type="button" data-val="aktif">Aktif</button>
                        <button type="button" data-val="selesai">Selesai</button>
                        <button type="button" data-val="batal">Batal</button>
                        <button type="button" data-val="dihentikan">Dihentikan</button>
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
            <tbody id="gk-as-tbody">
                <tr><td colspan="6" style="text-align:center;padding:32px;color:#667085">Memuat data sewaan...</td></tr>
            </tbody>
        </table></div>

        <div class="pagination">
            <span id="gk-as-count">0 sewaan</span>
        </div>
    </div>

    {{-- Modal Detail Penyewa --}}
    <div class="modal-overlay" id="modal-detail-penyewa">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title">Detail Penyewa</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-detail-penyewa')">&times;</button>
            </div>
            <div class="modal-field"><label>ID Sewaan</label><input type="text" id="det-id" readonly></div>
            <div class="modal-row">
                <div class="modal-field"><label>Nama Lengkap</label><input type="text" id="det-nama" readonly></div>
                <div class="modal-field"><label>No. WhatsApp</label><input type="text" id="det-wa" readonly></div>
            </div>
            <div class="modal-field"><label>Properti</label><input type="text" id="det-properti" readonly></div>
            <div class="modal-row">
                <div class="modal-field"><label>Tipe</label><input type="text" id="det-tipe" readonly></div>
                <div class="modal-field"><label>Status</label><input type="text" id="det-status" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>Periode Sewa</label><input type="text" id="det-periode" readonly></div>
                <div class="modal-field"><label>Harga / Periode</label><input type="text" id="det-harga" readonly></div>
            </div>
            <div class="modal-field" id="det-reason-wrap" style="display:none"><label>Alasan Penghentian</label><input type="text" id="det-reason" readonly></div>
            <div class="modal-footer">
                <button type="button" class="btn-admin-outline" onclick="closeModal('modal-detail-penyewa')">Tutup</button>
            </div>
        </div>
    </div>

    {{-- Modal Stop Sewaan --}}
    <div class="modal-overlay" id="modal-stop-sewaan">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title" style="color:#d92d20">Hentikan Sewaan</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-stop-sewaan')">&times;</button>
            </div>
            <input type="hidden" id="stop-rental-id">
            <div class="modal-field"><label>Nama Penyewa</label><input type="text" id="stop-nama" readonly></div>
            <div class="modal-field"><label>Properti</label><input type="text" id="stop-properti" readonly></div>
            <div class="modal-field">
                <label>Alasan Penghentian <span style="color:#d92d20">*</span></label>
                <textarea id="stop-alasan" rows="3" placeholder="Masukkan alasan penghentian sewaan (min 5 karakter)..." style="width:100%;border:1px solid #d0d5dd;border-radius:8px;padding:10px 12px;font-family:inherit"></textarea>
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#344054;margin-top:8px;cursor:pointer">
                <input type="checkbox" id="stop-inspect" checked>
                Set status properti menjadi "Perlu Pemeriksaan" setelah dihentikan
            </label>
            <div class="modal-footer">
                <button type="button" class="btn-admin-outline" onclick="closeModal('modal-stop-sewaan')">Batal</button>
                <button type="button" class="btn-admin-danger" id="gk-as-confirm-stop">Konfirmasi Stop</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-sewaan', function () {
        var tbody = document.getElementById('gk-as-tbody');
        var allRentals = [];
        var filterStatus = '';
        var filterSearch = '';
        var holdTimer = null;

        function renderTable() {
            var rows = allRentals.filter(function (r) {
                if (filterStatus && r.status !== filterStatus) return false;
                if (filterSearch) {
                    var q = filterSearch.toLowerCase();
                    var uname = (r.user && r.user.name || '').toLowerCase();
                    var pname = (r.property && r.property.name || '').toLowerCase();
                    var id = (r.id || '').toLowerCase();
                    if (uname.indexOf(q) === -1 && pname.indexOf(q) === -1 && id.indexOf(q) === -1) return false;
                }
                return true;
            });

            document.getElementById('gk-as-count').textContent = 'Menampilkan ' + rows.length + ' sewaan';
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="6" style="text-align:center;padding:32px;color:#667085">Belum ada data sewaan.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(function (r) {
                var u = r.user || {};
                var p = r.property || {};
                var m = GK.rentalStatusMeta(r.status);
                var canStop = ['aktif', 'menunggu', 'pembayaran'].indexOf(r.status) !== -1;
                var canBill = r.status === 'aktif';
                return '<tr>' +
                    '<td><div class="td-name">' + GK.esc(u.name || '-') + '</div><div class="td-sub">' + GK.esc(u.phone_number || u.email || '-') + '</div></td>' +
                    '<td>' + GK.esc(p.name || '-') + '</td>' +
                    '<td>' + (p.type === 'ruko' ? 'Ruko' : 'Kos') + '</td>' +
                    '<td>' + GK.esc(GK.shortDate(r.start_date)) + ' - ' + GK.esc(GK.shortDate(r.end_date)) + '</td>' +
                    '<td><span class="badge-sm" style="background:' + m.bg + ';color:' + m.color + '">' + GK.esc(m.label) + '</span></td>' +
                    '<td>' +
                        '<button type="button" class="btn-action" data-det-id="' + GK.esc(r.id) + '">Detail</button> ' +
                        (canBill ? '<button type="button" class="btn-action" data-bill-id="' + GK.esc(r.id) + '">+ Tagihan</button> ' : '') +
                        (canStop ? '<button type="button" class="btn-action btn-action-stop" data-stop-id="' + GK.esc(r.id) + '" title="Tahan 1.5 detik untuk menghentikan">Stop</button>' : '') +
                    '</td>' +
                '</tr>';
            }).join('');

            tbody.querySelectorAll('[data-det-id]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var r = allRentals.find(function (x) { return x.id === b.dataset.detId; });
                    if (!r) return;
                    var u = r.user || {};
                    var p = r.property || {};
                    document.getElementById('det-id').value = r.id;
                    document.getElementById('det-nama').value = u.name || '-';
                    document.getElementById('det-wa').value = u.phone_number || u.email || '-';
                    document.getElementById('det-properti').value = p.name || '-';
                    document.getElementById('det-tipe').value = p.type === 'ruko' ? 'Ruko' : 'Kos';
                    document.getElementById('det-status').value = GK.rentalStatusMeta(r.status).label;
                    document.getElementById('det-periode').value = GK.shortDate(r.start_date) + ' - ' + GK.shortDate(r.end_date);
                    document.getElementById('det-harga').value = GK.rupiah(p.price);
                    var rw = document.getElementById('det-reason-wrap');
                    if (r.termination_reason) {
                        rw.style.display = 'block';
                        document.getElementById('det-reason').value = r.termination_reason;
                    } else {
                        rw.style.display = 'none';
                    }
                    openModal('modal-detail-penyewa');
                });
            });

            tbody.querySelectorAll('[data-bill-id]').forEach(function (b) {
                b.addEventListener('click', async function () {
                    b.disabled = true;
                    var res = await GK.api('/rentals/' + encodeURIComponent(b.dataset.billId) + '/generate-next-bill', { method: 'POST' });
                    b.disabled = false;
                    if (res.ok) GK.toast(res.message || 'Tagihan diterbitkan.', 'success');
                    else GK.toast(GK.firstError(res), 'error');
                });
            });

            tbody.querySelectorAll('[data-stop-id]').forEach(function (b) {
                function cancelHold() {
                    clearTimeout(holdTimer);
                    b.classList.remove('holding');
                }
                b.addEventListener('mousedown', function () {
                    var r = allRentals.find(function (x) { return x.id === b.dataset.stopId; });
                    if (!r) return;
                    b.classList.add('holding');
                    holdTimer = setTimeout(function () {
                        b.classList.remove('holding');
                        document.getElementById('stop-rental-id').value = r.id;
                        document.getElementById('stop-nama').value = (r.user && r.user.name) || '-';
                        document.getElementById('stop-properti').value = (r.property && r.property.name) || '-';
                        document.getElementById('stop-alasan').value = '';
                        openModal('modal-stop-sewaan');
                    }, 1500);
                });
                b.addEventListener('mouseup', cancelHold);
                b.addEventListener('mouseleave', cancelHold);
                b.addEventListener('click', function () {
                    // Fallback accessible click info
                    if (!b.classList.contains('holding')) {
                        GK.toast('Tahan tombol Stop selama 1,5 detik untuk membuka konfirmasi.', 'info');
                    }
                });
            });
        }

        document.getElementById('gk-as-confirm-stop').addEventListener('click', async function () {
            var id = document.getElementById('stop-rental-id').value;
            var reason = document.getElementById('stop-alasan').value.trim();
            var inspect = document.getElementById('stop-inspect').checked;
            if (reason.length < 5) {
                GK.toast('Alasan penghentian minimal 5 karakter.', 'error');
                return;
            }
            this.disabled = true;
            var res = await GK.api('/rentals/' + encodeURIComponent(id) + '/terminate', {
                method: 'POST',
                body: { reason: reason, inspect_unit: inspect }
            });
            this.disabled = false;
            if (res.ok) {
                closeModal('modal-stop-sewaan');
                GK.toast('Sewaan berhasil dihentikan.', 'success');
                loadRentals();
            } else {
                GK.toast(GK.firstError(res), 'error');
            }
        });

        async function loadRentals() {
            var res = await GK.api('/rentals?per_page=50');
            allRentals = (res.ok && res.data && res.data.data) ? res.data.data : [];
            renderTable();
        }

        document.getElementById('search-penyewa').addEventListener('input', function () {
            filterSearch = this.value.trim();
            renderTable();
        });
        document.querySelectorAll('#dropdown-sewaan-status .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-sewaan-status', 'label-sewaan-status', b.textContent, function () {
                    filterStatus = b.dataset.val || '';
                    renderTable();
                });
            });
        });

        loadRentals();
    });
})();
</script>
@endpush
