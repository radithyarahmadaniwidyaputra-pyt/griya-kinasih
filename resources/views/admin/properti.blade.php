@extends('layouts.admin')
@section('title','Kelola Properti - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-properti">
    <div class="admin-header-flex">
        <div>
            <div class="admin-page-label">ADMIN</div>
            <h1 class="admin-page-title">Kelola Properti</h1>
            <p class="admin-page-sub">Tambah, ubah, dan pantau status properti.</p>
        </div>
        <button type="button" class="btn-admin-primary" id="gk-ap-open-add">+ Tambah Properti</button>
    </div>

    <div class="data-panel">
        <div class="data-panel-header">
            <div class="data-panel-title">Data Properti</div>
            <div class="data-filters">
                <input type="text" id="search-properti" class="search-input" placeholder="Cari nama atau alamat...">
                <div class="custom-dropdown" id="dropdown-tipe">
                    <div class="custom-dropdown-trigger"><span id="label-tipe">Semua Tipe</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua Tipe</button>
                        <button type="button" data-val="kos">Kos</button>
                        <button type="button" data-val="ruko">Ruko</button>
                    </div>
                </div>
                <div class="custom-dropdown" id="dropdown-status">
                    <div class="custom-dropdown-trigger"><span id="label-status">Semua Status</span></div>
                    <div class="custom-dropdown-menu">
                        <button type="button" class="selected" data-val="">Semua Status</button>
                        <button type="button" data-val="tersedia">Tersedia</button>
                        <button type="button" data-val="penuh">Penuh</button>
                        <button type="button" data-val="perlu_pemeriksaan">Perlu Pemeriksaan</button>
                    </div>
                </div>
            </div>
        </div>

        <div class="table-wrap"><table class="data-table" id="properti-table">
            <thead>
                <tr>
                    <th>Properti</th>
                    <th>Tipe</th>
                    <th>Harga</th>
                    <th>Total Unit</th>
                    <th>Tersedia</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody id="gk-ap-tbody">
                <tr><td colspan="7" style="text-align:center;padding:32px;color:#667085">Memuat data properti...</td></tr>
            </tbody>
        </table></div>

        <div class="pagination">
            <span id="gk-ap-count">0 properti</span>
            <div class="pagination-pages" id="gk-ap-pages"></div>
        </div>
    </div>

    {{-- Modal Tambah / Edit Properti --}}
    <div class="modal-overlay" id="modal-properti-form">
        <div class="modal-card" style="max-width:640px;max-height:90vh;overflow-y:auto">
            <div class="modal-header">
                <h2 class="modal-title" id="gk-ap-modal-title">Tambah Properti</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-properti-form')">&times;</button>
            </div>
            <form id="gk-ap-form">
                <input type="hidden" id="gk-ap-id">
                <div class="modal-field">
                    <label>Nama Properti</label>
                    <input type="text" id="gk-ap-name" required placeholder="Contoh: Kos Tipe A">
                </div>
                <div class="modal-row">
                    <div class="modal-field">
                        <label>Tipe</label>
                        <select id="gk-ap-type" style="width:100%;height:42px;border:1px solid #d0d5dd;border-radius:8px;padding:0 12px;font-family:inherit">
                            <option value="kos">Kos (Bulanan)</option>
                            <option value="ruko">Ruko (Tahunan)</option>
                        </select>
                    </div>
                    <div class="modal-field">
                        <label>Durasi Tagihan</label>
                        <select id="gk-ap-duration" style="width:100%;height:42px;border:1px solid #d0d5dd;border-radius:8px;padding:0 12px;font-family:inherit">
                            <option value="bulanan">Bulanan</option>
                            <option value="tahunan">Tahunan</option>
                        </select>
                    </div>
                </div>
                <div class="modal-field">
                    <label>Alamat / Lokasi</label>
                    <input type="text" id="gk-ap-address" required placeholder="Jl. ...">
                </div>
                <div class="modal-field">
                    <label>Deskripsi</label>
                    <textarea id="gk-ap-desc" rows="3" placeholder="Deskripsi singkat properti..." style="width:100%;border:1px solid #d0d5dd;border-radius:8px;padding:10px 12px;font-family:inherit"></textarea>
                </div>
                <div class="modal-row">
                    <div class="modal-field">
                        <label>Harga (Rp)</label>
                        <input type="number" id="gk-ap-price" min="0" required placeholder="1200000">
                    </div>
                    <div class="modal-field">
                        <label>Status</label>
                        <select id="gk-ap-status" style="width:100%;height:42px;border:1px solid #d0d5dd;border-radius:8px;padding:0 12px;font-family:inherit">
                            <option value="tersedia">Tersedia</option>
                            <option value="penuh">Penuh</option>
                            <option value="perlu_pemeriksaan">Perlu Pemeriksaan</option>
                        </select>
                    </div>
                </div>
                <div class="modal-row">
                    <div class="modal-field">
                        <label>Total Unit</label>
                        <input type="number" id="gk-ap-unit" min="1" required placeholder="10">
                    </div>
                    <div class="modal-field">
                        <label>Unit Tersedia</label>
                        <input type="number" id="gk-ap-available" min="0" required placeholder="10">
                    </div>
                </div>
                <div class="modal-field">
                    <label>Fasilitas</label>
                    <div class="facility-list" id="gk-ap-facilities" style="max-height:140px;overflow-y:auto"></div>
                    <div style="display:flex;gap:8px;margin-top:8px">
                        <input type="text" id="gk-ap-new-fac" placeholder="Tambah fasilitas baru..." style="flex:1;height:36px;padding:0 10px;border:1px solid #d0d5dd;border-radius:6px;font-size:12px">
                        <button type="button" id="gk-ap-add-fac" class="btn-admin-outline" style="height:36px;padding:0 12px;font-size:12px">+ Fasilitas</button>
                    </div>
                </div>
                <div class="modal-field">
                    <label>Foto Properti (Maks 2MB / gambar)</label>
                    <div id="gk-ap-existing-imgs" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:8px"></div>
                    <input type="file" id="gk-ap-images" multiple accept="image/jpeg,image/png,image/webp">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn-admin-outline" onclick="closeModal('modal-properti-form')">Batal</button>
                    <button type="submit" id="gk-ap-save-btn" class="btn-admin-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-properti', function () {
        var tbody = document.getElementById('gk-ap-tbody');
        var pagesEl = document.getElementById('gk-ap-pages');
        var allProps = [];
        var allFacs = [];
        var deletedImages = [];
        var filterType = '';
        var filterStatus = '';
        var filterSearch = '';
        var currentPage = 1;
        var lastMeta = { current_page: 1, last_page: 1, total: 0 };

        document.getElementById('gk-ap-type').addEventListener('change', function () {
            document.getElementById('gk-ap-duration').value = this.value === 'ruko' ? 'tahunan' : 'bulanan';
        });

        var unitInput = document.getElementById('gk-ap-unit');
        var availInput = document.getElementById('gk-ap-available');
        unitInput.addEventListener('input', function () {
            var u = parseInt(this.value || '0', 10);
            availInput.max = String(Math.max(0, u));
            if (!document.getElementById('gk-ap-id').value || Number(availInput.value) > u) {
                availInput.value = String(Math.max(0, u));
            }
        });

        async function loadFacilities() {
            var res = await GK.api('/facilities', { clearOn401: false });
            allFacs = (res.ok && Array.isArray(res.data)) ? res.data : [];
        }

        function renderFacilityCheckboxes(selectedIds) {
            var wrap = document.getElementById('gk-ap-facilities');
            if (!allFacs.length) {
                wrap.innerHTML = '<div style="font-size:12px;color:#667085">Belum ada fasilitas. Tambahkan di bawah.</div>';
                return;
            }
            wrap.innerHTML = allFacs.map(function (f) {
                var checked = selectedIds.indexOf(f.id) !== -1;
                return '<label style="display:inline-flex;align-items:center;gap:8px;padding:6px 10px;border:1px solid #d0d5dd;border-radius:8px;font-size:12px;line-height:16px;cursor:pointer;margin:3px;font-weight:500">' +
                    '<input type="checkbox" value="' + GK.esc(f.id) + '" style="width:16px;height:16px;min-width:16px;flex:0 0 16px;margin:0;accent-color:#1f653e" ' + (checked ? 'checked' : '') + '>' +
                    '<span>' + GK.esc(f.name) + '</span>' +
                '</label>';
            }).join('');
        }

        function renderPagination() {
            if (!pagesEl) return;
            var cur = Number(lastMeta.current_page || 1);
            var last = Number(lastMeta.last_page || 1);
            if (last <= 1) {
                pagesEl.innerHTML = '';
                return;
            }
            var html = '<button type="button" data-ap-page="' + Math.max(1, cur - 1) + '" ' + (cur <= 1 ? 'disabled style="opacity:.5;cursor:not-allowed"' : '') + '>&lsaquo;</button>';
            for (var p = 1; p <= last; p++) {
                html += '<button type="button" data-ap-page="' + p + '" class="' + (p === cur ? 'active' : '') + '">' + p + '</button>';
            }
            html += '<button type="button" data-ap-page="' + Math.min(last, cur + 1) + '" ' + (cur >= last ? 'disabled style="opacity:.5;cursor:not-allowed"' : '') + '>&rsaquo;</button>';
            pagesEl.innerHTML = html;

            pagesEl.querySelectorAll('[data-ap-page]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var targetPage = Number(btn.dataset.apPage);
                    if (targetPage >= 1 && targetPage <= last && targetPage !== currentPage) {
                        loadProperties(targetPage);
                    }
                });
            });
        }

        function renderTable() {
            var total = Number(lastMeta.total !== undefined ? lastMeta.total : allProps.length);
            document.getElementById('gk-ap-count').textContent = 'Menampilkan ' + allProps.length + ' dari ' + total + ' properti';
            renderPagination();

            if (!allProps.length) {
                tbody.innerHTML = '<tr><td colspan="7" style="text-align:center;padding:32px;color:#667085">Belum ada data properti yang sesuai filter.</td></tr>';
                return;
            }

            tbody.innerHTML = allProps.map(function (p) {
                var avail = p.available_units !== undefined ? p.available_units : Math.max(0, (p.unit || 0) - (p.occupied_unit || 0));
                var stBadge = p.status === 'tersedia'
                    ? '<span class="badge-sm badge-tersedia">Tersedia</span>'
                    : (p.status === 'perlu_pemeriksaan'
                        ? '<span class="badge-sm" style="background:#fff8e1;color:#92400e">Perlu Pemeriksaan</span>'
                        : '<span class="badge-sm badge-penuh">Penuh</span>');

                return '<tr>' +
                    '<td><div class="td-name">' + GK.esc(p.name) + '</div><div class="td-sub">' + GK.esc(p.address || '-') + '</div></td>' +
                    '<td>' + (p.type === 'ruko' ? 'Ruko' : 'Kos') + '</td>' +
                    '<td>' + GK.esc(GK.rupiah(p.price)) + ' / ' + (p.duration === 'tahunan' ? 'tahun' : 'bulan') + '</td>' +
                    '<td>' + (p.unit || 0) + '</td>' +
                    '<td>' + avail + '</td>' +
                    '<td>' + stBadge + '</td>' +
                    '<td>' +
                        '<button type="button" class="btn-action" data-edit-id="' + GK.esc(p.id) + '">Edit</button> ' +
                        '<button type="button" class="btn-action red" data-del-id="' + GK.esc(p.id) + '">Hapus</button>' +
                    '</td>' +
                '</tr>';
            }).join('');

            tbody.querySelectorAll('[data-edit-id]').forEach(function (b) {
                b.addEventListener('click', function () {
                    var prop = allProps.find(function (x) { return x.id === b.dataset.editId; });
                    if (prop) openEditModal(prop);
                });
            });

            tbody.querySelectorAll('[data-del-id]').forEach(function (b) {
                b.addEventListener('click', async function () {
                    if (!confirm('Hapus properti ini?')) return;
                    var res = await GK.api('/properties/' + encodeURIComponent(b.dataset.delId), { method: 'DELETE' });
                    if (res.ok) {
                        GK.toast('Properti berhasil dihapus.', 'success');
                        loadProperties(currentPage);
                    } else {
                        GK.toast(GK.firstError(res), 'error');
                    }
                });
            });
        }

        async function loadProperties(page) {
            currentPage = page || 1;
            var q = new URLSearchParams({ per_page: '10', page: String(currentPage) });
            if (filterType) q.set('type', filterType);
            if (filterStatus) q.set('status', filterStatus);
            if (filterSearch) q.set('search', filterSearch);

            var res = await GK.api('/properties?' + q.toString());
            allProps = (res.ok && res.data && res.data.data) ? res.data.data : [];
            lastMeta = (res.ok && res.data && res.data.meta) ? res.data.meta : { current_page: 1, last_page: 1, total: allProps.length };
            renderTable();
        }

        function openAddModal() {
            deletedImages = [];
            document.getElementById('gk-ap-modal-title').textContent = 'Tambah Properti';
            document.getElementById('gk-ap-id').value = '';
            document.getElementById('gk-ap-name').value = '';
            document.getElementById('gk-ap-type').value = 'kos';
            document.getElementById('gk-ap-duration').value = 'bulanan';
            document.getElementById('gk-ap-address').value = '';
            document.getElementById('gk-ap-desc').value = '';
            document.getElementById('gk-ap-price').value = '';
            document.getElementById('gk-ap-unit').value = '1';
            document.getElementById('gk-ap-available').value = '1';
            document.getElementById('gk-ap-available').max = '1';
            document.getElementById('gk-ap-status').value = 'tersedia';
            document.getElementById('gk-ap-images').value = '';
            document.getElementById('gk-ap-existing-imgs').innerHTML = '';
            renderFacilityCheckboxes([]);
            openModal('modal-properti-form');
        }

        function openEditModal(p) {
            deletedImages = [];
            var totalUnit = Number(p.unit || 1);
            var availUnit = Math.max(0, totalUnit - Number(p.occupied_unit || 0));
            document.getElementById('gk-ap-modal-title').textContent = 'Edit Properti';
            document.getElementById('gk-ap-id').value = p.id;
            document.getElementById('gk-ap-name').value = p.name || '';
            document.getElementById('gk-ap-type').value = p.type || 'kos';
            document.getElementById('gk-ap-duration').value = p.duration || 'bulanan';
            document.getElementById('gk-ap-address').value = p.address || '';
            document.getElementById('gk-ap-desc').value = p.description || '';
            document.getElementById('gk-ap-price').value = parseInt(p.price || 0, 10);
            document.getElementById('gk-ap-unit').value = String(totalUnit);
            document.getElementById('gk-ap-available').value = String(availUnit);
            document.getElementById('gk-ap-available').max = String(totalUnit);
            document.getElementById('gk-ap-status').value = p.status || 'tersedia';
            document.getElementById('gk-ap-images').value = '';

            var imgWrap = document.getElementById('gk-ap-existing-imgs');
            var imgs = Array.isArray(p.images) ? p.images : [];
            imgWrap.innerHTML = imgs.map(function (im) {
                var u = im.image_url || GK.storageUrl(im.image_path);
                return '<div data-img-wrap="' + GK.esc(im.id) + '" style="position:relative;width:72px;height:54px;border-radius:6px;overflow:hidden;border:1px solid #d0d5dd">' +
                    '<img src="' + GK.esc(u) + '" style="width:100%;height:100%;object-fit:cover">' +
                    '<button type="button" data-del-img="' + GK.esc(im.id) + '" style="position:absolute;top:2px;right:2px;width:18px;height:18px;border-radius:50%;border:none;background:rgba(180,35,24,.9);color:#fff;font-size:11px;cursor:pointer;line-height:1">&times;</button>' +
                '</div>';
            }).join('');
            imgWrap.querySelectorAll('[data-del-img]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    deletedImages.push(btn.dataset.delImg);
                    var wrap = btn.closest('[data-img-wrap]');
                    if (wrap) wrap.remove();
                });
            });

            var facIds = (p.facilities || []).map(function (f) { return f.id; });
            renderFacilityCheckboxes(facIds);
            openModal('modal-properti-form');
        }

        document.getElementById('gk-ap-open-add').addEventListener('click', openAddModal);

        document.getElementById('gk-ap-add-fac').addEventListener('click', async function () {
            var input = document.getElementById('gk-ap-new-fac');
            var name = input.value.trim();
            if (!name) return;
            var res = await GK.api('/facilities', { method: 'POST', body: { name: name } });
            if (res.ok && res.data) {
                allFacs.push(res.data);
                var checked = Array.from(document.querySelectorAll('#gk-ap-facilities input:checked')).map(function (c) { return c.value; });
                checked.push(res.data.id);
                renderFacilityCheckboxes(checked);
                input.value = '';
                GK.toast('Fasilitas ditambahkan.', 'success');
            } else {
                GK.toast(GK.firstError(res), 'error');
            }
        });

        document.getElementById('gk-ap-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            var id = document.getElementById('gk-ap-id').value;
            var btn = document.getElementById('gk-ap-save-btn');
            var totalUnit = Math.max(1, parseInt(document.getElementById('gk-ap-unit').value || '1', 10));
            var availUnit = Math.max(0, Math.min(totalUnit, parseInt(document.getElementById('gk-ap-available').value || '0', 10)));
            var occupiedUnit = Math.max(0, totalUnit - availUnit);

            var fd = new FormData();
            if (id) {
                fd.append('_method', 'PATCH');
                fd.append('facilities_submitted', '1');
            }
            fd.append('name', document.getElementById('gk-ap-name').value.trim());
            fd.append('type', document.getElementById('gk-ap-type').value);
            fd.append('duration', document.getElementById('gk-ap-duration').value);
            fd.append('address', document.getElementById('gk-ap-address').value.trim());
            fd.append('description', document.getElementById('gk-ap-desc').value.trim());
            fd.append('price', document.getElementById('gk-ap-price').value);
            fd.append('unit', String(totalUnit));
            fd.append('occupied_unit', String(occupiedUnit));
            fd.append('status', document.getElementById('gk-ap-status').value);

            document.querySelectorAll('#gk-ap-facilities input:checked').forEach(function (c) {
                fd.append('facilities[]', c.value);
            });
            deletedImages.forEach(function (imgId) {
                fd.append('deleted_images[]', imgId);
            });
            var files = document.getElementById('gk-ap-images').files;
            for (var i = 0; i < files.length; i++) {
                fd.append('images[]', files[i]);
            }

            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
            var url = id ? ('/properties/' + encodeURIComponent(id)) : '/properties';
            var res = await GK.api(url, { method: 'POST', body: fd });
            btn.disabled = false;
            btn.textContent = 'Simpan';

            if (res.ok) {
                closeModal('modal-properti-form');
                GK.toast(id ? 'Properti diperbarui.' : 'Properti ditambahkan.', 'success');
                loadProperties(currentPage);
            } else {
                GK.toast(GK.firstError(res), 'error');
            }
        });

        var searchTimer = null;
        document.getElementById('search-properti').addEventListener('input', function () {
            clearTimeout(searchTimer);
            var val = this.value.trim();
            searchTimer = setTimeout(function () {
                filterSearch = val;
                loadProperties(1);
            }, 250);
        });
        document.querySelectorAll('#dropdown-tipe .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-tipe', 'label-tipe', b.textContent, function () {
                    filterType = b.dataset.val || '';
                    loadProperties(1);
                });
            });
        });
        document.querySelectorAll('#dropdown-status .custom-dropdown-menu button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectDropdown('dropdown-status', 'label-status', b.textContent, function () {
                    filterStatus = b.dataset.val || '';
                    loadProperties(1);
                });
            });
        });

        Promise.all([loadFacilities(), loadProperties(1)]);
    });
})();
</script>
@endpush
