@extends('layouts.admin')
@section('title','Notifikasi Pengguna - Admin Griya Kinasih')

@section('content')
<div class="admin-header-flex">
    <div>
        <div class="admin-page-label">ADMIN</div>
        <h1 class="admin-page-title">Notifikasi Pengguna</h1>
        <p class="admin-page-sub">Alur aktivitas yang sama untuk website dan email. Data hanya ditujukan kepada pemilik akun terkait.</p>
    </div>
    <div style="display:flex;gap:10px;flex-wrap:wrap;align-self:flex-start">
        <a href="{{ route('admin.notifikasi') }}" class="btn-admin-outline" style="text-decoration:none">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
            Kelola Notifikasi
        </a>
        <button class="btn-admin-primary" onclick="openModal('modal-pratinjau')">Pratinjau email</button>
    </div>
</div>

{{-- Info: Email belum diintegrasikan --}}
<div style="margin-top:8px">
    <div style="font-size:14px;font-weight:600;color:#1f653e">Email belum diintegrasikan</div>
    <div style="font-size:13px;color:#475467;margin-top:5px;line-height:1.6">Rancangan alur tersedia. Tidak ada email yang benar-benar dikirim oleh prototipe ini. Notifikasi website tetap tersimpan terlepas dari status email.</div>
</div>

{{-- Table: Pemicu aktivitas --}}
<div style="border:1px solid #eceef2;border-radius:12px;background:#fff;overflow:hidden;margin-top:20px">
    <div style="padding:18px 22px 14px;border-bottom:1px solid #eceef2">
        <div style="font-size:15px;font-weight:600;color:#182230">Pemicu aktivitas dan aturan pengiriman</div>
    </div>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead>
                <tr style="border-bottom:1px solid #eceef2">
                    <th style="text-align:left;padding:11px 22px;font-weight:500;color:#667085;width:30%">Aktivitas sistem</th>
                    <th style="text-align:left;padding:11px 16px;font-weight:500;color:#667085;width:12%">Website</th>
                    <th style="text-align:left;padding:11px 16px;font-weight:500;color:#667085;width:12%">Email</th>
                    <th style="text-align:left;padding:11px 16px;font-weight:500;color:#667085">Kondisi &amp; pencegahan duplikat</th>
                </tr>
            </thead>
            <tbody>
                @php
                $rows = [
                    ['Booking dibuat / dikonfirmasi', 'Disimpan', 'Direncanakan', 'Hanya setelah status booking berubah.'],
                    ['Batas bayar booking / kedaluwarsa', 'Disimpan', 'Direncanakan', 'Pengingat sebelum batas; berhenti setelah lunas/kedaluwarsa.'],
                    ['Tagihan diterbitkan', 'Disimpan', 'Direncanakan', 'Tagihan valid milik penyewa; satu kali per ID tagihan.'],
                    ['Tagihan mendekati jatuh tempo', 'Disimpan', 'Direncanakan', 'Mengikuti jatuh tempo; hanya tagihan belum lunas.'],
                    ['Pembayaran berhasil / gagal', 'Disimpan', 'Direncanakan', 'Sesuai hasil transaksi terverifikasi, bukan klik tombol.'],
                    ['Sewaan dimulai / aktif', 'Disimpan', 'Direncanakan', 'Sesuai tanggal mulai dan status sewa tercatat.'],
                    ['Sewaan akan berakhir / selesai', 'Disimpan', 'Direncanakan', 'Sesuai tanggal akhir; satu pengingat per periode.'],
                    ['Waiting list tersedia', 'Disimpan', 'Direncanakan', 'Hanya akun yang menunggu properti terkait.'],
                ];
                @endphp
                @foreach($rows as $i => $row)
                <tr style="border-bottom:1px solid #f2f4f7{{ $i === count($rows)-1 ? ';border-bottom:none' : '' }}">
                    <td style="padding:13px 22px;color:#182230">{{ $row[0] }}</td>
                    <td style="padding:13px 16px;color:#475467">{{ $row[1] }}</td>
                    <td style="padding:13px 16px;color:#475467">{{ $row[2] }}</td>
                    <td style="padding:13px 16px;color:#475467">{{ $row[3] }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Riwayat kanal contoh --}}
<div style="border:1px solid #eceef2;border-radius:12px;background:#fff;padding:20px 22px;margin-top:16px">
    <div style="font-size:15px;font-weight:600;color:#182230;margin-bottom:14px">Riwayat kanal — contoh rancangan</div>
    <div style="font-size:13px;font-weight:600;color:#182230">Peristiwa: tagihan Kos Tipe A · 1–31 Oktober 2026 · Akun: Hanivia</div>
    <div style="font-size:13px;color:#475467;margin-top:8px;line-height:1.7">
        Website: tersimpan pada akun terkait &nbsp;•&nbsp; Email: belum diintegrasikan &nbsp;•&nbsp; Belum ada waktu pengiriman email
    </div>
    <div style="font-size:13px;color:#475467;margin-top:8px;line-height:1.6">
        Satu peristiwa menghasilkan satu notifikasi website dan satu tugas email. Kunci unik: akun + jenis aktivitas + ID referensi + periode pengingat.
    </div>
</div>

{{-- Keamanan dan kegagalan --}}
<div style="border:1px solid #eceef2;border-radius:12px;background:#fff;padding:20px 22px;margin-top:16px">
    <div style="font-size:15px;font-weight:600;color:#182230;margin-bottom:10px">Keamanan dan kegagalan pengiriman</div>
    <div style="font-size:13px;color:#475467;line-height:1.7">
        Penerima memakai email terdaftar pada akun. Riwayat pengguna tidak menampilkan log internal admin atau akun lain. Simpan status email: menunggu, terkirim, atau gagal beserta waktu dan percobaan; kirim ulang hanya pekerjaan gagal tanpa membuat notifikasi website ganda.
    </div>
</div>

{{-- Modal Pratinjau Email --}}
<div class="modal-overlay" id="modal-pratinjau" style="display:none" onclick="if(event.target===this)closeModal('modal-pratinjau')">
    <div onclick="event.stopPropagation()" style="width:100%;max-width:580px;background:#f9fafb;border-radius:16px;box-shadow:0 20px 50px rgba(16,24,40,.2);overflow:hidden">
        {{-- Email preview card --}}
        <div style="background:#fff;margin:20px;border-radius:12px;border:1px solid #eceef2;padding:28px 30px">
            {{-- Logo --}}
            <div style="font-size:13px;font-weight:800;color:#182230;letter-spacing:.5px;margin-bottom:16px">GRIYA KINASIH</div>
            {{-- Badge --}}
            <div style="font-size:10px;font-weight:700;color:#1f653e;letter-spacing:.8px;margin-bottom:16px">PRATINJAU EMAIL &nbsp;•&nbsp; BELUM DIKIRIM</div>
            {{-- Subject --}}
            <div style="font-size:22px;font-weight:700;color:#182230;line-height:1.3;margin-bottom:14px">Pengingat Pembayaran Sewa – Griya Kinasih</div>
            {{-- To --}}
            <div style="font-size:13px;color:#667085;margin-bottom:20px">Kepada: email terdaftar pada akun Hanivia</div>
            {{-- Body --}}
            <div style="background:#f9fafb;border-radius:10px;padding:20px 22px;font-size:13px;color:#344054;line-height:1.75">
                <p style="margin:0 0 12px">Halo, Hanivia.</p>
                <p style="margin:0 0 12px">Kami ingin mengingatkan bahwa tagihan penyewaan properti Anda akan segera jatuh tempo.</p>
                <p style="margin:0 0 8px;font-weight:700">Informasi tagihan</p>
                <p style="margin:0 0 4px">Properti: Kos Tipe A</p>
                <p style="margin:0 0 4px">Periode: 1–31 Oktober 2026</p>
                <p style="margin:0 0 4px">Total tagihan: Rp1.200.000</p>
                <p style="margin:0 0 16px">Jatuh tempo: 1 Oktober 2026</p>
                <p style="margin:0 0 16px">Silakan masuk ke website Griya Kinasih untuk melihat detail tagihan dan melakukan pembayaran.</p>
                <span style="display:inline-block;height:40px;padding:0 20px;border-radius:8px;background:#1f653e;color:#fff;font-size:13px;font-weight:600;line-height:40px;text-decoration:none">Lihat Tagihan</span>
                <p style="margin:16px 0 0">Terima kasih telah menggunakan Griya Kinasih.</p>
            </div>
        </div>
        {{-- Footer note --}}
        <div style="padding:0 20px 16px">
            <div style="font-size:11px;color:#667085;line-height:1.6">Integrasi email belum tersedia. Pratinjau ini tidak mengirim email. Jika pengiriman gagal, notifikasi website tetap tersimpan.</div>
        </div>
        {{-- Close button --}}
        <div style="padding:0 20px 20px">
            <button onclick="closeModal('modal-pratinjau')" class="btn-admin-outline" style="font-size:13px">Tutup pratinjau</button>
        </div>
    </div>
</div>
@endsection
