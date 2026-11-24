@extends('layouts.app')
@section('title', 'Waiting List - Griya Kinasih')

@section('page-header')
    <h1>Waiting List Saya</h1>
    <p>Daftar properti yang kamu minati.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 30px;min-height:626px">
    @if($state === 'guest')
        {{-- State: Belum Login --}}
        <div class="wl-card">
            <svg width="46" height="46" viewBox="0 0 24 24" fill="none" stroke="#222" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="16" r="1"></circle><rect x="3" y="10" width="18" height="12" rx="2"></rect><path d="M7 10V7a5 5 0 0 1 10 0v3"></path></svg>
            <div style="font-size:24px;line-height:32px;font-weight:700;color:#333;margin-top:6px">Login diperlukan</div>
            <div style="font-size:18px;line-height:26px;color:#222;margin-top:6px">Silakan login untuk melihat waiting list.</div>
            <a href="{{ route('login') }}" class="btn-primary btn-lg" style="text-decoration:none;margin-top:11px;width:166px;justify-content:center">Login Sekarang</a>
        </div>
    @elseif($state === 'empty')
        {{-- State: Kosong --}}
        <div class="wl-card">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#222" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            <div style="font-size:24px;line-height:32px;font-weight:700;color:#333;margin-top:9px">Waiting list masih kosong</div>
            <div style="font-size:18px;line-height:26px;color:#222;margin-top:6px">Properti yang belum tersedia dapat kamu simpan di waiting list.</div>
            <a href="{{ route('properti') }}" class="btn-primary btn-lg" style="text-decoration:none;margin-top:11px;width:166px;justify-content:center;border-radius:23px">Lihat Properti</a>
        </div>
    @else
        {{-- State: Ada Item --}}
        <div style="border:1px solid #eceef2;border-radius:12px;background:#fff;box-shadow:0 1px 3px rgba(16,24,40,.05);padding:18px 18px 12px">
            <div class="detail-row" style="padding-top:4px"><span>Properti</span><strong>Ruko B</strong></div>
            <div style="display:flex;justify-content:space-between;align-items:center;height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                <span style="color:#475467;align-self:flex-start;padding-top:12px">Status</span>
                <span class="badge badge-lg badge-waiting">Menunggu tersedia</span>
            </div>
            <div class="detail-row"><span>Tanggal masuk</span><strong>28 Sep 2026</strong></div>
            <button class="btn-outline" style="margin:21px 0 0 20px;width:186px;border-color:#ef4444;color:#ef4444">Batalkan Waiting List</button>
        </div>
    @endif
</section>
@endsection
