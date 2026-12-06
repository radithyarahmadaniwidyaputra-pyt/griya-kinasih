# Griya Kinasih - API Documentation

Dokumentasi resmi seluruh endpoint REST API backend Sistem Informasi Penyewaan dan Pembayaran Properti **Griya Kinasih** (Jl. MT Haryono, RT.09/RW.02, Kaumanbaru, Kecamatan Brebes, Kabupaten Brebes, Jawa Tengah 52212). Digunakan sebagai panduan integrasi tim Frontend (FE), QA/Testing, dan Backend (BE).

---

## 1. Konvensi & Spesifikasi Umum

### Base URL & DBMS
- **Base Prefix:** `/api`
- **DBMS Utama:** MySQL / MariaDB (`InnoDB`, 15 tabel domain dengan Primary Key `VARCHAR` berprefiks; SQLite hanya digunakan opsional pada pengembangan lokal).
- **Kanal Notifikasi:** Notifikasi Sistem In-App (`system_notifications` pada lonceng navbar & halaman `/notifikasi`) + **Bot WhatsApp otomatis via OpenWA** (`WhatsAppChannel`). Sistem tidak menggunakan notifikasi Email/Gmail.

### Authentication & Request Headers
Kecuali endpoint bertanda **`Akses: Public`**, seluruh request wajib menyertakan header autentikasi token Laravel Sanctum:

```http
Authorization: Bearer <access_token>
Accept: application/json
Content-Type: application/json
```

> **Catatan Upload File (`multipart/form-data`):**
> Jika request mengirimkan file (seperti foto properti atau foto galeri), gunakan `Content-Type: multipart/form-data` dan jangan menyertakan header `Content-Type: application/json`. Untuk metode `PATCH` yang menyertakan file, kirim request sebagai HTTP `POST` dengan menyisipkan field form-data `_method: "PATCH"`.
>
> **Aturan Upload Gambar:**
> - Format yang diizinkan: `jpeg`, `png`, `jpg`, `webp`.
> - Batas ukuran maksimal: `2048 KB` (2 MB) per file.

---

### Format Response Standar

**A. Success Response Single Data (200 / 201):**
```json
{
  "success": true,
  "message": "Operasi berhasil dilakukan.",
  "data": { ... }
}
```

**B. Success Response Paginated List (200):**
```json
{
  "success": true,
  "message": "Data berhasil diambil.",
  "data": {
    "data": [ ... ],
    "links": {
      "first": "http://localhost:8000/api/properties?page=1",
      "last": "http://localhost:8000/api/properties?page=5",
      "prev": null,
      "next": "http://localhost:8000/api/properties?page=2"
    },
    "meta": {
      "current_page": 1,
      "from": 1,
      "last_page": 5,
      "per_page": 10,
      "to": 10,
      "total": 50
    }
  }
}
```

**C. Validation Error Response (422):**
```json
{
  "success": false,
  "message": "Nomor WhatsApp wajib diisi.",
  "errors": {
    "phone_number": [
      "Nomor WhatsApp wajib diisi."
    ]
  }
}
```

**D. Error Response Lainnya (400 / 401 / 403 / 404 / 409 / 500):**
```json
{
  "success": false,
  "message": "Pesan deskripsi error...",
  "errors": null
}
```

---

## 2. Authentication (Google SSO 100% Tanpa Password)

### `POST /auth/google`
- **Akses:** Public
- **Fungsi:** Login atau registrasi otomatis menggunakan ID Token Google OAuth 2.0 (`email_verified = true`).
- **Request Body:**
  ```json
  {
    "token": "eyJhbGciOiJSUzI1NiIsImtpZCI6..."
  }
  ```
- **Response (200):**
  ```json
  {
    "success": true,
    "message": "Autentikasi berhasil.",
    "data": {
      "user": {
        "id": "USERS-XXXXXXXXXXXX",
        "name": "Budi Santoso",
        "email": "budi@gmail.com",
        "avatar": "https://lh3.googleusercontent.com/...",
        "phone_number": "081234567890",
        "phone_verified_at": "2026-12-01T08:05:00.000000Z",
        "is_whatsapp_verified": true,
        "role": "user",
        "created_at": "2026-12-01T08:00:00.000000Z"
      },
      "token": "1|sanctum_plain_text_token_string",
      "token_type": "Bearer"
    }
  }
  ```
  *(Catatan FE: Jika user ber-role `user` memiliki `is_whatsapp_verified = false`, arahkan ke halaman `/verifikasi-whatsapp` untuk verifikasi token OpenWA sebelum melakukan booking).*

### `POST /logout`
- **Akses:** Auth
- **Fungsi:** Menghapus access token Sanctum yang sedang aktif.

---

## 3. Profile & Verifikasi WhatsApp (OpenWA)

### `GET /profile`
- **Akses:** Auth
- **Fungsi:** Mengambil data profil pengguna yang sedang login beserta status `is_whatsapp_verified`.

### `PATCH /profile`
- **Akses:** Auth
- **Fungsi:** Mengubah `name` pengguna pada halaman Edit Profil (pada UI penyewa, kolom `email` dan `phone_number` bersifat `read-only`; perubahan nomor dilakukan melalui alur Verifikasi WhatsApp OpenWA `/verifikasi-whatsapp?change=1`).
- **Request Body:**
  ```json
  {
    "name": "Budi Santoso"
  }
  ```

### `GET /whatsapp-verification/status`
- **Akses:** Auth
- **Fungsi:** Memeriksa status verifikasi WhatsApp pengguna beserta sesi verifikasi terakhir di tabel `whatsapp_verifications` dan status konektivitas server OpenWA.

### `POST /whatsapp-verification/start`
- **Akses:** Auth
- **Fungsi:** Memulai sesi verifikasi nomor WhatsApp baru, membatalkan sesi `pending` lama menjadi `superseded`, dan menerbitkan kode token unik `GK-XXXX-XXXX` dengan masa berlaku **15 menit** (`expires_at = now() + 15 minutes`).
- **Validasi:** `name` minimal 2 karakter, `phone_number` format Indonesia (`08...` / `+628...` 10-13 digit), bukan nomor bot OpenWA sendiri, dan terdaftar di WhatsApp.
- **Request Body:**
  ```json
  {
    "name": "Budi Santoso",
    "phone_number": "081234567890"
  }
  ```

### `POST /whatsapp-verification/check`
- **Akses:** Auth
- **Fungsi:** Memeriksa apakah pesan verifikasi berisi token `GK-XXXX-XXXX` dari nomor pengguna sudah diterima oleh Bot OpenWA (mendukung *polling* otomatis tiap 8 detik ke REST API OpenWA v5 `@c.us` / `@lid` selain webhook).
- **Request Body:**
  ```json
  {
    "verification_id": "WAV-XXXXXXXXXXXX"
  }
  ```

### `POST /whatsapp-verification/cancel`
- **Akses:** Auth
- **Fungsi:** Membatalkan sesi verifikasi `pending` saat pengguna menekan tombol *Ubah Nomor WhatsApp*.

### `POST /whatsapp/webhook`
- **Akses:** Public (Dipanggil otomatis oleh server OpenWA saat pesan masuk diterima).
- **Fungsi:** Mencocokkan nomor pengirim dan kode token `GK-XXXX-XXXX` pada pesan masuk WhatsApp, lalu menandai `whatsapp_verifications.status = verified` serta mengisi `users.phone_number` dan `users.phone_verified_at`.

---

## 4. Properties (Katalog & Detail Kos/Ruko)

### `GET /properties`
- **Akses:** Public
- **Fungsi:** Mengambil daftar properti Griya Kinasih.
- **Query Params:**
  - `search`: Pencarian berdasarkan nama atau alamat properti.
  - `type`: Filter tipe properti (`kos` atau `ruko`).
  - `status`: Filter status (`tersedia`, `penuh`, `perlu_pemeriksaan`).
  - `sort_price`: Urutan harga (`asc` termurah atau `desc` termahal).
  - `page` & `per_page` (default 10).

### `GET /properties/{id}`
- **Akses:** Public
- **Fungsi:** Mengambil detail lengkap satu properti beserta relasi foto (`images`), fasilitas (`facilities`), `available_units`, dan ulasan (`reviews`).

### `GET /properties/{id}/reviews`
- **Akses:** Public
- **Fungsi:** Mengambil daftar ulasan dan rating untuk properti tersebut (digunakan juga pada halaman `/properti/{slug}/review`).
- **Query Params:** `rating` (1-5), `page`, `per_page`.

### `POST /properties`
- **Akses:** Admin
- **Request (`multipart/form-data`):**
  - `name`: string (required)
  - `type`: `kos` atau `ruko` (required)
  - `address`: string (required)
  - `description`: string (nullable)
  - `price`: numeric (required)
  - `unit`: integer (kapasitas total unit)
  - `duration`: `bulanan` (kos) atau `tahunan` (ruko)
  - `status`: `tersedia`, `penuh`, atau `perlu_pemeriksaan`
  - `facilities[]`: array ID fasilitas (`FACILITIES-...`)
  - `images[]`: array file gambar (`jpg`, `jpeg`, `png`, `webp`, maks. `2048 KB` per file)

### `PATCH /properties/{id}`
- **Akses:** Admin
- **Fungsi:** Mengubah data properti, foto, fasilitas, atau mengembalikan status unit dari `perlu_pemeriksaan` menjadi `tersedia` pasca inspeksi fisik Stop Sewaan.
- **Format Request:**
  - **Opsi 1 - Update Status / Teks Saja (JSON):** Kirim sebagai HTTP `PATCH` JSON (`{ "status": "tersedia" }`).
  - **Opsi 2 - Update Disertai Upload / Hapus Foto (`multipart/form-data`):** Kirim sebagai HTTP `POST` dengan `_method: "PATCH"`, `images[]`, dan `deleted_images[]`.

### `DELETE /properties/{id}`
- **Akses:** Admin
- **Fungsi:** Menghapus data properti beserta berkas fotonya (terlindungi constraint `restrictOnDelete` apabila sudah memiliki riwayat `rentals`).

---

## 5. Facilities (Master Fasilitas)

### `GET /facilities` & `GET /facilities/{id}`
- **Akses:** Public
- **Fungsi:** Mengambil daftar master fasilitas (`Wi-Fi`, `AC`, `Kamar Mandi Dalam`, `Kasur`, `Lemari`, `Parkir Motor`, `Parkir Mobil`, `Dapur Bersama`, `CCTV 24 Jam`, `Listrik Token`, dll.).

### `POST /facilities`, `PATCH /facilities/{id}`, `DELETE /facilities/{id}`
- **Akses:** Admin
- **Request Body:**
  ```json
  {
    "name": "Wi-Fi"
  }
  ```

---

## 6. Galleries (Galeri Foto Suasana Beranda)

### `GET /galleries` & `GET /galleries/{id}`
- **Akses:** Public
- **Fungsi:** Menampilkan koleksi foto *Suasana Griya Kinasih* di halaman Beranda (pengunjung publik hanya menerima item `is_active = true` terurut berdasarkan `order`).

### `POST /galleries`, `PATCH /galleries/{id}`, `DELETE /galleries/{id}`
- **Akses:** Admin
- **Field (`multipart/form-data`):** `title` (nullable), `caption` (nullable), `image` (wajib saat tambah, maks. 2 MB `jpg/jpeg/png/webp`), `order` (integer), `is_active` (boolean).

---

## 7. Rentals (Booking, Manajemen Sewa, & Stop Sewaan)

### `GET /rentals` & `GET /rentals/{id}`
- **Akses:** Auth (Penyewa melihat miliknya; Admin melihat seluruh penyewa).
- **Query Params:** `status` (`pembayaran`, `menunggu`, `aktif`, `selesai`, `batal`, `dihentikan`), `type` (`kos`, `ruko`), `search`, `page`, `per_page`.
  *(Catatan Label UI: `pembayaran` = Menunggu Pembayaran, `menunggu` = Akan Aktif).*

### `POST /rentals`
- **Akses:** Auth (Penyewa dengan WhatsApp terverifikasi)
- **Fungsi:** Membuat pemesanan (booking) properti baru dalam `DB::transaction` dengan row-lock (`lockForUpdate`).
- **Aturan Bisnis:**
  - `start_date`: Hari ini hingga maksimal **H+7** (`today` s/d `today + 7 hari`).
  - `duration_count`: **1-6 bulan** untuk Kos (`bulanan`), **1-5 tahun** untuk Ruko (`tahunan`).
  - `agreed`: Persetujuan ketentuan sewa (`accepted`).
  - Sistem membuat `Rental` berstatus `pembayaran`, menerbitkan **tagihan periode pertama** (`1 bulan` / `1 tahun`) dengan batas bayar `due_date = now() + 24 jam`, menambah `occupied_unit`, mencatat `SystemNotification` in-app, serta mengirim pesan WhatsApp via OpenWA (`notify_payment`).
- **Request Body:**
  ```json
  {
    "property_id": "PROPERTIES-XXXXXXXXXXXX",
    "start_date": "2026-12-05",
    "duration_count": 3,
    "agreed": true
  }
  ```

### `PATCH /rentals/{id}/cancel`
- **Akses:** Auth (Penyewa pemilik / Admin)
- **Fungsi:** Membatalkan booking mandiri selama status masih `pembayaran`. Status rental & tagihan awal berubah menjadi `batal`, `occupied_unit` dikurangi 1, dan jika ada antrean `waiting_lists`, slot otomatis ditawarkan secara FIFO ke pendaftar teratas.

### `POST /rentals/{id}/generate-next-bill`
- **Akses:** Auth (Penyewa terkait / Admin melalui tombol `+ Tagihan`)
- **Fungsi:** Menerbitkan tagihan periode berikutnya untuk sewaan berstatus `aktif` apabila tagihan sebelumnya sudah `lunas` dan belum ada tagihan `menunggu`.

### `POST /rentals/{id}/terminate`
- **Akses:** Admin (Fitur **Stop Sewaan**)
- **Fungsi:** Menghentikan sewaan berstatus `aktif`, `menunggu`, atau `pembayaran` dengan alasan wajib **minimal 5 karakter** (`reason`).
- **Efek Otomatis:** Status rental berubah menjadi `dihentikan` (`termination_reason` & `terminated_at` tercatat), tagihan `menunggu` dibatalkan (`batal`), `occupied_unit` berkurang 1, status properti diset ke `perlu_pemeriksaan` bila `inspect_unit = true` (default aktif; jika `false` dan slot tersedia maka langsung `tersedia`), tercatat di `activity_logs`, dan dikirimkan notifikasi in-app + WhatsApp OpenWA (`notify_rental_expiry`).
- **Request Body:**
  ```json
  {
    "reason": "Penyewa mengakhiri masa sewa lebih awal atas kesepakatan bersama",
    "inspect_unit": true
  }
  ```

---

## 8. Waiting Lists (Antrean Properti Penuh - FIFO Otomatis)

### `GET /waiting-lists` & `GET /waiting-lists/{id}`
- **Akses:** Auth (Penyewa melihat antreannya; Admin melihat seluruh antrean).
- **Query Params:** `status` (`menunggu`, `ditawarkan`, `dikonfirmasi`, `kedaluwarsa`, `batal`), `type`, `search`, `page`, `per_page`.

### `POST /waiting-lists`
- **Akses:** Auth (Penyewa)
- **Fungsi:** Mendaftarkan diri ke antrean unit yang sedang penuh (`occupied_unit >= unit`), mencatat notifikasi in-app, dan mengirim konfirmasi WhatsApp via OpenWA (`notify_waiting_list`).

### `POST /waiting-lists/{id}/confirm`
- **Akses:** Auth (Penyewa pemilik antrean berstatus `ditawarkan`)
- **Fungsi:** Mengonfirmasi penawaran kamar dalam tenggat **1x24 jam** (`confirmation_deadline_at`), memilih `start_date` (hari ini s/d maks. H+7), otomatis menerbitkan `Rental` (`duration_count = 1`, status `pembayaran`) + `Bill` 24 jam, mengubah status waiting list menjadi `dikonfirmasi`, dan mengarahkan ke halaman Pembayaran Midtrans.
- **Request Body:**
  ```json
  {
    "start_date": "2026-12-06"
  }
  ```

### `PATCH /waiting-lists/{id}/cancel`
- **Akses:** Auth (Penyewa pemilik / Admin)
- **Fungsi:** Membatalkan antrean (`batal`). Jika dibatalkan saat status `ditawarkan`, penawaran otomatis dialihkan secara FIFO ke pendaftar `menunggu` berikutnya beserta notifikasi WhatsApp OpenWA.

### `PATCH /waiting-lists/{id}`
- **Akses:** Admin
- **Fungsi:** Memperbarui status entri waiting list melalui modal Detail di panel Admin.

### `POST /waiting-lists/{id}/notify` & `POST /waiting-lists/notify-all`
- **Akses:** Admin
- **Fungsi:** Mengirim pemberitahuan individu atau broadcast massal kepada pendaftar waiting list melalui **Notifikasi Sistem In-App + WhatsApp (OpenWA)** (`notify_waiting_list`).

---

## 9. Bills (Tagihan Sewa)

### `GET /bills` & `GET /bills/{id}`
- **Akses:** Auth (Penyewa melihat miliknya; Admin melihat semua).
- **Query Params:** `status` (`menunggu`, `lunas`, `terlambat`, `batal`), `month`, `year`, `search`, `page`, `per_page`.

### `POST /bills/{id}/remind`
- **Akses:** Admin
- **Fungsi:** Mengirimkan pengingat pembayaran tagihan yang belum lunas (`menunggu` / `terlambat`) kepada penyewa melalui **Notifikasi Sistem In-App + WhatsApp (OpenWA)** (`notify_bill`).

---

## 10. Payments (Transaksi Midtrans & Invoice PDF A4)

### `GET /payments` & `GET /payments/{id}`
- **Akses:** Auth (Penyewa melihat riwayatnya; Admin melihat seluruh transaksi).
- **Query Params:** `search`, `status` (`menunggu`, `berhasil`, `gagal`, `kedaluwarsa`, `batal`), `method` / `payment_type` (`qris`, `bank_transfer`, `ewallet`, `credit_card`, `cstore`), `from_date`, `to_date`, `page`, `per_page`.

### `POST /payments`
- **Akses:** Auth (Penyewa)
- **Fungsi:** Membuat atau melanjutkan transaksi pembayaran aktif untuk `bill_id` dengan penguncian baris atomik (`lockForUpdate`) serta membentuk `snap_token` dan `redirect_url` Midtrans Snap (opsi terpadu **"Semua Metode Midtrans"**: Virtual Account, QRIS, E-Wallet, Kartu Kredit, dan kanal Midtrans lainnya). Jika `MIDTRANS_SERVER_KEY` kosong di lingkungan `local`/`testing`, otomatis berjalan dalam mode `local_simulation`.
- **Request Body:**
  ```json
  {
    "bill_id": "BILLS-XXXXXXXXXXXX"
  }
  ```

### `POST /payments/{id}/sync`
- **Akses:** Auth
- **Fungsi:** Menyinkronkan status transaksi langsung ke Midtrans API ketika pengguna menutup/menyelesaikan jendela Snap sebelum webhook tiba.

### `POST /payments/{id}/simulate`
- **Akses:** Auth (Khusus lingkungan `local` / `testing` pada transaksi `local_simulation`)
- **Fungsi:** Mensimulasikan hasil transaksi Sandbox lokal (`success`, `failed`, atau `expired`).

### `POST /payments/webhook`
- **Akses:** Public (Server Midtrans)
- **Fungsi:** Memverifikasi `signature_key` SHA-512 secara idempoten, memperbarui status `payments` (`berhasil` / `gagal` / `kedaluwarsa` / `batal`), mengubah `bills` menjadi `lunas` dan `rentals` menjadi `aktif` (jika `start_date <= today`) atau `menunggu` (*Akan Aktif*), serta mengirimkan notifikasi in-app + WhatsApp OpenWA (`notify_payment`).

### `GET /payments/{id}/invoice`
- **Akses:** Auth (Penyewa terkait / Admin)
- **Fungsi:** Menampilkan pratinjau bukti pembayaran berformat kertas A4; tambahkan `?format=pdf` untuk mengunduh berkas PDF melalui DOMPDF.

### `GET /payments/export/csv`
- **Akses:** Admin
- **Fungsi:** Mengunduh rekap transaksi pembayaran dalam format CSV UTF-8.

---

## 11. Property Reviews (Rating & Ulasan Properti)

### `POST /property-reviews`
- **Akses:** Auth (Penyewa)
- **Aturan Bisnis:** Penyewa wajib memiliki minimal 1 sewaan berstatus `selesai` pada properti terkait, dibatasi **1 ulasan per pengguna per properti**, `rating` wajib bulat `1-5`, dan `comment` wajib minimal **3 karakter** (`min:3`, `max:1000`).
- **Request Body:**
  ```json
  {
    "property_id": "PROPERTIES-XXXXXXXXXXXX",
    "rating": 5,
    "comment": "Kamar bersih, lingkungan tenang, dan Wi-Fi stabil."
  }
  ```

### `GET /property-reviews` & `GET /property-reviews/statistics`
- **Akses:** Admin
- **Fungsi:** Mengambil daftar ulasan serta 4 KPI moderasi (`total_reviews`, `average_rating`, `five_star_reviews`, dan `below_three_reviews` untuk kartu **Rating < 3 Bintang**) beserta distribusi bintang 1-5.

### `PATCH /property-reviews/{id}` & `DELETE /property-reviews/{id}`
- **Akses:** Auth (Pemilik ulasan untuk ubah/hapus; Admin untuk hapus moderasi ulasan).

---

## 12. System Notifications (Notifikasi In-App & Broadcast OpenWA)

### `GET /system-notifications` & `GET /system-notifications/{id}`
- **Akses:** Auth (Penyewa menerima notifikasi personal & segmen yang relevan pada lonceng navbar dan halaman `/notifikasi`; Admin melihat seluruh log).
- **Query Params:** `is_read`, `type`, `target_audience`, `search`, `page`, `per_page`.

### `PATCH /system-notifications/{id}/read` & `PATCH /system-notifications/read-all`
- **Akses:** Auth
- **Fungsi:** Menandai satu atau seluruh notifikasi milik pengguna sebagai telah dibaca (`is_read = true`, `read_at = now()`).

### `POST /system-notifications`, `PATCH /system-notifications/{id}`, `DELETE /system-notifications/{id}`
- **Akses:** Admin
- **Fungsi:** Membuat, mengubah, atau menghapus pengumuman sistem (`title`, `message`, `target_audience` wajib diisi: `all`, `active_tenants`, `waiting_list`, `overdue_bills`, atau `single`).

### `POST /system-notifications/{id}/send`
- **Akses:** Admin
- **Fungsi:** Mengirimkan broadcast pengumuman ke seluruh nomor WhatsApp terverifikasi pada segmen target melalui **Bot WhatsApp (OpenWA)**.

---

## 13. Settings (Pengaturan Kontak, Midtrans, & OpenWA - 4 Panel)

### `GET /settings`
- **Akses:** Public (Guest hanya menerima item `is_public = true`: informasi kontak Brebes, peta lokasi, status `payment_gateway_enabled`, dan `midtrans_client_key`; Admin menerima seluruh item termasuk 4 toggle notifikasi dan konfigurasi OpenWA).
- **Query Params:** `group` (`contact`, `notification`, `payment`, `whatsapp`).

### `PATCH /settings`
- **Akses:** Admin
- **Fungsi:** Memperbarui pengaturan pada 4 panel Admin Pengaturan (`/admin/pengaturan`):
  ```json
  {
    "settings": {
      "contact_name": "Pengelola Griya Kinasih",
      "contact_email": "admin@griyakinasih.com",
      "contact_phone": "+6281234567890",
      "contact_address": "Jl. MT Haryono, RT.09/RW.02, Kaumanbaru, Kecamatan Brebes, Kabupaten Brebes, Jawa Tengah 52212",
      "maps_url": "https://maps.google.com/?q=-6.8778,109.0441",
      "payment_gateway_enabled": "true",
      "notify_payment": "true",
      "notify_bill": "true",
      "notify_rental_expiry": "true",
      "notify_waiting_list": "true",
      "openwa_url": "http://localhost:8080",
      "openwa_api_key": "",
      "openwa_bot_number": "6285133230617",
      "openwa_enabled": "true"
    }
  }
  ```

### `GET /settings/whatsapp-status` & `POST /settings/whatsapp-test`
- **Akses:** Admin (Digunakan pada panel Pengaturan dan sub-halaman `/admin/notifikasi/pengguna` **Kanal & Status WhatsApp**).
- **Fungsi:** Memeriksa status koneksi host server OpenWA beserta status keempat toggle notifikasi, serta mengirim pesan uji coba WhatsApp ke nomor tujuan.

---

## 14. Reports & Activity Logs (Dashboard, Laporan Keuangan, & Audit)

### `GET /reports/statistics`, `GET /reports/annual-summary`, `GET /reports/export/csv`
- **Akses:** Admin
- **Fungsi:** Menyediakan 4 KPI Dashboard, tren pendapatan 6 bulan terakhir (`last_6_months`), rekap tahunan Januari-Desember berdasarkan filter `year` dan `type` (`kos`/`ruko`), serta ekspor laporan CSV UTF-8.

### `GET /activity-logs`
- **Akses:** Admin
- **Fungsi:** Memantau rekaman jejak aktivitas operasional (`sewa`, `pembayaran`, `antrean`, `tagihan`, `properti`, `ulasan`, `sistem`).

---

## 15. Scheduled Background Jobs (5 Laravel Cron Scheduler)

Kelima perintah terjadwal berikut dikonfigurasi pada `routes/console.php` (zona waktu WIB):

1. **`bills:check-overdue` (Harian, pukul 00:00 WIB):**
   Memeriksa tagihan berstatus `menunggu` yang telah melewati `due_date` dan mengubahnya menjadi `terlambat`. Jika sewaan terkait masih berada pada tahap tagihan awal booking (`pembayaran`), sewaan otomatis diubah menjadi `batal`, `occupied_unit` dikembalikan, slot langsung ditawarkan secara FIFO ke pendaftar `waiting_lists` berikutnya (`ditawarkan` dengan batas 24 jam), dan notifikasi dikirimkan via WhatsApp OpenWA.
2. **`rentals:activate-pending` (Harian, pukul 00:01 WIB):**
   Mengaktifkan sewaan yang sudah lunas (`menunggu` / Akan Aktif menjadi `aktif`) saat tanggal `start_date` tiba serta mengirim notifikasi WhatsApp OpenWA.
3. **`rentals:complete` (Harian, pukul 00:05 WIB):**
   Menyelesaikan sewaan berstatus `aktif` yang telah melewati `end_date` menjadi `selesai`, mengurangi `occupied_unit`, dan menawarkan slot kosong secara FIFO ke pendaftar `waiting_lists` berikutnya.
4. **`bills:generate-recurring` (Harian, pukul 01:00 WIB):**
   Memeriksa sewaan berstatus `aktif` yang tagihan sebelumnya telah `lunas` dan masa kontraknya belum berakhir; apabila memasuki **H-10 (10 hari sebelum akhir periode berjalan)**, sistem otomatis menerbitkan tagihan periode berikutnya beserta notifikasi WhatsApp OpenWA (`notify_bill`).
5. **`waiting-lists:process-expired` (Setiap 10 Menit):**
   Memeriksa antrean berstatus `ditawarkan` yang melewati `confirmation_deadline_at` (1x24 jam), mengubahnya menjadi `kedaluwarsa`, dan mengalihkan penawaran secara FIFO ke antrean `menunggu` berikutnya.
