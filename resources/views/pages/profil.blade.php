@extends('layouts.app')
@section('title', 'Profil Saya - Griya Kinasih')

@section('page-header')
    <h1>Profil Saya</h1>
    <p>Kelola informasi akun dan akses sewaan kamu.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 30px;min-height:610px">
    <div class="profile-layout">
        @include('partials.profile-sidebar', ['active' => 'profil'])

        <div class="profile-content">
            <div style="display:flex;align-items:flex-start;gap:15px">
                <div style="width:70px;height:70px;flex:none;border-radius:50%;background:#dff5e7;color:#1f653e;font-size:24px;font-weight:700;display:flex;align-items:center;justify-content:center">HA</div>
                <div style="padding-top:9px;min-width:0">
                    <div style="font-size:15px;line-height:22px;color:#182230">Hanivia</div>
                    <div style="font-size:15px;line-height:22px;color:#667085;margin-top:3px;overflow-wrap:anywhere">hanivia@example.com</div>
                </div>
            </div>
            <div style="margin-top:21px;display:flex;flex-direction:column;gap:6px">
                <div><div style="font-size:12px;line-height:18px;color:#667085">Nama</div><div style="font-size:15px;line-height:22px;font-weight:700;color:#182230">Hanivia</div></div>
                <div><div style="font-size:12px;line-height:18px;color:#667085">Email</div><div style="font-size:15px;line-height:22px;font-weight:700;color:#182230;overflow-wrap:anywhere">hanivia@example.com</div></div>
                <div><div style="font-size:12px;line-height:18px;color:#667085">No. Telepon</div><div style="font-size:15px;line-height:22px;font-weight:700;color:#182230">08xxxxxxxxxx</div></div>
            </div>
        </div>
    </div>
</section>
@endsection
