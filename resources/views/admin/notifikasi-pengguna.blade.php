@extends('layouts.admin')
@section('title','Kanal Notifikasi WhatsApp - Admin Griya Kinasih')

@section('content')
<div id="gk-admin-notif-kanal">
    <div class="admin-header-flex">
        <div>
            <div class="admin-page-label">ADMIN</div>
            <h1 class="admin-page-title">Kanal &amp; Status WhatsApp</h1>
            <p class="admin-page-sub">Pengiriman notifikasi sistem berjalan langsung melalui website dan bot WhatsApp (OpenWA) sesuai toggle di Pengaturan.</p>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-self:flex-start">
            <a href="{{ route('admin.notifikasi') }}" class="btn-admin-outline" style="text-decoration:none">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                Kelola Notifikasi
            </a>
            <a href="{{ route('admin.pengaturan') }}" class="btn-admin-outline" style="text-decoration:none">Atur Toggle di Pengaturan</a>
            <button type="button" class="btn-admin-primary" onclick="openModal('modal-pratinjau')">Pratinjau pesan WhatsApp</button>
        </div>
    </div>

    {{-- Status Gateway & Toggle OpenWA --}}
    <div style="border:1px solid #eceef2;border-radius:12px;background:#fff;padding:18px 22px;margin-top:12px">
        <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap">
            <div>
                <div style="font-size:14px;font-weight:600;color:#182230">Status Integrasi Bot WhatsApp (OpenWA)</div>
                <div id="gk-nk-gateway-summary" style="font-size:13px;color:#475467;margin-top:4px">Memeriksa koneksi OpenWA dan konfigurasi toggle...</div>
            </div>
            <span id="gk-nk-gateway-badge" style="display:inline-flex;align-items:center;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:600;background:#f2f4f7;color:#475467">Memeriksa...</span>
        </div>

        <div id="gk-nk-toggle-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:12px;margin-top:16px">
            <div style="border:1px solid #eceef2;border-radius:10px;padding:12px 14px">
                <div style="font-size:12px;color:#667085">Pembayaran (notify_payment)</div>
                <div id="gk-nk-t-payment" style="font-size:13px;font-weight:600;color:#182230;margin-top:4px">-</div>
            </div>
            <div style="border:1px solid #eceef2;border-radius:10px;padding:12px 14px">
                <div style="font-size:12px;color:#667085">Tagihan (notify_bill)</div>
                <div id="gk-nk-t-bill" style="font-size:13px;font-weight:600;color:#182230;margin-top:4px">-</div>
            </div>
            <div style="border:1px solid #eceef2;border-radius:10px;padding:12px 14px">
                <div style="font-size:12px;color:#667085">Masa Sewa (notify_rental_expiry)</div>
                <div id="gk-nk-t-rental" style="font-size:13px;font-weight:600;color:#182230;margin-top:4px">-</div>
            </div>
            <div style="border:1px solid #eceef2;border-radius:10px;padding:12px 14px">
                <div style="font-size:12px;color:#667085">Waiting List (notify_waiting_list)</div>
                <div id="gk-nk-t-wl" style="font-size:13px;font-weight:600;color:#182230;margin-top:4px">-</div>
            </div>
        </div>
    </div>

    {{-- Table: Pemicu aktivitas --}}
    <div style="border:1px solid #eceef2;border-radius:12px;background:#fff;overflow:hidden;margin-top:20px">
        <div style="padding:18px 22px 14px;border-bottom:1px solid #eceef2">
            <div style="font-size:15px;font-weight:600;color:#182230">Pemicu aktivitas dan aturan pengiriman OpenWA</div>
        </div>
        <div style="overflow-x:auto">
            <table style="width:100%;border-collapse:collapse;font-size:13px">
                <thead>
                    <tr style="border-bottom:1px solid #eceef2">
                        <th style="text-align:left;padding:11px 22px;font-weight:500;color:#667085;width:28%">Aktivitas sistem</th>
                        <th style="text-align:left;padding:11px 16px;font-weight:500;color:#667085;width:12%">Website</th>
                        <th style="text-align:left;padding:11px 16px;font-weight:500;color:#667085;width:16%">WhatsApp (OpenWA)</th>
                        <th style="text-align:left;padding:11px 16px;font-weight:500;color:#667085">Toggle Pengaturan &amp; Aturan</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                    $rows = [
                        ['Booking dibuat / dikonfirmasi', 'Disimpan', 'Aktif (OpenWA)', 'Dikontrol oleh toggle notify_payment; dikirim langsung ke nomor WA pengguna.'],
                        ['Pembayaran berhasil / gagal / kedaluwarsa', 'Disimpan', 'Aktif (OpenWA)', 'Dikontrol oleh toggle notify_payment; hanya dikirim sesuai hasil transaksi.'],
                        ['Tagihan diterbitkan / pengingat / jatuh tempo', 'Disimpan', 'Aktif (OpenWA)', 'Dikontrol oleh toggle notify_bill; mencakup pengingat manual & otomatis.'],
                        ['Sewaan mulai aktif / selesai / dihentikan', 'Disimpan', 'Aktif (OpenWA)', 'Dikontrol oleh toggle notify_rental_expiry; dikirim ke penyewa terkait.'],
                        ['Daftar waiting list / unit tersedia / kedaluwarsa', 'Disimpan', 'Aktif (OpenWA)', 'Dikontrol oleh toggle notify_waiting_list; termasuk tombol Notifikasi Admin.'],
                        ['Pengumuman manual per segmen', 'Disimpan', 'Aktif (OpenWA)', 'Mengikuti toggle utama openwa_enabled; dikirim ke pengguna dengan nomor WA aktif.'],
                    ];
                    @endphp
                    @foreach($rows as $i => $row)
                    <tr style="border-bottom:1px solid #f2f4f7{{ $i === count($rows)-1 ? ';border-bottom:none' : '' }}">
                        <td style="padding:13px 22px;color:#182230">{{ $row[0] }}</td>
                        <td style="padding:13px 16px;color:#475467">{{ $row[1] }}</td>
                        <td style="padding:13px 16px;color:#1f653e;font-weight:600">{{ $row[2] }}</td>
                        <td style="padding:13px 16px;color:#475467">{{ $row[3] }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    {{-- Penjelasan kanal pengiriman --}}
    <div style="border:1px solid #eceef2;border-radius:12px;background:#fff;padding:20px 22px;margin-top:16px">
        <div style="font-size:15px;font-weight:600;color:#182230;margin-bottom:10px">Mekanisme pengiriman OpenWA &amp; privasi akun</div>
        <div style="font-size:13px;color:#475467;line-height:1.7">
            Setiap pesan dikirim langsung secara sinkron melalui REST API OpenWA ke nomor WhatsApp terverifikasi milik pengguna (mendukung format @c.us dan resolusi otomatis @lid pada OpenWA v5). Jika salah satu toggle dimatikan di Pengaturan Admin, notifikasi website tetap tercatat namun pengiriman pesan WhatsApp untuk kategori tersebut otomatis dilewati.
        </div>
    </div>

    {{-- Modal Pratinjau Pesan WhatsApp --}}
    <div class="modal-overlay" id="modal-pratinjau" onclick="if(event.target===this)closeModal('modal-pratinjau')">
        <div onclick="event.stopPropagation()" style="width:100%;max-width:540px;background:#f9fafb;border-radius:16px;box-shadow:0 20px 50px rgba(16,24,40,.2);overflow:hidden">
            <div style="background:#fff;margin:20px;border-radius:12px;border:1px solid #eceef2;padding:24px 26px">
                <div style="font-size:12px;font-weight:800;color:#1f653e;letter-spacing:.6px;margin-bottom:10px">PRATINJAU PESAN WHATSAPP BOT (OPENWA)</div>
                <div style="background:#f3fbf6;border:1px solid #d5e6dc;border-radius:10px;padding:18px 20px;font-size:13px;color:#182230;line-height:1.7">
                    <p style="margin:0 0 10px"><strong>Pengingat Pembayaran Tagihan: BIL-XXXXXX</strong></p>
                    <p style="margin:0 0 10px">Halo <strong>Nama Penyewa</strong>,</p>
                    <p style="margin:0 0 12px">Ini adalah pengingat untuk pembayaran tagihan sewa Kos Griya Kinasih sebesar Rp1.200.000 dengan batas waktu pembayaran terdekat. Silakan segera lakukan pembayaran melalui aplikasi.</p>
                    <p style="margin:0;color:#667085;font-size:12px">---<br><em>Pesan otomatis dari Sistem Griya Kinasih</em></p>
                </div>
            </div>
            <div style="padding:0 20px 20px">
                <button type="button" onclick="closeModal('modal-pratinjau')" class="btn-admin-outline" style="font-size:13px">Tutup pratinjau</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('js')
<script>
(function () {
    GK.onPage('#gk-admin-notif-kanal', async function () {
        var summaryEl = document.getElementById('gk-nk-gateway-summary');
        var badgeEl = document.getElementById('gk-nk-gateway-badge');

        function setToggleLabel(id, active, masterOn) {
            var el = document.getElementById(id);
            if (!el) return;
            if (!masterOn) {
                el.textContent = 'Nonaktif (OpenWA Mati)';
                el.style.color = '#b42318';
                return;
            }
            el.textContent = active ? 'Aktif (Kirim ke OpenWA)' : 'Dimatikan Admin';
            el.style.color = active ? '#1f653e' : '#b42318';
        }

        var res = await GK.api('/settings/whatsapp-status');
        if (!res.ok || !res.data) {
            summaryEl.textContent = GK.firstError(res);
            badgeEl.textContent = 'Gagal Memuat';
            return;
        }

        var d = res.data;
        var t = d.notification_toggles || {};
        var masterOn = t.openwa_enabled !== false;
        var botNum = (d.details && d.details.bot_number) ? ('Nomor Bot: ' + d.details.bot_number) : 'Nomor Bot belum terdeteksi';

        if (!masterOn) {
            summaryEl.textContent = 'Toggle "Aktifkan Open WA" di Pengaturan sedang dimatikan. Tidak ada pesan WhatsApp yang dikirim.';
            badgeEl.textContent = 'OpenWA Nonaktif';
            badgeEl.style.background = '#fef2f2';
            badgeEl.style.color = '#b42318';
        } else if (d.connected) {
            summaryEl.textContent = 'Bot OpenWA terhubung dan siap mengirim pesan otomatis (' + botNum + ').';
            badgeEl.textContent = 'Terhubung (READY)';
            badgeEl.style.background = '#ecfdf3';
            badgeEl.style.color = '#1f653e';
        } else {
            summaryEl.textContent = 'Server OpenWA belum READY (' + (d.status || d.error || 'Terputus') + '). Pastikan server OpenWA aktif di localhost:8080.';
            badgeEl.textContent = 'Terputus';
            badgeEl.style.background = '#fff8e1';
            badgeEl.style.color = '#92400e';
        }

        setToggleLabel('gk-nk-t-payment', t.notify_payment !== false, masterOn);
        setToggleLabel('gk-nk-t-bill', t.notify_bill !== false, masterOn);
        setToggleLabel('gk-nk-t-rental', t.notify_rental_expiry !== false, masterOn);
        setToggleLabel('gk-nk-t-wl', t.notify_waiting_list !== false, masterOn);
    });
})();
</script>
@endpush
