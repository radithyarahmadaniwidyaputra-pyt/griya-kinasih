@extends('layouts.app')
@section('title', 'Pembayaran Berhasil - Griya Kinasih')

@php
    $properties = [
        'kos-tipe-a' => ['name' => 'Kos Tipe A', 'price' => 'Rp1.200.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true],
        'kos-tipe-b' => ['name' => 'Kos Tipe B', 'price' => 'Rp1.500.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true],
        'ruko-a' => ['name' => 'Ruko A', 'price' => 'Rp35.000.000 / tahun', 'accent' => '#b64426', 'accentLight' => '#fdeee8', 'locLabel' => 'Ruko · Brebes', 'isKos' => false],
    ];
    $p = $properties[$slug] ?? $properties['kos-tipe-a'];
@endphp

@section('page-header')
    <h1>Pembayaran</h1>
    <p>Status pembayaran Anda.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
                    <div style="width:64px;height:64px;border-radius:50%;background:#dff5e7;display:flex;align-items:center;justify-content:center">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#1f653e" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                    </div>
                    <div style="font-size:26px;line-height:36px;color:#182230;margin-top:14px">Pembayaran Berhasil</div>
                    <div style="font-size:14px;line-height:22px;color:#475467;margin-top:8px">Pembayaran sewa Anda telah diterima.</div>
                    <div style="margin-top:12px"><span class="badge badge-lg {{ $p['isKos'] ? 'bg-kos-light text-kos' : 'bg-ruko-light text-ruko' }}">Akan Aktif</span></div>
                </div>
                <div style="margin-top:22px">
                    <div class="detail-row"><span>ID Booking</span><strong>BK-20260928-001</strong></div>
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong>29 September 2026</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong>{{ $p['isKos'] ? '1 Bulan' : '1 Tahun' }}</strong></div>
                    <div class="detail-row"><span>Harga sewa</span><strong>{{ $p['price'] }}</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="font-size:18px;font-weight:700">{{ $p['price'] }}</strong>
                    </div>
                    <div class="detail-row"><span>Status pembayaran</span><strong>Lunas</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Tanggal pembayaran</span><strong>28 Sep 2026, 10.15</strong></div>
                </div>
                <div class="info-box {{ $p['isKos'] ? 'info-box-green' : 'info-box-red' }}" style="margin-top:16px">
                    <p>Booking Anda telah dikonfirmasi. Status sewaan akan menjadi Aktif pada tanggal mulai sewa.</p>
                </div>
            </div>
            <div class="info-box {{ $p['isKos'] ? 'info-box-green' : 'info-box-red' }}">
                <div style="display:flex;align-items:center;gap:10px;font-size:13px;line-height:20px;font-weight:600;color:#182230">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#182230" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"></path><circle cx="16.5" cy="7.5" r=".5" fill="#182230"></circle></svg>
                    Informasi Pengambilan Kunci
                </div>
                <p style="margin-top:6px">Untuk pengambilan kunci dan proses serah terima properti, silakan hubungi kontak Griya Kinasih.</p>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
                <a href="{{ route('detail-booking', 'BK-20260928-001') }}" class="btn-primary btn-lg {{ $p['isKos'] ? 'bg-kos' : 'bg-ruko' }}" style="text-decoration:none;flex:1 1 200px;justify-content:center">Lihat Detail Booking</a>
                <a href="{{ route('beranda') }}" class="btn-outline btn-lg" style="text-decoration:none;flex:1 1 200px;justify-content:center;display:inline-flex;align-items:center">Ke Beranda</a>
            </div>
        </div>
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => $p])
            <div style="font-size:11px;line-height:19px;color:#475467">Status pada 28 September 2026, 10.15 WIB. Tanggal pembayaran tidak mengubah tanggal mulai sewa.</div>
        </div>
    </div>
</section>
@endsection
