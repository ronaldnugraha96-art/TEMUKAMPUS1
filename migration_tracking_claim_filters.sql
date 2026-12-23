-- TEMUKAMPUS - Migration fitur klaim, tracking, dan filter lanjutan
-- Jalankan SATU KALI pada database temukampus_stmik yang sudah ada.
USE temukampus_stmik;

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

-- Catatan: laporan lama yang dibuat sebelum migrasi tidak mempunyai PIN tracking.
-- Hanya laporan baru setelah migrasi yang otomatis menerima kode dan PIN pelacakan.
