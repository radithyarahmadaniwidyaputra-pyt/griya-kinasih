@extends('layouts.app')
@section('title', 'Waiting List - Griya Kinasih')

@section('page-header')
    <h1>Waiting List Saya</h1>
    <p>Daftar properti yang sedang Anda tunggu ketersediaannya.</p>
@endsection

@section('content')
<section id="gk-page-wl" style="max-width:1220px;margin:0 auto;padding:30px 20px 60px;min-height:626px">
    <div id="gk-wl-container">
        <div style="background:#fff;border:1px solid #eceef2;border-radius:12px;padding:40px;text-align:center;color:#667085;font-size:14px">Memuat waiting list...</div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-wl', async function () {
        var box = document.getElementById('gk-wl-container');
        if (!GK.getToken()) {
            box.innerHTML = '<div class="wl-card">' +
                '<svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#222" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="16" r="1"></circle><rect x="3" y="10" width="18" height="12" rx="2"></rect><path d="M7 10V7a5 5 0 0 1 10 0v3"></path></svg>' +
                '<div style="font-size:24px;line-height:32px;font-weight:700;color:#333;margin-top:6px">Login diperlukan</div>' +
                '<div style="font-size:16px;line-height:24px;color:#475467;margin-top:6px">Silakan login untuk melihat waiting list Anda.</div>' +
                '<a href="/login?redirect=/waiting-list" class="btn-primary btn-lg" style="text-decoration:none;margin-top:16px;width:180px;justify-content:center">Login Sekarang</a>' +
            '</div>';
            return;
        }

        async function loadWl() {
            var res = await GK.api('/waiting-lists?per_page=50');
            if (!res.ok) {
                box.innerHTML = '<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:12px;padding:24px;color:#b42318;font-size:14px">' + GK.esc(GK.firstError(res)) + '</div>';
                return;
            }
            var items = (res.data && res.data.data) ? res.data.data : [];
            if (!items.length) {
                box.innerHTML = '<div class="wl-card">' +
                    '<svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#222" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>' +
                    '<div style="font-size:24px;line-height:32px;font-weight:700;color:#333;margin-top:9px">Waiting list masih kosong</div>' +
                    '<div style="font-size:16px;line-height:24px;color:#475467;margin-top:6px">Properti yang sedang penuh dapat kamu masukkan ke waiting list.</div>' +
                    '<a href="/properti" class="btn-primary btn-lg" style="text-decoration:none;margin-top:16px;width:180px;justify-content:center;border-radius:23px">Lihat Properti</a>' +
                '</div>';
                return;
            }

            var todayDate = new Date();
            var todayStr = todayDate.toISOString().slice(0, 10);
            var maxDate = new Date(todayDate.getTime() + 7 * 24 * 60 * 60 * 1000);
            var maxStr = maxDate.toISOString().slice(0, 10);
            box.innerHTML = '<div style="display:flex;flex-direction:column;gap:16px">' + items.map(function (w) {
                var wm = GK.wlStatusMeta(w.status);
                var prop = w.property || {};
                var actionHtml = '';
                if (w.status === 'ditawarkan') {
                    actionHtml += '<div style="margin-top:14px;padding:12px;border-radius:8px;background:#eff6ff;border:1px solid #bfdbfe">' +
                        '<div style="font-size:13px;font-weight:600;color:#1d4ed8">Unit tersedia untuk Anda!</div>' +
                        '<div style="font-size:12px;color:#1e40af;margin-top:2px">Batas konfirmasi: ' + GK.esc(GK.dateTime(w.confirmation_deadline_at)) + '</div>' +
                        '<div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-top:10px">' +
                            '<input type="date" id="gk-wl-date-' + GK.esc(w.id) + '" class="form-input" value="' + todayStr + '" min="' + todayStr + '" max="' + maxStr + '" style="width:170px;height:38px">' +
                            '<button type="button" data-confirm-wl="' + GK.esc(w.id) + '" class="btn-primary" style="height:38px;padding:0 16px">Booking Sekarang</button>' +
                        '</div>' +
                    '</div>';
                }
                if (w.status === 'menunggu' || w.status === 'ditawarkan') {
                    actionHtml += '<button type="button" data-cancel-wl="' + GK.esc(w.id) + '" class="btn-outline" style="margin-top:14px;border-color:#ef4444;color:#ef4444;height:38px;padding:0 16px">Batalkan Waiting List</button>';
                }

                return '<div style="border:1px solid #eceef2;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(16,24,40,.05);padding:18px 20px">' +
                    '<div class="detail-row" style="padding-top:4px"><span>Properti</span><strong>' + GK.esc(prop.name || '-') + ' (' + GK.esc(GK.rupiah(prop.price)) + ')</strong></div>' +
                    '<div class="detail-row"><span>Status</span><span class="badge" style="background:' + wm.bg + ';color:' + wm.color + '">' + GK.esc(wm.label) + '</span></div>' +
                    '<div class="detail-row" style="border-bottom:none"><span>Tanggal masuk</span><strong>' + GK.esc(GK.shortDate(w.created_at)) + '</strong></div>' +
                    actionHtml +
                '</div>';
            }).join('') + '</div>';

            box.querySelectorAll('[data-cancel-wl]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    if (!confirm('Batalkan antrean waiting list ini?')) return;
                    var cr = await GK.api('/waiting-lists/' + encodeURIComponent(btn.dataset.cancelWl) + '/cancel', { method: 'PATCH' });
                    if (cr.ok) { GK.toast('Waiting list dibatalkan.', 'success'); loadWl(); }
                    else GK.toast(GK.firstError(cr), 'error');
                });
            });

            box.querySelectorAll('[data-confirm-wl]').forEach(function (btn) {
                btn.addEventListener('click', async function () {
                    var id = btn.dataset.confirmWl;
                    var dateEl = document.getElementById('gk-wl-date-' + id);
                    btn.disabled = true;
                    var cr = await GK.api('/waiting-lists/' + encodeURIComponent(id) + '/confirm', {
                        method: 'POST',
                        body: { start_date: dateEl ? dateEl.value : todayStr }
                    });
                    btn.disabled = false;
                    if (cr.ok && cr.data && cr.data.id) {
                        GK.toast('Konfirmasi berhasil! Lanjutkan pembayaran.', 'success');
                        window.location.href = '/booking/' + encodeURIComponent(cr.data.id) + '/pembayaran';
                    } else {
                        GK.toast(GK.firstError(cr), 'error');
                    }
                });
            });
        }

        loadWl();
    });
})();
</script>
@endpush
