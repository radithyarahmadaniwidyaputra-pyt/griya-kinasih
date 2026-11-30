@extends('layouts.app')
@section('title', 'Login - Griya Kinasih')

@section('content')
<section class="login-section" data-page="login" data-google-client-id="{{ $googleClientId ?? '' }}" data-redirect-to="{{ $redirectTo ?? '' }}">
    <div class="login-card" style="max-width:440px;width:100%">
        <h1 style="font-size:clamp(22px,3vw,28px);line-height:40px;font-weight:400;color:#182230">Login ke Griya Kinasih</h1>
        <p style="margin-top:12px;font-size:13px;line-height:20px;color:#475467">Masuk untuk melanjutkan ke layanan Griya Kinasih.</p>

        <div id="gk-login-error" style="display:none;margin-top:16px;padding:10px 14px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#b42318;font-size:13px;text-align:left"></div>

        {{-- Google Sign-In --}}
        <div style="margin-top:20px;display:flex;flex-direction:column;align-items:center;gap:10px">
            <div id="gk-google-btn-wrap" style="min-height:44px;display:flex;justify-content:center;align-items:center"></div>
            @if(empty($googleClientId))
                <p style="font-size:12px;color:#667085">GOOGLE_CLIENT_ID belum diisi di .env.</p>
            @endif
        </div>

        <div style="display:flex;align-items:center;gap:12px;margin:22px 0;color:#98a2b3;font-size:12px">
            <span style="flex:1;height:1px;background:#eceef2"></span>
            <span>atau masuk dengan email</span>
            <span style="flex:1;height:1px;background:#eceef2"></span>
        </div>

        <form id="gk-email-login-form" data-turbo="false" style="text-align:left;display:flex;flex-direction:column;gap:14px">
            <label class="form-group" style="font-size:13px">
                Email
                <input type="email" id="gk-login-email" class="form-input" placeholder="nama@email.com" required autocomplete="email">
            </label>
            <label class="form-group" style="font-size:13px">
                Password
                <input type="password" id="gk-login-password" class="form-input" placeholder="Masukkan password" required autocomplete="current-password">
            </label>
            <button type="submit" id="gk-login-submit" class="btn-primary btn-lg" style="width:100%;justify-content:center;margin-top:4px">Masuk</button>
        </form>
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
            } else if (!authData.user.is_profile_complete) {
                target = '/profil/edit?complete=1';
            } else {
                target = '/profil';
            }
        }
        window.location.href = target;
    }

    function loadGoogleScript(cb) {
        if (window.google && window.google.accounts && window.google.accounts.id) {
            cb();
            return;
        }
        var existing = document.querySelector('script[data-gk-gsi="1"]');
        if (existing) {
            existing.addEventListener('load', cb);
            return;
        }
        var s = document.createElement('script');
        s.src = 'https://accounts.google.com/gsi/client';
        s.async = true;
        s.defer = true;
        s.setAttribute('data-gk-gsi', '1');
        s.onload = cb;
        document.head.appendChild(s);
    }

    GK.onPage('[data-page="login"]', function (root) {
        var clientId = root.dataset.googleClientId || '';
        var redirectTo = root.dataset.redirectTo || '';

        if (clientId) {
            loadGoogleScript(function () {
                var wrap = document.getElementById('gk-google-btn-wrap');
                if (!wrap || !window.google || !window.google.accounts || !window.google.accounts.id) return;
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
                    auto_select: false
                });
                wrap.innerHTML = '';
                window.google.accounts.id.renderButton(wrap, {
                    theme: 'outline',
                    size: 'large',
                    type: 'standard',
                    text: 'signin_with',
                    shape: 'rectangular',
                    width: 280
                });
            });
        }

        var form = document.getElementById('gk-email-login-form');
        if (form) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                var box = document.getElementById('gk-login-error');
                if (box) box.style.display = 'none';
                var btn = document.getElementById('gk-login-submit');
                var email = document.getElementById('gk-login-email').value.trim();
                var password = document.getElementById('gk-login-password').value;

                btn.disabled = true;
                btn.textContent = 'Memproses...';
                var res = await GK.api('/auth/login', {
                    method: 'POST',
                    body: { email: email, password: password }
                });
                btn.disabled = false;
                btn.textContent = 'Masuk';

                if (res.ok && res.data && res.data.token) {
                    await completeAuth(res.data, redirectTo);
                } else {
                    showErr(GK.firstError(res));
                }
            });
        }
    });
})();
</script>
@endpush
