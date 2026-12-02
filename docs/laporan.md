# LAPORAN PROYEK AKHIR
## Pengembangan Aplikasi Web Terintegrasi: KampusLMS

**Kelompok:** A08  
**Tautan Aplikasi Produksi:** [(https://kampuslms-kelompok-a08-production-66912567.up.railway.app)]  

**Anggota Kelompok:**
1. Putri — [10241063] (Backend & Deployment Lead)
2. Syarifah Nazwa Aulia Hikmah — [10241069] (Frontend & Documentation Lead)
3. Sarah Adelia Winata — [10241065] (Backend & QA Engineer)
4. Fatimah — [10241067] (Frontend Engineer)

---

## BAB 1. PENDAHULUAN

### 1.1 Latar Belakang
Pengelolaan kegiatan belajar-mengajar di perguruan tinggi membutuhkan platform terpusat untuk mendistribusikan materi ajar, mengatur tenggat waktu penugasan, serta merekapitulasi penilaian secara transparan. Tanpa sistem yang terintegrasi, pengumpulan berkas tugas berisiko tercecer, pencatatan keterlambatan pengumpulan rentan keliru akibat perbedaan zona waktu server dan waktu lokal, serta informasi tugas baru atau hasil penilaian sering terlambat diketahui mahasiswa.

### 1.2 Tujuan
1. Membangun aplikasi manajemen pembelajaran berbasis web (**KampusLMS**) yang menghubungkan peran **Admin**, **Dosen**, dan **Mahasiswa** dalam satu alur kerja akademik yang utuh.
2. Menyediakan mekanisme validasi tenggat waktu pengumpulan otomatis berbasis server, pengiriman notifikasi asinkron melalui antrean database, serta pembatasan hak akses untuk mencegah celah *Insecure Direct Object Reference* (IDOR).
3. Menghasilkan perangkat lunak teruji yang memenuhi anggaran performa (`< 15` query per halaman), memiliki antarmuka Bahasa Indonesia yang seragam dan responsif, serta siap digunakan di lingkungan produksi.

### 1.3 Ruang Lingkup
* **Manajemen Akademik & Pendaftaran Mandiri:** Pengelolaan pengguna dan mata kuliah oleh Admin, penugasan dosen pengampu, pendaftaran mahasiswa ke kelas, serta fitur diferensiasi **Pendaftaran Mandiri (*Self-Enrollment*)** dengan batas maksimal 24 SKS aktif dan kapasitas kelas 25 mahasiswa.
* **Distribusi Materi & Penugasan:** Pengelolaan materi pembelajaran (berkas privat maupun tautan eksternal) dan tugas berstatus `draft` atau `published` beserta batas waktu pengumpulan.
* **Pengumpulan & Penilaian:** Unggah berkas tugas oleh mahasiswa, penentuan status otomatis **Tepat Waktu** atau **Terlambat**, serta pemberian nilai dan umpan balik oleh dosen pengampu.
* **Notifikasi & Rekapitulasi:** Pemberitahuan otomatis pada pusat notifikasi pengguna, rekap nilai dosen dan mahasiswa, serta statistik ringkasan pada dashboard.

---

## BAB 2. ANALISIS KEBUTUHAN

### 2.1 Peran Pengguna (Actor)
| Peran | Hak Akses dan Tanggung Jawab Utama |
| :--- | :--- |
| **Admin** | Melihat seluruh mata kuliah, materi, tugas, pengumpulan, dan nilai; mengelola akun pengguna, mata kuliah, materi, tugas, serta pendaftaran mahasiswa ke kelas; menghapus pengumpulan. Admin tidak membuat atau mengubah nilai. |
| **Dosen** | Mengelola mata kuliah yang diampunya; mengelola materi dan tugas (termasuk status `draft`); menyetujui atau menolak permintaan pendaftaran mandiri mahasiswa; melihat daftar pengumpulan pada kelasnya; membuat, mengubah, dan menghapus nilai. |
| **Mahasiswa** | Mengajukan pendaftaran mandiri ke mata kuliah aktif (maksimal 24 SKS); mengakses materi pada kelas yang diikuti; melihat tugas `published`; mengirim berkas pengumpulan tugas milik sendiri; memantau notifikasi dan rekap nilai pribadi. |

### 2.2 Kebutuhan Fungsional
1. **Autentikasi & Pemisahan Peran (RBAC):** Login terpusat (`/login`) yang mengarahkan pengguna ke `/dashboard` sesuai peran (`admin`, `dosen`, `mahasiswa`). Pendaftaran akun baru secara mandiri melalui `/register` selalu menetapkan peran `mahasiswa` di sisi server.
2. **Manajemen Mata Kuliah & Pendaftaran Mandiri:** Admin mengelola mata kuliah (`draft`, `active`, `archived`) dan dosen pengampu. Mahasiswa dapat mengajukan pendaftaran mandiri, sedangkan dosen pengampu dapat menyetujui atau menolak pengajuan tersebut disertai alasan penolakan.
3. **Pengelolaan Materi & Tugas:** Dosen mengunggah materi (berkas atau tautan eksternal) serta menerbitkan tugas lengkap dengan tenggat waktu dan nilai maksimal.
4. **Pengumpulan Berkas & Validasi Tenggat:** Mahasiswa mengunggah berkas tugas (`.pdf`, `.doc`, `.docx`, maksimal 5 MB). Sistem menghitung status keterlambatan (`is_late`) secara otomatis di server berdasarkan waktu unggah terhadap tenggat tugas.
5. **Penilaian & Notifikasi Terintegrasi:** Dosen memberikan nilai dan umpan balik pada pengumpulan mahasiswa; sistem mengirim notifikasi ke mahasiswa saat tugas dipublikasikan dan saat tugas dinilai, serta memberi notifikasi ke dosen saat ada pengajuan pendaftaran mandiri baru.

### 2.3 Batasan Sistem
1. Seluruh antarmuka web, label navigasi, pesan validasi, dan dialog konfirmasi diseragamkan menggunakan **Bahasa Indonesia**.
2. Pengiriman notifikasi dijalankan secara asinkron menggunakan driver `QUEUE_CONNECTION=database` sehingga memerlukan proses *queue worker* aktif di server produksi.
3. Penegakan hak akses sepenuhnya dilakukan di sisi server melalui Middleware, Policy, dan pembatasan query; penyembunyian tombol di tampilan Blade (`@can`) hanya berfungsi sebagai pelengkap antarmuka.

---

## BAB 3. PERANCANGAN

### 3.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    USERS ||--o{ COURSES : "mengampu (lecturer_id)"
    USERS ||--o{ COURSE_USER : "terdaftar"
    COURSES ||--o{ COURSE_USER : "memiliki peserta"
    USERS ||--o{ ENROLLMENT_REQUESTS : "mengajukan"
    COURSES ||--o{ ENROLLMENT_REQUESTS : "tujuan kelas"
    COURSES ||--o{ MATERIALS : "memiliki materi"
    COURSES ||--o{ ASSIGNMENTS : "memiliki tugas"
    ASSIGNMENTS ||--o{ SUBMISSIONS : "dikumpulkan"
    USERS ||--o{ SUBMISSIONS : "mengumpulkan"
    SUBMISSIONS ||--o| GRADES : "dinilai"
```

* **Entitas Utama:** `users`, `courses`, `course_user` (tabel pivot keikutsertaan kelas), `enrollment_requests` (pengajuan pendaftaran mandiri), `materials`, `assignments`, `submissions`, `grades`, `notifications`, dan `jobs`.
* **Relasi Kunci:**
  * Satu `Course` diampu oleh satu `User` (`lecturer_id`) dan diikuti oleh banyak `User` melalui `course_user`.
  * Satu `Assignment` memiliki banyak `Submission`, dan setiap `Submission` memiliki satu `Grade` (`submissions` dan `grades` dipisahkan pada tabel tersendiri untuk menjaga integritas data).

### 3.2 Struktur Route Utama
* **Autentikasi & Umum:** `/login`, `/register`, `/logout`, `/dashboard`.
* **Grup Admin (`/admin/...`, prefix nama `admin.*`):** Manajemen pengguna (`admin.users.*`), manajemen mata kuliah (`admin.courses.*`), penetapan dosen (`admin.courses.lecturer.update`), dan pendaftaran peserta kelas.
* **Grup Dosen (`/dosen/...`, prefix nama `dosen.*`):** Pengelolaan materi (`dosen.courses.materials.*`), pengelolaan tugas (`dosen.courses.assignments.*`), persetujuan/penolakan pendaftaran mandiri (`dosen.enrollment-requests.*`), penilaian (`dosen.courses.assignments.submissions.grade`), dan rekap nilai.
* **Grup Mahasiswa (`/mahasiswa/...`, prefix nama `mahasiswa.*`):** Katalog kelas dan pengajuan pendaftaran mandiri, akses materi dan tugas terpublikasi, pengumpulan berkas tugas (`mahasiswa.courses.assignments.submissions.store`), pusat notifikasi, dan rekap nilai pribadi.
* **API v1 (`/api/v1/...`):** Autentikasi token Sanctum (`POST /api/v1/auth/login`), serta endpoint terproteksi untuk mata kuliah, materi, tugas, pengumpulan, penilaian, dan notifikasi.

### 3.3 Kontrak API Utama
* Seluruh endpoint terproteksi di bawah `/api/v1/` mewajibkan header `Authorization: Bearer <token>` (`auth:sanctum`) dan mengembalikan respons JSON terstruktur.
* Kode status HTTP standar diterapkan secara konsisten:
  * `200 OK` / `201 Created`: Permintaan berhasil diproses.
  * `401 Unauthenticated`: Token tidak valid atau pengguna belum masuk.
  * `403 Forbidden`: Pelanggaran kepemilikan kelas/data (*Policy*) atau percobaan mengumpulkan tugas yang masih berstatus `draft`.
  * `404 Not Found`: Sumber daya tidak ditemukan (termasuk saat mahasiswa mengakses mata kuliah berstatus `draft` melalui API).
  * `422 Unprocessable Entity`: Kegagalan validasi input formulir atau berkas unggahan.

---

## BAB 4. IMPLEMENTASI

### 4.1 Teknologi yang Digunakan
* **Backend:** PHP 8.x, Laravel 12, Laravel Sanctum (API Token Authentication)
* **Basis Data & Antrean:** MySQL, Laravel Database Queue Driver
* **Frontend:** Blade Templating Engine, CSS Kustom Terstruktur (`app.css`), JavaScript Vanilla
* **Kualitas Kode & Pengujian:** Laravel Pint (standar penulisan kode PHP), PHPUnit (119 test suite), Laravel Debugbar

### 4.2 Arsitektur & Keputusan Teknis Penting

#### 1. Pencegahan N+1 Query & Eager Loading
Mengaktifkan `Model::preventLazyLoading(! $this->app->isProduction())` pada `AppServiceProvider.php` untuk menangkap akses relasi *lazy* selama pengembangan, serta menerapkan *eager loading* bertingkat (`with()`) pada `GradeRecapPageController.php` dan `AssignmentController.php`.

#### 2. Pengindeksan Basis Data Komposit
Menambahkan indeks komposit melalui migrasi `2026_11_02_000000_add_performance_indexes_table.php` untuk mempercepat filter dan pengurutan:

| Tabel | Kolom Indeks | Query Pemicu |
| :--- | :--- | :--- |
| `courses` | `(lecturer_id, status, created_at)` | Dashboard dosen & daftar mata kuliah berdasarkan pengampu dan status |
| `materials` | `(course_id, created_at)` | Daftar materi per mata kuliah diurutkan terbaru |
| `assignments` | `(course_id, status, created_at)` | Daftar tugas per mata kuliah dan filter status (`published`/`draft`) |
| `submissions` | `(user_id, submitted_at)` | Pengambilan daftar pengumpulan milik mahasiswa |
| `submissions` | `(assignment_id, is_late, submitted_at)` | Rekap pengumpulan tugas dan penghitungan submission terlambat |
| `grades` | `(graded_at)` | Pengurutan nilai berdasarkan waktu dinilai |
| `course_user` | `(user_id)` | Join mahasiswa dengan daftar mata kuliah yang diikuti |

#### 3. Strategi Caching Berbasis Versi (*Cache Versioning*)
* `DashboardController.php` menyimpan statistik agregat dashboard ke cache selama 10 menit menggunakan key terisolasi per peran dan pengguna (`dashboard_stats:{$version}:{$scope}`).
* `AppServiceProvider.php` menaikkan versi cache secara otomatis setiap kali terjadi perubahan pada model `User`, `Course`, `EnrollmentRequest`, `Material`, `Assignment`, `Submission`, atau `Grade`, sehingga statistik dashboard langsung segar tanpa menunggu masa kedaluwarsa penuh.
* Data dinamis seperti **rekap nilai**, **detail pengumpulan tugas**, **notifikasi**, dan **data otorisasi** sengaja **tidak di-cache** agar selalu mencerminkan kondisi basis data secara *real-time*.

#### 4. Konsistensi Antarmuka, Empty State & Halaman Error Kustom
Seluruh halaman daftar dilengkapi blok `@empty` berbahasa Indonesia, paginasi seragam (`vendor.pagination.kampuslms`), tombol aksi merusak berwarna merah (`danger-btn`) dengan dialog konfirmasi `onsubmit="return confirm(...)"`, serta halaman error kustom (`403`, `404`, `419`, `500`) tanpa membocorkan detail teknis server.

---

## BAB 5. PENGUJIAN

### 5.1 Pengujian Fungsional & Otomatis (Automated Test Suite)
Pengujian otomatis dibangun menggunakan PHPUnit dengan cakupan **119 test** (824 *assertions*) yang meliputi:
* **Kontrol Akses & Keamanan (`CriticalAccessControlTest`, `RoleRouteTest`, `ForbiddenPageTest`):** Menguji isolasi rute antar-peran, penolakan eskalasi hak akses melalui parameter URL `?as=`, serta pembatasan unduhan berkas lintas pengguna.
* **Validasi Input (`RequestValidationTest`):** Menguji aturan validasi pembuatan dan pembaruan mata kuliah, pengguna, serta tipe dan ukuran berkas unggahan.
* **Fitur Diferensiasi (`SelfEnrollmentTest`):** Menguji alur pengajuan pendaftaran mandiri mahasiswa, penolakan dengan alasan, batas maksimal 24 SKS aktif (mengabaikan mata kuliah `archived`), serta batas kapasitas maksimal 25 mahasiswa per kelas.
* **Anggaran Performa & N+1 (`QueryBudgetTest`, `NPlusOneQueryScalingTest`, `LazyLoadingGuardCoverageTest`):** Memverifikasi bahwa halaman utama dan endpoint API berjalan di bawah anggaran **15 query** tanpa pelanggaran *lazy loading*.

### 5.2 Hasil Pengukuran Performa (Sebelum vs Sesudah Optimasi)
Pengukuran menggunakan Laravel Debugbar dengan anggaran target **kurang dari 15 query** per halaman/endpoint menunjukkan penurunan signifikan setelah penerapan *eager loading* dan pengurangan pengecekan *policy* berulang:

| Halaman / Endpoint | Sebelum (Query) | Sesudah (Query) | Sebelum (Waktu) | Sesudah (Waktu) | Status Target (`< 15` Query) |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **Detail tugas** | 25 | **8** | 41,85 ms | **7,88 ms** | Memenuhi |
| **Detail pengumpulan tugas** | 22 | **11** | 27,19 ms | **15,04 ms** | Memenuhi |
| **Rekap nilai dosen (halaman)** | 51 | **10** | 411 ms | **176 ms** | Memenuhi |
| **Rekap nilai mahasiswa** | 9 | **8** | 222 ms | **12,01 ms** | Memenuhi |
| **Detail materi** | 10 | **8** | 39,08 ms | **23,89 ms** | Memenuhi |
| **Daftar mata kuliah** | 10 | **8** | 19,63 ms | **27,07 ms** | Memenuhi |
| **Detail mata kuliah** | 10 | **10** | 20,54 ms | **113 ms** | Memenuhi |
| **Dashboard dosen** | 10 | **13** | 18,03 ms | **28,59 ms** | Memenuhi |
| **Dashboard mahasiswa** | 7 | **7** | 9,90 ms | **112 ms** | Memenuhi |

### 5.3 Pengujian Integrasi Alur Penuh (7 Langkah) & Uji Ketahanan
Pengujian integrasi dijalankan dari awal hingga akhir untuk memastikan keterhubungan seluruh modul antar-peran:
1. Admin membuat mata kuliah baru, menugaskan dosen pengampu, dan mendaftarkan 20 mahasiswa ke dalam kelas.
2. Dosen mengunggah materi pembelajaran serta menerbitkan tugas dengan tenggat waktu yang ditentukan.
3. Seluruh mahasiswa terdaftar menerima notifikasi tugas baru secara otomatis melalui antrean database.
4. Mahasiswa mengumpulkan berkas tugas (15 tepat waktu, 3 terlambat dengan penanda `is_late = true`, dan 2 belum mengumpulkan).
5. Dosen memeriksa rekap pengumpulan dan memberikan nilai beserta catatan umpan balik.
6. Mahasiswa menerima notifikasi nilai dan memeriksa hasil penilaian pada halaman rekap nilai pribadi.
7. Admin memverifikasi ringkasan statistik mata kuliah pada dashboard sesuai dengan kondisi data aktual.

---

## BAB 6. KEAMANAN

### 6.1 Matriks Pencegahan IDOR (*Insecure Direct Object Reference*)
Semua pemeriksaan otorisasi ditegakkan di sisi server melalui Middleware, Policy, `scopeBindings()`, dan pembatasan query:

| Skenario Percobaan IDOR | Permukaan | Mekanisme Perlindungan Server | Pengujian Otomatis |
| :--- | :--- | :--- | :--- |
| Mengganti ID `course` pada daftar atau detail | Web & `GET /api/v1/courses/{id}` | `CoursePolicy::view` serta pembatasan query per peran (course `draft` menghasilkan `404` bagi mahasiswa, kelas lain menghasilkan `403`). | `CourseAccessTest` |
| Mendaftarkan mahasiswa ke kelas secara tidak sah | Web `PUT /admin/courses/{course}/students` | `CoursePolicy::manageStudents` khusus Admin; validasi server memastikan seluruh ID adalah akun `mahasiswa`. | `CriticalAccessControlTest` |
| Manipulasi pasangan `course` dan `material` | Web & API `/materials/{id}` | Route `scopeBindings()`, pengecekan kecocokan `course_id`, dan `MaterialPolicy`. | `CriticalAccessControlTest` |
| Manipulasi pasangan `course` dan `assignment` | Web & API `/assignments` | Route `scopeBindings()` dan `AssignmentPolicy`; mahasiswa hanya melihat tugas `published`. | `AssignmentAccessTest` |
| Mengakses atau mengubah submission mahasiswa lain | Web & API `/submissions` | `SubmissionPolicy::view` membatasi akses baca hanya untuk Admin, dosen pengampu, atau mahasiswa pemilik. | `SubmissionBackendTest` |
| Mengubah nilai pada submission kelas lain | `GradePolicy` & `PUT /api/v1/submissions/{id}/grade` | `GradePolicy` & verifikasi dosen pengampu course dari submission terkait. | `CriticalAccessControlTest` |
| Membaca atau menandai notifikasi pengguna lain | `GET/POST /api/v1/notifications` | `Api\NotificationController` mengambil data hanya melalui relasi notifikasi pengguna terautentikasi. | `NotificationApiTest` |
| Eskalasi peran melalui URL atau query `?as=` | Seluruh route web & API | Middleware `auth`, `role:*`, dan `auth:sanctum`; parameter query `?as=` diabaikan. | `CriticalAccessControlTest` |

### 6.2 Pengamanan Route Sensitif & Berkas Privat
* **Rate Limiting:** Endpoint `POST /api/v1/auth/login` dibatasi `5` request per menit untuk mencegah *brute-force*, sementara seluruh endpoint API v1 lainnya dibatasi `60` request per menit.
* **Penyimpanan Privat:** Berkas materi dan submission disimpan pada disk privat sehingga tidak dapat diakses langsung via URL publik, melainkan wajib melewati otorisasi controller.
* **Penolakan Tugas Draft:** `SubmissionPolicy::create` menolak pengumpulan tugas berstatus `draft` dengan respons **HTTP 403 Forbidden** baik di web maupun API sebelum berkas ditulis ke disk.
* **Proteksi CSRF & Mode Produksi:** Seluruh formulir dilindungi `@csrf`, dilengkapi halaman error kustom (`419.blade.php`), dan `APP_DEBUG=false`.

---

## BAB 7. DEPLOYMENT

* **Arsitektur Server:** Aplikasi dijalankan pada server produksi berbasis Linux menggunakan Web Server (Nginx/Apache), PHP-FPM, basis data MySQL, serta pengelola proses latar belakang untuk menjaga `php artisan queue:work` tetap aktif.
* **Alur Deployment:**
  1. Penarikan kode terbaru dari repositori Git cabang utama (`git pull origin main`).
  2. Instalasi dependensi produksi (`composer install --no-dev --optimize-autoloader`).
  3. Konfigurasi berkas `.env` produksi (`APP_ENV=production`, `APP_DEBUG=false`, `QUEUE_CONNECTION=database`, dan zona waktu `Asia/Makassar`).
  4. Eksekusi migrasi database (`php artisan migrate --force`) dan optimasi konfigurasi serta route (`php artisan optimize`).
* **Penanganan Operasional Produksi:** Memastikan proses *queue worker* (`php artisan queue:work --tries=3`) berjalan sebagai *background service* agar pengiriman notifikasi tugas baru, pengajuan pendaftaran mandiri, dan penilaian diproses tanpa tertahan di tabel `jobs`.

---

## BAB 8. REFLEKSI

### 8.1 Apa yang Berhasil dengan Baik
1. **Penerapan Guard Performa Sejak Awal Pengembangan:** Mengaktifkan `Model::preventLazyLoading()` dan menuliskan `QueryBudgetTest` membuat masalah N+1 pada halaman detail tugas (semula 25 query) dan rekap nilai dosen (semula 51 query) dapat terdeteksi secara objektif dan diturunkan menjadi di bawah 15 query sebelum aplikasi dirilis.
2. **Arsitektur Keamanan Berbasis Policy & Scoped Route:** Pemisahan otorisasi ke dalam Policy dan pembatasan query berdasarkan peran berhasil mencegah akses lintas-kelas maupun akses lintas-pengguna, baik pada permukaan web maupun API v1.
3. **Jaring Pengaman Automated Test (119 Test):** Keberadaan pengujian otomatis sangat membantu tim melakukan pembersihan kode (*refactoring*) dan penyeragaman antarmuka di Minggu 15 tanpa rasa khawatir merusak logika inti yang sudah berjalan.

### 8.2 Kendala dan Kegagalan yang Sempat Terjadi
1. **Notifikasi Tertahan Akibat Queue Worker Tidak Aktif (Minggu 10):**
   Pada awalnya, saat dosen memublikasikan tugas atau memberi nilai, sistem menampilkan pesan sukses tetapi notifikasi tidak pernah sampai ke mahasiswa. Setelah ditelusuri ke tabel `jobs`, antrean menumpuk dengan `attempts = 0` karena aplikasi memakai `QUEUE_CONNECTION=database` sementara proses `php artisan queue:work` lupa dijalankan.
2. **Selisih Waktu Server UTC vs Waktu Lokal pada Perhitungan Keterlambatan (Minggu 7 & 10):**
   Pengumpulan tugas yang dilakukan sebelum batas waktu lokal sempat tercatat terlambat (`is_late = true`) atau langsung ditolak sistem karena runtime PHP berjalan menggunakan zona waktu default `UTC`, sedangkan tenggat tugas diinput dalam waktu lokal WITA (`Asia/Makassar`, `UTC+8`), sehingga terjadi selisih 8 jam dalam perbandingan timestamp.
3. **Formulir Kumpul Ulang Tetap Tampil Setelah Tugas Dinilai (Minggu 10):**
   Pada halaman detail tugas (`assignments/show.blade.php`), logika kondisional Blade awalnya hanya mengecek apakah status tugas `published` tanpa memeriksa apakah mahasiswa sudah memiliki *submission* yang dinilai. Akibatnya, mahasiswa yang sudah mendapatkan nilai tetap melihat formulir unggah ulang yang membingungkan.
4. **Ketidakseragaman Bahasa dan Komponen Antarmuka di Minggu Akhir:**
   Karena empat anggota mengerjakan modul berbeda secara paralel selama 14 minggu, muncul campuran istilah Bahasa Indonesia dan Bahasa Inggris serta perbedaan gaya tombol hapus (`btn-delete`, `material-action-danger`, `user-action-delete`). Saat dilakukan penyeragaman bahasa dan pembaruan aturan akses unduhan di Minggu 15, beberapa *feature test* sempat gagal sehingga membutuhkan koordinasi lintas-anggota antara tim Frontend dan Backend untuk menyinkronkannya kembali.

### 8.3 Pelajaran yang Diambil (Lessons Learned)
1. **Menyepakati Kamus Istilah, Zona Waktu, dan Komponen UI Sejak Minggu 1:** Menetapkan standar bahasa antarmuka, komponen tombol (seperti `danger-btn`), dan konfigurasi zona waktu `Asia/Makassar` sejak awal proyek jauh lebih efisien dibandingkan melakukan perapian massal di minggu terakhir.
2. **Memahami Infrastruktur Pendukung Aplikasi (Queue & Environment Produksi):** Fitur asinkron seperti *database queue* tidak cukup hanya diuji dengan `Notification::fake()` di PHPUnit; tim harus memastikan proses *worker* benar-benar berjalan di lingkungan nyata.
3. **Pentingnya Membaca dan Menguji Kode Lintas Bagian:** Latihan membaca kode anggota lain dan menjalankan uji alur penuh dari nol membuat setiap anggota memahami keterkaitan antara tampilan Blade, Controller, Policy, dan skema database, sehingga proses pelacakan bug menjadi jauh lebih cepat.

---

## BAB 9. PEMBAGIAN KERJA

Rekapitulasi kontribusi berikut dihimpun langsung dari riwayat *commit* pada *branch* utama (`main`) melalui perintah `git shortlog -sn main` dengan total **272 commit** yang telah terintegrasi:

| Nama Anggota | Akun Git | Total Commit (`main`) | Peran | Rincian Kontribusi Utama |
| :--- | :--- | :---: | :--- | :--- |
| **Putri** | `putri` | 113 | Backend & Deployment Lead | Perancangan arsitektur backend, konfigurasi zona waktu (`Asia/Makassar`) & environment produksi, pembersihan kode backend (`Pint`), penyusunan `README.md`, serta pengujian integrasi alur penuh (`docs/integrasi.md`). |
| **Syarifah Nazwa Aulia Hikmah** | `syarifah-nazwa` (42), `Synzwaa` (32), `Syarifah Nazwa Aulia Hikmah` (7) | 81 | Frontend & Documentation Lead | Penyeragaman Bahasa Indonesia dan istilah baku pada antarmuka Blade, penyeragaman tombol aksi merusak (`danger-btn` + dialog konfirmasi) di seluruh tampilan, serta penyusunan Laporan Proyek Akhir. |
| **Sarah Adelia Winata** | `sarahadelia123` (36), `sarah adelia winata` (16) | 52 | Backend & QA Engineer | Optimasi query N+1 & caching berbasis versi, penguatan keamanan Policy/IDOR, pemeliharaan 119 *automated test*, serta penyusunan dokumentasi teknis (`docs/api.md`, `docs/keamanan.md`, `docs/performa.md`). |
| **Fatimah** | `21ftmah-gif` | 26 | Frontend Engineer | Implementasi antarmuka daftar responsif, perancangan *empty state* pada halaman daftar, paginasi tabel kustom, halaman error kustom (`403`, `404`, `419`, `500`), serta dokumentasi debugging (`docs/debugging.md`). |

---

## BAB 10. LAMPIRAN

### 10.1 Tangkapan Layar Aplikasi
1. **Halaman Dashboard**  
   ![Tampilan Dashboard KampusLMS]
2. **Halaman Detail & Pengumpulan Tugas**  
   ![Tampilan Detail dan Pengumpulan Tugas]
3. **Tampilan Empty State (Kondisi Data Kosong)**  
   ![Tampilan Empty State]
4. **Tampilan Responsif Perangkat Seluler (Mobile View)**  
   ![Tampilan Mobile View]

### 10.2 Bukti Pengujian Otomatis
* **Hasil Eksekusi PHPUnit Test Suite (119 Tests):**  
  ![Hasil Pengujian PHPUnit]