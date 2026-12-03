# Latar Belakang Aplikasi SIMLAB

## 1. Pendahuluan

SIMLAB (Sistem Informasi Manajemen Laboratorium) adalah aplikasi web untuk membantu pengelolaan laboratorium komputer secara terpusat. Aplikasi ini dirancang untuk mendukung pencatatan aset, pemantauan kondisi perangkat, pelaporan kerusakan, pemeliharaan, penggunaan sparepart, pengelolaan software, serta penyusunan jadwal laboratorium.

Pengelolaan laboratorium yang masih dilakukan secara manual dapat menyebabkan data perangkat sulit dilacak, kondisi aset tidak diperbarui dengan cepat, riwayat kerusakan sulit ditemukan, dan laporan pemeliharaan belum tersusun secara teratur. SIMLAB menghadirkan pencatatan digital yang dapat diakses sesuai hak akses pengguna sehingga pengelola laboratorium dapat bekerja lebih teratur dan efisien.

## 2. Latar Belakang Masalah

Laboratorium komputer memiliki banyak perangkat dengan kebutuhan pemantauan yang berkelanjutan, antara lain:

- Data perangkat yang tersebar atau dicatat secara terpisah.
- Sulitnya mengetahui jumlah perangkat yang masih baik, rusak, atau sedang diperbaiki.
- Proses pelaporan kerusakan belum memiliki kode tiket dan status penanganan yang konsisten.
- Riwayat pemeliharaan dan penggunaan sparepart tidak terdokumentasi dengan baik.
- Garansi perangkat dan lisensi software dapat terlewat masa berlakunya.
- Jadwal penggunaan atau pemeliharaan laboratorium berpotensi bentrok.
- Pengajuan mutasi dan penghapusan aset memerlukan proses persetujuan serta dokumentasi yang jelas.

Permasalahan tersebut dapat menghambat proses pengelolaan aset, memperlambat penanganan kerusakan, dan menyulitkan pimpinan dalam mengambil keputusan berdasarkan data yang akurat.

## 3. Tujuan Pengembangan

Pengembangan aplikasi SIMLAB bertujuan untuk:

1. Menyediakan inventaris perangkat laboratorium yang terdigitalisasi.
2. Memudahkan pencatatan kondisi aset, lokasi ruangan, dan nomor meja.
3. Menyediakan layanan pelaporan kerusakan dengan kode tiket dan status penanganan.
4. Mendukung pencatatan jadwal dan hasil pemeliharaan perangkat.
5. Mengelola stok sparepart beserta riwayat transaksi masuk, keluar, dan penyesuaian.
6. Memantau kebutuhan, lisensi, dan pemasangan software pada aset.
7. Menyediakan dashboard ringkasan dan peringatan aktif.
8. Mendukung penyusunan laporan inventaris, kerusakan, pemeliharaan, sparepart, software, dan garansi.
9. Mengatur proses pengajuan, persetujuan, mutasi, dan penghapusan aset.
10. Membatasi akses berdasarkan peran pengguna.

## 4. Manfaat Aplikasi

### 4.1 Bagi Laboran dan Teknisi

- Memudahkan pencarian dan pembaruan data aset.
- Memiliki riwayat kerusakan dan pemeliharaan untuk setiap perangkat.
- Mempercepat penentuan prioritas penanganan.
- Memantau stok komponen cadangan secara lebih akurat.
- Memiliki bukti penanganan dan dokumentasi kegiatan pemeliharaan.

### 4.2 Bagi Dosen

- Melihat ketersediaan perangkat dan software yang dibutuhkan.
- Mengajukan jadwal atau booking penggunaan laboratorium.
- Melaporkan kerusakan perangkat secara langsung.
- Memantau laporan yang telah diajukan.

### 4.3 Bagi Kepala Laboratorium

- Mendapatkan ringkasan kondisi perangkat melalui dashboard.
- Melihat peringatan penting, seperti stok menipis atau jadwal terlewat.
- Meninjau laporan pengelolaan laboratorium.
- Menyetujui atau menolak mutasi dan penghapusan aset.

### 4.4 Bagi Administrator

- Mengelola pengguna beserta peran aksesnya.
- Mengelola data ruangan, aset, software, dan sparepart.
- Memantau aktivitas penting melalui log aktivitas.
- Mengakses seluruh modul administrasi aplikasi.

## 5. Lingkup Sistem

SIMLAB mencakup beberapa modul utama:

1. Dashboard dan peringatan aktif.
2. Manajemen inventaris dan denah laboratorium.
3. QR code perangkat dan halaman detail publik.
4. Pelaporan kerusakan.
5. Jadwal dan pencatatan pemeliharaan.
6. Manajemen perangkat lunak.
7. Manajemen pengguna dan ruangan.
8. Laporan PDF dan Excel.
9. Stok dan transaksi sparepart.
10. Booking laboratorium dan jadwal praktikum.
11. Mutasi dan penghapusan aset.
12. Log aktivitas sistem.

## 6. Teknologi yang Digunakan

Aplikasi ini dikembangkan dengan teknologi berikut:

- PHP 8.1 atau lebih baru sebagai bahasa pemrograman server.
- Arsitektur MVC sederhana tanpa framework.
- MySQL atau MariaDB sebagai penyimpanan data.
- PDO dengan prepared statement untuk akses basis data.
- Bootstrap 5 untuk antarmuka responsif.
- Bootstrap Icons untuk ikon antarmuka.
- Chart.js untuk visualisasi kondisi perangkat pada dashboard.
- Dompdf untuk pembuatan laporan PDF.
- PhpSpreadsheet untuk ekspor data ke Excel.
- Endroid QR Code untuk pembuatan QR code aset.
- HTML5 QR Code untuk pemindaian QR melalui kamera.

## 7. Peran Pengguna

Aplikasi memiliki lima peran pengguna:

| Peran | Hak Akses Utama |
|---|---|
| `admin` | Mengelola seluruh modul dan pengguna |
| `laboran` | Mengelola inventaris, kerusakan, pemeliharaan, sparepart, software, dan jadwal |
| `dosen` | Melihat perangkat, mengajukan booking, dan membuat laporan kerusakan |
| `kepala_lab` | Memantau data dan menyetujui mutasi atau penghapusan aset |
| `pelapor` | Mengakses fungsi pelaporan yang tersedia |

## 8. Prinsip Pengelolaan Data

Data aset tidak selalu dihapus secara fisik dari basis data. Penghapusan umumnya dicatat sebagai perubahan status agar riwayat laporan, pemeliharaan, dan aktivitas tetap dapat ditelusuri. Pengguna juga dibatasi berdasarkan peran agar setiap proses dilakukan oleh pihak yang berwenang.

Dashboard aplikasi menampilkan ringkasan aset berdasarkan kondisi baik, rusak, dan diperbaiki. Peringatan aktif mencakup garansi yang akan habis, stok sparepart di bawah minimum, jadwal pemeliharaan terlewat, serta laporan kerusakan dengan prioritas tinggi atau kritis.

## 9. Hasil yang Diharapkan

Diharapkan aplikasi SIMLAB dapat:

- Menjadikan data aset laboratorium lebih lengkap dan mudah dilacak.
- Mempercepat pencatatan dan penanganan kerusakan.
- Mengurangi risiko keterlambatan pemeliharaan.
- Membantu pengelolaan stok sparepart.
- Memudahkan pemantauan lisensi dan garansi.
- Mendukung penyusunan laporan secara cepat dan konsisten.
- Memberikan transparansi proses mutasi dan penghapusan aset.
- Menjadi dasar pengambilan keputusan pengelolaan laboratorium.

---

Dokumen ini dibuat berdasarkan struktur dan modul yang tersedia pada proyek SIMLAB.
