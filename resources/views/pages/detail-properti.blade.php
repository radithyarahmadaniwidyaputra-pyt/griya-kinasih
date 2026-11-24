@extends('layouts.app')

@php
    $properties = [
        'kos-tipe-a' => ['name' => 'Kos Tipe A', 'type' => 'Kos', 'price' => 'Rp1.200.000 / bulan', 'accent' => 'kos', 'durasi' => 'Bulanan', 'available' => true, 'isKos' => true],
        'kos-tipe-b' => ['name' => 'Kos Tipe B', 'type' => 'Kos', 'price' => 'Rp1.500.000 / bulan', 'accent' => 'kos', 'durasi' => 'Bulanan', 'available' => true, 'isKos' => true],
        'ruko-a' => ['name' => 'Ruko A', 'type' => 'Ruko', 'price' => 'Rp35.000.000 / tahun', 'accent' => 'ruko', 'durasi' => 'Tahunan', 'available' => true, 'isKos' => false],
        'ruko-b' => ['name' => 'Ruko B', 'type' => 'Ruko', 'price' => 'Rp40.000.000 / tahun', 'accent' => 'ruko', 'durasi' => 'Tahunan', 'available' => false, 'isKos' => false],
    ];
    $p = $properties[$slug] ?? $properties['kos-tipe-a'];
    $isKos = $p['isKos'];
@endphp

@section('title', $p['name'] . ' - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span><span>Detail</span>
    </div>
    <h1>{{ $p['name'] }}</h1>
    <p>{{ $p['type'] }} · Brebes</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 65px">
    <div class="detail-layout">
        {{-- Main --}}
        <div class="detail-main">
            <div class="card">
                <div class="detail-img"></div>
                <div class="detail-info">
                    @if($p['available'])
                        <span class="badge badge-lg badge-available">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>
                            Tersedia
                        </span>
                    @else
                        <span class="badge badge-lg badge-unavailable">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#d92d20" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6"></path><path d="m9 9 6 6"></path></svg>
                            Belum tersedia
                        </span>
                    @endif
                    <div style="font-size:14px;line-height:20px;color:#182230;margin-top:12px">{{ $p['name'] }}</div>
                    <div style="font-size:18px;line-height:26px;font-weight:700;margin-top:4px" class="card-price {{ $p['accent'] }}">{{ $p['price'] }}</div>
                    <div style="font-size:14px;line-height:22px;color:#475467">Informasi properti, fasilitas, ketentuan sewa, dan ulasan pengguna.</div>
                    <div style="font-size:14px;line-height:22px;color:#182230;margin-top:12px">Fasilitas</div>
                    <div class="card-facilities" style="margin-top:9px;font-size:12px">
                        <span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 4 8 6"></path><path d="M17 19v2"></path><path d="M2 12h20"></path><path d="M7 19v2"></path><path d="M9 5 7.621 3.621A2.121 2.121 0 0 0 4 5v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-5"></path></svg>Kamar mandi</span>
                        <span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"></path><path d="M2 8.82a15 15 0 0 1 20 0"></path><path d="M5 12.859a10 10 0 0 1 14 0"></path><path d="M8.5 16.429a5 5 0 0 1 7 0"></path></svg>Wi-Fi</span>
                        <span><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12.8 19.6A2 2 0 1 0 14 16H2"></path><path d="M17.5 8a2.5 2.5 0 1 1 2 4H2"></path><path d="M9.8 4.4A2 2 0 1 1 11 8H2"></path></svg>AC</span>
                    </div>
                    <div style="font-size:14px;line-height:22px;color:#182230;margin-top:26px">Tentang Properti</div>
                    <p style="font-size:14px;line-height:21px;color:#475467">Properti dirancang untuk memberikan tempat yang nyaman dengan informasi yang jelas sebelum proses sewa dilakukan.</p>
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div class="detail-sidebar">
            <div class="detail-card">
                @if($p['available'])
                    <div style="font-size:14px;line-height:22px;color:#182230">Properti tersedia</div>
                    <p style="margin-top:15px;font-size:12px;line-height:18px;color:#475467">Kamu dapat melanjutkan proses sewa.</p>
                    <button type="button" onclick="handleSewaSekarang('{{ route('booking', $slug) }}')" class="card-btn {{ $p['accent'] }} btn-full" style="display:flex;align-items:center;justify-content:center;margin-top:10px">Sewa Sekarang</button>
                @else
                    <div style="font-size:14px;line-height:22px;color:#182230">Properti belum tersedia</div>
                    <p style="margin-top:15px;font-size:12px;line-height:18px;color:#475467">Kamu dapat memasukkan properti ini ke waiting list dan mendapatkan informasi saat tersedia.</p>
                    <a href="{{ route('waiting-list') }}" class="card-btn {{ $p['accent'] }} btn-full" style="display:flex;align-items:center;justify-content:center;text-decoration:none;margin-top:10px">Masukkan ke Waiting List</a>
                @endif
            </div>
            <div class="detail-card">
                <div style="font-size:14px;line-height:22px;color:#182230;margin-bottom:8px">Detail</div>
                <div class="detail-row"><span>Tipe</span><strong>{{ $p['type'] }}</strong></div>
                <div class="detail-row"><span>Lokasi</span><strong>Brebes</strong></div>
                <div class="detail-row" style="border-bottom:none"><span>Durasi</span><strong>{{ $p['durasi'] }}</strong></div>
            </div>
        </div>
    </div>

    {{-- Review Section --}}
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:16px;flex-wrap:wrap;margin-top:66px">
        <div>
            <div class="section-label">REVIEW</div>
            <h2 style="margin-top:4px;font-size:clamp(26px,3vw,32px);line-height:42px;font-weight:400;color:#182230">Ulasan Pengguna</h2>
        </div>
        <a href="{{ route('review', $slug) }}" class="btn-outline btn-lg" style="text-decoration:none;display:inline-flex;align-items:center;justify-content:center;width:124px;margin-bottom:-2px">Lihat Semua</a>
    </div>
    <div class="review-card" style="margin-top:27px">
        <div class="review-stars">★★★★★</div>
        <div class="review-name">Pengguna Griya Kinasih</div>
        <div class="review-text">Informasi properti mudah dipahami dan membantu sebelum memilih.</div>
    </div>
</section>

{{-- Modal Login Diperlukan --}}
<div id="login-modal" class="modal-overlay" style="display:none" onclick="closeLoginModal(event)">
    <div class="modal-card" onclick="event.stopPropagation()">
        <div style="display:flex;flex-direction:column;align-items:center;text-align:center">
            <div style="width:54px;height:54px;border-radius:50%;background:#e8f8f0;display:flex;align-items:center;justify-content:center;color:#1f653e">
                <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                    <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                </svg>
            </div>
            <div style="font-size:18px;line-height:26px;font-weight:600;color:#182230;margin-top:16px">Login Terlebih Dahulu</div>
            <p style="font-size:13px;line-height:20px;color:#475467;margin-top:8px">Silakan login ke akun Anda terlebih dahulu sebelum melanjutkan proses sewa properti.</p>
            <div style="display:flex;gap:12px;margin-top:22px;width:100%">
                <button type="button" onclick="closeLoginModal()" class="btn-outline btn-lg" style="flex:1;justify-content:center">Batal</button>
                <a href="{{ route('login') }}" class="btn-primary btn-lg" style="flex:1;text-decoration:none;justify-content:center">Login</a>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
const isUserLoggedIn = @json(session()->has('user'));

function handleSewaSekarang(bookingUrl) {
    if (!isUserLoggedIn) {
        showLoginModal();
    } else {
        window.location.href = bookingUrl;
    }
}

function showLoginModal() {
    const modal = document.getElementById('login-modal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
    }
}

function closeLoginModal(e) {
    if (e && e.target !== e.currentTarget && !e.currentTarget.classList.contains('modal-overlay')) return;
    const modal = document.getElementById('login-modal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = '';
    }
}
</script>
@endpush
