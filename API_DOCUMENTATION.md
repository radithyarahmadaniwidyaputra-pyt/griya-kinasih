# Griya Kinasih - API Documentation

Dokumentasi resmi seluruh endpoint API backend aplikasi properti & sewa Griya Kinasih. Digunakan sebagai panduan integrasi tim Frontend (FE), QA/Testing, dan Backend (BE).

---

## 1. Konvensi & Spesifikasi Umum

### Base URL
`/api`

### Authentication & Request Headers
Kecuali endpoint bertanda **`Akses: Public`**, seluruh request wajib menyertakan header autentikasi token Sanctum:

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
  "message": "The start date field is required.",
  "errors": {
    "start_date": [
      "The start date field is required."
    ]
  }
}
```

**D. Error Response Lainnya (400 / 401 / 403 / 404 / 500):**
```json
{
  "success": false,
  "message": "Pesan deskripsi error...",
  "errors": null
}
```

---

## 2. Authentication

### `POST /auth/google`
- **Akses:** Public
- **Fungsi:** Login atau register otomatis menggunakan ID Token dari Google Sign-In.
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
        "id": "USERS-XXXXX",
        "name": "Budi Santoso",
        "email": "budi@gmail.com",
        "phone_number": "081234567890",
        "phone_verified_at": "2026-11-20T08:05:00.000000Z",
        "is_whatsapp_verified": true,
        "is_profile_complete": true,
        "avatar": "https://lh3.googleusercontent.com/...",
        "role": "user",
        "created_at": "2026-11-20T08:00:00.000000Z"
      },
      "token": "1|sanctum_plain_text_token_string",
      "token_type": "Bearer"
    }
  }
  ```
  *(Catatan FE: Autentikasi hanya menggunakan Google Sign-In. Jika `is_whatsapp_verified` / `is_profile_complete` bernilai `false`, arahkan user ke halaman `/verifikasi-whatsapp` untuk melengkapi nama & verifikasi nomor WhatsApp).*

### `POST /logout`
- **Akses:** Auth
- **Fungsi:** Menghapus access token Sanctum yang sedang aktif.

---

## 3. Profile Management

### `GET /profile`
- **Akses:** Auth
- **Fungsi:** Mengambil data profil pengguna yang sedang login.

### `PATCH /profile`
- **Akses:** Auth
- **Fungsi:** Mengubah nama atau melengkapi nomor telepon WhatsApp penyewa.
- **Request Body:**
  ```json
  {
    "name": "Budi Santoso",
    "phone_number": "081234567890"
  }
  ```

### `GET /whatsapp-verification/status`
- **Akses:** Auth
- **Fungsi:** Mengambil status verifikasi WhatsApp pengguna saat ini beserta sesi verifikasi terakhir (jika ada) dan status koneksi OpenWA.

### `POST /whatsapp-verification/start`
- **Akses:** Auth
- **Fungsi:** Memulai sesi verifikasi WhatsApp baru (berlaku 15 menit) dan menghasilkan token unik yang harus dikirim pengguna ke nomor bot OpenWA.
- **Request Body:**
  ```json
  {
    "name": "Budi Santoso",
    "phone_number": "081234567890"
  }
  ```
  *(Field `name` bersifat opsional; jika dikirim, nama profil pengguna ikut diperbarui).*

### `POST /whatsapp-verification/check`
- **Akses:** Auth
- **Fungsi:** Melakukan pengecekan aktif (*active pull*) ke server OpenWA untuk memverifikasi apakah pesan token dari pengguna sudah masuk tanpa menunggu webhook.
- **Request Body (opsional):**
  ```json
  {
    "verification_id": "WAV-XXXXX"
  }
  ```

### `POST /whatsapp-verification/cancel`
- **Akses:** Auth
- **Fungsi:** Membatalkan sesi verifikasi WhatsApp yang masih berstatus `pending`.
- **Request Body (opsional):**
  ```json
  {
    "verification_id": "WAV-XXXXX"
  }
  ```

### `POST /whatsapp/webhook`
- **Akses:** Public (Dipanggil oleh server OpenWA dengan header `X-API-Key` sesuai konfigurasi).
- **Fungsi:** Menerima pesan masuk dari OpenWA untuk memproses verifikasi nomor WhatsApp pengguna secara realtime.

---

## 4. Properties (Katalog & Detail Kamar/Ruko)

### `GET /properties`
- **Akses:** Public (Bisa diakses tanpa login untuk katalog Landing Page).
- **Fungsi:** Mengambil daftar properti Griya Kinasih.
- **Query Params:**
  - `search` (string opsional): Pencarian berdasarkan nama atau alamat kamar.
  - `type` (string opsional): Filter tipe properti: `kos` atau `ruko`.
  - `status` (string opsional): Filter status: `tersedia`, `penuh`, `perlu_pemeriksaan`.
  - `sort_price` (string opsional): Urutan harga: `asc` (termurah) atau `desc` (termahal).
  - `page` & `per_page` (integer opsional, default 10).

### `GET /properties/{id}`
- **Akses:** Public
- **Fungsi:** Mengambil detail lengkap satu properti beserta relasi foto (`images`), fasilitas (`facilities`), dan ulasan teratas (`reviews`).

### `GET /properties/{id}/reviews`
- **Akses:** Public
- **Fungsi:** Mengambil daftar ulasan dan rating khusus untuk properti tersebut.
- **Query Params:** `rating` (1-5), `page`, `per_page`.

### `POST /properties`
- **Akses:** Admin
- **Request (Multipart/Form-Data):**
  - `name`: string (required)
  - `type`: `kos` atau `ruko` (required)
  - `address`: string (required)
  - `description`: string (required)
  - `price`: numeric (required)
  - `unit`: integer (required, total kapasitas kamar)
  - `duration`: `bulanan` (kos) atau `tahunan` (ruko)
  - `facilities[]`: array of facility ID
  - `images[]`: array file gambar (maks 2MB per file, format jpg/png/webp)

### `PATCH /properties/{id}`
- **Akses:** Admin
- **Fungsi:** Mengubah data properti, foto, fasilitas, atau status kamar (misalnya mengembalikan status kamar dari `perlu_pemeriksaan` menjadi `tersedia` setelah dilakukan perbaikan/inspeksi fisik pasca penghentian sewa).
- **Format Request:**
  - **Opsi 1 — Update Status / Teks Saja (JSON):**
    Kirim langsung sebagai HTTP `PATCH` dengan header `Content-Type: application/json`:
    ```json
    {
      "status": "tersedia"
    }
    ```
    *(Pilihan status: `tersedia`, `penuh`, `perlu_pemeriksaan`). Anda juga dapat menyertakan field teks/angka lainnya seperti `name`, `price`, `description`, `unit`, dll.*
  - **Opsi 2 — Update Disertai Upload / Hapus Foto (Multipart/Form-Data):**
    Kirim sebagai HTTP `POST` dengan menyertakan parameter `_method: "PATCH"` di form-data:
    - `status`: string opsional (`tersedia`, `penuh`, `perlu_pemeriksaan`)
    - `name`, `type`, `address`, `description`, `price`, `unit`, `duration`
    - `facilities[]`: array of facility ID
    - `images[]`: array file foto baru (maks 2MB per file, format jpg/png/webp)
    - `deleted_images[]`: array ID gambar lama yang ingin dihapus
- **Alur Pemulihan Kamar Pasca-Terminate:**
  Saat Admin melakukan *terminate* sewaan (`POST /rentals/{id}/terminate` dengan `inspect_unit: true`), sistem otomatis mengubah status properti menjadi `perlu_pemeriksaan`. Setelah petugas kos selesai membersihkan atau menginspeksi kamar, Admin cukup mengirimkan `PATCH /properties/{id}` dengan `{ "status": "tersedia" }` agar kamar kembali aktif di katalog pencarian dan dapat dipesan oleh calon penyewa.

### `DELETE /properties/{id}`
- **Akses:** Admin
- **Fungsi:** Menghapus data properti beserta file foto fisiknya dari storage.

---

## 5. Facilities (Fasilitas)

### `GET /facilities` & `GET /facilities/{id}`
- **Akses:** Public
- **Fungsi:** Daftar fasilitas properti (WiFi, AC, Kamar Mandi Dalam, Parkir, dll).

### `POST /facilities`, `PATCH /facilities/{id}`, `DELETE /facilities/{id}`
- **Akses:** Admin
- **Request Body (POST & PATCH):**
  ```json
  {
    "name": "WiFi High Speed 100 Mbps",
    "icon": "wifi"
  }
  ```

---

## 6. Galleries (Galeri Foto Properti)

### `GET /galleries` & `GET /galleries/{id}`
- **Akses:** Public
- **Fungsi:** Menampilkan foto-foto suasana kos, fasilitas bersama, dan lingkungan.
- **Perilaku:** Pengunjung umum/Guest otomatis hanya mendapatkan galeri yang aktif (`is_active = true`). Jika diakses oleh Admin dengan Bearer token, seluruh galeri (termasuk non-aktif) akan ditampilkan.
- **Query Params:** `search`, `page`, `per_page`.

### `POST /galleries`
- **Akses:** Admin
- **Request (Multipart/Form-Data):**
  - `title`: string (required)
  - `caption`: string (opsional)
  - `image`: file gambar (required, maks 2MB, format jpg/png/webp)
  - `order`: integer (opsional, urutan tampil)
  - `is_active`: boolean (opsional, default true)

### `PATCH /galleries/{id}`
- **Akses:** Admin
- **Request (Multipart/Form-Data):** Gunakan HTTP `POST` dengan `_method: "PATCH"` jika mengunggah file `image` baru.

### `DELETE /galleries/{id}`
- **Akses:** Admin
- **Fungsi:** Menghapus foto galeri dari database dan file storage fisik.

---

## 7. Rentals (Pengajuan & Manajemen Sewa)

### `GET /rentals`
- **Akses:** Auth (Penyewa hanya melihat miliknya; Admin melihat seluruh data penyewa).
- **Query Params:** `status`, `search`, `page`, `per_page`.

### `POST /rentals`
- **Akses:** Auth (Penyewa)
- **Fungsi:** Mengajukan sewa kamar/ruko baru.
- **Aturan Validasi Bisnis:**
  - `start_date`: Minimal hari ini dan maksimal H+7 (`today` s/d `today+7days`).
  - `duration_count`:
    - Properti Kos (durasi bulanan): Minimal 1 bulan, maksimal 6 bulan.
    - Properti Ruko (durasi tahunan): Minimal 1 tahun, maksimal 5 tahun.
- **Request Body:**
  ```json
  {
    "property_id": "PROPERTIES-XXXXX",
    "start_date": "2026-11-25",
    "duration_count": 3
  }
  ```
- **Response (201):** Mengembalikan data rental berstatus `menunggu_pembayaran` dan otomatis membuat tagihan pertama (`Bill`) dengan jatuh tempo 1x24 jam.

### `GET /rentals/{id}`
- **Akses:** Auth
- **Fungsi:** Detail penyewaan lengkap beserta data kamar dan tagihan terkait.

### `PATCH /rentals/{id}/cancel`
- **Akses:** Auth (Penyewa pemilik pemesanan / Admin)
- **Fungsi:** Membatalkan pemesanan sewa secara mandiri oleh penyewa saat status masih `menunggu_pembayaran` (`RentalStatus::PAYMENT`), misalnya karena salah input tanggal mulai atau salah durasi sewa, tanpa harus menunggu 24 jam kedaluwarsa otomatis.
- **Efek Otomatis:**
  - Status sewa diubah menjadi `dibatalkan` (`RentalStatus::CANCELLED`).
  - Tagihan pending pertama otomatis dibatalkan (`BillStatus::CANCELLED`).
  - Unit kamar properti langsung dikembalikan (`occupied_unit` berkurang 1).
  - Jika ada pendaftar di daftar tunggu (*waiting list*), kamar langsung otomatis ditawarkan ke antrean teratas.
  - Penyewa menerima konfirmasi pembatalan dan dapat langsung mengajukan sewa baru dengan tanggal/durasi yang benar.
- **Response (200):** Mengembalikan data rental terupdate dengan status `dibatalkan`.

### `POST /rentals/{id}/generate-next-bill`
- **Akses:** Auth (Penyewa terkait / Admin)
- **Fungsi:** Menerbitkan tagihan sewa untuk periode berikutnya secara instan (hanya jika rental aktif dan belum ada tagihan pending).

### `POST /rentals/{id}/terminate`
- **Akses:** Admin
- **Fungsi:** Menghentikan kontrak sewa secara sepihak oleh admin (misal penyewa melanggar aturan/keluar darurat).
- **Efek Otomatis:** Status rental diubah menjadi `dihentikan`, tagihan pending dibatalkan, unit kamar dikurangi, dan status properti otomatis diset ke `perlu_pemeriksaan` (maintenance) untuk jadwal inspeksi kamar.
- **Request Body:**
  ```json
  {
    "reason": "Penyewa melanggar tata tertib / keluar lebih awal",
    "inspect_unit": true
  }
  ```

---

## 8. Waiting Lists (Antrean Kamar Penuh)

### `GET /waiting-lists` & `GET /waiting-lists/{id}`
- **Akses:** Auth (Penyewa melihat antreannya; Admin melihat semua).

### `POST /waiting-lists`
- **Akses:** Auth (Penyewa)
- **Fungsi:** Mendaftar antrean kamar jika unit properti sedang penuh (`occupied_unit >= unit`).

### `POST /waiting-lists/{id}/confirm`
- **Akses:** Auth (Penyewa yang mendapatkan penawaran / status `ditawarkan`).
- **Fungsi:** Mengonfirmasi tawaran kamar dalam batas 1x24 jam dan langsung menerbitkan tagihan pertama.
- **Request Body:**
  ```json
  {
    "start_date": "2026-12-01"
  }
  ```

### `PATCH /waiting-lists/{id}/cancel`
- **Akses:** Auth (Penyewa)
- **Fungsi:** Membatalkan antrean. Jika dibatalkan saat status `ditawarkan`, penawaran otomatis dialihkan ke antrean orang berikutnya.

### `POST /waiting-lists/{id}/notify`
- **Akses:** Admin
- **Fungsi:** Mengirim pemberitahuan manual ke 1 pendaftar via Email + WhatsApp.

### `POST /waiting-lists/notify-all`
- **Akses:** Admin
- **Fungsi:** Mengirim broadcast massal ke seluruh pendaftar antrean yang berstatus `menunggu`.
- **Request Body (Opsional):**
  ```json
  {
    "property_id": "PROPERTIES-XXXXX",
    "title": "Kabar Ketersediaan Kamar Kos",
    "message": "Halo, unit kamar yang Anda tunggu akan siap dihuni minggu depan..."
  }
  ```

---

## 9. Bills (Tagihan Sewa)

### `GET /bills` & `GET /bills/{id}`
- **Akses:** Auth (Penyewa melihat miliknya; Admin melihat semua).
- **Query Params:** `status` (`menunggu_pembayaran`, `lunas`, `melewati_jatuh_tempo`, `dibatalkan`), `month`, `year`, `search`.

### `POST /bills/{id}/remind`
- **Akses:** Admin
- **Fungsi:** Mengirimkan pesan pengingat pembayaran tagihan ke penyewa bersangkutan via **Email + WhatsApp**.

---

## 10. Payments (Transaksi & Integrasi Midtrans)

### `GET /payments`
- **Akses:** Auth (Penyewa melihat riwayatnya; Admin melihat seluruh transaksi).
- **Query Params (Admin Table):**
  - `search`: Pencarian nama penyewa, nomor telepon, email, ID pembayaran, atau kode tagihan.
  - `status`: `pending`, `success`, `failed`, `expired`.
  - `method` / `payment_type`: Filter metode pembayaran (`qris`, `bank_transfer`, `gopay`, `shopeepay`, `cstore`, `credit_card`).
  - `from_date` & `to_date`: Filter rentang tanggal (`YYYY-MM-DD`).
  - `page` & `per_page`.

### `POST /payments`
- **Akses:** Auth (Penyewa)
- **Fungsi:** Membuat transaksi pembayaran baru dan mengenerate token Midtrans Snap.
- **Alur Pemilihan Metode Bayar:** Frontend hanya perlu mengirimkan `bill_id`. Pengguna akan memilih metode pembayaran (QRIS, BCA VA, GoPay, Indomaret, dll) secara langsung di dalam popup modal Midtrans Snap melalui `snap_token`.
- **Request Body:**
  ```json
  {
    "bill_id": "BILLS-XXXXX"
  }
  ```
- **Response (201):**
  ```json
  {
    "success": true,
    "message": "Transaksi pembayaran berhasil dibuat.",
    "data": {
      "id": "PAYMENTS-XXXXX",
      "bill_id": "BILLS-XXXXX",
      "amount": 1200000,
      "status": "pending",
      "snap_token": "a1b2c3d4-xxxx-xxxx-xxxx-xxxxxxxxxxxx",
      "redirect_url": "https://app.sandbox.midtrans.com/snap/v4/redirection/...",
      "created_at": "2026-11-20T08:30:00.000000Z"
    }
  }
  ```

### `GET /payments/{id}`
- **Akses:** Auth
- **Fungsi:** Mengambil status transaksi pembayaran terkini.

### `POST /payments/{id}/sync`
- **Akses:** Auth (Penyewa terkait / Admin)
- **Fungsi:** Menyinkronkan status transaksi pembayaran secara manual dengan API Midtrans (berguna saat webhook belum masuk atau user baru kembali dari popup Snap).

### `POST /payments/{id}/simulate`
- **Akses:** Auth (Penyewa terkait / Admin — **khusus environment `local` / `testing`** saat `MIDTRANS_SERVER_KEY` kosong).
- **Fungsi:** Mensimulasikan hasil pembayaran secara lokal tanpa Midtrans. Mengembalikan `403` di production/saat Server Key aktif, dan `409` jika tagihan sudah lunas.
- **Request Body:**
  ```json
  {
    "outcome": "success",
    "payment_type": "qris"
  }
  ```
  *(Nilai `outcome`: `success`, `failed`, `expired`; `payment_type` opsional).*

### `GET /payments/{id}/invoice`
- **Akses:** Auth (Penyewa terkait / Admin)
- **Fungsi:** Menampilkan bukti pembayaran resmi format A4.
- **Download PDF:** Tambahkan query `?format=pdf` untuk mengunduh dokumen langsung sebagai file fisik PDF.

### `GET /payments/export/csv`
- **Akses:** Admin
- **Fungsi:** Mengunduh seluruh rekap riwayat pembayaran dalam format CSV spreadsheet. Mendukung filter `status`, `from_date`, `to_date`.

### `POST /payments/webhook`
- **Akses:** Public (Dipanggil secara otomatis oleh server Midtrans).
- **Fungsi:** Memperbarui status pembayaran secara realtime saat transaksi berhasil/kedaluwarsa.

---

## 11. Property Reviews (Ulasan & Rating)

### `POST /property-reviews`
- **Akses:** Auth (Penyewa)
- **Aturan Bisnis:** 1 pengguna hanya boleh memberikan 1 ulasan per properti yang pernah/sedang disewanya (kontrak sewa harus berstatus `aktif` atau `selesai`).
- **Request Body:**
  ```json
  {
    "property_id": "PROPERTIES-XXXXX",
    "rating": 5,
    "comment": "Kamar bersih, lingkungan tenang, dan WiFi sangat stabil."
  }
  ```

### `PATCH /property-reviews/{id}`
- **Akses:** Auth (Hanya pemilik ulasan).
- **Fungsi:** Mengedit ulasan atau mengubah rating.

### `DELETE /property-reviews/{id}`
- **Akses:** Auth (Pemilik ulasan) ATAU Admin (Moderasi Ulasan).
- **Fungsi:** Menghapus ulasan. Admin dapat memoderasi dan menghapus ulasan yang mengandung unsur negatif/tidak pantas.

### `GET /property-reviews` & `GET /property-reviews/statistics`
- **Akses:** Admin
- **Fungsi:** Memonitor ulasan masuk dan melihat statistik distribusi rating bintang secara keseluruhan.

---

## 12. System Notifications (Notifikasi Sistem)

### `GET /system-notifications` & `GET /system-notifications/{id}`
- **Akses:** Auth (Penyewa melihat miliknya dan pengumuman publik; Admin melihat semua).
- **Query Params:** `is_read` (`true`/`false`), `type`, `search`.

### `PATCH /system-notifications/{id}/read`
- **Akses:** Auth
- **Fungsi:** Menandai 1 notifikasi sebagai telah dibaca (`is_read: true`, `read_at: timestamp`).

### `PATCH /system-notifications/read-all`
- **Akses:** Auth
- **Fungsi:** Menandai seluruh notifikasi yang belum dibaca milik pengguna menjadi telah dibaca sekaligus.

### `POST /system-notifications`, `PATCH`, `DELETE`
- **Akses:** Admin
- **Fungsi:** Membuat draft atau mengelola pesan siaran pengumuman.

### `POST /system-notifications/{id}/send`
- **Akses:** Admin
- **Fungsi:** Mengirimkan notifikasi massal ke audiens target via **Email + WhatsApp**.
- **Pilihan Target Audience (`target_audience`):**
  - `all`: Seluruh user terdaftar di sistem.
  - `active_tenants`: Khusus penyewa yang masa kontraknya sedang aktif.
  - `waiting_list`: Seluruh pendaftar di daftar tunggu.
  - `overdue_bills`: Penyewa yang memiliki tagihan belum lunas / jatuh tempo.
  - `single`: Ditujukan ke satu penyewa spesifik.

---

## 13. Settings (Pengaturan Sistem, Kontak, & Integrasi)

### `GET /settings`
- **Akses:** Public
- **Fungsi:** Mengambil informasi kontak pengelola dan konfigurasi sistem.
- **Perilaku:**
  - Pengunjung / Guest mendapatkan variabel publik: kontak WhatsApp, email pengelola, alamat fisik, link Google Maps, toggle `payment_gateway_enabled`, dan `midtrans_client_key`.
  - Admin (dengan Bearer token) mendapatkan seluruh variabel sistem termasuk toggle email notifikasi dan konfigurasi server Open WA.
- **Query Params:** `group` (opsional: `contact`, `notification`, `payment`, `whatsapp`).

### `PATCH /settings`
- **Akses:** Admin
- **Fungsi:** Memperbarui kontak, toggle notifikasi email, status gateway, atau Open WA.
- **Request Body Contoh:**
  ```json
  {
    "settings": {
      "contact_phone": "+6281234567890",
      "contact_email": "admin@griyakinasih.com",
      "contact_address": "Jl. Babarsari No. 12, Depok, Sleman, D.I. Yogyakarta 55281",
      "notify_payment": "true",
      "notify_bill": "true",
      "notify_rental_expiry": "true",
      "notify_waiting_list": "true",
      "payment_gateway_enabled": "true",
      "openwa_url": "http://localhost:8080",
      "openwa_enabled": "true"
    }
  }
  ```

### `GET /settings/whatsapp-status`
- **Akses:** Admin
- **Fungsi:** Memeriksa apakah host server Open WA aktif dan sesi WhatsApp terhubung.

### `POST /settings/whatsapp-test`
- **Akses:** Admin
- **Fungsi:** Mengirim pesan uji coba ke nomor WhatsApp tujuan untuk memvalidasi server Open WA.
- **Request Body:**
  ```json
  {
    "phone_number": "081234567890",
    "message": "Halo! Pesan uji coba Open WA dari Griya Kinasih."
  }
  ```

---

## 14. Reports (Laporan & Dashboard Admin)

### `GET /reports/statistics`
- **Akses:** Admin
- **Fungsi:** Mengambil metrik finansial dan 4 status operasional penting untuk kartu dashboard:
- **Response (200):**
  ```json
  {
    "success": true,
    "message": "Data statistik laporan berhasil diambil.",
    "data": {
      "this_month_revenue": 15000000,
      "successful_payments": 12,
      "active_tenants": 8,
      "pending_bills": 3,
      "available_properties": 4,
      "waiting_list_count": 6,
      "upcoming_due_bills": 2,
      "expiring_rentals": 1,
      "occupied_properties": 6,
      "total_properties": 10,
      "total_units": 20,
      "occupied_units": 14,
      "occupancy_rate": 70.0,
      "payment_success_rate": 92.3
    }
  }
  ```
  *(Keterangan: `available_properties` = jumlah kamar masih ada unit kosong; `waiting_list_count` = antrean menunggu; `upcoming_due_bills` = tagihan jatuh tempo dalam 3 hari; `expiring_rentals` = sewa berakhir dalam 7 hari).*

### `GET /reports/annual-summary`
- **Akses:** Admin
- **Fungsi:** Menampilkan grafik pendapatan bulanan Januari - Desember beserta persentase pertumbuhan bulanan.
- **Query Params:** `year` (misal 2026), `type` (`kos` atau `ruko`).

### `GET /reports/export/csv`
- **Akses:** Admin
- **Fungsi:** Mengunduh laporan rekap tahunan dalam file CSV spreadsheet.

---

## 15. Activity Logs (Audit Trail Sistem)

### `GET /activity-logs`
- **Akses:** Admin
- **Fungsi:** Memantau rekaman log kejadian sistem (booking, pembayaran berhasil, pembatalan, pengingat tagihan, moderasi ulasan, dll).
- **Query Params:** `type` (sewa, pembayaran, antrean, tagihan, properti, ulasan, sistem), `search`, `page`, `per_page`.

---

## 16. Scheduled Background Jobs (Otomatisasi Sistem Terjadwal)

Kelima perintah console berikut berjalan secara otomatis melalui Cron Scheduler Laravel (`routes/console.php`):

1. **`bills:generate-recurring` (Harian, pukul 01:00 WIB):**
   Memeriksa sewaan yang berstatus `aktif`. Apabila tagihan periode sebelumnya lunas dan tanggal hari ini sudah memasuki H-7 sebelum periode baru dimulai, sistem otomatis menerbitkan tagihan bulan baru.
2. **`bills:check-overdue` (Harian):**
   Memeriksa tagihan yang melewati batas tanggal jatuh tempo. Tagihan diubah menjadi `melewati_jatuh_tempo`. Jika sewaan masih dalam tahap pembayaran pertama (`menunggu_pembayaran`), kontrak otomatis dibatalkan (`dibatalkan`), unit dikembalikan ke properti, dan tawaran otomatis dilimpahkan ke antrean waiting list berikutnya.
3. **`rentals:activate-pending` (Harian, pukul 00:01 WIB):**
   Mengaktifkan sewaan yang sudah lunas (`menunggu_aktif` $\rightarrow$ `aktif`) tepat saat tanggal `start_date` tiba.
4. **`rentals:complete` (Harian, pukul 00:05 WIB):**
   Menyelesaikan sewaan yang telah melewati tanggal `end_date` (`aktif` $\rightarrow$ `selesai`), mengosongkan unit kamar, dan mengecek apakah ada pendaftar waiting list yang bisa diberi penawaran.
5. **`waiting-lists:process-expired` (Setiap 10 Menit):**
   Memeriksa antrean berstatus `ditawarkan` yang telah melewati batas 1x24 jam konfirmasi. Status diubah menjadi `kedaluwarsa`, dan kamar langsung ditawarkan ke orang berikutnya dalam antrean.
