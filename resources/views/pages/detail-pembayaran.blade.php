@extends('layouts.app')
@section('title', 'Detail Pembayaran - Griya Kinasih')

@section('page-header')
    <h1>Detail Pembayaran</h1>
    <p>Informasi transaksi dan bukti pembayaran.</p>
@endsection

@section('content')
<section style="padding:30px 20px 64px">
    <div style="max-width:618px;margin:0 auto" class="detail-card" style="padding:24px;box-shadow:0 2px 6px rgba(16,24,40,.04)">
        <div style="width:60px;height:60px;margin:0 auto;border-radius:50%;background:#dff5e7;color:#1f653e;display:flex;align-items:center;justify-content:center">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m19 21-7-4-7 4V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2Z"></path><path d="m9 10 2 2 4-4"></path></svg>
        </div>
        <div style="text-align:center;font-size:14px;line-height:22px;color:#182230;margin-top:15px">Detail Pembayaran</div>
        <div style="margin-top:2px">
            <div class="detail-row"><span>ID Transaksi</span><strong>GK-20260901-001</strong></div>
            <div class="detail-row"><span>Tanggal</span><strong>01 Sep 2026, 10:32</strong></div>
            <div class="detail-row"><span>Tagihan</span><strong>September 2026</strong></div>
            <div class="detail-row"><span>Metode</span><strong>Virtual Account</strong></div>
            <div class="detail-row"><span>Jumlah</span><strong>Rp1.200.000</strong></div>
            <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                <span style="color:#475467;align-self:flex-start;padding-top:9px">Status</span>
                <span class="badge badge-lg badge-success">Berhasil</span>
            </div>
        </div>
        <div style="display:flex;gap:9px;margin-top:18px;flex-wrap:wrap">
            <button class="btn-outline btn-lg" style="gap:10px">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 17V3"></path><path d="m6 11 6 6 6-6"></path><path d="M19 21H5"></path></svg>
                Cetak Bukti
            </button>
            <a href="{{ route('sewaan') }}" class="btn-soft btn-lg" style="text-decoration:none;display:inline-flex;align-items:center">Kembali</a>
        </div>
    </div>
</section>
@endsection
