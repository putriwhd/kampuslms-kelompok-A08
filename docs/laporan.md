# LAPORAN PROYEK AKHIR
## Pengembangan Aplikasi Web Terintegrasi: KampusLMS

**Kelompok:** A08  
**Tautan Aplikasi Produksi:** [(https://kampuslms-kelompok-a08-production-66912567.up.railway.app)]  

**Anggota Kelompok:**
1. Putri Nurwahid (NIM: 10241063)

2. Sarah Adelia Winata (NIM: 10241065)

3. Siti Fatimah (NIM: 10241067)

4. Syarifah Nazwa Aulia Hikmah (NIM: 10241069)

Tautan Aplikasi Produksi: [https://kampuslms-kelompok-a08-production-66912567.up.railway.app](https://kampuslms-kelompok-a08-production-66912567.up.railway.app)

Repositori Kode Sumber: [https://github.com/putriwhd/kampuslms-kelompok-A08](https://github.com/putriwhd/kampuslms-kelompok-A08)

---

## BAB 1. PENDAHULUAN

### 1.1 Latar Belakang
Pengelolaan kegiatan akademik di perguruan tinggi membutuhkan sistem informasi terpadu yang mampu menjembatani interaksi antara administrator akademik, dosen pengampu mata kuliah, dan mahasiswa. Proses distribusi materi perkuliahan, penugasan berbasis tenggat waktu, pengumpulan berkas jawaban, hingga rekapitulasi nilai sering kali menjadi tidak terstruktur apabila dilakukan melalui media komunikasi terpisah tanpa pencatatan waktu dan kontrol akses yang jelas.

Untuk menjawab kebutuhan tersebut, dikembangkan KampusLMS, sebuah platform Learning Management System (LMS) berbasis web dan REST API menggunakan Laravel 12. Aplikasi ini dirancang untuk mendukung alur perkuliahan secara terpusat mulai dari tata kelola kelas, distribusi materi privat, pengumpulan tugas dengan pencatatan ketepatan waktu otomatis, penilaian, notifikasi asinkron, hingga fitur diferensiasi pendaftaran kelas mandiri (self-enrollment) dengan validasi aturan SKS dan kuota kelas.

### 1.2 Rumusan Masalah
1. Bagaimana membangun sistem manajemen pembelajaran berbasis web dan REST API yang menerapkan pemisahan hak akses tegas antara peran Admin, Dosen, dan Mahasiswa?

2. Bagaimana mengamankan berkas materi perkuliahan dan jawaban tugas mahasiswa pada penyimpanan privat sehingga tidak dapat diakses melalui tautan publik tanpa otorisasi?

3. Bagaimana mengimplementasikan fitur pendaftaran kelas mandiri (self-enrollment) yang memvalidasi batas kapasitas kelas (maksimal 25 mahasiswa) dan beban studi maksimal (24 SKS) secara akurat di sisi server?

4. Bagaimana menjamin keandalan antrean notifikasi, konsistensi zona waktu Asia/Jakarta, serta keseragaman antarmuka pengguna dalam Bahasa Indonesia baku?

### 1.3 Tujuan dan Manfaat

- Tujuan: Menghasilkan aplikasi web dan REST API KampusLMS yang teruji secara fungsional maupun keamanan, serta ter-deploy pada lingkungan produksi yang stabil.

Manfaat:

- Bagi Admin: Memudahkan pengelolaan akun pengguna, master mata kuliah, penetapan dosen pengampu, serta pengawasan statistik peserta kelas.

- Bagi Dosen: Menyederhanakan pengelolaan kelas, persetujuan pendaftaran mahasiswa, unggah materi ajar, pembuatan tugas dengan tenggat waktu WIB, serta penilaian terstruktur.

- Bagi Mahasiswa: Memberikan transparansi katalog kelas beserta sisa kuota SKS, kemudahan akses materi, pengiriman tugas dengan indikator ketepatan waktu, notifikasi otomatis, dan rekapitulasi nilai.

### Batasan Masalah
1. Aplikasi dibangun menggunakan framework Laravel 12 (PHP ^8.3 / 8.4), basis data relasional MySQL, antarmuka Blade + CSS Kustom (Vite), serta autentikasi API menggunakan Laravel Sanctum.

2. Sistem mencakup tiga peran pengguna utama: admin, dosen, dan mahasiswa.

3. Pengaturan zona waktu dikunci pada APP_TIMEZONE=Asia/Jakarta (WIB) dan seluruh antarmuka web menggunakan Bahasa Indonesia baku.

---

## BAB 2. ANALISIS KEBUTUHAN

### 2.1 Peran Pengguna (Actor)
| Peran | Hak Akses dan Tanggung Jawab Utama |
| :--- | :--- |
| **Admin** | Memiliki wewenang mengelola seluruh data master pengguna (admin, dosen, mahasiswa), membuat dan memperbarui data mata kuliah, menetapkan dosen pengampu, serta mengatur keanggotaan peserta kelas. |
| **Dosen** | Memiliki wewenang mengelola mata kuliah yang diampunya saja, memproses pengajuan pendaftaran kelas mandiri mahasiswa (menyetujui atau menolak dengan alasan), mengunggah materi perkuliahan, menerbitkan tugas (draft/published), mengunduh berkas jawaban mahasiswa, serta memberikan nilai dan umpan balik. |
| **Mahasiswa** | Memiliki wewenang melihat katalog kelas aktif, mengajukan pendaftaran kelas mandiri sesuai batas kuota SKS, mengunduh materi pada kelas yang diikuti, mengumpulkan berkas jawaban tugas, menerima notifikasi in-app, serta melihat halaman Rekap Nilai miliknya. |

### 2.2 Kebutuhan Fungsional
1. **Autentikasi & Pemisahan Peran (RBAC):** Fitur login, registrasi mandiri mahasiswa (/register), lupa/reset kata sandi, dan proteksi rute berbasis peran (role:* di web serta Sanctum token pada /api/v1).
2. **Manajemen Mata Kuliah & Pendaftaran Mandiri:** CRUD pengguna dan mata kuliah oleh Admin dengan validasi integritas data.
3. **Distribusi Materi Perkuliahan:** Pengelolaan materi bertipe berkas privat (PDF, PPTX, DOCX maksimal 20 MB) maupun tautan eksternal (link).
4. **Manajemen Tugas, Pengumpulan & Penilaian:** Pembuatan tugas dengan pengaturan due_at (Asia/Jakarta) dan opsi allow_late, unggah berkas jawaban mahasiswa (maksimal 5 MB), pembatasan kumpul ulang di antarmuka web setelah pengumpulan/penilaian, serta pemberian nilai dan umpan balik oleh dosen.
5. **Pusat Notifikasi & Rekap Nilai:** Pengiriman notifikasi in-app melalui antrean basis data (QUEUE_CONNECTION=database) untuk publikasi tugas baru, pengumpulan tugas, status persetujuan/penolakan kelas, dan hasil penilaian.

### 2.3 Kebutuhan Non-Fungsional
1. Keamanan: Penyimpanan berkas pada disk privat local (non-publik), pencegahan celah Insecure Direct Object Reference (IDOR) menggunakan Laravel Policy, serta perlindungan terhadap berkas konfigurasi server.

2. Performa & Skalabitas: Optimasi kueri basis data untuk mencegah masalah N+1 query (eager loading), paginasi pada seluruh tabel daftar, serta pemrosesan antrean notifikasi secara asinkron menggunakan Supervisor.

3. Usabilitas & Konsistensi Antarmuka: Tampilan responsif untuk desktop dan perangkat seluler, penanganan empty state (@empty) berbahasa Indonesia yang informatif, halaman galat kustom (403, 404, 419, 500), serta keseragaman tombol aksi destruktif (Hapus) dengan warna merah dan dialog konfirmasi.

---

## BAB 3. PERANCANGAN

### 3.1 Arsitektur Sistem
KampusLMS dibangun di atas arsitektur MVC (Model-View-Controller) Laravel 12 yang dipadukan dengan lapisan layanan berikut:

- Lapisan Routing & Middleware (routes/web.php, routes/api.php): Memisahkan jalur akses antarmuka web dan REST API (/api/v1) dengan pengecekan peran kustom (EnsureUserHasRole).

- Lapisan Otorisasi & Validasi (app/Policies/, app/Http/Requests/): Menggunakan CoursePolicy, MaterialPolicy, AssignmentPolicy, dan SubmissionPolicy untuk memastikan setiap pengguna hanya dapat mengakses atau memodifikasi sumber daya sesuai kepemilikan dan perannya.

- Lapisan Antrean Asinkron (QUEUE_CONNECTION=database): Memisahkan proses pengiriman notifikasi ke banyak mahasiswa ke dalam tabel jobs yang dieksekusi oleh php artisan queue:work.

- Lapisan Presentasi (resources/views/): Menggunakan template Blade modular dengan Vite dan gaya CSS kustom yang responsif.

### 3.2 Perancangan Basis Data
Struktur basis data relasional pada MySQL terdiri dari tabel-tabel utama berikut:

- users: Menyimpan data identitas pengguna, NIM/NIP (ADM001, NIP001, MHS0001, dst.), email, kata sandi terenkripsi, dan peran (admin, dosen, mahasiswa).

- courses: Menyimpan metadata mata kuliah, jumlah SKS, kuota maksimal (25 mahasiswa), serta relasi ke dosen pengampu (dosen_id).

- course_user / tabel pendaftaran kelas: Mencatat relasi pendaftaran mahasiswa pada mata kuliah beserta status pendaftaran (pending, approved, rejected) dan alasan penolakan apabila ditolak dosen.

- materials: Menyimpan data materi perkuliahan, tipe materi (file atau link), jalur berkas pada disk privat local, dan relasi ke courses.

- assignments: Menyimpan data penugasan, status publikasi (draft atau published), tenggat waktu (due_at), serta kebijakan keterlambatan (allow_late).

- submissions: Menyimpan data pengumpulan mahasiswa, jalur berkas privat, stempel waktu pengumpulan, penanda keterlambatan (is_late), skor nilai, dan catatan umpan balik dosen.

- notifications, jobs, job_batches, failed_jobs: Tabel pendukung sistem notifikasi in-app dan antrean database Laravel.

### 3.3 Perancangan Antarmuka Pengguna
1. Dashboard Berbasis Peran: Setiap peran diarahkan ke ringkasan statistik yang relevan (jumlah kelas, tugas aktif, pengajuan pendaftaran tertunda, atau ringkasan nilai).

2. Standar Tabel Responsif & Empty State: Setiap tabel daftar dibungkus kontainer overflow-x-auto agar tidak melebar keluar layar pada perangkat seluler, dilengkapi komponen paginasi dan pesan @empty berbahasa Indonesia beserta tombol arahan tindakan saat data kosong.

3. Konsistensi Tombol Hapus: Seluruh aksi penghapusan (@method('DELETE')) di seluruh berkas Blade diseragamkan menggunakan kelas tombol berwarna merah (danger-btn) dan dialog konfirmasi onsubmit="return confirm('Yakin ingin menghapus data ini?')".

---

## BAB 4. IMPLEMENTASI

### 4.1 Lingkungan Pengembangan & Teknologi
- Framework & Bahasa: Laravel 12, PHP ^8.3 (PHP 8.4 di lingkungan produksi).

- Basis Data: MySQL 8.0+.

- Frontend & Build Tool: Blade Template, CSS Kustom dengan Vite, Node.js v18+.

- Keamanan & API: Laravel Sanctum, Laravel Policies, disk penyimpanan privat local.

- Kualitas Kode & Pengujian: Laravel Pint (./vendor/bin/pint) dan PHPUnit (php artisan test).

### 4.2 Implementasi Fitur Utama & Diferensiasi
1. Validasi Pendaftaran Kelas Mandiri (Self-Enrollment):
Pada modul pendaftaran kelas mahasiswa, sistem melakukan perhitungan di sisi server sebelum menyimpan pengajuan (pending) maupun saat dosen menyetujui pengajuan:

- Memeriksa apakah jumlah peserta berstatus disetujui pada mata kuliah tujuan sudah mencapai batas 25 mahasiswa.

- Menghitung akumulasi SKS dari seluruh mata kuliah aktif mahasiswa dan menolak transaksi apabila penambahan SKS mata kuliah baru menyebabkan total beban studi melebihi 24 SKS.

2. Pengamanan Berkas Materi & Pengumpulan Tugas:
Berkas materi dosen (maksimal 20 MB) dan jawaban tugas mahasiswa (maksimal 5 MB) disimpan pada direktori privat storage/app/private (local disk). Proses pengunduhan dilakukan melalui rute khusus yang melewati pemeriksaan MaterialPolicy dan SubmissionPolicy.

3. Penyeragaman Bahasa Indonesia, Zona Waktu, dan Konsistensi UI:

- Seluruh pesan validasi, notifikasi sesi, dan label tampilan diseragamkan ke Bahasa Indonesia baku dengan zona waktu Asia/Jakarta serta locale Carbon id (APP_LOCALE=id).

- Seluruh berkas tampilan di resources/views/ diaudit agar setiap tombol Hapus memakai gaya merah (danger-btn) yang konsisten dan dialog konfirmasi browser, serta ditambahkan halaman galat kustom 403, 404, 419, dan 500.

- Seluruh kode PHP dibersihkan dari fungsi debugging (dd(), dump()) dan dirapikan mengikuti standar PSR-12/Laravel menggunakan Laravel Pint.

---

## BAB 5. PENGUJIAN

### 5.1 Pengujian Otomatis (Automated Testing)
Pengujian otomatis dilaksanakan menggunakan PHPUnit (php artisan test) yang mencakup pengujian unit dan pengujian fitur (Feature Tests), termasuk 20 skenario alur kritis pada CriticalAccessControlTest.

- Hasil Pengujian: Seluruh rangkaian pengujian lulus 100% (119–120 tests passed, >830 assertions setelah penambahan test regresi penghapusan mata kuliah API), mencakup pengujian autentikasi, otorisasi anti-IDOR, validasi kuota 25 mahasiswa & 24 SKS, unggah/unduh berkas privat, perhitungan keterlambatan tenggat waktu WIB, hingga pengiriman notifikasi.

- Pengujian Otorisasi API Produksi: Eksekusi skrip scripts/test-authz.sh terhadap endpoint produksi /api/v1 memperoleh hasil 20 dari 20 skenario PASS.

### ### 5.2 Pengujian Integrasi Alur Penuh 7 Langkah (Server Produksi)
Pengujian integrasi *end-to-end* dilakukan langsung pada server produksi Railway menggunakan kelas uji ID `7` dengan **22 mahasiswa** peserta (`MHS0001` s.d. `MHS0022`):

| Langkah | Aktor | Skenario Pengujian | Hasil Aktual di Server Produksi | Status |
| :---: | :--- | :--- | :--- | :---: |
| **1** | **Admin** | Membuat mata kuliah baru, menugaskan dosen pengampu, dan mendaftarkan minimal 20 mahasiswa. | Mata kuliah ID `7` berhasil dibuat dengan **Dosen Kedua** (`dosen2@kampuslms.test`) dan **22 mahasiswa** terdaftar (`MHS0001` s.d. `MHS0022`). | **LULUS** |
| **2** | **Dosen** | Mengunggah materi perkuliahan ke disk privat dan membuat tugas baru dengan tenggat waktu WIB. | Materi tersimpan di disk privat (akses langsung `/storage/...` mengembalikan `404`), dan tugas ID `22` terbit dengan tenggat `Asia/Jakarta`. | **LULUS** |
| **3** | **Mahasiswa** | Memeriksa pusat notifikasi setelah dosen menerbitkan materi dan tugas baru. | Notifikasi tugas baru masuk ke akun mahasiswa terdaftar secara otomatis melalui worker `queue:work` Supervisor. | **LULUS** |
| **4** | **Mahasiswa** | Simulasi pengumpulan tugas sebelum tenggat dan pengecekan status ketepatan waktu. | Sistem mencatat status **Sudah mengumpulkan (Tepat waktu)** beserta stempel waktu WIB secara akurat pada tabel pengumpulan tugas ID `22`. | **LULUS** |
| **5** | **Dosen** | Membuka daftar pengumpulan mahasiswa, mengunduh berkas jawaban, dan memberikan nilai serta umpan balik. | Dosen dapat mengunduh berkas jawaban dari penyimpanan privat dan menyimpan skor nilai beserta catatan umpan balik. | **LULUS** |
| **6** | **Mahasiswa** | Menerima notifikasi nilai dan memeriksa halaman Rekap Nilai. | Notifikasi penilaian masuk ke pusat notifikasi mahasiswa dan nilai tampil akurat pada halaman Rekap Nilai. | **LULUS** |
| **7** | **Admin** | Memeriksa sinkronisasi statistik pada halaman detail mata kuliah dan rekap tugas. | Halaman `/admin/courses/7` dan detail tugas ID `22` menampilkan hitungan akurat (**22 mahasiswa terdaftar** dan rekap pengumpulan sinkron). | **LULUS** |

---

## BAB 6: IMPLEMENTASI KEAMANAN

1. **Pencegahan IDOR (*Insecure Direct Object Reference*):**
   Setiap permintaan akses detail kelas, pengunduhan materi, pengiriman jawaban tugas, maupun penilaian divalidasi melalui kelas *Policy* (`CoursePolicy`, `MaterialPolicy`, `AssignmentPolicy`, `SubmissionPolicy`). Pengguna yang mencoba mengakses data milik kelas lain atau di luar wewenang perannya langsung ditolak dengan respons `403 Forbidden`.
2. **Isolasi Berkas Unggahan pada Penyimpanan Privat:**
   Berkas materi dan jawaban tugas tidak disimpan pada direktori publik (`storage/app/public`), melainkan pada disk privat `local`. Pengujian akses langsung ke jalur `/storage/...` terbukti menghasilkan `HTTP 404 Not Found`.
3. **Proteksi Berkas Konfigurasi & Serangan Web:**
   * Verifikasi menggunakan `curl -I` terhadap server produksi membuktikan bahwa akses langsung ke `/.env`, `/storage/logs/laravel.log`, dan `/composer.json` seluruhnya mengembalikan `HTTP 404 Not Found`.
   * Seluruh formulir web (termasuk formulir penghapusan data) dilindungi token `@csrf`, output Blade dilindungi *auto-escaping* (`{{ }}`) terhadap serangan XSS, dan mode *debug* dimatikan (`APP_DEBUG=false`) di server produksi.

---

## BAB 7: DEPLOYMENT

### 7.1 Arsitektur & Konfigurasi Produksi
Aplikasi KampusLMS di-deploy pada platform **Railway** menggunakan kontainer **Docker** (`Dockerfile`) yang menjalankan **PHP 8.4**, **Apache**, dan **MySQL Managed Database**. Untuk menjamin pemrosesan antrean notifikasi database berjalan otomatis tanpa henti, digunakan **Supervisor** (`supervisord.conf`) yang mengelola dua proses utama secara bersamaan:
1. `apache2-foreground` (melayani permintaan HTTP/HTTPS aplikasi web dan API).
2. `php artisan queue:work` (memproses antrean job notifikasi dari tabel `jobs`).

### 7.2 Informasi Akses Aplikasi & Akun Demo
* **URL Aplikasi Live:** `https://kampuslms-kelompok-a08-production-66912567.up.railway.app`
* **Akun Demo Lokal (`Database\Seeders\DemoAccountSeeder` — kata sandi bawaan: `password`):**
  * **Admin:** `admin@kampuslms.test` (NIP: `ADM001`)
  * **Dosen Utama:** `dosen@kampuslms.test` (NIP: `NIP001`)
  * **Dosen Kedua:** `dosen2@kampuslms.test` (NIP: `NIP002`)
  * **Mahasiswa Terdaftar:** `mahasiswa@kampuslms.test` (NIM: `MHS0001`)
  * **Mahasiswa Belum Terdaftar (Uji *Self-Enrollment*):** `mahasiswa2@kampuslms.test` (NIM: `MHS0002`)

*(Catatan: Kredensial pada server produksi live Railway disesuaikan demi keamanan lingkungan produksi).*

---

## BAB 8: REFLEKSI PROYEK

### 8.1 Keberhasilan yang Dicapai
1. **Kolaborasi Git Terstruktur dan Bebas *Merge Conflict*:**
   Pada fase stabilisasi akhir (Minggu 15), tim menerapkan pembagian tanggung jawab yang tegas berdasarkan direktori (`app/`, `tests/`, `resources/views/`, dan `docs/`). Pola kerja ini memungkinkan keempat anggota tim melakukan perbaikan kode, penyeragaman antarmuka, pengujian, dan pembaruan dokumentasi secara paralel tanpa menimbulkan konflik penggabungan kode.
2. **Keandalan Rangkaian Pengujian Otomatis sebagai Jaring Pengaman:**
   Keberadaan 120 skenario pengujian otomatis (termasuk 20 *Critical Access Control Tests*) sangat membantu tim menjaga kualitas sistem. Setiap perubahan pada lapisan *Controller*, *Model*, maupun *View* dapat langsung diverifikasi secara objektif sehingga regresi fitur dapat dicegah sebelum kode digabungkan ke cabang `main`.
3. **Implementasi Fitur Diferensiasi dan *Deployment* Produksi yang Stabil:**
   Fitur *self-enrollment* dengan validasi batas 25 mahasiswa dan 24 SKS berhasil diimplementasikan secara konsisten di sisi server, serta aplikasi berhasil berjalan stabil di Railway lengkap dengan worker Supervisor untuk pemrosesan antrean notifikasi.

### 8.2 Kendala, Kegagalan, dan *Bug* yang Sempat Terjadi
Selama pengembangan dari minggu awal hingga tahap produksi, tim menghadapi beberapa kendala teknis nyata yang berhasil diinvestigasi dan ditutup dengan *regression test*:

1. **Antrean Notifikasi Tertahan Akibat *Queue Worker* Tidak Aktif (Minggu 10):**
   * **Gejala:** Saat dosen menerbitkan tugas baru atau memberikan nilai, sistem berhasil menyimpan data tanpa pesan galat di `laravel.log`, namun notifikasi tidak pernah masuk ke akun mahasiswa.
   * **Akar Masalah:** Sistem menggunakan `QUEUE_CONNECTION=database` dengan antarmuka `ShouldQueue`, sehingga seluruh notifikasi menumpuk di tabel `jobs` (`attempts = 0`) karena proses `php artisan queue:work` belum berjalan.
   * **Pelajaran Penting:** Pengujian otomatis yang memakai `Notification::fake()` atau `Event::fake()` hanya memastikan *event* terpanggil, bukan membuktikan bahwa proses *worker* aktif di sistem nyata. Solusinya adalah mengonfigurasi **Supervisor** di container Docker produksi agar `queue:work` selalu berjalan otomatis.

2. **Selisih Zona Waktu Server (`UTC` vs Waktu Lokal) pada Status Keterlambatan (Minggu 7 & 10):**
   * **Gejala:** Tugas yang dikumpulkan mahasiswa sebelum batas waktu lokal sempat tercatat terlambat (`is_late = true`) atau ditolak sistem ketika opsi `allow_late` bernilai `false`.
   * **Akar Masalah:** *Runtime* server masih memakai zona waktu `UTC`, sementara jadwal tenggat tugas diinput dalam waktu lokal Indonesia (selisih 7–8 jam).
   * **Perbaikan:** Menetapkan `'timezone' => 'Asia/Jakarta'` secara eksplisit di `config/app.php` dan `.env`, menyeragamkan perbandingan tenggat menggunakan `Carbon`, serta menguncinya melalui *regression test* `SubmissionBackendTest` dan `CriticalAccessControlTest`.

3. **Formulir Kumpul Ulang Tugas Masih Muncul Setelah Dinilai (Minggu 10):**
   * **Gejala:** Mahasiswa yang sudah mengumpulkan tugas—bahkan yang sudah dinilai oleh dosen—masih melihat formulir kirim ulang tugas di halaman `resources/views/assignments/show.blade.php`, sehingga berisiko menimpa berkas yang sudah dinilai.
   * **Akar Masalah:** Logika tampilan Blade sebelumnya hanya memeriksa status publikasi tugas (`published`) tanpa mengevaluasi keberadaan `$ownSubmission` dan izin *Policy*. Tampilan diperbaiki dengan merender ringkasan status penilaian apabila mahasiswa sudah memiliki *submission*.

4. **Ketidaksinkronan Teks Bahasa Indonesia, Waktu Relatif, dan Konsistensi Komponen UI (Minggu 15):**
   * **Kendala Lokalisasi:** Saat pesan validasi dan label antarmuka diseragamkan ke Bahasa Indonesia baku, puluhan pengujian di `tests/Feature/` sempat gagal karena masih memeriksa teks Bahasa Inggris lama (`assertSee`). Selain itu, pada uji integrasi di server produksi Railway, ditemukan bahwa waktu relatif (`diffForHumans()`) pada Pusat Notifikasi (`/notifications`) masih tampil dalam Bahasa Inggris (*"1 minute ago"*) karena `APP_LOCALE=id` dan locale Carbon belum disinkronkan di variabel lingkungan produksi.
   * **Inkonsistensi Antarmuka:** Pada audit akhir frontend, ditemukan bahwa halaman error kustom belum mencakup kode `419` dan `500`, pembungkus tabel responsif (`overflow-x-auto`) dan paginasi pada rekap pengumpulan belum seragam, serta sebagian tombol Hapus (`DELETE`) belum memakai kelas warna merah (`danger-btn`) dan dialog konfirmasi. Seluruh temuan tersebut berhasil dituntaskan dan diverifikasi ulang.

### 8.3 Pelajaran yang Diambil (*Lessons Learned*)
1. **Kunci Standar Konfigurasi dan Komponen UI Sejak Minggu Pertama:**
   Menetapkan `APP_TIMEZONE=Asia/Jakarta`, `APP_LOCALE=id`, kamus istilah Bahasa Indonesia baku, serta komponen standar (seperti `danger-btn`, pembungkus tabel responsif, dan komponen paginasi) sejak awal pengembangan jauh lebih efisien daripada menyeragamkannya secara massal di akhir proyek.
2. **Pengujian Produksi *End-to-End* Mengungkap Celah Lingkungan Server:**
   Perbedaan antara lingkungan lokal dan *cloud* (seperti konfigurasi *environment variable* di Railway dan kebutuhan Supervisor untuk *queue worker*) hanya dapat terdeteksi secara menyeluruh melalui skenario pengujian alur penuh langsung di server produksi.
3. **Dokumentasi *Debugging* Menjaga Memori Teknis Tim:**
   Mencatat setiap gejala *bug*, langkah investigasi, akar penyebab, dan nama *regression test* yang menguncinya dalam `docs/debugging.md` sangat membantu mencegah munculnya kembali *bug* lama saat kode direfaktor.

---

## BAB 9: PEMBAGIAN KERJA TIM

Pembagian kontribusi disusun secara transparan berdasarkan riwayat kontribusi aktual pada repositori GitHub Kelompok A08:

| Nama Lengkap | NIM | Akun GitHub | Peran & Kontribusi Utama |
| :--- | :---: | :--- | :--- |
| **Putri Nurwahid** | 10241063 | `putriwhd` | **Backend & Deployment Lead:** Autentikasi, otorisasi (`EnsureUserHasRole`, Policy), sistem notifikasi & antrean database (`queue:work`), fitur diferensiasi *self-enrollment*, konfigurasi Docker/Supervisor & deployment Railway, audit kode/Pint, `README.md`, serta pengujian integrasi 7 langkah (`docs/integrasi.md`). |
| **Sarah Adelia Winata** | 10241065 | `sarahadelia123` | **Backend & QA Engineer:** Perancangan Model Eloquent, API controller, Policy anti-IDOR, validasi tenggat waktu pengumpulan, refactoring duplikasi logika controller, sinkronisasi seluruh rangkaian *automated test* pasca-lokalisasi Bahasa Indonesia, serta audit `docs/api.md`, `docs/keamanan.md`, dan `docs/performa.md`. |
| **Siti Fatimah** | 10241067 | `21ftmah-gif` | **Frontend & Database Engineer:** Antarmuka dan alur CRUD Mata Kuliah & Pengguna, optimasi *query* database (anti-N+1 & paginasi), seeder, konfigurasi awal `Dockerfile`, implementasi *empty state* (`@empty`), halaman error kustom (`403, 404, 419, 500`), serta pencatatan `docs/debugging.md`. |
| **Syarifah Nazwa Aulia Hikmah** | 10241069 | `Synzwaa` | **Frontend & Documentation Lead:** Antarmuka dashboard & modul akademik, integrasi API Resources, pengujian tampilan perangkat seluler, penyusunan `docs/deployment.md`, penyeragaman 100% konsistensi tombol Hapus (`danger-btn` + dialog konfirmasi) di seluruh tampilan Blade, serta penyusunan Laporan Proyek Akhir 10 Bab. |

---

## BAB 10: LAMPIRAN



* **Lampiran 1 — Tampilan Aplikasi Produksi (Railway):**
  1. Halaman Dashboard masing-masing peran

  Mahasiswa
  ![alt text](<Screenshot 2026-12-02 231002.png>)

  Dosen
  ![alt text](image-2.png)

  Admin
  ![alt text](image-1.png)

  2. Halaman Katalog Kelas Mahasiswa
  Jumlah SKS ![alt text](<Screenshot 2026-12-02 231057.png>)
  3. Halaman Detail Mata Kuliah jumlah mahasiswa terdaftar ![alt text](<mahasiswa terdaftar.jpeg>)dan Deadline ![alt text](deadline.jpeg)
  4. Halaman Pusat Notifikasi ![alt text](notif.jpeg) dengan keterangan waktu relatif Bahasa Indonesia dan halaman Rekap Nilai Mahasiswa
  ![alt text](<rekap nilai.jpeg>)
* **Lampiran 2 — Konsistensi Antarmuka Frontend:**
  1. Tangkapan layar tombol Hapus berwarna merah ![alt text](<tombol merah.jpeg>) beserta dialog konfirmasi browser ![alt text](notifikasi.jpeg)
  2. Tangkapan layar tampilan *empty state* ![alt text](<lampiran 2 empty state.jpeg>) saat daftar data masih kosong dan halaman galat kustom ![alt text](<lampiran 2 403.jpeg>)![alt text](<lampiran 2  404.jpeg>)
* **Lampiran 3 — Hasil Pengujian Otomatis & Kontribusi Git:**
  1. Tangkapan layar terminal hasil eksekusi `php artisan test` yang menunjukkan seluruh pengujian lulus ![alt text](<lampiran 3 no 1.jpeg>)
  2. Tangkapan layar hasil pengujian otorisasi API ![alt text](<lampiran 3 no 2.jpeg>)
  3. Tangkapan layar riwayat kontribusi repositori ![alt text](<lampiran 3 no 3.jpeg>)