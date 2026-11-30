@extends('layouts.app')
@section('title', 'Edit Profil - Griya Kinasih')

@section('page-header')
    <h1>Profil Saya</h1>
    <p>Kelola informasi akun dan akses sewaan kamu.</p>
@endsection

@section('content')
<section data-page="edit-profil" style="max-width:1220px;margin:0 auto;padding:30px 20px 60px;min-height:610px">
    <div class="profile-layout">
        @include('partials.profile-sidebar', ['active' => 'edit'])

        <div class="profile-content">
            <form id="gk-edit-profil-form" style="border:1px solid #eceef2;border-radius:12px;padding:24px 24px 36px">
                <div id="gk-ep-notice" style="display:none;margin-bottom:16px;padding:10px 14px;border-radius:8px;background:#fff8e1;border:1px solid #fcd34d;color:#92400e;font-size:13px">
                    Mohon lengkapi nomor telepon WhatsApp Anda terlebih dahulu.
                </div>
                <div id="gk-ep-msg" style="display:none;margin-bottom:16px;padding:10px 14px;border-radius:8px;font-size:13px"></div>
                <div class="form-grid">
                    <label class="form-group">
                        Nama
                        <input type="text" id="gk-ep-name" name="name" class="form-input" required>
                    </label>
                    <label class="form-group">
                        Email
                        <input type="email" id="gk-ep-email" class="form-input" disabled>
                    </label>
                    <label class="form-group">
                        No. Telepon (WhatsApp)
                        <input type="text" id="gk-ep-phone" name="phone_number" class="form-input" placeholder="081234567890">
                    </label>
                </div>
                <button type="submit" id="gk-ep-submit" class="btn-primary btn-lg" style="margin-top:27px">Simpan Perubahan</button>
            </form>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('[data-page="edit-profil"]', async function () {
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=/profil/edit';
            return;
        }
        var params = new URLSearchParams(window.location.search);
        if (params.get('complete') === '1') {
            document.getElementById('gk-ep-notice').style.display = 'block';
        }

        var res = await GK.api('/profile');
        if (!res.ok || !res.data) {
            window.location.href = '/login?redirect=/profil/edit';
            return;
        }
        var u = res.data;
        document.getElementById('gk-ep-name').value = u.name || '';
        document.getElementById('gk-ep-email').value = u.email || '';
        document.getElementById('gk-ep-phone').value = u.phone_number || '';

        var form = document.getElementById('gk-edit-profil-form');
        form.addEventListener('submit', async function (e) {
            e.preventDefault();
            var btn = document.getElementById('gk-ep-submit');
            var msg = document.getElementById('gk-ep-msg');
            btn.disabled = true;
            btn.textContent = 'Menyimpan...';
            msg.style.display = 'none';

            var patchRes = await GK.api('/profile', {
                method: 'PATCH',
                body: {
                    name: document.getElementById('gk-ep-name').value.trim(),
                    phone_number: document.getElementById('gk-ep-phone').value.trim() || null
                }
            });

            btn.disabled = false;
            btn.textContent = 'Simpan Perubahan';

            if (patchRes.ok && patchRes.data) {
                await GK.setSession(GK.getToken(), patchRes.data);
                GK.hydrateNavbar();
                msg.style.cssText = 'display:block;margin-bottom:16px;padding:10px 14px;border-radius:8px;font-size:13px;background:#f3fbf6;border:1px solid #cdeed9;color:#1f653e';
                msg.textContent = 'Profil berhasil diperbarui.';
                GK.toast('Profil berhasil diperbarui!', 'success');
            } else {
                msg.style.cssText = 'display:block;margin-bottom:16px;padding:10px 14px;border-radius:8px;font-size:13px;background:#fef2f2;border:1px solid #fecaca;color:#b42318';
                msg.textContent = GK.firstError(patchRes);
            }
        });
    });
})();
</script>
@endpush
