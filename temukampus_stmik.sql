-- ============================================================
-- TEMUKAMPUS - STMIK PALANGKA RAYA
-- Tahap 2: Rancangan Database dan Data Dummy
-- Teknologi: MySQL/MariaDB (XAMPP) + PHP PDO
-- ============================================================

CREATE DATABASE IF NOT EXISTS temukampus_stmik
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE temukampus_stmik;

-- ------------------------------------------------------------
-- 1. Tabel administrator
-- Dipakai untuk autentikasi petugas yang memverifikasi laporan.
-- Login merupakan fitur pengayaan; laporan publik tetap tanpa login.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS admin_users (
    id_admin INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_admin VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status_aktif TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 2. Tabel kategori barang
-- Satu kategori dapat digunakan oleh banyak laporan barang.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kategori_barang (
    id_kategori INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(80) NOT NULL UNIQUE,
    deskripsi VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 3. Tabel barang (entitas bisnis utama / CRUD lengkap)
-- Semua pengunjung dapat mengirim laporan tanpa login.
-- Laporan baru otomatis menunggu_verifikasi dan belum publik.
-- kontak_pelapor bersifat privat dan tidak boleh ditampilkan publik.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS barang (
    id_barang INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_laporan VARCHAR(30) NOT NULL UNIQUE,
    id_kategori INT UNSIGNED NOT NULL,
    jenis_laporan ENUM('hilang', 'ditemukan') NOT NULL,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT NOT NULL,
    tanggal_kejadian DATE NOT NULL,
    lokasi_kejadian VARCHAR(180) NOT NULL,
    nama_pelapor VARCHAR(100) NOT NULL,
    nim_pelapor VARCHAR(30) NULL,
    kontak_pelapor VARCHAR(100) NOT NULL,
    foto_path VARCHAR(255) NULL,
    status_laporan ENUM('menunggu_verifikasi', 'diterbitkan', 'ditolak', 'selesai')
        NOT NULL DEFAULT 'menunggu_verifikasi',
    catatan_admin VARCHAR(500) NULL,
    id_admin_verifikasi INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    CONSTRAINT fk_barang_kategori
        FOREIGN KEY (id_kategori) REFERENCES kategori_barang(id_kategori)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_barang_admin_verifikasi
        FOREIGN KEY (id_admin_verifikasi) REFERENCES admin_users(id_admin)
        ON UPDATE CASCADE ON DELETE SET NULL,

    INDEX idx_barang_status (status_laporan),
    INDEX idx_barang_jenis (jenis_laporan),
    INDEX idx_barang_tanggal (tanggal_kejadian),
    INDEX idx_barang_judul (judul)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- 4. Tabel riwayat status
-- Menyimpan jejak perubahan status oleh administrator.
-- Pencatatan dilakukan oleh handler PHP saat status berubah.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS riwayat_status (
    id_riwayat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_barang INT UNSIGNED NOT NULL,
    status_sebelumnya ENUM('menunggu_verifikasi', 'diterbitkan', 'ditolak', 'selesai') NULL,
    status_baru ENUM('menunggu_verifikasi', 'diterbitkan', 'ditolak', 'selesai') NOT NULL,
    catatan VARCHAR(500) NULL,
    id_admin INT UNSIGNED NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_riwayat_barang
        FOREIGN KEY (id_barang) REFERENCES barang(id_barang)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_admin
        FOREIGN KEY (id_admin) REFERENCES admin_users(id_admin)
        ON UPDATE CASCADE ON DELETE SET NULL,

    INDEX idx_riwayat_barang (id_barang),
    INDEX idx_riwayat_tanggal (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- TEMUKAMPUS - Migration fitur klaim, tracking, dan filter lanjutan
-- Jalankan SATU KALI pada database temukampus_stmik yang sudah ada.

-- Token tracking laporan terpisah agar kode laporan saja tidak cukup untuk melihat status.
CREATE TABLE IF NOT EXISTS tracking_laporan (
    id_tracking INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_barang INT UNSIGNED NOT NULL UNIQUE,
    token_hash CHAR(64) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tracking_laporan_barang FOREIGN KEY (id_barang)
        REFERENCES barang(id_barang) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS klaim_barang (
    id_klaim INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_klaim VARCHAR(30) NOT NULL UNIQUE,
    id_barang INT UNSIGNED NOT NULL,
    nama_pemohon VARCHAR(100) NOT NULL,
    nim_pemohon VARCHAR(30) NULL,
    kontak_pemohon VARCHAR(100) NOT NULL,
    bukti_kepemilikan TEXT NOT NULL,
    token_hash CHAR(64) NOT NULL,
    status_klaim ENUM('menunggu_verifikasi','disetujui','ditolak') NOT NULL DEFAULT 'menunggu_verifikasi',
    catatan_admin VARCHAR(500) NULL,
    id_admin_verifikasi INT UNSIGNED NULL,
    verified_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_klaim_barang FOREIGN KEY (id_barang)
        REFERENCES barang(id_barang) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_klaim_admin FOREIGN KEY (id_admin_verifikasi)
        REFERENCES admin_users(id_admin) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_klaim_status (status_klaim),
    INDEX idx_klaim_barang (id_barang),
    INDEX idx_klaim_tanggal (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS riwayat_klaim (
    id_riwayat_klaim INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_klaim INT UNSIGNED NOT NULL,
    status_sebelumnya ENUM('menunggu_verifikasi','disetujui','ditolak') NULL,
    status_baru ENUM('menunggu_verifikasi','disetujui','ditolak') NOT NULL,
    catatan VARCHAR(500) NULL,
    id_admin INT UNSIGNED NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_klaim_claim FOREIGN KEY (id_klaim)
        REFERENCES klaim_barang(id_klaim) ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_klaim_admin FOREIGN KEY (id_admin)
        REFERENCES admin_users(id_admin) ON UPDATE CASCADE ON DELETE SET NULL,
    INDEX idx_riwayat_klaim (id_klaim),
    INDEX idx_riwayat_klaim_tanggal (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- DATA DUMMY UNTUK DEMONSTRASI
-- Username admin: admin
-- Password awal: TemuAdmin2026!
-- Ganti password awal sebelum aplikasi digunakan secara nyata.
-- Password disimpan sebagai hash bcrypt, bukan teks biasa.
-- ------------------------------------------------------------
INSERT INTO admin_users (nama_admin, username, password_hash, status_aktif)
VALUES (
    'Administrator TemuKampus',
    'admin',
    '$2y$12$iXOv9Q.R8oJf36K0aXgaKuczy.myYmGxiK8yV8.ZBtg3ivaq.C4/i',
    1
)
ON DUPLICATE KEY UPDATE nama_admin = VALUES(nama_admin);

INSERT INTO kategori_barang (nama_kategori, deskripsi) VALUES
('Elektronik', 'Handphone, laptop, charger, flashdisk, dan perangkat elektronik lainnya.'),
('Dokumen & Identitas', 'Kartu mahasiswa, KTP, SIM, ATM, dan dokumen penting lainnya.'),
('Tas & Aksesori', 'Tas, dompet, jam tangan, kacamata, dan aksesori pribadi.'),
('Pakaian', 'Jaket, baju, topi, dan perlengkapan pakaian.'),
('Kunci', 'Kunci kendaraan, kunci ruangan, dan gantungan kunci.'),
('Lainnya', 'Barang lain yang tidak termasuk kategori di atas.')
ON DUPLICATE KEY UPDATE deskripsi = VALUES(deskripsi);

-- Contoh laporan yang telah diterbitkan (dapat dilihat publik).
INSERT INTO barang (
    kode_laporan, id_kategori, jenis_laporan, judul, deskripsi,
    tanggal_kejadian, lokasi_kejadian, nama_pelapor, nim_pelapor,
    kontak_pelapor, foto_path, status_laporan, id_admin_verifikasi, verified_at
) VALUES
(
    'TK-2026-0001',
    (SELECT id_kategori FROM kategori_barang WHERE nama_kategori = 'Dokumen & Identitas' LIMIT 1),
    'ditemukan', 'Kartu Mahasiswa ditemukan di area perpustakaan',
    'Sebuah kartu mahasiswa ditemukan di dekat pintu masuk perpustakaan. Pelapor menyerahkan barang kepada petugas untuk proses pengambilan.',
    '2026-12-10', 'Area Perpustakaan', 'Mahasiswa A', NULL,
    '081234560001', NULL, 'diterbitkan',
    (SELECT id_admin FROM admin_users WHERE username = 'admin' LIMIT 1), NOW()
),
(
    'TK-2026-0002',
    (SELECT id_kategori FROM kategori_barang WHERE nama_kategori = 'Elektronik' LIMIT 1),
    'hilang', 'Flashdisk hitam hilang di Laboratorium Komputer',
    'Flashdisk warna hitam tertinggal atau hilang setelah kegiatan praktikum. Terdapat gantungan kecil berwarna biru.',
    '2026-12-11', 'Laboratorium Komputer', 'Mahasiswa B', NULL,
    '081234560002', NULL, 'diterbitkan',
    (SELECT id_admin FROM admin_users WHERE username = 'admin' LIMIT 1), NOW()
),
(
    'TK-2026-0003',
    (SELECT id_kategori FROM kategori_barang WHERE nama_kategori = 'Tas & Aksesori' LIMIT 1),
    'ditemukan', 'Dompet cokelat ditemukan di halaman kampus',
    'Dompet kecil berwarna cokelat ditemukan di sekitar halaman kampus. Pemilik dapat menghubungi petugas dengan menyebutkan ciri khusus dompet.',
    '2026-12-12', 'Halaman Kampus', 'Mahasiswa C', NULL,
    '081234560003', NULL, 'menunggu_verifikasi', NULL, NULL
)
ON DUPLICATE KEY UPDATE judul = VALUES(judul);

-- Riwayat status awal untuk contoh laporan yang telah diterbitkan.
INSERT INTO riwayat_status (id_barang, status_sebelumnya, status_baru, catatan, id_admin)
SELECT b.id_barang, 'menunggu_verifikasi', 'diterbitkan', 'Laporan dummy telah diverifikasi untuk demonstrasi.', a.id_admin
FROM barang b
JOIN admin_users a ON a.username = 'admin'
WHERE b.kode_laporan IN ('TK-2026-0001', 'TK-2026-0002')
  AND NOT EXISTS (
      SELECT 1 FROM riwayat_status r
      WHERE r.id_barang = b.id_barang AND r.status_baru = 'diterbitkan'
  );

-- Selesai. Periksa tabel melalui phpMyAdmin.
