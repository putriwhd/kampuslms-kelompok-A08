# Dokumentasi Performa Kampus LMS

## 1. Pengukuran Debugbar

Angka berikut dibaca dari pasangan screenshot di `docs/Hasil Optimasi/`. Ini adalah satu request per screenshot, bukan rata-rata benchmark; dataset dan waktu request dapat berbeda. Hasil pengukuran tidak selalu menunjukkan penurunan waktu atau jumlah query, sehingga angka tersebut tidak digunakan untuk menyatakan semua halaman memenuhi target.

| Halaman (role dosen) | Sebelum: query / waktu | Sesudah: query / waktu | Bukti sebelum → sesudah |
|---|---:|---:|---|
| Daftar mata kuliah | 9 / 125 ms | 8 / 95,13 ms | [DaftarMatkul1.png](Hasil%20Optimasi/DaftarMatkul1.png) → [DaftarMatku2.png](Hasil%20Optimasi/DaftarMatku2.png) |
| Detail mata kuliah | 10 / 136 ms | 11 / 195 ms | [DetailMatkul1.png](Hasil%20Optimasi/DetailMatkul1.png) → [DetailMatkul2.png](Hasil%20Optimasi/DetailMatkul2.png) |
| Daftar materi | 8 / 116 ms | 8 / 122 ms | [DetailMateri1.png](Hasil%20Optimasi/DetailMateri1.png) → [DetailMateri2.png](Hasil%20Optimasi/DetailMateri2.png) |
| Rekap nilai dosen | 51 / 411 ms | 10 / 176 ms | [RecapNilai1.png](Hasil%20Optimasi/RecapNilai1.png) → [RecapNilai2.png](Hasil%20Optimasi/RecapNilai2.png) |
| Detail tugas | 21 / 192 ms | 18 / 162 ms | [RecapPengumpulanTugas1.png](Hasil%20Optimasi/RecapPengumpulanTugas1.png) → [RecapPengumpulanTugas2.png](Hasil%20Optimasi/RecapPengumpulanTugas2.png) |

Angka pada tabel merupakan hasil yang tercatat pada screenshot masing-masing, dengan satu request untuk setiap kondisi. Jumlah query sesudah optimasi adalah 8–18; detail tugas memiliki 18 query dan belum memenuhi target kurang dari 15 query yang dipakai oleh beberapa test terpilih. Waktu pada screenshot sesudah optimasi untuk detail mata kuliah, daftar materi, dan detail tugas lebih tinggi daripada sebelum optimasi. Karena pengukuran ini hanya satu request dan kondisi dataset/cache tidak dibuktikan identik, angka tersebut dilaporkan sebagai hasil observasi, bukan sebagai kesimpulan statistik tentang regresi atau peningkatan performa. Screenshot tidak mencatat penggunaan memori.

## 2. Cakupan Uji Anggaran Query

`tests/Feature/QueryBudgetTest.php` mengukur jumlah query dalam request aplikasi dan menegaskan batas **kurang dari 15** untuk halaman rekap nilai dosen/mahasiswa, API rekap nilai dosen/mahasiswa, detail tugas, dan rekap pengumpulan tugas. Ini adalah batas pengujian pada fixture yang dibuat test, bukan hasil Debugbar produksi atau jaminan semua route.

`tests/Feature/NPlusOneQueryScalingTest.php` membandingkan katalog mahasiswa pada 3 dan 30 mata kuliah serta memastikan jumlah query tetap sama dan di bawah 15. Jalankan pengujian ini setelah perubahan query:

```bash
php artisan test --filter='QueryBudgetTest|NPlusOneQueryScalingTest'
```

Untuk benchmark waktu yang dapat dibandingkan, gunakan database dan jumlah data identik, catat role serta endpoint, pisahkan request cache dingin dan hangat, dan laporkan rata-rata dari beberapa pengukuran. Jangan mengisi hasil yang belum diukur dengan estimasi.

## 3. Penjelasan N+1 Guard dan Eager Loading

### N+1 Guard dengan `preventLazyLoading()`

[AppServiceProvider.php](../app/Providers/AppServiceProvider.php) mengaktifkan guard berikut:

```php
Model::preventLazyLoading(! $this->app->isProduction());
```

`preventLazyLoading()` aktif pada environment non-produksi. Guard ini akan mengidentifikasi akses relasi yang seharusnya sudah dimuat menggunakan eager loading tetapi justru dipanggil secara lazy di dalam proses aplikasi. Dengan cara ini, query tambahan dapat ditemukan saat pengembangan sebelum diterapkan ke production.

Contoh pola N+1 yang dicegah adalah:

```text
1 query mengambil daftar assignment
+ 1 query course untuk assignment pertama
+ 1 query course untuk assignment kedua
+ 1 query course untuk setiap assignment berikutnya
```

Guard ini hanya pengaman saat pengembangan dan tidak otomatis mengurangi query.

### Penerapan Eager Loading `with()`

Eager loading digunakan agar relasi diambil dalam satu atau beberapa query batch, bukan satu query per baris.

Pada [GradeRecapPageController.php](../app/Http/Controllers/GradeRecapPageController.php), data rekap nilai dosen dimuat dengan:

```php
->with([
    'students',
    'assignments.submissions.student',
    'assignments.submissions.grade',
])
```

Dengan eager loading tersebut, siswa, tugas, submission, dan grade dapat diproses pada koleksi yang sama tanpa melakukan query relasi untuk setiap item.

Rekap nilai mahasiswa juga membatasi dan memuat relasi tugas, submission milik pengguna, serta grade secara bertingkat:

```php
->with([
    'assignments' => fn ($query) => $query
        ->where('status', 'published')
        ->with([
            'submissions' => fn ($submissions) => $submissions
                ->where('user_id', $request->user()->getKey())
                ->with('grade'),
        ]),
])
```

Pada [AssignmentController.php](../app/Http/Controllers/AssignmentController.php), pengumpulan tugas memuat mahasiswa beserta submission tugas yang ditentukan:

```php
$course->students()->with([
    'submissions' => fn ($query) => $query
        ->where('assignment_id', $assignment->getKey()),
]);
```

Anggaran query untuk halaman detail dan rekap pengumpulan tugas diuji terpisah di `QueryBudgetTest`; hasil screenshot Debugbar pada bagian 1 berasal dari pengukuran lain dan tidak boleh dianggap sebagai hitungan yang sama.

## 4. Penjelasan Indeks Database

Indeks tambahan didefinisikan pada [2026_11_02_000000_add_performance_indexes_table.php](../database/migrations/2026_11_02_000000_add_performance_indexes_table.php).

| Tabel | Kolom Indeks | Query Pemicu |
|---|---|---|
| `courses` | `(lecturer_id, status, created_at)` | Dashboard dosen dan daftar mata kuliah berdasarkan dosen, status, serta tanggal dibuat |
| `materials` | `(course_id, created_at)` | Daftar materi berdasarkan mata kuliah dan pengurutan terbaru |
| `assignments` | `(course_id, status, created_at)` | Daftar tugas berdasarkan mata kuliah, status, dan tanggal dibuat |
| `submissions` | `(user_id, submitted_at)` | Pengambilan submission milik mahasiswa dan pengurutan waktu pengumpulan |
| `submissions` | `(assignment_id, is_late, submitted_at)` | Rekap pengumpulan tugas, penghitungan submission terlambat, dan pengurutan pengumpulan |
| `grades` | `(graded_at)` | Pengambilan atau pengurutan nilai berdasarkan waktu dinilai |
| `course_user` | `(user_id)` | Join mahasiswa dengan mata kuliah dan pencarian seluruh enrollment pengguna |

Contoh query pemicu adalah:

```sql
SELECT *
FROM assignments
WHERE course_id = ?
  AND status = 'published'
ORDER BY created_at DESC;
```

Indeks `(course_id, status, created_at)` mempercepat pencarian tugas pada satu mata kuliah, filter status, dan pengurutan.

Contoh lain:

```sql
SELECT COUNT(*)
FROM submissions
WHERE assignment_id = ?
  AND is_late = 1;
```

Indeks `(assignment_id, is_late, submitted_at)` mempercepat pencarian submission berdasarkan tugas dan status keterlambatan.

Indeks mempercepat penyelesaian query database, tetapi tidak mengurangi jumlah query secara otomatis. Pengurangan query tetap harus dilakukan melalui eager loading, pagination, agregasi, dan guard N+1.

## 5. Analisis Strategi Caching

### Data yang Di-cache

[DashboardController.php](../app/Http/Controllers/DashboardController.php) memakai `Cache::remember()` untuk statistik dashboard:

```php
Cache::remember(
    "dashboard_stats:{$version}:{$scope}",
    now()->addMinutes(10),
    fn () => $stats()
);
```

Data dashboard yang disimpan dalam cache meliputi:

- Jumlah mata kuliah.
- Jumlah materi dan tugas.
- Jumlah submission.
- Jumlah nilai.
- Statistik yang dibedakan berdasarkan admin, dosen, atau mahasiswa.

Key cache dipisahkan berdasarkan versi dan pengguna atau scope, misalnya `dosen:{user_id}` dan `mahasiswa:{user_id}`. TTL cache adalah sepuluh menit.

[AppServiceProvider.php](../app/Providers/AppServiceProvider.php) meningkatkan versi dashboard ketika model `User`, `Course`, `EnrollmentRequest`, `Material`, `Assignment`, `Submission`, atau `Grade` disimpan atau dihapus. Alur enrollment yang mengubah pivot juga memanggil invalidasi dashboard secara eksplisit. Perubahan versi membuat key cache lama tidak digunakan lagi; entri lama kedaluwarsa setelah TTL sepuluh menit.

Data agregat dashboard cocok untuk cache karena perbedaan beberapa menit masih dapat diterima dan query agregat dapat memakan biaya lebih tinggi jika dijalankan setiap pembukaan halaman.

### Data yang Sengaja Tidak Di-cache

Data berikut tidak disimpan dalam cache aplikasi:

1. **Rekap nilai dosen dan mahasiswa**
   - Nilai dapat dibuat, diperbarui, atau dibatalkan sewaktu-waktu.
   - Cache dapat menampilkan nilai lama dan membuat hasil tidak sinkron dengan database.

2. **Detail pengumpulan tugas**
   - Status pengumpulan, status terlambat, nama berkas, ukuran berkas, dan waktu submit bersifat dinamis.
   - Data harus langsung mencerminkan submission terbaru mahasiswa.

3. **Notifikasi**
   - Notifikasi baru harus segera muncul.
   - Status sudah dibaca atau belum dibaca dapat berubah pada setiap interaksi.

4. **Data otorisasi dan sesi**
   - Pemeriksaan hak akses harus menggunakan data pengguna dan policy yang sedang aktif.
   - Cache tidak boleh dijadikan pengganti otorisasi real-time.

Jangan mengisi angka hasil bukan pengukuran yang sama dengan angka hipotetis atau hasil dari dataset berbeda.

## 6. Validasi Lazy Loading dan Suite

`tests/Feature/LazyLoadingGuardCoverageTest.php` mengaktifkan `Model::preventLazyLoading(true)` dan memeriksa halaman utama untuk role Admin, Dosen, dan Mahasiswa dengan fixture relasi. Tes ini mencakup halaman yang didaftarkan di test tersebut, bukan seluruh route aplikasi.

Verifikasi suite Laravel:

```bash
php artisan test
```

Jalankan kembali perintah tersebut setelah perubahan backend untuk memastikan seluruh feature test, termasuk anggaran query dan lazy-loading guard, tetap lulus. Hasil pengujian pada dokumentasi harus diperbarui sesuai output aktual, bukan dianggap sebagai jaminan hasil benchmark produksi.

Validasi terakhir: **121 test passed (844 assertions)**. Hasil ini mencakup test render halaman error kustom 404, 419, dan 500.
