# Dokumentasi Backend — SIRS Sederhana (Express.js + MySQL)

Backend REST API untuk Sistem Informasi Rumah Sakit Sederhana (**Dokter – Farmasi – Pasien**) menggunakan **Node.js (ESM)**, **Express.js**, **JWT**, dan **MySQL (`mysql2/promise`)**.

---

## 1. Struktur Folder

```text
backend-express/
├── src/
│   ├── config/
│   │   └── db.js                   # Pool koneksi MySQL & helper withTransaction()
│   ├── middlewares/
│   │   ├── auth.js                 # Verifikasi JWT (authenticate) & RBAC (authorizeRoles)
│   │   └── errorHandler.js         # Format respons error JSON terpusat
│   ├── routes/
│   │   └── api.js                  # Definisi seluruh endpoint /api/v1
│   ├── services/
│   │   ├── authService.js          # Login, register pasien, profil aktif
│   │   ├── patientService.js       # Daftar & tambah pasien
│   │   ├── medicineService.js      # Daftar/tambah obat (kode otomatis OBT-XXX), restock, mutasi stok
│   │   ├── prescriptionService.js  # Buat resep atomik (FOR UPDATE) & dispense resep
│   │   └── followupService.js      # Permintaan follow up stok dokter -> farmasi
│   ├── scripts/
│   │   └── seed.js                 # Menjalankan database/schema.sql & database/seed.sql
│   ├── utils/
│   │   └── errors.js               # Class AppError (statusCode, code, message, details)
│   ├── app.js                      # Konfigurasi Express, Helmet, CORS, router
│   └── server.js                   # Entrypoint HTTP server
├── tests/
│   └── prescriptionAndRestock.test.js # Unit test logika resep, kekurangan stok, restock, & dispense
├── .env.example
└── package.json
```

---

## 2. Konfigurasi & Setup Database MySQL

### Variabel Environment (`.env`)
Salin `.env.example` menjadi `.env`, lalu sesuaikan:

```env
PORT=4000
NODE_ENV=development

DB_HOST=localhost
DB_PORT=3306
DB_USER=root
DB_PASSWORD=
DB_NAME=sirs_sederhana

JWT_SECRET=ganti_dengan_secret_yang_kuat_minimal_32_karakter
JWT_EXPIRES_IN=1d
CORS_ORIGIN=http://localhost:8000
```

### Inisialisasi & Seed Database
Pastikan service MySQL (mis. Laragon) sedang aktif, lalu jalankan:

```bash
npm install
npm run seed
```

Script `npm run seed` akan mengeksekusi `../database/schema.sql` dan `../database/seed.sql` untuk membentuk 9 tabel MySQL:
1. `users` — Akun login (`dokter`, `farmasi`, `pasien`) dengan password hash `bcryptjs`.
2. `doctors` — Profil dokter (`str_number`, `specialization`).
3. `pharmacists` — Profil apoteker/farmasi (`sipa_number`).
4. `patients` — Profil pasien & Nomor Rekam Medis unik (`medical_record_number`).
5. `medicines` — Master data obat (`code`, `name`, `category`, `unit`, `stock`, `min_stock`, `price`).
6. `prescriptions` — Header resep (`siap_diambil`, `selesai`, `dibatalkan`).
7. `prescription_items` — Rincian item obat, jumlah, dan dosis pada resep.
8. `stock_followups` — Permintaan follow up stok (`menunggu_farmasi`, `stok_tersedia`, `sudah_diresepkan`, `dibatalkan`).
9. `stock_movements` — Audit trail mutasi stok (`masuk` / `keluar`).

---

## 3. Menjalankan Server & Testing

```bash
# Mode development (auto-reload dengan node --watch)
npm run dev

# Mode production
npm start

# Menjalankan unit test (node --test)
npm test
```

Base URL lokal: `http://localhost:4000/api/v1`

---

## 4. Referensi REST API (`/api/v1`)

Seluruh endpoint selain `/health`, `/auth/login`, dan `/auth/register-patient` wajib menyertakan header:

```http
Authorization: Bearer <JWT_TOKEN>
```

### Ringkasan Endpoint

| Method | Endpoint | Role Diizinkan | Keterangan |
| :--- | :--- | :--- | :--- |
| `GET` | `/health` | Publik | Cek status kesehatan API |
| `POST` | `/auth/login` | Publik | Login dan mendapatkan JWT + profil role |
| `POST` | `/auth/register-patient` | Publik | Registrasi akun pasien baru + No. RM otomatis |
| `GET` | `/auth/me` | Semua role login | Mengambil data user & profil aktif |
| `GET` | `/patients` | `dokter`, `farmasi` | Daftar & pencarian pasien (`?search=`) |
| `POST` | `/patients` | `dokter`, `farmasi` | Menambahkan data pasien baru |
| `GET` | `/medicines` | Semua role login | Daftar obat + `availability_status` (`tersedia`/`menipis`/`habis`) |
| `POST` | `/medicines` | `farmasi` | Tambah master obat baru (kode otomatis `OBT-XXX` jika tidak dikirim) |
| `PATCH` | `/medicines/:id/restock` | `farmasi` | Tambah stok obat, catat mutasi, & otomatis penuhi follow up terkait |
| `GET` | `/stock-movements` | `farmasi`, `dokter` | Riwayat mutasi stok terbaru (`?limit=50`) |
| `GET` | `/prescriptions` | Semua role login | Daftar resep terfilter otomatis per role (`?status=`) |
| `POST` | `/prescriptions` | `dokter` | Membuat resep baru dengan pemotongan stok atomik |
| `PATCH` | `/prescriptions/:id/dispense` | `farmasi` | Menyerahkan obat ke pasien (`siap_diambil` → `selesai`) |
| `GET` | `/followups` | `dokter`, `farmasi` | Daftar follow up stok (`?status=`) |
| `POST` | `/followups` | `dokter` | Mengirim permintaan follow up obat kosong/kurang ke farmasi |

---

### Contoh Request & Response Utama

#### 1) Login (`POST /api/v1/auth/login`)
```bash
curl -X POST http://localhost:4000/api/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"dokter@sirs.local","password":"password123"}'
```

#### 2) Tambah Master Obat (`POST /api/v1/medicines` — Role `farmasi`)
Field `code` bersifat opsional; jika tidak dikirim, backend otomatis membuat kode berurutan `OBT-XXX`.
```bash
curl -X POST http://localhost:4000/api/v1/medicines \
  -H "Authorization: Bearer <TOKEN_FARMASI>" \
  -H "Content-Type: application/json" \
  -d '{"name":"Ibuprofen 400mg","category":"Analgesik","unit":"tablet","stock":25}'
```

#### 3) Buat Resep (`POST /api/v1/prescriptions` — Role `dokter`)
```bash
curl -X POST http://localhost:4000/api/v1/prescriptions \
  -H "Authorization: Bearer <TOKEN_DOKTER>" \
  -H "Content-Type: application/json" \
  -d '{
    "patientId": 1,
    "diagnosis": "Demam akut",
    "notes": "Banyak minum air putih",
    "items": [
      { "medicineId": 1, "quantity": 10, "dosage": "3x1 sesudah makan" }
    ]
  }'
```

**Respons jika stok kurang/habis (`HTTP 409 Conflict`):**
```json
{
  "success": false,
  "code": "INSUFFICIENT_STOCK",
  "message": "Stok obat tidak mencukupi. Lakukan follow up ke farmasi untuk penambahan stok.",
  "details": {
    "shortages": [
      {
        "medicine_id": 4,
        "medicine_code": "OBT-004",
        "medicine_name": "Cetirizine 10mg",
        "unit": "tablet",
        "available_stock": 0,
        "requested_quantity": 10,
        "shortage_quantity": 10
      }
    ]
  }
}
```

#### 4) Follow Up ke Farmasi (`POST /api/v1/followups` — Role `dokter`)
```bash
curl -X POST http://localhost:4000/api/v1/followups \
  -H "Authorization: Bearer <TOKEN_DOKTER>" \
  -H "Content-Type: application/json" \
  -d '{"medicineId":4,"patientId":1,"requestedQty":10,"doctorNote":"Stok habis, butuh untuk pasien"}'
```

#### 5) Restock Obat (`PATCH /api/v1/medicines/:id/restock` — Role `farmasi`)
Saat stok baru sudah mencukupi `requested_qty`, seluruh follow up `menunggu_farmasi` untuk obat tersebut otomatis berubah status menjadi `stok_tersedia`.
```bash
curl -X PATCH http://localhost:4000/api/v1/medicines/4/restock \
  -H "Authorization: Bearer <TOKEN_FARMASI>" \
  -H "Content-Type: application/json" \
  -d '{"quantity":30,"notes":"Restock dari gudang utama"}'
```

---

## 5. Kode Error Standar

| HTTP Status | `code` | Arti |
| :--- | :--- | :--- |
| `400` | `VALIDATION_ERROR` | Input wajib belum lengkap atau tidak valid |
| `401` | `UNAUTHORIZED` / `INVALID_TOKEN` / `INVALID_CREDENTIALS` | Token tidak ada, kedaluwarsa, atau kredensial salah |
| `403` | `FORBIDDEN` | Role tidak memiliki hak akses endpoint |
| `404` | `NOT_FOUND` / `*_NOT_FOUND` | Endpoint atau data tidak ditemukan |
| `409` | `INSUFFICIENT_STOCK` / `DUPLICATE_ENTRY` / `INVALID_PRESCRIPTION_STATUS` | Konflik stok, duplikat unik, atau status resep tidak valid |
| `500` | `INTERNAL_SERVER_ERROR` | Kesalahan internal server |

---

## 6. Akun Demo (Hasil Seed)
Password seluruh akun demo: **`password123`**
- Dokter: `dokter@sirs.local`
- Farmasi: `farmasi@sirs.local`
- Pasien 1: `pasien1@sirs.local`
- Pasien 2: `pasien2@sirs.local`
