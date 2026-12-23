-- TEMUKAMPUS: perbaikan struktur proses verifikasi laporan
-- Ditujukan untuk database yang sudah berisi data. Tidak menghapus data.
-- Jalankan satu kali melalui phpMyAdmin > database temukampus_stmik > Import.
USE temukampus_stmik;

-- Kolom yang dibutuhkan ketika laporan diterbitkan/ditolak.
ALTER TABLE barang
    ADD COLUMN IF NOT EXISTS id_admin_verifikasi INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS verified_at DATETIME NULL;

-- Pastikan tabel riwayat tersedia.
CREATE TABLE IF NOT EXISTS riwayat_status (
    id_riwayat INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_barang INT UNSIGNED NOT NULL,
    status_sebelumnya ENUM('menunggu_verifikasi','diterbitkan','ditolak','selesai') NULL,
    status_baru ENUM('menunggu_verifikasi','diterbitkan','ditolak','selesai') NOT NULL,
    catatan VARCHAR(500) NULL,
    id_admin INT UNSIGNED NULL,
    changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_riwayat_barang (id_barang),
    INDEX idx_riwayat_tanggal (changed_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jika tabel riwayat sudah ada dari versi sebelumnya, lengkapi kolom yang belum ada.
ALTER TABLE riwayat_status
    ADD COLUMN IF NOT EXISTS status_sebelumnya ENUM('menunggu_verifikasi','diterbitkan','ditolak','selesai') NULL,
    ADD COLUMN IF NOT EXISTS status_baru ENUM('menunggu_verifikasi','diterbitkan','ditolak','selesai') NULL,
    ADD COLUMN IF NOT EXISTS catatan VARCHAR(500) NULL,
    ADD COLUMN IF NOT EXISTS id_admin INT UNSIGNED NULL,
    ADD COLUMN IF NOT EXISTS changed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP;

-- Catatan: relasi foreign key dari schema awal tetap dipertahankan.
-- File ini hanya melengkapi kolom/tabel yang diperlukan proses verifikasi.
