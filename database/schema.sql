-- =========================================================
-- Skema database: Website Ticketing Tiga Tempat Wisata di Puncak
-- MySQL 5.7+/8.x, InnoDB (mendukung transaksi & row locking)
-- Mengikuti ERD (6 entitas) + tabel log validasi_tiket (class diagram)
-- =========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS validasi_tiket;
DROP TABLE IF EXISTS tiket;
DROP TABLE IF EXISTS pembayaran;
DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS kuota_harian;
DROP TABLE IF EXISTS pengguna;
DROP TABLE IF EXISTS wisata;

SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE wisata (
    id_wisata     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    slug          VARCHAR(30)  NOT NULL UNIQUE,
    nama_wisata   VARCHAR(100) NOT NULL,
    deskripsi     TEXT         NOT NULL,
    lokasi        VARCHAR(150) NOT NULL DEFAULT '',
    jam_buka      TIME         NOT NULL,
    jam_tutup     TIME         NOT NULL,
    harga_tiket   DECIMAL(12,2) NOT NULL,
    foto          VARCHAR(150) NOT NULL DEFAULT '',
    status        ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pengguna (
    id_pengguna      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nama             VARCHAR(100) NOT NULL,
    username         VARCHAR(30)  NOT NULL UNIQUE,
    email            VARCHAR(150) NOT NULL UNIQUE,
    no_hp            VARCHAR(20)  NOT NULL,
    password         VARCHAR(255) NOT NULL,
    role             ENUM('pengunjung','admin','petugas','supervisor') NOT NULL DEFAULT 'pengunjung',
    id_wisata_tugas  INT UNSIGNED NULL,
    created_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pengguna_wisata FOREIGN KEY (id_wisata_tugas) REFERENCES wisata(id_wisata)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE kuota_harian (
    id_kuota        INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_wisata       INT UNSIGNED NOT NULL,
    tanggal         DATE NOT NULL,
    kuota_total     INT UNSIGNED NOT NULL,
    kuota_terpakai  INT UNSIGNED NOT NULL DEFAULT 0,
    UNIQUE KEY uk_kuota_wisata_tanggal (id_wisata, tanggal),
    CONSTRAINT fk_kuota_wisata FOREIGN KEY (id_wisata) REFERENCES wisata(id_wisata)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pesanan (
    id_pesanan         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_pesanan       VARCHAR(20) NOT NULL UNIQUE,
    id_pengguna        INT UNSIGNED NULL COMMENT 'kosong untuk pembelian di loket',
    nama_pembeli       VARCHAR(100) NOT NULL,
    id_admin           INT UNSIGNED NULL COMMENT 'admin yang melayani di loket',
    kanal              ENUM('online','loket') NOT NULL DEFAULT 'online',
    id_wisata          INT UNSIGNED NOT NULL,
    tanggal_kunjungan  DATE NOT NULL,
    jumlah_tiket       INT UNSIGNED NOT NULL,
    harga_satuan       DECIMAL(12,2) NOT NULL,
    total_harga        DECIMAL(12,2) NOT NULL COMMENT 'disimpan saat pesanan dibuat (BR-08)',
    status_pesanan     ENUM('menunggu_bayar','lunas','terpakai','batal','kedaluwarsa') NOT NULL DEFAULT 'menunggu_bayar',
    batas_bayar        DATETIME NULL,
    created_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_pesanan_status_batas (status_pesanan, batas_bayar),
    KEY idx_pesanan_wisata_tanggal (id_wisata, tanggal_kunjungan),
    CONSTRAINT fk_pesanan_pengguna FOREIGN KEY (id_pengguna) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_pesanan_admin FOREIGN KEY (id_admin) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_pesanan_wisata FOREIGN KEY (id_wisata) REFERENCES wisata(id_wisata)
        ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE pembayaran (
    id_pembayaran   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pesanan      INT UNSIGNED NOT NULL UNIQUE,
    metode          ENUM('qris','transfer','e-wallet','tunai') NOT NULL,
    status_bayar    ENUM('berhasil','gagal') NOT NULL,
    jumlah          DECIMAL(12,2) NOT NULL,
    kode_referensi  VARCHAR(40) NOT NULL,
    waktu_bayar     DATETIME NOT NULL,
    KEY idx_pembayaran_waktu (waktu_bayar),
    CONSTRAINT fk_pembayaran_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tiket (
    id_tiket      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_pesanan    INT UNSIGNED NOT NULL,
    kode_qr       VARCHAR(40) NOT NULL UNIQUE,
    status_tiket  ENUM('belum_terpakai','terpakai','batal') NOT NULL DEFAULT 'belum_terpakai',
    waktu_terbit  DATETIME NOT NULL,
    waktu_masuk   DATETIME NULL,
    id_petugas    INT UNSIGNED NULL,
    KEY idx_tiket_masuk (waktu_masuk),
    CONSTRAINT fk_tiket_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_tiket_petugas FOREIGN KEY (id_petugas) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE validasi_tiket (
    id_validasi    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_tiket       INT UNSIGNED NULL,
    id_petugas     INT UNSIGNED NOT NULL,
    kode_dipindai  VARCHAR(100) NOT NULL,
    hasil          ENUM('valid','ditolak') NOT NULL,
    keterangan     VARCHAR(150) NOT NULL,
    waktu_scan     DATETIME NOT NULL,
    KEY idx_validasi_petugas_waktu (id_petugas, waktu_scan),
    CONSTRAINT fk_validasi_tiket FOREIGN KEY (id_tiket) REFERENCES tiket(id_tiket)
        ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_validasi_petugas FOREIGN KEY (id_petugas) REFERENCES pengguna(id_pengguna)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
