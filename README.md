# InkluSkill Backend

API untuk Sistem Informasi InkluSkill. Dibangun dengan Laravel 12 (HMVC, nwidart/laravel-modules) dan Laravel Sanctum. Frontend ada di repo `PABW-TUBES-FE`.

## Modul

| Modul | Pemilik | Branch | UC |
| --- | --- | --- | --- |
| Core (skema, model, seeder) | Ketua | `chore/fase-0` | Semua |
| Akun | Sarah | `feat/akun` | UC-01, UC-02, UC-03 |
| ProfilAsesmen | Sarah | `feat/profil-asesmen` | UC-04, UC-05 |
| Administrasi | Hafid | `feat/administrasi` | UC-10 |
| Persetujuan | Hafid | `feat/persetujuan` | UC-07 |
| Pelaporan | Hafid | `feat/pelaporan` | UC-11, UC-12, UC-20 |
| Pelatihan | Fariza | `feat/pelatihan` | UC-13, UC-14 |
| PortofolioValidasi | Fariza | `feat/portofolio-validasi` | UC-06, UC-08, UC-09 |
| Karier | Dryhus | `feat/karier` | UC-15, UC-16, UC-17, UC-18 |
| Penyaluran | Dryhus | `feat/penyaluran` | UC-19 |

Kode tiap modul ada di `Modules/<Nama>`. Model bersama ada di `Modules/Core/app/Models`.

## Setup lokal

Butuh PHP 8.2+, Composer 2, dan MySQL (XAMPP).

1. Nyalakan MySQL dan buat database `inkluskill`.
2. Instal dan siapkan `.env`:
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   ```
3. Pastikan `.env` mengarah ke MySQL lokal, bukan Supabase:
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inkluskill
   DB_USERNAME=root
   DB_PASSWORD=
   FRONTEND_URL=http://localhost:5173
   ```
4. Buat tabel, isi data contoh, dan jalankan server:
   ```
   php artisan migrate:fresh --seed
   php artisan serve
   ```

## Akun seeder

Semua akun memakai kata sandi `password`.

| Role | Email | Status |
| --- | --- | --- |
| dinas | dinas@inkluskill.id | aktif |
| guru | guru@inkluskill.id | aktif (SLB Negeri 1 Bandung) |
| guru | guru2@inkluskill.id | aktif (SLB Widya Bhakti) |
| guru | guru3@inkluskill.id | terdaftar |
| orang_tua | ortu@inkluskill.id | aktif |
| orang_tua | ortu2@inkluskill.id | aktif |
| orang_tua | ortu3@inkluskill.id | terdaftar |

Login: `POST /api/auth/login` dengan `email`, `password`, dan `role` (`guru`, `orang_tua`, atau `dinas`). Token dikirim sebagai `Authorization: Bearer <token>`.

## Alur kerja Git

- Ngoding di branch modul sendiri, jangan di `dev` atau `main`.
- Sebelum ngoding: `git fetch origin` lalu `git merge origin/dev`.
- PR selalu ke `dev`. Ketua yang me-merge dan merilis `dev` ke `main`.
- Merge ke `main` otomatis ter-deploy ke Vercel.
- Pesan commit: `tipe(scope): deskripsi`, contoh `feat(karier): tambah endpoint terbitkan lowongan`.
- Perubahan skema dibuat dengan file migration baru, jangan mengedit migration lama.
- Jangan pernah commit `.env`.
