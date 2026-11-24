@extends('layouts.admin')
@section('title','Hapus Foto - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Hapus Foto</h1>
        <p class="admin-page-sub">Konfirmasi penghapusan foto galeri.</p>
    </div>
    <a href="{{ route('admin.galeri.detail', $photo) }}" class="btn-admin-outline">&larr; Kembali</a>
</div>

<div class="galeri-detail-panel">
    <div class="galeri-hapus-layout">
        <div class="galeri-hapus-img">
            <img src="{{ asset('storage/' . $photo->image) }}" alt="{{ $photo->title }}">
        </div>
        <div class="galeri-hapus-info">
            <h2 class="galeri-detail-title">Hapus foto &ldquo;{{ $photo->title }}&rdquo;?</h2>
            <p class="galeri-detail-desc">Foto akan dihapus dari galeri admin. Tindakan ini tidak dapat dibatalkan.</p>
            @if($photo->status === 'published')
            <p class="galeri-hapus-warning published">Foto yang dihapus tidak akan ditampilkan lagi pada galeri website.</p>
            @else
            <p class="galeri-hapus-warning draft">Status: Draf &middot; Foto ini tidak ditampilkan kepada pengunjung.</p>
            @endif
            <div class="galeri-hapus-actions">
                <a href="{{ route('admin.galeri.detail', $photo) }}" class="btn-admin-outline">Batal</a>
                <form method="POST" action="{{ route('admin.galeri.destroy', $photo) }}" style="display:inline">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn-hapus-confirm">Ya, Hapus Foto</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
