@extends('layouts.app')
@section('title', 'Konfirmasi Booking - Griya Kinasih')

@php
    $properties = [
        'kos-tipe-a' => ['name' => 'Kos Tipe A', 'type' => 'kos', 'price' => 'Rp1.200.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true, 'durLabel' => '1 Bulan'],
        'kos-tipe-b' => ['name' => 'Kos Tipe B', 'type' => 'kos', 'price' => 'Rp1.500.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true, 'durLabel' => '1 Bulan'],
        'ruko-a' => ['name' => 'Ruko A', 'type' => 'ruko', 'price' => 'Rp35.000.000 / tahun', 'accent' => '#b64426', 'accentLight' => '#fdeee8', 'locLabel' => 'Ruko · Brebes', 'isKos' => false, 'durLabel' => '1 Tahun'],
    ];
    $p = $properties[$slug] ?? $properties['kos-tipe-a'];
    $accent = $p['accent'];
    $accentLight = $p['accentLight'];
@endphp

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <a href="{{ route('properti.detail', $slug) }}">Detail</a><span>/</span>
        <span>Konfirmasi</span>
    </div>
    <h1>Konfirmasi Booking</h1>
    <p>Periksa kembali detail booking Anda.</p>
@endsection

@section('content')
<section class="{{ $p['isKos'] ? '' : 'ruko-page' }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="booking-steps">
        <div class="step-item"><span class="step-circle" style="background:{{ $accentLight }};color:{{ $accent }}">✓</span><span class="step-label" style="color:{{ $accent }};font-weight:600">Booking</span></div>
        <div class="step-item"><span class="step-circle" style="background:{{ $accent }};color:#fff">2</span><span class="step-label" style="color:{{ $accent }};font-weight:700">Konfirmasi</span></div>
        <div class="step-item"><span class="step-circle inactive">3</span><span class="step-label" style="color:#667085">Pembayaran</span></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start;margin-top:32px">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Detail Booking</div>
                <div style="margin-top:12px">
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong>29 September 2026</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong>{{ $p['durLabel'] }}</strong></div>
                    <div class="detail-row"><span>Harga sewa</span><strong>{{ $p['price'] }}</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="font-size:18px;font-weight:700">{{ $p['price'] }}</strong>
                    </div>
                    <div class="detail-row"><span>Nama penyewa</span><strong>Hanivia</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Nomor telepon</span><strong>08xxxxxxxxxx</strong></div>
                </div>
            </div>
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Persetujuan Booking</div>
                <label style="display:flex;align-items:center;gap:10px;margin-top:14px;font-size:13px;color:#182230;cursor:pointer" id="agree-label">
                    <span id="agree-check" style="width:20px;height:20px;flex:none;border-radius:4px;background:#d0d5dd;display:flex;align-items:center;justify-content:center;cursor:pointer" onclick="toggleAgree()">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                    </span>
                    <span onclick="toggleAgree()">Saya menyetujui detail booking dan ketentuan sewa Griya Kinasih.</span>
                </label>
                <div style="font-size:11px;line-height:19px;color:#475467;margin-top:14px">Setelah dikonfirmasi, booking dibuat dengan status Menunggu Pembayaran. Sewaan belum aktif sampai tanggal mulai sewa dan pembayaran telah lunas.</div>
                <a href="{{ route('pembayaran', $slug) }}" id="confirm-btn" class="btn-primary btn-lg btn-full" style="text-decoration:none;justify-content:center;margin-top:16px;background:#d0d5dd;color:#667085;pointer-events:none">Konfirmasi Booking</a>
            </div>
        </div>
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => $p])
            <div class="info-box {{ $p['isKos'] ? 'info-box-green' : 'info-box-red' }}">
                <h4>Ketentuan Booking</h4>
                <p>Booking berlaku selama 24 jam. Selesaikan pembayaran sebelum batas waktu berakhir.</p>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
let agreed = false;
const accentColor = @json($p['isKos'] ? '#1f653e' : '#b64426');

function toggleAgree() {
    agreed = !agreed;
    const check = document.getElementById('agree-check');
    const btn = document.getElementById('confirm-btn');
    if (agreed) {
        check.style.background = accentColor;
        btn.style.background = accentColor;
        btn.style.color = '#fff';
        btn.style.pointerEvents = 'auto';
    } else {
        check.style.background = '#d0d5dd';
        btn.style.background = '#d0d5dd';
        btn.style.color = '#667085';
        btn.style.pointerEvents = 'none';
    }
}
</script>
@endpush
