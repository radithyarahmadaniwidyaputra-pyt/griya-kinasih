@extends('layouts.app')
@section('title', 'Sewaan Saya - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <span>Sewaan Saya</span>
    </div>
    <h1>Sewaan Saya</h1>
    <p>Informasi booking, sewaan yang akan aktif, dan riwayat sewa Anda.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 64px;min-height:610px">
    <div class="profile-layout">
        @include('partials.profile-sidebar', ['active' => 'sewaan'])

        <div class="profile-content">
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Semua Booking (6)</div>
                <div style="font-size:11px;line-height:16px;color:#667085">28 September 2026, 10.20 WIB</div>
            </div>
            <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:15px">
                <button class="filter-tab active" style="height:36px;font-size:11px" onclick="filterBooking('semua',this)">Semua (6)</button>
                <button class="filter-tab" style="height:36px;font-size:11px" onclick="filterBooking('menunggu',this)">Menunggu Pembayaran (1)</button>
                <button class="filter-tab" style="height:36px;font-size:11px" onclick="filterBooking('akan-aktif',this)">Akan Aktif (1)</button>
                <button class="filter-tab" style="height:36px;font-size:11px" onclick="filterBooking('aktif',this)">Aktif (2)</button>
                <button class="filter-tab" style="height:36px;font-size:11px" onclick="filterBooking('selesai',this)">Selesai (1)</button>
                <button class="filter-tab" style="height:36px;font-size:11px" onclick="filterBooking('kadaluarsa',this)">Kadaluarsa (1)</button>
            </div>

            <div style="display:flex;flex-direction:column;gap:19px;margin-top:19px">

                {{-- 1: Menunggu Pembayaran --}}
                <div class="booking-card booking-item" data-status="menunggu">
                    <div class="booking-card-img"></div>
                    <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                            <span class="badge badge-lg badge-pending">Menunggu Pembayaran</span>
                            <span style="font-size:11px;color:#667085">BK-20260928-003</span>
                        </div>
                        <div style="font-size:16px;line-height:24px;color:#182230;margin-top:6px">Kos Tipe B</div>
                        <div style="font-size:12px;line-height:18px;color:#667085;margin-top:4px">Kos · Brebes, Jawa Tengah</div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:5px">
                            <div>
                                <div style="font-size:11px;color:#667085">Tanggal mulai · Durasi</div>
                                <div style="font-size:12px;font-weight:700;color:#182230;margin-top:3px">3 Okt 2026 · 1 bulan</div>
                            </div>
                            <div style="min-width:160px">
                                <div style="font-size:11px;color:#667085">Total pembayaran</div>
                                <div style="font-size:16px;font-weight:700;color:#1f653e;margin-top:1px">Rp1.500.000</div>
                            </div>
                        </div>
                        <div style="font-size:11px;color:#667085;margin-top:13px">Belum Lunas · Bayar sebelum 29 September 2026, 10.20 WIB.</div>
                        <a href="{{ route('detail-booking', 'BK-20260928-003') }}" style="margin-top:10px;width:160px;height:40px;border:1px solid #1f653e;border-radius:6px;background:#fff;color:#1f653e;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Lihat Detail</a>
                    </div>
                </div>

                {{-- 2: Akan Aktif --}}
                <div class="booking-card booking-item" data-status="akan-aktif">
                    <div class="booking-card-img"></div>
                    <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                            <span style="height:26px;padding:0 10px;border-radius:13px;background:#e8f8f0;color:#1f653e;font-size:11px;font-weight:600;display:inline-flex;align-items:center">Akan Aktif</span>
                            <span style="font-size:11px;color:#667085">BK-20260928-001</span>
                        </div>
                        <div style="font-size:16px;line-height:24px;color:#182230;margin-top:6px">Kos Tipe A</div>
                        <div style="font-size:12px;line-height:18px;color:#667085;margin-top:4px">Kos · Brebes, Jawa Tengah</div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:5px">
                            <div>
                                <div style="font-size:11px;color:#667085">Tanggal mulai · Durasi</div>
                                <div style="font-size:12px;font-weight:700;color:#182230;margin-top:3px">1 Okt 2026 · 1 bulan</div>
                            </div>
                            <div style="min-width:160px">
                                <div style="font-size:11px;color:#667085">Total pembayaran</div>
                                <div style="font-size:16px;font-weight:700;color:#1f653e;margin-top:1px">Rp1.200.000</div>
                            </div>
                        </div>
                        <div style="font-size:11px;color:#667085;margin-top:13px">Lunas · Sewaan akan Aktif pada 1 Oktober 2026.</div>
                        <a href="{{ route('detail-booking', 'BK-20260928-001') }}" style="margin-top:10px;width:160px;height:40px;border:1px solid #1f653e;border-radius:6px;background:#fff;color:#1f653e;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Lihat Detail</a>
                    </div>
                </div>

                {{-- 3: Aktif — Tagihan BELUM LUNAS --}}
                <div class="booking-card booking-item" data-status="aktif">
                    <div class="booking-card-img"></div>
                    <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                            <span style="height:26px;padding:0 10px;border-radius:13px;background:#e8f8f0;color:#1f653e;font-size:11px;font-weight:600;display:inline-flex;align-items:center">Aktif</span>
                            <span style="font-size:11px;color:#667085">BK-20260828-005</span>
                        </div>
                        <div style="font-size:16px;line-height:24px;color:#182230;margin-top:6px">Kos Tipe A</div>
                        <div style="font-size:12px;line-height:18px;color:#667085;margin-top:4px">Kos · Brebes, Jawa Tengah</div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:5px">
                            <div>
                                <div style="font-size:11px;color:#667085">Tanggal mulai · Durasi</div>
                                <div style="font-size:12px;font-weight:700;color:#182230;margin-top:3px">1 Sep 2026 · 1 bulan</div>
                            </div>
                            <div style="min-width:160px">
                                <div style="font-size:11px;color:#667085">Total pembayaran</div>
                                <div style="font-size:16px;font-weight:700;color:#1f653e;margin-top:1px">Rp1.200.000</div>
                            </div>
                        </div>
                        <div style="font-size:11px;color:#667085;margin-top:13px">Lunas · Periode sewa 1–30 September 2026.</div>
                        <a href="{{ route('detail-booking', 'BK-20260828-005') }}" style="margin-top:10px;width:160px;height:40px;border:1px solid #1f653e;border-radius:6px;background:#fff;color:#1f653e;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Lihat Detail</a>

                        {{-- Tagihan berikutnya: BELUM LUNAS --}}
                        <div style="margin-top:14px;padding-top:14px;border-top:1px solid #eceef2">
                            <div style="font-size:13px;font-weight:600;color:#182230">Tagihan berikutnya · Oktober 2026</div>
                            <div style="font-size:12px;color:#667085;margin-top:4px">Rp1.200.000 · Jatuh tempo 1 Oktober 2026 · <span style="color:#b64426;font-weight:600">Belum Lunas</span></div>
                            <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap">
                                <a href="{{ route('detail-tagihan', 'INV-202610-005') }}" style="height:38px;padding:0 16px;border:1px solid #d0d5dd;border-radius:6px;background:#fff;color:#344054;font-size:13px;font-weight:500;text-decoration:none;display:inline-flex;align-items:center;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='#fff'">Lihat Tagihan</a>
                                <a href="{{ route('tagihan-bayar', 'INV-202610-005') }}" style="height:38px;padding:0 16px;border:none;border-radius:6px;background:#1f653e;color:#fff;font-size:13px;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;transition:background .15s" onmouseover="this.style.background='#174d2f'" onmouseout="this.style.background='#1f653e'">Bayar Tagihan</a>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- 4: Aktif — Tagihan LUNAS --}}
                <div class="booking-card booking-item" data-status="aktif">
                    <div class="booking-card-img"></div>
                    <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                            <span style="height:26px;padding:0 10px;border-radius:13px;background:#e8f8f0;color:#1f653e;font-size:11px;font-weight:600;display:inline-flex;align-items:center">Aktif</span>
                            <span style="font-size:11px;color:#667085">BK-20260828-006</span>
                        </div>
                        <div style="font-size:16px;line-height:24px;color:#182230;margin-top:6px">Kos Tipe A</div>
                        <div style="font-size:12px;line-height:18px;color:#667085;margin-top:4px">Kos · Brebes, Jawa Tengah</div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:5px">
                            <div>
                                <div style="font-size:11px;color:#667085">Tanggal mulai · Durasi</div>
                                <div style="font-size:12px;font-weight:700;color:#182230;margin-top:3px">1 Okt 2026 · 1 bulan</div>
                            </div>
                            <div style="min-width:160px">
                                <div style="font-size:11px;color:#667085">Total pembayaran</div>
                                <div style="font-size:16px;font-weight:700;color:#1f653e;margin-top:1px">Rp1.200.000</div>
                            </div>
                        </div>
                        <div style="font-size:11px;color:#667085;margin-top:13px">Lunas · Periode sewa 1–31 Oktober 2026.</div>
                        <a href="{{ route('detail-booking', 'BK-20260828-006') }}" style="margin-top:10px;width:160px;height:40px;border:1px solid #1f653e;border-radius:6px;background:#fff;color:#1f653e;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Lihat Detail</a>

                        {{-- Tagihan berikutnya: LUNAS --}}
                        <div style="margin-top:14px;padding-top:14px;border-top:1px solid #eceef2">
                            <div style="font-size:13px;font-weight:600;color:#182230">Tagihan berikutnya · Oktober 2026</div>
                            <div style="font-size:12px;color:#667085;margin-top:4px"><span style="color:#1f653e;font-weight:600">Lunas</span> · Rp1.200.000 · Dibayar 28 September 2026</div>
                            <a href="{{ route('detail-tagihan', 'INV-202610-005') }}?status=lunas" style="font-size:12px;color:#1f653e;font-weight:600;text-decoration:none;display:inline-block;margin-top:7px">Lihat Pembayaran</a>
                            <div style="font-size:11px;color:#98a2b3;margin-top:6px">Tagihan November 2026 belum diterbitkan.</div>
                        </div>
                    </div>
                </div>

                {{-- 5: Kadaluarsa --}}
                <div class="booking-card booking-item" data-status="kadaluarsa">
                    <div class="booking-card-img"></div>
                    <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                            <span style="height:26px;padding:0 10px;border-radius:13px;background:#fdeee8;color:#b64426;font-size:11px;font-weight:600;display:inline-flex;align-items:center">Kadaluarsa</span>
                            <span style="font-size:11px;color:#667085">BK-20260920-007</span>
                        </div>
                        <div style="font-size:16px;line-height:24px;color:#182230;margin-top:6px">Kos Tipe A</div>
                        <div style="font-size:12px;line-height:18px;color:#667085;margin-top:4px">Kos · Brebes, Jawa Tengah</div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:5px">
                            <div>
                                <div style="font-size:11px;color:#667085">Tanggal mulai · Durasi</div>
                                <div style="font-size:12px;font-weight:700;color:#182230;margin-top:3px">21 Sep 2026 · 1 bulan</div>
                            </div>
                            <div style="min-width:160px">
                                <div style="font-size:11px;color:#667085">Total pembayaran</div>
                                <div style="font-size:16px;font-weight:700;color:#98a2b3;margin-top:1px">Rp1.200.000</div>
                            </div>
                        </div>
                        <div style="font-size:11px;color:#b64426;margin-top:13px">Belum Lunas · Batas pembayaran terlewati pada 21 September 2026, 10.00 WIB.</div>
                        <a href="{{ route('detail-booking', 'BK-20260920-007') }}?status=kadaluarsa" style="margin-top:10px;width:160px;height:40px;border:1px solid #d0d5dd;border-radius:6px;background:#fff;color:#667085;font-size:13px;text-decoration:none;display:inline-flex;align-items:center;justify-content:center">Lihat Detail</a>
                    </div>
                </div>

                {{-- 6: Selesai — Ruko A (Review Diberikan) --}}
                <div class="booking-card booking-item" data-status="selesai">
                    <div class="booking-card-img"></div>
                    <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap">
                            <span style="height:26px;padding:0 10px;border-radius:13px;background:#fde8e4;color:#b64426;font-size:11px;font-weight:600;display:inline-flex;align-items:center">Selesai</span>
                            <span style="font-size:11px;color:#667085">BK-20250828-004</span>
                        </div>
                        <div style="font-size:16px;line-height:24px;color:#182230;margin-top:6px">Ruko A</div>
                        <div style="font-size:12px;line-height:18px;color:#667085;margin-top:4px">Ruko · Brebes, Jawa Tengah</div>
                        <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap;margin-top:5px">
                            <div>
                                <div style="font-size:11px;color:#667085">Tanggal mulai · Durasi</div>
                                <div style="font-size:12px;font-weight:700;color:#182230;margin-top:3px">1 Sep 2025 · 1 tahun</div>
                            </div>
                            <div style="min-width:160px">
                                <div style="font-size:11px;color:#667085">Total pembayaran</div>
                                <div style="font-size:16px;font-weight:700;color:#b64426;margin-top:1px">Rp35.000.000</div>
                            </div>
                        </div>
                        <div style="font-size:11px;color:#667085;margin-top:13px">Lunas · Masa sewa berakhir pada 31 Agustus 2026.</div>
                        {{-- Review sudah diberikan --}}
                        <div style="display:flex;align-items:center;gap:12px;margin-top:10px;flex-wrap:wrap">
                            <div style="display:flex;align-items:center;gap:6px;font-size:12px;font-weight:600;color:#1f653e">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#1f653e" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="m9 12 2 2 4-4"/></svg>
                                Review Diberikan
                            </div>
                            <div style="display:flex;gap:2px">
                                <span style="font-size:18px;color:#e6a400;line-height:1">★</span>
                                <span style="font-size:18px;color:#e6a400;line-height:1">★</span>
                                <span style="font-size:18px;color:#e6a400;line-height:1">★</span>
                                <span style="font-size:18px;color:#e6a400;line-height:1">★</span>
                                <span style="font-size:18px;color:#e6a400;line-height:1">★</span>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
function filterBooking(status, btn) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    document.querySelectorAll('.booking-item').forEach(item => {
        item.style.display = (status === 'semua' || item.dataset.status === status) ? '' : 'none';
    });
}
</script>
@endpush
