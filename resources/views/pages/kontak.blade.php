@extends('layouts.app')
@section('title', 'Kontak - Griya Kinasih')

@section('page-header')
    <h1>Hubungi Griya Kinasih</h1>
    <p>Temukan informasi kontak dan lokasi pengelola.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 30px;min-height:583px">
    <div class="contact-box">
        <div class="contact-left" style="padding-top:1px">
            <div style="font-size:14px;line-height:22px;color:#182230">Kontak Kami</div>
            <div class="detail-row"><span>Alamat</span><strong style="text-align:right">Brebes, Jawa Tengah</strong></div>
            <div class="detail-row"><span>WhatsApp</span><strong>08xxxxxxxxxx</strong></div>
            <div class="detail-row"><span>Email</span><strong style="overflow-wrap:anywhere;text-align:right">griyakinasih@example.com</strong></div>
            <button class="btn-primary btn-lg" style="margin-top:25px;gap:11px">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path></svg>
                Hubungi via WhatsApp
            </button>
        </div>
        <div class="contact-map">
            <span style="font-size:18px;font-weight:700;color:#2f7d55">INI MAPS</span>
        </div>
    </div>
</section>
@endsection
