@extends('layouts.app')
@section('title', 'Semua Review - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <a href="{{ route('properti.detail', $slug) }}">Detail</a><span>/</span>
        <span>Review</span>
    </div>
    <h1>Semua Review</h1>
    <p>Ulasan pengguna mengenai properti.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 30px;min-height:608px">
    <a href="{{ route('properti.detail', $slug) }}" class="btn-soft" style="text-decoration:none;display:inline-flex;align-items:center;height:44px;padding:0 17px">← Kembali ke Properti</a>
    <div style="display:flex;flex-direction:column;gap:13px;margin-top:16px">
        <div class="review-card">
            <div class="review-stars">★★★★★</div>
            <div class="review-name">Pengguna Griya Kinasih</div>
            <div class="review-text">Informasi fasilitas dan lokasi cukup jelas.</div>
        </div>
        <div class="review-card">
            <div class="review-stars">★★★★☆</div>
            <div class="review-name">Pengguna Griya Kinasih</div>
            <div class="review-text">Membantu membandingkan pilihan sebelum survei.</div>
        </div>
        <div class="review-card">
            <div class="review-stars">★★★★★</div>
            <div class="review-name">Pengguna Griya Kinasih</div>
            <div class="review-text">Proses pembayaran terasa praktis.</div>
        </div>
    </div>
</section>
@endsection
