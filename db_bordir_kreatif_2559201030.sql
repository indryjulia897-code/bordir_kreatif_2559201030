-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 27, 2026 at 12:56 PM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_bordir_kreatif_2559201030`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbl_detail_pesanan_030`
--

CREATE TABLE `tbl_detail_pesanan_030` (
  `id_detail_pesanan` varchar(5) NOT NULL,
  `id_pesanan` varchar(5) NOT NULL,
  `id_layanan` varchar(5) NOT NULL,
  `jumlah` int(11) NOT NULL,
  `tarif_saat_transaksi` decimal(12,2) NOT NULL,
  `ukuran_bordir` varchar(50) DEFAULT NULL,
  `keterangan` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_kategori_030`
--

CREATE TABLE `tbl_kategori_030` (
  `id_kategori` varchar(5) NOT NULL,
  `nama_kategori` varchar(100) NOT NULL,
  `deskripsi` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_layanan_030`
--

CREATE TABLE `tbl_layanan_030` (
  `id_layanan` varchar(5) NOT NULL,
  `id_kategori` varchar(5) NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `deskripsi` text NOT NULL,
  `tarif` decimal(12,2) NOT NULL,
  `estimasi_pengerjaan` int(11) NOT NULL,
  `status_layanan` enum('Sedia','Tidak tersedia') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pelanggan_030`
--

CREATE TABLE `tbl_pelanggan_030` (
  `id_pelanggan` varchar(5) NOT NULL,
  `nama_pelanggan` varchar(20) NOT NULL,
  `no_hp` varchar(13) NOT NULL,
  `alamat` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pembayaran_030`
--

CREATE TABLE `tbl_pembayaran_030` (
  `id_pembayaran` varchar(5) NOT NULL,
  `id_pesanan` varchar(5) NOT NULL,
  `tanggal_pembayaran` date NOT NULL,
  `metode_pembayaran` enum('Tunai','Transfer','QRIS') NOT NULL,
  `jumlah_bayar` decimal(12,2) NOT NULL,
  `status_pembayaran` enum('Lunas','Belum Lunas') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tbl_pesanan_030`
--

CREATE TABLE `tbl_pesanan_030` (
  `id_pesanan` varchar(5) NOT NULL,
  `id_pelanggan` varchar(5) NOT NULL,
  `tanggal_pesanan` date NOT NULL,
  `tanggal_deadline` date NOT NULL,
  `tanggal_pengambilan` date DEFAULT NULL,
  `jenis_bahan` varchar(100) NOT NULL,
  `catatan_pesanan` text NOT NULL,
  `status_pesanan` enum('Menunggu','Diproses','Selesai','Diambil') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbl_detail_pesanan_030`
--
ALTER TABLE `tbl_detail_pesanan_030`
  ADD PRIMARY KEY (`id_detail_pesanan`),
  ADD KEY `id_pesanan` (`id_pesanan`),
  ADD KEY `id_layanan` (`id_layanan`);

--
-- Indexes for table `tbl_kategori_030`
--
ALTER TABLE `tbl_kategori_030`
  ADD PRIMARY KEY (`id_kategori`);

--
-- Indexes for table `tbl_layanan_030`
--
ALTER TABLE `tbl_layanan_030`
  ADD PRIMARY KEY (`id_layanan`),
  ADD KEY `id_kategori` (`id_kategori`);

--
-- Indexes for table `tbl_pelanggan_030`
--
ALTER TABLE `tbl_pelanggan_030`
  ADD PRIMARY KEY (`id_pelanggan`);

--
-- Indexes for table `tbl_pembayaran_030`
--
ALTER TABLE `tbl_pembayaran_030`
  ADD PRIMARY KEY (`id_pembayaran`),
  ADD KEY `id_pesanan` (`id_pesanan`);

--
-- Indexes for table `tbl_pesanan_030`
--
ALTER TABLE `tbl_pesanan_030`
  ADD PRIMARY KEY (`id_pesanan`),
  ADD KEY `id_pelanggan` (`id_pelanggan`);

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tbl_detail_pesanan_030`
--
ALTER TABLE `tbl_detail_pesanan_030`
  ADD CONSTRAINT `tbl_detail_pesanan_030_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `tbl_pesanan_030` (`id_pesanan`),
  ADD CONSTRAINT `tbl_detail_pesanan_030_ibfk_2` FOREIGN KEY (`id_layanan`) REFERENCES `tbl_layanan_030` (`id_layanan`);

--
-- Constraints for table `tbl_layanan_030`
--
ALTER TABLE `tbl_layanan_030`
  ADD CONSTRAINT `tbl_layanan_030_ibfk_1` FOREIGN KEY (`id_kategori`) REFERENCES `tbl_kategori_030` (`id_kategori`);

--
-- Constraints for table `tbl_pembayaran_030`
--
ALTER TABLE `tbl_pembayaran_030`
  ADD CONSTRAINT `tbl_pembayaran_030_ibfk_1` FOREIGN KEY (`id_pesanan`) REFERENCES `tbl_pesanan_030` (`id_pesanan`);

--
-- Constraints for table `tbl_pesanan_030`
--
ALTER TABLE `tbl_pesanan_030`
  ADD CONSTRAINT `tbl_pesanan_030_ibfk_1` FOREIGN KEY (`id_pelanggan`) REFERENCES `tbl_pelanggan_030` (`id_pelanggan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
