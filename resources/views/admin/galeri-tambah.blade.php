@extends('layouts.admin')
@section('title','Tambah Foto - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Tambah Foto</h1>
        <p class="admin-page-sub">Kelola judul, keterangan, dan publikasi foto galeri.</p>
    </div>
    <a href="{{ route('admin.galeri') }}" class="btn-admin-outline">&larr; Kembali</a>
</div>

<form method="POST" action="{{ route('admin.galeri.store') }}" enctype="multipart/form-data" id="formTambah">
    @csrf
    <div class="galeri-detail-panel">
        <div class="galeri-detail-layout">
            <div class="galeri-edit-left">
                <div class="galeri-upload-area" id="uploadArea" onclick="document.getElementById('uploadInput').click()">
                    <div class="galeri-upload-preview" id="uploadPreview" style="display:none"></div>
                    <div class="galeri-upload-placeholder" id="uploadPlaceholder">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#667085" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        <p class="upload-title">Unggah satu atau beberapa foto</p>
                        <p class="upload-hint">JPG, PNG, atau WEBP &middot; Maksimal 5 MB per foto</p>
                        <button type="button" class="btn-admin-primary" style="margin-top:12px" onclick="event.stopPropagation();document.getElementById('uploadInput').click()">Pilih Foto</button>
                    </div>
                    <input type="file" name="photos[]" id="uploadInput" accept="image/jpeg,image/png,image/webp" multiple style="display:none" onchange="handleUpload(this)">
                </div>

                @if($errors->any())
                <div style="margin-top:12px;padding:10px 16px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#dc2626;font-size:13px">
                    {{ $errors->first() }}
                </div>
                @endif

                <div class="galeri-edit-form" id="uploadForm" style="display:none">
                    <div id="uploadFields"></div>
                    <div class="galeri-edit-field">
                        <label>Keterangan (opsional)</label>
                        <input type="text" name="caption" placeholder="Tambahkan keterangan foto">
                    </div>
                    <div class="galeri-edit-field">
                        <label>Urutan Tampil (angka lebih kecil tampil lebih awal)</label>
                        <input type="number" name="order" min="0" value="0">
                    </div>
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#344054;margin-top:12px;cursor:pointer">
                        <input type="checkbox" name="is_active" value="1" checked>
                        Langsung publikasikan ke Beranda "Suasana Griya Kinasih"
                    </label>
                    <div class="galeri-edit-actions">
                        <a href="{{ route('admin.galeri') }}" class="btn-admin-outline">Batal</a>
                        <button type="submit" class="btn-admin-primary">Simpan Foto</button>
                    </div>
                </div>

                <p class="galeri-upload-note" id="uploadNote">Pilih foto untuk melihat preview sebelum menyimpan.</p>
            </div>
            <div class="galeri-edit-sidebar">
                <h3 class="galeri-edit-sidebar-title">Publikasi galeri</h3>
                <p class="galeri-edit-sidebar-desc">Foto yang dipublikasikan langsung tampil pada bagian Galeri Beranda sesuai nomor urutannya.</p>
            </div>
        </div>
    </div>
</form>

@push('js')
<script>
function handleUpload(input) {
    var preview = document.getElementById('uploadPreview');
    var placeholder = document.getElementById('uploadPlaceholder');
    var form = document.getElementById('uploadForm');
    var fields = document.getElementById('uploadFields');
    var note = document.getElementById('uploadNote');

    if (!input.files || input.files.length === 0) return;

    preview.innerHTML = '';
    fields.innerHTML = '';
    preview.style.display = 'flex';
    placeholder.style.display = 'none';
    form.style.display = 'block';
    note.style.display = 'none';

    var files = Array.from(input.files);
    files.forEach(function(file, i) {
        var reader = new FileReader();
        reader.onload = function(e) {
            var imgWrap = document.createElement('div');
            imgWrap.className = 'galeri-upload-thumb';
            var img = document.createElement('img');
            img.src = e.target.result;
            img.alt = file.name;
            imgWrap.appendChild(img);

            var info = document.createElement('div');
            info.className = 'galeri-upload-thumb-info';
            info.innerHTML = '<span class="thumb-name">' + file.name.replace(/</g,'&lt;') + '</span><span class="thumb-date">{{ now()->translatedFormat("d F Y") }} &middot; Draf</span>';
            imgWrap.appendChild(info);

            preview.appendChild(imgWrap);
        };
        reader.readAsDataURL(file);

        var nameWithout = file.name.replace(/\.[^.]+$/,'');
        var label = files.length > 1 ? 'Judul foto ' + (i + 1) : 'Judul foto';
        var fieldDiv = document.createElement('div');
        fieldDiv.className = 'galeri-edit-field';
        fieldDiv.innerHTML = '<label>' + label + '</label><input type="text" name="titles[]" placeholder="Judul foto" value="' + nameWithout.replace(/"/g,'&quot;') + '" required>';
        fields.appendChild(fieldDiv);
    });
}
</script>
@endpush
@endsection
