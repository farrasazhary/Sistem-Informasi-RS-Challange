# SIRS Sederhana (Dokter – Farmasi – Pasien)

Sistem Informasi Rumah Sakit sederhana yang berfokus pada alur inti **Dokter – Farmasi – Pasien** dengan arsitektur terpisah:

- **Frontend Web**: Laravel 12 (`frontend-laravel/`)
- **Backend REST API**: Express.js + `mysql2` (`backend-express/`)
- **Database**: MySQL (`database/schema.sql` & `database/seed.sql`)

---

## Dokumentasi Lengkap (Terpisah)

- **Dokumentasi Backend (Express API & MySQL)**: [backend-express/README.md](backend-express/README.md)
  *Berisi struktur folder, setup MySQL, daftar lengkap endpoint `/api/v1`, contoh `curl` request/response, kode error, dan cara testing.*
- **Dokumentasi Frontend (Laravel 12)**: [frontend-laravel/README.md](frontend-laravel/README.md)
  *Berisi alur komunikasi Laravel ↔ Express (`ApiService`), daftar web routes, panduan fitur UI per role (Dokter, Farmasi, Pasien), dan cara instalasi.*

---

## Ringkasan Alur Logika Utama

1. **Dokter meresepkan obat**:
   - Obat yang stoknya habis dinonaktifkan di UI dan tidak bisa diklik untuk diresepkan.
   - Jika stok mencukupi → resep tersimpan (`siap_diambil`), stok dikurangi secara atomik (`SELECT ... FOR UPDATE`), dan mutasi stok dicatat.
   - Jika stok kosong/kurang → dokter mengirim **Follow Up ke Farmasi**.
2. **Farmasi menindaklanjuti Follow Up**:
   - Farmasi melakukan **Restock** obat → saat stok memenuhi kebutuhan, status follow up otomatis menjadi **`stok_tersedia`**.
   - Dokter menekan **Resepkan Sekarang** untuk langsung meresepkan obat ke pasien.
3. **Penyerahan & Portal Pasien**:
   - Farmasi menyerahkan obat (`selesai`) → pasien melihat Nomor Rekam Medis, rincian dosis, dan status resep di portal pasien.

---

## Quick Start Lokal

Pastikan **MySQL (Laragon)** sudah aktif, lalu jalankan 2 terminal:

**Terminal 1 — Backend Express (`http://localhost:4000`)**
```bash
cd backend-express
cp .env.example .env
npm install
npm run seed
npm run dev
```

**Terminal 2 — Frontend Laravel (`http://localhost:8000`)**
```bash
cd frontend-laravel
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=localhost --port=8000
```

### Akun Demo (Password: `password123`)
| Role | Email |
| :--- | :--- |
| **Dokter** | `dokter@sirs.local` |
| **Farmasi** | `farmasi@sirs.local` |
| **Pasien 1** | `pasien1@sirs.local` |
| **Pasien 2** | `pasien2@sirs.local` |
