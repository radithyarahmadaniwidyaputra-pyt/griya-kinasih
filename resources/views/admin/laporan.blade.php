@extends('layouts.admin')
@section('title','Laporan - Admin Griya Kinasih')

@section('content')
<div class="admin-page-label">ADMIN</div>
<h1 class="admin-page-title">Laporan</h1>
<p class="admin-page-sub">Ringkasan pendapatan dan aktivitas pengelolaan.</p>

{{-- 3 Stat Cards sesuai LAPORAN.png --}}
<div class="stat-cards" style="grid-template-columns:repeat(3,1fr)">
    <div class="stat-card">
        <div class="stat-card-label">Pendapatan September</div>
        <div class="stat-card-value">Rp32,4 jt</div>
        <div class="stat-card-sub">+12,8% vs Agustus</div>
        <div class="sparkline">
            <div class="bar" style="height:45%;background:#a0c4ad"></div>
            <div class="bar" style="height:55%;background:#a0c4ad"></div>
            <div class="bar" style="height:50%;background:#a0c4ad"></div>
            <div class="bar" style="height:75%;background:#a0c4ad"></div>
            <div class="bar" style="height:65%;background:#a0c4ad"></div>
            <div class="bar" style="height:90%;background:#1f653e"></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Pembayaran Berhasil</div>
        <div class="stat-card-value">24</div>
        <div class="stat-card-sub">96% success rate</div>
        <div class="sparkline">
            <div class="bar" style="height:60%;background:#a0c4ad"></div>
            <div class="bar" style="height:50%;background:#a0c4ad"></div>
            <div class="bar" style="height:70%;background:#a0c4ad"></div>
            <div class="bar" style="height:80%;background:#a0c4ad"></div>
            <div class="bar" style="height:75%;background:#a0c4ad"></div>
            <div class="bar" style="height:95%;background:#1f653e"></div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Properti Terisi</div>
        <div class="stat-card-value">83%</div>
        <div class="stat-card-sub">24 / 29 unit aktif</div>
        <div class="sparkline">
            <div class="bar" style="height:55%;background:#a0c4ad"></div>
            <div class="bar" style="height:60%;background:#a0c4ad"></div>
            <div class="bar" style="height:65%;background:#a0c4ad"></div>
            <div class="bar" style="height:70%;background:#a0c4ad"></div>
            <div class="bar" style="height:75%;background:#a0c4ad"></div>
            <div class="bar" style="height:85%;background:#1f653e"></div>
        </div>
    </div>
</div>

<div class="data-panel">
    <div class="data-panel-header">
        <div class="data-panel-title">Ringkasan Pendapatan Bulanan</div>
        <div class="data-filters">
            <div class="custom-dropdown" id="dropdown-lap-tipe">
                <div class="custom-dropdown-trigger"><span id="label-lap-tipe">Semua Tipe</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-lap-tipe','label-lap-tipe','Semua Tipe')">Semua Tipe</button>
                    <button onclick="selectDropdown('dropdown-lap-tipe','label-lap-tipe','Kos')">Kos</button>
                    <button onclick="selectDropdown('dropdown-lap-tipe','label-lap-tipe','Ruko')">Ruko</button>
                </div>
            </div>
            <div class="custom-dropdown" id="dropdown-lap-tahun">
                <div class="custom-dropdown-trigger"><span id="label-lap-tahun">2026</span></div>
                <div class="custom-dropdown-menu">
                    <button class="selected" onclick="selectDropdown('dropdown-lap-tahun','label-lap-tahun','2026')">2026</button>
                    <button onclick="selectDropdown('dropdown-lap-tahun','label-lap-tahun','2025')">2025</button>
                </div>
            </div>
        </div>
    </div>
    <div class="chart-placeholder" style="height:220px;padding:24px 0">
        <div class="chart-bar-group"><div class="chart-bar" style="height:75px"></div><div class="chart-bar-label">April</div></div>
        <div class="chart-bar-group"><div class="chart-bar" style="height:85px"></div><div class="chart-bar-label">Mei</div></div>
        <div class="chart-bar-group"><div class="chart-bar" style="height:70px"></div><div class="chart-bar-label">Juni</div></div>
        <div class="chart-bar-group"><div class="chart-bar" style="height:110px"></div><div class="chart-bar-label">Juli</div></div>
        <div class="chart-bar-group"><div class="chart-bar" style="height:90px"></div><div class="chart-bar-label">Agustus</div></div>
        <div class="chart-bar-group"><div class="chart-bar" style="height:140px"></div><div class="chart-bar-label">September</div></div>
    </div>

    {{-- Tabel Rekapitulasi sesuai LAPORAN.png --}}
    <table class="report-table" style="margin-top:24px">
        <thead>
            <tr>
                <th>BULAN</th>
                <th>PENDAPATAN</th>
                <th>TRANSAKSI</th>
                <th>PERTUMBUHAN</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>April</td>
                <td>Rp28.400.000</td>
                <td>21 transaksi</td>
                <td><span class="badge-growth" style="background:#f2f4f7;color:#475467">0%</span></td>
            </tr>
            <tr>
                <td>Mei</td>
                <td>Rp29.100.000</td>
                <td>22 transaksi</td>
                <td><span class="badge-growth positive">+2,5%</span></td>
            </tr>
            <tr>
                <td>Juni</td>
                <td>Rp27.800.000</td>
                <td>20 transaksi</td>
                <td><span class="badge-growth negative">-4,5%</span></td>
            </tr>
            <tr>
                <td>Juli</td>
                <td>Rp30.500.000</td>
                <td>23 transaksi</td>
                <td><span class="badge-growth positive">+9,7%</span></td>
            </tr>
            <tr>
                <td>Agustus</td>
                <td>Rp28.700.000</td>
                <td>21 transaksi</td>
                <td><span class="badge-growth negative">-5,9%</span></td>
            </tr>
            <tr>
                <td>September</td>
                <td>Rp32.400.000</td>
                <td>24 transaksi</td>
                <td><span class="badge-growth positive">+12,8%</span></td>
            </tr>
        </tbody>
    </table>
</div>
@endsection
