@extends('layouts.app')
@section('title', 'Konfirmasi Booking - Griya Kinasih')

@push('styles')
<meta name="turbo-cache-control" content="no-cache">
@endpush

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <a href="{{ route('properti.detail', $slug) }}">Detail</a><span>/</span>
        <span>Konfirmasi</span>
    </div>
    <h1>Konfirmasi Booking</h1>
    <p>Periksa kembali detail booking Anda.</p>
@endsection

@section('content')
<section id="gk-page-konfirmasi" data-property-id="{{ $propertyId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    <div class="booking-steps">
        <div class="step-item"><span class="step-circle" id="gk-kf-s1-c" style="background:#e8f8f0;color:#1f653e">✓</span><span class="step-label" id="gk-kf-s1-l" style="color:#1f653e;font-weight:600">Booking</span></div>
        <div class="step-item"><span class="step-circle" id="gk-kf-s2-c" style="background:#1f653e;color:#fff">2</span><span class="step-label" id="gk-kf-s2-l" style="color:#1f653e;font-weight:700">Konfirmasi</span></div>
        <div class="step-item"><span class="step-circle inactive">3</span><span class="step-label" style="color:#667085">Pembayaran</span></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start;margin-top:32px">
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Detail Booking</div>
                <div style="margin-top:12px">
                    <div class="detail-row"><span>Tanggal mulai sewa</span><strong id="gk-kf-start">-</strong></div>
                    <div class="detail-row"><span>Durasi kontrak</span><strong id="gk-kf-dur">-</strong></div>
                    <div class="detail-row"><span>Harga sewa per periode</span><strong id="gk-kf-price">-</strong></div>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;min-height:48px;border-bottom:1px solid #eceef2;font-size:12px">
                        <span style="color:#475467">Tagihan pertama (dibayar sekarang)</span>
                        <strong id="gk-kf-first" class="text-kos" style="font-size:18px;font-weight:700">-</strong>
                    </div>
                    <div class="detail-row"><span>Nama penyewa</span><strong id="gk-kf-name">-</strong></div>
                    <div class="detail-row" style="border-bottom:none"><span>Nomor telepon</span><strong id="gk-kf-phone">-</strong></div>
                </div>
            </div>
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Persetujuan Booking</div>
                <label style="display:flex;align-items:center;gap:10px;margin-top:14px;font-size:13px;color:#182230;cursor:pointer" id="agree-label">
                    <span id="agree-check" style="width:20px;height:20px;flex:none;border-radius:4px;background:#d0d5dd;display:flex;align-items:center;justify-content:center;cursor:pointer">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"></path></svg>
                    </span>
                    <span>Saya menyetujui detail booking dan ketentuan sewa Griya Kinasih.</span>
                </label>
                <div id="gk-agree-error" role="alert" style="display:none;margin-top:10px;font-size:12px;color:#b42318;font-weight:500"></div>
                <div style="font-size:11px;line-height:19px;color:#475467;margin-top:14px">Setelah dikonfirmasi, booking dibuat dengan status Menunggu Pembayaran. Sewaan belum aktif sampai tanggal mulai sewa dan pembayaran telah lunas.</div>
                <button type="button" id="confirm-btn" class="btn-primary btn-lg btn-full" style="justify-content:center;margin-top:16px;background:#d0d5dd;color:#667085">Konfirmasi Booking</button>
            </div>
        </div>
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => ['name' => '-', 'locLabel' => '-', 'price' => '-', 'isKos' => true]])
            <div class="info-box info-box-green" id="gk-kf-terms">
                <h4>Ketentuan Booking</h4>
                <p>Booking berlaku selama 24 jam. Selesaikan pembayaran sebelum batas waktu berakhir.</p>
            </div>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-konfirmasi', async function (page) {
        var propId = page.dataset.propertyId;
        if (!GK.getToken()) {
            window.location.href = '/login';
            return;
        }
        var draft = GK.getDraft();
        if (!draft || draft.property_id !== propId || !draft.property) {
            window.location.replace('/booking/' + encodeURIComponent(propId));
            return;
        }

        var livePropRes = await GK.api('/properties/' + encodeURIComponent(propId), { clearOn401: false });
        if (livePropRes.ok && livePropRes.data) {
            var liveProp = livePropRes.data;
            var liveAvail = liveProp.available_units !== undefined ? Number(liveProp.available_units) : Math.max(0, Number(liveProp.unit || 0) - Number(liveProp.occupied_unit || 0));
            if (liveProp.status !== 'tersedia' || liveAvail <= 0) {
                window.sessionStorage.removeItem('gk_booking_draft');
                GK.toast('Properti ini sudah penuh atau tidak lagi tersedia.', 'error');
                window.location.replace('/properti/' + encodeURIComponent(liveProp.id));
                return;
            }
            draft.property = liveProp;
        }

        var p = draft.property;
        var isKos = p.type === 'kos';
        var isAnnual = p.duration === 'tahunan';
        var accent = isKos ? '#1f653e' : '#b64426';
        var accentLight = isKos ? '#e8f8f0' : '#fdeee8';

        if (!isKos) page.classList.add('ruko-page');
        document.getElementById('gk-kf-s1-c').style.background = accentLight;
        document.getElementById('gk-kf-s1-c').style.color = accent;
        document.getElementById('gk-kf-s1-l').style.color = accent;
        document.getElementById('gk-kf-s2-c').style.background = accent;
        document.getElementById('gk-kf-s2-l').style.color = accent;
        document.getElementById('gk-kf-terms').className = 'info-box ' + (isKos ? 'info-box-green' : 'info-box-red');

        var perPeriod = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
        document.getElementById('gk-kf-start').textContent = draft.start_date_label || GK.date(draft.start_date);
        document.getElementById('gk-kf-dur').textContent = draft.duration_label;
        document.getElementById('gk-kf-price').textContent = perPeriod;
        var firstEl = document.getElementById('gk-kf-first');
        firstEl.textContent = GK.rupiah(p.price);
        firstEl.className = isKos ? 'text-kos' : 'text-ruko';
        document.getElementById('gk-kf-name').textContent = draft.tenant_name || '-';
        document.getElementById('gk-kf-phone').textContent = draft.tenant_phone || '-';

        // Sidebar
        document.getElementById('gk-bs-name').textContent = p.name;
        document.getElementById('gk-bs-loc').textContent = (isKos ? 'Kos' : 'Ruko') + ' · ' + (p.address || 'Griya Kinasih');
        document.getElementById('gk-bs-price').textContent = perPeriod;
        document.getElementById('gk-bs-price').className = isKos ? 'text-kos' : 'text-ruko';
        document.getElementById('gk-bs-unit-price').textContent = perPeriod;
        document.getElementById('gk-bs-dur').textContent = draft.duration_label;
        document.getElementById('gk-bs-first-bill').textContent = GK.rupiah(p.price);
        document.getElementById('gk-bs-total').textContent = GK.rupiah(Number(p.price) * Number(draft.duration_count || 1));
        document.getElementById('gk-bs-total').className = isKos ? 'text-kos' : 'text-ruko';
        if (p.images && p.images.length) {
            var iu = p.images[0].image_url || GK.storageUrl(p.images[0].image_path);
            var bsImg = document.getElementById('gk-bs-img');
            bsImg.style.backgroundImage = 'url("' + GK.esc(iu) + '")';
            bsImg.style.backgroundSize = 'cover';
            bsImg.style.backgroundPosition = 'center';
        }

        var agreed = false;
        var check = document.getElementById('agree-check');
        var agreeErr = document.getElementById('gk-agree-error');
        var btn = document.getElementById('confirm-btn');
        document.getElementById('agree-label').addEventListener('click', function () {
            agreed = !agreed;
            check.style.background = agreed ? accent : '#d0d5dd';
            btn.style.background = agreed ? accent : '#d0d5dd';
            btn.style.color = agreed ? '#fff' : '#667085';
            if (agreed && agreeErr) {
                agreeErr.style.display = 'none';
                agreeErr.textContent = '';
            }
        });

        btn.addEventListener('click', async function () {
            if (!agreed) {
                var msg = 'Anda harus menyetujui ketentuan sewa terlebih dahulu.';
                if (agreeErr) {
                    agreeErr.textContent = msg;
                    agreeErr.style.display = 'block';
                }
                GK.toast(msg, 'error');
                return;
            }
            btn.disabled = true;
            btn.textContent = 'Membuat Booking...';
            var res = await GK.api('/rentals', {
                method: 'POST',
                body: {
                    property_id: draft.property_id,
                    start_date: draft.start_date,
                    duration_count: Number(draft.duration_count || 1),
                    agreed: true
                }
            });
            if (!res.ok || !res.data) {
                btn.disabled = false;
                btn.textContent = 'Konfirmasi Booking';
                GK.toast(GK.firstError(res), 'error');
                return;
            }
            window.sessionStorage.removeItem('gk_booking_draft');
            GK.toast('Booking berhasil dibuat!', 'success');
            window.location.replace('/booking/' + encodeURIComponent(res.data.id) + '/pembayaran');
        });
    });
})();
</script>
@endpush
