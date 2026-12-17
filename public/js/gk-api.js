(function (window, document) {
    'use strict';

    var TOKEN_KEY = 'gk_api_token';
    var USER_KEY = 'gk_api_user';
    var DRAFT_KEY = 'gk_booking_draft';
    var pageHooks = [];
    var snapPromise = null;
    var contactPromise = null;
    var leafletPromise = null;
    var activeMaps = [];
    var DEFAULT_COORDS = { lat: -6.8778, lng: 109.0441 };

    function getCsrf() {
        var m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }

    function getXsrfCookie() {
        var m = document.cookie.match(/(?:^|;\s*)XSRF-TOKEN=([^;]+)/);
        if (!m) return '';
        try {
            return decodeURIComponent(m[1]);
        } catch (e) {
            return m[1];
        }
    }

    function getToken() {
        try {
            return window.localStorage.getItem(TOKEN_KEY) || '';
        } catch (e) {
            return '';
        }
    }

    function getUser() {
        try {
            var raw = window.localStorage.getItem(USER_KEY);
            if (raw) return JSON.parse(raw);
        } catch (e) {}
        return window.__GK_SESSION_USER__ || null;
    }

    function saveLocalAuth(token, user) {
        try {
            if (token) window.localStorage.setItem(TOKEN_KEY, token);
            if (user) window.localStorage.setItem(USER_KEY, JSON.stringify(user));
        } catch (e) {}
        window.__GK_SESSION_USER__ = user || null;
    }

    function clearLocalAuth() {
        try {
            window.localStorage.removeItem(TOKEN_KEY);
            window.localStorage.removeItem(USER_KEY);
            window.sessionStorage.removeItem(DRAFT_KEY);
        } catch (e) {}
        window.__GK_SESSION_USER__ = null;
    }

    async function setSession(token, user) {
        saveLocalAuth(token, user);
        try {
            var syncRes = await fetch('/auth/session-sync', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Authorization': 'Bearer ' + token,
                    'X-CSRF-TOKEN': getCsrf()
                },
                credentials: 'same-origin'
            });
            var syncJson = await syncRes.json().catch(function () { return null; });
            if (syncJson && syncJson.csrf_token) {
                var meta = document.querySelector('meta[name="csrf-token"]');
                if (meta) meta.setAttribute('content', syncJson.csrf_token);
            }
        } catch (e) {}
    }

    async function logout() {
        if (typeof window.confirm === 'function') {
            if (!window.confirm('Apakah Anda yakin ingin keluar dari akun Griya Kinasih?')) {
                return;
            }
        }
        var u = getUser();
        var wasAdmin = (u && u.role === 'admin') || window.location.pathname.indexOf('/admin') === 0;
        var token = getToken();
        if (token) {
            try {
                await fetch('/api/logout', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Authorization': 'Bearer ' + token
                    }
                });
            } catch (e) {}
        }
        clearLocalAuth();
        try {
            var logoutHeaders = { 'Accept': 'application/json' };
            var csrf = getCsrf();
            var xsrf = getXsrfCookie();
            if (csrf) logoutHeaders['X-CSRF-TOKEN'] = csrf;
            if (xsrf) logoutHeaders['X-XSRF-TOKEN'] = xsrf;
            await fetch('/logout', {
                method: 'POST',
                headers: logoutHeaders,
                credentials: 'same-origin'
            });
        } catch (e) {}
        window.location.href = wasAdmin ? '/login' : '/';
    }

    async function api(path, options) {
        options = options || {};
        var url = path.startsWith('http') || path.startsWith('/api') ? path : '/api' + (path.startsWith('/') ? path : '/' + path);
        var headers = Object.assign({ 'Accept': 'application/json' }, options.headers || {});
        var token = getToken();
        if (token && !headers['Authorization']) {
            headers['Authorization'] = 'Bearer ' + token;
        }

        var method = (options.method || 'GET').toUpperCase();
        var body = options.body;
        if (body && !(body instanceof FormData) && typeof body === 'object') {
            headers['Content-Type'] = 'application/json';
            body = JSON.stringify(body);
        }

        var res = await fetch(url, {
            method: method,
            headers: headers,
            body: body,
            credentials: 'same-origin'
        });

        var json = null;
        var contentType = res.headers.get('content-type') || '';
        if (contentType.indexOf('application/json') !== -1) {
            try {
                json = await res.json();
            } catch (e) {
                json = null;
            }
        }

        if (res.status === 401 && options.clearOn401 !== false && token) {
            // Token expired or revoked
            clearLocalAuth();
        }

        return {
            ok: res.ok && (!json || json.success !== false),
            status: res.status,
            message: (json && json.message) ? json.message : (res.ok ? 'OK' : 'Terjadi kesalahan (' + res.status + ').'),
            data: json && json.data !== undefined ? json.data : json,
            errors: (json && json.data && typeof json.data === 'object' && !Array.isArray(json.data)) ? json.data : (json && json.errors ? json.errors : null),
            raw: json
        };
    }

    async function download(path, fallbackFilename) {
        var url = path.startsWith('http') || path.startsWith('/api') ? path : '/api' + (path.startsWith('/') ? path : '/' + path);
        var headers = {};
        var token = getToken();
        if (token) headers['Authorization'] = 'Bearer ' + token;

        var res = await fetch(url, { headers: headers, credentials: 'same-origin' });
        if (!res.ok) {
            toast('Gagal mengunduh file (HTTP ' + res.status + ').', 'error');
            return false;
        }
        var blob = await res.blob();
        var disp = res.headers.get('content-disposition') || '';
        var match = disp.match(/filename\*?=(?:UTF-8'')?["']?([^"';]+)["']?/i);
        var filename = match ? decodeURIComponent(match[1]) : (fallbackFilename || 'download');

        var link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = filename;
        document.body.appendChild(link);
        link.click();
        setTimeout(function () {
            URL.revokeObjectURL(link.href);
            link.remove();
        }, 500);
        return true;
    }

    function loadMidtransSnap(clientKey, snapUrl) {
        var existing = document.querySelector('script[data-gk-midtrans="1"]');
        if (existing && clientKey && existing.getAttribute('data-client-key') !== clientKey) {
            existing.remove();
            existing = null;
            snapPromise = null;
            try { delete window.snap; } catch (e) { window.snap = undefined; }
        }
        if (window.snap) return Promise.resolve(window.snap);
        if (snapPromise) return snapPromise;
        snapPromise = new Promise(function (resolve, reject) {
            if (!clientKey) {
                snapPromise = null;
                reject(new Error('Midtrans Client Key belum dikonfigurasi.'));
                return;
            }
            if (existing) {
                if (window.snap) {
                    resolve(window.snap);
                    return;
                }
                existing.addEventListener('load', function () { resolve(window.snap); });
                existing.addEventListener('error', function () {
                    snapPromise = null;
                    reject(new Error('Gagal memuat Midtrans Snap JS.'));
                });
                return;
            }
            var s = document.createElement('script');
            s.src = snapUrl || 'https://app.sandbox.midtrans.com/snap/snap.js';
            s.setAttribute('data-client-key', clientKey);
            s.setAttribute('data-gk-midtrans', '1');
            s.onload = function () { resolve(window.snap); };
            s.onerror = function () { snapPromise = null; reject(new Error('Gagal memuat Midtrans Snap JS.')); };
            document.head.appendChild(s);
        });
        return snapPromise;
    }

    async function openMidtransSnap(payment, opts) {
        opts = opts || {};
        if (!payment || !payment.snap_token) {
            if (payment && payment.redirect_url) {
                window.open(payment.redirect_url, '_blank', 'noopener');
                return true;
            }
            toast('Token Midtrans Snap tidak tersedia.', 'error');
            return false;
        }

        var clientKey = opts.clientKey;
        var snapUrl = opts.snapUrl;
        if (!clientKey || !snapUrl) {
            var setRes = await api('/settings?group=payment', { clearOn401: false });
            var dict = (setRes.ok && setRes.data && setRes.data.dictionary) ? setRes.data.dictionary : {};
            clientKey = clientKey || dict.midtrans_client_key;
            snapUrl = snapUrl || dict.midtrans_snap_url;
        }

        try {
            var snapObj = await loadMidtransSnap(clientKey, snapUrl);
            snapObj.pay(payment.snap_token, {
                onSuccess: async function (result) {
                    var syncRes = await api('/payments/' + encodeURIComponent(payment.id) + '/sync', { method: 'POST' });
                    if (typeof opts.onSuccess === 'function') await opts.onSuccess(syncRes, result);
                },
                onPending: async function (result) {
                    var syncRes = await api('/payments/' + encodeURIComponent(payment.id) + '/sync', { method: 'POST' });
                    if (typeof opts.onPending === 'function') await opts.onPending(syncRes, result);
                },
                onError: async function (result) {
                    var syncRes = await api('/payments/' + encodeURIComponent(payment.id) + '/sync', { method: 'POST' });
                    if (typeof opts.onError === 'function') await opts.onError(syncRes, result);
                },
                onClose: async function () {
                    var syncRes = await api('/payments/' + encodeURIComponent(payment.id) + '/sync', { method: 'POST' });
                    if (syncRes && syncRes.ok && syncRes.data) {
                        var st = syncRes.data.status;
                        if (st === 'berhasil' && typeof opts.onSuccess === 'function') {
                            await opts.onSuccess(syncRes);
                            return;
                        }
                        if ((st === 'gagal' || st === 'kedaluwarsa' || st === 'batal') && typeof opts.onError === 'function') {
                            await opts.onError(syncRes);
                            return;
                        }
                    }
                    if (typeof opts.onClose === 'function') {
                        await opts.onClose(syncRes);
                    } else {
                        toast('Popup Midtrans ditutup. Anda dapat melanjutkan pembayaran kapan saja.', 'info');
                    }
                }
            });
            return true;
        } catch (err) {
            if (payment.redirect_url) {
                window.open(payment.redirect_url, '_blank', 'noopener');
                return true;
            }
            toast('Gagal membuka Midtrans Snap.', 'error');
            return false;
        }
    }

    function bindPaymentMethods(containerEl, onSelect) {
        if (!containerEl) return;
        var items = Array.prototype.slice.call(containerEl.querySelectorAll('.payment-method'));
        function selectCard(card) {
            items.forEach(function (m) {
                m.classList.remove('selected');
                m.setAttribute('aria-checked', 'false');
            });
            card.classList.add('selected');
            card.setAttribute('aria-checked', 'true');
            if (typeof onSelect === 'function') onSelect(card.dataset.pref || '');
        }
        items.forEach(function (el) {
            el.setAttribute('role', 'radio');
            el.setAttribute('tabindex', '0');
            el.setAttribute('aria-checked', el.classList.contains('selected') ? 'true' : 'false');
            el.addEventListener('click', function () { selectCard(el); });
            el.addEventListener('keydown', function (e) {
                if (e.key === ' ' || e.key === 'Enter') {
                    e.preventDefault();
                    selectCard(el);
                }
            });
        });
    }

    function esc(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function rupiah(val) {
        var num = Number(val || 0);
        if (isNaN(num)) num = 0;
        return 'Rp' + Math.round(num).toLocaleString('id-ID');
    }

    var MONTHS_ID = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    var MONTHS_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    function parseDate(str) {
        if (!str) return null;
        var s = String(str).trim();
        if (/^\d{4}-\d{2}-\d{2}$/.test(s)) {
            var p = s.split('-');
            return new Date(Number(p[0]), Number(p[1]) - 1, Number(p[2]));
        }
        var d = new Date(s);
        return isNaN(d.getTime()) ? null : d;
    }

    function date(str) {
        var d = parseDate(str);
        if (!d) return '-';
        return d.getDate() + ' ' + MONTHS_ID[d.getMonth()] + ' ' + d.getFullYear();
    }

    function shortDate(str) {
        var d = parseDate(str);
        if (!d) return '-';
        return d.getDate() + ' ' + MONTHS_SHORT[d.getMonth()] + ' ' + d.getFullYear();
    }

    function dateTime(str) {
        var d = parseDate(str);
        if (!d) return '-';
        var hh = String(d.getHours()).padStart(2, '0');
        var mm = String(d.getMinutes()).padStart(2, '0');
        return d.getDate() + ' ' + MONTHS_ID[d.getMonth()] + ' ' + d.getFullYear() + ' · ' + hh + '.' + mm + ' WIB';
    }

    function initials(name) {
        if (!name) return 'GK';
        var parts = String(name).trim().split(/\s+/).filter(Boolean);
        return parts.slice(0, 2).map(function (w) { return w.charAt(0).toUpperCase(); }).join('') || 'GK';
    }

    function storageUrl(path) {
        if (!path) return '';
        var s = String(path);
        if (s.startsWith('http://') || s.startsWith('https://') || s.startsWith('/')) return s;
        return '/storage/' + s.replace(/^\/+/, '');
    }

    function firstError(res) {
        if (res && res.errors && typeof res.errors === 'object') {
            var keys = Object.keys(res.errors);
            if (keys.length && Array.isArray(res.errors[keys[0]]) && res.errors[keys[0]].length) {
                return res.errors[keys[0]][0];
            }
        }
        return (res && res.message) ? res.message : 'Terjadi kesalahan.';
    }

    function toast(message, type) {
        type = type || 'info';
        var existing = document.getElementById('gk-toast-wrap');
        if (!existing) {
            existing = document.createElement('div');
            existing.id = 'gk-toast-wrap';
            existing.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:9999;display:flex;flex-direction:column;gap:8px;max-width:360px;';
            document.body.appendChild(existing);
        }
        var bg = type === 'success' ? '#1f653e' : (type === 'error' ? '#b42318' : '#182230');
        var item = document.createElement('div');
        item.style.cssText = 'background:' + bg + ';color:#fff;padding:12px 16px;border-radius:10px;font-size:13px;font-weight:500;box-shadow:0 8px 24px rgba(0,0,0,0.18);font-family:Poppins,sans-serif;line-height:1.45;';
        item.textContent = message;
        existing.appendChild(item);
        setTimeout(function () {
            item.style.opacity = '0';
            item.style.transition = 'opacity 0.25s';
            setTimeout(function () { item.remove(); }, 260);
        }, 3600);
    }

    function rentalStatusMeta(status) {
        switch (status) {
            case 'pembayaran': return { label: 'Menunggu Pembayaran', cls: 'badge-pending', tab: 'menunggu', bg: '#fff8e1', color: '#92400e', border: '#fcd34d' };
            case 'menunggu': return { label: 'Akan Aktif', cls: 'badge-available', tab: 'akan-aktif', bg: '#eff6ff', color: '#1d4ed8', border: '#bfdbfe' };
            case 'aktif': return { label: 'Aktif', cls: 'badge-available', tab: 'aktif', bg: '#dff5e7', color: '#1f653e', border: '#a7f3d0' };
            case 'selesai': return { label: 'Selesai', cls: 'badge-available', tab: 'selesai', bg: '#f2f4f7', color: '#344054', border: '#d0d5dd' };
            case 'batal': return { label: 'Dibatalkan', cls: 'badge-unavailable', tab: 'kadaluarsa', bg: '#fee4e2', color: '#b42318', border: '#fecaca' };
            case 'dihentikan': return { label: 'Dihentikan', cls: 'badge-unavailable', tab: 'kadaluarsa', bg: '#fee4e2', color: '#b42318', border: '#fecaca' };
            default: return { label: status || '-', cls: 'badge-pending', tab: 'semua', bg: '#f2f4f7', color: '#344054', border: '#d0d5dd' };
        }
    }

    function billStatusMeta(status) {
        switch (status) {
            case 'lunas': return { label: 'Lunas', bg: '#dff5e7', color: '#1f653e', badge: 'paid' };
            case 'terlambat': return { label: 'Terlambat', bg: '#fee4e2', color: '#b42318', badge: 'late' };
            case 'batal': return { label: 'Dibatalkan', bg: '#f2f4f7', color: '#667085', badge: 'cancelled' };
            default: return { label: 'Menunggu Pembayaran', bg: '#fff8e1', color: '#92400e', badge: 'pending' };
        }
    }

    function paymentStatusMeta(status) {
        switch (status) {
            case 'berhasil': return { label: 'Berhasil', bg: '#dff5e7', color: '#1f653e', badge: 'success' };
            case 'gagal': return { label: 'Gagal', bg: '#fee4e2', color: '#b42318', badge: 'failed' };
            case 'kedaluwarsa': return { label: 'Kedaluwarsa', bg: '#fee4e2', color: '#b42318', badge: 'failed' };
            case 'batal': return { label: 'Dibatalkan', bg: '#f2f4f7', color: '#667085', badge: 'failed' };
            default: return { label: 'Pending', bg: '#fff8e1', color: '#92400e', badge: 'pending' };
        }
    }

    function wlStatusMeta(status) {
        switch (status) {
            case 'ditawarkan': return { label: 'Unit Tersedia (Konfirmasi 24 Jam)', short: 'Ditawarkan', bg: '#eff6ff', color: '#1d4ed8' };
            case 'dikonfirmasi': return { label: 'Dikonfirmasi', short: 'Dikonfirmasi', bg: '#dff5e7', color: '#1f653e' };
            case 'kedaluwarsa': return { label: 'Kedaluwarsa', short: 'Kedaluwarsa', bg: '#fee4e2', color: '#b42318' };
            case 'batal': return { label: 'Dibatalkan', short: 'Dibatalkan', bg: '#f2f4f7', color: '#667085' };
            default: return { label: 'Menunggu tersedia', short: 'Menunggu', bg: '#fff8e1', color: '#92400e' };
        }
    }

    function propertyCardHtml(p) {
        var isKos = p.type === 'kos';
        var accent = isKos ? 'kos' : 'ruko';
        var availUnits = p.available_units !== undefined ? Number(p.available_units) : Math.max(0, Number(p.unit || 0) - Number(p.occupied_unit || 0));
        var isAvailable = p.status === 'tersedia' && availUnits > 0;
        var imgUrl = (p.images && p.images.length) ? (p.images[0].image_url || storageUrl(p.images[0].image_path)) : '';
        var durLabel = p.duration === 'tahunan' ? '/ tahun' : '/ bulan';
        var priceText = rupiah(p.price) + ' ' + durLabel;
        var detailUrl = '/properti/' + encodeURIComponent(p.id);

        var badgeHtml = isAvailable
            ? '<span class="badge badge-available"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m9 12 2 2 4-4"></path></svg>Tersedia (' + availUnits + ' unit)</span>'
            : '<span class="badge badge-unavailable"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#d92d20" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><path d="m15 9-6 6"></path><path d="m9 9 6 6"></path></svg>' + (p.status === 'perlu_pemeriksaan' ? 'Perlu Pemeriksaan' : 'Belum tersedia') + '</span>';

        var facHtml = '';
        if (Array.isArray(p.facilities) && p.facilities.length) {
            facHtml = p.facilities.slice(0, 3).map(function (f) {
                return '<span><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"></path><circle cx="12" cy="12" r="10"></circle></svg>' + esc(f.name) + '</span>';
            }).join('');
        } else {
            facHtml = '<span style="color:#667085">Info fasilitas di detail</span>';
        }

        var btnHtml = isAvailable
            ? '<a href="' + detailUrl + '" class="card-btn ' + accent + '" style="display:flex;align-items:center;justify-content:center;text-decoration:none">Lihat Detail</a>'
            : '<div class="card-btn-split"><a href="' + detailUrl + '" class="card-btn ' + accent + '" style="display:flex;align-items:center;justify-content:center;text-decoration:none">Lihat Detail</a><button type="button" class="card-btn card-btn-outline" data-wl-id="' + esc(p.id) + '" data-wl-name="' + esc(p.name || '') + '" onclick="GK.joinWaitingList(this.dataset.wlId, this.dataset.wlName)" style="display:flex;align-items:center;justify-content:center;cursor:pointer">Waiting List</button></div>';

        var imgStyle = imgUrl ? 'background-image:url(\'' + esc(imgUrl) + '\');background-size:cover;background-position:center;' : '';

        return '<div class="card">' +
            '<div class="card-img" style="' + imgStyle + '">' + badgeHtml + '</div>' +
            '<div class="card-body">' +
                '<div class="card-type">' + esc(isKos ? 'Kos' : 'Ruko') + ' · ' + esc(p.address || 'Griya Kinasih') + '</div>' +
                '<div class="card-name">' + esc(p.name) + '</div>' +
                '<div class="card-price ' + accent + '">' + esc(priceText) + '</div>' +
                '<div class="card-facilities">' + facHtml + '</div>' +
                btnHtml +
            '</div>' +
        '</div>';
    }

    async function joinWaitingList(propertyId, propertyName) {
        var token = getToken();
        if (!token) {
            toast('Silakan login terlebih dahulu untuk mendaftar Waiting List.', 'info');
            window.location.href = '/login?redirect=' + encodeURIComponent(window.location.pathname);
            return;
        }
        var targetLabel = propertyName ? ('properti "' + propertyName + '"') : 'properti ini';
        if (!window.confirm('Konfirmasi pendaftaran Waiting List:\nApakah Anda yakin ingin masuk ke antrean Waiting List untuk ' + targetLabel + '?')) {
            return;
        }
        var res = await api('/waiting-lists', { method: 'POST', body: { property_id: propertyId } });
        if (res.ok) {
            toast('Berhasil masuk ke Waiting List!', 'success');
            setTimeout(function () { window.location.href = '/waiting-list'; }, 600);
        } else {
            toast(firstError(res), 'error');
        }
    }

    function getDraft() {
        try {
            var raw = window.sessionStorage.getItem(DRAFT_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (e) { return null; }
    }

    function setDraft(draft) {
        try {
            window.sessionStorage.setItem(DRAFT_KEY, JSON.stringify(draft));
        } catch (e) {}
    }

    async function getContactSettings() {
        if (contactPromise) return contactPromise;
        contactPromise = api('/settings?group=contact', { clearOn401: false }).then(function (res) {
            if (res.ok && res.data && res.data.dictionary) return res.data.dictionary;
            return {};
        }).catch(function () { return {}; });
        return contactPromise;
    }

    function parseMapCoordinates(mapsUrl) {
        if (typeof mapsUrl !== 'string' || !mapsUrl.trim()) {
            return { lat: DEFAULT_COORDS.lat, lng: DEFAULT_COORDS.lng, isFallback: true };
        }
        var patterns = [
            /[?&](?:q|ll|query|center)=(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/,
            /@(-?\d+(?:\.\d+)?),(-?\d+(?:\.\d+)?)/,
            /!3d(-?\d+(?:\.\d+)?)!4d(-?\d+(?:\.\d+)?)/,
            /(-?\d+(?:\.\d+)?)\s*,\s*(-?\d+(?:\.\d+)?)/
        ];
        for (var i = 0; i < patterns.length; i++) {
            var m = mapsUrl.match(patterns[i]);
            if (m) {
                var lat = parseFloat(m[1]);
                var lng = parseFloat(m[2]);
                if (isFinite(lat) && isFinite(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
                    return { lat: lat, lng: lng, isFallback: false };
                }
            }
        }
        return { lat: DEFAULT_COORDS.lat, lng: DEFAULT_COORDS.lng, isFallback: true };
    }

    function ensureLeafletCss() {
        if (!document.getElementById('gk-leaflet-css')) {
            var link = document.createElement('link');
            link.id = 'gk-leaflet-css';
            link.rel = 'stylesheet';
            link.href = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css';
            document.head.appendChild(link);
        }
    }

    function loadLeaflet() {
        ensureLeafletCss();
        if (window.L) return Promise.resolve(window.L);
        if (leafletPromise) return leafletPromise;

        leafletPromise = new Promise(function (resolve, reject) {
            var existing = document.getElementById('gk-leaflet-js');
            if (existing) {
                existing.addEventListener('load', function () {
                    if (window.L) resolve(window.L);
                    else reject(new Error('Leaflet failed to initialize'));
                });
                existing.addEventListener('error', function () {
                    leafletPromise = null;
                    reject(new Error('Leaflet script failed to load'));
                });
                return;
            }
            var script = document.createElement('script');
            script.id = 'gk-leaflet-js';
            script.src = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js';
            script.async = true;
            script.onload = function () {
                if (window.L) resolve(window.L);
                else {
                    leafletPromise = null;
                    reject(new Error('Leaflet global missing'));
                }
            };
            script.onerror = function () {
                leafletPromise = null;
                reject(new Error('Gagal memuat Leaflet'));
            };
            document.head.appendChild(script);
        });

        return leafletPromise;
    }

    function destroyLocationMap(containerEl) {
        if (!containerEl) return;
        if (containerEl._gkLeafletMap) {
            try {
                containerEl._gkLeafletMap.remove();
            } catch (e) {}
            containerEl._gkLeafletMap = null;
        }
        activeMaps = activeMaps.filter(function (entry) {
            return entry.el !== containerEl;
        });
    }

    function cleanupAllMaps() {
        activeMaps.slice().forEach(function (entry) {
            var el = entry.el;
            try {
                if (entry.map) entry.map.remove();
            } catch (e) {}
            if (el) {
                el._gkLeafletMap = null;
                el.classList.remove('has-leaflet');
                el.innerHTML = '<span style="font-size:14px;font-weight:600;color:#1f653e">Memuat peta lokasi...</span>';
                var pageRoot = el.closest ? el.closest('[data-page]') : null;
                if (pageRoot) pageRoot.removeAttribute('data-gk-init');
            }
        });
        activeMaps = [];
    }

    async function renderLocationMap(containerEl, contact) {
        if (!containerEl) return;
        destroyLocationMap(containerEl);

        contact = contact || {};
        var name = contact.contact_name || 'Griya Kinasih';
        var address = contact.contact_address || 'Jl. MT Haryono, RT.09/RW.02, Kaumanbaru, Kecamatan Brebes, Kabupaten Brebes, Jawa Tengah 52212';
        var coords = parseMapCoordinates(contact.maps_url);
        var mapsUrl = contact.maps_url || ('https://maps.google.com/?q=' + coords.lat + ',' + coords.lng);

        var L;
        try {
            L = await loadLeaflet();
        } catch (err) {
            if (!document.body.contains(containerEl)) return;
            containerEl.classList.remove('has-leaflet');
            containerEl.innerHTML =
                '<div style="text-align:center;padding:24px">' +
                    '<div style="font-size:15px;font-weight:600;color:#1f653e;margin-bottom:8px">' + esc(name) + '</div>' +
                    '<p style="font-size:12px;color:#475467;margin-bottom:14px;max-width:340px">' + esc(address) + '</p>' +
                    '<a href="' + esc(mapsUrl) + '" target="_blank" rel="noopener noreferrer" class="btn-primary" style="text-decoration:none;height:40px;padding:0 16px;font-size:13px">Buka Lokasi di Google Maps</a>' +
                '</div>';
            return;
        }

        if (!document.body.contains(containerEl)) return;

        containerEl.classList.add('has-leaflet');
        containerEl.setAttribute('role', 'region');
        containerEl.setAttribute('aria-label', 'Peta interaktif lokasi ' + name);
        containerEl.innerHTML =
            '<div class="gk-leaflet-canvas"></div>' +
            '<a class="gk-map-external-btn" href="' + esc(mapsUrl) + '" target="_blank" rel="noopener noreferrer">Buka di Google Maps</a>';

        var canvasEl = containerEl.querySelector('.gk-leaflet-canvas');
        var map = L.map(canvasEl, {
            center: [coords.lat, coords.lng],
            zoom: 16,
            scrollWheelZoom: false,
            zoomControl: true
        });

        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer">OpenStreetMap</a>'
        }).addTo(map);

        var pinIcon = L.divIcon({
            className: 'gk-leaflet-pin-wrap',
            html: '<div class="gk-leaflet-pin" aria-hidden="true"><svg width="32" height="40" viewBox="0 0 32 40" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M16 1C7.716 1 1 7.716 1 16C1 26.5 16 39 16 39C16 39 31 26.5 31 16C31 7.716 24.284 1 16 1Z" fill="#1F653E" stroke="#FFFFFF" stroke-width="2"/><circle cx="16" cy="16" r="5.5" fill="#FFFFFF"/></svg></div>',
            iconSize: [32, 40],
            iconAnchor: [16, 40],
            popupAnchor: [0, -36]
        });

        var marker = L.marker([coords.lat, coords.lng], {
            icon: pinIcon,
            title: name,
            alt: 'Pin lokasi ' + name
        }).addTo(map);

        var popupHtml =
            '<div class="gk-map-popup-title">' + esc(name) + '</div>' +
            '<div class="gk-map-popup-addr">' + esc(address) + '</div>' +
            '<a class="gk-map-popup-link" href="' + esc(mapsUrl) + '" target="_blank" rel="noopener noreferrer">Buka di Google Maps</a>';

        marker.bindPopup(popupHtml);

        map.on('click', function () {
            map.scrollWheelZoom.enable();
        });
        map.on('focus', function () {
            map.scrollWheelZoom.enable();
        });
        map.on('mouseout', function () {
            map.scrollWheelZoom.disable();
        });

        containerEl._gkLeafletMap = map;
        activeMaps.push({ el: containerEl, map: map });

        setTimeout(function () {
            if (containerEl._gkLeafletMap === map) {
                map.invalidateSize();
            }
        }, 150);
    }

    async function hydrateNavbar() {
        var guestEl = document.getElementById('gk-nav-guest');
        var userEl = document.getElementById('gk-nav-user');
        if (!guestEl && !userEl) return;

        var token = getToken();
        var user = getUser();

        if (!token && !user) {
            if (guestEl) guestEl.style.display = 'inline-flex';
            if (userEl) userEl.style.display = 'none';
            return;
        }

        if (guestEl) guestEl.style.display = 'none';
        if (userEl) userEl.style.display = 'flex';

        var avatarEl = document.getElementById('gk-nav-avatar');
        if (avatarEl && user) {
            if (user.avatar) {
                avatarEl.innerHTML = '<img src="' + esc(user.avatar) + '" alt="' + esc(user.name || 'Profil') + '" referrerpolicy="no-referrer" style="width:100%;height:100%;object-fit:cover;border-radius:50%">';
            } else {
                avatarEl.textContent = initials(user.name);
            }
            avatarEl.title = user.name || 'Profil';
        }

        var nameEl = document.getElementById('gk-nav-user-name');
        if (nameEl && user) nameEl.textContent = user.name || 'Akun';
        var ddNameEl = document.getElementById('gk-nav-dd-name');
        if (ddNameEl && user) ddNameEl.textContent = user.name || 'Akun';
        var ddEmailEl = document.getElementById('gk-nav-dd-email');
        if (ddEmailEl && user) ddEmailEl.textContent = user.email || '';

        var adminLink = document.getElementById('gk-nav-admin-link');
        if (adminLink) {
            adminLink.style.display = (user && user.role === 'admin') ? 'inline-flex' : 'none';
        }
        var ddAdmin = document.getElementById('gk-nav-dd-admin');
        if (ddAdmin) {
            ddAdmin.style.display = (user && user.role === 'admin') ? 'block' : 'none';
        }

        if (token) {
            var res = await api('/system-notifications?is_read=false&per_page=5', { clearOn401: false });
            if (res.ok && res.data) {
                var items = res.data.data || [];
                var totalUnread = (res.data.meta && res.data.meta.total !== undefined) ? res.data.meta.total : items.length;
                updateNavbarNotifUI(items, totalUnread);
            }
        }
    }

    function updateNavbarNotifUI(items, totalUnread) {
        var badge = document.getElementById('notifBadge');
        var countEl = document.getElementById('notifDdCount');
        var listEl = document.getElementById('gk-notif-dd-list');
        var sidebarBadge = document.getElementById('gk-sidebar-notif-badge');

        if (badge) {
            badge.textContent = totalUnread;
            badge.style.display = totalUnread > 0 ? 'inline-flex' : 'none';
        }
        if (sidebarBadge) {
            sidebarBadge.textContent = totalUnread;
            sidebarBadge.style.display = totalUnread > 0 ? 'inline-flex' : 'none';
        }
        if (countEl) {
            countEl.textContent = totalUnread + ' notifikasi belum dibaca';
        }
        if (listEl) {
            if (!items || !items.length) {
                listEl.innerHTML = '<div style="padding:20px 12px;text-align:center;color:#667085;font-size:12px">Tidak ada notifikasi belum dibaca.</div>';
                return;
            }
            listEl.innerHTML = items.map(function (n) {
                var linkHref = n.rental_id || (n.rental && n.rental.id) ? '/detail-booking/' + encodeURIComponent(n.rental_id || n.rental.id) : '/notifikasi';
                return '<div class="notif-dd-item">' +
                    '<div class="notif-dd-item-title">' + esc(n.title) + '</div>' +
                    (n.is_read ? '' : '<div class="notif-dd-unread-label">Belum dibaca</div>') +
                    '<div class="notif-dd-item-text">' + esc(n.message) + '</div>' +
                    '<div class="notif-dd-item-time">' + esc(dateTime(n.created_at)) + '</div>' +
                    '<a href="' + linkHref + '" class="notif-dd-item-btn">Lihat Detail</a>' +
                '</div>';
            }).join('');
        }
    }

    async function markAllNotifRead() {
        var res = await api('/system-notifications/read-all', { method: 'PATCH' });
        if (res.ok) {
            updateNavbarNotifUI([], 0);
            toast('Semua notifikasi ditandai dibaca.', 'success');
        }
    }

    async function hydrateFooter() {
        var waLink = document.getElementById('gk-footer-wa');
        var mailLink = document.getElementById('gk-footer-mail');
        var mapLink = document.getElementById('gk-footer-map');
        var addrTxt = document.getElementById('gk-footer-addr-text');
        var waTxt = document.getElementById('gk-footer-wa-text');
        var mailTxt = document.getElementById('gk-footer-mail-text');
        if (!waLink && !mailLink && !mapLink) return;

        var d = await getContactSettings();
        if (addrTxt) {
            addrTxt.textContent = d.contact_address || 'Alamat belum diatur';
        }
        if (waTxt) {
            waTxt.textContent = d.contact_phone || '-';
        }
        if (mailTxt) {
            mailTxt.textContent = d.contact_email || '-';
        }
        if (waLink && d.contact_phone) {
            var digits = String(d.contact_phone).replace(/[^0-9]/g, '');
            if (digits.startsWith('0')) digits = '62' + digits.slice(1);
            waLink.href = 'https://wa.me/' + digits;
        }
        if (mailLink && d.contact_email) {
            mailLink.href = 'mailto:' + d.contact_email;
        }
        if (mapLink && d.maps_url) {
            mapLink.href = d.maps_url;
        }
    }

    function hydrateAdminHeader() {
        var user = getUser();
        if (!user) return;
        var av = document.getElementById('gk-admin-avatar');
        var nm = document.getElementById('gk-admin-name');
        if (av) av.textContent = initials(user.name);
        if (nm) nm.textContent = user.name || 'Admin Griya Kinasih';
    }

    function onPage(selector, fn) {
        pageHooks.push({ selector: selector, fn: fn });
    }

    function runPageHooks() {
        hydrateNavbar();
        hydrateFooter();
        hydrateAdminHeader();

        pageHooks.forEach(function (h) {
            var el = document.querySelector(h.selector);
            if (!el || el.dataset.gkInit === '1') return;
            el.dataset.gkInit = '1';
            try {
                h.fn(el);
            } catch (err) {
                console.error('GK page init error (' + h.selector + '):', err);
            }
        });
    }

    if (!window._gkBootstrapped) {
        window._gkBootstrapped = true;
        document.addEventListener('DOMContentLoaded', runPageHooks);
        document.addEventListener('turbo:load', runPageHooks);
        document.addEventListener('turbo:before-cache', cleanupAllMaps);
    }

    window.GK = {
        getToken: getToken,
        getUser: getUser,
        setSession: setSession,
        saveLocalAuth: saveLocalAuth,
        clearLocalAuth: clearLocalAuth,
        logout: logout,
        api: api,
        download: download,
        loadMidtransSnap: loadMidtransSnap,
        openMidtransSnap: openMidtransSnap,
        bindPaymentMethods: bindPaymentMethods,
        esc: esc,
        rupiah: rupiah,
        date: date,
        shortDate: shortDate,
        dateTime: dateTime,
        initials: initials,
        storageUrl: storageUrl,
        firstError: firstError,
        toast: toast,
        rentalStatusMeta: rentalStatusMeta,
        billStatusMeta: billStatusMeta,
        paymentStatusMeta: paymentStatusMeta,
        wlStatusMeta: wlStatusMeta,
        propertyCardHtml: propertyCardHtml,
        joinWaitingList: joinWaitingList,
        getDraft: getDraft,
        setDraft: setDraft,
        getContactSettings: getContactSettings,
        parseMapCoordinates: parseMapCoordinates,
        renderLocationMap: renderLocationMap,
        hydrateNavbar: hydrateNavbar,
        markAllNotifRead: markAllNotifRead,
        onPage: onPage
    };
})(window, document);
