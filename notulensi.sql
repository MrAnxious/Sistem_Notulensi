-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 16, 2025 at 06:27 AM
-- Server version: 10.4.28-MariaDB
-- PHP Version: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `notulensi`
--

-- --------------------------------------------------------

--
-- Table structure for table `jadwal_rapat`
--

CREATE TABLE `jadwal_rapat` (
  `id` int(11) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `tanggal` date NOT NULL,
  `waktu_mulai` time NOT NULL,
  `waktu_selesai` time NOT NULL,
  `tempat` varchar(100) NOT NULL,
  `status` enum('dijadwalkan','berlangsung','selesai','dibatalkan') DEFAULT 'dijadwalkan',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `target_peserta` enum('karyawan','kepala_kantor','semua') DEFAULT 'semua'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `jadwal_rapat`
--

INSERT INTO `jadwal_rapat` (`id`, `judul`, `deskripsi`, `tanggal`, `waktu_mulai`, `waktu_selesai`, `tempat`, `status`, `created_by`, `created_at`, `updated_at`, `target_peserta`) VALUES
(1, 'Rapat Internal Administrasi', 'Pembahasan kelengkapan arsip dan administrasi surat-menyurat kantor. (Karyawan Administrasi)', '2025-12-13', '08:00:00', '09:30:00', 'Ruang TU', 'selesai', 1, '2025-07-11 13:49:55', '2025-12-09 11:26:15', 'karyawan'),
(3, 'Undangan Pengukuran di Kel.Kaliwungu', 'permohonan pengukuran yang diajukan oleh Aila dengan nomor berkas xxxx bersama karyawan bag. pengukuran.', '2025-11-03', '14:00:00', '15:00:00', 'Di Lokasi', 'dijadwalkan', 1, '2025-11-03 07:29:46', '2025-11-03 07:29:46', 'semua'),
(4, 'Evaluasi Pelayanan Pertanahan', 'Evaluasi pelayanan sertifikasi tanah dan pengaduan masyarakat bulan berjalan. (Hanya Kepala Seksi & Kepala Kantor)', '2025-12-20', '22:00:00', '12:00:00', 'Aula Kantor Pertanahan Kudus', 'dijadwalkan', 1, '2025-11-04 08:55:12', '2025-12-09 11:24:13', 'semua'),
(5, 'Rapat Koordinasi Bulanan', 'Pembahasan laporan kinerja bulanan dan evaluasi target kerja masing-masing seksi.', '2025-12-15', '21:00:00', '23:30:00', 'Ruang Rapat Utama Kantor ATR/BPN Kudus', 'dijadwalkan', 1, '2025-12-09 06:56:23', '2025-12-09 11:21:56', 'semua'),
(6, 'Tindak Lanjut Pengaduan Masyarakat', 'Pembahasan laporan pengaduan masyarakat dan penentuan langkah tindak lanjut. (Kepala Kantor & Tim Pengaduan)', '2025-12-11', '20:00:00', '21:00:00', 'Ruang Kepala Kantor', 'dijadwalkan', 1, '2025-12-09 11:29:40', '2025-12-09 11:29:40', 'semua'),
(8, 'Rapat Penutupan Bulan', 'Rekap akhir kegiatan dan laporan kinerja bulan Februari.', '2025-12-22', '03:00:00', '05:00:00', 'Ruang Rapat Utama', 'dijadwalkan', 1, '2025-12-09 11:33:44', '2025-12-09 11:33:44', 'semua'),
(9, 'Rapat Penyelesaian Sengketa Tanah', 'Pembahasan kasus sengketa tanah dan langkah penyelesaiannya. (Tim Sengketa & Kepala Kantor)', '2025-12-19', '10:00:00', '12:30:00', 'Ruang Mediasi', 'dijadwalkan', 1, '2025-12-09 11:35:36', '2025-12-09 11:35:36', 'semua'),
(10, 'Arahan Kepala Kantor', 'Arahan langsung Kepala Kantor terkait disiplin kerja dan peningkatan pelayanan publik.', '2025-12-18', '09:00:00', '10:30:00', 'Aula Kantor Pertanahan Kudus', 'dijadwalkan', 1, '2025-12-09 11:37:50', '2025-12-11 13:19:24', 'semua'),
(11, 'Evaluasi Bersama Kepala Kantor', 'Evaluasi kinerja bulanan dipimpin langsung oleh Kepala Kantor. (Kepala Seksi, Kepala Subbag, & Kepala Kantor)', '2025-12-16', '08:00:00', '09:00:00', 'Ruang Kepala Kantor', 'dijadwalkan', 1, '2025-12-09 11:39:53', '2025-12-09 11:39:53', 'semua'),
(13, 'Koordinasi dengan ATR Kanwil', 'Pembahasan revisi pedoman sertifikasi.', '2025-12-12', '09:00:00', '10:00:00', 'Ruang Rapat Kepala Kantor Pertanahan Kanwil ATR/BPN Provinsi', 'dijadwalkan', 1, '2025-12-11 13:23:44', '2025-12-11 13:23:44', 'kepala_kantor');

-- --------------------------------------------------------

--
-- Table structure for table `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `pengumuman_id` int(11) DEFAULT NULL,
  `jadwal_id` int(11) DEFAULT NULL,
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `status` enum('belum_dibaca','sudah_dibaca') DEFAULT 'belum_dibaca',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `pengumuman_id`, `jadwal_id`, `judul`, `pesan`, `status`, `created_at`) VALUES
(1, 2, NULL, 1, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Investor\' telah ditambahkan pada 2025-07-13', 'sudah_dibaca', '2025-07-11 13:49:55'),
(2, 3, NULL, 1, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Investor\' telah ditambahkan pada 2025-07-13', 'belum_dibaca', '2025-07-11 13:49:55'),
(5, 2, NULL, 1, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Investor\' telah diperbarui pada 2025-07-13', 'sudah_dibaca', '2025-10-06 04:41:41'),
(6, 3, NULL, 1, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Investor\' telah diperbarui pada 2025-07-13', 'belum_dibaca', '2025-10-06 04:41:41'),
(7, 2, NULL, 1, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Investor\' telah diperbarui pada 2025-07-13', 'sudah_dibaca', '2025-10-06 04:41:49'),
(8, 3, NULL, 1, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Investor\' telah diperbarui pada 2025-07-13', 'belum_dibaca', '2025-10-06 04:41:49'),
(10, 3, 2, NULL, 'Pengumuman Baru', 'Pengumuman baru: rapat pengadaan', 'sudah_dibaca', '2025-10-06 04:44:57'),
(11, 2, 2, NULL, 'Pengumuman Baru', 'Pengumuman baru: rapat pengadaan', 'sudah_dibaca', '2025-10-06 04:44:57'),
(12, 3, 3, NULL, 'Pengumuman Baru', 'Pengumuman baru: testing', 'belum_dibaca', '2025-10-06 05:17:52'),
(13, 2, 3, NULL, 'Pengumuman Baru', 'Pengumuman baru: testing', 'sudah_dibaca', '2025-10-06 05:17:52'),
(18, 2, NULL, 3, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Undangan Pengukuran di Kel.Kaliwungu\' telah ditambahkan pada 2025-11-03', 'sudah_dibaca', '2025-11-03 07:29:46'),
(19, 3, NULL, 3, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Undangan Pengukuran di Kel.Kaliwungu\' telah ditambahkan pada 2025-11-03', 'belum_dibaca', '2025-11-03 07:29:46'),
(20, 2, NULL, 4, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'mm\' telah ditambahkan pada 2025-11-05', 'sudah_dibaca', '2025-11-04 08:55:12'),
(21, 2, NULL, 4, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'mm\' telah diperbarui pada 2025-11-05', 'sudah_dibaca', '2025-11-04 08:55:24'),
(22, 3, 4, NULL, 'Pengumuman Baru', 'Pengumuman baru: test', 'sudah_dibaca', '2025-11-04 08:56:36'),
(23, 2, 4, NULL, 'Pengumuman Baru', 'Pengumuman baru: test', 'sudah_dibaca', '2025-11-04 08:56:36'),
(24, 2, NULL, 5, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'nyoba duluuu\' telah ditambahkan pada 2025-12-09', 'sudah_dibaca', '2025-12-09 06:56:23'),
(25, 3, NULL, 5, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'nyoba duluuu\' telah ditambahkan pada 2025-12-09', 'belum_dibaca', '2025-12-09 06:56:23'),
(27, 2, NULL, 5, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'nyoba duluuu\' telah diperbarui pada 2025-12-09', 'sudah_dibaca', '2025-12-09 11:13:12'),
(28, 3, NULL, 5, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'nyoba duluuu\' telah diperbarui pada 2025-12-09', 'belum_dibaca', '2025-12-09 11:13:12'),
(30, 2, NULL, 5, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Koordinasi Bulanan\' telah diperbarui pada 2025-12-15', 'sudah_dibaca', '2025-12-09 11:21:56'),
(31, 3, NULL, 5, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Koordinasi Bulanan\' telah diperbarui pada 2025-12-15', 'belum_dibaca', '2025-12-09 11:21:56'),
(32, 5, NULL, 5, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Koordinasi Bulanan\' telah diperbarui pada 2025-12-15', 'sudah_dibaca', '2025-12-09 11:21:56'),
(33, 2, NULL, 4, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Evaluasi Pelayanan Pertanahan\' telah diperbarui pada 2025-12-20', 'sudah_dibaca', '2025-12-09 11:24:13'),
(34, 3, NULL, 4, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Evaluasi Pelayanan Pertanahan\' telah diperbarui pada 2025-12-20', 'belum_dibaca', '2025-12-09 11:24:13'),
(35, 5, NULL, 4, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Evaluasi Pelayanan Pertanahan\' telah diperbarui pada 2025-12-20', 'sudah_dibaca', '2025-12-09 11:24:13'),
(36, 2, NULL, 1, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Rapat Internal Administrasi\' telah diperbarui pada 2025-12-13', 'sudah_dibaca', '2025-12-09 11:26:15'),
(37, 2, NULL, 6, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Tindak Lanjut Pengaduan Masyarakat\' telah ditambahkan pada 2025-12-11', 'sudah_dibaca', '2025-12-09 11:29:40'),
(38, 3, NULL, 6, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Tindak Lanjut Pengaduan Masyarakat\' telah ditambahkan pada 2025-12-11', 'belum_dibaca', '2025-12-09 11:29:40'),
(39, 5, NULL, 6, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Tindak Lanjut Pengaduan Masyarakat\' telah ditambahkan pada 2025-12-11', 'sudah_dibaca', '2025-12-09 11:29:40'),
(43, 2, NULL, 8, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Penutupan Bulan\' telah ditambahkan pada 2025-12-22', 'sudah_dibaca', '2025-12-09 11:33:44'),
(44, 3, NULL, 8, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Penutupan Bulan\' telah ditambahkan pada 2025-12-22', 'belum_dibaca', '2025-12-09 11:33:44'),
(45, 5, NULL, 8, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Penutupan Bulan\' telah ditambahkan pada 2025-12-22', 'sudah_dibaca', '2025-12-09 11:33:44'),
(46, 2, NULL, 9, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Penyelesaian Sengketa Tanah\' telah ditambahkan pada 2025-12-19', 'sudah_dibaca', '2025-12-09 11:35:37'),
(47, 3, NULL, 9, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Penyelesaian Sengketa Tanah\' telah ditambahkan pada 2025-12-19', 'belum_dibaca', '2025-12-09 11:35:37'),
(48, 5, NULL, 9, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Rapat Penyelesaian Sengketa Tanah\' telah ditambahkan pada 2025-12-19', 'sudah_dibaca', '2025-12-09 11:35:37'),
(49, 2, NULL, 10, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Arahan Kepala Kantor\' telah ditambahkan pada 2025-12-18', 'sudah_dibaca', '2025-12-09 11:37:50'),
(50, 3, NULL, 10, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Arahan Kepala Kantor\' telah ditambahkan pada 2025-12-18', 'belum_dibaca', '2025-12-09 11:37:50'),
(51, 5, NULL, 10, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Arahan Kepala Kantor\' telah ditambahkan pada 2025-12-18', 'sudah_dibaca', '2025-12-09 11:37:50'),
(52, 2, NULL, 11, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Evaluasi Bersama Kepala Kantor\' telah ditambahkan pada 2025-12-16', 'sudah_dibaca', '2025-12-09 11:39:53'),
(53, 3, NULL, 11, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Evaluasi Bersama Kepala Kantor\' telah ditambahkan pada 2025-12-16', 'belum_dibaca', '2025-12-09 11:39:53'),
(54, 5, NULL, 11, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Evaluasi Bersama Kepala Kantor\' telah ditambahkan pada 2025-12-16', 'sudah_dibaca', '2025-12-09 11:39:53'),
(62, 2, NULL, 10, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Arahan Kepala Kantor\' telah diperbarui pada 2025-12-18', 'belum_dibaca', '2025-12-11 13:19:24'),
(63, 3, NULL, 10, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Arahan Kepala Kantor\' telah diperbarui pada 2025-12-18', 'belum_dibaca', '2025-12-11 13:19:24'),
(64, 5, NULL, 10, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Arahan Kepala Kantor\' telah diperbarui pada 2025-12-18', 'belum_dibaca', '2025-12-11 13:19:24'),
(65, 6, NULL, 10, 'Jadwal Rapat Diperbarui', 'Jadwal rapat \'Arahan Kepala Kantor\' telah diperbarui pada 2025-12-18', 'belum_dibaca', '2025-12-11 13:19:24'),
(66, 3, NULL, 13, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Koordinasi dengan ATR Kanwil\' telah ditambahkan pada 2025-12-12', 'belum_dibaca', '2025-12-11 13:23:44'),
(67, 5, NULL, 13, 'Jadwal Rapat Baru', 'Jadwal rapat baru \'Koordinasi dengan ATR Kanwil\' telah ditambahkan pada 2025-12-12', 'belum_dibaca', '2025-12-11 13:23:44');

-- --------------------------------------------------------

--
-- Table structure for table `pengumuman`
--

CREATE TABLE `pengumuman` (
  `id` int(11) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `isi` text NOT NULL,
  `prioritas` enum('rendah','sedang','tinggi') DEFAULT 'sedang',
  `status` enum('aktif','nonaktif') DEFAULT 'aktif',
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pengumuman`
--

INSERT INTO `pengumuman` (`id`, `judul`, `isi`, `prioritas`, `status`, `created_by`, `created_at`, `updated_at`) VALUES
(2, 'rapat pengadaan', 'segera dimulaii', 'sedang', 'aktif', 1, '2025-10-06 04:44:57', '2025-10-06 04:44:57'),
(3, 'testing', 'nyoba aja', 'rendah', 'nonaktif', 1, '2025-10-06 05:17:52', '2025-12-09 11:47:43'),
(4, 'test', 'ppkko', 'tinggi', 'aktif', 1, '2025-11-04 08:56:36', '2025-11-04 08:56:36');

-- --------------------------------------------------------

--
-- Table structure for table `peserta_rapat`
--

CREATE TABLE `peserta_rapat` (
  `id` int(11) NOT NULL,
  `jadwal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status_kehadiran` enum('hadir','tidak_hadir','belum_konfirmasi') DEFAULT 'belum_konfirmasi',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `peserta_rapat`
--

INSERT INTO `peserta_rapat` (`id`, `jadwal_id`, `user_id`, `status_kehadiran`, `created_at`) VALUES
(2, 3, 2, 'belum_konfirmasi', '2025-11-03 07:29:46'),
(3, 3, 3, 'belum_konfirmasi', '2025-11-03 07:29:46'),
(4, 4, 2, 'belum_konfirmasi', '2025-11-04 08:55:12'),
(5, 5, 2, 'belum_konfirmasi', '2025-12-09 06:56:23'),
(6, 5, 3, 'belum_konfirmasi', '2025-12-09 06:56:23'),
(8, 6, 2, 'belum_konfirmasi', '2025-12-09 11:29:40'),
(9, 6, 3, 'belum_konfirmasi', '2025-12-09 11:29:40'),
(10, 6, 5, 'belum_konfirmasi', '2025-12-09 11:29:40'),
(14, 8, 2, 'belum_konfirmasi', '2025-12-09 11:33:44'),
(15, 8, 3, 'belum_konfirmasi', '2025-12-09 11:33:44'),
(16, 8, 5, 'belum_konfirmasi', '2025-12-09 11:33:44'),
(17, 9, 2, 'belum_konfirmasi', '2025-12-09 11:35:37'),
(18, 9, 3, 'belum_konfirmasi', '2025-12-09 11:35:37'),
(19, 9, 5, 'belum_konfirmasi', '2025-12-09 11:35:37'),
(20, 10, 2, 'belum_konfirmasi', '2025-12-09 11:37:50'),
(21, 10, 3, 'belum_konfirmasi', '2025-12-09 11:37:50'),
(22, 10, 5, 'belum_konfirmasi', '2025-12-09 11:37:50'),
(23, 11, 2, 'belum_konfirmasi', '2025-12-09 11:39:53'),
(24, 11, 3, 'belum_konfirmasi', '2025-12-09 11:39:53'),
(25, 11, 5, 'belum_konfirmasi', '2025-12-09 11:39:53'),
(28, 13, 3, 'belum_konfirmasi', '2025-12-11 13:23:44'),
(29, 13, 5, 'belum_konfirmasi', '2025-12-11 13:23:44');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','karyawan','kepala_kantor') NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `STATUS` varchar(50) DEFAULT 'aktif'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `nama_lengkap`, `email`, `role`, `created_at`, `updated_at`, `STATUS`) VALUES
(1, 'admin', 'admin123', 'Administrator', 'admin@example.com', 'admin', '2025-07-11 13:46:10', '2025-07-11 13:46:10', 'aktif'),
(2, 'Aila', 'user123', 'Saskia Aila Virda', 'karyawan1@example.com', 'karyawan', '2025-07-11 13:46:10', '2025-12-09 11:40:59', 'aktif'),
(3, 'kepala', 'kepala123', 'Pak Adiv', 'kepala@example.com', 'kepala_kantor', '2025-07-11 13:46:10', '2025-12-09 11:19:46', 'aktif'),
(5, 'Kakan', 'User123', 'Bapak Heri', 'Heri7@gmail.cpm', 'kepala_kantor', '2025-12-09 11:19:15', '2025-12-09 11:43:31', 'aktif'),
(6, 'afilda', 'afilda123', 'afilda maharani', 'afilda4@gmail.com', 'karyawan', '2025-12-11 13:18:36', '2025-12-11 13:18:36', 'aktif');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `jadwal_rapat`
--
ALTER TABLE `jadwal_rapat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `pengumuman_id` (`pengumuman_id`),
  ADD KEY `jadwal_id` (`jadwal_id`);

--
-- Indexes for table `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `peserta_rapat`
--
ALTER TABLE `peserta_rapat`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jadwal_id` (`jadwal_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `jadwal_rapat`
--
ALTER TABLE `jadwal_rapat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=68;

--
-- AUTO_INCREMENT for table `pengumuman`
--
ALTER TABLE `pengumuman`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `peserta_rapat`
--
ALTER TABLE `peserta_rapat`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `jadwal_rapat`
--
ALTER TABLE `jadwal_rapat`
  ADD CONSTRAINT `jadwal_rapat_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD CONSTRAINT `notifikasi_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `notifikasi_ibfk_2` FOREIGN KEY (`pengumuman_id`) REFERENCES `pengumuman` (`id`),
  ADD CONSTRAINT `notifikasi_ibfk_3` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal_rapat` (`id`);

--
-- Constraints for table `pengumuman`
--
ALTER TABLE `pengumuman`
  ADD CONSTRAINT `pengumuman_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `peserta_rapat`
--
ALTER TABLE `peserta_rapat`
  ADD CONSTRAINT `peserta_rapat_ibfk_1` FOREIGN KEY (`jadwal_id`) REFERENCES `jadwal_rapat` (`id`),
  ADD CONSTRAINT `peserta_rapat_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
