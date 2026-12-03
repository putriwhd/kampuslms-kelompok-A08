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
| **4** | **Mahasiswa** | Simulasi pengumpulan tugas: mahasiswa mengumpulkan sebelum dan setelah tenggat, sementara sebagian mahasiswa tidak mengumpulkan. | Sistem mencatat status pengumpulan secara akurat sebagai `Tepat waktu`, `Terlambat`, atau `Belum mengumpulkan` sesuai waktu server WIB. | Setelah tenggat pengumpulan, dashboard dosen menampilkan status **Tepat waktu** untuk pengumpulan sebelum tenggat, **Terlambat** untuk pengumpulan setelah tenggat, dan **Belum mengumpulkan** bagi mahasiswa yang belum mengunggah jawaban. | **LULUS** | Ketiga status diverifikasi pada dashboard dosen untuk tugas ID `22`. |
| **5** | **Dosen** | Dosen membuka daftar pengumpulan mahasiswa pada tugas tersebut, memeriksa status, dan menilai pengumpulan yang masuk. | Status pengumpulan sesuai waktu unggah; berkas dapat diunduh dan nilai serta umpan balik tersimpan. | Daftar pengumpulan dosen menampilkan ketiga status secara akurat. Dosen dapat mengunduh berkas yang telah dikumpulkan serta menyimpan nilai dan umpan balik untuk pengumpulan yang dinilai. | **LULUS** | Terverifikasi pada halaman daftar pengumpulan dosen untuk tugas ID `22`. |
| **6** | **Mahasiswa** | Mahasiswa menerima notifikasi nilai dari dosen dan membuka halaman **Rekap Nilai**. | Notifikasi nilai diterima mahasiswa dan skor nilai tampil akurat pada halaman Rekap Nilai. | Notifikasi bahwa tugas telah dinilai masuk ke pusat notifikasi mahasiswa, dan angka nilai tampil sesuai pada halaman Rekap Nilai mahasiswa. | **LULUS** | Terverifikasi pada akun mahasiswa yang telah dinilai. |
| **7** | **Admin** | Admin membuka halaman detail mata kuliah dan rekap tugas untuk memeriksa statistik mata kuliah. | Jumlah mahasiswa terdaftar, materi, tugas, serta rekap pengumpulan sinkron dengan data aktual pengujian dan dashboard dosen. | Admin membuka `/admin/courses/7` dan `/admin/courses/7/assignments/22`; statistik mata kuliah dan rekap tugas sesuai dengan data pengujian. Rekap status pengumpulan konsisten dengan dashboard dosen yang menampilkan **Tepat waktu**, **Terlambat**, dan **Belum mengumpulkan**. | **LULUS** | Terverifikasi pada halaman detail mata kuliah, detail tugas Admin, dan dashboard dosen. |

---

## 3. Verifikasi Tambahan yang Sudah Tercatat Sebelumnya (Baseline Produksi)

Sebelum uji 7 langkah di atas dijalankan bersama, catatan pengujian produksi berikut sudah terdokumentasi di [`docs/deployment.md`](deployment.md):
1. **Keamanan berkas sensitif (`curl -I`):** Path `/.env`, `/storage/logs/laravel.log`, dan `/composer.json` seluruhnya mengembalikan `HTTP 404 Not Found`.
2. **Skrip otorisasi API (`scripts/test-authz.sh`):** 20 dari 20 skenario otorisasi API terhadap `https://kampuslms-kelompok-a08-production-66912567.up.railway.app/api/v1` memperoleh status **PASS**.
3. **Suite pengujian otomatis lokal (`php artisan test`):** Seluruh **121 test (844 assertions)** berstatus **PASSED**, termasuk test render halaman error kustom 404, 419, dan 500.

---

## 4. Temuan Kejanggalan & Perbaikan yang Dilakukan

| No. | Kejanggalan yang Ditemukan saat Uji Produksi | Dampak | Perbaikan yang Dilakukan | Status |
| :---: | :--- | :--- | :--- | :---: |
| **1** | **Waktu relatif pada item notifikasi masih berbahasa Inggris (`1 minute ago`, `12 minutes ago`).** | Notifikasi tugas dan nilai berhasil diterima, tetapi keterangan waktu relatif pada halaman Pusat Notifikasi masih berbahasa Inggris karena locale aplikasi sebelumnya `en`. | Mengatur locale dan fallback locale aplikasi ke `id` melalui `APP_LOCALE=id` dan `APP_FALLBACK_LOCALE=id`, serta mengatur locale Carbon ke `id`. Perubahan ini memperbaiki bahasa waktu relatif tanpa mengubah proses pengiriman notifikasi. | ✅ Diperbaiki; waktu relatif tampil dalam Bahasa Indonesia. |