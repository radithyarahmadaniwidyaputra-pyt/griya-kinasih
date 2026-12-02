@extends('layouts.admin')
@section('title','Pengaturan - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-pengaturan">
    <div class="admin-page-label">ADMIN</div>
    <h1 class="admin-page-title">Pengaturan</h1>
    <p class="admin-page-sub">Pengaturan kontak pengelola, Midtrans, notifikasi sistem, dan Open WA.</p>

    <div class="settings-grid">
        <div style="display:flex;flex-direction:column;gap:24px">
            {{-- Info Kontak & Pengelola --}}
            <div class="settings-panel">
                <div class="settings-panel-title">Informasi Pengelola &amp; Kontak</div>
                <div class="settings-panel-sub">Ditampilkan di halaman Kontak dan Footer website.</div>
                <div class="settings-field">
                    <label>Nama Pengelola</label>
                    <input type="text" id="setting-contact-name" placeholder="Pengelola Griya Kinasih">
                </div>
                <div class="settings-field">
                    <label>Email Kontak</label>
                    <input type="email" id="setting-contact-email" placeholder="admin@griyakinasih.com">
                </div>
                <div class="settings-field">
                    <label>No. WhatsApp</label>
                    <input type="text" id="setting-contact-phone" placeholder="+6281234567890">
                </div>
                <div class="settings-field">
                    <label>Alamat</label>
                    <input type="text" id="setting-contact-address" placeholder="Alamat lengkap">
                </div>
                <div class="settings-field">
                    <label>URL Google Maps</label>
                    <input type="text" id="setting-maps-url" placeholder="https://maps.google.com/...">
                </div>
                <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:20px">
                    <button type="button" class="btn-admin-primary" id="gk-set-save-contact">Simpan Kontak</button>
                </div>
            </div>

            {{-- Pengaturan Pembayaran Midtrans --}}
            <div class="settings-panel">
                <div class="settings-panel-title">Pengaturan Pembayaran (Midtrans)</div>
                <div class="settings-panel-sub">Kelola integrasi payment gateway.</div>
                <div style="margin-top:16px">
                    <div class="toggle-item" style="border-bottom:none">
                        <div class="toggle-info">
                            <div class="toggle-label">Payment Gateway</div>
                            <div class="toggle-desc">Aktifkan integrasi payment gateway untuk transaksi online.</div>
                        </div>
                        <div class="toggle-switch" id="toggle-gateway"></div>
                    </div>
                </div>
                <div class="gateway-card inactive" id="gateway-card-status">
                    <div class="gateway-title">Status Midtrans</div>
                    <div class="gateway-status">
                        <div class="gateway-dot" id="gateway-card-dot"></div>
                        <span id="gateway-card-text" style="color:#667085;font-weight:600">Memeriksa...</span>
                    </div>
                    <div id="gateway-card-note" style="font-size:11px;color:#475467;margin-top:6px"></div>
                </div>
            </div>
        </div>

        <div style="display:flex;flex-direction:column;gap:24px">
            {{-- Pengaturan Notifikasi --}}
            <div class="settings-panel">
                <div class="settings-panel-title">Pengaturan Notifikasi Sistem</div>
                <div class="settings-panel-sub">Atur toggle pengiriman notifikasi otomatis via bot WhatsApp (OpenWA).</div>
                <div style="margin-top:16px">
                    <div class="toggle-item">
                        <div class="toggle-info"><div class="toggle-label">Notifikasi Pembayaran</div><div class="toggle-desc">Kirim pesan WhatsApp saat booking menunggu bayar, pembayaran berhasil, gagal, atau kedaluwarsa.</div></div>
                        <div class="toggle-switch" data-notify-key="notify_payment"></div>
                    </div>
                    <div class="toggle-item">
                        <div class="toggle-info"><div class="toggle-label">Notifikasi Tagihan</div><div class="toggle-desc">Kirim pengingat dan tagihan periode baru melalui WhatsApp.</div></div>
                        <div class="toggle-switch" data-notify-key="notify_bill"></div>
                    </div>
                    <div class="toggle-item">
                        <div class="toggle-info"><div class="toggle-label">Notifikasi Masa Sewa Berakhir</div><div class="toggle-desc">Beritahu penyewa via WhatsApp saat masa sewa mulai aktif, berakhir, atau dihentikan.</div></div>
                        <div class="toggle-switch" data-notify-key="notify_rental_expiry"></div>
                    </div>
                    <div class="toggle-item" style="border-bottom:none">
                        <div class="toggle-info"><div class="toggle-label">Notifikasi Waiting List</div><div class="toggle-desc">Beritahu pengguna via WhatsApp saat terdaftar antrean atau unit tersedia.</div></div>
                        <div class="toggle-switch" data-notify-key="notify_waiting_list"></div>
                    </div>
                </div>
                <div style="display:flex;justify-content:flex-end;margin-top:14px">
                    <button type="button" class="btn-admin-primary" id="gk-set-save-notif">Simpan Toggle Notifikasi</button>
                </div>
            </div>

            {{-- Pengaturan Open WA --}}
            <div class="settings-panel">
                <div class="settings-panel-title">Integrasi Open WA</div>
                <div class="settings-panel-sub">Konfigurasi server WhatsApp gateway lokal.</div>
                <div class="settings-field">
                    <label>OpenWA Server URL</label>
                    <input type="text" id="setting-openwa-url" placeholder="http://localhost:8080">
                </div>
                <div class="settings-field">
                    <label>OpenWA API Key (opsional)</label>
                    <input type="text" id="setting-openwa-key" placeholder="API Key">
                </div>
                <div class="settings-field">
                    <label for="setting-openwa-bot-number">Nomor WhatsApp Bot OpenWA</label>
                    <input type="text" id="setting-openwa-bot-number" name="openwa_bot_number" placeholder="6285133230617">
                </div>
                <div class="settings-field">
                    <label for="setting-openwa-webhook">Webhook Callback Verifikasi OpenWA</label>
                    <input type="text" id="setting-openwa-webhook" name="openwa_webhook" value="{{ url('/api/whatsapp/webhook') }}" readonly style="background:#f9fafb;color:#475467">
                </div>
                <div class="toggle-item" style="border-bottom:none;margin-top:8px">
                    <div class="toggle-info"><div class="toggle-label">Aktifkan Open WA</div><div class="toggle-desc">Kirim notifikasi via WhatsApp.</div></div>
                    <div class="toggle-switch" id="toggle-openwa"></div>
                </div>
                <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
                    <button type="button" class="btn-admin-primary" id="gk-set-save-wa">Simpan Open WA</button>
                    <button type="button" class="btn-admin-outline" id="gk-set-check-wa">Cek Status</button>
                    <button type="button" class="btn-admin-outline" id="gk-set-test-wa">Tes Kirim WA</button>
                </div>
                <div id="gk-set-wa-status" style="margin-top:10px;font-size:12px;color:#475467"></div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-pengaturan', async function () {
        var dict = {};

        function updateGatewayCard() {
            var isOn = document.getElementById('toggle-gateway').classList.contains('on');
            var configured = dict.midtrans_configured === 'true';
            var card = document.getElementById('gateway-card-status');
            var dot = document.getElementById('gateway-card-dot');
            var text = document.getElementById('gateway-card-text');
            var note = document.getElementById('gateway-card-note');

            if (isOn) {
                card.className = 'gateway-card';
                dot.className = 'gateway-dot active';
                text.textContent = configured ? 'Aktif & Terhubung ke Midtrans' : 'Aktif (Mode Simulasi Sandbox Lokal)';
                text.style.color = '#1f653e';
                note.textContent = configured
                    ? ('Client Key: ' + (dict.midtrans_client_key || '-'))
                    : 'MIDTRANS_SERVER_KEY & MIDTRANS_CLIENT_KEY di .env masih kosong; transaksi berjalan pada simulasi Sandbox lokal.';
            } else {
                card.className = 'gateway-card inactive';
                dot.className = 'gateway-dot';
                text.textContent = 'Tidak Aktif';
                text.style.color = '#667085';
                note.textContent = 'Pembayaran gateway dinonaktifkan.';
            }
        }

        var res = await GK.api('/settings');
        if (res.ok && res.data && res.data.dictionary) {
            dict = res.data.dictionary;
            document.getElementById('setting-contact-name').value = dict.contact_name || '';
            document.getElementById('setting-contact-email').value = dict.contact_email || '';
            document.getElementById('setting-contact-phone').value = dict.contact_phone || '';
            document.getElementById('setting-contact-address').value = dict.contact_address || '';
            document.getElementById('setting-maps-url').value = dict.maps_url || '';
            document.getElementById('setting-openwa-url').value = dict.openwa_url || 'http://localhost:8080';
            document.getElementById('setting-openwa-key').value = dict.openwa_api_key || '';
            document.getElementById('setting-openwa-bot-number').value = dict.openwa_bot_number || '6285133230617';

            if (dict.payment_gateway_enabled !== 'false') {
                document.getElementById('toggle-gateway').classList.add('on');
            }
            if (dict.openwa_enabled !== 'false') {
                document.getElementById('toggle-openwa').classList.add('on');
            }
            document.querySelectorAll('[data-notify-key]').forEach(function (el) {
                if (dict[el.dataset.notifyKey] !== 'false') el.classList.add('on');
            });
            updateGatewayCard();
        }

        document.getElementById('toggle-gateway').addEventListener('click', async function () {
            var el = this;
            setTimeout(async function () {
                var isOn = el.classList.contains('on');
                updateGatewayCard();
                var r = await GK.api('/settings', {
                    method: 'PATCH',
                    body: { settings: { payment_gateway_enabled: isOn ? 'true' : 'false' } }
                });
                if (r.ok) GK.toast('Status payment gateway diperbarui.', 'success');
                else GK.toast(GK.firstError(r), 'error');
            }, 20);
        });

        document.getElementById('gk-set-save-contact').addEventListener('click', async function () {
            this.disabled = true;
            var contactName = document.getElementById('setting-contact-name').value.trim();
            var contactPhone = document.getElementById('setting-contact-phone').value.trim();
            var r = await GK.api('/settings', {
                method: 'PATCH',
                body: {
                    settings: {
                        contact_name: contactName,
                        contact_email: document.getElementById('setting-contact-email').value.trim(),
                        contact_phone: contactPhone,
                        contact_address: document.getElementById('setting-contact-address').value.trim(),
                        maps_url: document.getElementById('setting-maps-url').value.trim()
                    }
                }
            });

            if (r.ok && (contactName || contactPhone)) {
                var profileBody = {};
                if (contactName.length >= 2) profileBody.name = contactName;
                if (/^(?:\+?62|0)8[0-9]{8,11}$/.test(contactPhone.replace(/[\s\-\.\(\)]+/g, ''))) {
                    profileBody.phone_number = contactPhone;
                }
                if (Object.keys(profileBody).length) {
                    var pr = await GK.api('/profile', { method: 'PATCH', body: profileBody });
                    if (pr.ok && pr.data) {
                        await GK.setSession(GK.getToken(), pr.data);
                        var av = document.getElementById('gk-admin-avatar');
                        var nm = document.getElementById('gk-admin-name');
                        if (av) av.textContent = GK.initials(pr.data.name);
                        if (nm) nm.textContent = pr.data.name || contactName;
                    }
                }
            }

            this.disabled = false;
            if (r.ok) GK.toast('Informasi pengelola dan kontak disimpan.', 'success');
            else GK.toast(GK.firstError(r), 'error');
        });

        document.getElementById('gk-set-save-notif').addEventListener('click', async function () {
            var settings = {};
            document.querySelectorAll('[data-notify-key]').forEach(function (el) {
                settings[el.dataset.notifyKey] = el.classList.contains('on') ? 'true' : 'false';
            });
            this.disabled = true;
            var r = await GK.api('/settings', { method: 'PATCH', body: { settings: settings } });
            this.disabled = false;
            if (r.ok) GK.toast('Pengaturan notifikasi disimpan.', 'success');
            else GK.toast(GK.firstError(r), 'error');
        });

        document.getElementById('gk-set-save-wa').addEventListener('click', async function () {
            this.disabled = true;
            var r = await GK.api('/settings', {
                method: 'PATCH',
                body: {
                    settings: {
                        openwa_url: document.getElementById('setting-openwa-url').value.trim(),
                        openwa_api_key: document.getElementById('setting-openwa-key').value.trim(),
                        openwa_bot_number: document.getElementById('setting-openwa-bot-number').value.trim(),
                        openwa_enabled: document.getElementById('toggle-openwa').classList.contains('on') ? 'true' : 'false'
                    }
                }
            });
            this.disabled = false;
            if (r.ok) GK.toast('Pengaturan Open WA disimpan.', 'success');
            else GK.toast(GK.firstError(r), 'error');
        });

        document.getElementById('gk-set-check-wa').addEventListener('click', async function () {
            var stEl = document.getElementById('gk-set-wa-status');
            stEl.textContent = 'Memeriksa server Open WA...';
            var r = await GK.api('/settings/whatsapp-status');
            if (r.ok && r.data) {
                var botNum = r.data.details && r.data.details.bot_number ? (' · Nomor Bot: ' + r.data.details.bot_number) : '';
                if (r.data.details && r.data.details.bot_number) {
                    var botInput = document.getElementById('setting-openwa-bot-number');
                    if (botInput && !botInput.value.trim()) botInput.value = r.data.details.bot_number;
                }
                var t = r.data.notification_toggles || {};
                var toggleKeys = ['notify_payment', 'notify_bill', 'notify_rental_expiry', 'notify_waiting_list'];
                var activeCount = toggleKeys.filter(function (k) { return t[k] !== false; }).length;
                var toggleInfo = t.openwa_enabled === false
                    ? ' · Pengiriman OpenWA dinonaktifkan'
                    : (' · ' + activeCount + '/4 toggle notifikasi aktif');
                stEl.textContent = (r.data.connected
                    ? ('Terhubung ke Open WA (READY)' + botNum)
                    : ('Server reachable: ' + (r.data.server_reachable ? 'Ya' : 'Tidak') + ' | Status: ' + (r.data.status || r.data.error || 'Terputus'))) + toggleInfo + '.';
            } else {
                stEl.textContent = GK.firstError(r);
            }
        });

        document.getElementById('gk-set-test-wa').addEventListener('click', async function () {
            var phone = prompt('Masukkan nomor WhatsApp tujuan (contoh: 081234567890):', document.getElementById('setting-contact-phone').value || '');
            if (!phone) return;
            var r = await GK.api('/settings/whatsapp-test', {
                method: 'POST',
                body: { phone_number: phone }
            });
            if (r.ok) GK.toast('Pesan uji coba WhatsApp terkirim.', 'success');
            else GK.toast(GK.firstError(r), 'error');
        });
    });
})();
</script>
@endpush
