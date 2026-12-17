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
                    <button type="button" id="gk-google-login-btn" class="btn-google" disabled style="width:100%;max-width:280px;font-family:inherit">
                        <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true" style="flex:none">
                            <path fill="#4285F4" d="M17.64 9.2045c0-.6381-.0573-1.2518-.1636-1.8409H9v3.4814h4.8436c-.2086 1.125-.8427 2.0782-1.7959 2.7164v2.2581h2.9087c1.7018-1.5668 2.6836-3.874 2.6836-6.615z"/>
                            <path fill="#34A853" d="M9 18c2.43 0 4.4673-.806 5.9564-2.1805l-2.9087-2.2581c-.8059.54-1.8368.859-3.0477.859-2.344 0-4.3282-1.5831-5.036-3.7104H.9574v2.3318C2.4382 15.9832 5.4818 18 9 18z"/>
                            <path fill="#FBBC05" d="M3.964 10.71c-.18-.54-.2822-1.1168-.2822-1.71s.1023-1.17.2823-1.71V4.9582H.9573A8.9965 8.9965 0 0 0 0 9c0 1.4523.3477 2.8268.9573 4.0418L3.964 10.71z"/>
                            <path fill="#EA4335" d="M9 3.5795c1.3214 0 2.5077.4541 3.4405 1.346l2.5813-2.5814C13.4632.8918 11.426 0 9 0 5.4818 0 2.4382 2.0168.9573 4.9582L3.964 7.29C4.6718 5.1627 6.6559 3.5795 9 3.5795z"/>
                        </svg>
                        <span id="gk-google-btn-label">Memuat Masuk dengan Google...</span>
                    </button>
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

    function hideErr() {
        var box = document.getElementById('gk-login-error');
        if (box) box.style.display = 'none';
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
        if (window.google && window.google.accounts && window.google.accounts.oauth2) {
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
        var btn = document.getElementById('gk-google-login-btn');
        var btnLabel = document.getElementById('gk-google-btn-label');

        if (!clientId || !btn) return;

        function setButtonState(disabled, text) {
            btn.disabled = disabled;
            btn.style.opacity = disabled ? '0.7' : '1';
            btn.style.cursor = disabled ? 'not-allowed' : 'pointer';
            if (btnLabel && text) btnLabel.textContent = text;
        }

        loadGoogleScript(function () {
            if (!window.google || !window.google.accounts || !window.google.accounts.oauth2) {
                setButtonState(true, 'Masuk dengan Google');
                showErr('Layanan Masuk dengan Google tidak tersedia saat ini. Muat ulang halaman untuk mencoba lagi.');
                return;
            }

            var tokenClient = window.google.accounts.oauth2.initTokenClient({
                client_id: clientId,
                scope: 'openid email profile',
                prompt: 'select_account',
                callback: async function (tokenResponse) {
                    if (!tokenResponse || tokenResponse.error || !tokenResponse.access_token) {
                        setButtonState(false, 'Masuk dengan Google');
                        if (tokenResponse && tokenResponse.error === 'access_denied') {
                            showErr('Login dibatalkan. Anda menolak izin masuk dengan akun Google.');
                        } else {
                            showErr('Autentikasi Google gagal atau dibatalkan. Silakan coba lagi.');
                        }
                        return;
                    }

                    hideErr();
                    setButtonState(true, 'Memverifikasi akun...');

                    var res = await GK.api('/auth/google', {
                        method: 'POST',
                        body: { access_token: tokenResponse.access_token }
                    });

                    if (res.ok && res.data && res.data.token) {
                        await completeAuth(res.data, redirectTo);
                    } else {
                        setButtonState(false, 'Masuk dengan Google');
                        showErr(GK.firstError(res));
                    }
                },
                error_callback: function (err) {
                    setButtonState(false, 'Masuk dengan Google');
                    var type = (err && err.type) ? String(err.type) : '';
                    if (type === 'popup_closed') {
                        showErr('Login dibatalkan. Anda menutup jendela login Google.');
                    } else if (type === 'popup_failed_to_open') {
                        showErr('Popup login Google gagal dibuka. Pastikan popup diizinkan pada browser Anda lalu coba lagi.');
                    } else {
                        showErr('Autentikasi Google dibatalkan atau gagal diselesaikan. Silakan coba lagi.');
                    }
                }
            });

            setButtonState(false, 'Masuk dengan Google');

            btn.addEventListener('click', function () {
                hideErr();
                tokenClient.requestAccessToken({ prompt: 'select_account' });
            });
        }, function () {
            setButtonState(true, 'Masuk dengan Google');
            showErr('Gagal memuat layanan Masuk dengan Google. Periksa koneksi internet Anda lalu muat ulang halaman.');
        });
    });
})();
</script>
@endpush
