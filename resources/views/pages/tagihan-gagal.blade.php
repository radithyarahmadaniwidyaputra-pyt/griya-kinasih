@extends('layouts.app')
@section('title', 'Pembayaran Gagal - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Tagihan</span>
    </div>
    <h1>Pembayaran Gagal</h1>
    <p>Pembayaran tagihan belum selesai. Anda dapat mencoba kembali.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">

        {{-- LEFT --}}
        <div style="flex:1 1 520px;min-width:0">
            <div class="detail-card" style="padding:28px 24px">

                {{-- Icon --}}
                <div style="display:flex;flex-direction:column;align-items:center;text-align:center;padding-bottom:22px;border-bottom:1px solid #eceef2">
                    <div style="width:60px;height:60px;border-radius:50%;background:#fddcd9;display:flex;align-items:center;justify-content:center">
                        <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#e5484d" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    </div>
                    <div style="font-size:24px;font-weight:700;color:#182230;margin-top:14px">Pembayaran Gagal</div>
                    <div style="font-size:13px;color:#475467;margin-top:8px">Pembayaran tidak dapat diproses.</div>
                    <div style="margin-top:12px"><span class="badge badge-lg badge-pending">Menunggu Pembayaran</span></div>
                </div>

                {{-- Detail rows --}}
                <div style="margin-top:18px">
                    <div class="detail-row"><span>Nomor tagihan</span><strong>INV-202610-005</strong></div>
                    <div class="detail-row"><span>Periode tagihan</span><strong>1–31 Oktober 2026</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong>1 bulan</strong></div>
                    <div class="detail-row"><span>Harga sewa</span><strong>Rp1.200.000 / bulan</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:46px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong style="font-size:18px;font-weight:700;color:#1f653e">Rp1.200.000</strong>
                    </div>
                    <div class="detail-row" style="border-bottom:none"><span>Status pembayaran</span><strong style="color:#b64426">Belum Lunas</strong></div>
                </div>

                {{-- Warning --}}
                <div style="margin-top:16px;padding:14px 16px;background:#fdeee8;border-radius:8px">
                    <div style="font-size:13px;font-weight:600;color:#b64426">Tagihan tetap Belum Lunas</div>
                    <div style="font-size:12px;color:#b64426;margin-top:5px;line-height:1.6">Pembayaran belum diterima. Periksa metode pembayaran dan coba lagi sebelum jatuh tempo 1 Oktober 2026.</div>
                </div>

                {{-- Buttons --}}
                <div style="display:flex;gap:12px;flex-wrap:wrap;margin-top:20px">
                    <a href="{{ route('tagihan-bayar', $id) }}" class="btn-primary" style="text-decoration:none;flex:1;min-width:140px;justify-content:center;display:inline-flex;align-items:center;height:44px;font-size:14px">Coba Bayar Lagi</a>
                    <a href="{{ route('detail-tagihan', $id) }}" class="btn-outline" style="text-decoration:none;flex:1;min-width:140px;justify-content:center;display:inline-flex;align-items:center;height:44px;font-size:14px">Lihat Tagihan</a>
                </div>

            </div>
        </div>

        {{-- RIGHT --}}
        <div style="flex:0 1 310px;min-width:260px">
            <div class="detail-card" style="padding:20px 22px">
                <div style="font-size:15px;font-weight:600;color:#182230;margin-bottom:14px">Detail Tagihan</div>
                <div style="height:140px;border-radius:10px;background:#e8eeea"></div>
                <div style="font-size:15px;font-weight:600;color:#182230;margin-top:12px">Kos Tipe A</div>
                <div style="font-size:11px;color:#667085;margin-top:4px">Kos · Brebes, Jawa Tengah</div>
                <div style="font-size:15px;font-weight:700;color:#1f653e;margin-top:6px">Rp1.200.000 / bulan</div>
                <div class="card-facilities" style="margin-top:8px">
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4 8 6"/><path d="M17 19v2"/><path d="M2 12h20"/><path d="M7 19v2"/><path d="M9 5 7.621 3.621A2.121 2.121 0 0 0 4 5v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"/></svg>Kamar mandi</span>
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"/><path d="M2 8.82a15 15 0 0 1 20 0"/><path d="M5 12.859a10 10 0 0 1 14 0"/><path d="M8.5 16.429a5 5 0 0 1 7 0"/></svg>Wi-Fi</span>
                    <span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.8 19.6A2 2 0 1 0 14 16H2"/><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"/><path d="M9.8 4.4A2 2 0 1 1 11 8H2"/></svg>AC</span>
                </div>
                <div style="margin-top:16px">
                    <div class="detail-row"><span>Nomor tagihan</span><strong>INV-202610-005</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding-top:10px;margin-top:4px;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong style="font-size:17px;font-weight:700;color:#1f653e">Rp1.200.000</strong>
                    </div>
                </div>
                <div style="font-size:11px;color:#667085;margin-top:14px;line-height:1.6">Tagihan Oktober 2026 belum lunas. Jatuh tempo: 1 Oktober 2026.</div>
            </div>
        </div>

    </div>
</section>
@endsection
