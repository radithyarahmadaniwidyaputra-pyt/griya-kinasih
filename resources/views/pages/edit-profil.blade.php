@extends('layouts.app')
@section('title', 'Edit Profil - Griya Kinasih')

@section('page-header')
    <h1>Profil Saya</h1>
    <p>Kelola informasi akun dan akses sewaan kamu.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 30px;min-height:610px">
    <div class="profile-layout">
        @include('partials.profile-sidebar', ['active' => 'edit'])

        <div class="profile-content">
            <div style="border:1px solid #eceef2;border-radius:12px;padding:24px 24px 68px">
                <div class="form-grid">
                    <label class="form-group">
                        Nama
                        <input type="text" class="form-input" value="Hanivia">
                    </label>
                    <label class="form-group">
                        Email
                        <input type="email" class="form-input" value="hanivia@example.com" disabled>
                    </label>
                    <label class="form-group">
                        No. Telepon
                        <input type="text" class="form-input" value="08xxxxxxxxxx">
                    </label>
                </div>
                <button class="btn-primary btn-lg" style="margin-top:27px">Simpan Perubahan</button>
            </div>
        </div>
    </div>
</section>
@endsection
