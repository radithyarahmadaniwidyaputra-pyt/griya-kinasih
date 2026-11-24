@extends('layouts.app')
@section('title', 'Detail Tagihan - Griya Kinasih')

@php
    $isLunas = request()->get('status') === 'lunas';
@endphp

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Tagihan</span>
    </div>
    <h1>Detail Tagihan</h1>
    <p>Tagihan sewa Kos Tipe A untuk periode Oktober 2026.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">

    {{-- Nav row --}}
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:22px">
        <a href="{{ route('sewaan') }}" class="btn-outline" style="height:38px;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;gap:6px">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Sewaan Saya
        </a>
        @if($isLunas)
            <span style="font-size:13px;color:#1f653e;font-weight:600">Lunas &nbsp;·&nbsp; <span style="font-weight:400;color:#475467">Pembayaran diterima</span></span>
        @else
            <span style="font-size:13px;color:#b64426;font-weight:600">Belum Lunas &nbsp;·&nbsp; <span style="font-weight:400;color:#475467">Jatuh tempo 1 Oktober 2026</span></span>
        @endif
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">

        {{-- LEFT --}}
        <div style="flex:1 1 520px;min-width:0;display:flex;flex-direction:column;gap:18px">

            {{-- Informasi Tagihan --}}
            <div class="detail-card" style="padding:22px 22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Informasi Tagihan</div>
                <div style="margin-top:14px">
                    <div class="detail-row"><span>Nomor tagihan</span><strong>INV-202610-005</strong></div>
                    <div class="detail-row"><span>Nama penyewa</span><strong>Hanivia</strong></div>
                    <div class="detail-row"><span>Properti</span><strong>Kos Tipe A &nbsp;–&nbsp; Kos</strong></div>
                    <div class="detail-row"><span>ID sewaan</span><strong>BK-20260828-005</strong></div>
                    <div class="detail-row"><span>Periode tagihan</span><strong>1–31 Oktober 2026</strong></div>
                    <div class="detail-row"><span>Tanggal penerbitan</span><strong>25 September 2026</strong></div>
                    <div class="detail-row"><span>Tanggal jatuh tempo</span><strong>1 Oktober 2026</strong></div>
                    <div class="detail-row"><span>Status pembayaran</span><strong>{{ $isLunas ? 'Lunas' : 'Belum Lunas' }}</strong></div>
                    @if($isLunas)
                        <div class="detail-row" style="border-bottom:none"><span>Tanggal pembayaran</span><strong>28 September 2026, 10.25 WIB</strong></div>
                    @endif
                </div>
                @if($isLunas)
                    <div class="info-box info-box-green" style="margin-top:16px">
                        <h4>Tagihan sudah dibayar</h4>
                        <p>Pembayaran tersimpan dalam riwayat. Tagihan ini tidak dapat dibayar kembali.</p>
                    </div>
                    <a href="{{ route('detail-pembayaran') }}" class="btn-primary" style="margin-top:16px;text-decoration:none;display:inline-flex;align-items:center;height:40px;font-size:13px">Lihat Pembayaran</a>
                @else
                    <div class="info-box info-box-green" style="margin-top:16px">
                        <h4>Tagihan telah diterbitkan</h4>
                        <p>Periksa rincian tagihan, lalu lanjutkan melalui metode pembayaran yang sudah tersedia.</p>
                    </div>
                    <a href="{{ route('tagihan-bayar', 'INV-202610-005') }}" class="btn-primary" style="margin-top:16px;text-decoration:none;display:inline-flex;align-items:center;height:40px;font-size:13px">Bayar Tagihan</a>
                @endif
            </div>

            {{-- Riwayat Pembayaran --}}
            <div class="detail-card" style="padding:22px 22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Riwayat Pembayaran</div>
                <div style="margin-top:14px">
                    @if($isLunas)
                        <div class="detail-row" style="font-weight:600;color:#182230">
                            <span style="font-weight:600;color:#182230">Oktober 2026 &nbsp;·&nbsp; <span style="color:#1f653e">Lunas</span></span>
                            <strong>Rp1.200.000</strong>
                        </div>
                        <div class="detail-row"><span>Nomor pembayaran</span><strong>PAY-20260928-005</strong></div>
                        <div class="detail-row"><span>Metode pembayaran</span><strong>Pembayaran digital</strong></div>
                    @endif
                    <div class="detail-row" style="{{ $isLunas ? '' : '' }}">
                        <span style="font-weight:600;color:#182230">September 2026 &nbsp;·&nbsp; <span style="color:#1f653e">Lunas</span></span>
                        <strong>Rp1.200.000</strong>
                    </div>
                    <div style="font-size:11px;color:#667085;margin-top:12px">Riwayat pembayaran yang telah selesai tetap tersimpan.</div>
                </div>
                @if($isLunas)
                    <div style="margin-top:16px;padding-top:16px;border-top:1px solid #eceef2">
                        <div style="font-size:13px;font-weight:600;color:#b64426">Tagihan berikutnya belum tersedia</div>
                        <div style="font-size:12px;color:#667085;margin-top:5px;line-height:1.6">Tagihan November 2026 belum diterbitkan. Anda belum perlu melakukan pembayaran.</div>
                    </div>
                @endif
            </div>

        </div>

        {{-- RIGHT --}}
        <div style="flex:0 1 310px;min-width:260px;display:flex;flex-direction:column;gap:16px">

            {{-- Rincian Biaya --}}
            <div class="detail-card" style="padding:20px 22px">
                <div style="font-size:15px;font-weight:600;color:#182230;margin-bottom:14px">Rincian Biaya</div>
                <div class="detail-row"><span>Sewa Oktober 2026</span><strong>Rp1.200.000</strong></div>
                <div class="detail-row"><span>Biaya tambahan</span><strong>Rp0</strong></div>
                <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding-top:10px;margin-top:4px;font-size:12px">
                    <span style="color:#475467">Total pembayaran</span>
                    <strong style="font-size:17px;font-weight:700;color:#1f653e">Rp1.200.000</strong>
                </div>
                <div style="font-size:11px;color:#667085;margin-top:12px">Biaya sewa bulanan sesuai properti yang Anda sewa.</div>
            </div>

            {{-- Ringkasan Properti --}}
            <div class="detail-card" style="padding:20px 22px">
                <div style="font-size:15px;font-weight:600;color:#182230;margin-bottom:14px">Ringkasan Properti</div>
                <div style="height:140px;border-radius:10px;background:#e8eeea"></div>
                <div style="font-size:15px;font-weight:600;color:#182230;margin-top:12px">Kos Tipe A</div>
                <div style="font-size:11px;color:#667085;margin-top:4px">Kos · Brebes, Jawa Tengah</div>
                <div style="font-size:15px;font-weight:700;color:#1f653e;margin-top:6px">Rp1.200.000 / bulan</div>
                <div class="card-facilities" style="margin-top:8px">
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4 8 6"/><path d="M17 19v2"/><path d="M2 12h20"/><path d="M7 19v2"/><path d="M9 5 7.621 3.621A2.121 2.121 0 0 0 4 5v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/></svg>Kamar mandi</span>
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.859a10 10 0 0 1 14 0"/><path d="M8.5 16.429a5 5 0 0 1 7 0"/></svg>Wi-Fi</span>
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.8 19.6A2 2 0 1 0 14 16H2"/><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"/><path d="M9.8 4.4A2 2 0 1 1 11 8H2"/></svg>AC</span>
                </div>
            </div>

        </div>
    </div>
</section>
@endsection
