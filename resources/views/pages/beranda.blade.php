@extends('layouts.app')
@section('title', 'Beranda - Griya Kinasih')

@section('content')
{{-- Hero --}}
<section class="hero">
    <div class="hero-inner">
        <div class="hero-text">
            <div class="section-label">GRIYA KINASIH</div>
            <h1 style="margin-top:12px;font-size:clamp(32px,4.4vw,44px);line-height:1.2;font-weight:400;color:#111827;max-width:540px">Temukan tempat yang tepat untukmu</h1>
            <p style="margin-top:18px;font-size:15px;line-height:25px;color:#344054;max-width:570px">Temukan informasi kos dan ruko dengan detail harga, fasilitas, lokasi, serta ketersediaan yang lebih mudah.</p>
            <div style="display:flex;gap:12px;margin-top:28px;flex-wrap:wrap">
                <a href="{{ route('properti') }}" class="btn-primary" style="text-decoration:none;height:41px;padding:0 18px 0 11px">Lihat Properti <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a>
                <a href="{{ route('kontak') }}" class="btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;height:42px;padding:0 10px">Hubungi Kami</a>
            </div>
        </div>
        <div class="hero-img"></div>
    </div>
</section>

{{-- Pilihan Properti --}}
<section style="max-width:1220px;margin:0 auto;padding:130px 20px 0">
    <div style="display:flex;justify-content:space-between;align-items:flex-end;gap:20px;flex-wrap:wrap">
        <div>
            <div class="section-label">PILIHAN PROPERTI</div>
            <h2 style="margin-top:8px;font-size:clamp(24px,3vw,30px);line-height:38px;font-weight:400;color:#111827">Temukan pilihan yang sesuai</h2>
            <p style="margin-top:2px;font-size:13px;line-height:20px;color:#475467">Informasi ringkas untuk membantu kamu membandingkan properti.</p>
        </div>
        <a href="{{ route('properti') }}" class="btn-outline" style="text-decoration:none;display:inline-flex;align-items:center;height:45px;width:124px;justify-content:center;margin-bottom:-6px">Lihat Semua</a>
    </div>
    <div class="property-grid" style="margin-top:27px">
        @include('partials.property-card', ['property' => ['name' => 'Kos Tipe A', 'type' => 'kos', 'price' => 'Rp1.200.000 / bulan', 'slug' => 'kos-tipe-a', 'available' => true]])
        @include('partials.property-card', ['property' => ['name' => 'Kos Tipe B', 'type' => 'kos', 'price' => 'Rp1.500.000 / bulan', 'slug' => 'kos-tipe-b', 'available' => true]])
        @include('partials.property-card', ['property' => ['name' => 'Ruko A', 'type' => 'ruko', 'price' => 'Rp35.000.000 / tahun', 'slug' => 'ruko-a', 'available' => true]])
    </div>
</section>

{{-- Fasilitas Kami --}}
<section class="facilities-section" style="margin-top:66px">
    <div class="facilities-inner">
        <h2 style="text-align:center;font-size:clamp(24px,3vw,30px);line-height:38px;font-weight:700;color:#2f7d55">FASILITAS KAMI</h2>
        <p style="margin:6px auto 0;max-width:470px;text-align:center;font-size:12px;line-height:18px;color:#182230">Kami menyediakan berbagai fasilitas terbaik untuk menunjang kenyamanan Anda selama menyewa kos maupun ruko di Griya Kinasih, Brebes.</p>
        <div class="facilities-grid">
            <div class="facility-item">
                <div class="facility-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path><path d="m9 12 2 2 4-4"></path></svg></div>
                <div style="font-size:15px;line-height:22px;color:#182230;margin-top:16px">Kos Nyaman dan Aman</div>
                <p style="margin-top:7px;max-width:300px;font-size:12px;line-height:20px;color:#667085">Kamar bersih, sirkulasi udara baik, keamanan 24 jam, dan lingkungan yang nyaman untuk beristirahat.</p>
            </div>
            <div class="facility-item">
                <div class="facility-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h.01"></path><path d="M2 8.82a15 15 0 0 1 20 0"></path><path d="M5 12.859a10 10 0 0 1 14 0"></path><path d="M8.5 16.429a5 5 0 0 1 7 0"></path></svg></div>
                <div style="font-size:15px;line-height:22px;color:#182230;margin-top:16px">Akses Internet &amp; Fasilitas Lengkap</div>
                <p style="margin-top:7px;max-width:300px;font-size:12px;line-height:20px;color:#667085">WiFi gratis, kamar mandi dalam/luar, dapur bersama, dan area cuci untuk kebutuhan sehari-hari.</p>
            </div>
            <div class="facility-item">
                <div class="facility-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 7 4.41-4.41A2 2 0 0 1 7.83 2h8.34a2 2 0 0 1 1.42.59L22 7"></path><path d="M4 12v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8"></path><path d="M15 22v-4a2 2 0 0 0-2-2h-2a2 2 0 0 0-2 2v4"></path><path d="M2 7h20"></path><path d="M22 7v3a2 2 0 0 1-2 2a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 16 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 12 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 8 12a2.7 2.7 0 0 1-1.59-.63.7.7 0 0 0-.82 0A2.7 2.7 0 0 1 4 12a2 2 0 0 1-2-2V7"></path></svg></div>
                <div style="font-size:15px;line-height:22px;color:#182230;margin-top:16px">Lokasi Strategis di Brebes</div>
                <p style="margin-top:7px;max-width:300px;font-size:12px;line-height:20px;color:#667085">Ruko berada di area yang mudah diakses, pusat keramaian, dan jalan utama.</p>
            </div>
        </div>
    </div>
</section>

{{-- Galeri --}}
<section style="max-width:1220px;margin:0 auto;padding:64px 20px 0">
    <div class="section-label">GALERI</div>
    <h2 style="margin-top:8px;font-size:clamp(24px,3vw,30px);line-height:38px;font-weight:400;color:#111827">Suasana Griya Kinasih</h2>
    <div class="gallery-grid">
        <div class="gallery-item gallery-big"></div>
        <div class="gallery-item"></div>
        <div class="gallery-item"></div>
        <div class="gallery-item"></div>
        <div class="gallery-item"></div>
    </div>
</section>

{{-- Hubungi Kami CTA --}}
<section style="max-width:1220px;margin:0 auto;padding:126px 20px 65px">
    <div class="contact-box">
        <div style="flex:1 1 380px;padding-top:9px">
            <div class="section-label">HUBUNGI KAMI</div>
            <h2 style="margin-top:8px;font-size:clamp(22px,2.6vw,28px);line-height:36px;font-weight:400;color:#111827">Butuh informasi lebih lanjut?</h2>
            <p style="margin-top:4px;font-size:13px;line-height:20px;color:#344054">Hubungi pengelola Griya Kinasih untuk informasi properti dan layanan.</p>
            <a href="{{ route('kontak') }}" class="btn-primary" style="text-decoration:none;margin-top:20px;height:40px;padding:0 15px 0 11px">Lihat Kontak <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg></a>
        </div>
        <div class="contact-map" style="flex:1 1 380px;max-width:546px;height:249px">
            <span style="font-size:clamp(26px,3vw,36px);font-weight:700;color:#2f7d55">INI MAPS</span>
        </div>
    </div>
</section>
@endsection
