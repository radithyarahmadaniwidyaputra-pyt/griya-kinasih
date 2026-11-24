@extends('layouts.app')
@section('title', 'Detail Booking - Griya Kinasih')

@php
    $bookings = [
        'BK-20260928-003' => ['pName' => 'Kos Tipe B', 'pPrice' => 'Rp1.500.000 / bulan', 'locLabel' => 'Kos · Brebes, Jawa Tengah', 'isKos' => true,  'defStatus' => 'menunggu',   'mulai' => '1 Oktober 2026',   'durasi' => '1 Bulan'],
        'BK-20260928-001' => ['pName' => 'Kos Tipe A', 'pPrice' => 'Rp1.200.000 / bulan', 'locLabel' => 'Kos · Brebes, Jawa Tengah', 'isKos' => true,  'defStatus' => 'akan-aktif', 'mulai' => '1 Oktober 2026',   'durasi' => '1 Bulan'],
        'BK-20260828-005' => ['pName' => 'Kos Tipe A', 'pPrice' => 'Rp1.200.000 / bulan', 'locLabel' => 'Kos · Brebes, Jawa Tengah', 'isKos' => true,  'defStatus' => 'aktif',      'mulai' => '1 September 2026', 'durasi' => '1 Bulan'],
        'BK-20260828-006' => ['pName' => 'Kos Tipe A', 'pPrice' => 'Rp1.200.000 / bulan', 'locLabel' => 'Kos · Brebes, Jawa Tengah', 'isKos' => true,  'defStatus' => 'aktif',      'mulai' => '1 Oktober 2026',   'durasi' => '1 Bulan'],
        'BK-20250828-004' => ['pName' => 'Ruko A',     'pPrice' => 'Rp35.000.000 / tahun', 'locLabel' => 'Ruko · Brebes, Jawa Tengah','isKos' => false, 'defStatus' => 'selesai',    'mulai' => '1 September 2025', 'durasi' => '1 Tahun'],
        'BK-20260920-007' => ['pName' => 'Kos Tipe A', 'pPrice' => 'Rp1.200.000 / bulan', 'locLabel' => 'Kos · Brebes, Jawa Tengah', 'isKos' => true,  'defStatus' => 'kadaluarsa', 'mulai' => '21 September 2026','durasi' => '1 Bulan'],
    ];
    $b = $bookings[$id] ?? $bookings['BK-20260928-003'];
    $isKos = $b['isKos'];
    $accent = $isKos ? '#1f653e' : '#b64426';
    $accentLight = $isKos ? '#e8f8f0' : '#fdeee8';
    $accentClass = $isKos ? 'text-kos' : 'text-ruko';
    $bgClass = $isKos ? 'bg-kos' : 'bg-ruko';
    $boxClass = $isKos ? 'info-box-green' : 'info-box-red';

    $status = request()->get('status', $b['defStatus']);
    // status: menunggu | akan-aktif | aktif | selesai | dibatalkan | kadaluarsa
@endphp

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Detail Booking</span>
    </div>
    <h1>Detail Booking</h1>
    <p>Informasi lengkap mengenai booking Anda.</p>
@endsection

@section('content')
<section class="{{ $isKos ? '' : 'ruko-page' }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">

    {{-- Header nav row --}}
    <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap">
        <a href="{{ route('sewaan') }}" class="btn-soft" style="text-decoration:none;display:inline-flex;align-items:center">← Kembali</a>
        <span style="font-size:11px;color:#475467;flex:1;text-align:center;max-width:600px">Status per 28 September 2026, 10.20 WIB</span>
        @if($status === 'menunggu')
            <span class="badge badge-lg badge-pending">Menunggu Pembayaran</span>
        @elseif($status === 'akan-aktif')
            <span class="badge badge-lg" style="background:{{ $accentLight }};color:{{ $accent }}">Akan Aktif</span>
        @elseif($status === 'aktif')
            <span class="badge badge-lg" style="background:{{ $accentLight }};color:{{ $accent }}">Aktif</span>
        @elseif($status === 'selesai')
            <span class="badge badge-lg" style="background:#f2f4f7;color:#475467">Selesai</span>
        @elseif($status === 'dibatalkan')
            <span class="badge badge-lg" style="background:#fdeee8;color:#b64426">Dibatalkan</span>
        @elseif($status === 'kadaluarsa')
            <span class="badge badge-lg" style="background:#fdeee8;color:#b64426">Kadaluarsa</span>
        @endif
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start;margin-top:25px">
        {{-- Left --}}
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Informasi Booking</div>
                <div style="margin-top:12px">
                    <div class="detail-row"><span>ID Booking</span><strong>{{ $id }}</strong></div>
                    <div class="detail-row"><span>Status Booking</span>
                        <strong style="color:{{ in_array($status, ['dibatalkan','kadaluarsa']) ? '#b64426' : ($status === 'menunggu' ? '#475467' : $accent) }}">
                            @if($status === 'menunggu') Menunggu Pembayaran
                            @elseif($status === 'akan-aktif') Akan Aktif
                            @elseif($status === 'aktif') Aktif
                            @elseif($status === 'selesai') Selesai
                            @elseif($status === 'dibatalkan') Dibatalkan
                            @elseif($status === 'kadaluarsa') Kadaluarsa
                            @endif
                        </strong>
                    </div>
                    <div class="detail-row"><span>Tanggal booking</span><strong>28 September 2026</strong></div>
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong>{{ $b['mulai'] }}</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong>{{ $b['durasi'] }}</strong></div>
                    <div class="detail-row"><span>Harga sewa</span><strong>{{ $b['pPrice'] }}</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong class="{{ $accentClass }}" style="font-size:18px;font-weight:700">{{ $b['pPrice'] }}</strong>
                    </div>
                    <div class="detail-row"><span>Status pembayaran</span>
                        <strong>
                            @if(in_array($status, ['akan-aktif','aktif','selesai'])) <span style="color:{{ $accent }}">Lunas</span>
                            @else Belum Lunas
                            @endif
                        </strong>
                    </div>
                    <div class="detail-row" style="border-bottom:none"><span>Nama penyewa</span><strong>Hanivia</strong></div>
                </div>

                {{-- Status-specific info box --}}
                @if($status === 'menunggu')
                    <div class="info-box {{ $boxClass }}" style="margin-top:16px">
                        <h4>Batas pembayaran · 24 jam</h4>
                        <p>29 September 2026, 10.00 WIB. Booking berlaku selama 24 jam. Selesaikan pembayaran sebelum batas waktu berakhir.</p>
                    </div>
                    <a href="{{ route('pembayaran', $isKos ? 'kos-tipe-a' : 'ruko-a') }}" class="btn-primary btn-lg btn-full {{ $bgClass }}" style="text-decoration:none;justify-content:center;margin-top:16px">Bayar Sekarang</a>

                @elseif($status === 'akan-aktif')
                    <div class="info-box {{ $boxClass }}" style="margin-top:16px">
                        <h4>Pembayaran lunas</h4>
                        <p>Sewaan akan aktif secara otomatis pada tanggal mulai sewa: {{ $b['mulai'] }}.</p>
                    </div>

                @elseif($status === 'aktif')
                    <div class="info-box {{ $boxClass }}" style="margin-top:16px">
                        <h4>Sewaan sedang aktif</h4>
                        <p>Sewaan aktif dari {{ $b['mulai'] }} selama {{ $b['durasi'] }}. Tagihan berikutnya akan diterbitkan otomatis.</p>
                    </div>
                    <a href="{{ route('detail-tagihan', 'INV-202610-005') }}" class="btn-outline {{ $isKos ? '' : 'btn-outline-red' }}" style="margin-top:16px;text-decoration:none;display:inline-flex;align-items:center;height:44px;padding:0 20px;font-size:14px">Lihat Tagihan</a>

                @elseif($status === 'selesai')
                    <div class="info-box info-box-green" style="margin-top:16px">
                        <h4>Masa sewa selesai</h4>
                        <p>Masa sewa telah berakhir. Riwayat booking tersimpan di Sewaan Saya.</p>
                    </div>

                @elseif($status === 'dibatalkan')
                    <div style="margin-top:16px;padding:14px 16px;background:#fdeee8;border-radius:8px">
                        <div style="font-size:13px;font-weight:600;color:#b64426">Booking dibatalkan</div>
                        <div style="font-size:12px;color:#b64426;margin-top:5px;line-height:1.6">Booking ini telah dibatalkan. Tidak ada pembayaran yang diproses untuk booking ini.</div>
                    </div>

                @elseif($status === 'kadaluarsa')
                    <div style="margin-top:16px;padding:14px 16px;background:#fdeee8;border-radius:8px">
                        <div style="font-size:13px;font-weight:600;color:#b64426">Booking kadaluarsa</div>
                        <div style="font-size:12px;color:#b64426;margin-top:5px;line-height:1.6">Batas pembayaran 24 jam telah terlewati. Booking otomatis dibatalkan. Anda dapat melakukan booking baru.</div>
                    </div>
                    <a href="{{ route('booking', $isKos ? 'kos-tipe-a' : 'ruko-a') }}" class="btn-primary btn-lg btn-full {{ $bgClass }}" style="text-decoration:none;justify-content:center;margin-top:16px">Booking Lagi</a>
                @endif
            </div>

            {{-- Key info for aktif --}}
            @if($status === 'aktif')
            <div class="info-box {{ $boxClass }}">
                <div style="display:flex;align-items:center;gap:10px;font-size:13px;line-height:20px;font-weight:600;color:#182230">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#182230" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.586 17.414A2 2 0 0 0 2 18.828V21a1 1 0 0 0 1 1h3a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h1a1 1 0 0 0 1-1v-1a1 1 0 0 1 1-1h.172a2 2 0 0 0 1.414-.586l.814-.814a6.5 6.5 0 1 0-4-4z"/><circle cx="16.5" cy="7.5" r=".5" fill="#182230"/></svg>
                    Informasi Pengambilan Kunci
                </div>
                <p style="margin-top:6px">Untuk pengambilan kunci dan proses serah terima properti, silakan hubungi kontak Griya Kinasih.</p>
            </div>
            @endif

            {{-- Status flow card --}}
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Status Sewaan</div>
                <div style="display:flex;align-items:center;gap:0;flex-wrap:wrap;margin-top:14px">
                    @php
                        $steps = ['menunggu' => 'Menunggu Pembayaran', 'akan-aktif' => 'Akan Aktif', 'aktif' => 'Aktif', 'selesai' => 'Selesai'];
                        $stepOrder = ['menunggu', 'akan-aktif', 'aktif', 'selesai'];
                        $activeIdx = array_search($status, $stepOrder);
                        if ($activeIdx === false) $activeIdx = -1;
                    @endphp
                    @foreach($steps as $key => $label)
                        @php $idx = array_search($key, $stepOrder); @endphp
                        <div style="display:flex;align-items:center">
                            <span style="font-size:12px;padding:4px 10px;border-radius:12px;font-weight:{{ $status === $key ? '700' : '400' }};background:{{ $status === $key ? $accentLight : '#f9fafb' }};color:{{ $status === $key ? $accent : '#98a2b3' }}">{{ $label }}</span>
                            @if(!$loop->last)
                                <span style="color:#d0d5dd;font-size:14px;margin:0 4px">→</span>
                            @endif
                        </div>
                    @endforeach
                </div>
                @if(in_array($status, ['dibatalkan', 'kadaluarsa']))
                <div style="font-size:11px;color:#b64426;margin-top:10px">
                    {{ $status === 'dibatalkan' ? 'Booking dibatalkan sebelum diproses lebih lanjut.' : 'Batas pembayaran terlewati. Booking dibatalkan otomatis.' }}
                </div>
                @endif
                <div style="font-size:11px;line-height:19px;color:#475467;margin-top:10px">Sewaan menjadi Aktif pada tanggal mulai sewa setelah pembayaran Lunas.</div>
            </div>
        </div>

        {{-- Right sidebar --}}
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => [
                'name' => $b['pName'],
                'price' => $b['pPrice'],
                'locLabel' => $b['locLabel'],
                'isKos' => $isKos,
            ]])
        </div>
    </div>
</section>
@endsection
