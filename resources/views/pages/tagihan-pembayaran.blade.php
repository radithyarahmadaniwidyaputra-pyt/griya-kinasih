@extends('layouts.app')
@section('title', 'Pembayaran Tagihan - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <a href="{{ route('sewaan') }}">Sewaan Saya</a><span>/</span>
        <span>Tagihan</span>
    </div>
    <h1>Pembayaran</h1>
    <p>Selesaikan tagihan Oktober 2026 · INV-202610-005.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">

    {{-- Step indicator --}}
    <div class="booking-steps" style="margin-bottom:28px">
        <div class="step-item">
            <span class="step-circle inactive">1</span>
            <span class="step-label" style="color:#667085">Sewaan Saya</span>
        </div>
        <div class="step-item">
            <span class="step-circle inactive">2</span>
            <span class="step-label" style="color:#667085">Detail Tagihan</span>
        </div>
        <div class="step-item">
            <span class="step-circle active">3</span>
            <span class="step-label" style="color:#1f653e;font-weight:700">Pembayaran</span>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:flex-start">

        {{-- LEFT --}}
        <div style="flex:1 1 520px;min-width:0;display:flex;flex-direction:column;gap:18px">

            {{-- Tagihan info --}}
            <div class="detail-card" style="padding:22px 22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Tagihan telah diterbitkan</div>
                <div style="margin-top:12px">
                    <span class="badge badge-lg badge-pending">Menunggu Pembayaran</span>
                </div>
                <div style="font-size:13px;color:#475467;margin-top:12px;line-height:1.6">Selesaikan pembayaran tagihan Oktober 2026 untuk sewaan aktif Kos Tipe A.</div>
                <div style="margin-top:14px">
                    <div class="detail-row" style="border-bottom:none"><span>Nomor tagihan</span><strong>INV-202610-005</strong></div>
                </div>
                <div class="info-box info-box-green" style="margin-top:14px">
                    <h4>Tanggal jatuh tempo</h4>
                    <p>1 Oktober 2026<br>Tagihan diterbitkan 25 September 2026. Pembayaran diproses untuk satu tagihan ini.</p>
                </div>
            </div>

            {{-- Metode Pembayaran --}}
            <div class="detail-card" style="padding:22px 22px">
                <div style="font-size:16px;font-weight:600;color:#182230">Metode Pembayaran</div>
                <div style="font-size:13px;color:#475467;margin-top:10px">Pilih metode pembayaran yang Anda inginkan.</div>
                <div style="display:flex;flex-direction:column;gap:12px;margin-top:16px">

                    <div class="payment-method" onclick="selectPayment(this)">
                        <span style="display:flex;color:#1f653e">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="5" height="5" x="3" y="3" rx="1"/><rect width="5" height="5" x="16" y="3" rx="1"/><rect width="5" height="5" x="3" y="16" rx="1"/><path d="M21 16h-3a2 2 0 0 0-2 2v3"/><path d="M21 21v.01"/><path d="M12 7v3a2 2 0 0 1-2 2H7"/><path d="M3 12h.01"/><path d="M12 3h.01"/><path d="M12 16v.01"/><path d="M16 12h1"/><path d="M21 12v.01"/><path d="M12 21v-1"/></svg>
                        </span>
                        <div style="flex:1;min-width:0">
                            <div style="font-size:14px;font-weight:600;color:#182230">QRIS</div>
                            <div style="font-size:11px;color:#475467;margin-top:4px">Bayar dengan aplikasi yang mendukung QRIS.</div>
                        </div>
                        <span class="payment-radio"></span>
                    </div>

                    <div class="payment-method" onclick="selectPayment(this)">
                        <span style="display:flex;color:#1f653e">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                        </span>
                        <div style="flex:1;min-width:0">
                            <div style="font-size:14px;font-weight:600;color:#182230">Virtual Account</div>
                            <div style="font-size:11px;color:#475467;margin-top:4px">Transfer melalui virtual account bank.</div>
                        </div>
                        <span class="payment-radio"></span>
                    </div>

                    <div class="payment-method" onclick="selectPayment(this)">
                        <span style="display:flex;color:#1f653e">
                            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 7V4a1 1 0 0 0-1-1H5a2 2 0 0 0 0 4h15a1 1 0 0 1 1 1v4h-3a2 2 0 0 0 0 4h3a1 1 0 0 0 1-1v-2a1 1 0 0 0-1-1"/><path d="M3 5v14a2 2 0 0 0 2 2h15a1 1 0 0 0 1-1v-4"/></svg>
                        </span>
                        <div style="flex:1;min-width:0">
                            <div style="font-size:14px;font-weight:600;color:#182230">E-Wallet</div>
                            <div style="font-size:11px;color:#475467;margin-top:4px">Bayar menggunakan dompet digital.</div>
                        </div>
                        <span class="payment-radio"></span>
                    </div>

                </div>

                <a href="{{ route('tagihan-berhasil', $id) }}" class="btn-primary btn-full btn-lg" style="text-decoration:none;display:flex;justify-content:center;margin-top:18px">Bayar Sekarang</a>
                <a href="{{ route('tagihan-gagal', $id) }}" class="btn-outline btn-full" style="text-decoration:none;display:flex;justify-content:center;margin-top:10px">Batalkan Pembayaran</a>
            </div>

        </div>

        {{-- RIGHT --}}
        <div style="flex:0 1 310px;min-width:260px">
            <div class="detail-card" style="padding:20px 22px">
                <div style="font-size:15px;font-weight:600;color:#182230;margin-bottom:14px">Ringkasan Tagihan</div>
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
                    <div class="detail-row"><span>Periode tagihan</span><strong>1–31 Oktober 2026</strong></div>
                    <div class="detail-row"><span>Durasi sewa</span><strong>1 bulan</strong></div>
                    <div class="detail-row"><span>Harga sewa</span><strong>Rp1.200.000 / bulan</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;padding-top:10px;margin-top:4px;font-size:12px">
                        <span style="color:#475467">Total pembayaran</span>
                        <strong style="font-size:17px;font-weight:700;color:#1f653e">Rp1.200.000</strong>
                    </div>
                </div>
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
