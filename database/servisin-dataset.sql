-- =========================================================
-- DATABASE SISTEM INFORMASI BENGKEL MOTOR
-- Struktur database + dataset contoh (12 tabel)
-- Jalankan file ini melalui phpMyAdmin / MySQL Workbench.
--
-- PERINGATAN:
-- Script ini menghapus database db_bengkel jika sudah ada,
-- lalu membuatnya kembali. Backup data lama sebelum menjalankan.
-- Akun contoh: password = password
-- =========================================================

DROP DATABASE IF EXISTS db_bengkel;
CREATE DATABASE db_bengkel
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE db_bengkel;

-- =========================================================
-- A. STRUKTUR TABEL
-- =========================================================

CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'kasir', 'mekanik', 'pelanggan') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE pelanggan (
    id_pelanggan INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    nama_pelanggan VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20) NOT NULL,
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pelanggan_user
      FOREIGN KEY (id_user) REFERENCES users(id_user)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE motor (
    id_motor INT AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan INT NOT NULL,
    plat_nomor VARCHAR(15) NOT NULL UNIQUE,
    merk VARCHAR(50) NOT NULL,
    tipe VARCHAR(50),
    tahun YEAR,
    warna VARCHAR(30),
    CONSTRAINT fk_motor_pelanggan
      FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE booking (
    id_booking INT AUTO_INCREMENT PRIMARY KEY,
    id_pelanggan INT NOT NULL,
    id_motor INT NOT NULL,
    tanggal_booking DATE NOT NULL,
    keluhan TEXT NOT NULL,
    status ENUM('menunggu', 'diterima', 'dibatalkan', 'selesai')
      DEFAULT 'menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_pelanggan
      FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_booking_motor
      FOREIGN KEY (id_motor) REFERENCES motor(id_motor)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE mekanik (
    id_mekanik INT AUTO_INCREMENT PRIMARY KEY,
    id_user INT UNIQUE,
    nama_mekanik VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20),
    status ENUM('tersedia', 'bekerja', 'tidak_aktif')
      DEFAULT 'tersedia',
    CONSTRAINT fk_mekanik_user
      FOREIGN KEY (id_user) REFERENCES users(id_user)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE work_order (
    id_wo INT AUTO_INCREMENT PRIMARY KEY,
    no_wo VARCHAR(30) NOT NULL UNIQUE,
    id_booking INT NULL,
    id_pelanggan INT NOT NULL,
    id_motor INT NOT NULL,
    id_mekanik INT NULL,
    id_kasir INT NULL,
    tanggal_masuk DATETIME DEFAULT CURRENT_TIMESTAMP,
    tanggal_selesai DATETIME NULL,
    keluhan TEXT NOT NULL,
    catatan_pekerjaan TEXT,
    status ENUM(
      'menunggu', 'dikerjakan', 'menunggu_pembayaran',
      'selesai', 'dibatalkan'
    ) DEFAULT 'menunggu',
    total_jasa DECIMAL(12,2) DEFAULT 0,
    total_suku_cadang DECIMAL(12,2) DEFAULT 0,
    total_biaya DECIMAL(12,2) DEFAULT 0,
    CONSTRAINT fk_wo_booking
      FOREIGN KEY (id_booking) REFERENCES booking(id_booking)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_wo_pelanggan
      FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_wo_motor
      FOREIGN KEY (id_motor) REFERENCES motor(id_motor)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_wo_mekanik
      FOREIGN KEY (id_mekanik) REFERENCES mekanik(id_mekanik)
      ON UPDATE CASCADE ON DELETE SET NULL,
    CONSTRAINT fk_wo_kasir
      FOREIGN KEY (id_kasir) REFERENCES users(id_user)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE jasa_servis (
    id_jasa INT AUTO_INCREMENT PRIMARY KEY,
    nama_jasa VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(12,2) NOT NULL,
    status ENUM('aktif', 'tidak_aktif') DEFAULT 'aktif'
) ENGINE=InnoDB;

CREATE TABLE detail_jasa (
    id_detail_jasa INT AUTO_INCREMENT PRIMARY KEY,
    id_wo INT NOT NULL,
    id_jasa INT NOT NULL,
    qty INT NOT NULL DEFAULT 1,
    harga DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_detail_jasa_wo
      FOREIGN KEY (id_wo) REFERENCES work_order(id_wo)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_jasa_jasa
      FOREIGN KEY (id_jasa) REFERENCES jasa_servis(id_jasa)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE suku_cadang (
    id_suku_cadang INT AUTO_INCREMENT PRIMARY KEY,
    kode_barang VARCHAR(30) NOT NULL UNIQUE,
    nama_barang VARCHAR(100) NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    stok INT NOT NULL DEFAULT 0,
    stok_minimum INT NOT NULL DEFAULT 5,
    satuan VARCHAR(20) DEFAULT 'pcs',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE detail_suku_cadang (
    id_detail_sparepart INT AUTO_INCREMENT PRIMARY KEY,
    id_wo INT NOT NULL,
    id_suku_cadang INT NOT NULL,
    qty INT NOT NULL,
    harga DECIMAL(12,2) NOT NULL,
    subtotal DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_detail_sp_wo
      FOREIGN KEY (id_wo) REFERENCES work_order(id_wo)
      ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_detail_sp_barang
      FOREIGN KEY (id_suku_cadang) REFERENCES suku_cadang(id_suku_cadang)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE riwayat_stok (
    id_riwayat INT AUTO_INCREMENT PRIMARY KEY,
    id_suku_cadang INT NOT NULL,
    id_user INT NULL,
    jenis ENUM('masuk', 'keluar', 'koreksi') NOT NULL,
    jumlah INT NOT NULL,
    stok_sebelum INT NOT NULL,
    stok_sesudah INT NOT NULL,
    keterangan TEXT,
    tanggal DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_riwayat_barang
      FOREIGN KEY (id_suku_cadang) REFERENCES suku_cadang(id_suku_cadang)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_riwayat_user
      FOREIGN KEY (id_user) REFERENCES users(id_user)
      ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE pembayaran (
    id_pembayaran INT AUTO_INCREMENT PRIMARY KEY,
    id_wo INT NOT NULL UNIQUE,
    no_nota VARCHAR(30) NOT NULL UNIQUE,
    tanggal_bayar DATETIME DEFAULT CURRENT_TIMESTAMP,
    total_bayar DECIMAL(12,2) NOT NULL,
    metode_pembayaran ENUM('tunai', 'transfer', 'qris', 'debit') NOT NULL,
    status ENUM('belum_bayar', 'lunas') DEFAULT 'belum_bayar',
    CONSTRAINT fk_pembayaran_wo
      FOREIGN KEY (id_wo) REFERENCES work_order(id_wo)
      ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Index untuk pencarian dan filter
CREATE INDEX idx_wo_status ON work_order(status);
CREATE INDEX idx_wo_tanggal ON work_order(tanggal_masuk);
CREATE INDEX idx_booking_tanggal ON booking(tanggal_booking);
CREATE INDEX idx_stok_nama ON suku_cadang(nama_barang);

-- =========================================================
-- B. DATASET
-- Setiap tabel memiliki minimal 5 record.
-- =========================================================

-- 1. USERS (12 record)
-- Hash bcrypt berikut adalah hash contoh untuk password "password".
INSERT INTO users (id_user, nama, email, password, role) VALUES
(1, 'Admin Bengkel', 'admin@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'admin'),
(2, 'Andi Saputra', 'kasir@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'kasir'),
(3, 'Budi Santoso', 'budi@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'pelanggan'),
(4, 'Citra Amelia', 'citra@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'pelanggan'),
(5, 'Dedi Kurniawan', 'dedi@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'pelanggan'),
(6, 'Eka Pratama', 'eka@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'pelanggan'),
(7, 'Fajar Ramadhan', 'fajar@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'pelanggan'),
(8, 'Agus Setiawan', 'agus@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'mekanik'),
(9, 'Bambang Wijaya', 'bambang@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'mekanik'),
(10, 'Candra Putra', 'candra@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'mekanik'),
(11, 'Doni Firmansyah', 'doni@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'mekanik'),
(12, 'Eko Prasetyo', 'eko@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'mekanik');

-- 2. PELANGGAN (5 record)
INSERT INTO pelanggan
(id_pelanggan, id_user, nama_pelanggan, no_hp, alamat) VALUES
(1, 3, 'Budi Santoso', '081234567801', 'Depok'),
(2, 4, 'Citra Amelia', '081234567802', 'Jakarta Selatan'),
(3, 5, 'Dedi Kurniawan', '081234567803', 'Bogor'),
(4, 6, 'Eka Pratama', '081234567804', 'Bekasi'),
(5, 7, 'Fajar Ramadhan', '081234567805', 'Tangerang');

-- 3. MOTOR (5 record)
INSERT INTO motor
(id_motor, id_pelanggan, plat_nomor, merk, tipe, tahun, warna) VALUES
(1, 1, 'B 1234 ABC', 'Honda', 'Vario 125', 2022, 'Hitam'),
(2, 2, 'B 5678 DEF', 'Yamaha', 'NMAX 155', 2023, 'Putih'),
(3, 3, 'F 1122 GHI', 'Honda', 'Beat', 2021, 'Merah'),
(4, 4, 'B 3344 JKL', 'Yamaha', 'Mio M3', 2020, 'Biru'),
(5, 5, 'A 5566 MNO', 'Suzuki', 'Nex II', 2022, 'Hitam');

-- 4. BOOKING (5 record)
INSERT INTO booking
(id_booking, id_pelanggan, id_motor, tanggal_booking, keluhan, status) VALUES
(1, 1, 1, '2026-12-01', 'Ganti oli dan servis rutin', 'selesai'),
(2, 2, 2, '2026-12-02', 'Rem depan kurang pakem', 'selesai'),
(3, 3, 3, '2026-12-03', 'Mesin sulit dinyalakan', 'selesai'),
(4, 4, 4, '2026-12-04', 'Ganti kampas rem', 'selesai'),
(5, 5, 5, '2026-12-05', 'Servis CVT dan pengecekan mesin', 'selesai');

-- 5. MEKANIK (5 record)
INSERT INTO mekanik
(id_mekanik, id_user, nama_mekanik, no_hp, status) VALUES
(1, 8, 'Agus Setiawan', '081111111101', 'tersedia'),
(2, 9, 'Bambang Wijaya', '081111111102', 'tersedia'),
(3, 10, 'Candra Putra', '081111111103', 'tersedia'),
(4, 11, 'Doni Firmansyah', '081111111104', 'tersedia'),
(5, 12, 'Eko Prasetyo', '081111111105', 'tersedia');

-- 6. WORK ORDER (5 record)
INSERT INTO work_order
(id_wo, no_wo, id_booking, id_pelanggan, id_motor, id_mekanik,
 id_kasir, tanggal_masuk, tanggal_selesai, keluhan, catatan_pekerjaan,
 status, total_jasa, total_suku_cadang, total_biaya) VALUES
(1, 'WO-20261201-001', 1, 1, 1, 1, 2,
 '2026-12-01 09:00:00', '2026-12-01 10:00:00',
 'Ganti oli dan servis rutin', 'Oli diganti dan mesin diperiksa',
 'selesai', 100000, 50000, 150000),
(2, 'WO-20261202-002', 2, 2, 2, 2, 2,
 '2026-12-02 09:30:00', '2026-12-02 11:00:00',
 'Rem depan kurang pakem', 'Kampas rem depan diganti',
 'selesai', 120000, 75000, 195000),
(3, 'WO-20261203-003', 3, 3, 3, 3, 2,
 '2026-12-03 10:00:00', '2026-12-03 11:30:00',
 'Mesin sulit dinyalakan', 'Busi diperiksa dan diganti',
 'selesai', 80000, 25000, 105000),
(4, 'WO-20261204-004', 4, 4, 4, 4, 2,
 '2026-12-04 08:30:00', '2026-12-04 10:00:00',
 'Ganti kampas rem', 'Kampas rem diganti dan diuji',
 'selesai', 150000, 60000, 210000),
(5, 'WO-20261205-005', 5, 5, 5, 5, 2,
 '2026-12-05 11:00:00', '2026-12-05 13:00:00',
 'Servis CVT dan pengecekan mesin', 'CVT dibersihkan dan diperiksa',
 'selesai', 90000, 40000, 130000);

-- 7. JASA SERVIS (5 record)
INSERT INTO jasa_servis
(id_jasa, nama_jasa, deskripsi, harga, status) VALUES
(1, 'Servis Ringan', 'Pemeriksaan dan perawatan ringan', 100000, 'aktif'),
(2, 'Servis Rem', 'Pemeriksaan dan perbaikan rem', 120000, 'aktif'),
(3, 'Servis Mesin', 'Pemeriksaan sistem mesin', 80000, 'aktif'),
(4, 'Servis Rem Lengkap', 'Perawatan dan penggantian komponen rem', 150000, 'aktif'),
(5, 'Servis CVT', 'Pembersihan dan pemeriksaan CVT', 90000, 'aktif');

-- 8. DETAIL JASA (5 record)
INSERT INTO detail_jasa
(id_detail_jasa, id_wo, id_jasa, qty, harga, subtotal) VALUES
(1, 1, 1, 1, 100000, 100000),
(2, 2, 2, 1, 120000, 120000),
(3, 3, 3, 1, 80000, 80000),
(4, 4, 4, 1, 150000, 150000),
(5, 5, 5, 1, 90000, 90000);

-- 9. SUKU CADANG (5 record)
-- Stok akhir = stok awal dikurangi pemakaian pada detail_suku_cadang.
INSERT INTO suku_cadang
(id_suku_cadang, kode_barang, nama_barang, harga, stok, stok_minimum, satuan) VALUES
(1, 'OLI001', 'Oli Mesin MPX 2', 50000, 19, 5, 'botol'),
(2, 'REM001', 'Kampas Rem Depan', 75000, 14, 5, 'set'),
(3, 'BUSI001', 'Busi NGK', 25000, 29, 5, 'pcs'),
(4, 'REM002', 'Kampas Rem Belakang', 60000, 9, 5, 'set'),
(5, 'CVT001', 'Roller CVT', 40000, 24, 5, 'set');

-- 10. DETAIL SUKU CADANG (5 record)
INSERT INTO detail_suku_cadang
(id_detail_sparepart, id_wo, id_suku_cadang, qty, harga, subtotal) VALUES
(1, 1, 1, 1, 50000, 50000),
(2, 2, 2, 1, 75000, 75000),
(3, 3, 3, 1, 25000, 25000),
(4, 4, 4, 1, 60000, 60000),
(5, 5, 5, 1, 40000, 40000);

-- 11. RIWAYAT STOK (5 record)
-- Mencatat stok awal dan stok akhir setelah setiap pemakaian.
INSERT INTO riwayat_stok
(id_riwayat, id_suku_cadang, id_user, jenis, jumlah,
 stok_sebelum, stok_sesudah, keterangan, tanggal) VALUES
(1, 1, 2, 'keluar', 1, 20, 19,
 'Penggunaan oli untuk servis WO-001', '2026-12-01 10:00:00'),
(2, 2, 2, 'keluar', 1, 15, 14,
 'Penggunaan kampas rem untuk WO-002', '2026-12-02 11:00:00'),
(3, 3, 2, 'keluar', 1, 30, 29,
 'Penggunaan busi untuk WO-003', '2026-12-03 11:30:00'),
(4, 4, 2, 'keluar', 1, 10, 9,
 'Penggunaan kampas rem untuk WO-004', '2026-12-04 10:00:00'),
(5, 5, 2, 'keluar', 1, 25, 24,
 'Penggunaan roller CVT untuk WO-005', '2026-12-05 13:00:00');

-- 12. PEMBAYARAN (5 record)
INSERT INTO pembayaran
(id_pembayaran, id_wo, no_nota, tanggal_bayar,
 total_bayar, metode_pembayaran, status) VALUES
(1, 1, 'NOTA-001', '2026-12-01 10:05:00', 150000, 'tunai', 'lunas'),
(2, 2, 'NOTA-002', '2026-12-02 11:05:00', 195000, 'transfer', 'lunas'),
(3, 3, 'NOTA-003', '2026-12-03 11:35:00', 105000, 'qris', 'lunas'),
(4, 4, 'NOTA-004', '2026-12-04 10:05:00', 210000, 'tunai', 'lunas'),
(5, 5, 'NOTA-005', '2026-12-05 13:05:00', 130000, 'debit', 'lunas');

-- =========================================================
-- C. QUERY VERIFIKASI JUMLAH DATA
-- Hasil: semua tabel memiliki minimal 5 record.
-- =========================================================

SELECT 'users' AS nama_tabel, COUNT(*) AS jumlah_data FROM users
UNION ALL SELECT 'pelanggan', COUNT(*) FROM pelanggan
UNION ALL SELECT 'motor', COUNT(*) FROM motor
UNION ALL SELECT 'booking', COUNT(*) FROM booking
UNION ALL SELECT 'mekanik', COUNT(*) FROM mekanik
UNION ALL SELECT 'work_order', COUNT(*) FROM work_order
UNION ALL SELECT 'jasa_servis', COUNT(*) FROM jasa_servis
UNION ALL SELECT 'detail_jasa', COUNT(*) FROM detail_jasa
UNION ALL SELECT 'suku_cadang', COUNT(*) FROM suku_cadang
UNION ALL SELECT 'detail_suku_cadang', COUNT(*) FROM detail_suku_cadang
UNION ALL SELECT 'riwayat_stok', COUNT(*) FROM riwayat_stok
UNION ALL SELECT 'pembayaran', COUNT(*) FROM pembayaran;

-- =========================================================
-- D. CONTOH QUERY LAPORAN KEUANGAN
-- Menghindari penggandaan nilai akibat JOIN detail.
-- =========================================================

SELECT
    COUNT(*) AS jumlah_transaksi,
    SUM(p.total_bayar) AS total_pendapatan
FROM pembayaran p
JOIN work_order wo ON wo.id_wo = p.id_wo
WHERE p.status = 'lunas'
  AND wo.status = 'selesai';

-- Rincian pendapatan jasa dan suku cadang dihitung terpisah.
SELECT
    (SELECT COALESCE(SUM(dj.subtotal), 0)
     FROM detail_jasa dj
     JOIN work_order wo ON wo.id_wo = dj.id_wo
     WHERE wo.status = 'selesai') AS pendapatan_jasa,
    (SELECT COALESCE(SUM(ds.subtotal), 0)
     FROM detail_suku_cadang ds
     JOIN work_order wo ON wo.id_wo = ds.id_wo
     WHERE wo.status = 'selesai') AS pendapatan_suku_cadang;
