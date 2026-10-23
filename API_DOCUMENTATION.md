# Griya Kinasih - API Documentation

Dokumentasi ini berisi daftar seluruh endpoint API yang tersedia di backend aplikasi Griya Kinasih. Semua request dan response secara default menggunakan format JSON (`application/json`). API ini menggunakan standard respons seragam yang dikelola oleh `ApiResponse` helper.

## Base URL
`/api`

## Format Response Standar
Sebagian besar response akan memiliki format standar seperti berikut:

**Success Response (200/201):**
```json
{
  "success": true,
  "message": "Pesan sukses...",
  "data": { ... } // Objek atau Array data
}
```

**Error Response (400/401/403/404/500):**
```json
{
  "success": false,
  "message": "Pesan error...",
  "errors": { ... } // (Opsional) Detail error validasi
}
```

---

## 1. Authentication
Endpoint terkait login dan logout.

### `POST /auth/google`
- **Akses:** Public
- **Fungsi:** Login atau register otomatis menggunakan token Google.
- **Request:**
  ```json
  { "id_token": "token_dari_google_client" }
  ```
- **Response:** Mengembalikan data `user` dan `access_token` Sanctum.

### `POST /logout`
- **Akses:** Auth (Semua User/Admin yang login)
- **Fungsi:** Mencabut dan menghapus token Sanctum saat ini.

---

## 2. Profile Management

### `GET /profile`
- **Akses:** Auth
- **Fungsi:** Mengambil data profil user yang sedang login.

### `PATCH /profile`
- **Akses:** Auth
- **Fungsi:** Mengupdate data profil.
- **Request:** `name` (string), `phone_number` (string).

---

## 3. Properties

### `GET /properties`
- **Akses:** Auth
- **Fungsi:** Mendapatkan daftar properti.
- **Request (Query Params):**
  - `search` (opsional): Mencari berdasarkan nama/alamat.
  - `type` (opsional): Filter tipe properti (MALE, FEMALE, CAMPUR).
  - `status` (opsional): Filter status properti (AVAILABLE, FULL, MAINTENANCE).
  - `sort_price` (opsional): Mengurutkan harga (`asc` atau `desc`).

### `GET /properties/{id}`
- **Akses:** Auth
- **Fungsi:** Mendapatkan detail properti beserta foto, fasilitas, dan review teratas.

### `POST /properties`
- **Akses:** Admin
- **Fungsi:** Membuat properti baru.
- **Request (Multipart/Form-Data):** `name`, `type`, `address`, `description`, `price`, `unit`, `duration`, `facilities[]`, `images[]`.

### `PATCH /properties/{id}`
- **Akses:** Admin
- **Fungsi:** Mengupdate properti, menambah fasilitas, upload gambar baru, dan menghapus gambar lama.
- **Penting:** Karena ini menggunakan *multipart/form-data* (upload file), Anda harus mengirimkannya sebagai metode `POST` namun menambahkan parameter `_method: "PATCH"` di dalam form-data.
- **Request (Multipart/Form-Data):** Sama seperti fungsi POST, dengan tambahan `deleted_images[]` (opsional) untuk menghapus foto lama, dan `_method: "PATCH"`.

### `DELETE /properties/{id}`
- **Akses:** Admin
- **Fungsi:** Menghapus properti beserta seluruh foto fisiknya dari storage.

### `GET /properties/{id}/reviews`
- **Akses:** Auth
- **Fungsi:** Mendapatkan daftar ulasan khusus untuk properti tersebut.

---

## 4. Facilities

### `GET /facilities`
- **Akses:** Auth
- **Fungsi:** Mendapatkan daftar seluruh fasilitas yang tersedia.

### `GET /facilities/{id}`
- **Akses:** Auth
- **Fungsi:** Mendapatkan detail satu fasilitas.

### `POST /facilities`
- **Akses:** Admin
- **Fungsi:** Membuat fasilitas baru.
- **Request:**
  ```json
  { "name": "string" }
  ```

### `PATCH /facilities/{id}`
- **Akses:** Admin
- **Fungsi:** Memperbarui fasilitas.
- **Request:**
  ```json
  { "name": "string" }
  ```

### `DELETE /facilities/{id}`
- **Akses:** Admin
- **Fungsi:** Menghapus fasilitas.

---

## 5. Rentals (Penyewaan)

### `GET /rentals`
- **Akses:** Auth (Jika User, hanya melihat rental miliknya. Jika Admin, melihat semua).
- **Fungsi:** Daftar riwayat sewa.

### `GET /rentals/{id}`
- **Akses:** Auth (Kepemilikan dibatasi).
- **Fungsi:** Detail penyewaan.

### `POST /rentals`
- **Akses:** Auth (Hanya User)
- **Fungsi:** Memesan kamar secara langsung (jika properti belum penuh).
- **Request:** `property_id`, `start_date`.

---

## 6. Waiting Lists (Daftar Tunggu)

### `GET /waiting-lists`
- **Akses:** Auth (Dibatasi per User, Admin melihat semua).
- **Fungsi:** Daftar riwayat antrean.

### `GET /waiting-lists/{id}`
- **Akses:** Auth (Dibatasi kepemilikan).
- **Fungsi:** Detail daftar tunggu.

### `POST /waiting-lists`
- **Akses:** Auth
- **Fungsi:** Masuk ke dalam daftar tunggu (hanya bisa jika properti penuh).
- **Request:** `property_id`.

### `POST /waiting-lists/{id}/confirm`
- **Akses:** Auth (Hanya pemilik antrean)
- **Fungsi:** Mengonfirmasi tawaran kamar dan mengubahnya menjadi tagihan siap bayar (Rental status PAYMENT).
- **Request:** `start_date`.

### `PATCH /waiting-lists/{id}/cancel`
- **Akses:** Auth (Hanya pemilik antrean)
- **Fungsi:** Menolak tawaran atau membatalkan antrean. Sistem otomatis mengoper tawaran ke pengantre berikutnya.

### `PATCH /waiting-lists/{id}`
- **Akses:** Admin
- **Fungsi:** Memperbarui data pendaftaran waiting list secara manual oleh admin.
- **Request:**
  ```json
  {
    "status": "string (opsional: WAITING, OFFERED, CONFIRMED, CANCELLED)",
    "offered_at": "date (opsional)",
    "confirmation_deadline_at": "date (opsional)"
  }
  ```

---

## 7. Bills (Tagihan)

### `GET /bills`
- **Akses:** Auth (Dibatasi per User, Admin melihat semua).
- **Fungsi:** Daftar riwayat tagihan.

### `GET /bills/{id}`
- **Akses:** Auth (Dibatasi kepemilikan).
- **Fungsi:** Detail tagihan.

---

## 8. Payments (Pembayaran)

### `GET /payments` & `GET /payments/{id}`
- **Akses:** Auth (Dibatasi per User).
- **Fungsi:** Melihat riwayat pembayaran.

### `POST /payments`
- **Akses:** Auth
- **Fungsi:** Melakukan pembayaran atas sebuah tagihan (mengenerate Midtrans Snap Token).
- **Request:** `bill_id`.
- **Response:** Mengandung `snap_token` dan `redirect_url`.

### `POST /payments/webhook`
- **Akses:** Public (Dipanggil otomatis oleh server Midtrans)
- **Fungsi:** Memproses notifikasi keberhasilan atau kegagalan pembayaran.
- **Catatan:** Body *webhook* ini akan otomatis dikirim oleh Midtrans berupa JSON notification object (berisi *field* bawaan Midtrans seperti `order_id`, `transaction_status`, `fraud_status`, `gross_amount`, dll). Anda tidak perlu menembak ini secara manual.

---

## 9. Property Reviews (Ulasan)

### `POST /property-reviews`
- **Akses:** Auth
- **Fungsi:** Memberi rating dan komentar (hanya diizinkan jika user pernah menyewa / Rental berstatus ACTIVE atau COMPLETED).
- **Request:** `property_id`, `rating`, `comment`.

### `PATCH /property-reviews/{id}` & `DELETE /property-reviews/{id}`
- **Akses:** Auth (Hanya pemilik ulasan)
- **Fungsi:** Mengedit / menghapus ulasannya sendiri.

### `GET /property-reviews`
- **Akses:** Admin
- **Fungsi:** Melihat seluruh ulasan di dalam sistem.

### `GET /property-reviews/statistics`
- **Akses:** Admin
- **Fungsi:** Mendapatkan persentase bintang dan distribusi rating keseluruhan sistem.

---

## 10. System Notifications

### `GET /system-notifications` & `GET /system-notifications/{id}`
- **Akses:** Auth (User melihat miliknya sendiri, Admin melihat semua).
- **Fungsi:** Melihat riwayat notifikasi email yang pernah dikirim melalui sistem.

### `POST`, `PATCH`, `DELETE` `/system-notifications`
- **Akses:** Admin
- **Fungsi:** Membuat, mengedit, atau menghapus draft notifikasi sistem.
- **Request (POST & PATCH):**
  ```json
  {
    "rental_id": "string (opsional)",
    "title": "string",
    "message": "string",
    "type": "string (opsional, misal: INFO, WARNING)"
  }
  ```

### `POST /system-notifications/{id}/send`
- **Akses:** Admin
- **Fungsi:** Memicu (*trigger*) pengiriman email manual ke user terkait menggunakan antrean (*Queue*).

---

## 11. Reports (Laporan)

### `GET /reports/statistics`
- **Akses:** Admin
- **Fungsi:** Mengambil total pendapatan bulan ini, jumlah properti, jumlah user, dll.

### `GET /reports/annual-summary`
- **Akses:** Admin
- **Fungsi:** Mendapatkan grafik bulanan dalam setahun (pendapatan bulanan, total transaksi sukses, selisih persentase pertumbuhan dari bulan sebelumnya).
- **Request (Query):** `year=2026`.

---

## 12. Activity Logs

### `GET /activity-logs`
- **Akses:** Admin
- **Fungsi:** Melihat rekaman sistem audit trail (log semua kejadian seperti booking, bayar tagihan, dsb).

---
