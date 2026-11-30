@extends('layouts.app')
@section('title', 'Profil Saya - Griya Kinasih')

@section('page-header')
    <h1>Profil Saya</h1>
    <p>Kelola informasi akun dan akses sewaan kamu.</p>
@endsection

@section('content')
<section data-page="profil" style="max-width:1220px;margin:0 auto;padding:30px 20px 60px;min-height:610px">
    <div class="profile-layout">
        @include('partials.profile-sidebar', ['active' => 'profil'])

        <div class="profile-content">
            <div id="gk-prof-incomplete" style="display:none;margin-bottom:18px;padding:12px 16px;border-radius:10px;background:#fff8e1;border:1px solid #fcd34d;color:#92400e;font-size:13px">
                Nomor telepon WhatsApp Anda belum lengkap. <a href="{{ route('edit-profil') }}" style="color:#1f653e;font-weight:600">Lengkapi sekarang</a> agar notifikasi tagihan dan pembayaran dapat dikirimkan.
            </div>
            <div style="display:flex;align-items:flex-start;gap:15px">
                <div id="gk-prof-initials" style="width:70px;height:70px;flex:none;border-radius:50%;background:#dff5e7;color:#1f653e;font-size:24px;font-weight:700;display:flex;align-items:center;justify-content:center">GK</div>
                <div style="padding-top:9px;min-width:0">
                    <div id="gk-prof-header-name" style="font-size:15px;line-height:22px;color:#182230;font-weight:600">Memuat...</div>
                    <div id="gk-prof-header-email" style="font-size:14px;line-height:22px;color:#667085;margin-top:3px;overflow-wrap:anywhere">-</div>
                </div>
            </div>
            <div style="margin-top:21px;display:flex;flex-direction:column;gap:12px">
                <div><div style="font-size:12px;line-height:18px;color:#667085">Nama</div><div id="gk-prof-name" style="font-size:15px;line-height:22px;font-weight:700;color:#182230">-</div></div>
                <div><div style="font-size:12px;line-height:18px;color:#667085">Email</div><div id="gk-prof-email" style="font-size:15px;line-height:22px;font-weight:700;color:#182230;overflow-wrap:anywhere">-</div></div>
                <div><div style="font-size:12px;line-height:18px;color:#667085">No. Telepon</div><div id="gk-prof-phone" style="font-size:15px;line-height:22px;font-weight:700;color:#182230">-</div></div>
                <div><div style="font-size:12px;line-height:18px;color:#667085">Role Akun</div><div id="gk-prof-role" style="font-size:14px;line-height:22px;font-weight:600;color:#1f653e">-</div></div>
            </div>
            <div id="gk-prof-admin-cta" style="display:none;margin-top:20px">
                <a href="{{ route('admin.dashboard') }}" class="btn-primary" style="text-decoration:none;height:40px;padding:0 18px">Buka Panel Admin</a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('[data-page="profil"]', async function () {
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=/profil';
            return;
        }
        var res = await GK.api('/profile');
        if (!res.ok || !res.data) {
            window.location.href = '/login?redirect=/profil';
            return;
        }
        var u = res.data;
        GK.saveLocalAuth(GK.getToken(), u);
        document.getElementById('gk-prof-initials').textContent = GK.initials(u.name);
        document.getElementById('gk-prof-header-name').textContent = u.name || '-';
        document.getElementById('gk-prof-header-email').textContent = u.email || '-';
        document.getElementById('gk-prof-name').textContent = u.name || '-';
        document.getElementById('gk-prof-email').textContent = u.email || '-';
        document.getElementById('gk-prof-phone').textContent = u.phone_number || 'Belum diisi';
        document.getElementById('gk-prof-role').textContent = u.role === 'admin' ? 'Administrator' : 'Penyewa';

        if (!u.is_profile_complete) {
            document.getElementById('gk-prof-incomplete').style.display = 'block';
        }
        if (u.role === 'admin') {
            document.getElementById('gk-prof-admin-cta').style.display = 'block';
        }
    });
})();
</script>
@endpush
