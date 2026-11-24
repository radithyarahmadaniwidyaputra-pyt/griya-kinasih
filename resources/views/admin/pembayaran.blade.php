@extends('layouts.admin')
@section('title','Kelola Pembayaran - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Kelola Pembayaran</h1>
        <p class="admin-page-sub">Pantau transaksi pembayaran dari payment gateway.</p>
    </div>
    <button class="btn-admin-outline" onclick="exportCsv()">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
        Export CSV
    </button>
</div>

<div class="data-panel">
    <div class="data-panel-header">
        <div class="data-panel-title">Data Pembayaran</div>
        <div class="data-filters">
            <input type="text" id="search-pembayaran" class="search-input" placeholder="Cari data..." oninput="filterPembayaran()">
            <div class="custom-dropdown" id="dropdown-pem-status">
                <div class="custom-dropdown-trigger"><span id="label-pem-status">Semua Status</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-pem-status','label-pem-status','Semua Status',filterPembayaran)">Semua Status</button>
                    <button onclick="selectDropdown('dropdown-pem-status','label-pem-status','Berhasil',filterPembayaran)">Berhasil</button>
                    <button onclick="selectDropdown('dropdown-pem-status','label-pem-status','Gagal',filterPembayaran)">Gagal</button>
                    <button onclick="selectDropdown('dropdown-pem-status','label-pem-status','Pending',filterPembayaran)">Pending</button>
                </div>
            </div>
            <div class="custom-dropdown" id="dropdown-pem-metode">
                <div class="custom-dropdown-trigger"><span id="label-pem-metode">Semua Metode</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-pem-metode','label-pem-metode','Semua Metode',filterPembayaran)">Semua Metode</button>
                    <button onclick="selectDropdown('dropdown-pem-metode','label-pem-metode','QRIS',filterPembayaran)">QRIS</button>
                    <button onclick="selectDropdown('dropdown-pem-metode','label-pem-metode','Virtual Account',filterPembayaran)">Virtual Account</button>
                    <button onclick="selectDropdown('dropdown-pem-metode','label-pem-metode','Transfer Bank',filterPembayaran)">Transfer Bank</button>
                    <button onclick="selectDropdown('dropdown-pem-metode','label-pem-metode','E-Wallet',filterPembayaran)">E-Wallet</button>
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
        <tbody>
            <tr data-status="Berhasil" data-metode="QRIS">
                <td><strong style="color:#1f653e">PAY-92031</strong></td>
                <td>Alya Pratama</td>
                <td>Kos Griya Kinasih A</td>
                <td>02 Sep 2026</td>
                <td><span class="badge-method">QRIS</span></td>
                <td>Rp1.200.000</td>
                <td><span class="badge-sm badge-berhasil">Berhasil</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTransaksi('PAY-92031','Alya Pratama','Kos Griya Kinasih A','02 Sep 2026','QRIS','Rp1.200.000','Berhasil')">Detail</button>
                    <button class="btn-action" onclick="cetakInvoice('PAY-92031')">Cetak Invoice</button>
                </td>
            </tr>
            <tr data-status="Berhasil" data-metode="Virtual Account">
                <td><strong style="color:#1f653e">PAY-92030</strong></td>
                <td>Dimas Ardiansyah</td>
                <td>Kos Griya Kinasih B</td>
                <td>01 Sep 2026</td>
                <td><span class="badge-method" style="color:#2563eb">Virtual Account</span></td>
                <td>Rp1.350.000</td>
                <td><span class="badge-sm badge-berhasil">Berhasil</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTransaksi('PAY-92030','Dimas Ardiansyah','Kos Griya Kinasih B','01 Sep 2026','Virtual Account','Rp1.350.000','Berhasil')">Detail</button>
                    <button class="btn-action" onclick="cetakInvoice('PAY-92030')">Cetak Invoice</button>
                </td>
            </tr>
            <tr data-status="Berhasil" data-metode="Transfer Bank">
                <td><strong style="color:#1f653e">PAY-92029</strong></td>
                <td>Naya Putri</td>
                <td>Ruko Griya Kinasih 02</td>
                <td>01 Mar 2026</td>
                <td><span class="badge-method" style="color:#2563eb">Transfer Bank</span></td>
                <td>Rp40.000.000</td>
                <td><span class="badge-sm badge-berhasil">Berhasil</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTransaksi('PAY-92029','Naya Putri','Ruko Griya Kinasih 02','01 Mar 2026','Transfer Bank','Rp40.000.000','Berhasil')">Detail</button>
                    <button class="btn-action" onclick="cetakInvoice('PAY-92029')">Cetak Invoice</button>
                </td>
            </tr>
            <tr data-status="Gagal" data-metode="QRIS">
                <td><strong style="color:#1f653e">PAY-92028</strong></td>
                <td>Gina Aulia</td>
                <td>Kos Griya Kinasih A</td>
                <td>29 Agu 2026</td>
                <td><span class="badge-method">QRIS</span></td>
                <td>Rp1.100.000</td>
                <td><span class="badge-sm badge-gagal">Gagal</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTransaksi('PAY-92028','Gina Aulia','Kos Griya Kinasih A','29 Agu 2026','QRIS','Rp1.100.000','Gagal')">Detail</button>
                    <button class="btn-action" onclick="cetakInvoice('PAY-92028')">Cetak Invoice</button>
                </td>
            </tr>
            <tr data-status="Pending" data-metode="E-Wallet">
                <td><strong style="color:#1f653e">PAY-92027</strong></td>
                <td>Sari Dewi</td>
                <td>Kos Griya Kinasih C</td>
                <td>01 Sep 2026</td>
                <td><span class="badge-method">E-Wallet</span></td>
                <td>Rp1.100.000</td>
                <td><span class="badge-sm badge-pending">Pending</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTransaksi('PAY-92027','Sari Dewi','Kos Griya Kinasih C','01 Sep 2026','E-Wallet','Rp1.100.000','Pending')">Detail</button>
                    <button class="btn-action" onclick="cetakInvoice('PAY-92027')">Cetak Invoice</button>
                </td>
            </tr>
            <tr data-status="Berhasil" data-metode="Virtual Account">
                <td><strong style="color:#1f653e">PAY-92026</strong></td>
                <td>Alya Pratama</td>
                <td>Kos Griya Kinasih A</td>
                <td>05 Agu 2026</td>
                <td><span class="badge-method" style="color:#2563eb">Virtual Account</span></td>
                <td>Rp1.200.000</td>
                <td><span class="badge-sm badge-berhasil">Berhasil</span></td>
                <td>
                    <button class="btn-action" onclick="showDetailTransaksi('PAY-92026','Alya Pratama','Kos Griya Kinasih A','05 Agu 2026','Virtual Account','Rp1.200.000','Berhasil')">Detail</button>
                    <button class="btn-action" onclick="cetakInvoice('PAY-92026')">Cetak Invoice</button>
                </td>
            </tr>
        </tbody>
    </table></div>

    <div class="pagination">
        <span>Menampilkan 1-6 dari 6 transaksi</span>
        <div class="pagination-pages">
            <button class="active">1</button>
        </div>
    </div>
</div>

{{-- Modal Detail Transaksi (Sesuai DETAIL TRANSAKSI.png) --}}
<div class="modal-overlay" id="modal-detail-transaksi">
    <div class="modal-card">
        <div class="modal-header">
            <h2 class="modal-title">Detail Transaksi</h2>
            <button class="modal-close" onclick="closeModal('modal-detail-transaksi')">&times;</button>
        </div>
        <div class="modal-notice">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            <span>Status pembayaran diperbarui otomatis dari payment gateway.</span>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>ID Transaksi</label>
                <input type="text" id="detail-trx-id" value="PAY-92031" readonly>
            </div>
            <div class="modal-field">
                <label>Status</label>
                <input type="text" id="detail-trx-status" value="Berhasil" readonly style="font-weight:600">
            </div>
        </div>
        <div class="modal-field">
            <label>Penyewa</label>
            <input type="text" id="detail-trx-penyewa" value="Alya Pratama" readonly>
        </div>
        <div class="modal-field">
            <label>Properti</label>
            <input type="text" id="detail-trx-properti" value="Kos Griya Kinasih A" readonly>
        </div>
        <div class="modal-row">
            <div class="modal-field">
                <label>Tanggal</label>
                <input type="text" id="detail-trx-tanggal" value="02 Sep 2026" readonly>
            </div>
            <div class="modal-field">
                <label>Metode</label>
                <input type="text" id="detail-trx-metode" value="QRIS" readonly>
            </div>
        </div>
        <div class="modal-field">
            <label>Jumlah</label>
            <input type="text" id="detail-trx-jumlah" value="Rp1.200.000" readonly style="font-weight:700;font-size:16px;color:#182230">
        </div>
        <div class="modal-footer">
            <button class="btn-admin-outline" onclick="closeModal('modal-detail-transaksi')">Tutup</button>
        </div>
    </div>
</div>
@endsection

@push('css')
<style>
/* Print: tampilkan hanya invoice, sembunyikan semua UI admin */
@media print {
    .admin-sidebar, .admin-header, .admin-page > *:not(#invoice-print-area) { display: none !important; }
    .admin-main { margin-left: 0 !important; width: 100% !important; }
    #invoice-print-area { display: block !important; }
    body, .admin-wrap, .admin-main, .admin-page { background: #fff !important; padding: 0 !important; margin: 0 !important; }
}
#invoice-print-area {
    display: none;
    font-family: 'Poppins', sans-serif;
    color: #344054;
    max-width: 720px;
    margin: 0 auto;
}
#invoice-print-area .inv-container { background: #fff; }
#invoice-print-area .inv-header { background: #1a3c2a; color: #fff; padding: 28px 36px; display: flex; align-items: center; gap: 16px; }
#invoice-print-area .inv-logo { background: #fff; border-radius: 10px; padding: 6px; display: flex; align-items: center; justify-content: center; }
#invoice-print-area .inv-logo img { height: 40px; width: auto; display: block; }
#invoice-print-area .inv-brand-title { font-size: 20px; font-weight: 700; margin: 0; }
#invoice-print-area .inv-brand-sub { font-size: 12px; font-weight: 500; color: #a3c4b0; margin: 2px 0 0; }
#invoice-print-area .inv-body { padding: 32px 36px; }
#invoice-print-area .inv-meta { background: #f9fafb; border: 1px solid #eceef2; border-radius: 10px; padding: 20px 24px; margin-bottom: 28px; }
#invoice-print-area .inv-meta-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 13px; }
#invoice-print-area .inv-meta-row .lbl { color: #667085; }
#invoice-print-area .inv-meta-row .val { font-weight: 600; color: #182230; }
#invoice-print-area .inv-info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
#invoice-print-area .inv-section-label { font-size: 10px; font-weight: 600; color: #667085; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 8px; }
#invoice-print-area .inv-name { font-size: 15px; font-weight: 600; color: #182230; }
#invoice-print-area .inv-sub { font-size: 13px; color: #667085; margin-top: 3px; }
#invoice-print-area .inv-rincian-title { font-size: 15px; font-weight: 600; color: #182230; margin-bottom: 12px; }
#invoice-print-area .inv-table { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
#invoice-print-area .inv-table th { text-align: left; font-size: 11px; font-weight: 600; color: #1f653e; text-transform: uppercase; padding: 10px 16px; background: #f0faf4; border-bottom: 1px solid #e6f0ea; }
#invoice-print-area .inv-table th:last-child { text-align: right; }
#invoice-print-area .inv-table td { padding: 14px 16px; font-size: 13px; color: #344054; border-bottom: 1px solid #f2f4f7; }
#invoice-print-area .inv-table td:last-child { text-align: right; font-weight: 500; }
#invoice-print-area .inv-total-box { background: #f0faf4; border: 1px solid #d1e7dd; border-radius: 10px; padding: 16px 24px; display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
#invoice-print-area .inv-total-label { font-size: 14px; font-weight: 600; color: #1f653e; }
#invoice-print-area .inv-total-value { font-size: 22px; font-weight: 700; color: #1f653e; }
#invoice-print-area .inv-pay-row { display: flex; gap: 16px; padding: 8px 0; font-size: 13px; }
#invoice-print-area .inv-pay-label { color: #667085; min-width: 160px; }
#invoice-print-area .inv-pay-value { font-weight: 600; color: #182230; }
#invoice-print-area .inv-footer { border-top: 1px solid #eceef2; padding: 20px 36px; font-size: 12px; color: #667085; }
#invoice-print-area .inv-footer p { margin-bottom: 4px; }
</style>
@endpush

{{-- Hidden invoice container untuk print --}}
<div id="invoice-print-area">
    <div class="inv-container">
        <div class="inv-header">
            <div class="inv-logo">
                <img src="{{ asset('assets/logo-icon.png') }}" alt="Griya Kinasih">
            </div>
            <div>
                <div class="inv-brand-title">Griya Kinasih</div>
                <div class="inv-brand-sub">INVOICE PEMBAYARAN</div>
            </div>
        </div>
        <div class="inv-body">
            <div class="inv-meta">
                <div class="inv-meta-row"><span class="lbl">Nomor invoice</span><span class="val" id="inv-nomor"></span></div>
                <div class="inv-meta-row"><span class="lbl">Tanggal invoice</span><span class="val" id="inv-tgl-invoice"></span></div>
                <div class="inv-meta-row"><span class="lbl">Referensi transaksi</span><span class="val" id="inv-ref"></span></div>
            </div>
            <div class="inv-info-grid">
                <div>
                    <div class="inv-section-label">Informasi Penyewa</div>
                    <div class="inv-name" id="inv-penyewa"></div>
                    <div class="inv-sub" id="inv-phone"></div>
                </div>
                <div>
                    <div class="inv-section-label">Properti / Unit</div>
                    <div class="inv-name" id="inv-properti"></div>
                    <div class="inv-sub">Periode penyewaan</div>
                    <div class="inv-sub" id="inv-periode"></div>
                </div>
            </div>
            <div class="inv-rincian-title">Rincian biaya sewa</div>
            <table class="inv-table">
                <thead><tr><th>Keterangan</th><th>Jumlah</th></tr></thead>
                <tbody><tr><td id="inv-keterangan"></td><td id="inv-jumlah-row"></td></tr></tbody>
            </table>
            <div class="inv-total-box">
                <span class="inv-total-label">Total pembayaran</span>
                <span class="inv-total-value" id="inv-total"></span>
            </div>
            <div>
                <div class="inv-pay-row"><span class="inv-pay-label">Metode pembayaran</span><span class="inv-pay-value" id="inv-metode"></span></div>
                <div class="inv-pay-row"><span class="inv-pay-label">Tanggal pembayaran</span><span class="inv-pay-value" id="inv-tgl-bayar"></span></div>
                <div class="inv-pay-row"><span class="inv-pay-label">Status pembayaran</span><span class="inv-pay-value" id="inv-status"></span></div>
            </div>
        </div>
        <div class="inv-footer">
            <p id="inv-footer-msg"></p>
            <p id="inv-footer-ref" style="margin-top:8px"></p>
        </div>
    </div>
</div>

@push('js')
<script>
function filterPembayaran() {
    const q = document.getElementById('search-pembayaran').value.toLowerCase();
    const status = document.getElementById('label-pem-status').textContent;
    const metode = document.getElementById('label-pem-metode').textContent;
    const rows = document.querySelectorAll('#pembayaran-table tbody tr');

    rows.forEach(tr => {
        const text = tr.textContent.toLowerCase();
        const rStatus = tr.getAttribute('data-status');
        const rMetode = tr.getAttribute('data-metode');

        const matchQ = !q || text.includes(q);
        const matchStatus = (status === 'Semua Status' || rStatus === status);
        const matchMetode = (metode === 'Semua Metode' || rMetode === metode);

        tr.style.display = (matchQ && matchStatus && matchMetode) ? '' : 'none';
    });
}

function showDetailTransaksi(id, penyewa, properti, tanggal, metode, jumlah, status) {
    document.getElementById('detail-trx-id').value = id;
    document.getElementById('detail-trx-penyewa').value = penyewa;
    document.getElementById('detail-trx-properti').value = properti;
    document.getElementById('detail-trx-tanggal').value = tanggal;
    document.getElementById('detail-trx-metode').value = metode;
    document.getElementById('detail-trx-jumlah').value = jumlah;
    document.getElementById('detail-trx-status').value = status;
    openModal('modal-detail-transaksi');
}
function exportCsv() {
    alert('Data pembayaran berhasil diexport ke CSV.');
}

var invoiceData = {
    'PAY-92031': {
        id: 'PAY-92031', invoice: 'INV-PAY-92031', tanggalInvoice: '02 Sep 2026',
        penyewa: 'Alya Pratama', phone: '0812-3456-7890',
        properti: 'Kos Griya Kinasih A', unit: 'Kamar 03',
        periode: '01 Jan 2026 — 31 Des 2026',
        keterangan: 'Biaya sewa — Kos Griya Kinasih A', jumlah: 'Rp1.200.000',
        metode: 'QRIS', tanggalBayar: '02 Sep 2026, 14.35 WIB', status: 'Berhasil'
    },
    'PAY-92030': {
        id: 'PAY-92030', invoice: 'INV-PAY-92030', tanggalInvoice: '01 Sep 2026',
        penyewa: 'Dimas Ardiansyah', phone: '0857-9876-5432',
        properti: 'Kos Griya Kinasih B', unit: 'Kamar 02',
        periode: '01 Feb 2026 — 31 Jan 2027',
        keterangan: 'Biaya sewa — Kos Griya Kinasih B', jumlah: 'Rp1.350.000',
        metode: 'Virtual Account', tanggalBayar: '01 Sep 2026, 14.35 WIB', status: 'Berhasil'
    },
    'PAY-92029': {
        id: 'PAY-92029', invoice: 'INV-PAY-92029', tanggalInvoice: '01 Mar 2026',
        penyewa: 'Naya Putri', phone: '0821-1234-5678',
        properti: 'Ruko Griya Kinasih 02', unit: '',
        periode: '01 Mar 2026 — 28 Feb 2027',
        keterangan: 'Biaya sewa — Ruko Griya Kinasih 02', jumlah: 'Rp40.000.000',
        metode: 'Transfer Bank', tanggalBayar: '01 Mar 2026, 14.35 WIB', status: 'Berhasil'
    },
    'PAY-92028': {
        id: 'PAY-92028', invoice: 'INV-PAY-92028', tanggalInvoice: '29 Agu 2026',
        penyewa: 'Gina Aulia', phone: '',
        properti: 'Kos Griya Kinasih A', unit: '',
        periode: '',
        keterangan: 'Biaya sewa — Kos Griya Kinasih A', jumlah: 'Rp1.100.000',
        metode: 'QRIS', tanggalBayar: '', status: 'Gagal'
    },
    'PAY-92027': {
        id: 'PAY-92027', invoice: 'INV-PAY-92027', tanggalInvoice: '01 Sep 2026',
        penyewa: 'Sari Dewi', phone: '0895-5555-4444',
        properti: 'Kos Griya Kinasih C', unit: 'Kamar 05',
        periode: '01 Agu 2026 — 31 Jul 2027',
        keterangan: 'Biaya sewa — Kos Griya Kinasih C', jumlah: 'Rp1.100.000',
        metode: 'E-Wallet', tanggalBayar: '', status: 'Pending'
    },
    'PAY-92026': {
        id: 'PAY-92026', invoice: 'INV-PAY-92026', tanggalInvoice: '05 Agu 2026',
        penyewa: 'Alya Pratama', phone: '0812-3456-7890',
        properti: 'Kos Griya Kinasih A', unit: 'Kamar 03',
        periode: '01 Jan 2026 — 31 Des 2026',
        keterangan: 'Biaya sewa — Kos Griya Kinasih A', jumlah: 'Rp1.200.000',
        metode: 'Virtual Account', tanggalBayar: '05 Agu 2026, 14.35 WIB', status: 'Berhasil'
    }
};

function cetakInvoice(payId) {
    var d = invoiceData[payId];
    if (!d) return;

    var statusColor = d.status === 'Berhasil' ? '#1f653e' : d.status === 'Gagal' ? '#dc2626' : '#f59e0b';
    var tanggalBayar = d.tanggalBayar || 'Belum dibayar';
    var tanggalBayarColor = d.tanggalBayar ? '#182230' : '#dc2626';
    var phoneLine = d.phone || 'Kontak belum tercantum';
    var propertiUnit = d.properti + (d.unit ? ' — ' + d.unit : '');
    var periodeLine = d.periode || 'Belum tercantum pada data transaksi';
    var footerMsg = d.status === 'Berhasil'
        ? 'Pembayaran tercatat berhasil. Terima kasih atas pembayaran Anda.'
        : d.status === 'Gagal'
            ? 'Transaksi gagal. Nominal di atas bukan bukti pembayaran berhasil.'
            : 'Transaksi masih pending. Nominal di atas belum dinyatakan lunas.';

    document.getElementById('inv-nomor').textContent        = d.invoice;
    document.getElementById('inv-tgl-invoice').textContent  = d.tanggalInvoice;
    document.getElementById('inv-ref').textContent          = d.id;
    document.getElementById('inv-penyewa').textContent      = d.penyewa;
    document.getElementById('inv-phone').textContent        = phoneLine;
    document.getElementById('inv-properti').textContent     = propertiUnit;
    document.getElementById('inv-periode').textContent      = periodeLine;
    document.getElementById('inv-keterangan').textContent   = d.keterangan;
    document.getElementById('inv-jumlah-row').textContent   = d.jumlah;
    document.getElementById('inv-total').textContent        = d.jumlah;
    document.getElementById('inv-metode').textContent       = d.metode;
    document.getElementById('inv-tgl-bayar').textContent    = tanggalBayar;
    document.getElementById('inv-tgl-bayar').style.color    = tanggalBayarColor;
    document.getElementById('inv-status').textContent       = d.status;
    document.getElementById('inv-status').style.color       = statusColor;
    document.getElementById('inv-footer-msg').textContent   = footerMsg;
    document.getElementById('inv-footer-ref').textContent   = 'Dokumen merujuk transaksi ' + d.id + '. Tidak ada biaya tambahan di luar data transaksi.';

    window.print();
}
</script>
@endpush
