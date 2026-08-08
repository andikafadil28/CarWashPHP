-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Aug 07, 2026 at 06:41 AM
-- Server version: 8.0.30
-- PHP Version: 8.3.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `carwashapp`
--

-- --------------------------------------------------------

--
-- Table structure for table `tb_bayar`
--

CREATE TABLE `tb_bayar` (
  `id_bayar` bigint NOT NULL,
  `nominal_uang` double NOT NULL,
  `jumlah_bayar` double NOT NULL,
  `ppn` double NOT NULL,
  `nominal_pt` double NOT NULL,
  `nominal_karyawan` double NOT NULL,
  `nominal_operasional` double NOT NULL DEFAULT '0',
  `diskon` double NOT NULL,
  `waktu_bayar` timestamp NOT NULL,
  `kode_order_bayar` bigint NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_bayar`
--

INSERT INTO `tb_bayar` (`id_bayar`, `nominal_uang`, `jumlah_bayar`, `ppn`, `nominal_pt`, `nominal_karyawan`, `nominal_operasional`, `diskon`, `waktu_bayar`, `kode_order_bayar`) VALUES
(2607011800239, 55500, 55500, 5500, 25000, 10000, 15000, 0, '2026-07-01 11:05:12', 2607011800239);

-- --------------------------------------------------------

--
-- Table structure for table `tb_list_order`
--

CREATE TABLE `tb_list_order` (
  `id_list_order` bigint NOT NULL,
  `tarif` int NOT NULL,
  `kode_order` bigint NOT NULL,
  `jumlah` int NOT NULL,
  `catatan_order` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_list_order`
--

INSERT INTO `tb_list_order` (`id_list_order`, `tarif`, `kode_order`, `jumlah`, `catatan_order`, `status`) VALUES
(8, 7, 2607011800239, 1, '', 'Lunas');

-- --------------------------------------------------------

--
-- Table structure for table `tb_order`
--

CREATE TABLE `tb_order` (
  `id_order` bigint NOT NULL,
  `kasir` bigint NOT NULL,
  `pelanggan` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `jenis_Kendaraan` varchar(100) NOT NULL,
  `ukuran_kendaraan` varchar(100) NOT NULL,
  `no_Kendaraan` varchar(50) NOT NULL,
  `waktu_order` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `catatan` varchar(250) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_order`
--

INSERT INTO `tb_order` (`id_order`, `kasir`, `pelanggan`, `jenis_Kendaraan`, `ukuran_kendaraan`, `no_Kendaraan`, `waktu_order`, `catatan`) VALUES
(2607011800239, 1, '1', 'Mobil', 'Besar', 'AB 1991 AS', '2026-07-01 11:00:50', ''),
(2607021018434, 1, 'HRV', 'Mobil', 'Sedang', 'B1897VKI', '2026-07-02 03:20:11', '');

-- --------------------------------------------------------

--
-- Table structure for table `tb_tarif`
--

CREATE TABLE `tb_tarif` (
  `id` int NOT NULL,
  `nama_tarif` varchar(100) NOT NULL,
  `keterangan_tarif` varchar(500) NOT NULL,
  `bill_PT` double NOT NULL,
  `bill_Karyawan` double NOT NULL,
  `bill_Operasional` double NOT NULL,
  `bill_Tarif` double NOT NULL,
  `jenis_Kendaraan` varchar(100) NOT NULL,
  `ukuran_Kendaraan` varchar(100) NOT NULL,
  `status` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tb_tarif`
--

INSERT INTO `tb_tarif` (`id`, `nama_tarif`, `keterangan_tarif`, `bill_PT`, `bill_Karyawan`, `bill_Operasional`, `bill_Tarif`, `jenis_Kendaraan`, `ukuran_Kendaraan`, `status`) VALUES
(7, 'test', 'tes', 25000, 10000, 15000, 50000, 'Mobil', 'Besar', 1),
(8, 'Cuci Premium', 'diangkat hidrolix ', 39000, 15000, 6000, 60000, 'Mobil', 'Sedang', 1);

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `id` bigint NOT NULL,
  `username` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci NOT NULL,
  `password` varchar(100) NOT NULL,
  `status` int NOT NULL,
  `level` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`id`, `username`, `password`, `status`, `level`) VALUES
(1, 'admin', '$2y$10$MXuPM0yqLT5p7arSV4rJzOTEc7w0U6RhRFqB.vN..V.Ca1Tl.rwaO', 1, 1),
(3, 'kasir', '$2y$10$iHpAqRwUJ4tmvNUg7lOzBeEEfR1xY5FDg5TXQlYFokvAGQ8lwRpnq', 1, 0),
(4, 'wast', '$2y$10$np.qiGFdPpk1hh6kdU.Z6uZKU1g9ZM000FBksdzo9YZBUO4vHYz/.', 1, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tb_bayar`
--
ALTER TABLE `tb_bayar`
  ADD KEY `id_bayar` (`id_bayar`);

--
-- Indexes for table `tb_list_order`
--
ALTER TABLE `tb_list_order`
  ADD PRIMARY KEY (`id_list_order`),
  ADD KEY `tarif` (`tarif`),
  ADD KEY `kode_order` (`kode_order`);

--
-- Indexes for table `tb_order`
--
ALTER TABLE `tb_order`
  ADD PRIMARY KEY (`id_order`),
  ADD KEY `kasir` (`kasir`);

--
-- Indexes for table `tb_tarif`
--
ALTER TABLE `tb_tarif`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tb_list_order`
--
ALTER TABLE `tb_list_order`
  MODIFY `id_list_order` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tb_tarif`
--
ALTER TABLE `tb_tarif`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `id` bigint NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tb_bayar`
--
ALTER TABLE `tb_bayar`
  ADD CONSTRAINT `tb_bayar_ibfk_1` FOREIGN KEY (`id_bayar`) REFERENCES `tb_order` (`id_order`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `tb_list_order`
--
ALTER TABLE `tb_list_order`
  ADD CONSTRAINT `tb_list_order_ibfk_1` FOREIGN KEY (`tarif`) REFERENCES `tb_tarif` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `tb_list_order_ibfk_2` FOREIGN KEY (`kode_order`) REFERENCES `tb_order` (`id_order`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `tb_order`
--
ALTER TABLE `tb_order`
  ADD CONSTRAINT `tb_order_ibfk_1` FOREIGN KEY (`kasir`) REFERENCES `user` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
