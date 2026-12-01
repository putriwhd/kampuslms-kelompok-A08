# Laporan Pengujian Integrasi Alur Penuh (Server Produksi) — KampusLMS

Dokumen ini mencatat rencana dan hasil uji integrasi *end-to-end* 7 langkah lintas peran pada server produksi KampusLMS, beserta daftar kejanggalan yang ditemukan selama pemeriksaan repositori/deployment dan perbaikan yang telah dilakukan.

---

## 1. Identitas Lingkungan Uji Produksi

| Informasi | Nilai |
| :--- | :--- |
| **URL Produksi** | `https://kampuslms-kelompok-a08-production-66912567.up.railway.app` |
| **Platform & Runtime** | Railway (Docker, PHP 8.4, Apache, Supervisor) |
| **Database & Queue** | MySQL Managed Database (`QUEUE_CONNECTION=database`, `php artisan queue:work` aktif via Supervisor) |
| **Zona Waktu Server** | `Asia/Jakarta` (WIB) |
| **Tanggal Pengujian Live** | _[Isi tanggal saat uji live dilakukan]_ |
| **Pelaksana Uji** | _[Isi nama penguji]_ |

---

## 2. Skenario Uji Alur Penuh 7 Langkah (Server Live)

> **Catatan:** Kolom **Hasil Aktual**, **Status**, dan **Bukti / Catatan** sengaja disiapkan kosong sebagai *placeholder* untuk diisi setelah pengujian langsung dijalankan bersama di server produksi Railway.

| Langkah | Aktor | Skenario Pengujian | Ekspektasi Sistem | Hasil Aktual | Status | Bukti / Catatan |
| :---: | :--- | :--- | :--- | :--- | :---: | :--- |
| **1** | **Admin** | Login ke panel Admin, membuat akun mahasiswa/dosen uji, dan membuat mata kuliah baru (mis. 3 SKS, status `active`, menetapkan dosen pengampu). | Mata kuliah dan pengguna tersimpan di database produksi, tampil pada daftar mata kuliah, dan muncul pesan sukses Bahasa Indonesia. | _[Isi hasil aktual]_ | _[LULUS / GAGAL]_ | _[Isi catatan / screenshot]_ |
| **2** | **Mahasiswa & Dosen** | Mahasiswa membuka **Daftar Kelas**, mengajukan gabung ke kelas baru (batas 24 SKS & kuota 25 mahasiswa), lalu Dosen menyetujui permintaan tersebut. | Status pengajuan berubah menjadi disetujui, mahasiswa masuk ke daftar peserta kelas, SKS bertambah, dan notifikasi persetujuan diterima mahasiswa. | _[Isi hasil aktual]_ | _[LULUS / GAGAL]_ | _[Isi catatan / screenshot]_ |
| **3** | **Dosen** | Dosen mengunggah materi bertipe berkas (`PDF`/`PPTX`/`DOCX`) maupun tautan eksternal ke kelas tersebut. | Materi tersimpan di disk privat `local`, tampil di daftar materi kelas, dan pesan sukses muncul. | _[Isi hasil aktual]_ | _[LULUS / GAGAL]_ | _[Isi catatan / screenshot]_ |
| **4** | **Mahasiswa** | Mahasiswa terdaftar membuka detail materi dan mengunduh berkas materi; uji juga mahasiswa lain (tidak terdaftar) mencoba mengakses URL materi yang sama. | Mahasiswa terdaftar berhasil mengunduh berkas (`200 OK`); mahasiswa tidak terdaftar ditolak dengan `403 Forbidden`. | _[Isi hasil aktual]_ | _[LULUS / GAGAL]_ | _[Isi catatan / screenshot]_ |
| **5** | **Dosen & Mahasiswa** | Dosen membuat tugas baru berstatus `published` dengan tenggat waktu WIB (`Asia/Jakarta`), lalu Mahasiswa memeriksa pusat notifikasi. | Tugas tampil di kelas, dan notifikasi tugas baru langsung diterima oleh mahasiswa yang terdaftar di kelas tersebut. | _[Isi hasil aktual]_ | _[LULUS / GAGAL]_ | _[Isi catatan / screenshot]_ |
| **6** | **Mahasiswa** | Mahasiswa mengumpulkan berkas jawaban (`PDF`/`DOC`/`DOCX`) sebelum tenggat waktu, lalu mencoba mengunduh ulang berkas miliknya (serta uji akses mahasiswa lain). | Pengumpulan tercatat tepat waktu (`is_late = false`), berkas dapat diunduh pemiliknya, dan mahasiswa lain ditolak (`403 Forbidden`). | _[Isi hasil aktual]_ | _[LULUS / GAGAL]_ | _[Isi catatan / screenshot]_ |
| **7** | **Dosen & Mahasiswa** | Dosen membuka daftar pengumpulan, memberi nilai dan umpan balik, lalu Mahasiswa memeriksa notifikasi dan halaman **Rekap Nilai**. | Nilai tersimpan, worker `queue:work` memproses notifikasi nilai masuk ke akun mahasiswa, dan skor tampil pada rekap nilai mahasiswa. | _[Isi hasil aktual]_ | _[LULUS / GAGAL]_ | _[Isi catatan / screenshot]_ |

---

## 3. Verifikasi Tambahan yang Sudah Tercatat Sebelumnya (Baseline Produksi)

Sebelum uji 7 langkah di atas dijalankan bersama, catatan pengujian produksi berikut sudah terdokumentasi di [`docs/deployment.md`](deployment.md):
1. **Keamanan berkas sensitif (`curl -I`):** Path `/.env`, `/storage/logs/laravel.log`, dan `/composer.json` seluruhnya mengembalikan `HTTP 404 Not Found`.
2. **Skrip otorisasi API (`scripts/test-authz.sh`):** 20 dari 20 skenario otorisasi API terhadap `https://kampuslms-kelompok-a08-production-66912567.up.railway.app/api/v1` memperoleh status **PASS**.
3. **Suite pengujian otomatis lokal (`php artisan test`):** Seluruh **120 test (840 assertions)** berstatus **PASSED** setelah penambahan test regresi endpoint hapus mata kuliah API.

---

## 4. Temuan Kejanggalan & Perbaikan yang Dilakukan

Selama proses integrasi, pengujian, dan audit kode akhir (Minggu 14–15), ditemukan beberapa kejanggalan nyata beserta penanganannya:

| No. | Kejanggalan yang Ditemukan | Dampak | Perbaikan yang Dilakukan | Status |
| :---: | :--- | :--- | :--- | :---: |
| **1** | **Zona waktu server tidak konsisten (`Asia/Makassar` vs `Asia/Jakarta`) & *hardcode* di controller.** | Batas waktu pengumpulan tugas (`is_late`) bergeser 1 jam terhadap WIB jika server/env berbeda zona waktu. | Mengubah fallback `config/app.php` dan `.env.example` menjadi `APP_TIMEZONE=Asia/Jakarta`, serta mengganti `now('Asia/Makassar')` di `Api\SubmissionController::saveSubmission()` agar membaca `config('app.timezone', 'Asia/Jakarta')`. *(Wajib disinkronkan pula pada environment Railway).* | ✅ Diperbaiki di Backend |
| **2** | **Bahasa dan istilah pesan backend belum seragam.** Terdapat kata campuran (*"Nilai submission"*, *"link"*, *"logout"*) serta 4 *FormRequest* autentikasi dan validasi *inline* yang masih memakai pesan bawaan bahasa Inggris. | Pengguna menerima campuran pesan Bahasa Indonesia dan Inggris saat validasi gagal atau aksi selesai. | Menyeragamkan seluruh flash message ke Bahasa Indonesia baku dengan nada pasif sopan berakhiran titik, serta menambahkan method `messages()` Bahasa Indonesia pada `LoginRequest`, `RegisterRequest`, `ForgotPasswordRequest`, `ResetPasswordRequest`, dan validasi *inline* di controller. | ✅ Diperbaiki di Backend |
| **3** | **Terdapat kode komentar mati dan 1 route web menganggur.** | Meninggalkan sisa *boilerplate* komentar dan route `mahasiswa.assignments.submit` yang tidak pernah dipakai oleh view maupun test. | Membersihkan komentar tidak terpakai di `User.php`, `Controller.php`, `AppServiceProvider.php`, `TelescopeServiceProvider.php`, menghapus route menganggur di `routes/web.php`, serta merapikan 58 file backend dengan Laravel Pint. | ✅ Diperbaiki di Backend |
| **4** | **Notifikasi tugas baru / pendaftaran dan data pengguna awal sempat bermasalah di deployment awal** *(catatan `docs/deployment.md`)* | Notifikasi tidak masuk ketika worker antrean mati atau gagal, dan akun demo mahasiswa sempat hanya berjumlah 2 akun. | Menambahkan `DemoAccountSeeder` (30 mahasiswa + dosen/admin terpisah), menjalankan Supervisor untuk `apache2-foreground` + `php artisan queue:work`, serta menguji dispatch notifikasi di `CriticalAccessControlTest`. | ✅ Diperbaiki & Terverifikasi |
| **5** | **Temuan inkonsistensi di sisi antarmuka (`resources/views/`, catatan untuk koordinasi Frontend):** <br>• `APP_LOCALE` masih `en` sehingga `diffForHumans()` masih berbahasa Inggris.<br>• 6 halaman Blade merender ulang alert `session('success')`/`session('error')` padahal `layout.blade.php` sudah merendernya (alert muncul ganda).<br>• Format tanggal di Blade masih terbagi (`d M Y, H:i`, `d M Y`, dan `diffForHumans()`), serta masih ada sedikit label Inggris (`Draft`, `Password`, `Reset`). | Tampilan pesan notifikasi alert muncul dua kali di beberapa halaman dan format waktu belum seragam di UI. | Dicatat sebagai bahan penyelarasan lanjutan pada bagian Frontend (`resources/views/*.blade.php`) dan konfigurasi `APP_LOCALE=id` jika disepakati tim. | 📝 Catatan Tindak Lanjut |
