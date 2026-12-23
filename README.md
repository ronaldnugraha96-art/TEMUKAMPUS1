# TEMUKAMPUS — STMIK Palangka Raya

Sistem Informasi Barang Hilang dan Ditemukan (Lost & Found) untuk lingkungan STMIK Palangka Raya.

## Teknologi
- PHP Native 8.1+ dan PDO
- MySQL/MariaDB
- HTML5, CSS3, JavaScript
- XAMPP (Apache dan MySQL)

## Fitur
- Pengunjung dapat mengirim laporan barang hilang atau ditemukan tanpa login.
- Laporan baru berstatus Menunggu Verifikasi dan tidak tampil publik sebelum disetujui administrator.
- Daftar publik dengan pencarian dan filter kategori, jenis laporan, lokasi, tanggal, dan status.
- Detail barang dan pengajuan klaim kepemilikan.
- Tracking laporan/klaim menggunakan kode dan PIN rahasia.
- Panel admin untuk verifikasi laporan, CRUD data barang/kategori, dan pemeriksaan klaim.
- Kontak pribadi pelapor tidak ditampilkan pada halaman publik.

## Tampilan dan pengalaman pengguna
- Beranda menjelaskan tujuan website dan langkah penggunaan secara ringkas.
- Dua pilihan utama: Laporkan Barang Hilang dan Laporkan Barang Ditemukan.
- Pencarian utama dibuat sederhana; filter tambahan ditempatkan pada bagian yang dapat dibuka/tutup.
- Navigasi responsif dengan menu khusus layar kecil.
- Formulir, detail barang, tracking, halaman sukses, dan panel admin menggunakan gaya visual yang konsisten.
- CSS dan JavaScript menggunakan file lokal; tidak memerlukan framework frontend atau layanan eksternal untuk tampil.

## Instalasi pada XAMPP
1. Backup folder proyek dan database sebelum mengganti versi.
2. Letakkan folder `TEMUKAMPUS_STMIK` ke `C:\xampp\htdocs\`.
3. Pastikan database `temukampus_stmik` sudah diimpor melalui phpMyAdmin.
4. Untuk instalasi database lama, jalankan migrasi fitur yang belum diterapkan satu kali sesuai riwayat proyek. Untuk database yang sudah memakai fitur klaim/tracking/filter, tidak ada SQL tambahan untuk pembaruan tampilan ini.
5. Sesuaikan `config/database.php` bila username/password MySQL berbeda dari konfigurasi standar XAMPP.
6. Pastikan folder `uploads/barang/` dapat ditulisi oleh Apache dan pertahankan isinya ketika mengganti versi.
7. Aktifkan Apache dan MySQL, lalu buka `http://localhost/TEMUKAMPUS_STMIK/`.

## Akun administrator demo
- Username: `admin`
- Password: `TemuAdmin2026!`

Ganti password demo sebelum aplikasi digunakan secara publik.

## Catatan keamanan
- Form yang mengubah data menggunakan POST dan token CSRF.
- Query menggunakan PDO prepared statements.
- Output pengguna ditampilkan melalui escaping HTML.
- Upload foto dibatasi ke JPG, PNG, atau WEBP dengan ukuran maksimal 2 MB.
- PIN tracking disimpan dalam bentuk hash; simpan PIN yang ditampilkan saat laporan/klaim dibuat.

## Struktur penting
- `index.php`: beranda, daftar barang, pencarian, dan filter.
- `lapor.php`: formulir barang hilang/ditemukan.
- `detail.php`: detail laporan publik.
- `lacak.php`: pelacakan laporan dan klaim.
- `ajukan_klaim.php`: formulir klaim kepemilikan.
- `admin/`: panel administrator.
- `proses/`: handler proses POST.
- `config/`: konfigurasi aplikasi dan koneksi PDO.
- `assets/css/style.css`: gaya visual aplikasi.
- `assets/js/script.js`: interaksi antarmuka.
- `database/`: skema dan migrasi SQL.
