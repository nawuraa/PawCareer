<div align="center">

<img src="public/images/logo-paw.jpg" alt="Logo PawCareer" width="110" />

# PawCareer

**Portal rekrutmen resmi Klinik Hewan Sahabat Satwa.**  
*Rawat mereka, tumbuh bersama kami.*

[![Laravel](https://img.shields.io/badge/Laravel-12.x-06614B?style=flat-square&logo=laravel&logoColor=FAF6EE)](https://laravel.com)
[![PHP](https://img.shields.io/badge/PHP-8.2%2B-0F2D23?style=flat-square&logo=php&logoColor=FAF6EE)](https://www.php.net)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-4.x-06614B?style=flat-square&logo=tailwindcss&logoColor=FAF6EE)](https://tailwindcss.com)
[![Laravel Sanctum](https://img.shields.io/badge/Sanctum-4.x-0F2D23?style=flat-square)](https://laravel.com/docs/sanctum)
[![PHPUnit](https://img.shields.io/badge/PHPUnit-11.5-F09A53?style=flat-square&logo=php&logoColor=401F0A)](https://phpunit.de)

[Alur Rekrutmen](#alur-rekrutmen) · [Peran dan Fitur](#peran-dan-fitur) · [Teknologi](#teknologi) · [Instalasi Lokal](#instalasi-lokal) · [REST API](#rest-api) · [Pengujian](#pengujian)

</div>

---

## Tentang PawCareer

PawCareer adalah aplikasi web berbasis Laravel 12 yang mengelola seluruh proses rekrutmen di **Klinik Hewan Sahabat Satwa** dalam satu portal. Manajer Divisi mengajukan kebutuhan staf, HRD meninjau pengajuan dan menerbitkan lowongan, pelamar mengirim lamaran beserta CV, lalu HRD menjalankan seleksi berkas, penjadwalan dan evaluasi wawancara, hingga keputusan akhir penerimaan.

Setiap perpindahan status dicatat dalam riwayat audit (`StatusHistory`) dan mengirim notifikasi otomatis kepada pihak terkait. Aplikasi ini dilengkapi pembagian hak akses berbasis peran (*role middleware* dan *Laravel Policies*) serta autentikasi REST API menggunakan Laravel Sanctum.

---

## Alur Rekrutmen

```mermaid
flowchart LR
    A["Manajer Divisi<br/>Buat Requisition"] --> B{"Review HRD"}
    B -->|Ditolak| C["Requisition Ditolak<br/>+ Catatan Review"]
    B -->|Disetujui| D["Lowongan Dibuka<br/>(Job Posting)"]
    D --> E["Pelamar<br/>Kirim Lamaran + CV"]
    E --> F{"Seleksi Berkas<br/>(HRD)"}
    F -->|Tidak Lolos| G["Ditolak Berkas"]
    F -->|Lolos| H["Jadwal & Evaluasi<br/>Wawancara (0-100)"]
    H --> I{"Keputusan Akhir<br/>(HRD)"}
    I -->|Diterima| J["Karyawan Baru<br/>+ Tanggal Mulai"]
    I -->|Ditolak| K["Lamaran Ditolak"]
```

---

## Peran dan Fitur

PawCareer membagi akses ke dalam empat peran dengan satu halaman login bersama. Setelah masuk, pengguna diarahkan otomatis ke portal sesuai perannya.

### Pelamar (`applicant`)
- Menjelajahi daftar lowongan aktif di halaman publik maupun portal pelamar, lengkap dengan rekomendasi lowongan yang belum dilamar.
- Mengelola profil pelamar (nomor telepon dan riwayat pendidikan menjadi syarat wajib sebelum melamar) serta mengganti kata sandi.
- Mengirim lamaran dengan unggahan berkas CV (`PDF`, `DOC`, atau `DOCX`, maksimal 5 MB), disertai batas maksimal 3 lamaran aktif secara bersamaan dan pencegahan lamaran ganda pada lowongan yang sama.
- Memantau status lamaran di setiap tahap, melihat jadwal wawancara terdekat, dan membaca notifikasi pembaruan status.
- Mengatur ulang kata sandi secara mandiri lewat verifikasi nomor telepon profil (jika nomor telepon belum diisi, permintaan diteruskan ke Super Admin).

### Manajer Divisi (`division_manager`)
- Memantau ringkasan pengajuan staf, lowongan aktif, dan daftar karyawan baru khusus di divisinya.
- Mengelola daftar posisi yang berada di bawah divisinya.
- Membuat, mengubah, menghapus lunak (*soft delete*), dan memulihkan (*restore*) pengajuan kebutuhan staf (*requisition*) dari halaman tempat sampah.
- Menerima notifikasi ketika HRD menyetujui atau menolak pengajuan, serta saat kandidat diterima sebagai karyawan baru untuk divisinya.

### HRD (`hrd`)
- Melihat dashboard operasional berisi pengajuan menunggu tinjauan, lamaran menunggu seleksi berkas, jadwal wawancara, kandidat siap diputuskan, dan funnel status lamaran.
- Mengelola master data divisi, memantau posisi, dan mengelola akun pengguna (tambah, ubah, reset kata sandi, ubah status aktif/nonaktif).
- Meninjau pengajuan kebutuhan staf dari Manajer Divisi: menyetujui sekaligus menerbitkan lowongan kerja dengan batas waktu, atau menolak dengan catatan.
- Mengelola daftar lowongan kerja, meninjau lamaran masuk, mengunduh berkas CV pelamar, dan mencatat hasil seleksi berkas beserta alasannya.
- Menjadwalkan wawancara dan mencatat skor evaluasi (`0` sampai `100`), dilengkapi filter berdasarkan lowongan dan filter kandidat dengan skor wawancara `>= 78`.
- Menetapkan keputusan akhir (`accepted` dengan tanggal mulai kerja atau `rejected` dengan catatan) setelah seluruh wawancara terjadwal selesai dievaluasi.
- Mengakses daftar karyawan baru diterima, riwayat perubahan status, tempat sampah (*trash*) untuk data terhapus lunak, serta halaman laporan rekrutmen dengan ekspor CSV.

### Super Admin (`super_admin`)
- Memantau ringkasan total pengguna, akun internal, akun nonaktif, total log audit, dan antrean permintaan reset kata sandi.
- Mengelola seluruh akun pengguna lintas peran, termasuk aktivasi/penonaktifan akun dan reset kata sandi langsung.
- Meninjau permintaan lupa kata sandi untuk akun internal: menyetujui dengan kata sandi sementara (sekaligus memutus sesi login lama akun tersebut) atau menolak dengan catatan.
- Memantau log audit perubahan status di seluruh sistem.

---

## Teknologi

| Lapisan | Teknologi | Catatan |
|---|---|---|
| Backend | PHP 8.2+, Laravel 12 | Routing web & API, Eloquent ORM, Policies, Middleware RBAC |
| Autentikasi | Session Auth & Laravel Sanctum 4 | Login web multi-peran dan token Bearer untuk REST API v1 |
| Frontend | Blade, Tailwind CSS 4, Vite 6, Axios | Menggunakan `@tailwindcss/vite`; panduan visual terdokumentasi di [`design.md`](design.md) |
| Database | SQLite, MySQL/MariaDB, PostgreSQL | Default lokal SQLite, mendukung koneksi MySQL/MariaDB dan PostgreSQL |
| Penyimpanan Berkas | Local Disk (`storage/app/private`) | Berkas CV pelamar disimpan secara privat dan hanya dapat diunduh lewat otorisasi Policy |
| Pengujian & Kualitas | PHPUnit 11.5, Laravel Pint 1.13, Laravel Pail | Suite feature & unit test pada direktori `tests/` |

Identitas visual PawCareer mengacu pada [`design.md`](design.md) dengan palet warna klinik hangat (`#0F2D23` forest, `#06614B` brand teal, `#FAF6EE` cream, `#F09A53` apricot) serta tipografi **Bricolage Grotesque** untuk judul dan **Figtree** untuk teks isi.

---

## Struktur Direktori

```text
PawCareer/
├── app/
│   ├── Http/
│   │   ├── Controllers/          # Controller web per peran & domain + Api/V1/AuthController
│   │   └── Middleware/           # EnsureUserHasRole, PreventBackHistory
│   ├── Models/                   # User, Division, Position, Requisition, JobPosting, Application, Interview, HiringDecision, StatusHistory, dll.
│   ├── Policies/                 # Otorisasi akses per model dan peran
│   └── Providers/                # Registrasi Policy dan service aplikasi
├── database/
│   ├── migrations/               # Skema tabel lengkap termasuk soft deletes & password reset requests
│   └── seeders/                  # Seeder divisi, posisi, Super Admin, HRD, dan Manajer awal
├── public/
│   └── images/                   # Aset gambar logo dan latar PawCareer
├── resources/views/              # Tampilan Blade (welcome, auth, applicant, manager, hrd, super_admin)
├── routes/
│   ├── web.php                   # Rute publik, auth, dan portal tiap peran
│   └── api.php                   # Endpoint REST API v1 (Sanctum)
├── tests/                        # Pengujian otomatis Feature dan Unit (PHPUnit)
└── design.md                     # Dokumentasi token visual dan arah desain antarmuka
```

---

## Instalasi Lokal

### Prasyarat
- PHP `>= 8.2` beserta ekstensi umum Laravel (`pdo_sqlite` / `pdo_mysql` / `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`)
- Composer
- Node.js dan npm

### Langkah Menjalankan

1. **Kloning repositori dan masuk ke direktori proyek**

   ```bash
   git clone https://github.com/nawuraa/PawCareer.git
   cd PawCareer
   ```

2. **Pasang dependensi PHP dan frontend**

   ```bash
   composer install
   npm install
   ```

3. **Salin berkas lingkungan dan buat application key**

   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

   Pada Windows PowerShell, gunakan `Copy-Item .env.example .env`.

4. **Siapkan database dan kredensial awal di `.env`**

   Secara default `.env.example` menggunakan SQLite (`DB_CONNECTION=sqlite`). Pastikan berkas `database/database.sqlite` tersedia, atau arahkan `DB_CONNECTION` ke MySQL/PostgreSQL sesuai lingkungan lokal Anda.

   Atur juga kredensial akun awal yang dibaca seeder:

   ```env
   INITIAL_SUPER_ADMIN_EMAIL=superadmin@pawcareer.local
   INITIAL_SUPER_ADMIN_PASSWORD=SuperAdmin!123
   INITIAL_HRD_EMAIL=hrd@pawcareer.local
   INITIAL_HRD_PASSWORD=ChangeThisPassword123!
   INITIAL_MANAGER_EMAIL=manager@pawcareer.local
   INITIAL_MANAGER_PASSWORD=ChangeThisPassword123!
   ```

5. **Jalankan migrasi dan seeder**

   ```bash
   php artisan migrate --seed
   ```

6. **Jalankan server pengembangan**

   Gunakan skrip terpadu Composer (menjalankan `artisan serve`, queue listener, Pail log, dan Vite secara paralel):

   ```bash
   composer run dev
   ```

   Atau jalankan secara terpisah pada dua terminal:

   ```bash
   php artisan serve
   npm run dev
   ```

   Buka aplikasi melalui `http://127.0.0.1:8000`.

### Data Awal Seeder

Menjalankan `php artisan db:seed` mengisi data dasar berikut:

- **6 Divisi Klinik** (`DivisionSeeder`): `Veterinary Medicine`, `Nursing & Patient Care`, `Surgery & ICU`, `Administration`, `Grooming & Kennel`, dan `Operations`.
- **12 Posisi** (`PositionSeeder`): 2 posisi awal pada masing-masing divisi.
- **Akun Bawaan**:

| Peran | Seeder | Email Default | Password Default | Keterangan |
|---|---|---|---|---|
| Super Admin | `InitialSuperAdminSeeder` | `superadmin@pawcareer.local` | `SuperAdmin!123` | Bisa diubah lewat `INITIAL_SUPER_ADMIN_EMAIL` & `INITIAL_SUPER_ADMIN_PASSWORD` |
| HRD | `InitialHrdSeeder` | `hrd@pawcareer.local` | `ChangeThisPassword123!` | Wajib diset di `.env` (`INITIAL_HRD_EMAIL` & `INITIAL_HRD_PASSWORD`) |
| Manajer Divisi | `InitialManagerSeeder` | `manager@pawcareer.local` | `ChangeThisPassword123!` | Terhubung ke divisi `Nursing & Patient Care` |

Untuk peran **Pelamar**, akun dapat dibuat langsung melalui halaman `/register`.

---

## REST API

Endpoint autentikasi API v1 tersedia di `routes/api.php` menggunakan **Laravel Sanctum** (Bearer Token).

| Method | Endpoint | Autentikasi | Keterangan |
|---|---|---|---|
| `POST` | `/api/v1/register` | Publik | Mendaftarkan akun pelamar baru (`name`, `email`, `password`, `password_confirmation`) dan mengembalikan token |
| `POST` | `/api/v1/login` | Publik | Masuk dengan `email` dan `password` (dibatasi 5 percobaan per 300 detik per email + IP, menolak akun nonaktif) |
| `GET` | `/api/v1/me` | `Bearer Token` | Mengembalikan data pengguna yang sedang login |
| `POST` | `/api/v1/logout` | `Bearer Token` | Mencabut seluruh token aktif milik pengguna |

---

## Pengujian

Suite pengujian PHPUnit mencakup 16 berkas pengujian: 15 berkas pada `tests/Feature` dan 1 berkas pada `tests/Unit` (autentikasi web dan API, registrasi pelamar, middleware role, policy akses, master data, alur requisition, pengiriman lamaran, seleksi berkas, penjadwalan & evaluasi wawancara, keputusan akhir, manajemen user HRD, seeder, serta skenario rekrutmen end-to-end).

Jalankan seluruh pengujian:

```bash
php artisan test
```

Format gaya kode PHP sesuai standar Laravel Pint:

```bash
./vendor/bin/pint
```

---

## Lisensi

Proyek ini dirilis di bawah [MIT License](https://opensource.org/licenses/MIT).
