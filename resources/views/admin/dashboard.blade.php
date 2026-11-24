@extends('layouts.admin')
@section('title','Dashboard - Admin Griya Kinasih')

@section('content')
<div class="admin-page-label">ADMIN</div>
<h1 class="admin-page-title">Dashboard</h1>
<p class="admin-page-sub">Ringkasan aktivitas pengelolaan Griya Kinasih.</p>

<div class="stat-cards">
    <div class="stat-card">
        <div class="stat-card-label">Total Properti</div>
        <div class="stat-card-value">29</div>
        <div class="stat-card-sub muted">5 tipe aktif</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Penghuni Aktif</div>
        <div class="stat-card-value">24</div>
        <div class="stat-card-sub">+3 bulan ini</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Tagihan Berjalan</div>
        <div class="stat-card-value">8</div>
        <div class="stat-card-sub" style="color:#b64426">3 mendekati jatuh tempo</div>
    </div>
    <div class="stat-card">
        <div class="stat-card-label">Pendapatan Bulan Ini</div>
        <div class="stat-card-value">Rp32,4jt</div>
        <div class="stat-card-sub">+12,8% dari bulan lalu</div>
    </div>
</div>

<div class="dashboard-grid">
    <div class="panel">
        <div class="panel-title">Ringkasan Pendapatan</div>
        <div class="panel-sub">Pendapatan pembayaran 6 bulan terakhir</div>
        <div class="chart-placeholder">
            <div class="chart-bar-group"><div class="chart-bar" style="height:89px"></div><div class="chart-bar-label">Apr</div></div>
            <div class="chart-bar-group"><div class="chart-bar" style="height:112px"></div><div class="chart-bar-label">Mei</div></div>
            <div class="chart-bar-group"><div class="chart-bar" style="height:101px"></div><div class="chart-bar-label">Jun</div></div>
            <div class="chart-bar-group"><div class="chart-bar" style="height:140px"></div><div class="chart-bar-label">Jul</div></div>
            <div class="chart-bar-group"><div class="chart-bar" style="height:128px"></div><div class="chart-bar-label">Ags</div></div>
            <div class="chart-bar-group"><div class="chart-bar" style="height:167px"></div><div class="chart-bar-label">Sep</div></div>
        </div>
    </div>
    <div class="panel">
        <div class="panel-title">Status Pengelolaan</div>
        <div class="status-list">
            <div class="status-item"><div class="status-dot"></div><div class="status-item-text">4 properti tersedia</div></div>
            <div class="status-item"><div class="status-dot" style="background:#0284c7"></div><div class="status-item-text">5 waiting list</div></div>
            <div class="status-item"><div class="status-dot" style="background:#e6a400"></div><div class="status-item-text">3 tagihan mendekati jatuh tempo</div></div>
            <div class="status-item"><div class="status-dot" style="background:#b64426"></div><div class="status-item-text">2 masa sewa akan berakhir</div></div>
        </div>
    </div>
</div>

<div class="panel" style="margin-top:20px">
    <div class="panel-title">Aktivitas Terbaru</div>
    <div class="activity-list">
        <div class="activity-item"><div class="activity-dot"></div><div class="activity-text">Pembayaran Alya Pratama berhasil</div></div>
        <div class="activity-item"><div class="activity-dot" style="background:#0284c7"></div><div class="activity-text">Pengguna baru masuk waiting list</div></div>
        <div class="activity-item"><div class="activity-dot" style="background:#e6a400"></div><div class="activity-text">Review baru diterima</div></div>
        <div class="activity-item"><div class="activity-dot" style="background:#b64426"></div><div class="activity-text">Tagihan INV-260804 telah lewat jatuh tempo</div></div>
    </div>
</div>

{{-- Akses Cepat (3 Columns Horizontal sesuai DASHBOARD ADMIN.png) --}}
<div class="quick-access-grid">
    <div class="quick-access-card">
        <div>
            <div class="quick-access-title">Kelola Properti</div>
            <div class="quick-access-sub">Masuk ke halaman Properti untuk menambah atau mengubah data kos & ruko.</div>
        </div>
        <a href="{{ route('admin.properti') }}" class="btn-quick-access">Buka &rarr;</a>
    </div>
    <div class="quick-access-card">
        <div>
            <div class="quick-access-title">Kelola Tagihan</div>
            <div class="quick-access-sub">Buat tagihan baru untuk penyewa dan kirim pengingat pembayaran.</div>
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
@endsection
