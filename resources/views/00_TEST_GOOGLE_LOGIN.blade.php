<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer-when-downgrade">
    <title>Google ID Token Generator - Griya Kinasih</title>

    <script src="https://accounts.google.com/gsi/client" async defer></script>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        body {
            background-color: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
        }
        .container {
            width: 100%;
            max-width: 760px;
        }
        .header {
            text-align: center;
            margin-bottom: 24px;
        }
        .header h1 {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .header p {
            font-size: 14px;
            color: #64748b;
        }
        /* Login Card */
        .login-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 24px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            margin-bottom: 24px;
            text-align: center;
        }
        .login-card-title {
            font-size: 14px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 16px;
        }
        .btn-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }
        .btn-switch {
            padding: 10px 16px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-switch:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
        }
        #status-msg {
            margin-top: 14px;
            font-size: 14px;
            font-weight: 500;
            min-height: 20px;
        }
        /* Sessions Section */
        .sessions-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            padding: 0 4px;
        }
        .sessions-title {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-clear-all {
            background: none;
            border: none;
            color: #ef4444;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: underline;
        }
        .btn-clear-all:hover {
            color: #b91c1c;
        }
        .sessions-list {
            display: flex;
            flex-direction: column;
            gap: 16px;
        }
        .session-item {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #2563eb;
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        }
        .session-top {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
            padding-bottom: 10px;
            border-bottom: 1px solid #f1f5f9;
        }
        .user-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .user-name {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }
        .user-email {
            font-size: 13px;
            color: #64748b;
        }
        .user-sub {
            font-size: 11px;
            color: #94a3b8;
            font-family: monospace;
        }
        .btn-delete-session {
            background: #fee2e2;
            border: 1px solid #fca5a5;
            color: #b91c1c;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-delete-session:hover {
            background: #ef4444;
            color: #ffffff;
        }
        .token-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }
        .token-label {
            font-size: 12px;
            font-weight: 700;
            color: #475569;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .token-box {
            width: 100%;
            height: 75px;
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Courier New', Courier, monospace;
            font-size: 11px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 8px;
            resize: none;
            outline: none;
            word-break: break-all;
        }
        .btn-copy {
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 600;
            border-radius: 4px;
            border: 1px solid #cbd5e1;
            background: #2563eb;
            color: #ffffff;
            cursor: pointer;
            transition: all 0.15s;
        }
        .btn-copy:hover {
            background: #1d4ed8;
        }
        .btn-copy.copied {
            background: #16a34a !important;
            border-color: #16a34a !important;
        }
        .empty-state {
            background: #ffffff;
            border: 1px dashed #cbd5e1;
            border-radius: 12px;
            padding: 40px 20px;
            text-align: center;
            color: #64748b;
            font-size: 14px;
        }
        .guide-box {
            margin-top: 24px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 16px;
            font-size: 13px;
            color: #1e40af;
            line-height: 1.6;
        }
        .guide-box code {
            background: #dbeafe;
            color: #1e3a8a;
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 600;
        }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1>🔑 Google ID Token Generator</h1>
        <p>Login dengan Google untuk mendapatkan <strong>Google ID Token asli</strong> yang siap ditembak ke Postman.</p>
    </div>

    <!-- Login Area -->
    <div class="login-card">
        <div class="login-card-title">Pilih / Masuk Akun Google:</div>
        <div class="btn-row">
            <div id="google-btn-container"></div>
            <button class="btn-switch" onclick="triggerAccountChooser()">🔄 Pilih / Ganti Akun Google Lain</button>
        </div>
        <div id="status-msg"></div>
    </div>

    <!-- Active Sessions List -->
    <div class="sessions-header">
        <div class="sessions-title">
            <span>📋 Daftar Token Google Tersedia</span>
            <span id="sessions-count" style="font-size: 13px; font-weight: 600; color: #64748b;">(0)</span>
        </div>
        <button id="btn-clear-all" class="btn-clear-all" style="display: none;" onclick="clearAllTokens()">Hapus Semua</button>
    </div>

    <div id="sessions-list" class="sessions-list">
        <!-- Rendered via JavaScript -->
    </div>

    <div class="guide-box">
        <strong>🚀 Cara Menggunakannya di Postman:</strong><br>
        1. Klik tombol <strong>📋 Salin Token Google</strong> di atas.<br>
        2. Buka Postman &rarr; request <strong><code>POST /api/auth/google</code></strong>.<br>
        3. Tempelkan token tersebut di Body: <code>{ "token": "&lt;paste_disini&gt;" }</code>.<br>
        4. Klik <strong>Send</strong> di Postman untuk melihat respon asli login dari backend Anda!
    </div>
</div>

<script>
    const STORAGE_KEY = 'gk_google_id_tokens';

    function getTokens() {
        try {
            return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
        } catch (e) {
            return [];
        }
    }

    function saveTokens(list) {
        localStorage.setItem(STORAGE_KEY, JSON.stringify(list));
        renderList();
    }

    // Decode payload JWT di browser tanpa library luar
    function parseJwt(token) {
        try {
            const base64Url = token.split('.')[1];
            const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
            const jsonPayload = decodeURIComponent(window.atob(base64).split('').map(function(c) {
                return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
            }).join(''));
            return JSON.parse(jsonPayload);
        } catch (e) {
            return {};
        }
    }

    // Callback dari Google Sign-In (MURNI DARI GOOGLE, TANPA TEMBAK BACKEND)
    window.handleGoogleLogin = function (response) {
        const googleIdToken = response.credential;
        const payload = parseJwt(googleIdToken);

        const email = payload.email || 'Tanpa Email';
        const name = payload.name || email;
        const sub = payload.sub || '-';

        let list = getTokens();
        const existingIndex = list.findIndex(item => item.email === email);

        const newItem = {
            name: name,
            email: email,
            sub: sub,
            token: googleIdToken,
            generated_at: new Date().toLocaleTimeString('id-ID')
        };

        if (existingIndex >= 0) {
            list[existingIndex] = newItem;
        } else {
            list.unshift(newItem);
        }

        saveTokens(list);

        const statusEl = document.getElementById('status-msg');
        statusEl.style.color = '#16a34a';
        statusEl.innerHTML = `✅ Token Google untuk <strong>${name}</strong> (${email}) berhasil didapatkan!`;
    };

    function triggerAccountChooser() {
        if (window.google && google.accounts && google.accounts.id) {
            google.accounts.id.disableAutoSelect();
            google.accounts.id.prompt();
            const statusEl = document.getElementById('status-msg');
            statusEl.style.color = '#475569';
            statusEl.innerHTML = '👉 Silakan pilih atau login dengan akun Google lain di pop-up...';
        }
    }

    function renderList() {
        const list = getTokens();
        const listEl = document.getElementById('sessions-list');
        const countEl = document.getElementById('sessions-count');
        const clearAllBtn = document.getElementById('btn-clear-all');

        countEl.textContent = `(${list.length})`;
        clearAllBtn.style.display = list.length > 0 ? 'inline' : 'none';

        if (list.length === 0) {
            listEl.innerHTML = `
                <div class="empty-state">
                    Belum ada token Google yang didapatkan.<br>
                    Silakan klik tombol <strong>Sign in with Google</strong> di atas.
                </div>
            `;
            return;
        }

        listEl.innerHTML = list.map((item, index) => {
            return `
                <div class="session-item">
                    <div class="session-top">
                        <div class="user-info">
                            <div class="user-name">${item.name}</div>
                            <div class="user-email">${item.email} &bull; Diambil: ${item.generated_at}</div>
                            <div class="user-sub">Google ID: ${item.sub}</div>
                        </div>
                        <button class="btn-delete-session" onclick="deleteToken(${index})">❌ Hapus</button>
                    </div>

                    <div class="token-header">
                        <span class="token-label">Google ID Token (JWT Asli dari Google)</span>
                        <button class="btn-copy" onclick="copyText('${item.token}', this)">📋 Salin Token Google</button>
                    </div>
                    <textarea class="token-box" readonly>${item.token}</textarea>
                </div>
            `;
        }).join('');
    }

    function deleteToken(index) {
        let list = getTokens();
        list.splice(index, 1);
        saveTokens(list);
    }

    function clearAllTokens() {
        if (!confirm('Hapus semua token Google dari daftar?')) return;
        localStorage.removeItem(STORAGE_KEY);
        renderList();
    }

    function copyText(text, btn) {
        navigator.clipboard.writeText(text).then(() => {
            const original = btn.textContent;
            btn.textContent = '✅ Tersalin!';
            btn.classList.add('copied');
            setTimeout(() => {
                btn.textContent = original;
                btn.classList.remove('copied');
            }, 1800);
        });
    }

    function initGoogle() {
        if (!window.google || !google.accounts || !google.accounts.id) return;

        google.accounts.id.initialize({
            client_id: "{{ config('services.google.client_id') }}",
            callback: handleGoogleLogin,
            auto_select: false,
            cancel_on_tap_outside: false
        });

        google.accounts.id.renderButton(
            document.getElementById('google-btn-container'),
            {
                theme: 'outline',
                size: 'large',
                type: 'standard',
                text: 'signin_with',
                shape: 'rectangular',
                width: 250
            }
        );
    }

    window.onload = function () {
        renderList();

        if (window.google && google.accounts && google.accounts.id) {
            initGoogle();
        } else {
            const check = setInterval(() => {
                if (window.google && google.accounts && google.accounts.id) {
                    clearInterval(check);
                    initGoogle();
                }
            }, 100);
        }
    };
</script>

</body>
</html>
