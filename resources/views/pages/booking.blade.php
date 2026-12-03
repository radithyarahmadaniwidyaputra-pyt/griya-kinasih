@extends('layouts.app')
@section('title', 'Booking - Griya Kinasih')

@push('styles')
<meta name="turbo-cache-control" content="no-cache">
@endpush

@section('page-header')
    <div class="breadcrumb">
        <a href="{{ route('properti') }}">Properti</a><span>/</span>
        <a href="{{ route('properti.detail', $slug) }}">Detail</a><span>/</span>
        <span>Booking</span>
    </div>
    <h1>Booking Properti</h1>
    <p>Lengkapi detail sewa untuk melanjutkan.</p>
@endsection

@section('content')
<section id="gk-page-booking" data-property-id="{{ $propertyId ?? $slug }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    {{-- Steps --}}
    <div class="booking-steps">
        <div class="step-item">
            <span class="step-circle" id="gk-bk-step1-c" style="background:#e8f8f0;color:#1f653e">1</span>
            <span class="step-label" id="gk-bk-step1-l" style="color:#1f653e;font-weight:700">Booking</span>
        </div>
        <div class="step-item"><span class="step-circle inactive">2</span><span class="step-label" style="color:#667085">Konfirmasi</span></div>
        <div class="step-item"><span class="step-circle inactive">3</span><span class="step-label" style="color:#667085">Pembayaran</span></div>
    </div>

    <div style="display:flex;flex-wrap:wrap;gap:26px;align-items:flex-start;margin-top:32px">
        {{-- Left --}}
        <div style="flex:1 1 560px;min-width:0;display:flex;flex-direction:column;gap:21px">
            <div class="detail-card" style="padding:22px 21px">
                <div style="font-size:16px;line-height:24px;font-weight:600;color:#182230">Form Booking</div>
                <div style="font-size:13px;line-height:20px;color:#475467;margin-top:12px">Lengkapi detail sewa sebelum melanjutkan ke konfirmasi booking.</div>

                <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:16px">
                    {{-- Calendar Date Picker --}}
                    <div style="flex:1 1 220px;display:flex;flex-direction:column;gap:8px;font-size:13px;color:#182230">
                        Tanggal mulai sewa
                        <div class="cal-wrap" id="calWrap">
                            <div class="cal-trigger" id="calTrigger" role="button" aria-haspopup="true">
                                <span class="cal-icon-left">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                </span>
                                <span id="calDisplay">-</span>
                                <span class="cal-chevron">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                </span>
                            </div>
                            <div class="cal-dropdown" id="calDropdown">
                                <div class="cal-nav-row">
                                    <button class="cal-nav-btn" id="calPrevBtn" type="button">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                                    </button>
                                    <span class="cal-month-label" id="calMonthLabel"></span>
                                    <button class="cal-nav-btn" id="calNextBtn" type="button">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                                    </button>
                                </div>
                                <div class="cal-dow-row">
                                    <span>Min</span><span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
                                </div>
                                <div class="cal-grid" id="calGrid"></div>
                            </div>
                        </div>
                    </div>

                    {{-- Durasi sewa --}}
                    <div style="flex:0 1 200px;display:flex;flex-direction:column;gap:8px;font-size:13px;color:#182230">
                        Durasi sewa
                        <div class="custom-select-wrap" id="gk-bk-dur-wrap">
                            <div class="custom-select-trigger" id="gk-bk-dur-trigger">
                                <span class="custom-select-text" id="gk-bk-dur-text">1 Bulan</span>
                                <span class="select-chevron">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
                                </span>
                            </div>
                            <div class="custom-select-menu" id="gk-bk-dur-menu"></div>
                        </div>
                    </div>
                </div>

                <div class="info-box info-box-green" id="gk-bk-date-info" style="margin-top:18px">
                    <h4>Batas tanggal mulai sewa</h4>
                    <p id="gk-bk-date-info-text">Tanggal mulai maksimal 7 hari setelah tanggal booking.</p>
                </div>

                <div style="font-size:14px;line-height:22px;font-weight:600;color:#182230;margin-top:18px">Data Penyewa</div>
                <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:12px">
                    <label style="flex:1 1 220px;display:flex;flex-direction:column;gap:8px;font-size:13px;color:#182230">Nama penyewa<input id="gk-bk-user-name" class="form-input" readonly style="background:#f9fafb"></label>
                    <label style="flex:1 1 220px;display:flex;flex-direction:column;gap:8px;font-size:13px;color:#182230">Nomor telepon (WhatsApp)<input id="gk-bk-user-phone" class="form-input" readonly style="background:#f9fafb" placeholder="Terverifikasi via WhatsApp"></label>
                </div>
                <div style="font-size:11px;line-height:16px;color:#475467;margin-top:14px">
                    Nama dan nomor WhatsApp diambil dari akun terverifikasi Anda.
                    <a id="gk-bk-change-wa" href="{{ route('whatsapp.verify', ['change' => 1]) }}" style="color:#1f653e;font-weight:600;text-decoration:none">Ubah nomor via WhatsApp</a>
                </div>
            </div>

            <div class="info-box info-box-green" id="gk-bk-terms-box">
                <h4>Ketentuan Booking</h4>
                <p>Booking berlaku selama 24 jam. Selesaikan pembayaran tagihan pertama sebelum batas waktu berakhir.</p>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-top:4px">
                <div>
                    <div style="font-size:11px;line-height:16px;color:#475467">Tagihan pertama yang dibayar</div>
                    <div id="gk-bk-bottom-price" class="text-kos" style="font-size:22px;line-height:32px;font-weight:700;margin-top:4px">-</div>
                </div>
                <button type="button" id="gk-bk-next-btn" class="btn-primary btn-lg bg-kos" style="width:230px;max-width:100%;justify-content:center">Lanjutkan</button>
            </div>
        </div>

        {{-- Right Sidebar --}}
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => ['name' => 'Memuat...', 'locLabel' => '-', 'price' => '-', 'isKos' => true]])
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    GK.onPage('#gk-page-booking', async function (page) {
        var propId = page.dataset.propertyId;
        if (!GK.getToken()) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }

        var [propRes, profRes] = await Promise.all([
            GK.api('/properties/' + encodeURIComponent(propId), { clearOn401: false }),
            GK.api('/profile')
        ]);

        if (!profRes.ok) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }
        if (!propRes.ok || !propRes.data) {
            GK.toast('Properti tidak ditemukan.', 'error');
            window.location.href = '/properti';
            return;
        }

        var p = propRes.data;
        var u = profRes.data;

        var availUnits = p.available_units !== undefined ? Number(p.available_units) : Math.max(0, Number(p.unit || 0) - Number(p.occupied_unit || 0));
        if (p.status !== 'tersedia' || availUnits <= 0) {
            GK.toast('Properti ini sudah penuh atau belum tersedia untuk dibooking.', 'error');
            window.location.replace('/properti/' + encodeURIComponent(p.id));
            return;
        }

        if (!window._gkBkPageshowBound) {
            window._gkBkPageshowBound = true;
            window.addEventListener('pageshow', function (ev) {
                if (ev.persisted && document.getElementById('gk-page-booking')) {
                    window.location.reload();
                }
            });
        }

        if (u.role !== 'admin' && !u.is_whatsapp_verified) {
            GK.toast('Silakan verifikasi nomor WhatsApp terlebih dahulu sebelum melakukan booking.', 'info');
            window.location.href = '/verifikasi-whatsapp?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }

        var changeWaEl = document.getElementById('gk-bk-change-wa');
        if (changeWaEl) {
            changeWaEl.href = '/verifikasi-whatsapp?change=1&redirect=' + encodeURIComponent(window.location.pathname);
        }
        var isKos = p.type === 'kos';
        var isAnnual = p.duration === 'tahunan';
        var accent = isKos ? '#1f653e' : '#b64426';
        var accentLight = isKos ? '#e8f8f0' : '#fdeee8';

        if (!isKos) page.classList.add('ruko-page');
        document.getElementById('gk-bk-step1-c').style.background = accentLight;
        document.getElementById('gk-bk-step1-c').style.color = accent;
        document.getElementById('gk-bk-step1-l').style.color = accent;
        document.getElementById('gk-bk-date-info').className = 'info-box ' + (isKos ? 'info-box-green' : 'info-box-red');
        document.getElementById('gk-bk-terms-box').className = 'info-box ' + (isKos ? 'info-box-green' : 'info-box-red');

        var nextBtn = document.getElementById('gk-bk-next-btn');
        nextBtn.className = 'btn-primary btn-lg ' + (isKos ? 'bg-kos' : 'bg-ruko');
        var bottomPrice = document.getElementById('gk-bk-bottom-price');
        bottomPrice.className = isKos ? 'text-kos' : 'text-ruko';

        // Populate sidebar
        document.getElementById('gk-bs-name').textContent = p.name;
        document.getElementById('gk-bs-loc').textContent = (isKos ? 'Kos' : 'Ruko') + ' · ' + (p.address || 'Griya Kinasih');
        var perPeriod = GK.rupiah(p.price) + (isAnnual ? ' / tahun' : ' / bulan');
        var bsPrice = document.getElementById('gk-bs-price');
        bsPrice.textContent = perPeriod;
        bsPrice.className = isKos ? 'text-kos' : 'text-ruko';
        document.getElementById('gk-bs-unit-price').textContent = perPeriod;
        document.getElementById('gk-bs-first-bill').textContent = GK.rupiah(p.price);
        bottomPrice.textContent = GK.rupiah(p.price);

        var bsImg = document.getElementById('gk-bs-img');
        if (p.images && p.images.length) {
            var iu = p.images[0].image_url || GK.storageUrl(p.images[0].image_path);
            bsImg.style.backgroundImage = 'url("' + GK.esc(iu) + '")';
            bsImg.style.backgroundSize = 'cover';
            bsImg.style.backgroundPosition = 'center';
        }
        var bsFac = document.getElementById('gk-bs-fac');
        bsFac.innerHTML = (p.facilities || []).slice(0, 4).map(function (f) {
            return '<span>' + GK.esc(f.name) + '</span>';
        }).join('');

        // Populate user
        document.getElementById('gk-bk-user-name').value = u.name || '';
        document.getElementById('gk-bk-user-phone').value = u.phone_number || '';

        // Dynamic Calendar (today .. today+7)
        var MONTHS = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        var now = new Date();
        var calMin = new Date(now.getFullYear(), now.getMonth(), now.getDate());
        var calMax = new Date(calMin.getFullYear(), calMin.getMonth(), calMin.getDate() + 7);
        var calSel = new Date(calMin.getTime());
        var calYear = calMin.getFullYear();
        var calMonth = calMin.getMonth();

        function fmtYmd(d) {
            return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        function fmtDisplay(d) {
            return d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();
        }
        document.getElementById('gk-bk-date-info-text').textContent = 'Tanggal mulai maksimal 7 hari setelah booking (' + fmtDisplay(calMin) + ' s/d ' + fmtDisplay(calMax) + ').';
        document.getElementById('calDisplay').textContent = fmtDisplay(calSel);

        function renderCal() {
            document.getElementById('calMonthLabel').textContent = MONTHS[calMonth] + ' ' + calYear;
            var grid = document.getElementById('calGrid');
            grid.innerHTML = '';
            var firstDay = new Date(calYear, calMonth, 1).getDay();
            var daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();
            for (var i = 0; i < firstDay; i++) {
                var em = document.createElement('span');
                em.className = 'cal-day cal-day-empty';
                grid.appendChild(em);
            }
            for (var d = 1; d <= daysInMonth; d++) {
                (function (day) {
                    var dt = new Date(calYear, calMonth, day);
                    var btn = document.createElement('button');
                    btn.type = 'button';
                    btn.textContent = day;
                    btn.className = 'cal-day';
                    if (dt >= calMin && dt <= calMax) {
                        btn.addEventListener('click', function () {
                            calSel = new Date(calYear, calMonth, day);
                            document.getElementById('calDisplay').textContent = fmtDisplay(calSel);
                            document.getElementById('calWrap').classList.remove('open');
                            renderCal();
                        });
                        if (dt.getTime() === calSel.getTime()) btn.classList.add('selected');
                    } else {
                        btn.disabled = true;
                    }
                    grid.appendChild(btn);
                })(d);
            }
            document.getElementById('calPrevBtn').disabled = (calYear === calMin.getFullYear() && calMonth === calMin.getMonth());
            document.getElementById('calNextBtn').disabled = (calYear === calMax.getFullYear() && calMonth === calMax.getMonth());
        }

        document.getElementById('calTrigger').addEventListener('click', function (e) {
            e.stopPropagation();
            document.getElementById('calWrap').classList.toggle('open');
        });
        document.getElementById('calPrevBtn').addEventListener('click', function () {
            calMonth--; if (calMonth < 0) { calMonth = 11; calYear--; } renderCal();
        });
        document.getElementById('calNextBtn').addEventListener('click', function () {
            calMonth++; if (calMonth > 11) { calMonth = 0; calYear++; } renderCal();
        });
        renderCal();

        // Duration dropdown (Kos: 1-6 Bulan, Ruko: 1-5 Tahun - matches backend StoreRentalRequest)
        var selectedCount = 1;
        var durMenu = document.getElementById('gk-bk-dur-menu');
        var durWrap = document.getElementById('gk-bk-dur-wrap');
        var durText = document.getElementById('gk-bk-dur-text');
        var options = isAnnual ? [1, 2, 3, 4, 5] : [1, 2, 3, 4, 5, 6];
        var unitWord = isAnnual ? 'Tahun' : 'Bulan';

        function updateTotals() {
            var lbl = selectedCount + ' ' + unitWord;
            durText.textContent = lbl;
            document.getElementById('gk-bs-dur').textContent = lbl;
            var totalEl = document.getElementById('gk-bs-total');
            totalEl.textContent = GK.rupiah(Number(p.price) * selectedCount);
            totalEl.className = isKos ? 'text-kos' : 'text-ruko';
        }

        durMenu.innerHTML = options.map(function (n, idx) {
            return '<button type="button" data-count="' + n + '"' + (idx === 0 ? ' class="selected"' : '') + '>' + n + ' ' + unitWord + '</button>';
        }).join('');
        durMenu.querySelectorAll('button').forEach(function (b) {
            b.addEventListener('click', function () {
                selectedCount = Number(this.dataset.count);
                durMenu.querySelectorAll('button').forEach(function (x) { x.classList.remove('selected'); });
                this.classList.add('selected');
                durWrap.classList.remove('open');
                updateTotals();
            });
        });
        document.getElementById('gk-bk-dur-trigger').addEventListener('click', function (e) {
            e.stopPropagation();
            durWrap.classList.toggle('open');
        });
        updateTotals();

        nextBtn.addEventListener('click', async function () {
            var phone = document.getElementById('gk-bk-user-phone').value.trim();
            if (!phone) {
                GK.toast('Nomor WhatsApp Anda belum terverifikasi.', 'error');
                window.location.href = '/verifikasi-whatsapp?redirect=' + encodeURIComponent(window.location.pathname);
                return;
            }

            GK.setDraft({
                property_id: p.id,
                start_date: fmtYmd(calSel),
                start_date_label: fmtDisplay(calSel),
                duration_count: selectedCount,
                duration_label: selectedCount + ' ' + unitWord,
                tenant_name: u.name,
                tenant_phone: phone,
                property: p
            });
            window.location.href = '/booking/' + encodeURIComponent(p.id) + '/konfirmasi';
        });
    });

    if (!window._gkBookingOutsideInited) {
        window._gkBookingOutsideInited = true;
        document.addEventListener('click', function (e) {
            var cw = document.getElementById('calWrap');
            if (cw && !cw.contains(e.target)) cw.classList.remove('open');
            document.querySelectorAll('.custom-select-wrap.open').forEach(function (w) {
                if (!w.contains(e.target)) w.classList.remove('open');
            });
        });
    }
})();
</script>
@endpush
