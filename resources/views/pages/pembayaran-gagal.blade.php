@extends('layouts.app')
@section('title', 'Pembayaran Gagal - Griya Kinasih')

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
                    <div style="width:64px;height:64px;border-radius:50%;background:#fddcd9;display:flex;align-items:center;justify-content:center">
                        <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#e5484d" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" x2="12" y1="8" y2="12"></line><line x1="12" x2="12.01" y1="16" y2="16"></line></svg>
                    </div>
                    <div style="font-size:26px;line-height:36px;color:#182230;margin-top:14px">Pembayaran Gagal</div>
                    <div style="font-size:14px;line-height:22px;color:#475467;margin-top:8px">Pembayaran tidak dapat diproses.</div>
                    <div style="margin-top:12px"><span class="badge badge-lg {{ $p['isKos'] ? 'bg-kos-light text-kos' : 'bg-ruko-light text-ruko' }}">Menunggu Pembayaran</span></div>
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
                    <div class="detail-row" style="border-bottom:none"><span>Status pembayaran</span><strong>Belum Lunas</strong></div>
                </div>
                <div class="info-box info-box-red" style="margin-top:16px">
                    <h4 style="color:#a1271a">Booking tetap Menunggu Pembayaran</h4>
                    <p style="color:#b42318">Pembayaran gagal tidak mengaktifkan sewaan. Anda dapat mencoba kembali sebelum batas 24 jam berakhir: 29 September 2026, 10.00 WIB.</p>
                </div>
            </div>
            <div style="display:flex;gap:12px;flex-wrap:wrap">
                <a href="{{ route('pembayaran', $slug) }}" class="btn-primary btn-lg {{ $p['isKos'] ? 'bg-kos' : 'bg-ruko' }}" style="text-decoration:none;flex:1 1 200px;justify-content:center">Coba Bayar Lagi</a>
                <a href="{{ route('detail-booking', 'BK-20260928-001') }}" class="btn-outline btn-lg {{ $p['isKos'] ? 'border-kos text-kos' : 'border-ruko text-ruko' }}" style="text-decoration:none;flex:1 1 200px;justify-content:center;display:inline-flex;align-items:center">Lihat Detail Booking</a>
            </div>
        </div>
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => $p])
            <div style="font-size:11px;line-height:19px;color:#475467">Status pada 28 September 2026, 10.15 WIB. Batas pembayaran belum berakhir.</div>
        </div>
    </div>
</section>
@endsection
