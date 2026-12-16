@extends('layouts.admin')
@section('title','Kelola Waiting List - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-wl">
    <div class="admin-header-flex">
        <div>
            <div class="admin-page-label">ADMIN</div>
            <h1 class="admin-page-title">Kelola Waiting List</h1>
            <p class="admin-page-sub">Lihat pengguna yang menunggu properti tertentu.</p>
        </div>
        <button type="button" class="btn-admin-primary" id="btn-kirim-notif-semua">Kirim Notifikasi Semua</button>
    </div>

    <div class="data-panel">
        <div class="data-panel-header">
            <div class="data-panel-title">Data Waiting List</div>
            <div class="data-filters">
                <input type="text" id="search-wl" class="search-input" placeholder="Cari nama atau properti...">
                <div class="custom-dropdown" id="dropdown-wl-status">
                    <div class="custom-dropdown-trigger"><span id="label-wl-status">Semua status</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua status</button>
                        <button type="button" data-val="menunggu">Menunggu</button>
                        <button type="button" data-val="ditawarkan">Ditawarkan</button>
                        <button type="button" data-val="dikonfirmasi">Dikonfirmasi</button>
                        <button type="button" data-val="kedaluwarsa">Kedaluwarsa</button>
                        <button type="button" data-val="batal">Batal</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-wrap"><table class="data-table" id="wl-table">
            <thead>
                <tr>
                    <th>NAMA / KONTAK</th>
                    <th>PROPERTI YANG DIMINATI</th>
                    <th>TANGGAL MASUK</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody id="gk-awl-tbody">
                <tr><td colspan="5" style="text-align:center;padding:32px;color:#667085">Memuat waiting list...</td></tr>
            </tbody>
        </table></div>

        <div class="pagination">
            <span id="gk-awl-count">0 antrian</span>
        </div>
    </div>

    <div class="modal-overlay" id="modal-detail-wl">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title">Detail Waiting List</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-detail-wl')">&times;</button>
            </div>
            <input type="hidden" id="wl-edit-id">
            <div class="modal-row">
                <div class="modal-field"><label>Nama Pengguna</label><input type="text" id="wl-nama" readonly></div>
                <div class="modal-field"><label>Kontak</label><input type="text" id="wl-kontak" readonly></div>
            </div>
            <div class="modal-field"><label>Properti</label><input type="text" id="wl-properti" readonly></div>
            <div class="modal-row">
                <div class="modal-field"><label>Tanggal Daftar</label><input type="text" id="wl-tanggal" readonly></div>
                <div class="modal-field">
                    <label>Ubah Status</label>
                    <select id="wl-status-select" style="width:100%;height:42px;border:1px solid #d0d5dd;border-radius:8px;padding:0 12px;font-family:inherit">
                        <option value="menunggu">Menunggu</option>
                        <option value="ditawarkan">Ditawarkan</option>
                        <option value="dikonfirmasi">Dikonfirmasi</option>
                        <option value="kedaluwarsa">Kedaluwarsa</option>
                        <option value="batal">Batal</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn-admin-outline" onclick="closeModal('modal-detail-wl')">Tutup</button>
                <button type="button" class="btn-admin-primary" id="wl-save-status">Simpan Status</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-wl', function () {
        var tbody = document.getElementById('gk-awl-tbody');
        var allWL = [];
        var filterStatus = '';
        var filterSearch = '';

        function renderTable() {
            var rows = allWL.filter(function (w) {
                if (filterStatus && w.status !== filterStatus) return false;
                if (filterSearch) {
                    var q = filterSearch.toLowerCase();
                    var un = (w.user && w.user.name || '').toLowerCase();
                    var pn = (w.property && w.property.name || '').toLowerCase();
                    if (un.indexOf(q) === -1 && pn.indexOf(q) === -1) return false;
                }
                return true;
            });

            document.getElementById('gk-awl-count').textContent = 'Menampilkan ' + rows.length + ' antrean';
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="5" style="text-align:center;padding:32px;color:#667085">Belum ada pendaftar waiting list.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(function (w) {
                var u = w.user || {};
                var p = w.property || {};
                var wm = GK.wlStatusMeta(w.status);
                return '<tr>' +
                    '<td><div class="td-name">' + GK.esc(u.name || '-') + '</div><div class="td-sub">' + GK.esc(u.phone_number || u.email || '-') + '</div></td>' +
                    '<td>' + GK.esc(p.name || '-') + '</td>' +
                    '<td>' + GK.esc(GK.shortDate(w.created_at)) + '</td>' +
                    '<td><span class="badge-sm" style="background:' + wm.bg + ';color:' + wm.color + '">' + GK.esc(wm.short) + '</span></td>' +
                    '<td>' +
                        '<button type="button" class="btn-action" data-det-wl="' + GK.esc(w.id) + '">Detail / Status</button> ' +
                        '<button type="button" class="btn-action" data-not-wl="' + GK.esc(w.id) + '">Notifikasi</button>' +
                    '</td>' +
                '</tr>';
            }).join('');

            tbody.querySelectorAll('[data-det-wl]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var w = allWL.find(function (x) { return x.id === btn.dataset.detWl; });
                    if (!w) return;
                    document.getElementById('wl-edit-id').value = w.id;
                    document.getElementById('wl-nama').value = (w.user && w.user.name) || '-';
                    document.getElementById('wl-kontak').value = (w.user && (w.user.phone_number || w.user.email)) || '-';
                    document.getElementById('wl-properti').value = (w.property && w.property.name) || '-';
                    document.getElementById('wl-tanggal').value = GK.date(w.created_at);
                    document.getElementById('wl-status-select').value = w.status;
                    openModal('modal-detail-wl');
                });
            });

            tbody.querySelectorAll('[data-not-wl]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    btn.disabled = true;
                    var res = await GK.api('/waiting-lists/' + encodeURIComponent(btn.dataset.notWl) + '/notify', { method: 'POST' });
                    btn.disabled = false;
                    if (res.ok) {
                        var st = res.data && res.data.whatsapp_status;
                        var tType = (st === 'failed' || st === 'partial') ? 'error' : ((st === 'disabled' || st === 'no_phone') ? 'info' : 'success');
                        GK.toast(res.message || 'Notifikasi dikirim.', tType);
                    } else {
                        GK.toast(GK.firstError(res), 'error');
                    }
                });
            });
        }

        document.getElementById('wl-save-status').addEventListener('click', async function () {
            var id = document.getElementById('wl-edit-id').value;
            var status = document.getElementById('wl-status-select').value;
            this.disabled = true;
            var res = await GK.api('/waiting-lists/' + encodeURIComponent(id), {
                method: 'PATCH',
                body: { status: status }
            });
            this.disabled = false;
            if (res.ok) {
                closeModal('modal-detail-wl');
                GK.toast('Status waiting list diperbarui.', 'success');
                loadWL();
            } else {
                GK.toast(GK.firstError(res), 'error');
            }
        });

        document.getElementById('btn-kirim-notif-semua').addEventListener('click', async function () {
            this.disabled = true;
            var res = await GK.api('/waiting-lists/notify-all', { method: 'POST' });
            this.disabled = false;
            if (res.ok) {
                var st = res.data && res.data.whatsapp_status;
                var tType = (st === 'failed' || st === 'partial') ? 'error' : ((st === 'disabled' || st === 'no_phone') ? 'info' : 'success');
                GK.toast(res.message || 'Broadcast terkirim.', tType);
            } else {
                GK.toast(GK.firstError(res), res.status === 404 ? 'info' : 'error');
            }
        });

        async function loadWL() {
            var res = await GK.api('/waiting-lists?per_page=50');
            allWL = (res.ok && res.data && res.data.data) ? res.data.data : [];
            renderTable();
        }

        document.getElementById('search-wl').addEventListener('input', function () {
            filterSearch = this.value.trim();
            renderTable();
        });
        document.querySelectorAll('#dropdown-wl-status .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-wl-status', 'label-wl-status', b.textContent, function () {
                    filterStatus = b.dataset.val || '';
                    renderTable();
                });
            });
        });

        loadWL();
    });
})();
</script>
@endpush
