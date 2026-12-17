@extends('layouts.admin')
@section('title','Kelola Pembayaran - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-pembayaran">
    <div class="admin-header-flex">
        <div>
            <div class="admin-page-label">ADMIN</div>
            <h1 class="admin-page-title">Kelola Pembayaran</h1>
            <p class="admin-page-sub">Pantau transaksi pembayaran dari payment gateway Midtrans.</p>
        </div>
        <button type="button" class="btn-admin-outline" id="gk-apay-export">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export CSV
        </button>
    </div>

    <div class="data-panel">
        <div class="data-panel-header">
            <div class="data-panel-title">Data Pembayaran</div>
            <div class="data-filters">
                <input type="text" id="search-pembayaran" class="search-input" placeholder="Cari ID, penyewa, atau tagihan...">
                <div class="custom-dropdown" id="dropdown-pem-status">
                    <div class="custom-dropdown-trigger"><span id="label-pem-status">Semua Status</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua Status</button>
                        <button type="button" data-val="berhasil">Berhasil</button>
                        <button type="button" data-val="menunggu">Pending</button>
                        <button type="button" data-val="gagal">Gagal</button>
                        <button type="button" data-val="kedaluwarsa">Kedaluwarsa</button>
                        <button type="button" data-val="batal">Dibatalkan</button>
                    </div>
                </div>
                <div class="custom-dropdown" id="dropdown-pem-metode">
                    <div class="custom-dropdown-trigger"><span id="label-pem-metode">Semua Metode</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua Metode</button>
                        <button type="button" data-val="qris">QRIS</button>
                        <button type="button" data-val="bank_transfer">Virtual Account</button>
                        <button type="button" data-val="ewallet">E-Wallet</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-wrap"><table class="data-table" id="pembayaran-table">
            <thead>
                <tr>
                    <th>ID TRANSAKSI</th>
                    <th>PENYEWA</th>
                    <th>PROPERTI</th>
                    <th>TANGGAL</th>
                    <th>METODE</th>
                    <th>JUMLAH</th>
                    <th>STATUS</th>
                    <th>AKSI</th>
                </tr>
            </thead>
            <tbody id="gk-apay-tbody">
                <tr><td colspan="8" style="text-align:center;padding:32px;color:#667085">Memuat data pembayaran...</td></tr>
            </tbody>
        </table></div>

        <div class="pagination">
            <span id="gk-apay-count">0 transaksi</span>
        </div>
    </div>

    <div class="modal-overlay" id="modal-detail-transaksi">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title">Detail Transaksi</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-detail-transaksi')">&times;</button>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>ID Pembayaran</label><input type="text" id="det-tx-id" readonly></div>
                <div class="modal-field"><label>Status</label><input type="text" id="det-tx-status" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>ID Transaksi Midtrans</label><input type="text" id="det-tx-mid" readonly></div>
                <div class="modal-field"><label>ID Tagihan</label><input type="text" id="det-tx-bill" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>Penyewa</label><input type="text" id="det-tx-penyewa" readonly></div>
                <div class="modal-field"><label>Properti</label><input type="text" id="det-tx-properti" readonly></div>
            </div>
            <div class="modal-row">
                <div class="modal-field"><label>Tanggal</label><input type="text" id="det-tx-tanggal" readonly></div>
                <div class="modal-field"><label>Metode</label><input type="text" id="det-tx-metode" readonly></div>
            </div>
            <div class="modal-field"><label>Jumlah</label><input type="text" id="det-tx-jumlah" readonly style="font-weight:700;color:#1f653e"></div>
            <div class="modal-footer">
                <button type="button" class="btn-admin-outline" onclick="closeModal('modal-detail-transaksi')">Tutup</button>
                <a id="det-tx-invoice-link" href="#" target="_blank" class="btn-admin-primary" style="text-decoration:none;display:inline-flex;align-items:center">Cetak Invoice (A4)</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-pembayaran', function () {
        var tbody = document.getElementById('gk-apay-tbody');
        var allPays = [];
        var filterStatus = '';
        var filterMethod = '';
        var filterSearch = '';

        async function loadPayments() {
            var q = new URLSearchParams({ per_page: '50' });
            if (filterStatus) q.set('status', filterStatus);
            if (filterMethod) q.set('method', filterMethod);
            if (filterSearch) q.set('search', filterSearch);

            var res = await GK.api('/payments?' + q.toString());
            allPays = (res.ok && res.data && res.data.data) ? res.data.data : [];
            document.getElementById('gk-apay-count').textContent = 'Menampilkan ' + allPays.length + ' transaksi';

            if (!allPays.length) {
                tbody.innerHTML = '<tr><td colspan="8" style="text-align:center;padding:32px;color:#667085">Belum ada transaksi pembayaran.</td></tr>';
                return;
            }

            tbody.innerHTML = allPays.map(function (p) {
                var r = (p.bill && p.bill.rental) ? p.bill.rental : {};
                var u = r.user || {};
                var prop = r.property || {};
                var pm = GK.paymentStatusMeta(p.status);
                return '<tr>' +
                    '<td><strong style="color:#1f653e">' + GK.esc(p.id) + '</strong></td>' +
                    '<td>' + GK.esc(u.name || '-') + '</td>' +
                    '<td>' + GK.esc(prop.name || '-') + '</td>' +
                    '<td>' + GK.esc(GK.shortDate(p.settlement_time || p.transaction_time || p.created_at)) + '</td>' +
                    '<td><span class="badge-method">' + GK.esc((p.payment_type || 'Midtrans').toUpperCase()) + '</span></td>' +
                    '<td>' + GK.esc(GK.rupiah(p.amount)) + '</td>' +
                    '<td><span class="badge-sm" style="background:' + pm.bg + ';color:' + pm.color + '">' + GK.esc(pm.label) + '</span></td>' +
                    '<td>' +
                        '<button type="button" class="btn-action" data-det-pay="' + GK.esc(p.id) + '">Detail</button>' +
                        (p.status === 'berhasil' ? (' <a href="/pembayaran/' + encodeURIComponent(p.id) + '/invoice" target="_blank" class="btn-action" style="text-decoration:none">Cetak Invoice</a>') : '') +
                    '</td>' +
                '</tr>';
            }).join('');

            tbody.querySelectorAll('[data-det-pay]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var p = allPays.find(function (x) { return x.id === btn.dataset.detPay; });
                    if (!p) return;
                    var r = (p.bill && p.bill.rental) ? p.bill.rental : {};
                    var statusText = GK.paymentStatusMeta(p.status).label;
                    if (p.status === 'gagal' && p.midtrans_status === 'expire') {
                        statusText = 'Gagal (Melewati Batas 24 Jam)';
                    }
                    document.getElementById('det-tx-id').value = p.id;
                    document.getElementById('det-tx-status').value = statusText;
                    document.getElementById('det-tx-mid').value = p.transaction_id || '-';
                    document.getElementById('det-tx-bill').value = (p.bill && p.bill.id) || '-';
                    document.getElementById('det-tx-penyewa').value = (r.user && r.user.name) || '-';
                    document.getElementById('det-tx-properti').value = (r.property && r.property.name) || '-';
                    document.getElementById('det-tx-tanggal').value = GK.dateTime(p.settlement_time || p.transaction_time || p.created_at);
                    document.getElementById('det-tx-metode').value = (p.payment_type || 'Midtrans').toUpperCase();
                    document.getElementById('det-tx-jumlah').value = GK.rupiah(p.amount);
                    var invLinkEl = document.getElementById('det-tx-invoice-link');
                    if (invLinkEl) {
                        if (p.status === 'berhasil') {
                            invLinkEl.href = '/pembayaran/' + encodeURIComponent(p.id) + '/invoice';
                            invLinkEl.style.display = 'inline-flex';
                        } else {
                            invLinkEl.removeAttribute('href');
                            invLinkEl.style.display = 'none';
                        }
                    }
                    openModal('modal-detail-transaksi');
                });
            });
        }

        document.getElementById('gk-apay-export').addEventListener('click', function () {
            var q = new URLSearchParams();
            if (filterStatus) q.set('status', filterStatus);
            if (filterMethod) q.set('method', filterMethod);
            if (filterSearch) q.set('search', filterSearch);
            GK.download('/payments/export/csv?' + q.toString(), 'transaksi-pembayaran.csv');
        });

        var t = null;
        document.getElementById('search-pembayaran').addEventListener('input', function () {
            clearTimeout(t);
            var val = this.value.trim();
            t = setTimeout(function () { filterSearch = val; loadPayments(); }, 250);
        });
        document.querySelectorAll('#dropdown-pem-status .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-pem-status', 'label-pem-status', b.textContent, function () {
                    filterStatus = b.dataset.val || '';
                    loadPayments();
                });
            });
        });
        document.querySelectorAll('#dropdown-pem-metode .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-pem-metode', 'label-pem-metode', b.textContent, function () {
                    filterMethod = b.dataset.val || '';
                    loadPayments();
                });
            });
        });

        loadPayments();
    });
})();
</script>
@endpush
