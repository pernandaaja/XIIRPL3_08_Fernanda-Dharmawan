-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 11, 2025 at 04:02 AM
-- Server version: 8.0.30
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `dbjurnalcar`
--

-- --------------------------------------------------------

--
-- Table structure for table `tbdatacar`
--

CREATE TABLE `tbdatacar` (
  `id` int NOT NULL,
  `no_car` varchar(20) DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `masalah` varchar(50) DEFAULT NULL,
  `deskripsi` text,
  `tgl_diajukan` datetime DEFAULT NULL,
  `ditugaskan_id` int DEFAULT NULL,
  `tgl_ditugaskan` datetime DEFAULT NULL,
  `penyebab` text,
  `koreksi` text,
  `tindakan_korektif` text,
  `efektif` enum('Iya','Tidak') DEFAULT NULL,
  `bukti_efektifitas` varchar(200) DEFAULT NULL,
  `status` enum('Open','In Progress','Closed','Rejected') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT 'Open',
  `tgl_selesai` datetime DEFAULT NULL,
  `alasan_reject` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tbdatacar`
--

INSERT INTO `tbdatacar` (`id`, `no_car`, `department_id`, `user_id`, `masalah`, `deskripsi`, `tgl_diajukan`, `ditugaskan_id`, `tgl_ditugaskan`, `penyebab`, `koreksi`, `tindakan_korektif`, `efektif`, `bukti_efektifitas`, `status`, `tgl_selesai`, `alasan_reject`) VALUES
(32, '25/MKT/001', 1, 4, 'Harga Fuel Additive', 'Marketing membuat penawaran harga Fuel Additive menggunakan harga lama sehingga harga yang dikirim ke klien salah.', '2025-11-23 10:51:57', 12, '2025-11-23 11:24:40', 'Tim marketing tidak mendapat update harga terbaru dari procurement.', 'Penawaran langsung direvisi dan dikirim ulang ke klien.', '- Membuat folder “Harga Terbaru” yang hanya berisi harga valid.\r\n- Semua perubahan harga wajib diberi tanggal dan disetujui oleh supervisor.\r\n- Marketing wajib cek folder sebelum membuat penawaran.', 'Iya', 'Tidak ada lagi pengiriman harga yang salah dalam 3 bulan terakhir.', 'Closed', '2025-11-23 11:47:24', NULL),
(33, '25/MKT/002', 1, 4, 'Presentasi Wellhead Equipment', 'Marketing melakukan presentasi Wellhead Equipment namun informasi teknis tidak lengkap, membuat klien ragu.', '2025-11-23 10:58:03', 12, '2025-11-23 11:00:38', 'Marketing tidak berkoordinasi dengan engineering sebelum meeting.', 'Marketing langsung mengirim presentasi revisi dan tambahan data melalui email.', '- SOP baru: setiap presentasi produk harus dicek engineering.\r\n- Checklist materi presentasi dibuat (fitur, spesifikasi, sertifikasi, HSE).\r\n- Sesi meeting persiapan 1 hari sebelum presentasi.', 'Iya', '3 presentasi berikutnya berjalan lancar dan klien menyatakan informasinya lengkap.', 'Closed', '2025-11-23 11:20:29', NULL),
(34, '25/MKT/003', 1, 4, 'Brosur dan Katalog', 'Brosur dan katalog produk migas terlihat kusut dan lembab sebelum digunakan ke klien.', '2025-11-23 10:59:11', 12, '2025-11-23 11:00:32', 'Penyimpanan brosur tidak di tempat kering dan tidak diberi wadah khusus.', 'Brosur yang rusak dibuang dan dicetak ulang.', '- Menyediakan lemari penyimpanan kedap udara untuk dokumen promosi.\r\n- Menggunakan folder/bag kertas khusus untuk melindungi brosur.\r\n- Mengecek kondisi brosur tiap minggu.', 'Iya', 'Dokumen promosi tetap rapi dan tidak rusak selama 3 bulan pemeriksaan.', 'Closed', '2025-11-23 11:49:14', NULL),
(43, '25/MKT/004', 1, 4, 'test', 'test', '2025-11-30 16:07:18', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Open', NULL, NULL),
(44, '25/MKT/005', 1, 4, 'test1', 'test1', '2025-11-30 16:07:33', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Rejected', '2025-11-30 16:07:55', 'test'),
(45, '25/LOG/001', 2, 5, 'oke', 'oke', '2025-12-02 10:11:38', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Open', NULL, NULL),
(46, '25/LOG/002', 2, 5, 'faiz', 'faiz', '2025-12-02 10:46:03', NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Open', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tbdepartment`
--

CREATE TABLE `tbdepartment` (
  `id` int NOT NULL,
  `nama_dept` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `kode_dept` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tbdepartment`
--

INSERT INTO `tbdepartment` (`id`, `nama_dept`, `kode_dept`) VALUES
(1, 'Marketing', 'MKT'),
(2, 'Logistic', 'LOG'),
(3, 'Service', 'SVC'),
(5, 'Purchasing', 'PRC'),
(6, 'PPIC', 'PPC'),
(8, 'HRGA', 'HR'),
(9, 'Production', 'PRD'),
(10, 'HSSE', 'HSE'),
(11, 'Quality Control', 'QC');

-- --------------------------------------------------------

--
-- Table structure for table `tbuser`
--

CREATE TABLE `tbuser` (
  `id` int NOT NULL,
  `username` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `password` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL,
  `department_id` int DEFAULT NULL,
  `role` enum('user','admin','auditee') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT 'user',
  `status_auditee` enum('tersedia','sibuk') CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `tbuser`
--

INSERT INTO `tbuser` (`id`, `username`, `password`, `department_id`, `role`, `status_auditee`) VALUES
(1, 'Admin', 'admin123', NULL, 'admin', NULL),
(4, 'Fernanda', '12345', 1, 'user', NULL),
(5, 'Fais', '22222', 2, 'user', NULL),
(12, 'Raihan', '11111', 1, 'auditee', 'tersedia'),
(13, 'Ezar', '12345', 6, 'user', NULL),
(16, 'Panji', '111111', 11, 'auditee', 'tersedia'),
(17, 'Fahri', '33333', 10, 'auditee', 'tersedia'),
(18, 'Damar', '00000', 8, 'auditee', 'tersedia'),
(19, 'Dimas', '22222', 3, 'auditee', 'tersedia'),
(20, 'Rendy', '3333', 11, 'user', NULL),
(21, 'Yuda', '55555', 5, 'user', NULL),
(24, 'Fikho', '44444', 6, 'user', NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `tbdatacar`
--
ALTER TABLE `tbdatacar`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_car_user` (`user_id`),
  ADD KEY `fk_car_teknisi` (`ditugaskan_id`),
  ADD KEY `fk_car_department` (`department_id`);

--
-- Indexes for table `tbdepartment`
--
ALTER TABLE `tbdepartment`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nama_dept` (`nama_dept`);

--
-- Indexes for table `tbuser`
--
ALTER TABLE `tbuser`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_user_department` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `tbdatacar`
--
ALTER TABLE `tbdatacar`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `tbdepartment`
--
ALTER TABLE `tbdepartment`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `tbuser`
--
ALTER TABLE `tbuser`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `tbdatacar`
--
ALTER TABLE `tbdatacar`
  ADD CONSTRAINT `fk_car_department` FOREIGN KEY (`department_id`) REFERENCES `tbdepartment` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_car_teknisi` FOREIGN KEY (`ditugaskan_id`) REFERENCES `tbuser` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
  ADD CONSTRAINT `fk_car_user` FOREIGN KEY (`user_id`) REFERENCES `tbuser` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;

--
-- Constraints for table `tbuser`
--
ALTER TABLE `tbuser`
  ADD CONSTRAINT `fk_user_department` FOREIGN KEY (`department_id`) REFERENCES `tbdepartment` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
