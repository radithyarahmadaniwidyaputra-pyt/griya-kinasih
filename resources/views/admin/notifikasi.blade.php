@extends('layouts.admin')
@section('title','Kelola Notifikasi - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-notif">
    <div class="admin-header-flex">
        <div>
            <div class="admin-page-label">ADMIN</div>
            <h1 class="admin-page-title">Kelola Notifikasi</h1>
            <p class="admin-page-sub">Kelola pengumuman dan pantau notifikasi sistem untuk penyewa.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap">
            <a href="{{ route('admin.notifikasi-pengguna') }}" class="btn-admin-outline" style="text-decoration:none">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                Kanal &amp; status WhatsApp
            </a>
            <button type="button" class="btn-admin-primary" onclick="openModal('modal-buat-notif')">+ Buat Notifikasi</button>
        </div>
    </div>

    <div class="notif-list" id="notif-container">
        <div style="background:#fff;border:1px solid #eceef2;border-radius:12px;padding:36px;text-align:center;color:#667085;font-size:14px">Memuat notifikasi sistem...</div>
    </div>

    {{-- Modal Buat Notifikasi --}}
    <div class="modal-overlay" id="modal-buat-notif">
        <div class="modal-card">
            <div class="modal-header">
                <h2 class="modal-title">Buat Notifikasi</h2>
                <button type="button" class="modal-close" onclick="closeModal('modal-buat-notif')">&times;</button>
            </div>
            <form id="gk-an-form">
                <div class="modal-field">
                    <label>Judul</label>
                    <input type="text" id="notif-input-judul" required placeholder="Contoh: Informasi Pemeliharaan">
                </div>
                <div class="modal-field">
                    <label>Pesan</label>
                    <textarea id="notif-input-pesan" rows="3" required placeholder="Tulis isi pesan notifikasi..." style="width:100%;border:1px solid #d0d5dd;border-radius:8px;padding:10px 12px;font-family:inherit"></textarea>
                </div>
                <div class="modal-field">
                    <label>Target Penerima</label>
                    <select id="notif-input-target" required style="width:100%;height:42px;border:1px solid #d0d5dd;border-radius:8px;padding:0 12px;font-family:inherit">
                        <option value="">-- Pilih Target Penerima --</option>
                        <option value="all">Semua Pengguna</option>
                        <option value="active_tenants">Penghuni Aktif</option>
                        <option value="waiting_list">Waiting List</option>
                        <option value="overdue_bills">Penghuni Tagihan Belum Lunas</option>
                    </select>
                </div>
                <label style="display:flex;align-items:center;gap:8px;font-size:13px;color:#344054;margin-top:8px;cursor:pointer">
                    <input type="checkbox" id="notif-input-send-now" checked>
                    Langsung kirim via WhatsApp (OpenWA) setelah dibuat
                </label>
                <div class="modal-footer">
                    <button type="button" class="btn-admin-outline" onclick="closeModal('modal-buat-notif')">Batal</button>
                    <button type="submit" id="gk-an-submit" class="btn-admin-primary">Simpan &amp; Kirim</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-notif', function () {
        var wrap = document.getElementById('notif-container');

        async function loadNotifs() {
            var res = await GK.api('/system-notifications?per_page=50');
            var items = (res.ok && res.data && res.data.data) ? res.data.data : [];

            if (!items.length) {
                wrap.innerHTML = '<div style="background:#fff;border:1px solid #eceef2;border-radius:12px;padding:40px;text-align:center;color:#667085;font-size:14px">Belum ada notifikasi sistem. Klik "+ Buat Notifikasi" untuk mengirim pengumuman.</div>';
                return;
            }

            wrap.innerHTML = items.map(function (n) {
                var audienceMap = {
                    all: 'Semua Pengguna',
                    active_tenants: 'Penghuni Aktif',
                    waiting_list: 'Waiting List',
                    overdue_bills: 'Tagihan Belum Lunas',
                    single: (n.user && n.user.name) ? ('Personal: ' + n.user.name) : 'Personal'
                };
                return '<div class="notif-card ' + (n.is_read ? '' : 'unread') + '">' +
                    '<div class="notif-icon info" style="color:#1f653e;background:#dff5e7">' +
                        '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>' +
                    '</div>' +
                    '<div class="notif-body">' +
                        '<div class="notif-title">' + GK.esc(n.title) + '</div>' +
                        '<div class="notif-text">' + GK.esc(n.message) + '</div>' +
                        '<div class="notif-time">' + GK.esc(audienceMap[n.target_audience] || n.target_audience || 'Sistem') + ' · ' + GK.esc(GK.dateTime(n.created_at)) + '</div>' +
                    '</div>' +
                    '<div class="notif-actions">' +
                        '<button type="button" class="btn-action" data-send-id="' + GK.esc(n.id) + '">Kirim Broadcast</button>' +
                        (!n.is_read ? '<button type="button" class="btn-action" data-read-id="' + GK.esc(n.id) + '">Tandai dibaca</button>' : '') +
                        '<button type="button" class="btn-action red" data-del-id="' + GK.esc(n.id) + '">Hapus</button>' +
                    '</div>' +
                '</div>';
            }).join('');

            wrap.querySelectorAll('[data-send-id]').forEach(function (b) {
                b.addEventListener('click', async function () {
                    b.disabled = true;
                    var sr = await GK.api('/system-notifications/' + encodeURIComponent(b.dataset.sendId) + '/send', { method: 'POST' });
                    b.disabled = false;
                    if (sr.ok) {
                        var st = sr.data && sr.data.whatsapp_status;
                        var tType = (st === 'failed' || st === 'partial') ? 'error' : ((st === 'disabled' || st === 'no_phone') ? 'info' : 'success');
                        GK.toast(sr.message || 'Notifikasi dikirim.', tType);
                    } else {
                        GK.toast(GK.firstError(sr), 'error');
                    }
                });
            });

            wrap.querySelectorAll('[data-read-id]').forEach(function (b) {
                b.addEventListener('click', async function () {
                    var rr = await GK.api('/system-notifications/' + encodeURIComponent(b.dataset.readId) + '/read', { method: 'PATCH' });
                    if (rr.ok) loadNotifs();
                });
            });

            wrap.querySelectorAll('[data-del-id]').forEach(function (b) {
                b.addEventListener('click', async function () {
                    if (!confirm('Hapus notifikasi ini?')) return;
                    var dr = await GK.api('/system-notifications/' + encodeURIComponent(b.dataset.delId), { method: 'DELETE' });
                    if (dr.ok) { GK.toast('Notifikasi dihapus.', 'success'); loadNotifs(); }
                    else GK.toast(GK.firstError(dr), 'error');
                });
            });
        }

        document.getElementById('gk-an-form').addEventListener('submit', async function (e) {
            e.preventDefault();
            var btn = document.getElementById('gk-an-submit');
            var title = document.getElementById('notif-input-judul').value.trim();
            var message = document.getElementById('notif-input-pesan').value.trim();
            var target = document.getElementById('notif-input-target').value;
            var sendNow = document.getElementById('notif-input-send-now').checked;

            if (!title || !message || !target) {
                GK.toast('Target penerima, judul, dan pesan wajib diisi.', 'error');
                return;
            }

            btn.disabled = true;
            btn.textContent = 'Memproses...';
            var res = await GK.api('/system-notifications', {
                method: 'POST',
                body: { title: title, message: message, target_audience: target, type: 'pengumuman_sistem' }
            });

            if (res.ok && res.data && sendNow) {
                var sr = await GK.api('/system-notifications/' + encodeURIComponent(res.data.id) + '/send', { method: 'POST' });
                if (!sr.ok) {
                    GK.toast('Notifikasi tersimpan, namun kirim broadcast: ' + GK.firstError(sr), 'info');
                } else {
                    var st = sr.data && sr.data.whatsapp_status;
                    var tType = (st === 'failed' || st === 'partial') ? 'error' : ((st === 'disabled' || st === 'no_phone') ? 'info' : 'success');
                    GK.toast(sr.message || 'Notifikasi dibuat & dikirim.', tType);
                }
            } else if (res.ok) {
                GK.toast('Draft notifikasi berhasil dibuat.', 'success');
            } else {
                GK.toast(GK.firstError(res), 'error');
            }

            btn.disabled = false;
            btn.textContent = 'Simpan & Kirim';
            if (res.ok) {
                document.getElementById('notif-input-judul').value = '';
                document.getElementById('notif-input-pesan').value = '';
                closeModal('modal-buat-notif');
                loadNotifs();
            }
        });

        loadNotifs();
    });
})();
</script>
@endpush
