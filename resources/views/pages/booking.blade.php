@extends('layouts.app')
@section('title', 'Booking - Griya Kinasih')

@php
    $properties = [
        'kos-tipe-a' => ['name' => 'Kos Tipe A', 'type' => 'kos', 'price' => 'Rp1.200.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true],
        'kos-tipe-b' => ['name' => 'Kos Tipe B', 'type' => 'kos', 'price' => 'Rp1.500.000 / bulan', 'accent' => '#1f653e', 'accentLight' => '#e8f8f0', 'locLabel' => 'Kos · Brebes', 'isKos' => true],
        'ruko-a' => ['name' => 'Ruko A', 'type' => 'ruko', 'price' => 'Rp35.000.000 / tahun', 'accent' => '#b64426', 'accentLight' => '#fdeee8', 'locLabel' => 'Ruko · Brebes', 'isKos' => false],
    ];
    $p = $properties[$slug] ?? $properties['kos-tipe-a'];
    $accent = $p['accent'];
    $accentLight = $p['accentLight'];
@endphp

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
<section class="{{ $p['isKos'] ? '' : 'ruko-page' }}" style="max-width:1220px;margin:0 auto;padding:30px 20px 64px">
    {{-- Steps --}}
    <div class="booking-steps">
        <div class="step-item">
            <span class="step-circle" style="background:{{ $accentLight }};color:{{ $accent }}">1</span>
            <span class="step-label" style="color:{{ $accent }};font-weight:700">Booking</span>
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
                            <div class="cal-trigger" onclick="toggleCal()" role="button" aria-haspopup="true">
                                <span class="cal-icon-left">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect width="18" height="18" x="3" y="4" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                                </span>
                                <span id="calDisplay">29 September 2026</span>
                                <span class="cal-chevron">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                </span>
                            </div>
                            <div class="cal-dropdown" id="calDropdown">
                                <div class="cal-nav-row">
                                    <button class="cal-nav-btn" id="calPrevBtn" onclick="prevCalMonth()" type="button">
                                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                                    </button>
                                    <span class="cal-month-label" id="calMonthLabel"></span>
                                    <button class="cal-nav-btn" id="calNextBtn" onclick="nextCalMonth()" type="button">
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
                    <div style="flex:0 1 180px;display:flex;flex-direction:column;gap:8px;font-size:13px;color:#182230">
                        Durasi sewa
                        <div class="custom-select-wrap">
                            <div class="custom-select-trigger">
                                <span class="custom-select-text">{{ $p['isKos'] ? '1 Bulan' : '1 Tahun' }}</span>
                                <span class="select-chevron">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"></path></svg>
                                </span>
                            </div>
                            <div class="custom-select-menu">
                                @if($p['isKos'])
                                <button type="button" class="selected">1 Bulan</button>
                                <button type="button">3 Bulan</button>
                                <button type="button">6 Bulan</button>
                                <button type="button">12 Bulan</button>
                                @else
                                <button type="button" class="selected">1 Tahun</button>
                                <button type="button">2 Tahun</button>
                                <button type="button">3 Tahun</button>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="info-box {{ $p['isKos'] ? 'info-box-green' : 'info-box-red' }}" style="margin-top:18px">
                    <h4>Batas tanggal mulai sewa</h4>
                    <p>Tanggal mulai maksimal 7 hari setelah tanggal booking. Booking 28 September 2026 → mulai maksimal 5 Oktober 2026.</p>
                </div>

                <div style="font-size:14px;line-height:22px;font-weight:600;color:#182230;margin-top:18px">Data Penyewa</div>
                <div style="display:flex;gap:18px;flex-wrap:wrap;margin-top:12px">
                    <label style="flex:1 1 220px;display:flex;flex-direction:column;gap:8px;font-size:13px;color:#182230">Nama penyewa<input class="form-input" value="Hanivia"></label>
                    <label style="flex:1 1 220px;display:flex;flex-direction:column;gap:8px;font-size:13px;color:#182230">Nomor telepon<input class="form-input" value="08xxxxxxxxxx"></label>
                </div>
                <div style="font-size:11px;line-height:16px;color:#475467;margin-top:20px">Nama dan nomor telepon diisi dari profil akun Anda.</div>
            </div>

            <div class="info-box {{ $p['isKos'] ? 'info-box-green' : 'info-box-red' }}">
                <h4>Ketentuan Booking</h4>
                <p>Booking berlaku selama 24 jam. Selesaikan pembayaran sebelum batas waktu berakhir.</p>
            </div>

            <div style="display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-top:4px">
                <div>
                    <div style="font-size:11px;line-height:16px;color:#475467">Total estimasi pembayaran</div>
                    <div class="{{ $p['isKos'] ? 'text-kos' : 'text-ruko' }}" style="font-size:22px;line-height:32px;font-weight:700;margin-top:4px">{{ $p['price'] }}</div>
                </div>
                <a href="{{ route('konfirmasi', $slug) }}" class="btn-primary btn-lg {{ $p['isKos'] ? 'bg-kos' : 'bg-ruko' }}" style="text-decoration:none;width:230px;max-width:100%;justify-content:center">Lanjutkan</a>
            </div>
        </div>

        {{-- Right Sidebar --}}
        <div style="flex:1 1 320px;min-width:0;display:flex;flex-direction:column;gap:15px">
            @include('partials.booking-sidebar', ['p' => $p])
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
// --- Calendar ---
var CAL_MONTHS = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
var calMin = new Date(2026, 8, 29); // Sep 29
var calMax = new Date(2026, 9, 5);  // Oct 5
var calSel = new Date(2026, 8, 29);
var calYear = 2026, calMonth = 8;

function renderCal() {
    var label = document.getElementById('calMonthLabel');
    if (label) label.textContent = CAL_MONTHS[calMonth] + ' ' + calYear;

    var grid = document.getElementById('calGrid');
    if (!grid) return;
    grid.innerHTML = '';

    var firstDay = new Date(calYear, calMonth, 1).getDay(); // 0=Sun
    var daysInMonth = new Date(calYear, calMonth + 1, 0).getDate();

    for (var i = 0; i < firstDay; i++) {
        var empty = document.createElement('span');
        empty.className = 'cal-day cal-day-empty';
        grid.appendChild(empty);
    }
    for (var d = 1; d <= daysInMonth; d++) {
        var date = new Date(calYear, calMonth, d);
        var btn = document.createElement('button');
        btn.type = 'button';
        btn.textContent = d;
        btn.className = 'cal-day';

        var inRange = date >= calMin && date <= calMax;
        if (inRange) {
            (function(y, m, day) {
                btn.addEventListener('click', function() { selectCalDay(y, m, day); });
            })(calYear, calMonth, d);
            if (calSel && date.getFullYear() === calSel.getFullYear() && date.getMonth() === calSel.getMonth() && date.getDate() === calSel.getDate()) {
                btn.classList.add('selected');
            }
        } else {
            btn.disabled = true;
        }
        grid.appendChild(btn);
    }

    var prevBtn = document.getElementById('calPrevBtn');
    var nextBtn = document.getElementById('calNextBtn');
    if (prevBtn) prevBtn.disabled = (calYear === 2026 && calMonth === 8);
    if (nextBtn) nextBtn.disabled = (calYear === 2026 && calMonth === 9);
}

function selectCalDay(year, month, day) {
    calSel = new Date(year, month, day);
    var display = document.getElementById('calDisplay');
    if (display) display.textContent = day + ' ' + CAL_MONTHS[month] + ' ' + year;
    document.getElementById('calWrap').classList.remove('open');
    renderCal();
}

function prevCalMonth() {
    if (calYear === 2026 && calMonth <= 8) return;
    calMonth--; if (calMonth < 0) { calMonth = 11; calYear--; }
    renderCal();
}

function nextCalMonth() {
    if (calYear === 2026 && calMonth >= 9) return;
    calMonth++; if (calMonth > 11) { calMonth = 0; calYear++; }
    renderCal();
}

function toggleCal() {
    document.getElementById('calWrap').classList.toggle('open');
}

document.addEventListener('click', function(e) {
    var wrap = document.getElementById('calWrap');
    if (wrap && !wrap.contains(e.target)) wrap.classList.remove('open');
});

renderCal();

// --- Durasi select ---
document.querySelectorAll('.custom-select-trigger').forEach(function(trigger) {
    trigger.addEventListener('click', function(e) {
        e.stopPropagation();
        var wrap = trigger.closest('.custom-select-wrap');
        document.querySelectorAll('.custom-select-wrap.open').forEach(function(w) { if (w !== wrap) w.classList.remove('open'); });
        wrap.classList.toggle('open');
    });
});
document.querySelectorAll('.custom-select-menu button').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var wrap = btn.closest('.custom-select-wrap');
        wrap.querySelector('.custom-select-text').textContent = btn.textContent;
        wrap.querySelectorAll('button').forEach(function(b) { b.classList.remove('selected'); });
        btn.classList.add('selected');
        wrap.classList.remove('open');
    });
});
document.addEventListener('click', function() {
    document.querySelectorAll('.custom-select-wrap.open').forEach(function(w) { w.classList.remove('open'); });
});
</script>
@endpush
