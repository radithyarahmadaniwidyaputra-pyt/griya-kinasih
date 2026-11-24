@extends('layouts.admin')
@section('title','Detail Foto - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Detail Foto</h1>
        <p class="admin-page-sub">Kelola judul, keterangan, dan publikasi foto galeri.</p>
    </div>
    <a href="{{ route('admin.galeri') }}" class="btn-admin-outline">&larr; Kembali</a>
</div>

<div class="galeri-detail-panel">
    <div class="galeri-detail-layout">
        <div class="galeri-detail-img">
            <img src="{{ asset('storage/' . $photo->image) }}" alt="{{ $photo->title }}">
        </div>
        <div class="galeri-detail-info">
            <h2 class="galeri-detail-title">{{ $photo->title }}</h2>
            <p class="galeri-detail-desc">{{ $photo->desc ?: '-' }}</p>
            <p class="galeri-detail-date">Ditambahkan {{ $photo->created_at->translatedFormat('d F Y') }}</p>
            @if($photo->status === 'published')
            <p class="galeri-detail-status published"><strong>Dipublikasikan</strong> &middot; Tampil di website</p>
            @else
            <p class="galeri-detail-status draft"><strong>Draf</strong> &middot; Tidak tampil di website</p>
            @endif
            <p class="galeri-detail-meta">Pratinjau tidak mengubah berkas asli.</p>
            <div class="galeri-detail-actions">
                <a href="{{ route('admin.galeri.edit', $photo) }}" class="btn-admin-primary">Edit Foto</a>
                <a href="{{ route('admin.galeri.hapus', $photo) }}" class="btn-admin-outline">Hapus Foto</a>
            </div>
        </div>
    </div>
</div>
@endsection
