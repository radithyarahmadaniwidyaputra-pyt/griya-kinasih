@extends('layouts.app')
@section('title', 'Riwayat Notifikasi - Griya Kinasih')

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('profil') }}">Profil</a><span>/</span>
        <span>Notifikasi</span>
    </div>
    <h1>Riwayat Notifikasi</h1>
    <p>Pemberitahuan booking, tagihan, dan penyewaan yang terkait dengan akun Anda.</p>
@endsection

@section('content')
<section style="max-width:1220px;margin:0 auto;padding:30px 20px 64px;min-height:560px">

    {{-- Filter bar --}}
    <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
        <a href="{{ route('sewaan') }}" style="height:38px;padding:0 14px;border:1px solid #d0d5dd;border-radius:8px;background:#fff;color:#344054;font-size:13px;font-weight:500;text-decoration:none;display:inline-flex;align-items:center;gap:6px;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='#fff'">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Sewaan Saya
        </a>
        <button class="filter-tab active" style="height:38px;font-size:13px" onclick="filterRN('semua',this)" id="tab-semua">Semua</button>
        <button class="filter-tab" style="height:38px;font-size:13px" onclick="filterRN('belum',this)" id="tab-belum">Belum dibaca</button>
        <button onclick="tandaiSemuaDibacaRN()" style="height:38px;padding:0 14px;border:1px solid #d0d5dd;border-radius:8px;background:#fff;color:#344054;font-size:13px;font-weight:500;cursor:pointer;transition:background .15s" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background='#fff'">Tandai semua dibaca</button>
    </div>

    {{-- Section header --}}
    <div style="margin-top:24px">
        <div style="font-size:14px;font-weight:600;color:#182230">Notifikasi Anda</div>
        <div style="font-size:12px;color:#667085;margin-top:3px">Hanya aktivitas yang terkait dengan akun Hanivia yang ditampilkan di sini.</div>
    </div>

    {{-- Notification list --}}
    <div style="display:flex;flex-direction:column;gap:10px;margin-top:16px" id="rnList">

        {{-- 1: Booking berhasil dibuat — unread --}}
        <div class="rn-card unread rn-item" data-read="false">
            <div class="rn-header">
                <div class="rn-title">Booking berhasil dibuat</div>
                <div class="rn-status-unread">Belum dibaca</div>
            </div>
            <div class="rn-text">Booking Kos Tipe B berhasil dibuat. Selesaikan pembayaran sebelum 29 September 2026, 10.20 WIB.</div>
            <div class="rn-meta">Booking · 28 September 2026 · 10.20 WIB</div>
            <div class="rn-actions">
                <a href="{{ route('detail-booking', 'BK-20260928-001') }}" class="rn-btn-lihat">Lihat Booking</a>
                <button class="rn-btn-tandai" onclick="tandaiSatuDibacaRN(this)">Tandai dibaca</button>
            </div>
        </div>

        {{-- 2: Pengingat pembayaran — unread --}}
        <div class="rn-card unread rn-item" data-read="false">
            <div class="rn-header">
                <div class="rn-title">Pengingat pembayaran sewa</div>
                <div class="rn-status-unread">Belum dibaca</div>
            </div>
            <div class="rn-text">Tagihan Kos Tipe A periode 1–31 Oktober 2026 sebesar Rp1.200.000 jatuh tempo pada 1 Oktober 2026.</div>
            <div class="rn-meta">Pembayaran · 28 September 2026 · 09.00 WIB</div>
            <div class="rn-actions">
                <a href="{{ route('sewaan') }}" class="rn-btn-lihat">Lihat Tagihan</a>
                <button class="rn-btn-tandai" onclick="tandaiSatuDibacaRN(this)">Tandai dibaca</button>
            </div>
        </div>

        {{-- 3: Tagihan baru diterbitkan — unread --}}
        <div class="rn-card unread rn-item" data-read="false">
            <div class="rn-header">
                <div class="rn-title">Tagihan baru telah diterbitkan</div>
                <div class="rn-status-unread">Belum dibaca</div>
            </div>
            <div class="rn-text">Tagihan sewa Kos Tipe A untuk 1–31 Oktober 2026 sudah tersedia. Periksa rincian melalui Sewaan Saya.</div>
            <div class="rn-meta">Pembayaran · 25 September 2026 · 08.00 WIB</div>
            <div class="rn-actions">
                <a href="{{ route('sewaan') }}" class="rn-btn-lihat">Lihat Tagihan</a>
                <button class="rn-btn-tandai" onclick="tandaiSatuDibacaRN(this)">Tandai dibaca</button>
            </div>
        </div>

        {{-- 4: Penyewaan sudah aktif — read --}}
        <div class="rn-card rn-item" data-read="true">
            <div class="rn-header">
                <div class="rn-title">Penyewaan sudah aktif</div>
                <div class="rn-status-read">Sudah dibaca</div>
            </div>
            <div class="rn-text">Sewaan Kos Tipe A sudah aktif untuk periode 1–30 September 2026.</div>
            <div class="rn-meta">Penyewaan · 1 September 2026 · 11.00 WIB</div>
            <div class="rn-actions">
                <a href="{{ route('sewaan') }}" class="rn-btn-lihat">Lihat Sewaan</a>
            </div>
        </div>

        {{-- 5: Pembayaran berhasil — read --}}
        <div class="rn-card rn-item" data-read="true">
            <div class="rn-header">
                <div class="rn-title">Pembayaran berhasil</div>
                <div class="rn-status-read">Sudah dibaca</div>
            </div>
            <div class="rn-text">Pembayaran sewa Kos Tipe A periode 1–30 September 2026 sebesar Rp1.200.000 telah berhasil.</div>
            <div class="rn-meta">Pembayaran · 1 September 2026 · 10.32 WIB</div>
            <div class="rn-actions">
                <a href="{{ route('detail-pembayaran') }}" class="rn-btn-lihat">Lihat Pembayaran</a>
            </div>
        </div>

        {{-- 6: Waiting list tersedia — read --}}
        <div class="rn-card rn-item" data-read="true">
            <div class="rn-header">
                <div class="rn-title">Properti waiting list tersedia</div>
                <div class="rn-status-read">Sudah dibaca</div>
            </div>
            <div class="rn-text">Properti yang Anda tunggu sudah tersedia. Lihat informasi ketersediaan dan tindak lanjutnya.</div>
            <div class="rn-meta">Waiting List · 28 Agustus 2026 · 08.00 WIB</div>
            <div class="rn-actions">
                <a href="{{ route('properti') }}" class="rn-btn-lihat">Lihat Properti</a>
            </div>
        </div>

    </div>

    {{-- Empty state --}}
    <div id="rnEmpty" style="display:none;text-align:center;padding:48px 20px;color:#98a2b3">
        <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="#d0d5dd" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="margin:0 auto 12px;display:block"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
        <div style="font-size:14px;font-weight:500;color:#344054">Tidak ada notifikasi</div>
        <div style="font-size:12px;margin-top:4px">Semua notifikasi sudah dibaca.</div>
    </div>

</section>
@endsection

@push('scripts')
<script>
function filterRN(type, btn) {
    document.querySelectorAll('.filter-tab').forEach(t => t.classList.remove('active'));
    btn.classList.add('active');
    var items = document.querySelectorAll('.rn-item');
    var visible = 0;
    items.forEach(function(item) {
        var show = type === 'semua' || item.dataset.read === 'false';
        item.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    document.getElementById('rnEmpty').style.display = visible === 0 ? 'block' : 'none';
}

function tandaiSatuDibacaRN(btn) {
    var card = btn.closest('.rn-item');
    card.classList.remove('unread');
    card.dataset.read = 'true';
    var statusEl = card.querySelector('.rn-status-unread');
    if (statusEl) {
        statusEl.className = 'rn-status-read';
        statusEl.textContent = 'Sudah dibaca';
    }
    btn.remove();
    syncBadge();
}

function tandaiSemuaDibacaRN() {
    document.querySelectorAll('.rn-item').forEach(function(card) {
        card.classList.remove('unread');
        card.dataset.read = 'true';
        var statusEl = card.querySelector('.rn-status-unread');
        if (statusEl) { statusEl.className = 'rn-status-read'; statusEl.textContent = 'Sudah dibaca'; }
        var tandaiBtn = card.querySelector('.rn-btn-tandai');
        if (tandaiBtn) tandaiBtn.remove();
    });
    syncBadge();
}

function syncBadge() {
    var count = document.querySelectorAll('.rn-item[data-read="false"]').length;
    var badge = document.getElementById('notifBadge');
    if (badge) { badge.textContent = count; badge.style.display = count > 0 ? 'flex' : 'none'; }
    var countEl = document.getElementById('notifDdCount');
    if (countEl) countEl.textContent = count + ' notifikasi belum dibaca';
}
</script>
@endpush
