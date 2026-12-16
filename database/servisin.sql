-- Penjelasan: Struktur MySQL Servisin. Primary key membedakan baris dan foreign key menjaga hubungan antartabel.
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 05:43 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `servisin`
--

-- --------------------------------------------------------

--
-- Table structure for table `booking`
--

-- Penjelasan: Membuat tabel booking dengan kolom dan tipe data berikut.
CREATE TABLE `booking` (
  `id_booking` int(11) NOT NULL,
  `id_pelanggan` int(11) NOT NULL,
  `id_motor` int(11) NOT NULL,
  `tanggal_booking` date NOT NULL,
  `keluhan` text NOT NULL,
  `status` enum('menunggu','diterima','dibatalkan','selesai') DEFAULT 'menunggu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `detail_jasa`
--

-- Penjelasan: Membuat tabel detail_jasa dengan kolom dan tipe data berikut.
CREATE TABLE `detail_jasa` (
  `id_detail_jasa` int(11) NOT NULL,
  `id_wo` int(11) NOT NULL,
  `id_jasa` int(11) NOT NULL,
  `qty` int(11) NOT NULL DEFAULT 1,
  `harga` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `detail_suku_cadang`
--

-- Penjelasan: Membuat tabel detail_suku_cadang dengan kolom dan tipe data berikut.
CREATE TABLE `detail_suku_cadang` (
  `id_detail_sparepart` int(11) NOT NULL,
  `id_wo` int(11) NOT NULL,
  `id_suku_cadang` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jasa_servis`
--

-- Penjelasan: Membuat tabel jasa_servis dengan kolom dan tipe data berikut.
CREATE TABLE `jasa_servis` (
  `id_jasa` int(11) NOT NULL,
  `nama_jasa` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(12,2) NOT NULL,
  `status` enum('aktif','tidak_aktif') DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `mekanik`
--

-- Penjelasan: Membuat tabel mekanik dengan kolom dan tipe data berikut.
CREATE TABLE `mekanik` (
  `id_mekanik` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `nama_mekanik` varchar(100) NOT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `status` enum('tersedia','bekerja','tidak_aktif') DEFAULT 'tersedia'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `motor`
--

-- Penjelasan: Membuat tabel motor dengan kolom dan tipe data berikut.
CREATE TABLE `motor` (
  `id_motor` int(11) NOT NULL,
  `id_pelanggan` int(11) NOT NULL,
  `plat_nomor` varchar(15) NOT NULL,
  `merk` varchar(50) NOT NULL,
  `tipe` varchar(50) DEFAULT NULL,
  `tahun` year(4) DEFAULT NULL,
  `warna` varchar(30) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pelanggan`
--

-- Penjelasan: Membuat tabel pelanggan dengan kolom dan tipe data berikut.
CREATE TABLE `pelanggan` (
  `id_pelanggan` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `nama_pelanggan` varchar(100) NOT NULL,
  `no_hp` varchar(20) NOT NULL,
  `alamat` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pembayaran`
--

-- Penjelasan: Membuat tabel pembayaran dengan kolom dan tipe data berikut.
CREATE TABLE `pembayaran` (
  `id_pembayaran` int(11) NOT NULL,
  `id_wo` int(11) NOT NULL,
  `no_nota` varchar(30) NOT NULL,
  `tanggal_bayar` datetime DEFAULT current_timestamp(),
  `total_bayar` decimal(12,2) NOT NULL,
  `metode_pembayaran` enum('tunai','transfer','qris','debit') NOT NULL,
  `status` enum('belum_bayar','lunas') DEFAULT 'belum_bayar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `riwayat_stok`
--

-- Penjelasan: Membuat tabel riwayat_stok dengan kolom dan tipe data berikut.
CREATE TABLE `riwayat_stok` (
  `id_riwayat` int(11) NOT NULL,
  `id_suku_cadang` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `jenis` enum('masuk','keluar','koreksi') NOT NULL,
  `jumlah` int(11) NOT NULL,
  `stok_sebelum` int(11) NOT NULL,
  `stok_sesudah` int(11) NOT NULL,
  `keterangan` text DEFAULT NULL,
  `tanggal` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `suku_cadang`
--

-- Penjelasan: Membuat tabel suku_cadang dengan kolom dan tipe data berikut.
CREATE TABLE `suku_cadang` (
  `id_suku_cadang` int(11) NOT NULL,
  `kode_barang` varchar(30) NOT NULL,
  `nama_barang` varchar(100) NOT NULL,
  `harga` decimal(12,2) NOT NULL,
  `stok` int(11) NOT NULL DEFAULT 0,
  `stok_minimum` int(11) NOT NULL DEFAULT 5,
  `satuan` varchar(20) DEFAULT 'pcs',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

-- Penjelasan: Membuat tabel users dengan kolom dan tipe data berikut.
CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','kasir','mekanik','pelanggan') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `work_order`
--

-- Penjelasan: Membuat tabel work_order dengan kolom dan tipe data berikut.
CREATE TABLE `work_order` (
  `id_wo` int(11) NOT NULL,
  `no_wo` varchar(30) NOT NULL,
  `id_booking` int(11) DEFAULT NULL,
  `id_pelanggan` int(11) NOT NULL,
  `id_motor` int(11) NOT NULL,
  `id_mekanik` int(11) DEFAULT NULL,
  `id_kasir` int(11) DEFAULT NULL,
  `tanggal_masuk` datetime DEFAULT current_timestamp(),
  `tanggal_selesai` datetime DEFAULT NULL,
  `keluhan` text NOT NULL,
  `catatan_pekerjaan` text DEFAULT NULL,
  `status` enum('menunggu','dikerjakan','menunggu_pembayaran','selesai','dibatalkan') DEFAULT 'menunggu',
  `total_jasa` decimal(12,2) DEFAULT 0.00,
  `total_suku_cadang` decimal(12,2) DEFAULT 0.00,
  `total_biaya` decimal(12,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `booking`
--
-- Penjelasan: Menyesuaikan definisi tabel booking.
ALTER TABLE `booking`
  ADD PRIMARY KEY (`id_booking`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `id_motor` (`id_motor`),
  ADD KEY `idx_booking_tanggal` (`tanggal_booking`);

--
-- Indexes for table `detail_jasa`
--
-- Penjelasan: Menyesuaikan definisi tabel detail_jasa.
ALTER TABLE `detail_jasa`
  ADD PRIMARY KEY (`id_detail_jasa`),
  ADD KEY `id_wo` (`id_wo`),
  ADD KEY `id_jasa` (`id_jasa`);

--
-- Indexes for table `detail_suku_cadang`
--
-- Penjelasan: Menyesuaikan definisi tabel detail_suku_cadang.
ALTER TABLE `detail_suku_cadang`
  ADD PRIMARY KEY (`id_detail_sparepart`),
  ADD KEY `id_wo` (`id_wo`),
  ADD KEY `id_suku_cadang` (`id_suku_cadang`);

--
-- Indexes for table `jasa_servis`
--
-- Penjelasan: Menyesuaikan definisi tabel jasa_servis.
ALTER TABLE `jasa_servis`
  ADD PRIMARY KEY (`id_jasa`);

--
-- Indexes for table `mekanik`
--
-- Penjelasan: Menyesuaikan definisi tabel mekanik.
ALTER TABLE `mekanik`
  ADD PRIMARY KEY (`id_mekanik`),
  ADD UNIQUE KEY `id_user` (`id_user`);

--
-- Indexes for table `motor`
--
-- Penjelasan: Menyesuaikan definisi tabel motor.
ALTER TABLE `motor`
  ADD PRIMARY KEY (`id_motor`),
  ADD UNIQUE KEY `plat_nomor` (`plat_nomor`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `idx_motor_plat` (`plat_nomor`);

--
-- Indexes for table `pelanggan`
--
-- Penjelasan: Menyesuaikan definisi tabel pelanggan.
ALTER TABLE `pelanggan`
  ADD PRIMARY KEY (`id_pelanggan`),
  ADD UNIQUE KEY `id_user` (`id_user`);

--
-- Indexes for table `pembayaran`
--
-- Penjelasan: Menyesuaikan definisi tabel pembayaran.
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD UNIQUE KEY `id_wo` (`id_wo`),
  ADD UNIQUE KEY `no_nota` (`no_nota`);

--
-- Indexes for table `riwayat_stok`
--
-- Penjelasan: Menyesuaikan definisi tabel riwayat_stok.
ALTER TABLE `riwayat_stok`
  ADD PRIMARY KEY (`id_riwayat`),
  ADD KEY `id_suku_cadang` (`id_suku_cadang`),
  ADD KEY `id_user` (`id_user`);

--
-- Indexes for table `suku_cadang`
--
-- Penjelasan: Menyesuaikan definisi tabel suku_cadang.
ALTER TABLE `suku_cadang`
  ADD PRIMARY KEY (`id_suku_cadang`),
  ADD UNIQUE KEY `kode_barang` (`kode_barang`),
  ADD KEY `idx_stok_nama` (`nama_barang`);

--
-- Indexes for table `users`
--
-- Penjelasan: Menyesuaikan definisi tabel users.
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `work_order`
--
-- Penjelasan: Menyesuaikan definisi tabel work_order.
ALTER TABLE `work_order`
  ADD PRIMARY KEY (`id_wo`),
  ADD UNIQUE KEY `no_wo` (`no_wo`),
  ADD KEY `id_booking` (`id_booking`),
  ADD KEY `id_pelanggan` (`id_pelanggan`),
  ADD KEY `id_motor` (`id_motor`),
  ADD KEY `id_mekanik` (`id_mekanik`),
  ADD KEY `id_kasir` (`id_kasir`),
  ADD KEY `idx_wo_status` (`status`),
  ADD KEY `idx_wo_tanggal` (`tanggal_masuk`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `booking`
--
-- Penjelasan: Menyesuaikan definisi tabel booking.
ALTER TABLE `booking`
  MODIFY `id_booking` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_jasa`
--
-- Penjelasan: Menyesuaikan definisi tabel detail_jasa.
ALTER TABLE `detail_jasa`
  MODIFY `id_detail_jasa` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `detail_suku_cadang`
--
-- Penjelasan: Menyesuaikan definisi tabel detail_suku_cadang.
ALTER TABLE `detail_suku_cadang`
  MODIFY `id_detail_sparepart` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jasa_servis`
--
-- Penjelasan: Menyesuaikan definisi tabel jasa_servis.
ALTER TABLE `jasa_servis`
  MODIFY `id_jasa` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `mekanik`
--
-- Penjelasan: Menyesuaikan definisi tabel mekanik.
ALTER TABLE `mekanik`
  MODIFY `id_mekanik` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `motor`
--
-- Penjelasan: Menyesuaikan definisi tabel motor.
ALTER TABLE `motor`
  MODIFY `id_motor` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pelanggan`
--
-- Penjelasan: Menyesuaikan definisi tabel pelanggan.
ALTER TABLE `pelanggan`
  MODIFY `id_pelanggan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pembayaran`
--
-- Penjelasan: Menyesuaikan definisi tabel pembayaran.
ALTER TABLE `pembayaran`
  MODIFY `id_pembayaran` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riwayat_stok`
--
-- Penjelasan: Menyesuaikan definisi tabel riwayat_stok.
ALTER TABLE `riwayat_stok`
  MODIFY `id_riwayat` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `suku_cadang`
--
-- Penjelasan: Menyesuaikan definisi tabel suku_cadang.
ALTER TABLE `suku_cadang`
  MODIFY `id_suku_cadang` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
-- Penjelasan: Menyesuaikan definisi tabel users.
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `work_order`
--
-- Penjelasan: Menyesuaikan definisi tabel work_order.
ALTER TABLE `work_order`
  MODIFY `id_wo` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `booking`
--
-- Penjelasan: Menyesuaikan definisi tabel booking.
ALTER TABLE `booking`
  ADD CONSTRAINT `booking_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`),
  ADD CONSTRAINT `booking_ibfk_2` FOREIGN KEY (`id_motor`) REFERENCES `motor` (`id_motor`);

--
-- Constraints for table `detail_jasa`
--
-- Penjelasan: Menyesuaikan definisi tabel detail_jasa.
ALTER TABLE `detail_jasa`
  ADD CONSTRAINT `detail_jasa_ibfk_1` FOREIGN KEY (`id_wo`) REFERENCES `work_order` (`id_wo`),
  ADD CONSTRAINT `detail_jasa_ibfk_2` FOREIGN KEY (`id_jasa`) REFERENCES `jasa_servis` (`id_jasa`);

--
-- Constraints for table `detail_suku_cadang`
--
-- Penjelasan: Menyesuaikan definisi tabel detail_suku_cadang.
ALTER TABLE `detail_suku_cadang`
  ADD CONSTRAINT `detail_suku_cadang_ibfk_1` FOREIGN KEY (`id_wo`) REFERENCES `work_order` (`id_wo`),
  ADD CONSTRAINT `detail_suku_cadang_ibfk_2` FOREIGN KEY (`id_suku_cadang`) REFERENCES `suku_cadang` (`id_suku_cadang`);

--
-- Constraints for table `mekanik`
--
-- Penjelasan: Menyesuaikan definisi tabel mekanik.
ALTER TABLE `mekanik`
  ADD CONSTRAINT `mekanik_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `motor`
--
-- Penjelasan: Menyesuaikan definisi tabel motor.
ALTER TABLE `motor`
  ADD CONSTRAINT `motor_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`);

--
-- Constraints for table `pelanggan`
--
-- Penjelasan: Menyesuaikan definisi tabel pelanggan.
ALTER TABLE `pelanggan`
  ADD CONSTRAINT `pelanggan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `pembayaran`
--
-- Penjelasan: Menyesuaikan definisi tabel pembayaran.
ALTER TABLE `pembayaran`
  ADD CONSTRAINT `pembayaran_ibfk_1` FOREIGN KEY (`id_wo`) REFERENCES `work_order` (`id_wo`);

--
-- Constraints for table `riwayat_stok`
--
-- Penjelasan: Menyesuaikan definisi tabel riwayat_stok.
ALTER TABLE `riwayat_stok`
  ADD CONSTRAINT `riwayat_stok_ibfk_1` FOREIGN KEY (`id_suku_cadang`) REFERENCES `suku_cadang` (`id_suku_cadang`),
  ADD CONSTRAINT `riwayat_stok_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id_user`);

--
-- Constraints for table `work_order`
--
-- Penjelasan: Menyesuaikan definisi tabel work_order.
ALTER TABLE `work_order`
  ADD CONSTRAINT `work_order_ibfk_1` FOREIGN KEY (`id_booking`) REFERENCES `booking` (`id_booking`),
  ADD CONSTRAINT `work_order_ibfk_2` FOREIGN KEY (`id_pelanggan`) REFERENCES `pelanggan` (`id_pelanggan`),
  ADD CONSTRAINT `work_order_ibfk_3` FOREIGN KEY (`id_motor`) REFERENCES `motor` (`id_motor`),
  ADD CONSTRAINT `work_order_ibfk_4` FOREIGN KEY (`id_mekanik`) REFERENCES `mekanik` (`id_mekanik`),
  ADD CONSTRAINT `work_order_ibfk_5` FOREIGN KEY (`id_kasir`) REFERENCES `users` (`id_user`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
