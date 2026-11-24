@extends('layouts.app')
@section('title', 'Pembayaran - Griya Kinasih')

@php
    $properties = [
        'kos-tipe-a' => ['name' => 'Kos Tipe A', 'price' => 'Rp1.200.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true],
        'kos-tipe-b' => ['name' => 'Kos Tipe B', 'price' => 'Rp1.500.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true],
        'ruko-a' => ['name' => 'Ruko A', 'price' => 'Rp35.000.000 / tahun', 'accent' => '#b64426', 'accentLight' => '#fdeee8', 'locLabel' => 'Ruko · Brebes', 'isKos' => false],
    ];
    $p = $properties[$slug] ?? $properties['kos-tipe-a'];
    $accent = $p['accent'];
    $accentLight = $p['accentLight'];
@endphp

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <span>Pembayaran</span>
    </div>
    <h1>Pembayaran</h1>
    <p>Pilih metode pembayaran dan selesaikan transaksi.</p>
@endsection

@section('content')
<section class="{{ $p['isKos'] ? '' : 'ruko-page' }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="booking-steps">
        <div class="step-item"><span class="step-circle" style="background:{{ $accentLight }};color:{{ $accent }}">✓</span><span class="step-label" style="color:{{ $accent }};font-weight:600">Booking</span></div>
        <div class="step-item"><span class="step-circle" style="background:{{ $accentLight }};color:{{ $accent }}">✓</span><span class="step-label" style="color:{{ $accent }};font-weight:600">Konfirmasi</span></div>
        <div class="step-item"><span class="step-circle" style="background:{{ $accent }};color:#fff">3</span><span class="step-label" style="color:{{ $accent }};font-weight:700">Pembayaran</span></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start;margin-top:32px">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Booking telah dibuat</div>
                <div style="margin-top:14px"><span class="badge badge-lg {{ $p['isKos'] ? 'bg-kos-light text-kos' : 'bg-ruko-light text-ruko' }}">Menunggu Pembayaran</span></div>
                <div style="font-size:13px;line-height:20px;color:#475467;margin-top:14px">Booking sudah dikonfirmasi. Selesaikan pembayaran untuk mengamankan sewa Anda.</div>
                <div style="margin-top:12px">
                    <div class="detail-row"><span>ID Booking</span><strong>BK-20260928-001</strong></div>
                </div>
                <div class="info-box {{ $p['isKos'] ? 'info-box-green' : 'info-box-red' }}" style="margin-top:16px">
                    <h4>Batas pembayaran · 24 jam</h4>
                    <p>29 September 2026, 10.00 WIB<br>Booking berlaku selama 24 jam. Selesaikan pembayaran sebelum batas waktu berakhir.</p>
                </div>
            </div>
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Metode Pembayaran</div>
                <div style="font-size:13px;line-height:20px;color:#475467;margin-top:14px">Pilih metode pembayaran yang Anda inginkan.</div>
                <div style="display:flex;flex-direction:column;gap:16px;margin-top:16px">
                    <div class="payment-method selected" onclick="selectPayment(this)">
                        <span class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="display:flex"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;line-height:20px;font-weight:600;color:#182230">Virtual Account</div><div style="font-size:11px;line-height:16px;color:#475467;margin-top:6px">Transfer melalui Virtual Account bank</div></div>
                        <span class="payment-radio"></span>
                    </div>
                    <div class="payment-method" onclick="selectPayment(this)">
                        <span class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="display:flex"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="5" height="5" x="3" y="3" rx="1"></rect><rect width="5" height="5" x="16" y="3" rx="1"></rect><rect width="5" height="5" x="3" y="16" rx="1"></rect><path d="M21 16h-3a2 2 0 0 0-2 2v3"></path><path d="M21 21v.01"></path><path d="M12 7v3a2 2 0 0 1-2 2H7"></path><path d="M3 12h.01"></path><path d="M12 3h.01"></path><path d="M12 16v.01"></path><path d="M16 12h1"></path><path d="M21 12v.01"></path><path d="M12 21v-1"></path></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;line-height:20px;font-weight:600;color:#182230">QRIS</div><div style="font-size:11px;line-height:16px;color:#475467;margin-top:6px">Scan QR untuk pembayaran</div></div>
                        <span class="payment-radio"></span>
                    </div>
                    <div class="payment-method" onclick="selectPayment(this)">
                        <span class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="display:flex"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"></path><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"></path></svg></span>
                        <div style="flex:1;min-width:0"><div style="font-size:14px;line-height:20px;font-weight:600;color:#182230">E-Wallet</div><div style="font-size:11px;line-height:16px;color:#475467;margin-top:6px">GoPay, OVO, Dana, ShopeePay</div></div>
                        <span class="payment-radio"></span>
                    </div>
                    <a href="{{ route('pembayaran-berhasil', $slug) }}" class="btn-primary btn-lg btn-full {{ $p['isKos'] ? 'bg-kos' : 'bg-ruko' }}" style="text-decoration:none;justify-content:center">Bayar Sekarang</a>
                </div>
            </div>
        </div>
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Ringkasan Booking</div>
                <div style="height:130px;border-radius:10px;background:#e8eeea;margin-top:16px"></div>
                <div style="font-size:16px;line-height:24px;color:#182230;margin-top:12px">{{ $p['name'] }}</div>
                <div style="font-size:11px;line-height:16px;color:#475467;margin-top:8px">{{ $p['locLabel'] }}</div>
                <div class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="font-size:16px;line-height:24px;font-weight:700;margin-top:8px">{{ $p['price'] }}</div>
                <div class="card-facilities" style="margin-top:10px;gap:14px">
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4 8 6"></path><path d="M17 19v2"></path><path d="M2 12h20"></path><path d="M7 19v2"></path><path d="M9 5 7.621 3.621A2.121 2.121 0 0 0 4 5v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"></path></svg>Kamar mandi</span>
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"></path><path d="M2 8.82a15 15 0 0 1 20 0"></path><path d="M5 12.859a10 10 0 0 1 14 0"></path><path d="M8.5 16.429a5 5 0 0 1 7 0"></path></svg>Wi-Fi</span>
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.8 19.6A2 2 0 1 0 14 16H2"></path><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"></path><path d="M9.8 4.4A2 2 0 1 1 11 8H2"></path></svg>AC</span>
                </div>
                <div style="margin-top:20px">
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong>29 Sep 2026</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong>{{ $p['isKos'] ? '1 Bulan' : '1 Tahun' }}</strong></div>
                    <div class="detail-row"><span>Harga sewa</span><strong>{{ $p['price'] }}</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="font-size:18px;font-weight:700">{{ $p['price'] }}</strong>
                    </div>
                </div>
                <a href="{{ route('booking', $slug) }}" class="btn-soft" style="text-decoration:none;display:inline-flex;align-items:center;margin-top:16px">← Kembali</a>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
function selectPayment(el) {
    document.querySelectorAll('.payment-method').forEach(m => m.classList.remove('selected'));
    el.classList.add('selected');
}
</script>
@endpush
