@extends('layouts.admin')
@section('title','Laporan - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-laporan">
    <div class="admin-header-flex">
        <div>
            <div class="admin-page-label">ADMIN</div>
            <h1 class="admin-page-title">Laporan</h1>
            <p class="admin-page-sub">Ringkasan pendapatan dan aktivitas pengelolaan.</p>
        </div>
        <button type="button" class="btn-admin-outline" id="gk-al-export">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export Laporan (CSV)
        </button>
    </div>

    <div class="stat-cards">
        <div class="stat-card">
            <div class="stat-card-label">Pendapatan Bulan Ini</div>
            <div class="stat-card-value" id="gk-al-rev">Rp0</div>
            <div class="stat-card-sub" id="gk-al-rev-sub">Transaksi berhasil</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Pertumbuhan Pendapatan</div>
            <div class="stat-card-value" id="gk-al-growth">0%</div>
            <div class="stat-card-sub" id="gk-al-growth-sub">Dibanding periode sebelumnya</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Pembayaran Berhasil</div>
            <div class="stat-card-value" id="gk-al-pay">0</div>
            <div class="stat-card-sub" id="gk-al-rate">0% success rate</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Okupansi Properti</div>
            <div class="stat-card-value" id="gk-al-occ">0%</div>
            <div class="stat-card-sub" id="gk-al-units">0 / 0 unit terisi</div>
        </div>
    </div>

    <div class="data-panel">
        <div class="data-panel-header">
            <div class="data-panel-title">Ringkasan Pendapatan Bulanan</div>
            <div class="data-filters">
                <div class="custom-dropdown" id="dropdown-lap-tipe">
                    <div class="custom-dropdown-trigger"><span id="label-lap-tipe">Semua Tipe</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua Tipe</button>
                        <button type="button" data-val="kos">Kos</button>
                        <button type="button" data-val="ruko">Ruko</button>
                    </div>
                </div>
                <div class="custom-dropdown" id="dropdown-lap-tahun">
                    <div class="custom-dropdown-trigger"><span id="label-lap-tahun">{{ date('Y') }}</span></div>
                    <div class="custom-dropdown-menu">
                        @for($y = (int)date('Y'); $y >= (int)date('Y') - 2; $y--)
                            <button type="button" class="{{ $y === (int)date('Y') ? 'selected' : '' }}" data-val="{{ $y }}">{{ $y }}</button>
                        @endfor
                    </div>
                </div>
            </div>
        </div>

        <div class="chart-placeholder" id="gk-al-chart" style="height:220px;padding:24px 0">
            <div style="width:100%;text-align:center;color:#667085;font-size:13px">Memuat grafik...</div>
        </div>

        <table class="report-table" style="margin-top:24px">
            <thead>
                <tr>
                    <th>BULAN</th>
                    <th>PENDAPATAN</th>
                    <th>TRANSAKSI</th>
                    <th>PERTUMBUHAN</th>
                </tr>
            </thead>
            <tbody id="gk-al-tbody">
                <tr><td colspan="4" style="text-align:center;padding:24px;color:#667085">Memuat laporan...</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-laporan', function () {
        var curYear = String(new Date().getFullYear());
        var curType = '';

        async function loadStats() {
            var q = new URLSearchParams({ year: curYear });
            if (curType) q.set('type', curType);
            var res = await GK.api('/reports/statistics?' + q.toString());
            if (!res.ok || !res.data) return;
            var s = res.data;
            document.getElementById('gk-al-rev').textContent = GK.rupiah(s.this_month_revenue || 0);
            var gPct = Number(s.revenue_growth_percent || 0);
            var gEl = document.getElementById('gk-al-growth');
            if (gEl) {
                gEl.textContent = (gPct > 0 ? '+' : '') + gPct + '%';
                gEl.style.color = gPct < 0 ? '#b42318' : (gPct > 0 ? '#1f653e' : '#182230');
            }
            document.getElementById('gk-al-pay').textContent = s.successful_payments || 0;
            document.getElementById('gk-al-rate').textContent = (s.payment_success_rate || 0) + '% success rate';
            document.getElementById('gk-al-occ').textContent = (s.occupancy_rate || 0) + '%';
            document.getElementById('gk-al-units').textContent = (s.occupied_units || 0) + ' / ' + (s.total_units || 0) + ' unit terisi';
        }

        async function loadSummary() {
            var q = new URLSearchParams({ year: curYear });
            if (curType) q.set('type', curType);
            var res = await GK.api('/reports/annual-summary?' + q.toString());
            var rows = (res.ok && res.data) ? (res.data.data || res.data || []) : [];

            var chartEl = document.getElementById('gk-al-chart');
            var tbody = document.getElementById('gk-al-tbody');

            if (!Array.isArray(rows) || !rows.length) {
                chartEl.innerHTML = '<div style="width:100%;text-align:center;color:#667085;font-size:13px">Tidak ada data.</div>';
                tbody.innerHTML = '<tr><td colspan="4" style="text-align:center;padding:24px;color:#667085">Tidak ada data.</td></tr>';
                return;
            }

            var maxRev = Math.max.apply(null, rows.map(function (m) { return Number(m.revenue || 0); }).concat([1]));
            chartEl.innerHTML = rows.map(function (m) {
                var h = Math.max(8, Math.round((Number(m.revenue || 0) / maxRev) * 165));
                return '<div class="chart-bar-group" title="' + GK.esc(m.month_name + ': ' + GK.rupiah(m.revenue)) + '">' +
                    '<div class="chart-bar" style="height:' + h + 'px"></div>' +
                    '<div class="chart-bar-label">' + GK.esc((m.month_name || '').slice(0, 3)) + '</div>' +
                '</div>';
            }).join('');

            tbody.innerHTML = rows.map(function (m) {
                var g = m.growth;
                var gHtml = '<span class="badge-growth" style="background:#f2f4f7;color:#475467">-</span>';
                if (g !== '-' && g !== null && g !== undefined) {
                    var num = Number(g);
                    if (num > 0) gHtml = '<span class="badge-growth positive">+' + GK.esc(GK.rupiah(num)) + '</span>';
                    else if (num < 0) gHtml = '<span class="badge-growth negative">-' + GK.esc(GK.rupiah(Math.abs(num))) + '</span>';
                    else gHtml = '<span class="badge-growth" style="background:#f2f4f7;color:#475467">Rp0</span>';
                }
                return '<tr>' +
                    '<td>' + GK.esc(m.month_name) + '</td>' +
                    '<td>' + GK.esc(GK.rupiah(m.revenue)) + '</td>' +
                    '<td>' + (m.successful_payments || 0) + ' transaksi</td>' +
                    '<td>' + gHtml + '</td>' +
                '</tr>';
            }).join('');
        }

        document.querySelectorAll('#dropdown-lap-tipe .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-lap-tipe', 'label-lap-tipe', b.textContent, function () {
                    curType = b.dataset.val || '';
                    loadStats();
                    loadSummary();
                });
            });
        });

        document.querySelectorAll('#dropdown-lap-tahun .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-lap-tahun', 'label-lap-tahun', b.textContent, function () {
                    curYear = b.dataset.val || curYear;
                    loadStats();
                    loadSummary();
                });
            });
        });

        document.getElementById('gk-al-export').addEventListener('click', function () {
            var q = new URLSearchParams({ year: curYear });
            if (curType) q.set('type', curType);
            GK.download('/reports/export/csv?' + q.toString(), 'laporan-keuangan-' + curYear + '.csv');
        });

        loadStats();
        loadSummary();
    });
})();
</script>
@endpush
