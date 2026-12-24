# TUMBUH UMKM

Sistem informasi pendataan, pemetaan kebutuhan, dan rekomendasi program bantuan UMKM desa.

Studi kasus: Sentra UMKM Kampung Rejoso, Desa Junrejo, Kota Batu.

Aplikasi ini dipakai tiga peran:

- **Pemilik UMKM** mendaftar, melengkapi profil dan produk, mengisi kuesioner kendala, lalu melihat rekomendasi program bantuan.
- **Petugas desa** memverifikasi data usaha, mengelola master data, mencatat tindak lanjut, dan memantau rekomendasi.
- **Kepala desa** melihat dasbor, menyetujui tindak lanjut, dan mengelola akun petugas.

Repositori: [https://github.com/daffaputra09/pbl-tumbuh-umkm](https://github.com/daffaputra09/pbl-tumbuh-umkm)

## Tim

| Nama | NIM | Peran |
| --- | --- | --- |
| Daffa Putra Prasetya | 244107060088 | Ketua tim |
| Radith Ferdian Hibawan | 244107060091 | Frontend dan UI/UX |
| Nazwa Azahra Audina | 244107060146 | Quality assurance dan pengembang |
| Hernanda Rizka Utami | 244107060075 | Basis data dan backend |

Kelas SIB-3C, Program Studi D4 Sistem Informasi Bisnis, Politeknik Negeri Malang.

## Fitur utama

- Registrasi dan login pemilik UMKM, termasuk login Google
- Profil usaha, produk, dan verifikasi oleh petugas
- Kuesioner kendala pada lima kategori: modal, pemasaran, legalitas, produksi, dan digitalisasi
- Penghitungan skor dan rekomendasi program bantuan
- Pengajuan minat program, tindak lanjut, persetujuan kepala desa, dan catatan pembinaan
- Dasbor, pengelompokan UMKM, serta laporan PDF dan Excel

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- SQLite untuk pengembangan lokal, PostgreSQL juga didukung
- Vite, Tailwind CSS, dan React untuk beberapa halaman antarmuka
- PHPUnit dan Playwright untuk pengujian

## Menjalankan secara lokal

Siapkan PHP, Composer, Node.js, dan npm.

```bash
git clone https://github.com/daffaputra09/pbl-tumbuh-umkm.git
cd pbl-tumbuh-umkm
composer install
cp .env.example .env
php artisan key:generate
```

`.env.example` memakai SQLite. Buat berkas basis datanya jika belum ada:

```bash
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

Buka [http://localhost:8000](http://localhost:8000).

Untuk mode pengembangan dengan Vite:

```bash
composer run dev
```

Jangan commit berkas `.env`. Berkas itu berisi kata sandi dan kunci API. Yang masuk repositori hanya `.env.example`.

Login Google, pengiriman email, dan unggah foto produk ke Supabase hanya berjalan jika kunci terkait diisi di `.env`. Tanpa kunci itu, alur utama tetap bisa dicoba dengan login email dan kata sandi.

## Akun demo lokal

Setelah `php artisan migrate --seed`, akun petugas dan kepala desa tersedia:

| Peran | Email | Kata sandi |
| --- | --- | --- |
| Petugas desa | `petugas@tumbuh.test` | `password` |
| Kepala desa | `kepala.desa@tumbuh.test` | `password` |

Pemilik UMKM dibuat lewat halaman daftar di `/register`. Setelah profil usaha disimpan, petugas perlu memverifikasi usaha itu sebelum kuesioner dan rekomendasi terbuka.

Akun di atas hanya untuk data lokal hasil seeder. Jangan memakai kata sandi ini di lingkungan produksi.

## Pengujian

```bash
php artisan test --compact
npm run test:e2e
```

PHPUnit memakai SQLite di memori, jadi tidak mengubah basis data lokal.


