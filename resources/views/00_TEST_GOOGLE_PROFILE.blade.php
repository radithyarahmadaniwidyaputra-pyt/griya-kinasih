<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil & Token Akun - Griya Kinasih</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
        }
        body {
            background-color: #f1f5f9;
            color: #1e293b;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 24px;
        }
        .card {
            background: #ffffff;
            border-radius: 14px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08), 0 4px 6px -2px rgba(0, 0, 0, 0.04);
            width: 100%;
            max-width: 560px;
            padding: 30px;
        }
        .card-header {
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 14px;
            margin-bottom: 18px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .card-header h1 {
            font-size: 20px;
            font-weight: 700;
            color: #0f172a;
        }
        .badge {
            display: inline-block;
            padding: 5px 12px;
            font-size: 12px;
            font-weight: 700;
            border-radius: 9999px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .badge-admin {
            background-color: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }
        .badge-user {
            background-color: #dbeafe;
            color: #1d4ed8;
            border: 1px solid #93c5fd;
        }
        .info-row {
            display: flex;
            margin-bottom: 10px;
            font-size: 14px;
        }
        .info-label {
            width: 100px;
            color: #64748b;
            font-weight: 600;
        }
        .info-value {
            color: #0f172a;
            font-weight: 500;
            word-break: break-all;
        }
        .btn-toggle-role {
            margin-top: 10px;
            margin-bottom: 20px;
            width: 100%;
            padding: 9px 16px;
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            color: #334155;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-toggle-role:hover {
            background: #e2e8f0;
            color: #0f172a;
        }
        .token-box {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 10px;
            padding: 18px;
            margin-top: 10px;
            margin-bottom: 20px;
        }
        .token-title {
            font-size: 13px;
            font-weight: 700;
            color: #334155;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .token-input-group {
            display: flex;
            gap: 8px;
        }
        .token-input {
            flex: 1;
            padding: 10px 12px;
            border: 1px solid #94a3b8;
            border-radius: 6px;
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 13px;
            background: #ffffff;
            color: #0f172a;
        }
        .btn-copy {
            padding: 10px 16px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            font-size: 13px;
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.2s;
        }
        .btn-copy:hover {
            background: #1d4ed8;
        }
        .btn-copied {
            background: #16a34a !important;
        }
        .token-hint {
            font-size: 12px;
            margin-top: 8px;
            line-height: 1.5;
            color: #475569;
        }
        .btn-logout {
            width: 100%;
            padding: 10px;
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 6px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.2s;
        }
        .btn-logout:hover {
            background: #fecaca;
        }
        #loading {
            text-align: center;
            color: #64748b;
            padding: 40px 0;
            font-size: 15px;
        }
    </style>
</head>
<body>

<div class="card">
    <div id="loading">
        ⏳ Memeriksa sesi dan mengambil profil...
    </div>

    <div id="content" style="display: none;">
        <div class="card-header">
            <h1>Profil Akun Login</h1>
            <span id="role-badge" class="badge">-</span>
        </div>

        <div class="info-row">
            <span class="info-label">User ID:</span>
            <span class="info-value" id="user-id">-</span>
        </div>
        <div class="info-row">
            <span class="info-label">Nama:</span>
            <span class="info-value" id="user-name">-</span>
        </div>
        <div class="info-row">
            <span class="info-label">Email:</span>
            <span class="info-value" id="user-email">-</span>
        </div>

        <!-- Tombol untuk mengubah role akun ini secara manual -->
        <button class="btn-toggle-role" id="btn-toggle-role" onclick="toggleRole()">
            🔄 Ubah Role Akun Ini Menjadi: <span id="target-role-text">...</span>
        </button>

        <!-- Kotak 1 Token murni milik akun ini -->
        <div class="token-box">
            <div class="token-title">
                🔑 Bearer Token (Akun Ini)
            </div>
            <div class="token-input-group">
                <input
                    type="text"
                    id="my-token-input"
                    class="token-input"
                    readonly
                    onclick="this.select();"
                />
                <button
                    type="button"
                    class="btn-copy"
                    id="btn-copy"
                    onclick="copyToken()"
                >
                    📋 Salin Token
                </button>
            </div>
            <p class="token-hint" id="postman-hint">
                <!-- Hint dinamis via JS -->
            </p>
        </div>

        <button class="btn-logout" onclick="logout()">
            🚪 Logout & Ganti Akun Google
        </button>
    </div>
</div>

<script>
    let currentRole = 'user';

    async function loadProfile() {
        const token = localStorage.getItem('api_token');
        if (!token) {
            window.location.href = '/test/login';
            return;
        }

        document.getElementById('my-token-input').value = token;

        try {
            const res = await fetch('/api/profile', {
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });
            const data = await res.json();

            if (!res.ok) {
                throw new Error(data.message || 'Sesi login tidak valid.');
            }

            const user = data.data;
            currentRole = (user.role || 'user').toLowerCase();

            document.getElementById('user-id').textContent = user.id;
            document.getElementById('user-name').textContent = user.name;
            document.getElementById('user-email').textContent = user.email;

            updateRoleUI(currentRole);

            document.getElementById('loading').style.display = 'none';
            document.getElementById('content').style.display = 'block';

        } catch (err) {
            console.error(err);
            localStorage.removeItem('api_token');
            window.location.href = '/test/login';
        }
    }

    function updateRoleUI(role) {
        const badge = document.getElementById('role-badge');
        const targetText = document.getElementById('target-role-text');
        const hint = document.getElementById('postman-hint');

        badge.textContent = role.toUpperCase();

        if (role === 'admin') {
            badge.className = 'badge badge-admin';
            targetText.textContent = 'USER';
            hint.innerHTML = '👉 <strong>Akun ini adalah ADMIN:</strong> Salin token di atas lalu paste ke Postman pada variabel <strong>admin_token</strong> (Current Value).';
        } else {
            badge.className = 'badge badge-user';
            targetText.textContent = 'ADMIN';
            hint.innerHTML = '👉 <strong>Akun ini adalah USER:</strong> Salin token di atas lalu paste ke Postman pada variabel <strong>user_token</strong> (Current Value).';
        }
    }

    async function toggleRole() {
        const token = localStorage.getItem('api_token');
        const btn = document.getElementById('btn-toggle-role');
        const origText = btn.textContent;
        btn.textContent = '⏳ Mengubah role...';
        btn.disabled = true;

        try {
            const res = await fetch('/test/toggle-my-role', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': `Bearer ${token}`
                }
            });
            const data = await res.json();
            if (data.success) {
                alert(data.message);
                window.location.reload();
            } else {
                alert(data.message || 'Gagal mengubah role');
            }
        } catch (e) {
            alert('Error: ' + e.message);
        } finally {
            btn.textContent = origText;
            btn.disabled = false;
        }
    }

    function copyToken() {
        const input = document.getElementById('my-token-input');
        const btn = document.getElementById('btn-copy');

        input.select();
        input.setSelectionRange(0, 99999);

        const val = input.value;

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(val).then(() => {
                showCopied(btn);
            }).catch(() => {
                fallbackCopy(input, btn);
            });
        } else {
            fallbackCopy(input, btn);
        }
    }

    function fallbackCopy(input, btn) {
        try {
            document.execCommand('copy');
            showCopied(btn);
        } catch (err) {
            alert('Silakan salin token secara manual.');
        }
    }

    function showCopied(btn) {
        const orig = btn.textContent;
        btn.textContent = '✅ Berhasil Disalin!';
        btn.classList.add('btn-copied');
        setTimeout(() => {
            btn.textContent = orig;
            btn.classList.remove('btn-copied');
        }, 2200);
    }

    async function logout() {
        const token = localStorage.getItem('api_token');
        if (token) {
            try {
                await fetch('/api/logout', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Authorization': `Bearer ${token}`
                    }
                });
            } catch (e) {}
        }
        localStorage.removeItem('api_token');
        window.location.href = '/test/login';
    }

    loadProfile();
</script>

</body>
</html>