@extends('layouts.admin')
@section('title','Kelola Tagihan - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-tagihan">
    <div class="admin-page-label">ADMIN</div>
    <h1 class="admin-page-title">Kelola Tagihan</h1>
    <p class="admin-page-sub">Kelola tagihan dan jatuh tempo penghuni.</p>

    <div class="data-panel">
        <div class="data-panel-header">
            <div class="data-panel-title">Data Tagihan</div>
            <div class="data-filters">
                <input type="text" id="search-tagihan" class="search-input" placeholder="Cari penyewa, properti, atau ID...">
                <div class="custom-dropdown" id="dropdown-tagihan-status">
                    <div class="custom-dropdown-trigger"><span id="label-tagihan-status">Semua status</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua status</button>
                        <button type="button" data-val="menunggu">Menunggu</button>
                        <button type="button" data-val="lunas">Lunas</button>
                        <button type="button" data-val="terlambat">Terlambat</button>
                        <button type="button" data-val="batal">Dibatalkan</button>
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
            <tbody id="gk-at-tbody">
                <tr><td colspan="8" style="text-align:center;padding:32px;color:#667085">Memuat data tagihan...</td></tr>
            </tbody>
        </table></div>

        <div class="pagination">
            <span id="gk-at-count">0 tagihan</span>
        </div>
    </div>

    <div class="modal-overlay" id="modal-detail-tagihan">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title">Detail Tagihan</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-detail-tagihan')">&times;</button>
            </div>
            <input type="hidden" id="det-tag-raw-id">
            <div class="modal-row">
                <div class="modal-field"><label>ID Tagihan</label><input type="text" id="det-tag-id" readonly></div>
                <div class="modal-field"><label>Status</label><input type="text" id="det-tag-status" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>Penyewa</label><input type="text" id="det-tag-penyewa" readonly></div>
                <div class="modal-field"><label>Properti</label><input type="text" id="det-tag-properti" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>Periode</label><input type="text" id="det-tag-periode" readonly></div>
                <div class="modal-field"><label>Jatuh Tempo</label><input type="text" id="det-tag-tempo" readonly></div>
            </div>
            <div class="modal-field"><label>Jumlah Tagihan</label><input type="text" id="det-tag-jumlah" readonly style="font-weight:700;color:#1f653e"></div>
            <div class="modal-footer">
                <button type="button" class="btn-admin-outline" onclick="closeModal('modal-detail-tagihan')">Tutup</button>
                <button type="button" class="btn-admin-primary" id="btn-modal-remind" style="display:none">Kirim Pengingat</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-tagihan', function () {
        var tbody = document.getElementById('gk-at-tbody');
        var allBills = [];
        var filterStatus = '';
        var filterSearch = '';

        function resolveWaToastType(res) {
            var st = res && res.data && res.data.whatsapp_status;
            if (st === 'failed' || st === 'partial') return 'error';
            if (st === 'disabled' || st === 'no_phone') return 'info';
            return 'success';
        }

        async function sendRemind(billId, btn) {
            if (btn) btn.disabled = true;
            var res = await GK.api('/bills/' + encodeURIComponent(billId) + '/remind', { method: 'POST' });
            if (btn) btn.disabled = false;
            if (res.ok) GK.toast(res.message || 'Pengingat terkirim.', resolveWaToastType(res));
            else GK.toast(GK.firstError(res), 'error');
        }

        function renderTable() {
            var rows = allBills.filter(function (b) {
                if (filterStatus && b.status !== filterStatus) return false;
                if (filterSearch) {
                    var q = filterSearch.toLowerCase();
                    var uname = (b.rental && b.rental.user && b.rental.user.name || '').toLowerCase();
                    var pname = (b.rental && b.rental.property && b.rental.property.name || '').toLowerCase();
                    if ((b.id || '').toLowerCase().indexOf(q) === -1 && uname.indexOf(q) === -1 && pname.indexOf(q) === -1) return false;
                }
                return true;
            });

            document.getElementById('gk-at-count').textContent = 'Menampilkan ' + rows.length + ' tagihan';
            if (!rows.length) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:32px;color:#667085">Belum ada data tagihan.</td></tr>';
                return;
            }

            tbody.innerHTML = rows.map(function (b) {
                var r = b.rental || {};
                var u = r.user || {};
                var p = r.property || {};
                var bm = GK.billStatusMeta(b.status);
                var canRemind = b.status === 'menunggu' || b.status === 'terlambat';
                return '<tr>' +
                    '<td><strong style="color:#1f653e">' + GK.esc(b.id) + '</strong></td>' +
                    '<td>' + GK.esc(u.name || '-') + '</td>' +
                    '<td>' + GK.esc(p.name || '-') + '</td>' +
                    '<td>' + GK.esc(GK.shortDate(b.period_start)) + ' - ' + GK.esc(GK.shortDate(b.period_end)) + '</td>' +
                    '<td>' + GK.esc(GK.rupiah(b.amount)) + '</td>' +
                    '<td>' + GK.esc(GK.shortDate(b.due_date)) + '</td>' +
                    '<td><span class="badge-sm" style="background:' + bm.bg + ';color:' + bm.color + '">' + GK.esc(bm.label) + '</span></td>' +
                    '<td>' +
                        '<button type="button" class="btn-action" data-det-bill="' + GK.esc(b.id) + '">Detail</button> ' +
                        (canRemind ? '<button type="button" class="btn-action" data-rem-bill="' + GK.esc(b.id) + '">Kirim Pengingat</button>' : '') +
                    '</td>' +
                '</tr>';
            }).join('');

            tbody.querySelectorAll('[data-det-bill]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var b = allBills.find(function (x) { return x.id === btn.dataset.detBill; });
                    if (!b) return;
                    var r = b.rental || {};
                    document.getElementById('det-tag-raw-id').value = b.id;
                    document.getElementById('det-tag-id').value = b.id;
                    document.getElementById('det-tag-status').value = GK.billStatusMeta(b.status).label;
                    document.getElementById('det-tag-penyewa').value = (r.user && r.user.name) || '-';
                    document.getElementById('det-tag-properti').value = (r.property && r.property.name) || '-';
                    document.getElementById('det-tag-periode').value = GK.shortDate(b.period_start) + ' - ' + GK.shortDate(b.period_end);
                    document.getElementById('det-tag-tempo').value = GK.date(b.due_date);
                    document.getElementById('det-tag-jumlah').value = GK.rupiah(b.amount);
                    document.getElementById('btn-modal-remind').style.display = (b.status === 'menunggu' || b.status === 'terlambat') ? 'inline-flex' : 'none';
                    openModal('modal-detail-tagihan');
                });
            });

            tbody.querySelectorAll('[data-rem-bill]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    sendRemind(btn.dataset.remBill, btn);
                });
            });
        }

        document.getElementById('btn-modal-remind').addEventListener('click', function () {
            var id = document.getElementById('det-tag-raw-id').value;
            sendRemind(id, this);
        });

        async function loadBills() {
            var res = await GK.api('/bills?per_page=50');
            allBills = (res.ok && res.data && res.data.data) ? res.data.data : [];
            renderTable();
        }

        document.getElementById('search-tagihan').addEventListener('input', function () {
            filterSearch = this.value.trim();
            renderTable();
        });
        document.querySelectorAll('#dropdown-tagihan-status .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-tagihan-status', 'label-tagihan-status', b.textContent, function () {
                    filterStatus = b.dataset.val || '';
                    renderTable();
                });
            });
        });

        loadBills();
    });
})();
</script>
@endpush
