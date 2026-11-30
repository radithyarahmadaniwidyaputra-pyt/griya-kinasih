@extends('layouts.app')
@section('title', 'Kontak - Griya Kinasih')

@section('page-header')
    <h1>Hubungi Griya Kinasih</h1>
    <p>Temukan informasi kontak dan lokasi pengelola.</p>
@endsection

@section('content')
<section data-page="kontak" style="max-width:1220px;margin:0 auto;padding:30px 20px 60px;min-height:583px">
    <div class="contact-box">
        <div class="contact-left" style="padding-top:1px">
            <div style="font-size:14px;line-height:22px;color:#182230;font-weight:600">Kontak Kami</div>
            <div class="detail-row"><span>Pengelola</span><strong id="gk-k-name" style="text-align:right">Memuat...</strong></div>
            <div class="detail-row"><span>Alamat</span><strong id="gk-k-addr" style="text-align:right">Memuat...</strong></div>
            <div class="detail-row"><span>WhatsApp</span><strong id="gk-k-phone">-</strong></div>
            <div class="detail-row"><span>Email</span><strong id="gk-k-email" style="overflow-wrap:anywhere;text-align:right">-</strong></div>
            <a id="gk-k-wa-btn" href="#" target="_blank" rel="noopener" class="btn-primary btn-lg" style="margin-top:25px;gap:11px;text-decoration:none;display:inline-flex;align-items:center">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"></path></svg>
                Hubungi via WhatsApp
            </a>
        </div>
        <div class="contact-map" id="gk-k-map" style="padding:24px;text-align:center">
            <span style="font-size:16px;font-weight:600;color:#2f7d55">Memuat peta lokasi...</span>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('[data-page="kontak"]', async function () {
        var d = await GK.getContactSettings();
        document.getElementById('gk-k-name').textContent = d.contact_name || 'Pengelola Griya Kinasih';
        document.getElementById('gk-k-addr').textContent = d.contact_address || '-';
        document.getElementById('gk-k-phone').textContent = d.contact_phone || '-';
        document.getElementById('gk-k-email').textContent = d.contact_email || '-';

        var waBtn = document.getElementById('gk-k-wa-btn');
        if (d.contact_phone) {
            var digits = String(d.contact_phone).replace(/[^0-9]/g, '');
            if (digits.startsWith('0')) digits = '62' + digits.slice(1);
            waBtn.href = 'https://wa.me/' + digits + '?text=' + encodeURIComponent('Halo Pengelola Griya Kinasih, saya ingin menanyakan informasi ketersediaan properti.');
        }

        var mapEl = document.getElementById('gk-k-map');
        if (d.maps_url) {
            mapEl.innerHTML = '<div><div style="font-size:16px;font-weight:600;color:#1f653e;margin-bottom:8px">' + GK.esc(d.contact_name || 'Griya Kinasih') + '</div><p style="font-size:13px;color:#475467;margin-bottom:16px;max-width:360px">' + GK.esc(d.contact_address || '') + '</p><a href="' + GK.esc(d.maps_url) + '" target="_blank" rel="noopener" class="btn-primary" style="text-decoration:none;height:40px;padding:0 18px">Buka Lokasi di Google Maps</a></div>';
        } else {
            mapEl.innerHTML = '<span style="font-size:14px;color:#475467">Link peta belum diatur oleh admin.</span>';
        }
    });
})();
</script>
@endpush
