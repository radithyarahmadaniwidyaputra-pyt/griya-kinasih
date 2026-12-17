@extends('layouts.admin')
@section('title','Edit Foto - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Edit Foto</h1>
        <p class="admin-page-sub">Kelola judul, keterangan, dan publikasi foto galeri.</p>
    </div>
    <a href="{{ route('admin.galeri.detail', $photo) }}" class="btn-admin-outline">&larr; Kembali</a>
</div>

<form method="POST" action="{{ route('admin.galeri.update', $photo) }}" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    <div class="galeri-detail-panel">
        <div class="galeri-detail-layout">
            <div class="galeri-edit-left">
                <div class="galeri-detail-img">
                    <img src="{{ asset('storage/' . $photo->image_path) }}" alt="{{ $photo->title }}" id="editPreviewImg">
                </div>
                <button type="button" class="btn-admin-outline" style="margin-top:12px" onclick="document.getElementById('editFileInput').click()">Ganti Foto</button>
                <p class="upload-hint" style="margin:6px 0 0;font-size:12px;color:#667085">JPG, PNG, atau WEBP &middot; Maksimal 5 MB per foto</p>
                <input type="file" name="photo" id="editFileInput" accept="image/jpeg,image/png,image/webp" style="display:none" onchange="previewEditPhoto(this)">

                @if($errors->any())
                <div style="margin-top:12px;padding:10px 16px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#dc2626;font-size:13px">
                    {{ $errors->first() }}
                </div>
                @endif

                <div class="galeri-edit-form">
                    <div class="galeri-edit-field">
                        <label>Judul foto</label>
                        <input type="text" name="title" value="{{ old('title', $photo->title) }}" required>
                    </div>
                    <div class="galeri-edit-field">
                        <label>Keterangan (opsional)</label>
                        <input type="text" name="caption" value="{{ old('caption', $photo->caption) }}">
                    </div>
                    <div class="galeri-edit-field">
                        <label>Urutan Tampil (angka lebih kecil tampil lebih awal)</label>
                        <input type="number" name="order" min="0" value="{{ old('order', $photo->order ?? 0) }}" required>
                    </div>

                    @if($photo->is_active)
                    <p class="galeri-detail-status published" style="margin-top:16px"><strong>Dipublikasikan</strong> &middot; Tampil di website</p>
                    @else
                    <p class="galeri-detail-status draft" style="margin-top:16px"><strong>Status: Draf</strong> &middot; Tidak tampil di website</p>
                    @endif

                    <div class="galeri-edit-actions">
                        <a href="{{ route('admin.galeri.detail', $photo) }}" class="btn-admin-outline">Batal</a>
                        <button type="submit" class="btn-admin-primary">Simpan Perubahan</button>
                        @if(!$photo->is_active)
                        <button type="submit" name="publish" value="1" class="btn-admin-outline">Publikasikan Foto</button>
                        @else
                        <button type="submit" name="publish" value="0" class="btn-admin-outline">Jadikan Draf</button>
                        @endif
                    </div>
                </div>
            </div>
            <div class="galeri-edit-sidebar">
                <h3 class="galeri-edit-sidebar-title">Publikasi galeri</h3>
                <p class="galeri-edit-sidebar-desc">Foto berstatus draf hanya dapat dilihat oleh admin.</p>
            </div>
        </div>
    </div>
</form>

@push('js')
<script>
function previewEditPhoto(input) {
    if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('editPreviewImg').src = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
    }
}
</script>
@endpush
@endsection
