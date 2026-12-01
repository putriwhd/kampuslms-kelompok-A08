# Kontrak REST API — KampusLMS

Dokumen ini merangkum kontrak endpoint REST API KampusLMS pada prefix global `/api/v1` sesuai implementasi di `routes/api.php`, controller di `app/Http/Controllers/Api/`, serta resource transformasi di `app/Http/Resources/`.

---

## 1. Informasi Umum

- **Base URL Lokal:** `http://127.0.0.1:8000/api/v1`
- **Base URL Produksi:** `https://kampuslms-kelompok-a08-production-66912567.up.railway.app/api/v1`
- **Autentikasi:** Bearer Token (**Laravel Sanctum**) via header `Authorization: Bearer <token>`
- **Header Standar:** `Accept: application/json`
- **Rate Limiting:**
  - `POST /api/v1/auth/login`: maksimal **5 permintaan/menit** (`throttle:5,1`)
  - Seluruh endpoint terproteksi `auth:sanctum`: maksimal **60 permintaan/menit** (`throttle:60,1`)

### Respons Error Umum
| Status HTTP | Kondisi | Contoh Payload |
| :---: | :--- | :--- |
| `401` | Tidak terautentikasi / token tidak valid | `{"message": "Tidak terautentikasi."}` |
| `403` | Peran atau kepemilikan sumber daya tidak sesuai Policy | `{"message": "Anda tidak memiliki akses ke sumber daya ini."}` |
| `404` | Data tidak ditemukan atau mata kuliah `draft` diakses mahasiswa | `{"message": "..."}` |
| `422` | Validasi input gagal atau pengumpulan melewati tenggat | `{"message": "Data yang diberikan tidak valid.", "errors": {"field": ["Pesan untuk field tersebut."]}}` |
| `429` | Batas permintaan pada endpoint ber-throttle terlampaui | Respons rate limit Laravel |

Teks `message` umum untuk `422` berbahasa Indonesia. Pesan per-field menggunakan pesan khusus Bahasa Indonesia bila didefinisikan oleh request/controller; aturan tanpa pesan khusus masih menggunakan pesan validasi Laravel sesuai locale aplikasi.

---

## 2. Autentikasi

### `POST /api/v1/auth/login`
Masuk ke sistem dan memperoleh token Sanctum.
- **Autentikasi:** Publik (`throttle:5,1`)
- **Body (JSON):**
  - `email` (`required|email`)
  - `password` (`required`)
- **Respons `200 OK`:**
  ```json
  {
    "data": {
      "token": "<sanctum_plain_text_token>",
      "user": {
        "id": 1,
        "name": "Mahasiswa Demo",
        "email": "mahasiswa@kampuslms.test",
        "nim_nip": "MHS0001",
        "role": "mahasiswa"
      }
    }
  }
  ```

### `POST /api/v1/auth/logout`
Mencabut token akses yang sedang digunakan.
- **Autentikasi:** `auth:sanctum`
- **Respons `200 OK`:**
  ```json
  {
    "message": "Anda berhasil keluar."
  }
  ```

### `GET /api/v1/me`
Mengambil profil pengguna yang sedang terautentikasi.
- **Autentikasi:** `auth:sanctum`
- **Respons `200 OK`:** Objek `UserResource` (`id`, `name`, `email`, `nim_nip`, `role`).

---

## 3. Mata Kuliah (*Courses*)

### `GET /api/v1/courses`
Menampilkan daftar mata kuliah terpaginasi (15 data/halaman) sesuai peran:
- **Admin:** seluruh mata kuliah.
- **Dosen:** mata kuliah yang diampu (`taughtCourses`).
- **Mahasiswa:** mata kuliah yang diikuti dengan status bukan `draft`.
- **Respons `200 OK`:** `{ "data": [CourseResource...], "meta": { "current_page", "last_page", "total" } }`.

### `GET /api/v1/courses/{id}`
Menampilkan detail mata kuliah beserta relasi `lecturer`, `materials`, dan `assignments`.
- **Otorisasi:** `CoursePolicy::view`. Mahasiswa yang meminta mata kuliah `draft` mendapat `404`; mahasiswa tidak terdaftar atau dosen lain mendapat `403`.
- **Respons `200 OK`:** `CourseResource`.

### `DELETE /api/v1/courses/{id}`
Menghapus mata kuliah.
- **Otorisasi:** Middleware `role:admin` dan `CoursePolicy::delete`.
- Penghapusan membersihkan berkas submission dan materi yang terkait sebelum menghapus data mata kuliah.
- **Respons `204 No Content`.**

### `GET /api/v1/courses/{id}/materials`
Menampilkan daftar materi pada mata kuliah terpaginasi (10 data/halaman).
- **Otorisasi:** `CoursePolicy::view`.
- **Respons `200 OK`:** `{ "data": [MaterialResource...], "meta": { "current_page", "last_page", "total" } }`.

### `GET /api/v1/courses/{id}/assignments`
Menampilkan daftar tugas pada mata kuliah terpaginasi (10 data/halaman).
- **Query Opsional:** `status=draft|published` (khusus admin/dosen; mahasiswa selalu hanya melihat `published`).
- **Respons `200 OK`:** `{ "data": [AssignmentResource...], "meta": { "current_page", "last_page", "total" } }`.

---

## 4. Materi Perkuliahan (*Materials*)

### `POST /api/v1/courses/{id}/materials`
Membuat materi baru pada mata kuliah tertentu.
- **Otorisasi:** `role:admin,dosen` + `MaterialPolicy::create` (dosen hanya boleh pada mata kuliah yang diampu).
- **Body (JSON):**
  - `title` (`required|string|max:255`)
  - `description` (`required|string`)
  - `type` (`required|in:file,link`)
  - `external_url` (`required_if:type,link|nullable|url|max:255`)
- **Respons `201 Created`:** `MaterialResource`.
- Endpoint ini menerima JSON, bukan berkas multipart. Nilai `type=file` tidak mengunggah isi berkas atau mengisi `file_path`; unggah berkas materi melalui formulir web.

### `PUT|PATCH /api/v1/materials/{id}`
Memperbarui materi.
- **Otorisasi:** `role:admin,dosen` + `MaterialPolicy::update`.
- **Respons `200 OK`:** `MaterialResource`.
- Endpoint ini hanya memperbarui metadata; pengunggahan atau penggantian berkas dilakukan melalui formulir web.

### `DELETE /api/v1/materials/{id}`
Menghapus materi.
- **Otorisasi:** `role:admin,dosen` + `MaterialPolicy::delete`.
- **Respons `204 No Content`**.

---

## 5. Tugas (*Assignments*)

### `POST /api/v1/assignments`
Membuat tugas baru dan memicu event `AssignmentPublished` jika `status=published`.
- **Otorisasi:** `role:admin,dosen` + `AssignmentPolicy::create`.
- **Body (`StoreAssignmentRequest`):**
  - `course_id` (`required|integer|exists:courses,id`)
  - `title` (`required|string|max:255`)
  - `instructions` (`required|string`)
  - `due_at` (`required|date`)
  - `max_score` (`sometimes|integer|min:1|max:100`, default `100`)
  - `allow_late` (`sometimes|boolean`, default `true`)
  - `status` (`sometimes|in:draft,published`, default `published`)
- **Respons `201 Created`:** `AssignmentResource`.

### `PUT|PATCH /api/v1/assignments/{id}`
Memperbarui tugas (memicu `AssignmentPublished` apabila status berubah dari `draft` menjadi `published`).
- **Otorisasi:** `role:admin,dosen` + `AssignmentPolicy::update`.
- **Respons `200 OK`:** `AssignmentResource`.

### `DELETE /api/v1/assignments/{id}`
Menghapus tugas beserta seluruh berkas pengumpulan terkait.
- **Otorisasi:** `role:admin,dosen` + `AssignmentPolicy::delete`.
- **Respons `204 No Content`**.

### `GET /api/v1/assignments/{id}/submissions`
Menampilkan daftar pengumpulan tugas dan ringkasan status pengumpulan seluruh mahasiswa kelas.
- **Otorisasi:** `AssignmentPolicy::viewSubmissions` (admin atau dosen pengampu).
- **Respons `200 OK`:** `{ "data": [SubmissionResource...], "recap": [...], "meta": {...}, "recap_meta": {...} }`.

### `GET /api/v1/assignments/{id}/recap`
Menampilkan rekapitulasi status pengumpulan per mahasiswa terpaginasi (`recap_page`).
- **Otorisasi:** `AssignmentPolicy::viewSubmissions`.

---

## 6. Pengumpulan Tugas & Penilaian (*Submissions & Grades*)

### `POST /api/v1/assignments/{id}/submissions` dan `POST /api/v1/submissions`
Mengumpulkan berkas tugas oleh mahasiswa terdaftar.
- **Otorisasi:** `StoreSubmissionRequest::authorize` (`mahasiswa`) + `SubmissionPolicy::create` (tugas harus `published`, mata kuliah tidak `draft`, dan mahasiswa terdaftar).
- **Validasi Tenggat:** Menggunakan zona waktu `config('app.timezone', 'Asia/Jakarta')`. Jika melewati `due_at` dan `allow_late = false`, ditolak dengan `422`.
- **Body (`multipart/form-data`):**
  - `assignment_id` (`required` jika memakai `/api/v1/submissions`)
  - `file` (`required|file|mimes:pdf,doc,docx|max:5120`)
  - `note` (`nullable|string|max:5000`)
- **Respons:** `201 Created` (pengumpulan pertama) atau `200 OK` (pembaruan pengumpulan via API).
- Rute web menolak pengumpulan kedua untuk mahasiswa yang sama, tetapi kedua rute API di atas memperbarui submission yang sudah ada.

### `GET /api/v1/submissions/{id}/download`
Mengunduh berkas pengumpulan privat dari disk `local`.
- **Otorisasi:** `SubmissionPolicy::view` (admin, dosen pengampu mata kuliah terkait, atau mahasiswa pemilik).

### `PUT /api/v1/submissions/{id}/grade`
Memberi atau memperbarui nilai pengumpulan tugas dan memicu event `SubmissionGraded`.
- **Otorisasi:** `role:dosen` dan pengampu mata kuliah terkait.
- **Body (JSON):**
  - `score` (`required|numeric|min:0|max:100`)
  - `feedback` (`nullable|string`)
- **Respons:** `201 Created` (nilai baru) atau `200 OK` (pembaruan nilai), mengembalikan `SubmissionResource` beserta relasi `grade`.

---

## 7. Notifikasi & Rekap Nilai

### `GET /api/v1/notifications`
Menampilkan daftar notifikasi milik pengguna yang sedang login (15 data/halaman).

### `GET /api/v1/notifications/unread-count`
Mengembalikan jumlah notifikasi yang belum dibaca: `{"count": <integer>}`.

### `POST /api/v1/notifications/{id}/read`
Menandai satu notifikasi sebagai sudah dibaca (menolak `403` jika milik pengguna lain).

### `POST /api/v1/notifications/read-all`
Menandai seluruh notifikasi pengguna yang sedang login sebagai sudah dibaca (`{"updated": <integer>}`).

### `GET /api/v1/grade-recap/lecturer`
Rekap nilai seluruh mata kuliah yang diampu dosen (`role:dosen`).

### `GET /api/v1/grade-recap/student`
Rekap nilai seluruh mata kuliah yang diikuti mahasiswa (`role:mahasiswa`).
