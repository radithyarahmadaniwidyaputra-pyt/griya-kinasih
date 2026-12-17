@extends('layouts.app')
@section('title', 'Verifikasi Nomor WhatsApp - Griya Kinasih')

@section('content')
<section class="auth-section" data-page="verifikasi-whatsapp" data-redirect-to="{{ $redirectTo ?? '' }}" data-change-mode="{{ !empty($changeMode) ? '1' : '0' }}">
    <div class="auth-card">
        {{-- Loading State --}}
        <div id="gk-wa-loading" style="padding:36px 0">
            <p class="auth-subtitle" style="margin:0">Memeriksa status verifikasi WhatsApp...</p>
        </div>

        {{-- Step 1: Input Nama Lengkap & Nomor WhatsApp --}}
        <div id="gk-wa-step-input" style="display:none">
            <div class="auth-header">
                <img src="{{ asset('assets/icons/wa-brand.svg') }}" alt="Ikon WhatsApp" width="32" height="32" class="auth-icon">
                <h1 class="auth-title">Verifikasi Nomor WhatsApp</h1>
                <p class="auth-subtitle">Lengkapi nama lengkap dan nomor WhatsApp Anda untuk melanjutkan penggunaan layanan Griya Kinasih.</p>
            </div>

            <form id="gk-wa-form" class="auth-form" novalidate data-turbo="false">
                <div class="auth-field" id="gk-wa-name-field">
                    <label for="gk-wa-name" class="auth-label">Nama Lengkap</label>
                    <input
                        type="text"
                        id="gk-wa-name"
                        name="name"
                        class="auth-input"
                        placeholder="Masukkan nama lengkap Anda"
                        autocomplete="name"
                        maxlength="255"
                        aria-describedby="gk-wa-name-error"
                    >
                    <p id="gk-wa-name-error" class="auth-error" role="alert" style="display:none"></p>
                </div>

                <div class="auth-field">
                    <label for="gk-wa-phone" class="auth-label">Nomor WhatsApp</label>
                    <input
                        type="tel"
                        id="gk-wa-phone"
                        name="phone_number"
                        class="auth-input"
                        placeholder="Masukkan nomor WhatsApp aktif"
                        autocomplete="tel-national"
                        inputmode="tel"
                        aria-describedby="gk-wa-hint gk-wa-error"
                    >
                    <p id="gk-wa-hint" class="auth-hint">Contoh: 081234567890 · Nomor Indonesia (+62)</p>
                    <p id="gk-wa-error" class="auth-error" role="alert" style="display:none"></p>
                </div>

                <button type="submit" id="gk-wa-submit" class="auth-btn-primary">
                    <img src="{{ asset('assets/icons/wa-btn.svg') }}" alt="" aria-hidden="true" width="17" height="17">
                    <span>Verifikasi melalui WhatsApp</span>
                </button>
            </form>

            <p class="auth-helper">Gunakan nomor WhatsApp aktif milik Anda. Kirim pesan yang telah disiapkan ke bot untuk memverifikasi nomor. Membuka WhatsApp saja belum memverifikasi akun.</p>
        </div>

        {{-- Step 2: Menunggu Verifikasi WhatsApp --}}
        <div id="gk-wa-step-waiting" style="display:none">
            <div class="auth-header">
                <img src="{{ asset('assets/icons/wa-clock.svg') }}" alt="Menunggu verifikasi" width="24" height="24" class="auth-icon-sm">
                <h1 class="auth-title">Menunggu Verifikasi WhatsApp</h1>
                <p class="auth-subtitle">Silakan kirim pesan melalui WhatsApp untuk menyelesaikan proses verifikasi nomor telepon Anda.</p>
            </div>

            <p class="auth-phone-summary">Nama: <strong id="gk-wa-wait-name">-</strong><br>Nomor WhatsApp: <strong id="gk-wa-wait-phone">-</strong></p>

            <div class="auth-token-box">
                <div>
                    <div class="auth-hint">Kode Verifikasi OpenWA</div>
                    <div class="auth-token-code" id="gk-wa-token-code">-</div>
                </div>
                <button type="button" id="gk-wa-copy-msg-btn" class="auth-copy-btn">Salin Pesan</button>
            </div>

            <div class="auth-actions">
                <a id="gk-wa-open-link" href="#" target="_blank" rel="noopener noreferrer" class="auth-btn-primary">
                    <img src="{{ asset('assets/icons/wa-btn.svg') }}" alt="" aria-hidden="true" width="17" height="17">
                    <span>Buka WhatsApp</span>
                </a>
                <button type="button" id="gk-wa-check-btn" class="auth-btn-outline">Periksa Status Verifikasi</button>
            </div>

            <p class="auth-helper">Tekan Kirim di WhatsApp, lalu kembali ke halaman ini. Akun belum terverifikasi sebelum pesan divalidasi.</p>

            <div class="auth-status-footer">
                <p id="gk-wa-wait-status" role="status" aria-live="polite" style="margin:0">Belum ada pesan diterima.</p>
                <p id="gk-wa-openwa-note" class="auth-error" style="display:none;margin:0"></p>
                <button type="button" id="gk-wa-wait-change-btn" class="auth-link-btn">Ubah Nomor WhatsApp</button>
            </div>
        </div>

        {{-- Step 3: Verifikasi Berhasil --}}
        <div id="gk-wa-step-success" style="display:none">
            <div class="auth-header">
                <img src="{{ asset('assets/icons/wa-check.svg') }}" alt="Verifikasi berhasil" width="24" height="24" class="auth-icon-sm">
                <h1 class="auth-title">Verifikasi Berhasil!</h1>
                <p class="auth-subtitle">Nomor WhatsApp Anda berhasil diverifikasi. Sekarang Anda dapat menggunakan layanan Griya Kinasih.</p>
            </div>

            <p class="auth-phone-summary">Nama: <strong id="gk-wa-ok-name">-</strong><br>Nomor WhatsApp: <strong id="gk-wa-ok-phone">-</strong></p>

            <p id="gk-wa-redirect-note" class="auth-hint" style="margin:0 0 12px;text-align:center">Mengalihkan ke Beranda secara otomatis...</p>

            <div class="auth-actions">
                <a id="gk-wa-home-link" href="{{ route('beranda') }}" class="auth-btn-primary">
                    <img src="{{ asset('assets/icons/wa-btn.svg') }}" alt="" aria-hidden="true" width="17" height="17">
                    <span>Masuk ke Beranda</span>
                </a>
                <button type="button" id="gk-wa-success-change-btn" class="auth-link-btn" style="margin:0 auto">Ganti Nomor WhatsApp</button>
            </div>
        </div>

        {{-- Step 4: Verifikasi Gagal --}}
        <div id="gk-wa-step-failed" style="display:none">
            <div class="auth-header">
                <img src="{{ asset('assets/icons/wa-alert.svg') }}" alt="Verifikasi gagal" width="24" height="24" class="auth-icon-sm">
                <h1 class="auth-title">Verifikasi Gagal</h1>
                <p class="auth-subtitle">Nomor WhatsApp belum berhasil diverifikasi. Silakan periksa kembali nomor dan proses verifikasi Anda.</p>
            </div>

            <p class="auth-phone-summary">Nomor WhatsApp: <strong id="gk-wa-fail-phone">-</strong></p>

            <div class="auth-actions">
                <button type="button" id="gk-wa-retry-btn" class="auth-btn-primary">
                    <img src="{{ asset('assets/icons/wa-btn.svg') }}" alt="" aria-hidden="true" width="17" height="17">
                    <span>Buat Ulang Kode</span>
                </button>
                <button type="button" id="gk-wa-change-btn" class="auth-btn-outline">Ubah Nomor WhatsApp</button>
            </div>

            <p id="gk-wa-fail-reason" class="auth-helper">Nomor pengirim atau token tidak cocok. Periksa nomor dan kirim ulang pesan verifikasi.</p>
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    var pollTimer = null;
    var redirectTimer = null;

    function stopPolling() {
        if (pollTimer) {
            clearInterval(pollTimer);
            pollTimer = null;
        }
        if (redirectTimer) {
            clearTimeout(redirectTimer);
            redirectTimer = null;
        }
    }

    function normalizeClientPhone(raw) {
        var stripped = String(raw || '').trim().replace(/[\s\-\.\(\)]+/g, '');
        if (!stripped) return { ok: false, reason: 'empty', message: 'Nomor WhatsApp wajib diisi.' };
        var m = stripped.match(/^(?:\+?62|0)(8[0-9]{8,11})$/);
        if (!m) return { ok: false, reason: 'invalid', message: 'Format nomor tidak valid. Gunakan 08 diikuti 8-11 digit.' };
        return { ok: true, display: '0' + m[1] };
    }

    if (!window._gkWaCleanupBound) {
        window._gkWaCleanupBound = true;
        document.addEventListener('turbo:before-cache', function () {
            stopPolling();
            var pageEl = document.querySelector('[data-page="verifikasi-whatsapp"]');
            if (pageEl) {
                delete pageEl.dataset.gkInit;
            }
        });
    }

    if (window._gkWaPageRegistered) return;
    window._gkWaPageRegistered = true;

    GK.onPage('[data-page="verifikasi-whatsapp"]', async function (root) {
        stopPolling();

        if (!GK.getToken()) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
            return;
        }

        var redirectTo = root.dataset.redirectTo || '';
        var changeMode = root.dataset.changeMode === '1';

        var panels = {
            loading: document.getElementById('gk-wa-loading'),
            input: document.getElementById('gk-wa-step-input'),
            waiting: document.getElementById('gk-wa-step-waiting'),
            success: document.getElementById('gk-wa-step-success'),
            failed: document.getElementById('gk-wa-step-failed')
        };

        var nameInput = document.getElementById('gk-wa-name');
        var nameErrEl = document.getElementById('gk-wa-name-error');
        var phoneInput = document.getElementById('gk-wa-phone');
        var hintEl = document.getElementById('gk-wa-hint');
        var errEl = document.getElementById('gk-wa-error');
        var submitBtn = document.getElementById('gk-wa-submit');

        var waitNameEl = document.getElementById('gk-wa-wait-name');
        var waitPhoneEl = document.getElementById('gk-wa-wait-phone');
        var tokenCodeEl = document.getElementById('gk-wa-token-code');
        var openWaLink = document.getElementById('gk-wa-open-link');
        var copyMsgBtn = document.getElementById('gk-wa-copy-msg-btn');
        var checkBtn = document.getElementById('gk-wa-check-btn');
        var waitStatusEl = document.getElementById('gk-wa-wait-status');
        var openwaNoteEl = document.getElementById('gk-wa-openwa-note');
        var waitChangeBtn = document.getElementById('gk-wa-wait-change-btn');

        var okNameEl = document.getElementById('gk-wa-ok-name');
        var okPhoneEl = document.getElementById('gk-wa-ok-phone');
        var homeLink = document.getElementById('gk-wa-home-link');
        var successChangeBtn = document.getElementById('gk-wa-success-change-btn');

        var failPhoneEl = document.getElementById('gk-wa-fail-phone');
        var failReasonEl = document.getElementById('gk-wa-fail-reason');
        var retryBtn = document.getElementById('gk-wa-retry-btn');
        var changeBtn = document.getElementById('gk-wa-change-btn');

        var currentVerification = null;
        var lastName = '';
        var lastPhone = '';
        var isChecking = false;
        var sessionSeq = 0;

        function showPanel(name) {
            stopPolling();
            Object.keys(panels).forEach(function (k) {
                if (panels[k]) panels[k].style.display = (k === name) ? 'block' : 'none';
            });
            if (name === 'waiting') {
                pollTimer = setInterval(function () {
                    if (document.hidden) return;
                    runCheck(true);
                }, 8000);
            }
        }

        function setNameError(msg) {
            if (!nameInput || !nameErrEl) return;
            if (!msg) {
                nameInput.classList.remove('is-error');
                nameInput.removeAttribute('aria-invalid');
                nameErrEl.style.display = 'none';
                nameErrEl.textContent = '';
                return;
            }
            nameInput.classList.add('is-error');
            nameInput.setAttribute('aria-invalid', 'true');
            nameErrEl.textContent = msg;
            nameErrEl.style.display = 'block';
        }

        function setInputError(msg) {
            if (!msg) {
                phoneInput.classList.remove('is-error');
                phoneInput.removeAttribute('aria-invalid');
                errEl.style.display = 'none';
                errEl.textContent = '';
                hintEl.style.display = 'block';
                return;
            }
            phoneInput.classList.add('is-error');
            phoneInput.setAttribute('aria-invalid', 'true');
            hintEl.style.display = 'none';
            errEl.textContent = msg;
            errEl.style.display = 'block';
        }

        function renderWaiting(v, openwaStatus, statusMsg) {
            currentVerification = v;
            if (v.user && v.user.name) {
                lastName = v.user.name;
            }
            lastPhone = v.phone_number || lastPhone;
            if (waitNameEl) waitNameEl.textContent = lastName || '-';
            waitPhoneEl.textContent = v.phone_number || '-';
            tokenCodeEl.textContent = v.token || '-';
            openWaLink.href = v.wa_url || '#';
            waitStatusEl.textContent = statusMsg || 'Belum ada pesan diterima.';

            if (openwaStatus && openwaStatus.server_reachable === false) {
                openwaNoteEl.textContent = 'Server OpenWA saat ini belum terhubung di ' + (openwaStatus.error ? 'localhost:8080' : 'gateway') + '. Anda tetap dapat menyalin pesan atau mencoba kembali setelah OpenWA aktif.';
                openwaNoteEl.style.display = 'block';
            } else {
                openwaNoteEl.style.display = 'none';
            }

            showPanel('waiting');
        }

        function renderSuccess(user, phoneDisplay) {
            var displayName = (user && user.name) || lastName || '-';
            var displayPhone = (user && user.phone_number) || phoneDisplay || lastPhone || '-';
            if (okNameEl) okNameEl.textContent = displayName;
            okPhoneEl.textContent = displayPhone;
            var targetUrl = '/';
            if (redirectTo && redirectTo.indexOf('/login') !== 0 && redirectTo.indexOf('/verifikasi-whatsapp') !== 0) {
                targetUrl = redirectTo;
            }
            homeLink.href = targetUrl;
            showPanel('success');
            redirectTimer = setTimeout(function () {
                redirectTimer = null;
                window.location.href = targetUrl;
            }, 1400);
        }

        function renderFailed(v) {
            currentVerification = v;
            lastPhone = (v && v.phone_number) || lastPhone;
            failPhoneEl.textContent = lastPhone || '-';
            failReasonEl.textContent = (v && v.failure_reason) || 'Nomor pengirim atau token tidak cocok. Periksa nomor dan kirim ulang pesan verifikasi.';
            showPanel('failed');
        }

        async function startVerification(phoneValue, nameValue) {
            var rawName = typeof nameValue === 'string'
                ? nameValue
                : (nameInput ? nameInput.value : lastName);
            var cleanName = String(rawName || '').trim();
            if (cleanName.length < 2) {
                setNameError('Nama lengkap wajib diisi minimal 2 karakter.');
                showPanel('input');
                if (nameInput) nameInput.focus();
                return;
            }
            setNameError('');

            var check = normalizeClientPhone(phoneValue);
            if (!check.ok) {
                setInputError(check.message);
                showPanel('input');
                phoneInput.focus();
                return;
            }
            sessionSeq += 1;
            var mySeq = sessionSeq;
            stopPolling();
            currentVerification = null;
            setInputError('');
            submitBtn.disabled = true;
            retryBtn.disabled = true;

            var res = await GK.api('/whatsapp-verification/start', {
                method: 'POST',
                body: { name: cleanName, phone_number: check.display }
            });

            submitBtn.disabled = false;
            retryBtn.disabled = false;

            if (mySeq !== sessionSeq) {
                return;
            }

            if (!res.ok || !res.data) {
                if (res.errors && res.errors.name && res.errors.name[0]) {
                    setNameError(res.errors.name[0]);
                } else {
                    setInputError(GK.firstError(res));
                }
                showPanel('input');
                return;
            }

            lastName = (res.data.user && res.data.user.name) || cleanName;
            if (nameInput) nameInput.value = lastName;
            if (res.data.user) {
                await GK.setSession(GK.getToken(), res.data.user);
                GK.hydrateNavbar();
            }

            renderWaiting(res.data, res.data.openwa_status, 'Belum ada pesan diterima.');
        }

        async function runCheck(silent) {
            if (isChecking) return;
            var requestedId = currentVerification && currentVerification.verification_id
                ? currentVerification.verification_id
                : null;
            if (!requestedId) return;

            var mySeq = sessionSeq;
            isChecking = true;
            if (!silent) {
                checkBtn.disabled = true;
                checkBtn.textContent = 'Memeriksa...';
            }
            var payload = { verification_id: requestedId };
            var res;
            try {
                res = await GK.api('/whatsapp-verification/check', {
                    method: 'POST',
                    body: payload
                });
            } finally {
                isChecking = false;
                if (!silent) {
                    checkBtn.disabled = false;
                    checkBtn.textContent = 'Periksa Status Verifikasi';
                }
            }

            if (mySeq !== sessionSeq || !currentVerification || currentVerification.verification_id !== requestedId) {
                return;
            }

            if (!res || !res.ok || !res.data) {
                if (!silent && res) GK.toast(GK.firstError(res), 'error');
                return;
            }

            var d = res.data;
            if (d.status === 'verified') {
                if (d.user) {
                    await GK.setSession(GK.getToken(), d.user);
                    GK.hydrateNavbar();
                }
                GK.toast('Nomor WhatsApp berhasil diverifikasi!', 'success');
                renderSuccess(d.user, d.verification && d.verification.phone_number);
            } else if (d.status === 'failed') {
                renderFailed(d.verification || { phone_number: lastPhone, failure_reason: d.failure_reason });
            } else {
                waitStatusEl.textContent = d.hint_message || 'Belum ada pesan diterima.';
                if (d.openwa_reachable === false) {
                    openwaNoteEl.textContent = 'Server OpenWA belum dapat dijangkau untuk pengecekan otomatis.';
                    openwaNoteEl.style.display = 'block';
                }
            }
        }

        if (nameInput) {
            nameInput.addEventListener('input', function () {
                if (nameInput.classList.contains('is-error')) setNameError('');
            });
        }

        phoneInput.addEventListener('input', function () {
            if (phoneInput.classList.contains('is-error')) setInputError('');
        });

        document.getElementById('gk-wa-form').addEventListener('submit', function (e) {
            e.preventDefault();
            startVerification(phoneInput.value, nameInput ? nameInput.value : lastName);
        });

        copyMsgBtn.addEventListener('click', async function () {
            var text = (currentVerification && currentVerification.message_text) || '';
            if (!text) return;
            try {
                await navigator.clipboard.writeText(text);
                GK.toast('Pesan verifikasi disalin.', 'success');
            } catch (err) {
                GK.toast('Gunakan tombol Buka WhatsApp untuk mengirim pesan.', 'info');
            }
        });

        checkBtn.addEventListener('click', function () {
            runCheck(false);
        });

        function goBackToInput() {
            sessionSeq += 1;
            stopPolling();
            var pendingId = currentVerification && currentVerification.status === 'pending'
                ? currentVerification.verification_id
                : null;
            currentVerification = null;
            if (waitNameEl) waitNameEl.textContent = '-';
            waitPhoneEl.textContent = '-';
            tokenCodeEl.textContent = '-';
            openWaLink.href = '#';
            setNameError('');
            setInputError('');
            if (nameInput) nameInput.value = lastName || '';
            phoneInput.value = lastPhone || '';
            showPanel('input');
            phoneInput.focus();
            phoneInput.select();

            if (pendingId) {
                GK.api('/whatsapp-verification/cancel', {
                    method: 'POST',
                    body: { verification_id: pendingId }
                }).catch(function () {});
            }
        }

        waitChangeBtn.addEventListener('click', goBackToInput);
        changeBtn.addEventListener('click', goBackToInput);
        successChangeBtn.addEventListener('click', goBackToInput);

        retryBtn.addEventListener('click', function () {
            if (lastPhone) {
                startVerification(lastPhone, lastName);
            } else {
                goBackToInput();
            }
        });

        var stRes = await GK.api('/whatsapp-verification/status');
        if (!stRes.ok || !stRes.data) {
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname + window.location.search);
            return;
        }

        var st = stRes.data;
        if (st.user) {
            lastName = st.user.name || '';
            if (nameInput) nameInput.value = lastName;
            await GK.setSession(GK.getToken(), st.user);
            GK.hydrateNavbar();
        }

        if (st.is_whatsapp_verified && !changeMode) {
            lastPhone = st.user && st.user.phone_number ? st.user.phone_number : '';
            renderSuccess(st.user, lastPhone);
            return;
        }

        var v = st.verification;
        if (!changeMode && v && v.status === 'pending') {
            renderWaiting(v, st.openwa_status, 'Belum ada pesan diterima.');
            return;
        }

        if (!changeMode && v && (v.status === 'failed' || v.status === 'expired')) {
            renderFailed(v);
            return;
        }

        lastPhone = (st.user && st.user.phone_number) || '';
        if (nameInput) nameInput.value = lastName;
        phoneInput.value = lastPhone;
        showPanel('input');
    });
})();
</script>
@endpush
