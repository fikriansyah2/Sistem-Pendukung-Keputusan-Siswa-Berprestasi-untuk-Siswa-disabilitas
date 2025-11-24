-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Oct 06, 2025 at 03:24 AM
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
-- Database: `db_slbc_terate`
--

-- --------------------------------------------------------

--
-- Table structure for table `bobot`
--

CREATE TABLE `bobot` (
  `id` int NOT NULL,
  `jenis_disabilitas` varchar(100) NOT NULL,
  `bobot_akademik` decimal(5,4) NOT NULL DEFAULT '0.2500',
  `bobot_sosial` decimal(5,4) NOT NULL DEFAULT '0.3000',
  `bobot_lomba` decimal(5,4) NOT NULL DEFAULT '0.1500',
  `bobot_kehadiran` decimal(5,4) NOT NULL DEFAULT '0.3000'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `bobot`
--

INSERT INTO `bobot` (`id`, `jenis_disabilitas`, `bobot_akademik`, `bobot_sosial`, `bobot_lomba`, `bobot_kehadiran`) VALUES
(1, 'ADHD', '0.5500', '0.1000', '0.1000', '0.2500'),
(2, 'Down Sindrom', '0.2500', '0.3000', '0.1500', '0.3000'),
(3, 'Tuna Grahita', '0.1000', '0.1000', '0.1000', '0.7000');

-- --------------------------------------------------------

--
-- Table structure for table `guru`
--

CREATE TABLE `guru` (
  `nip` varchar(50) NOT NULL,
  `nama_guru` varchar(100) DEFAULT NULL,
  `satuan_pendidikan` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','guru') DEFAULT 'guru'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `guru`
--

INSERT INTO `guru` (`nip`, `nama_guru`, `satuan_pendidikan`, `username`, `password`, `role`) VALUES
('00001', 'admin', '-', 'admin', '$2y$10$BwSXwlBoupMN875yAWdmXOjKpL9.EpeWpbYuZohq8cND0CcLp7rSG', 'admin'),
('0739774675230102', 'Rodiah, S.Pd', 'SDLB', 'rodiah', '$2y$10$m3HjhkNPB57a0mqhAlLb9.IB3OHi0kJF7mvuwJoJ5/l9x4LNcJDyC', 'guru'),
('196702081991032003', 'Regina Victoria Dere,M.Pd', 'SDLB', 'regina', '$2y$10$03r4GZ8u.Zvbkigx6imWFO4Q9fZcAgxsZZfbw8sNEhMumcJ/3BCJS', 'guru'),
('197204092005012008', 'Iis Rohayati,S.Pd', 'SDLB', 'iis', '$2y$10$peTNENhJAi3TL6jbGqEGROMV.pkxkWGVG2X.ZlSfjSmz0A8cCSG9.', 'guru'),
('197302272006042009', 'Esmi Sulasmiati,S.Pd', 'SMALB', 'esmi', '$2y$10$AR6PdZMn6j617BRvA4qmJuZSQIH7ADurbeME4P7oWYGeHUvmSd82q', 'guru'),
('2434769670130133', 'M. Fikri Fadillah S.Sn', 'SDLB', 'fikri', '$2y$10$dU.j5O65bs9tE/Og9AD/pOWn4Jm7.Fa20yTt2oWg5S9zGKKerWl1C', 'guru'),
('2560775676230113', 'Iqlima Nurannisa Untung, S.Pd', 'SMPLB', 'iqlima', '$2y$10$kc6QBIW2DZEph3usCHGyLO00SThgNPRcJuSQg72HI8270h46jmfXW', 'guru'),
('3754776677230082', 'Rizka Apta Aprilia Nasution, S.Pd', 'SMALB', 'rizka', '$2y$10$gj/5HFwxiZaa5d286jKVR.tFxCsPuUVHzQmQBuywo7NYHVJS8s2MS', 'guru'),
('6146775676230143', 'Nur Aini Eka Hanifah, S.Pd', 'SMPSLB', 'nur', '$2y$10$ZtFmnixwCl0srj.aME2z6uOYLQEN7.ImctHtDJLMk9nsrbJoP50bK', 'guru'),
('7561748650200023', 'Maman Lukman, S.Pd', 'SMPLB', 'lukman', '$2y$10$DiRTlDKIOgvQZjQiACHnM.TDYwyTf2eEoUQTi2A45WCBhuQOR9Y8m', 'guru'),
('8340768669130193', 'Iqbal Nur Hasan S.Pd', 'SMPLB', 'iqbal', '$2y$10$QcaeoNCmMslsSRp/fqKj5OOzdHCKfYXvatSlsv1c02/Fo8Wcdx44y', 'guru'),
('8839765666120002', 'Ramdhani,S.Pd', 'SMPLB', 'ramdhani', '$2y$10$LsGssWelhUjTW9B0OFzBT.lQBfiuXc8cH3wt5tHmOplaRZE/jakWa', 'guru');

-- --------------------------------------------------------

--
-- Table structure for table `jenis_disabilitas`
--

CREATE TABLE `jenis_disabilitas` (
  `jenis_disabilitas` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `jenis_disabilitas`
--

INSERT INTO `jenis_disabilitas` (`jenis_disabilitas`) VALUES
('ADHD'),
('Down Sindrom'),
('Tuna Grahita');

-- --------------------------------------------------------

--
-- Table structure for table `kelas`
--

CREATE TABLE `kelas` (
  `id_kelas` int NOT NULL,
  `nama_kelas` varchar(50) DEFAULT NULL,
  `nip` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kelas`
--

INSERT INTO `kelas` (`id_kelas`, `nama_kelas`, `nip`) VALUES
(2, 'VII SMPLB', '7561748650200023'),
(7, 'II SDLB', '0739774675230102'),
(9, 'IV SDLB', '2434769670130133'),
(10, 'VI SDLB', '197204092005012008'),
(11, 'VIII SMPLB', '8340768669130193'),
(12, 'IX SMPLB', '2560775676230113'),
(13, 'X SMALB', '3754776677230082'),
(16, 'I SDLB  ', '6146775676230143'),
(18, 'XI - XII SMALB', '197302272006042009'),
(20, 'IV SDLB', '8839765666120002'),
(21, 'III SDLB', '196702081991032003');

-- --------------------------------------------------------

--
-- Table structure for table `kelola_nilai`
--

CREATE TABLE `kelola_nilai` (
  `id_nilai` int NOT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `nisn` varchar(20) DEFAULT NULL,
  `nilai_akademik` decimal(5,2) DEFAULT NULL,
  `nilai_sosial` int DEFAULT NULL,
  `konversi_lomba` int DEFAULT NULL,
  `nilai_kehadiran` int DEFAULT NULL,
  `hasil` int NOT NULL,
  `nilai_akademik_asli` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `kelola_nilai`
--

INSERT INTO `kelola_nilai` (`id_nilai`, `nip`, `nisn`, `nilai_akademik`, `nilai_sosial`, `konversi_lomba`, `nilai_kehadiran`, `hasil`, `nilai_akademik_asli`) VALUES
(42, NULL, '0142091212', '5.00', 1, 1, 1, 0, 100),
(43, NULL, '3146186010', '5.00', 1, 1, 1, 0, 100),
(44, NULL, '0143426049', '5.00', 2, 3, 3, 0, 90),
(45, NULL, '0152571010', '5.00', 1, 2, 3, 0, 100);

-- --------------------------------------------------------

--
-- Table structure for table `siswa`
--

CREATE TABLE `siswa` (
  `nisn` varchar(20) NOT NULL,
  `nama_siswa` varchar(100) DEFAULT NULL,
  `id_kelas` int DEFAULT NULL,
  `tahun_ajaran` varchar(9) DEFAULT NULL,
  `jenis_kelamin` enum('Laki-laki','Perempuan') DEFAULT NULL,
  `jenis_disabilitas` varchar(100) DEFAULT NULL,
  `alamat` text,
  `ayah` varchar(100) DEFAULT NULL,
  `ibu` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `siswa`
--

INSERT INTO `siswa` (`nisn`, `nama_siswa`, `id_kelas`, `tahun_ajaran`, `jenis_kelamin`, `jenis_disabilitas`, `alamat`, `ayah`, `ibu`) VALUES
('0116241456', 'Rayi Reymonanda Pamungkas', 10, '2024/2025', 'Laki-laki', 'Tuna Grahita', 'Jl. Cikutra No.201 Blok C No.6 Neglasari', 'Abdul Rozaq', 'Tati Sumartini'),
('0126106895', 'Yuriko Nur Aini', 10, '2024/2025', 'Perempuan', 'Down Sindrom', 'Kp. Jiwanaya RT. 01 RW. 04 Cibeunying', 'Dahri', 'Jamilah'),
('0142091212', 'Alma Naifah Syakirah', 21, '2024/2025', 'Perempuan', 'Down Sindrom', 'Kp. Cibeunying I No. 21 RT.04 RW. 14 Sadang Serang', 'Tisna Senjaya', 'Ani Susanti'),
('0143426049', 'Andra Nurramadhan', 21, '2024/2025', 'Laki-laki', 'Down Sindrom', 'Jl. Natuna No. 43 RT. 13 Rw. 06 Kebon Pisang', 'Bambang Purwanto Atmadji', 'Waya Nurruhyuliawati'),
('0147140031', 'Alifa Naila Putri', 9, '2024/2025', 'Perempuan', 'Tuna Grahita', 'Jl.Gagak GG.Reuma Kidul No.4 RT/RW 002/019 ', 'Arifin Nugraha', 'Fitri'),
('0152571010', 'Febbyan Septa Nurizki', 21, '2024/2025', 'Laki-laki', 'Tuna Grahita', 'Jl. Cigadung Wetan RT. 01 RW. 05', 'Asep Sumawa', 'Rismawati'),
('23070102', 'Muhammad Hafizd', 7, '2024/2025', 'Laki-laki', 'Tuna Grahita', 'Jl. Sekeloa Tengah No. 43 RT. 02 RW. 03 Lebakgede', 'Ahmad', 'Buridah'),
('23070104', 'Adnan Ali Musthafa', 10, '2024/2025', 'Laki-laki', 'Down Sindrom', 'Kp. Lebaksiuh RT. 05 RW.', 'Ilyas', 'Marmah'),
('23070105', 'Putri Al Husna', 10, '2024/2025', 'Perempuan', 'Down Sindrom', 'Bojong Mekar RT. 05 RW. 14 Cigadung', 'Suwarto', 'Darsih'),
('24070101', 'Nauval Trihadi N', 16, '2024/2025', 'Laki-laki', 'Tuna Grahita', 'Jl. Pakar timur RT 04 RW 12 Dago atas Ciburial', 'Dedy  Junaedi', 'Iik Atikah'),
('3145717476', 'Ade Eva Faranissa', 10, '2024/2025', 'Perempuan', 'Tuna Grahita', 'Cibeunying Landeuh No.225 08/04 Kel. Swaluyu Kec. Cibeunying Kaler', '-', 'Maftukha'),
('3146186010', 'Elfanriza Junaryana Putra', 21, '2024/2025', 'Laki-laki', 'ADHD', 'Jl. Sekeloa Timur No. 240 RT. 07 RW. 03 Sekeloa', 'Asep Kurnia Junaryana', 'Aam Aminah'),
('3146742744', 'Adilla Fauziah', 7, '2024/2025', 'Perempuan', 'Down Sindrom', 'Jl. Bojong Kaler No. 234 RT. 05 RW.12 Cigadung ', 'Cecep Rukmana', 'Eem Rohmah'),
('3147697256', 'Fatimah Al Humaria Sidqia', 9, '2024/2025', 'Perempuan', 'Down Sindrom', 'Jl.Sukaresmi IV N0.8A RT/RW 002/005 Lembang', 'Ade Samsudin', 'Risma Farmanti '),
('3156836647', 'Firda Meydadiva', 21, '2024/2025', 'Perempuan', 'Tuna Grahita', 'Jl. Cigadung RT. 04 RW. 05', 'Entis Sutisna', 'Imas Fatimah'),
('3178780408', 'Mutia Kamiila D', 16, '2024/2025', 'Perempuan', 'Down Sindrom', 'Jl. Reuma Tengah 1 No 79 Sadang serang', 'Idih Dedih', 'Tuti Mulyati');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bobot`
--
ALTER TABLE `bobot`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_jenis` (`jenis_disabilitas`);

--
-- Indexes for table `guru`
--
ALTER TABLE `guru`
  ADD PRIMARY KEY (`nip`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `jenis_disabilitas`
--
ALTER TABLE `jenis_disabilitas`
  ADD PRIMARY KEY (`jenis_disabilitas`);

--
-- Indexes for table `kelas`
--
ALTER TABLE `kelas`
  ADD PRIMARY KEY (`id_kelas`),
  ADD KEY `kelas_ibfk_1` (`nip`);

--
-- Indexes for table `kelola_nilai`
--
ALTER TABLE `kelola_nilai`
  ADD PRIMARY KEY (`id_nilai`),
  ADD KEY `kelola_nilai_ibfk_1` (`nip`),
  ADD KEY `kelola_nilai_ibfk_2` (`nisn`);

--
-- Indexes for table `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`nisn`),
  ADD KEY `siswa_ibfk_1` (`id_kelas`),
  ADD KEY `siswa_ibfk_2` (`jenis_disabilitas`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bobot`
--
ALTER TABLE `bobot`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `kelas`
--
ALTER TABLE `kelas`
  MODIFY `id_kelas` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `kelola_nilai`
--
ALTER TABLE `kelola_nilai`
  MODIFY `id_nilai` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bobot`
--
ALTER TABLE `bobot`
  ADD CONSTRAINT `bobot_ibfk_jenis` FOREIGN KEY (`jenis_disabilitas`) REFERENCES `jenis_disabilitas` (`jenis_disabilitas`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `kelas`
--
ALTER TABLE `kelas`
  ADD CONSTRAINT `kelas_ibfk_1` FOREIGN KEY (`nip`) REFERENCES `guru` (`nip`) ON DELETE SET NULL;

--
-- Constraints for table `kelola_nilai`
--
ALTER TABLE `kelola_nilai`
  ADD CONSTRAINT `kelola_nilai_ibfk_1` FOREIGN KEY (`nip`) REFERENCES `guru` (`nip`) ON DELETE SET NULL,
  ADD CONSTRAINT `kelola_nilai_ibfk_2` FOREIGN KEY (`nisn`) REFERENCES `siswa` (`nisn`) ON DELETE SET NULL;

--
-- Constraints for table `siswa`
--
ALTER TABLE `siswa`
  ADD CONSTRAINT `siswa_ibfk_1` FOREIGN KEY (`id_kelas`) REFERENCES `kelas` (`id_kelas`) ON DELETE SET NULL,
  ADD CONSTRAINT `siswa_ibfk_2` FOREIGN KEY (`jenis_disabilitas`) REFERENCES `jenis_disabilitas` (`jenis_disabilitas`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
