@extends('layouts.admin')
@section('title','Kelola Galeri Foto - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Kelola Galeri Foto</h1>
        <p class="admin-page-sub">Kelola foto yang ditampilkan pada galeri website.</p>
    </div>
    <a href="{{ route('admin.galeri.tambah') }}" class="btn-admin-primary">+ Tambah Foto</a>
</div>

<div class="data-panel" style="margin-top:24px">
    <div class="data-panel-header">
        <div class="data-panel-title" style="font-weight:700">{{ $photos->count() }} foto &middot; {{ $published }} dipublikasikan &middot; {{ $draft }} draf</div>
        <a href="{{ route('beranda') }}" class="btn-admin-outline" target="_blank">Lihat Galeri Website</a>
    </div>

    @if(session('galeri_msg'))
    <div class="galeri-flash" style="margin-top:16px;padding:10px 16px;border-radius:8px;background:#f8fffd;border:1px solid #cdeed9;color:#1f653e;font-size:13px;font-weight:500">
        {{ session('galeri_msg') }}
    </div>
    @endif

    <div class="galeri-grid">
        @forelse($photos as $photo)
        <div class="galeri-card">
            <div class="galeri-card-img">
                <img src="{{ asset('storage/' . $photo->image) }}" alt="{{ $photo->title }}">
            </div>
            <div class="galeri-card-body">
                <div class="galeri-card-title">{{ $photo->title }}</div>
                <div class="galeri-card-desc">{{ $photo->desc }}</div>
                <div class="galeri-card-date">Ditambahkan {{ $photo->created_at->translatedFormat('d F Y') }}</div>
                @if($photo->status === 'published')
                <div class="galeri-card-status published">Dipublikasikan</div>
                @else
                <div class="galeri-card-status draft">Draf &middot; Tidak tampil di website</div>
                @endif
                <div class="galeri-card-actions">
                    <a href="{{ route('admin.galeri.detail', $photo) }}" class="btn-action">Lihat</a>
                    <a href="{{ route('admin.galeri.edit', $photo) }}" class="btn-action">Edit</a>
                    <a href="{{ route('admin.galeri.hapus', $photo) }}" class="btn-action red">Hapus</a>
                </div>
            </div>
        </div>
        @empty
        <div style="grid-column:1/-1;text-align:center;padding:48px 0;color:#667085;font-size:14px">
            Belum ada foto. Klik <strong>+ Tambah Foto</strong> untuk mengunggah.
        </div>
        @endforelse
    </div>
</div>
@endsection
