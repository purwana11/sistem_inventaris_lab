# SIMLAB — Sistem Informasi Manajemen Laboratorium Komputer

Aplikasi web manajemen laboratorium komputer berbasis **PHP 8.1+ native** (arsitektur MVC sederhana tanpa framework) dan **MySQL/MariaDB** (PDO prepared statements, InnoDB, `utf8mb4`).

Seluruh data perangkat, software, dan kondisi dicatat manual oleh laboran/admin (tanpa agen monitoring PC).

---

## Fitur Utama (11 Modul)

1. **Dashboard**: Ringkasan jumlah perangkat (total, baik, rusak, diperbaiki), laporan belum selesai, jadwal pemeliharaan terdekat, grafik kondisi per ruangan (Chart.js), dan daftar peringatan aktif (garansi habis ≤ 30 hari, stok sparepart di bawah minimum, jadwal pemeliharaan lewat tanggal, laporan prioritas tinggi/kritis).
2. **Manajemen Inventaris**: CRUD aset dengan pencarian, filter (ruangan, kategori, kondisi), pagination, ekspor Excel, dan **Denah Lab** interaktif berwarna sesuai kondisi perangkat.
3. **QR Code Perangkat**: QR unik berisi hanya URL publik (`/aset/detail?kode=...`), cetak satuan dan massal per ruangan, halaman detail publik tanpa data sensitif, tombol **Laporkan Kerusakan**, serta scanner kamera (`html5-qrcode`) untuk pengguna yang login.
4. **Pelaporan Kerusakan**: Form pelaporan manual & QR publik (rate limit per IP, captcha hitungan sederhana, honeypot), upload foto dengan validasi MIME, kode tiket acak (`TKT-...`), dan pelacakan publik di `/lacak?kode=...`.
5. **Pemeliharaan & Perbaikan**: Jadwal pemeriksaan berkala, catatan tindakan yang terhubung ke tiket kerusakan, penanda perangkat sering rusak (≥ 3x dalam 6 bulan terakhir), serta pemotongan/pengembalian stok sparepart secara transaksional (`SELECT ... FOR UPDATE`).
6. **Manajemen Perangkat Lunak**: Daftar software & lisensi, kebutuhan software per mata kuliah, checklist per PC/laptop, aksi massal per ruangan, dan daftar PC yang belum memenuhi kebutuhan praktikum (`LEFT JOIN`).
7. **Manajemen Pengguna & Ruangan**: 5 peran (`admin`, `laboran`, `dosen`, `kepala_lab`, `pelapor`), pengecekan hak akses di server (`Auth::require()`), manajemen ruangan, dan log aktivitas penting.
8. **Laporan PDF & Excel**: 7 jenis laporan (inventaris, kerusakan per periode, pemeliharaan, kondisi per ruangan, rekap software wajib, pemakaian sparepart, dan garansi/lisensi akan habis) dengan filter periode/ruangan, cetak PDF (`dompdf/dompdf`), dan ekspor Excel (`phpoffice/phpspreadsheet`).
9. **Stok Sparepart**: CRUD komponen, riwayat masuk/keluar/penyesuaian transaksional, serta peringatan stok di bawah batas minimum.
10. **Booking Lab & Jadwal Praktikum**: Jadwal praktikum mingguan berulang hingga akhir semester, pengajuan booking oleh dosen, deteksi bentrok otomatis (`:start < end_time AND :end > start_time`), persetujuan/penolakan dengan alasan, serta kalender bulanan per ruangan.
11. **Mutasi & Penghapusan Aset**: Pengajuan & persetujuan mutasi dalam satu transaksi DB, pengajuan penghapusan aset rusak berat (pengajuan ditolak dapat diajukan ulang), nomor berita acara otomatis (`BA/HAPUS/{tahun}/{urut}`), dan cetak Berita Acara PDF.

---

## Persyaratan Sistem

- PHP 8.1 atau lebih baru (ekstensi: `pdo_mysql`, `mbstring`, `fileinfo`, `xml`, `zip`, `gd` / `dom`)
- MySQL 8.0+ atau MariaDB 10.4+
- Apache dengan `mod_rewrite` aktif
- Composer

---

## Instalasi di XAMPP (Lokal)

1. Salin folder `simlab` ke `C:\xampp\htdocs\simlab`.
2. Jalankan Composer di dalam folder proyek untuk mengunduh library (`dompdf`, `phpspreadsheet`, `endroid/qr-code`):
   ```bash
   cd C:\xampp\htdocs\simlab
   composer install
   ```
3. Buka **phpMyAdmin** (`http://localhost/phpmyadmin`), lalu import:
   - `database/schema.sql`
   - `database/seed.sql`
4. Salin `config/config.example.php` menjadi `config/config.php` (jika belum ada) dan sesuaikan:
   - `db.host`, `db.name`, `db.user`, `db.pass`
   - `app.url` (misalnya `http://localhost/simlab/public`)
5. Pastikan folder `storage/logs/` dan `public/uploads/reports/` dapat ditulis oleh web server.
6. Buka browser dan akses:
   `http://localhost/simlab/public/login` (atau `http://localhost/simlab/`, yang akan diarahkan ke halaman login).

---

## Instalasi di Shared Hosting

1. Unggah seluruh isi folder `simlab` ke server (disarankan meletakkan `app/`, `config/`, `storage/`, `vendor/` di luar `public_html` atau mengarahkan Document Root domain ke folder `public/`).
2. Jika menggunakan cPanel dengan Document Root di `public_html`:
   - Anda dapat menyalin proyek ke folder terpisah lalu mengarahkan subdomain/addon domain ke `.../simlab/public`, atau memastikan file `.htaccess` di root dan `public/.htaccess` aktif (`mod_rewrite`).
3. Jalankan `composer install --no-dev --optimize-autoloader` via SSH, atau unggah folder `vendor/` hasil `composer install` dari lokal.
4. Buat database MySQL di cPanel, lalu import `database/schema.sql` dan `database/seed.sql` melalui phpMyAdmin.
5. Atur `config/config.php`:
   - Isi kredensial database hosting.
   - Set `'env' => 'production'` dan `'debug' => false`.
   - Set `'url'` ke URL domain Anda (misal `https://simlab.kampus.ac.id`).
   - Jika memakai HTTPS, set `'session' => ['secure' => true, ...]`.
6. Pastikan permission folder `storage/logs/` dan `public/uploads/reports/` adalah `755`.

---

## Akun Awal (`database/seed.sql`)

Semua akun contoh pada `seed.sql` menggunakan password: **`password`** (segera ubah setelah login pertama).

| Username | Peran | Hak Akses Utama |
|---|---|---|
| `admin` | `admin` | Akses penuh seluruh modul, pengguna, ruangan, persetujuan |
| `laboran1` | `laboran` | Kelola inventaris, QR, laporan kerusakan, pemeliharaan, sparepart, software, jadwal |
| `dosen1` | `dosen` | Lihat inventaris & software, ajukan booking lab, buat & lihat laporan miliknya |
| `kepala_lab` | `kepala_lab` | Lihat dashboard, inventaris, laporan, log aktivitas; setujui mutasi/penghapusan |

---

## Struktur Direktori

```text
simlab/
├── public/            # Front controller (index.php), .htaccess, uploads/
├── app/
│   ├── Controllers/   # Controller per modul
│   ├── Models/        # Akses database PDO prepared statements
│   ├── Views/         # Template PHP + Bootstrap 5
│   └── Core/          # Router, Database, Auth, Csrf, View, Validator, Uploader, RateLimit, Logger
├── config/            # config.example.php & config.php
├── database/          # schema.sql & seed.sql
├── storage/logs/      # Log error aplikasi
├── composer.json
└── README.md
```
