@extends('layouts.admin')
@section('title','Dashboard - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-dashboard">
    <div class="admin-page-label">ADMIN</div>
    <h1 class="admin-page-title">Dashboard</h1>
    <p class="admin-page-sub">Ringkasan aktivitas pengelolaan Griya Kinasih.</p>

    <div class="stat-cards">
        <div class="stat-card">
            <div class="stat-card-label">Total Properti</div>
            <div class="stat-card-value" id="gk-ad-total-prop">0</div>
            <div class="stat-card-sub muted" id="gk-ad-total-units">0 unit total</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Penghuni Aktif</div>
            <div class="stat-card-value" id="gk-ad-active-tenants">0</div>
            <div class="stat-card-sub" id="gk-ad-occupancy">Okupansi 0%</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Tagihan Berjalan</div>
            <div class="stat-card-value" id="gk-ad-pending-bills">0</div>
            <div class="stat-card-sub" id="gk-ad-upcoming-bills" style="color:#b64426">0 mendekati jatuh tempo</div>
        </div>
        <div class="stat-card">
            <div class="stat-card-label">Pendapatan Bulan Ini</div>
            <div class="stat-card-value" id="gk-ad-revenue">Rp0</div>
            <div class="stat-card-sub" id="gk-ad-pay-success">0 pembayaran berhasil</div>
        </div>
    </div>

    <div class="dashboard-grid">
        <div class="panel">
            <div class="panel-title">Ringkasan Pendapatan</div>
            <div class="panel-sub" id="gk-ad-chart-sub">Pendapatan pembayaran 6 bulan terakhir</div>
            <div class="chart-placeholder" id="gk-ad-chart">
                <div style="width:100%;text-align:center;color:#667085;font-size:13px">Memuat grafik...</div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-title">Status Pengelolaan</div>
            <div class="status-list" id="gk-ad-status-list">
                <div class="status-item"><div class="status-dot"></div><div class="status-item-text" id="gk-ad-st-avail">0 properti tersedia</div></div>
                <div class="status-item"><div class="status-dot" style="background:#0284c7"></div><div class="status-item-text" id="gk-ad-st-wl">0 waiting list menunggu</div></div>
                <div class="status-item"><div class="status-dot" style="background:#e6a400"></div><div class="status-item-text" id="gk-ad-st-due">0 tagihan mendekati jatuh tempo</div></div>
                <div class="status-item"><div class="status-dot" style="background:#b64426"></div><div class="status-item-text" id="gk-ad-st-exp">0 masa sewa akan berakhir</div></div>
            </div>
        </div>
    </div>

    <div class="panel" style="margin-top:20px">
        <div class="panel-title">Aktivitas Terbaru</div>
        <div class="activity-list" id="gk-ad-activities">
            <div class="activity-item"><div class="activity-dot"></div><div class="activity-text" style="color:#667085">Memuat aktivitas...</div></div>
        </div>
    </div>

    <div class="quick-access-grid">
        <div class="quick-access-card">
            <div>
                <div class="quick-access-title">Kelola Properti</div>
                <div class="quick-access-sub">Masuk ke halaman Properti untuk menambah atau mengubah data kos &amp; ruko.</div>
            </div>
            <a href="{{ route('admin.properti') }}" class="btn-quick-access">Buka &rarr;</a>
        </div>
        <div class="quick-access-card">
            <div>
                <div class="quick-access-title">Kelola Tagihan</div>
                <div class="quick-access-sub">Pantau tagihan penyewa dan kirim pengingat pembayaran.</div>
            </div>
            <a href="{{ route('admin.tagihan') }}" class="btn-quick-access">Buka &rarr;</a>
        </div>
        <div class="quick-access-card">
            <div>
                <div class="quick-access-title">Lihat Laporan</div>
                <div class="quick-access-sub">Pantau pendapatan dan statistik performa sewa seluruh unit.</div>
            </div>
            <a href="{{ route('admin.laporan') }}" class="btn-quick-access">Buka &rarr;</a>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-dashboard', async function () {
        var year = new Date().getFullYear();
        var curMonth = new Date().getMonth() + 1;
        document.getElementById('gk-ad-chart-sub').textContent = 'Pendapatan pembayaran tahun ' + year;

        var [statRes, sumRes, logRes] = await Promise.all([
            GK.api('/reports/statistics'),
            GK.api('/reports/annual-summary?year=' + year),
            GK.api('/activity-logs?per_page=6')
        ]);

        if (statRes.ok && statRes.data) {
            var s = statRes.data;
            document.getElementById('gk-ad-total-prop').textContent = s.total_properties ?? 0;
            document.getElementById('gk-ad-total-units').textContent = (s.occupied_units ?? 0) + ' / ' + (s.total_units ?? 0) + ' unit terisi';
            document.getElementById('gk-ad-active-tenants').textContent = s.active_tenants ?? 0;
            document.getElementById('gk-ad-occupancy').textContent = 'Okupansi ' + (s.occupancy_rate ?? 0) + '%';
            document.getElementById('gk-ad-pending-bills').textContent = s.pending_bills ?? 0;
            document.getElementById('gk-ad-upcoming-bills').textContent = (s.upcoming_due_bills ?? 0) + ' mendekati jatuh tempo';
            document.getElementById('gk-ad-revenue').textContent = GK.rupiah(s.this_month_revenue || 0);
            document.getElementById('gk-ad-pay-success').textContent = (s.successful_payments ?? 0) + ' pembayaran berhasil (' + (s.payment_success_rate ?? 0) + '%)';

            document.getElementById('gk-ad-st-avail').textContent = (s.available_properties ?? 0) + ' properti tersedia';
            document.getElementById('gk-ad-st-wl').textContent = (s.waiting_list_count ?? 0) + ' waiting list menunggu';
            document.getElementById('gk-ad-st-due').textContent = (s.upcoming_due_bills ?? 0) + ' tagihan mendekati jatuh tempo';
            document.getElementById('gk-ad-st-exp').textContent = (s.expiring_rentals ?? 0) + ' masa sewa akan berakhir';
        }

        var chartEl = document.getElementById('gk-ad-chart');
        var rows = (sumRes.ok && sumRes.data) ? (sumRes.data.data || sumRes.data || []) : [];
        if (Array.isArray(rows) && rows.length) {
            var startIdx = Math.max(0, curMonth - 6);
            var slice = rows.slice(startIdx, startIdx + 6);
            var maxRev = Math.max.apply(null, slice.map(function (m) { return Number(m.revenue || 0); }).concat([1]));
            chartEl.innerHTML = slice.map(function (m) {
                var h = Math.max(8, Math.round((Number(m.revenue || 0) / maxRev) * 160));
                return '<div class="chart-bar-group" title="' + GK.esc(m.month_name + ': ' + GK.rupiah(m.revenue)) + '">' +
                    '<div class="chart-bar" style="height:' + h + 'px"></div>' +
                    '<div class="chart-bar-label">' + GK.esc((m.month_name || '').slice(0, 3)) + '</div>' +
                '</div>';
            }).join('');
        } else {
            chartEl.innerHTML = '<div style="width:100%;text-align:center;color:#667085;font-size:13px">Belum ada data pendapatan.</div>';
        }

        var actEl = document.getElementById('gk-ad-activities');
        var logs = (logRes.ok && logRes.data && logRes.data.data) ? logRes.data.data : [];
        if (!logs.length) {
            actEl.innerHTML = '<div class="activity-item"><div class="activity-dot"></div><div class="activity-text" style="color:#667085">Belum ada aktivitas tercatat.</div></div>';
        } else {
            var dotColors = { pembayaran: '#1f653e', antrean: '#0284c7', ulasan: '#e6a400', tagihan: '#b64426', sewa: '#1f653e', properti: '#4f46e5', sistem: '#667085' };
            actEl.innerHTML = logs.map(function (l) {
                var c = dotColors[l.type] || '#1f653e';
                return '<div class="activity-item">' +
                    '<div class="activity-dot" style="background:' + c + '"></div>' +
                    '<div class="activity-text"><strong>' + GK.esc(l.title) + '</strong>' + (l.message ? ' — ' + GK.esc(l.message) : '') + ' <span style="color:#98a2b3;font-size:11px">(' + GK.esc(GK.dateTime(l.created_at)) + ')</span></div>' +
                '</div>';
            }).join('');
        }
    });
})();
</script>
@endpush
