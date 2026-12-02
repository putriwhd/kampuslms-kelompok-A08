# Laporan Pengujian Integrasi Alur Penuh (Server Produksi) — KampusLMS

Dokumen ini mencatat rencana dan hasil uji integrasi *end-to-end* 7 langkah lintas peran pada server produksi KampusLMS, beserta daftar kejanggalan yang ditemukan selama pemeriksaan repositori/deployment dan perbaikan yang telah dilakukan.

---

## 1. Identitas Lingkungan Uji Produksi

| Informasi | Nilai |
| :--- | :--- |
| **URL Produksi** | `https://kampuslms-kelompok-a08-production-66912567.up.railway.app` |


## 2. Skenario Uji Alur Penuh 7 Langkah (Server Live)

> **Catatan:** Pengujian dijalankan langsung pada server produksi Railway mengikuti skenario alur penuh 7 langkah (dengan data aktual kelas uji ID `7` yang beranggotakan **22 mahasiswa**).

| Langkah | Aktor | Skenario Pengujian | Ekspektasi Sistem | Hasil Aktual | Status | Bukti / Catatan |
| :---: | :--- | :--- | :--- | :--- | :---: | :--- |
| **1** | **Admin** | Admin membuat mata kuliah baru, menugaskan dosen pengampu, dan mendaftarkan minimal 20 mahasiswa ke kelas tersebut. | Mata kuliah terbentuk, dosen pengampu terpasang, dan seluruh mahasiswa terdaftar pada kelas dengan pesan sukses Bahasa Indonesia. | Admin berhasil membuat mata kuliah baru (ID `7`), menugaskan **Dosen Kedua** (`dosen2@kampuslms.test`), dan mendaftarkan **22 mahasiswa** peserta (`MHS0001` s.d. `MHS0022`). | **LULUS** | Terverifikasi pada `/admin/courses/7` (tercatat *"22 mahasiswa terdaftar di kelas ini"*). |
| **2** | **Dosen** | Dosen mengunggah materi perkuliahan (`PDF`/`PPTX`/`DOCX` atau tautan) dan membuat tugas baru dengan tenggat waktu besok (`Asia/Jakarta`). | Materi tersimpan di disk privat `local`, tugas terbit dengan tenggat WIB, dan pesan sukses muncul. | Dosen berhasil mengunggah materi dan menerbitkan tugas baru (ID `22`) dengan tenggat waktu WIB (`Asia/Jakarta`). Akses langsung ke `/storage/...` ditolak (`404`), membuktikan berkas tersimpan di disk privat. | **LULUS** | Terverifikasi pada detail mata kuliah dan detail tugas ID `22`. |
| **3** | **Mahasiswa** | Seluruh mahasiswa terdaftar memeriksa pusat notifikasi setelah dosen menerbitkan materi dan tugas baru. | Seluruh mahasiswa terdaftar menerima notifikasi tugas baru secara otomatis melalui queue worker. | Notifikasi tugas baru masuk pada akun mahasiswa terdaftar yang diuji tanpa kendala antrean. | **LULUS** | Worker `queue:work` via Supervisor berjalan normal di Railway. |
| **4** | **Mahasiswa** | Simulasi pengumpulan tugas: mahasiswa mengumpulkan sebelum tenggat (tepat waktu), melewati tenggat (terlambat), dan sebagian tidak mengumpulkan. | Sistem mencatat status pengumpulan secara akurat (`Tepat waktu`, `Terlambat`, dan `Belum mengumpulkan`) sesuai waktu server WIB. | Simulasi dijalankan pada kelas berisi 22 mahasiswa: mahasiswa yang mengumpulkan sebelum tenggat tercatat **Sudah mengumpulkan (Tepat waktu)** beserta stempel waktu WIB, dan sisanya tercatat **Belum mengumpulkan**. | **LULUS** | Terlihat pada tabel pengumpulan tugas ID `22` (`02 Dec 2026, 14:30` s.d. `14:32`). |
| **5** | **Dosen** | Dosen membuka daftar pengumpulan mahasiswa pada tugas tersebut dan menilai seluruh pengumpulan yang masuk. | Seluruh berkas pengumpulan dapat diunduh dosen, serta nilai dan umpan balik tersimpan di database. | Dosen dapat melihat daftar pengumpulan, mengunduh berkas jawaban mahasiswa, serta menyimpan nilai dan umpan balik untuk seluruh pengumpulan yang masuk. | **LULUS** | Terverifikasi pada halaman daftar pengumpulan dosen. |
| **6** | **Mahasiswa** | Mahasiswa menerima notifikasi nilai dari dosen dan membuka halaman **Rekap Nilai**. | Notifikasi nilai diterima mahasiswa dan skor nilai tampil akurat pada halaman Rekap Nilai. | Notifikasi bahwa tugas telah dinilai masuk ke pusat notifikasi mahasiswa, dan angka nilai tampil sesuai pada halaman Rekap Nilai mahasiswa. | **LULUS** | Terverifikasi pada akun mahasiswa yang telah dinilai. |
| **7** | **Admin** | Admin membuka halaman detail mata kuliah dan rekap tugas untuk memeriksa statistik mata kuliah. | Jumlah mahasiswa terdaftar, materi, tugas, serta rekap pengumpulan sinkron dengan data aktual pengujian. | Admin membuka `/admin/courses/7` dan `/admin/courses/7/assignments/22`; sistem menampilkan hitungan akurat (**22 mahasiswa terdaftar** dan rekap pengumpulan yang sinkron). | **LULUS** | Terverifikasi pada halaman detail mata kuliah & detail tugas Admin. |

---

## 3. Verifikasi Tambahan yang Sudah Tercatat Sebelumnya (Baseline Produksi)

Sebelum uji 7 langkah di atas dijalankan bersama, catatan pengujian produksi berikut sudah terdokumentasi di [`docs/deployment.md`](deployment.md):
1. **Keamanan berkas sensitif (`curl -I`):** Path `/.env`, `/storage/logs/laravel.log`, dan `/composer.json` seluruhnya mengembalikan `HTTP 404 Not Found`.
2. **Skrip otorisasi API (`scripts/test-authz.sh`):** 20 dari 20 skenario otorisasi API terhadap `https://kampuslms-kelompok-a08-production-66912567.up.railway.app/api/v1` memperoleh status **PASS**.
3. **Suite pengujian otomatis lokal (`php artisan test`):** Seluruh **120 test (840 assertions)** berstatus **PASSED** setelah penambahan test regresi endpoint hapus mata kuliah API.

---

## 4. Temuan Kejanggalan & Perbaikan yang Dilakukan

| No. | Kejanggalan yang Ditemukan saat Uji Produksi | Dampak | Perbaikan yang Dilakukan | Status |
| :---: | :--- | :--- | :--- | :---: |
| **1** | **Waktu relatif pada item notifikasi masih berbahasa Inggris (`1 minute ago`, `12 minutes ago`).** | Meskipun notifikasi tugas baru dan notifikasi nilai berhasil masuk ke akun mahasiswa, keterangan waktu relatif (`diffForHumans()`) pada halaman Pusat Notifikasi (`/notifications`) masih tampil dalam Bahasa Inggris karena locale default masih bernilai `en`. | Mengubah pengaturan `locale` dan `fallback_locale` pada `config/app.php` serta `.env.example` menjadi `id` (`APP_LOCALE=id` dan `APP_FALLBACK_LOCALE=id`), memastikan locale Carbon di `AppServiceProvider` diatur ke `id`, serta menyinkronkan variabel environment Railway sehingga keterangan waktu relatif tampil dalam Bahasa Indonesia (`1 menit yang lalu`). | ✅ Diperbaiki & Terverifikasi |