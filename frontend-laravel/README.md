# Dokumentasi Frontend — SIRS Sederhana (Laravel 12)

Aplikasi web frontend untuk Sistem Informasi Rumah Sakit Sederhana (**Dokter – Farmasi – Pasien**) menggunakan **Laravel 12**, **Blade**, dan **Tailwind CSS**.

Frontend ini **tidak mengakses tabel bisnis MySQL secara langsung**—seluruh data diambil dan dikirim melalui **Express REST API** menggunakan HTTP Client bawaan Laravel.

---

## 1. Alur Komunikasi Laravel ↔ Express API

```text
Browser (Blade Form)
   │
   ▼
routes/web.php
   │  (Middleware: api.auth, api.role)
   ▼
Controller (Auth / Doctor / Pharmacy / Patient)
   │  (Dependency Injection)
   ▼
app/Services/ApiService.php  ──►  Http::withToken(session('api_token'))
   │
   ▼
Express API (http://localhost:4000/api/v1) ──► MySQL
```

- Alamat API disimpan di `.env` (`EXPRESS_API_URL`) dan dibaca melalui `config/services.php` (`config('services.express_api.url')`).
- Token JWT dan profil user hasil login disimpan di session file Laravel (`SESSION_DRIVER=file`).
- Jika Express mengembalikan `401`, `ApiService` otomatis menghapus session agar user diminta login ulang.

---

## 2. Struktur Folder Utama

```text
frontend-laravel/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AuthController.php          # Login, registrasi pasien, logout, redirect per role
│   │   │   ├── DoctorController.php        # Dashboard dokter, buat resep, kirim follow up
│   │   │   ├── PharmacyController.php      # Dashboard farmasi, tambah obat, restock, dispense
│   │   │   └── PatientController.php       # Portal pasien & riwayat resep
│   │   └── Middleware/
│   │       ├── EnsureApiAuthenticated.php  # Alias 'api.auth' (cek session token)
│   │       └── EnsureApiRole.php           # Alias 'api.role' (cek role dokter/farmasi/pasien)
│   ├── Services/
│   │   └── ApiService.php                  # Wrapper Laravel Http Client ke Express API
│   └── Support/
│       └── UiBadge.php                     # Helper class warna badge Tailwind per status
├── bootstrap/
│   └── app.php                             # Registrasi routing & alias middleware
├── config/
│   ├── app.php
│   ├── services.php                        # Konfigurasi express_api.url
│   └── session.php
├── resources/views/
│   ├── layouts/app.blade.php               # Layout utama, navbar role, flash alert, footer
│   ├── auth/
│   │   ├── login.blade.php                 # Form login + ikon mata password + akun demo
│   │   └── register.blade.php              # Form registrasi pasien + ikon mata password
│   ├── doctor/dashboard.blade.php          # Dashboard Dokter
│   ├── pharmacy/dashboard.blade.php        # Dashboard Farmasi
│   └── patient/dashboard.blade.php         # Portal Pasien
└── routes/web.php                          # Definisi seluruh route web
```

---

## 3. Daftar Web Routes (`routes/web.php`)

| Method | Path | Middleware | Controller & Method | Fungsi |
| :--- | :--- | :--- | :--- | :--- |
| `GET` | `/`, `/login` | - | `AuthController@showLogin` | Halaman login |
| `POST` | `/login` | - | `AuthController@login` | Proses login ke Express API |
| `GET` | `/register` | - | `AuthController@showRegister` | Halaman registrasi pasien |
| `POST` | `/register` | - | `AuthController@registerPatient` | Proses daftar pasien baru |
| `POST` | `/logout` | - | `AuthController@logout` | Hapus sesi & logout |
| `GET` | `/dokter` | `api.auth`, `api.role:dokter` | `DoctorController@dashboard` | Dashboard Dokter |
| `POST` | `/dokter/prescriptions` | `api.auth`, `api.role:dokter` | `DoctorController@storePrescription` | Simpan & kirim resep |
| `POST` | `/dokter/followups` | `api.auth`, `api.role:dokter` | `DoctorController@storeFollowup` | Kirim follow up stok ke farmasi |
| `GET` | `/farmasi` | `api.auth`, `api.role:farmasi` | `PharmacyController@dashboard` | Dashboard Farmasi |
| `POST` | `/farmasi/medicines` | `api.auth`, `api.role:farmasi` | `PharmacyController@storeMedicine` | Tambah master obat baru |
| `POST` | `/farmasi/medicines/{id}/restock` | `api.auth`, `api.role:farmasi` | `PharmacyController@restockMedicine` | Tambah stok obat |
| `POST` | `/farmasi/prescriptions/{id}/dispense` | `api.auth`, `api.role:farmasi` | `PharmacyController@dispensePrescription` | Serahkan obat ke pasien |
| `GET` | `/pasien` | `api.auth`, `api.role:pasien` | `PatientController@dashboard` | Portal Pasien |

---

## 4. Fitur UI per Role

### Autentikasi (`/login` & `/register`)
- Form login satu pintu yang otomatis mengarahkan user ke `/dokter`, `/farmasi`, atau `/pasien` sesuai role.
- Dilengkapi **ikon mata** (tampilkan/sembunyikan password) pada halaman login maupun registrasi pasien.
- Tombol *quick-fill* akun demo (`Dokter`, `Farmasi`, `Pasien`) pada halaman login untuk pengujian cepat.

### Dashboard Dokter (`/dokter`)
- **Buat Resep Obat Pasien**:
  - Dropdown obat otomatis menonaktifkan (`disabled`) obat yang stoknya habis (`0`).
  - Validasi stok real-time saat dokter mengisi jumlah melebihi stok tersisa (memunculkan peringatan & tombol cepat **Follow Up Farmasi**, sekaligus menonaktifkan submit).
  - Fallback server-side: jika terjadi race condition (`409 INSUFFICIENT_STOCK`), muncul panel follow up cepat per obat yang kurang.
- **Katalog Obat Interaktif (Panel Kanan)**:
  - Pencarian cepat berdasarkan nama/kode/kategori obat.
  - Obat tersedia punya tombol **`+ Pilih ke Resep`**; obat habis tampil redup dengan tombol **`Tidak Tersedia`** (`disabled`) dan tombol **`Follow Up`**.
- **Follow Up Stok ke Farmasi**:
  - Saat farmasi melakukan restock hingga memenuhi kebutuhan, status berubah jadi **`stok tersedia`** dan muncul tombol **`Resepkan Sekarang`** yang langsung mengisi form resep.
- **Riwayat Resep**: Menampilkan daftar resep yang pernah dibuat dokter beserta status penyerahannya.

### Dashboard Farmasi (`/farmasi`)
- **Permintaan Follow Up Stok dari Dokter**: Menampilkan permintaan obat dari dokter beserta tombol **`+ Tambah Stok`** langsung di baris terkait.
- **Antrean Resep Masuk**: Daftar resep dari dokter dengan tombol **`Serahkan Obat ke Pasien`** (`siap diambil` → `selesai`).
- **Master Data & Stok Obat**: Tabel seluruh obat dengan aksi restock cepat (`+ Stok`).
- **Tambah Master Obat Baru**: Input ringkas (**Nama Obat**, **Kategori**, dropdown **Jenis / Satuan** `Tablet`/`Kapsul`/`Botol`, dan **Stok**) dengan kode obat `OBT-XXX` dibuat otomatis oleh backend.
- **Mutasi Stok Terbaru**: Log 20 mutasi stok masuk/keluar terakhir.

### Portal Pasien (`/pasien`)
- **Kartu Identitas & Nomor Rekam Medis** (`RM-XXXX`, jenis kelamin, tanggal lahir, no. HP, alamat).
- **Riwayat Resep Obat Saya**: Menampilkan diagnosa, nama dokter, rincian obat & dosis, serta status pengambilan (`Siap Diambil di Farmasi` / `Sudah Diserahkan Farmasi`).

---

## 5. Instalasi & Cara Menjalankan

### Prasyarat
- **PHP >= 8.2** (termasuk ekstensi `zip` aktif untuk Composer—di Laragon: klik kanan → *PHP* → *Extensions* → centang `zip`).
- **Composer**.
- **Backend Express** sudah berjalan di `http://localhost:4000/api/v1`.

### Langkah Setup
```bash
cd frontend-laravel
cp .env.example .env
composer install
php artisan key:generate
php artisan serve --host=localhost --port=8000
```

Buka di browser: `http://localhost:8000`
