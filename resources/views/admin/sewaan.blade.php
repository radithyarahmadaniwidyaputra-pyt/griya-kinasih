@extends('layouts.admin')
@section('title','Kelola Sewaan - Admin Griya Kinasih')

@push('css')
<style>
.btn-action-stop { border-color:#d92d20!important; color:#d92d20!important; transition:all .2s; }
.btn-action-stop:hover { background:#fef2f2!important; }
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
        <div class="modal-card" style="max-width:620px;max-height:90vh;overflow-y:auto">
            <div class="modal-header">
                <h2 class="modal-title">Detail Penyewa</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-detail-penyewa')">&times;</button>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>ID Sewaan</label><input type="text" id="det-id" readonly></div>
                <div class="modal-field"><label>Status Penyewa</label><input type="text" id="det-tenant-status" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>Nama Lengkap</label><input type="text" id="det-nama" readonly></div>
                <div class="modal-field"><label>No. WhatsApp / Email</label><input type="text" id="det-wa" readonly></div>
            </div>
            <div class="modal-field"><label>Properti</label><input type="text" id="det-properti" readonly></div>
            <div class="modal-row">
                <div class="modal-field"><label>Tipe</label><input type="text" id="det-tipe" readonly></div>
                <div class="modal-field"><label>Status Sewaan</label><input type="text" id="det-status" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>Periode Sewa</label><input type="text" id="det-periode" readonly></div>
                <div class="modal-field"><label>Harga / Periode</label><input type="text" id="det-harga" readonly></div>
            </div>
            <div class="modal-field" id="det-reason-wrap" style="display:none"><label>Alasan Penghentian</label><input type="text" id="det-reason" readonly></div>
            <div class="modal-field" id="det-term-at-wrap" style="display:none"><label>Waktu Penghentian</label><input type="text" id="det-term-at" readonly></div>
            <div class="modal-field" style="margin-top:18px">
                <label>Riwayat Tagihan &amp; Pembayaran / Invoice A4</label>
                <div id="det-history-wrap" style="border:1px solid #eceef2;border-radius:8px;padding:10px 12px;background:#f9fafb;font-size:12px;color:#475467;display:flex;flex-direction:column;gap:8px">-</div>
            </div>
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
                <textarea id="stop-alasan" rows="3" placeholder="Masukkan alasan penghentian sewaan (wajib, minimal 5 karakter)..." style="width:100%;border:1px solid #d0d5dd;border-radius:8px;padding:10px 12px;font-family:inherit"></textarea>
                <div id="stop-alasan-err" role="alert" style="display:none;color:#b42318;font-size:12px;margin-top:4px;font-weight:500"></div>
            </div>
            <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#344054;margin-top:8px;cursor:pointer">
                <input type="checkbox" id="stop-inspect" checked>
                Set status unit / properti menjadi "Perlu Pemeriksaan" setelah dihentikan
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

        function renderDetailHistory(r) {
            var wrap = document.getElementById('det-history-wrap');
            var bills = Array.isArray(r.bills) ? r.bills : [];
            if (!bills.length) {
                wrap.innerHTML = '<div style="color:#667085">Belum ada tagihan maupun pembayaran tercatat.</div>';
                return;
            }
            wrap.innerHTML = bills.map(function (b) {
                var bm = GK.billStatusMeta(b.status);
                var pays = Array.isArray(b.payments) ? b.payments : [];
                var payHtml = pays.length
                    ? pays.map(function (py) {
                        var pm = GK.paymentStatusMeta(py.status);
                        var canInvoice = py.status === 'berhasil';
                        var invUrl = '/pembayaran/' + encodeURIComponent(py.id) + '/invoice';
                        var invActions = canInvoice
                            ? ('<span style="display:flex;gap:6px;flex-wrap:wrap">' +
                                '<a href="' + invUrl + '" target="_blank" class="btn-action" style="text-decoration:none">Pratinjau / Cetak Invoice</a>' +
                                '<a href="' + invUrl + '?format=pdf" class="btn-action" style="text-decoration:none">Unduh PDF</a>' +
                              '</span>')
                            : '';
                        return '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-top:6px;padding-top:6px;border-top:1px dashed #e4e7ec">' +
                            '<span>' + GK.esc(py.id) + ' (' + GK.esc((py.payment_type || 'Midtrans').toUpperCase()) + ') · <strong style="color:' + pm.color + '">' + GK.esc(pm.label) + '</strong></span>' +
                            invActions +
                        '</div>';
                    }).join('')
                    : '<div style="margin-top:4px;color:#667085">Belum ada transaksi pembayaran pada tagihan ini.</div>';

                return '<div style="background:#fff;border:1px solid #eceef2;border-radius:6px;padding:8px 10px">' +
                    '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap">' +
                        '<strong>Tagihan ' + GK.esc(b.id) + ' (' + GK.esc(GK.shortDate(b.period_start)) + ' - ' + GK.esc(GK.shortDate(b.period_end)) + ')</strong>' +
                        '<span style="color:' + bm.color + ';font-weight:600">' + GK.esc(GK.rupiah(b.amount)) + ' · ' + GK.esc(bm.label) + '</span>' +
                    '</div>' +
                    payHtml +
                '</div>';
            }).join('');
        }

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
                        (canStop ? '<button type="button" class="btn-action btn-action-stop" data-stop-id="' + GK.esc(r.id) + '">Stop</button>' : '') +
                    '</td>' +
                '</tr>';
            }).join('');

            tbody.querySelectorAll('[data-det-id]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var r = allRentals.find(function (x) { return x.id === b.dataset.detId; });
                    if (!r) return;
                    var u = r.user || {};
                    var p = r.property || {};
                    var tenantStatus = (r.status === 'aktif') ? 'Aktif' : ((r.status === 'dihentikan' || r.status === 'selesai' || r.status === 'batal') ? 'Nonaktif' : 'Menunggu Aktivasi');
                    document.getElementById('det-id').value = r.id;
                    document.getElementById('det-tenant-status').value = tenantStatus;
                    document.getElementById('det-nama').value = u.name || '-';
                    document.getElementById('det-wa').value = [u.phone_number, u.email].filter(Boolean).join(' / ') || '-';
                    document.getElementById('det-properti').value = p.name || '-';
                    document.getElementById('det-tipe').value = p.type === 'ruko' ? 'Ruko' : 'Kos';
                    document.getElementById('det-status').value = GK.rentalStatusMeta(r.status).label;
                    document.getElementById('det-periode').value = GK.shortDate(r.start_date) + ' - ' + GK.shortDate(r.end_date);
                    document.getElementById('det-harga').value = GK.rupiah(p.price);

                    var rw = document.getElementById('det-reason-wrap');
                    var tw = document.getElementById('det-term-at-wrap');
                    if (r.termination_reason) {
                        rw.style.display = 'block';
                        document.getElementById('det-reason').value = r.termination_reason;
                    } else {
                        rw.style.display = 'none';
                    }
                    if (r.terminated_at) {
                        tw.style.display = 'block';
                        document.getElementById('det-term-at').value = GK.dateTime(r.terminated_at);
                    } else {
                        tw.style.display = 'none';
                    }

                    renderDetailHistory(r);
                    openModal('modal-detail-penyewa');
                });
            });

            tbody.querySelectorAll('[data-bill-id]').forEach(function (b) {
                b.addEventListener('click', async function () {
                    b.disabled = true;
                    var res = await GK.api('/rentals/' + encodeURIComponent(b.dataset.billId) + '/generate-next-bill', { method: 'POST' });
                    b.disabled = false;
                    if (res.ok) {
                        GK.toast(res.message || 'Tagihan diterbitkan.', 'success');
                        loadRentals();
                    } else {
                        GK.toast(GK.firstError(res), 'error');
                    }
                });
            });

            tbody.querySelectorAll('[data-stop-id]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var r = allRentals.find(function (x) { return x.id === b.dataset.stopId; });
                    if (!r) return;
                    document.getElementById('stop-rental-id').value = r.id;
                    document.getElementById('stop-nama').value = (r.user && r.user.name) || '-';
                    document.getElementById('stop-properti').value = (r.property && r.property.name) || '-';
                    document.getElementById('stop-alasan').value = '';
                    var errEl = document.getElementById('stop-alasan-err');
                    if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }
                    document.getElementById('stop-inspect').checked = true;
                    openModal('modal-stop-sewaan');
                });
            });
        }

        document.getElementById('gk-as-confirm-stop').addEventListener('click', async function () {
            var id = document.getElementById('stop-rental-id').value;
            var reason = document.getElementById('stop-alasan').value.trim();
            var inspect = document.getElementById('stop-inspect').checked;
            var errEl = document.getElementById('stop-alasan-err');

            if (!reason) {
                if (errEl) { errEl.textContent = 'Alasan penghentian wajib diisi.'; errEl.style.display = 'block'; }
                GK.toast('Alasan penghentian wajib diisi.', 'error');
                return;
            }
            if (reason.length < 5) {
                if (errEl) { errEl.textContent = 'Alasan penghentian minimal 5 karakter.'; errEl.style.display = 'block'; }
                GK.toast('Alasan penghentian minimal 5 karakter.', 'error');
                return;
            }
            if (errEl) errEl.style.display = 'none';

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
                var msg = GK.firstError(res);
                if (errEl) { errEl.textContent = msg; errEl.style.display = 'block'; }
                GK.toast(msg, 'error');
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
