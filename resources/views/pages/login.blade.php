@extends('layouts.app')
@section('title', 'Login - Griya Kinasih')

@section('content')
<section class="auth-section" data-page="login" data-google-client-id="{{ $googleClientId ?? '' }}" data-redirect-to="{{ $redirectTo ?? '' }}">
    <div class="auth-card">
        <div class="auth-header">
            <h1 class="auth-title">Login ke Griya Kinasih</h1>
            <p class="auth-subtitle">Masuk untuk melanjutkan ke layanan Griya Kinasih.</p>
        </div>

        <div id="gk-login-error" class="auth-alert-error" role="alert" style="display:none"></div>

        <div class="auth-google-wrap">
            <div id="gk-google-btn-wrap" style="min-height:44px;display:flex;justify-content:center;align-items:center;width:100%">
                @if(!empty($googleClientId))
                    <span class="auth-hint">Memuat tombol Masuk dengan Google...</span>
                @endif
            </div>
            @if(empty($googleClientId))
                <div class="auth-alert-error" role="alert" style="width:100%;margin-top:8px">
                    Konfigurasi Google Sign-In (<code>GOOGLE_CLIENT_ID</code>) belum diatur pada server.
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
(function () {
    function showErr(msg) {
        var box = document.getElementById('gk-login-error');
        if (!box) return;
        box.textContent = msg;
        box.style.display = 'block';
    }

    async function completeAuth(authData, redirectTo) {
        await GK.setSession(authData.token, authData.user);
        GK.toast('Login berhasil! Selamat datang, ' + (authData.user.name || ''), 'success');

        var target = redirectTo || '';
        if (!target) {
            if (authData.user.role === 'admin') {
                target = '/admin';
            } else if (!authData.user.is_whatsapp_verified) {
                target = '/verifikasi-whatsapp';
            } else {
                target = '/';
            }
        } else if (authData.user.role !== 'admin' && !authData.user.is_whatsapp_verified) {
            target = '/verifikasi-whatsapp?redirect=' + encodeURIComponent(target);
        }

        window.location.href = target;
    }

    function loadGoogleScript(cb, onErr) {
        if (window.google && window.google.accounts && window.google.accounts.id) {
            cb();
            return;
        }
        var existing = document.querySelector('script[data-gk-gsi="1"]');
        if (existing) {
            existing.addEventListener('load', cb);
            if (typeof onErr === 'function') existing.addEventListener('error', onErr);
            return;
        }
        var s = document.createElement('script');
        s.src = 'https://accounts.google.com/gsi/client';
        s.async = true;
        s.defer = true;
        s.setAttribute('data-gk-gsi', '1');
        s.onload = cb;
        if (typeof onErr === 'function') s.onerror = onErr;
        document.head.appendChild(s);
    }

    GK.onPage('[data-page="login"]', function (root) {
        var clientId = root.dataset.googleClientId || '';
        var redirectTo = root.dataset.redirectTo || '';

        if (!clientId) return;

        loadGoogleScript(function () {
            var wrap = document.getElementById('gk-google-btn-wrap');
            if (!wrap || !window.google || !window.google.accounts || !window.google.accounts.id) {
                showErr('Layanan Masuk dengan Google tidak tersedia saat ini. Muat ulang halaman untuk mencoba lagi.');
                return;
            }
            window.google.accounts.id.initialize({
                client_id: clientId,
                callback: async function (response) {
                    var box = document.getElementById('gk-login-error');
                    if (box) box.style.display = 'none';
                    var res = await GK.api('/auth/google', {
                        method: 'POST',
                        body: { token: response.credential }
                    });
                    if (res.ok && res.data && res.data.token) {
                        await completeAuth(res.data, redirectTo);
                    } else {
                        showErr(GK.firstError(res));
                    }
                },
                auto_select: false,
                error_callback: function (err) {
                    var type = (err && err.type) ? String(err.type) : '';
                    if (type === 'popup_closed') {
                        showErr('Login Google dibatalkan. Silakan coba masuk kembali.');
                    } else if (type === 'popup_failed_to_open') {
                        showErr('Popup login Google gagal dibuka. Izinkan popup pada browser lalu coba lagi.');
                    } else {
                        showErr('Autentikasi Google gagal atau dibatalkan.');
                    }
                }
            });
            wrap.innerHTML = '';
            window.google.accounts.id.renderButton(wrap, {
                theme: 'outline',
                size: 'large',
                type: 'standard',
                text: 'signin_with',
                shape: 'rectangular',
                locale: 'id',
                width: 260
            });
        }, function () {
            var wrap = document.getElementById('gk-google-btn-wrap');
            if (wrap) wrap.innerHTML = '';
            showErr('Gagal memuat layanan Masuk dengan Google. Periksa koneksi internet Anda lalu muat ulang halaman.');
        });
    });
})();
</script>
@endpush
