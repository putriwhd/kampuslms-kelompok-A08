# KampusLMS — Kelompok A08

Platform *Learning Management System* (LMS) berbasis web dan REST API yang dibangun dengan **Laravel 12** untuk mendukung pengelolaan mata kuliah, distribusi materi perkuliahan, penugasan, pengumpulan tugas, penilaian, serta notifikasi akademik bagi peran **Admin**, **Dosen**, dan **Mahasiswa**.

**Tautan Aplikasi Live:** [https://kampuslms-kelompok-a08-production-66912567.up.railway.app](https://kampuslms-kelompok-a08-production-66912567.up.railway.app)  
**Repositori GitHub:** [https://github.com/putriwhd/kampuslms-kelompok-A08](https://github.com/putriwhd/kampuslms-kelompok-A08)

---

## Anggota

Pembagian kontribusi disusun secara jujur berdasarkan riwayat *commit* pada repositori (`git shortlog -sn --all`):

| Nama | NIM | Bagian yang dikerjakan |
| :--- | :---: | :--- |
| Putri Nurwahid (`putri` — 123 commit) | 10241063 | **Backend & Deployment Lead:** Autentikasi, otorisasi (`EnsureUserHasRole`, Policy), sistem notifikasi & antrean database (`queue:work`), fitur pendaftaran kelas mandiri (*self-enrollment*), konfigurasi Docker/Supervisor & deployment Railway, serta pengujian alur kritis dan penyeragaman backend. |
| Syarifah Nazwa Aulia Hikmah (`syarifah-nazwa` / `Syarifah Nazwa Aulia Hikmah` / `Synzwaa` — 91 commit) | 10241069 | **Frontend:** Antarmuka dashboard & modul akademik, integrasi API Resources, pengujian tampilan perangkat seluler, serta penyusunan `docs/deployment.md`. |
| Sarah Adelia Winata (`sarahadelia123` / `sarah adelia winata` — 55 commit) | 10241065 | **Backend:** Model Eloquent, API controller, Policy anti-IDOR, validasi tenggat waktu pengumpulan, serta audit keamanan produksi. |
| Siti Fatimah (`21ftmah-gif` / `Fatim` — 149 commit) | 10241067 | **Frontend & Database:** Antarmuka dan alur CRUD Mata Kuliah & Pengguna, pengujian akun demo di server live, optimasi *query* database (anti-N+1 & pagination) & seeder, serta konfigurasi awal `Dockerfile`. |

---

## Fitur

### Wajib
- **Autentikasi & Otorisasi Multi-Peran:** Login, registrasi mahasiswa (`/register`), lupa/reset kata sandi, dan pembatasan akses berbasis peran (`admin`, `dosen`, `mahasiswa`) pada route web (`role:*`) maupun REST API (`/api/v1` via Laravel Sanctum).
- **Manajemen Pengguna & Mata Kuliah (Admin):** CRUD pengguna, CRUD mata kuliah, penetapan dosen pengampu, serta pengelolaan peserta kelas dengan batas kapasitas dan total SKS.
- **Materi Perkuliahan:** Pengelolaan materi bertipe berkas privat (`PDF`, `PPTX`, `DOCX` maksimal 20 MB disimpan di disk `local` non-publik) dan tautan eksternal (`link`), dilindungi `MaterialPolicy`.
- **Tugas & Pengumpulan:** Pembuatan tugas berstatus `draft`/`published` dengan tenggat waktu (`APP_TIMEZONE=Asia/Jakarta`) dan opsi `allow_late`, pengumpulan berkas oleh mahasiswa terdaftar (maksimal 5 MB), pembatasan kumpul ulang di web, serta unduhan berkas terproteksi `SubmissionPolicy`.
- **Penilaian & Rekap Nilai:** Pemberian nilai dan umpan balik oleh dosen pengampu serta halaman rekap nilai untuk dosen dan mahasiswa.
- **Notifikasi & Antrean Database:** Notifikasi in-app untuk publikasi tugas baru, pengumpulan tugas, persetujuan/penolakan pendaftaran kelas, dan pemberian nilai (diproses melalui `QUEUE_CONNECTION=database`).

### Diferensiasi: Pendaftaran Kelas Mandiri (Self-Enrollment) dengan Batas SKS & Kuota
- **Daftar Kelas Mahasiswa:** Mahasiswa dapat melihat katalog/daftar kelas aktif, memantau sisa kuota SKS yang dimiliki, dan melihat jumlah kuota mahasiswa pada setiap kelas.
- **Validasi Aturan Akademik di Server:** Sistem otomatis menolak pengajuan atau persetujuan apabila kelas sudah mencapai kapasitas maksimal **25 mahasiswa** atau total SKS aktif mahasiswa akan melebihi **24 SKS**.
- **Alur Persetujuan Dosen:** Pengajuan masuk berstatus `pending` dan memicu notifikasi ke dosen pengampu untuk disetujui atau ditolak beserta alasan penolakan, serta daftar peserta kelas dapat dilihat oleh mahasiswa terdaftar, dosen pengampu, dan admin.

---

## Teknologi

Laravel 12, MySQL, Blade + CSS kustom (Vite), queue database

*(Pendukung tambahan: Laravel Sanctum untuk autentikasi REST API, PHPUnit untuk feature/unit test, Laravel Pint untuk standar kode, serta Docker + Apache + Supervisor untuk deployment Railway).*

---

## Instalasi lokal

### Prasyarat
- PHP `^8.3` beserta ekstensi standar Laravel (`pdo_mysql`, `mbstring`, `openssl`, `xml`, `ctype`, `json`, `bcmath`, `curl`, `fileinfo`)
- Composer `2.x`
- Node.js `v18+` & NPM
- MySQL / MariaDB `8.0+` (atau SQLite)

### Langkah Instalasi
1. **Klon repositori dan masuk ke folder proyek:**
   ```bash
   git clone https://github.com/putriwhd/kampuslms-kelompok-A08.git
   cd kampuslms-kelompok-A08
   ```
2. **Instal dependensi PHP dan frontend, lalu bangun aset:**
   ```bash
   composer install
   npm install
   npm run build
   ```
3. **Salin dan sesuaikan berkas environment:**
   ```bash
   cp .env.example .env
   ```
   Sesuaikan koneksi database dan pastikan konfigurasi zona waktu serta antrean berikut terpasang pada `.env`:
   ```env
   APP_TIMEZONE=Asia/Jakarta
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=kampuslms
   DB_USERNAME=root
   DB_PASSWORD=
   QUEUE_CONNECTION=database
   ```
4. **Buat application key, jalankan migrasi, dan isi data demo:**
   ```bash
   php artisan key:generate
   php artisan migrate --seed
   ```
5. **Jalankan server aplikasi dan queue worker (pada dua terminal terpisah):**
   ```bash
   php artisan serve
   ```
   ```bash
   php artisan queue:work
   ```
   Akses aplikasi melalui **[http://127.0.0.1:8000](http://127.0.0.1:8000)**.

> **Catatan migrasi antrean & notifikasi:** Tabel `jobs`, `job_batches`, `failed_jobs`, dan `notifications` sudah tersedia di `database/migrations/`, jadi jangan menjalankan `php artisan make:queue-table` atau `php artisan make:notifications-table` lagi.

---

## Akun demo

Data akun demo lokal disediakan oleh `Database\Seeders\DemoAccountSeeder` dengan kata sandi bawaan **`password`**:

| Peran | Email | NIM / NIP | Keterangan |
| :--- | :--- | :--- | :--- |
| **Admin** | `admin@kampuslms.test` | `ADM001` | Akses penuh pengelolaan pengguna dan mata kuliah |
| **Dosen** | `dosen@kampuslms.test` | `NIP001` | Dosen pengampu mata kuliah demo utama |
| **Dosen 2** | `dosen2@kampuslms.test` | `NIP002` | Dosen pengampu terpisah untuk uji batas kepemilikan |
| **Mahasiswa** | `mahasiswa@kampuslms.test` | `MHS0001` | Mahasiswa terdaftar pada kelas demo |
| **Mahasiswa 2** | `mahasiswa2@kampuslms.test` | `MHS0002` | Mahasiswa belum terdaftar untuk uji *self-enrollment* & batas akses |

*(Catatan: Untuk server produksi live Railway, kata sandi akun demo disesuaikan demi keamanan dan tidak dipublikasikan di repositori).*

---

## Menjalankan test

Pastikan konfigurasi database pengujian pada `.env` / `phpunit.xml` siap, lalu jalankan seluruh rangkaian test:

```bash
php artisan test
```

Untuk menjalankan 20 *feature test* alur kritis (autentikasi, CRUD, *enrollment*, materi, pengumpulan, unduhan, penilaian, dan notifikasi):

```bash
php artisan test --filter=CriticalAccessControlTest
```

Untuk memeriksa dan merapikan standar kode PHP dengan Laravel Pint:

```bash
./vendor/bin/pint --test
```

Status rangkaian pengujian lokal saat ini: **119 passed (837 assertions)**.

---

## Deployment

Aplikasi di-deploy ke **Railway** menggunakan **Docker** (`Dockerfile`), **PHP 8.4**, **Apache**, dan **MySQL Managed Database**, dengan **Supervisor** (`supervisord.conf`) yang menjalankan `apache2-foreground` dan `php artisan queue:work` secara bersamaan.

Variabel environment utama yang wajib dipastikan di Railway:
- `APP_ENV=production` & `APP_DEBUG=false`
- `APP_URL=https://kampuslms-kelompok-a08-production-66912567.up.railway.app`
- `APP_TIMEZONE=Asia/Jakarta`
- `QUEUE_CONNECTION=database`
- Konfigurasi database `DB_*` sesuai MySQL Managed Database Railway

Panduan langkah lengkap, konfigurasi Supervisor, serta catatan kendala deployment tersedia di [`docs/deployment.md`](docs/deployment.md).

---

## Struktur dokumentasi

- [`docs/api.md`](docs/api.md) — kontrak API
- [`docs/keamanan.md`](docs/keamanan.md) — titik rawan dan penanganannya
- [`docs/performa.md`](docs/performa.md) — pengukuran sebelum/sesudah
- [`docs/deployment.md`](docs/deployment.md) — langkah dan kendala
- [`docs/debugging.md`](docs/debugging.md) — bug yang ditemui
- [`docs/integrasi.md`](docs/integrasi.md) — hasil uji alur penuh
