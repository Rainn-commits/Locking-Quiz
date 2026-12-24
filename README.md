FOLDER UTS ADA DISINI ✅
Berikut merupakan UTS Pemograman Bergerak 
[Perancangan_Locking_Quiz.docx](https://github.com/user-attachments/files/34509965/Perancangan_Locking_Quiz.docx)

---

<div align="center">

# Locking Quiz

**Backend REST API & Dashboard Web untuk Aplikasi Ujian Mobile Berbasis Mode Terkunci**

Perancangan Aplikasi Ujian Mobile *Locking Quiz* Berbasis Mode Terkunci untuk Mencegah Kecurangan Akademik Menggunakan Metode Prototype

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-%E2%89%A5%208.3-777BB4?logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-Database-4169E1?logo=postgresql&logoColor=white)
![Sanctum](https://img.shields.io/badge/Auth-Laravel%20Sanctum-38BDF8)
![Flutter](https://img.shields.io/badge/Client-Flutter-02569B?logo=flutter&logoColor=white)
![Tests](https://img.shields.io/badge/Tests-127%20passed-brightgreen)

Proyek Perangkat Lunak — Program Studi Teknik Informatika, Universitas PGRI Madiun — 2026

</div>

---

## Daftar Isi

1. [Tentang Proyek](#1-tentang-proyek)
2. [Tim Pengembang](#2-tim-pengembang)
3. [Fitur Berdasarkan Peran](#3-fitur-berdasarkan-peran)
4. [Mekanisme Anti-Kecurangan](#4-mekanisme-anti-kecurangan)
5. [Arsitektur Sistem](#5-arsitektur-sistem)
6. [Teknologi yang Digunakan](#6-teknologi-yang-digunakan)
7. [Struktur Basis Data](#7-struktur-basis-data)
8. [Struktur Folder](#8-struktur-folder)
9. [Instalasi dan Menjalankan Proyek](#9-instalasi-dan-menjalankan-proyek)
10. [Akun Demo](#10-akun-demo)
11. [Menghubungkan Aplikasi Mobile](#11-menghubungkan-aplikasi-mobile)
12. [Dokumentasi REST API](#12-dokumentasi-rest-api)
13. [Halaman Dashboard Web](#13-halaman-dashboard-web)
14. [Format Impor CSV](#14-format-impor-csv)
15. [Pengujian](#15-pengujian)
16. [Keamanan](#16-keamanan)
17. [Dokumen Proyek](#17-dokumen-proyek)

---

## 1. Tentang Proyek

**Locking Quiz** adalah sistem ujian berbasis *mobile* yang dirancang untuk mengurangi kecurangan akademik saat ujian dilaksanakan menggunakan *smartphone*. Selama ujian berlangsung, aplikasi siswa berjalan dalam **mode terkunci** (*lock task / screen pinning*). Setiap upaya keluar aplikasi, berpindah aplikasi, membuka *split screen*, mengambil tangkapan layar, atau merekam layar dicatat sebagai **pelanggaran**. Jika jumlah pelanggaran mencapai batas toleransi yang ditetapkan guru, akun siswa **terkunci (BANNED)** dan hanya dapat dibuka kembali oleh guru atau admin.

Repositori ini berisi **backend** sistem, yaitu:

- **REST API** yang dipakai aplikasi mobile siswa (Flutter);
- **Dashboard Web Admin** untuk mengelola akun, data sekolah, dan pemulihan akun siswa;
- **Dashboard Web Guru** untuk mengelola kuis, bank soal, pengaturan ujian, pemantauan, dan rekap nilai.

Aplikasi mobile siswa dikembangkan pada repositori terpisah: **FE-LockingQuiz** (Flutter).

### Tujuan

1. Menyediakan lingkungan ujian *mobile* yang membatasi akses siswa ke aplikasi lain selama ujian.
2. Mencatat setiap pelanggaran secara otomatis dan mengunci akun yang melampaui batas toleransi.
3. Memudahkan guru membuat kuis, mengimpor soal, memantau ujian, dan mengekspor nilai.
4. Menjaga integritas penilaian: kunci jawaban tidak pernah dikirim ke aplikasi siswa, dan nilai dihitung di server.

### Metode Pengembangan

Proyek dikembangkan dengan metode **Prototype**: kebutuhan dikumpulkan, prototipe dibangun, dievaluasi bersama pengguna/dosen, lalu diperbaiki secara bertahap. Karena itu, beberapa rancangan awal (basis data dan fitur) disesuaikan selama iterasi pengembangan.

---

## 2. Tim Pengembang

| No | Nama | NIM | Peran |
|:--:|------|-----|-------|
| 1 | Zevina Ayu Puspita Anggreini | 2305101039 | Project Manager |
| 2 | Dani Tri Prayogo | 2305101051 | Analis, Programmer (Backend) |
| 3 | Yuliana Puspita Sari | 2305101066 | Programmer (Frontend: Aplikasi Mobile) |
| 4 | Marwa Fauziah Afandy | 2305101043 | Programmer (Backend) |
| 5 | Yanuar Andina Rahayu | 2305101065 | Programmer (Backend), Tester / QA |

**Dosen Pengampu:** Moch Yusuf Asyhari, S.Tr.Kom., M.Kom.

---

## 3. Fitur Berdasarkan Peran

Sistem memiliki tiga aktor: **Admin**, **Guru**, dan **Siswa**.

### 3.1 Admin (Dashboard Web)

| Fitur | Keterangan |
|-------|-----------|
| Dashboard | Ringkasan jumlah guru, siswa, biodata lengkap, dan siswa terkunci |
| Kelola Akun Guru | Tambah, ubah, hapus, dan verifikasi akun guru |
| Kelola Siswa | Melihat dan menghapus data siswa |
| Impor Siswa | Impor massal akun siswa dari berkas CSV (tersedia template) |
| Kelola Jurusan & Kelas | Data master jurusan, tingkat, dan rombongan kelas |
| Siswa Banned | Membuka kunci siswa langsung (**Unlock** / **Unlock Semua**) atau menerbitkan **token unlock** 6 karakter yang berlaku 30 menit |
| Reset Password | Mengatur ulang kata sandi pengguna |
| Riwayat Kuis | Memantau seluruh kuis beserta hasil pengerjaannya |
| Audit Log | Catatan aktivitas penting (login, unlock, penerbitan token, reset password, dll.) |
| Ganti Password | Mengubah kata sandi akun sendiri |

### 3.2 Guru (Dashboard Web)

| Fitur | Keterangan |
|-------|-----------|
| Kelola Kelas | Membuat, mengubah, dan menghapus kelas yang belum memiliki data |
| Kelola Mata Pelajaran | Menambah mapel beserta gambar mapel |
| Kelola Kuis | Membuat kuis dengan judul, mapel, durasi, KKM, banner, dan kelas sasaran |
| Bank Soal | Soal pilihan ganda **A–D** dengan kunci jawaban, **poin per soal (1–100)**, gambar soal/pilihan, dan **pembahasan** |
| Impor Soal CSV | Impor banyak soal sekaligus, dengan template dan validasi per baris |
| Pengaturan Ujian | Kode akses (tanpa kode / dibuat otomatis / ditentukan sendiri), **batas toleransi pelanggaran** (bawaan 3, dapat diubah), pengacakan soal dan pilihan jawaban, serta **jadwal mulai–selesai per kelas** |
| Publikasi | Menerbitkan dan menutup kuis |
| Hasil & Pantau | Status pengerjaan dan jumlah pelanggaran siswa yang diperbarui otomatis setiap 10 detik, peringatan suara saat ada siswa terkunci, dan tombol **buka kunci** |
| Ekspor Rekap | Ekspor nilai ke **CSV**, **XLSX**, dan **PDF** |

### 3.3 Siswa (Aplikasi Mobile, melalui REST API)

| Fitur | Keterangan |
|-------|-----------|
| Onboarding & Registrasi | Mengisi biodata bertahap (nama, NIS, jurusan, tingkat, kelas), lalu membuat akun dengan email dan kata sandi |
| Login & Lupa Password | Login dengan token Sanctum; reset kata sandi dengan OTP 6 digit |
| Profil | Melihat dan memperbarui profil, foto, dan kata sandi |
| Daftar Kuis & Mapel | Kuis yang tersedia sesuai kelas siswa dan jadwalnya |
| Kode Akses | Mencari dan membuka kuis dengan kode akses dari guru |
| Mengerjakan Kuis | Mode terkunci, timer dari server, jawaban tersimpan per soal |
| Hasil & Pembahasan | Nilai langsung setelah submit; pembahasan terbuka setelah jadwal ujian kelasnya berakhir |
| Riwayat | Daftar kuis yang pernah dikerjakan beserta nilainya |
| Unlock Token | Memasukkan token dari admin untuk membuka akun yang terkunci |

---

## 4. Mekanisme Anti-Kecurangan

### 4.1 Jenis Pelanggaran yang Dicatat

| Kode | Keterangan |
|------|-----------|
| `keluar_aplikasi` | Siswa keluar dari aplikasi |
| `pindah_aplikasi` | Siswa berpindah ke aplikasi lain |
| `split_screen` | Membuka mode layar terbagi |
| `screenshot` | Mencoba mengambil tangkapan layar |
| `rekam_layar` | Mencoba merekam layar |
| `notifikasi` | Membuka panel notifikasi |
| `overlay` | Terdeteksi aplikasi yang tampil di atas layar ujian |
| `lainnya` | Pelanggaran lain |

### 4.2 Alur Pelanggaran hingga Pemulihan Akun

```mermaid
flowchart TD
    A[Siswa mengerjakan kuis<br/>dalam mode terkunci] --> B{Aplikasi mendeteksi<br/>pelanggaran?}
    B -- Tidak --> A
    B -- Ya --> C[POST /api/siswa/attempts/id/violations]
    C --> D[Server mencatat pelanggaran<br/>dalam transaksi + row lock]
    D --> E{Jumlah pelanggaran<br/>mencapai batas toleransi?}
    E -- Belum --> F[Peringatan ke siswa,<br/>ujian dilanjutkan]
    F --> A
    E -- Ya --> G[Akun siswa BANNED<br/>request ujian ditolak 423 Locked]
    G --> H[Guru melihat di Hasil & Pantau<br/>+ bunyi peringatan]
    H --> I{Cara membuka kunci}
    I -- Guru --> J[Buka kunci dari<br/>halaman Hasil & Pantau]
    I -- Admin --> K[Unlock langsung di<br/>halaman Siswa Banned]
    I -- Admin --> L[Buat Token unlock<br/>6 karakter, berlaku 30 menit]
    L --> M[Siswa memasukkan token<br/>POST /api/unlock-token/redeem]
    J --> N[Akun aktif kembali,<br/>hitungan pelanggaran ujian<br/>yang berjalan mulai dari nol]
    K --> N
    M --> N
```

### 4.3 Aturan Penting

- **Batas toleransi** ditentukan guru per kuis (nilai bawaan **3**). Akun terkunci saat jumlah pelanggaran **mencapai** batas tersebut.
- Laporan pelanggaran dengan jenis dan keterangan yang sama dalam jeda **2 detik** dianggap kiriman ganda dan tidak dihitung dua kali.
- Selama akun terkunci, middleware `TolakSiswaTerkunci` menolak permintaan mulai, menjawab, dan mengumpulkan kuis dengan status **HTTP 423**.
- Setelah dibuka kuncinya, hitungan pelanggaran pada ujian yang sedang berjalan dimulai lagi dari nol; riwayat pelanggaran tetap tersimpan.
- Penerbitan token baru otomatis membatalkan token lama siswa yang sama. Setiap unlock dan penerbitan token dicatat di **Audit Log**.

---

## 5. Arsitektur Sistem

```mermaid
flowchart LR
    subgraph Klien
        M[Aplikasi Mobile Siswa<br/>Flutter]
        WA[Browser Admin]
        WG[Browser Guru]
    end

    subgraph Backend [Backend Laravel 13]
        API[REST API<br/>routes/api.php<br/>Sanctum Token]
        WEB[Dashboard Web<br/>routes/web.php<br/>Session + Blade]
        SV[Services<br/>CSV Parser, Impor Siswa,<br/>Rekap Kuis, XLSX]
        MD[Middleware & Policy<br/>Role, Kode Akses,<br/>Tolak Siswa Terkunci]
    end

    DB[(PostgreSQL)]
    ST[(Storage publik<br/>gambar soal, banner, foto)]

    M -- HTTPS JSON --> API
    WA --> WEB
    WG --> WEB
    API --> MD --> SV
    WEB --> MD
    SV --> DB
    API --> DB
    WEB --> DB
    API --> ST
    WEB --> ST
```

- Aplikasi mobile berkomunikasi dengan backend melalui **REST API JSON** dengan autentikasi **Bearer Token (Laravel Sanctum)**.
- Admin dan guru memakai **dashboard web** berbasis Blade dengan autentikasi sesi.
- Seluruh logika penilaian, timer, dan penguncian akun dijalankan di **server**, sehingga tidak dapat dimanipulasi dari sisi klien.

---

## 6. Teknologi yang Digunakan

| Komponen | Teknologi |
|----------|-----------|
| Bahasa | PHP (backend), Blade/HTML, CSS, JavaScript (dashboard), Dart (mobile) |
| Framework Backend | Laravel 13 |
| Autentikasi API | Laravel Sanctum |
| Basis Data | PostgreSQL |
| Aplikasi Mobile | Flutter |
| Pengujian | PHPUnit (Feature Test) |
| Dokumentasi API | Postman Collection |
| Pengembangan | Git & GitHub, Postman, Android Studio |

---

## 7. Struktur Basis Data

### 7.1 Daftar Tabel

| Tabel | Fungsi |
|-------|--------|
| `users` | Akun semua peran (`admin`, `guru`, `siswa`), status akun, status terkunci, dan jumlah pelanggaran |
| `siswa` | Biodata siswa (nama, NIS, kelas) yang terhubung ke akun |
| `jurusan` | Data jurusan |
| `tingkat_kelas` | Tingkat kelas (X, XI, XII) |
| `kelas` | Rombongan kelas (jurusan + tingkat + nomor) |
| `subjects` | Mata pelajaran beserta gambar |
| `quizzes` | Kuis: durasi, KKM, banner, kode akses, batas pelanggaran, pengacakan, status |
| `quiz_kelas` | Relasi kuis–kelas beserta jadwal mulai dan selesai per kelas |
| `questions` | Soal: teks, gambar, poin, pembahasan |
| `question_options` | Pilihan jawaban A–D dan penanda kunci |
| `quiz_attempts` | Sesi pengerjaan siswa: waktu mulai/selesai, skor, status |
| `quiz_attempt_answers` | Jawaban siswa per soal |
| `quiz_violations` | Catatan pelanggaran per sesi (jenis dan keterangan) |
| `unlock_tokens` | Token pembuka akun terkunci beserta masa berlaku |
| `password_reset_otps` | Kode OTP reset kata sandi |
| `audit_logs` | Catatan aktivitas penting pengguna |

Tabel bawaan Laravel (`sessions`, `cache`, `jobs`, `personal_access_tokens`, dll.) tidak dicantumkan.

### 7.2 Relasi Utama

```mermaid
erDiagram
    USERS ||--o| SISWA : memiliki
    USERS ||--o{ QUIZZES : membuat
    JURUSAN ||--o{ KELAS : memiliki
    TINGKAT_KELAS ||--o{ KELAS : memiliki
    KELAS ||--o{ SISWA : berisi
    SUBJECTS ||--o{ QUIZZES : mengelompokkan
    QUIZZES ||--o{ QUIZ_KELAS : dijadwalkan
    KELAS ||--o{ QUIZ_KELAS : menerima
    QUIZZES ||--o{ QUESTIONS : berisi
    QUESTIONS ||--o{ QUESTION_OPTIONS : memiliki
    QUIZZES ||--o{ QUIZ_ATTEMPTS : dikerjakan
    USERS ||--o{ QUIZ_ATTEMPTS : mengerjakan
    QUIZ_ATTEMPTS ||--o{ QUIZ_ATTEMPT_ANSWERS : menyimpan
    QUIZ_ATTEMPTS ||--o{ QUIZ_VIOLATIONS : mencatat
    USERS ||--o{ UNLOCK_TOKENS : menerima
    USERS ||--o{ AUDIT_LOGS : melakukan
```

---

## 8. Struktur Folder

```
Locking-Quiz/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/        # REST API untuk admin
│   │   │   ├── Api/          # REST API autentikasi, profil, kuis, soal, pengerjaan
│   │   │   ├── Guru/         # Dashboard web guru
│   │   │   ├── Panel/        # Dashboard web admin
│   │   │   └── Siswa/        # REST API siswa (kode akses, pelanggaran, riwayat, profil)
│   │   ├── Middleware/       # EnsureRole, CekKodeAkses, TolakSiswaTerkunci, dll.
│   │   └── Requests/         # Validasi input (FormRequest)
│   ├── Models/               # Model Eloquent
│   ├── Policies/             # Otorisasi kuis (QuizPolicy)
│   └── Services/             # QuestionCsvParser, ImporSiswa, RekapKuis, XlsxSederhana
├── database/
│   ├── migrations/           # Skema basis data
│   └── seeders/              # Data awal (akun demo, jurusan, kelas, mapel)
├── postman/                  # Koleksi Postman untuk menguji API
├── resources/views/          # Tampilan Blade (admin, guru, auth)
├── routes/
│   ├── api.php               # Rute REST API
│   └── web.php               # Rute dashboard web
├── tests/Feature/            # Pengujian otomatis
├── contoh-soal.csv           # Contoh berkas impor soal yang valid
└── soal-salah.csv            # Contoh berkas impor soal yang tidak valid (uji validasi)
```

---

## 9. Instalasi dan Menjalankan Proyek

### 9.1 Prasyarat

- PHP **8.3** atau lebih baru, dengan ekstensi `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`, `zip`, dan `gd`
- Composer 2
- PostgreSQL
- Node.js & npm (opsional, untuk aset *frontend*)
- Git

### 9.2 Langkah Instalasi

```bash
# 1. Clone repositori
git clone https://github.com/Rainn-commits/Locking-Quiz.git
cd Locking-Quiz

# 2. Instal dependensi PHP
composer install

# 3. Salin konfigurasi lingkungan, lalu buat application key
cp .env.example .env          # Windows CMD: copy .env.example .env
php artisan key:generate
```

### 9.3 Konfigurasi Basis Data

Buat basis data PostgreSQL bernama `locking-quiz`, lalu sesuaikan bagian berikut di file `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=locking-quiz
DB_USERNAME=postgres
DB_PASSWORD=isi_password_postgres_anda
```

### 9.4 Migrasi, Data Awal, dan Storage

```bash
php artisan migrate --seed    # membuat tabel dan mengisi data awal
php artisan storage:link      # agar gambar soal, banner, dan foto dapat diakses
```

Untuk mengulang basis data dari awal: `php artisan migrate:fresh --seed`.

### 9.5 Menjalankan Server

```bash
php artisan serve
```

| Alamat | Keterangan |
|--------|-----------|
| `http://localhost:8000/admin/login` | Dashboard Admin |
| `http://localhost:8000/guru/login` | Dashboard Guru |
| `http://localhost:8000/api/...` | REST API |

> OTP reset kata sandi memakai `MAIL_MAILER=log` secara bawaan, sehingga kode OTP ditulis ke `storage/logs/laravel.log`. Ganti konfigurasi `MAIL_*` jika ingin mengirim email sungguhan.

---

## 10. Akun Demo

Akun berikut dibuat otomatis oleh `php artisan migrate --seed` dan **hanya untuk pengembangan lokal**.

| Peran | Email | Kata Sandi |
|-------|-------|-----------|
| Admin | `admin@lockingquiz.test` | `admin23051010` |
| Guru | `guru@lockingquiz.test` | `guru23051010` |
| Siswa | `siswa@lockingquiz.test` | `siswa23051010` |

---

## 11. Menghubungkan Aplikasi Mobile

1. Jalankan backend dengan `php artisan serve` (port 8000).
2. Pada aplikasi Flutter, atur *base URL* API:

| Perangkat | Base URL |
|-----------|----------|
| Emulator Android | `http://10.0.2.2:8000/api` |
| HP fisik (satu jaringan Wi-Fi) | `http://<IP-laptop>:8000/api`, jalankan server dengan `php artisan serve --host=0.0.0.0` |

3. Login di aplikasi menggunakan akun siswa demo, lalu kerjakan kuis yang sudah dipublikasikan guru.

---

## 12. Dokumentasi REST API

Seluruh endpoint berawalan `/api`. Endpoint bertanda **Auth** wajib mengirim header:

```
Authorization: Bearer <token>
Accept: application/json
```

Koleksi lengkap tersedia di `postman/Locking-Quiz.postman_collection.json`. Impor berkas tersebut ke Postman untuk mencoba semua endpoint.

### 12.1 Autentikasi & Profil

| Metode | Endpoint | Auth | Keterangan |
|:------:|----------|:----:|-----------|
| POST | `/register` | – | Registrasi akun siswa (`biodata_id`, `email`, `password`) setelah biodata lengkap |
| POST | `/login` | – | Login, mengembalikan token Sanctum |
| POST | `/forgot-password` | – | Mengirim OTP reset kata sandi |
| POST | `/resend-otp` | – | Mengirim ulang OTP (jeda 60 detik) |
| POST | `/verify-otp` | – | Verifikasi OTP 6 digit |
| POST | `/reset-password` | – | Mengatur kata sandi baru |
| GET | `/me` | Ya | Data pengguna yang sedang login |
| POST | `/logout` | Ya | Mencabut token |
| GET / PUT | `/profile` | Ya | Melihat / memperbarui profil |
| PUT | `/profile/password` | Ya | Mengganti kata sandi |
| POST | `/profile/foto` | Ya | Mengunggah foto profil |

### 12.2 Biodata Siswa (Onboarding)

Diisi sebelum registrasi. `id` yang didapat dari `POST /biodata` dipakai sebagai `biodata_id` saat `POST /register`.

| Metode | Endpoint | Keterangan |
|:------:|----------|-----------|
| GET | `/jurusan`, `/tingkat-kelas` | Daftar jurusan dan tingkat kelas |
| POST | `/biodata` | Memulai pengisian biodata |
| GET | `/biodata/{id}` | Melihat biodata |
| PUT | `/biodata/{id}/nama`, `/nis`, `/jurusan`, `/tingkat`, `/kelas` | Mengisi biodata bertahap |
| GET | `/biodata/{id}/kelas` | Daftar kelas sesuai jurusan dan tingkat |
| POST | `/biodata/{id}/hubungkan` | Menghubungkan biodata ke akun yang sudah login (Auth) |

### 12.3 Siswa (Auth, peran `siswa`)

| Metode | Endpoint | Keterangan |
|:------:|----------|-----------|
| GET | `/siswa/quizzes` | Daftar kuis yang tersedia untuk kelas siswa |
| GET | `/siswa/mapel` | Daftar mata pelajaran |
| GET | `/siswa/quizzes/{quiz}` | Detail kuis |
| POST | `/siswa/kode-akses` | Mencari kuis berdasarkan kode akses |
| POST | `/siswa/quizzes/{quiz}/attempts` | Mulai mengerjakan (cek kode akses dan status terkunci) |
| GET | `/siswa/attempts/{attempt}` | Soal dan sisa waktu |
| POST | `/siswa/attempts/{attempt}/answers` | Menyimpan jawaban |
| POST | `/siswa/attempts/{attempt}/submit` | Mengumpulkan kuis |
| GET | `/siswa/attempts/{attempt}/result` | Nilai hasil pengerjaan |
| GET | `/siswa/attempts/{attempt}/review` | Pembahasan (setelah jadwal kelas berakhir) |
| POST | `/siswa/attempts/{attempt}/violations` | Melaporkan pelanggaran (`jenis`, `keterangan`) |
| GET | `/siswa/riwayat` | Riwayat kuis |
| GET / PUT | `/siswa/profil` | Profil siswa |
| PUT | `/siswa/profil/password` | Mengganti kata sandi |
| POST | `/unlock-token/redeem` | Membuka akun terkunci dengan token |

### 12.4 Guru (Auth, akses `manage-question`)

| Metode | Endpoint | Keterangan |
|:------:|----------|-----------|
| GET / POST / PUT / DELETE | `/subjects` | Kelola mata pelajaran |
| apiResource | `/quizzes` | CRUD kuis |
| apiResource | `/quizzes/{quiz}/questions` | CRUD soal |
| POST | `/quizzes/{quiz}/questions/import` | Impor soal CSV |
| POST | `/quizzes/{quiz}/publish` | Publikasi kuis |
| GET / PUT | `/quizzes/{quiz}/pengaturan-ujian` | Pengaturan ujian |

### 12.5 Admin (Auth)

| Metode | Endpoint | Peran | Keterangan |
|:------:|----------|-------|-----------|
| POST | `/admin/login` | – | Login admin/guru |
| POST | `/admin/logout` | admin, guru | Logout |
| GET | `/admin/siswa-banned` | admin, guru | Daftar siswa terkunci |
| POST | `/admin/siswa/{siswa}/unlock-token` | admin, guru | Menerbitkan token unlock |
| POST | `/admin/siswa/{siswa}/override` | admin, guru | Membuka kunci langsung |
| apiResource | `/admin/jurusan`, `/admin/kelas` | admin, guru | Kelola jurusan dan kelas |
| apiResource | `/admin/guru` | admin | Kelola akun guru |
| PATCH | `/admin/guru/{guru}/verify` | admin | Verifikasi akun guru |
| GET | `/admin/audit-logs` | admin | Audit log |
| PATCH | `/admin/users/{user}/reset-password` | admin | Reset kata sandi pengguna |
| GET / POST | `/admin/siswa/import/template`, `/admin/siswa/import` | admin | Template dan impor siswa |
| GET | `/admin/riwayat-kuis`, `/admin/riwayat-kuis/{quiz}` | admin | Riwayat kuis |

### 12.6 Kode Status Penting

| Kode | Arti |
|:----:|------|
| 200 / 201 | Berhasil |
| 401 | Belum login atau token tidak valid |
| 403 | Tidak memiliki hak akses |
| 404 | Data tidak ditemukan |
| 422 | Validasi gagal (pesan dalam Bahasa Indonesia) |
| 423 | Akun siswa sedang terkunci (BANNED) |
| 429 | Terlalu banyak permintaan (*rate limit*) |

---

## 13. Halaman Dashboard Web

### Admin — prefix `/admin`

| Halaman | URL |
|---------|-----|
| Login | `/admin/login` |
| Dashboard | `/admin` |
| Akun Guru | `/admin/guru` |
| Siswa | `/admin/siswa` |
| Impor Siswa | `/admin/impor-siswa` |
| Jurusan / Kelas | `/admin/jurusan`, `/admin/kelas` |
| Riwayat Kuis | `/admin/riwayat-kuis` |
| Siswa Banned | `/admin/siswa-banned` |
| Reset Password | `/admin/reset-password` |
| Audit Log | `/admin/audit-log` |
| Ganti Password | `/admin/akun/password` |

### Guru — prefix `/guru`

| Halaman | URL |
|---------|-----|
| Login | `/guru/login` |
| Dashboard / Kelas | `/guru` |
| Mata Pelajaran | `/guru/mapel` |
| Kuis Saya | `/guru/kuis` |
| Buat Kuis | `/guru/kuis/buat` |
| Edit Kuis & Soal | `/guru/kuis/{id}/edit` |
| Impor Soal | `/guru/kuis/{id}/impor` |
| Pengaturan Ujian | `/guru/kuis/{id}/pengaturan` |
| Hasil & Pantau | `/guru/kuis/{id}/hasil` |
| Ekspor Rekap | `/guru/kuis/{id}/hasil/ekspor/{csv\|xlsx\|pdf}` |
| Ganti Password | `/guru/akun/password` |

---

## 14. Format Impor CSV

### 14.1 Impor Soal (Guru)

Template dapat diunduh dari dashboard guru (`/guru/kuis/template-csv`). Baris pertama berisi judul kolom:

| Kolom | Wajib | Keterangan |
|-------|:-----:|-----------|
| `soal` | Ya | Teks pertanyaan |
| `a`, `b` | Ya | Pilihan jawaban A dan B |
| `c`, `d` | Tidak | Pilihan jawaban C dan D (minimal dua pilihan terisi; pilihan E tidak didukung) |
| `jawaban` | Ya | Huruf kunci jawaban (A–D), harus menunjuk pilihan yang terisi |
| `poin` | Tidak | Angka bulat 1–100 (bawaan 1) |
| `pembahasan` | Tidak | Penjelasan jawaban |

Contoh:

```csv
soal,a,b,c,d,jawaban,poin,pembahasan
"Berapa 2 + 2?",3,4,5,6,B,10,"2 + 2 = 4"
Ibu kota Indonesia?,Bandung,Jakarta,Surabaya,Medan,B,10,Jakarta adalah ibu kota Indonesia
```

Nama kolom alternatif juga dikenali, misalnya `pilihan_a`, `opsi_a`, `bobot`, dan `penjelasan`. Jika ada baris yang salah, impor dibatalkan dan sistem menampilkan pesan per nomor soal. Lihat `contoh-soal.csv` (valid) dan `soal-salah.csv` (contoh tidak valid).

### 14.2 Impor Siswa (Admin)

| Kolom | Wajib | Keterangan |
|-------|:-----:|-----------|
| `nama` | Ya | Nama lengkap siswa |
| `email` | Ya | Email untuk login |
| `nis` | Ya | Nomor induk siswa |
| `jurusan` | Ya | Kode/nama jurusan yang terdaftar |
| `tingkat` | Ya | Tingkat kelas (X, XI, XII atau 10, 11, 12) |
| `nomor_kelas` | Ya | Nomor rombongan kelas |
| `password` | Tidak | Kata sandi awal |

Template dapat diunduh dari halaman **Impor Siswa** di dashboard admin.

---

## 15. Pengujian

Pengujian otomatis menggunakan **PHPUnit** (Feature Test) dengan basis data pengujian.

```bash
php artisan test
```

Hasil terakhir: **127 tests passed (825 assertions)**.

| Kelompok Pengujian | Berkas |
|--------------------|--------|
| Autentikasi & akun | `AuthTest`, `BiodataAkunTest`, `GantiPasswordTest`, `SiswaModelTest` |
| Hak akses & panel | `GuruAccessTest`, `GuruPanelTest`, `GuruPanelOptionImageTest`, `AuditLabelTest` |
| Kuis & soal | `QuizManagementTest`, `QuestionManagementTest`, `GuruFiturKuisTest`, `PilihanAdTest`, `PoinSoalTest`, `ImporCsvFormatGuruTest` |
| Mapel & kelas | `SubjectManagementTest`, `MapelBaruTest`, `KuisKelasTest`, `JadwalPerKelasTest` |
| Pengerjaan siswa | `SiswaQuizTest`, `SiswaMapelTest`, `QuizAttemptTest` |
| Pelanggaran & buka kunci | `MapelDanBukaKunciTest` |
| Utilitas | `TanggalIndonesiaTest` |

Selain pengujian otomatis, sistem juga diuji secara *black-box* melalui aplikasi mobile pada emulator Android dan dashboard web. Rincian skenarionya tercantum dalam laporan akhir.

---

## 16. Keamanan

| Aspek | Penerapan |
|-------|-----------|
| Autentikasi | Laravel Sanctum (API) dan sesi (web); kata sandi di-*hash* dengan bcrypt |
| Otorisasi | Middleware peran (`EnsureRole`, `EnsureAdminWeb`, `EnsureGuruWeb`) dan `QuizPolicy` agar guru hanya mengelola kuisnya sendiri |
| Kerahasiaan kunci | Kunci jawaban tidak dikirim ke aplikasi siswa; nilai dihitung di server |
| Rate limiting | Login, OTP, kode akses, mulai kuis, laporan pelanggaran, dan redeem token dibatasi per menit |
| Validasi | FormRequest dengan pesan berbahasa Indonesia |
| Akun terkunci | Middleware `TolakSiswaTerkunci` (HTTP 423); token unlock sekali pakai dengan masa berlaku 30 menit |
| Integritas data | Pencatatan pelanggaran memakai transaksi dan *row lock* untuk mencegah hitungan ganda |
| Jejak audit | Aktivitas penting tercatat di `audit_logs` beserta alamat IP |
| Riwayat browser | `PreventBackHistory` mencegah halaman dashboard dibuka kembali setelah logout |

---

## 17. Dokumen Proyek

| Dokumen | Keterangan |
|---------|-----------|
| [`Perancangan_Locking_Quiz.docx`](https://github.com/user-attachments/files/34509965/Perancangan_Locking_Quiz.docx) | Dokumen perancangan (UTS Pemrograman Bergerak) |
| [`Pemrograman Bergerak Majalah Proyek.pdf`](Pemrograman%20Bergerak%20Majalah%20Proyek.pdf) | Majalah proyek (UTS Pemrograman Bergerak) |
| [`postman/Locking-Quiz.postman_collection.json`](postman/Locking-Quiz.postman_collection.json) | Koleksi Postman REST API |

---

<div align="center">

Dibuat untuk keperluan akademik — Mata Kuliah: Pemrograman Bergerak dan Proyek Perangkat Lunak, Teknik Informatika, Universitas PGRI Madiun, 2026.

</div>
