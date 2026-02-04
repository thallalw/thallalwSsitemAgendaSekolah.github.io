-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 06 Des 2025 pada 04.11
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `jadwal_kegiatan_sekolah`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `agenda_sekolah`
--

CREATE TABLE `agenda_sekolah` (
  `id_agenda` int(11) NOT NULL,
  `id_panitia` int(11) NOT NULL,
  `nama_agenda` varchar(255) NOT NULL,
  `tanggal_agenda` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `deskripsi_agenda` text DEFAULT NULL,
  `gambar_agenda` varchar(255) DEFAULT 'uploads/default.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bagan_pertandingan`
--

CREATE TABLE `bagan_pertandingan` (
  `id_bagan` int(11) NOT NULL,
  `id_kegiatan` int(11) NOT NULL,
  `path_gambar_bagan` varchar(255) NOT NULL,
  `deskripsi_bagan` text DEFAULT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `kegiatan`
--

CREATE TABLE `kegiatan` (
  `id_kegiatan` int(11) NOT NULL,
  `id_panitia` int(11) DEFAULT NULL,
  `nama_kegiatan` varchar(255) NOT NULL,
  `tanggal` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `gambar` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `kegiatan`
--

INSERT INTO `kegiatan` (`id_kegiatan`, `id_panitia`, `nama_kegiatan`, `tanggal`, `tanggal_selesai`, `deskripsi`, `gambar`) VALUES
(2, 1, 'LOMBA FUTSAL', '2025-12-04', '2025-12-26', 'Turnamen futsal antar kelas untuk meningkatkan sportivitas dan kebersamaan kalo menang bisa dapat laptop', 'uploads/1764202427_Screenshot (194).png'),
(3, 1, 'LOMBA MENGGAMBAR', '2025-12-02', NULL, 'Lomba menggambar dengan tema \\\"Lingkungan Sekolahku\\\" untuk mengembangkan kreativitas siswa', 'uploads/1760671268_gambar.jpg'),
(4, 1, 'MEMBACA PUISI', '2025-12-03', NULL, 'Lomba membaca puisi dengan ekspresi dan penjiwaan yang mendalam', 'uploads/1760671258_puisi.jpg'),
(11, 2, 'Volly', '2025-11-13', NULL, 'Main bersama membangun sinergi jangan jatuh bola nya unggulkan point dari lawan mu!!', 'uploads/1762950352_volly.png'),
(14, 1, 'Lomba Basket', '2025-12-30', '2026-01-30', 'Main Bersama Membangun tim', 'uploads/1764202321_osissmk1.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_aktivitas`
--

CREATE TABLE `log_aktivitas` (
  `id_log` int(11) NOT NULL,
  `id_panitia` int(11) NOT NULL,
  `aksi` varchar(100) NOT NULL,
  `deskripsi_log` text NOT NULL,
  `timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_aktivitas`
--

INSERT INTO `log_aktivitas` (`id_log`, `id_panitia`, `aksi`, `deskripsi_log`, `timestamp`) VALUES
(2, 1, 'Tambah Classmeet', 'Menambahkan kegiatan: Lomba Basket', '2025-11-25 22:34:33'),
(3, 2, 'Update Classmeet', 'Memperbarui kegiatan: Lomba Basket', '2025-11-26 07:17:50'),
(4, 2, 'Update Classmeet', 'Memperbarui kegiatan: Lomba Basket', '2025-11-26 07:18:00'),
(5, 2, 'Hapus Classmeet', 'Menghapus kegiatan: Lomba Basket', '2025-11-26 19:24:41'),
(6, 1, 'Tambah Classmeet', 'Menambahkan kegiatan: Lomba Basket', '2025-11-27 07:12:01'),
(7, 1, 'Update Classmeet', 'Memperbarui kegiatan: LOMBA FUTSAL', '2025-11-27 07:13:47'),
(8, 1, 'Hapus Agenda', 'Menghapus agenda: Upacara Hari Guru', '2025-11-27 07:23:36'),
(9, 1, 'Hapus Classmeet', 'Menghapus kegiatan: PENTAS SENI', '2025-11-27 07:28:51'),
(10, 2, 'Update Classmeet', 'Memperbarui kegiatan: LOMBA MENGGAMBAR', '2025-11-27 10:16:19');

-- --------------------------------------------------------

--
-- Struktur dari tabel `panitia`
--

CREATE TABLE `panitia` (
  `id_panitia` int(11) NOT NULL,
  `nama_panitia` varchar(100) NOT NULL,
  `password_panitia` varchar(255) NOT NULL,
  `foto_profil` varchar(255) DEFAULT 'profile.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `panitia`
--

INSERT INTO `panitia` (`id_panitia`, `nama_panitia`, `password_panitia`, `foto_profil`) VALUES
(1, 'Tony Stark', 'pengurussmk1', 'uploads/profile_1_1764202218_profile.jpg'),
(2, 'Steve Rogers', 'pengurussmk1', 'uploads/profile_2_1764213323_1762739008_Screenshot 2025-10-20 192828.png'),
(3, 'Natasha Romanoff', 'panitiasmk1', 'profile.jpg'),
(4, 'Bruce Banner', 'panitiasmk1', 'profile.jpg');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemenang_lomba`
--

CREATE TABLE `pemenang_lomba` (
  `id_pemenang` int(11) NOT NULL,
  `id_kegiatan` int(11) NOT NULL,
  `juara_ke` int(11) NOT NULL COMMENT '1, 2, atau 3',
  `id_siswa` int(11) DEFAULT NULL,
  `atau_kelas` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pemenang_lomba`
--

INSERT INTO `pemenang_lomba` (`id_pemenang`, `id_kegiatan`, `juara_ke`, `id_siswa`, `atau_kelas`) VALUES
(2, 2, 1, NULL, 'XI RPL 1');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id_pendaftaran` int(11) NOT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_kegiatan` int(11) DEFAULT NULL,
  `tanggal_daftar` date NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pendaftaran`
--

INSERT INTO `pendaftaran` (`id_pendaftaran`, `id_siswa`, `id_kegiatan`, `tanggal_daftar`, `status`) VALUES
(1, 1, 4, '2025-10-16', 'pending'),
(4, 4, 2, '2025-10-16', 'pending'),
(5, 5, 3, '2025-10-16', 'pending'),
(10, 10, 2, '2025-10-16', 'pending'),
(11, 11, 4, '2025-10-16', 'pending'),
(13, 13, 3, '2025-10-16', 'pending'),
(18, 18, 2, '2025-10-16', 'pending'),
(19, 19, 4, '2025-10-16', 'pending'),
(21, 21, 3, '2025-10-16', 'pending'),
(25, 1, 2, '2025-10-17', 'pending'),
(27, 24, 3, '2025-10-27', 'pending'),
(29, 15, 2, '2025-10-30', 'pending'),
(31, 1, 3, '2025-11-12', 'pending'),
(32, 22, 3, '2025-11-19', 'pending'),
(34, 1, 11, '2025-11-20', 'pending'),
(36, 3, 2, '2025-11-27', 'pending'),
(37, 3, 3, '2025-11-27', 'pending'),
(38, 3, 14, '2025-11-27', 'pending');

-- --------------------------------------------------------

--
-- Struktur dari tabel `siswa`
--

CREATE TABLE `siswa` (
  `id_siswa` int(11) NOT NULL,
  `nama_siswa` varchar(100) NOT NULL,
  `kelas` varchar(50) NOT NULL,
  `password_siswa` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `siswa`
--

INSERT INTO `siswa` (`id_siswa`, `nama_siswa`, `kelas`, `password_siswa`) VALUES
(1, 'Peter Parker', 'X TKJ 1', 'murid123'),
(2, 'Gopal', 'X TKJ 1', 'murid123'),
(3, 'Upin', 'XI RPL 1', 'murid123'),
(4, 'Hangkasa', 'X TKR 1', 'murid123'),
(5, 'Badrol', 'XII RPL 1', 'murid123'),
(6, 'Messi', 'XI AKL 1', 'murid123'),
(7, 'Jaki', 'X TP 1', 'murid123'),
(8, 'Jastin', 'XII TP 1', 'murid123'),
(9, 'Van De Ven', 'X TKJ 2', 'murid123'),
(10, 'Ronaldo', 'XI TKR 1', 'murid123'),
(11, 'Kirana', 'X RPL 1', 'murid123'),
(12, 'Kaizo', 'XII DKV 1', 'murid123'),
(13, 'Amato', 'XI TPFL 1', 'murid123'),
(14, 'Wanda Maximoff', 'X AKL 1', 'murid123'),
(15, 'Vision', 'XII TKJ 1', 'murid123'),
(16, 'Loki Laufeyson', 'XI TP 1', 'murid123'),
(17, 'Thor Odinson', 'X RPL 2', 'murid123'),
(18, 'Hasan', 'XII TKR 1', 'murid123'),
(19, 'Kylian Mbappe', 'XI DKV 1', 'murid123'),
(20, 'Nakia', 'X TP 2', 'murid123'),
(21, 'Okoye', 'XII TPFL 1', 'murid123'),
(22, 'Gamora', 'XI AKL 1', 'murid123'),
(23, 'Nebula', 'X TP 1', 'murid123'),
(24, 'Boboiboy', 'XII DKV 2', 'murid123');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `agenda_sekolah`
--
ALTER TABLE `agenda_sekolah`
  ADD PRIMARY KEY (`id_agenda`),
  ADD KEY `fk_agenda_panitia` (`id_panitia`);

--
-- Indeks untuk tabel `bagan_pertandingan`
--
ALTER TABLE `bagan_pertandingan`
  ADD PRIMARY KEY (`id_bagan`),
  ADD UNIQUE KEY `id_kegiatan` (`id_kegiatan`);

--
-- Indeks untuk tabel `kegiatan`
--
ALTER TABLE `kegiatan`
  ADD PRIMARY KEY (`id_kegiatan`),
  ADD KEY `id_panitia` (`id_panitia`);

--
-- Indeks untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `fk_log_panitia` (`id_panitia`);

--
-- Indeks untuk tabel `panitia`
--
ALTER TABLE `panitia`
  ADD PRIMARY KEY (`id_panitia`);

--
-- Indeks untuk tabel `pemenang_lomba`
--
ALTER TABLE `pemenang_lomba`
  ADD PRIMARY KEY (`id_pemenang`),
  ADD UNIQUE KEY `kegiatan_juara` (`id_kegiatan`,`juara_ke`),
  ADD KEY `fk_pemenang_kegiatan` (`id_kegiatan`),
  ADD KEY `fk_pemenang_siswa` (`id_siswa`);

--
-- Indeks untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id_pendaftaran`),
  ADD KEY `id_siswa` (`id_siswa`),
  ADD KEY `id_kegiatan` (`id_kegiatan`);

--
-- Indeks untuk tabel `siswa`
--
ALTER TABLE `siswa`
  ADD PRIMARY KEY (`id_siswa`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `agenda_sekolah`
--
ALTER TABLE `agenda_sekolah`
  MODIFY `id_agenda` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `bagan_pertandingan`
--
ALTER TABLE `bagan_pertandingan`
  MODIFY `id_bagan` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `kegiatan`
--
ALTER TABLE `kegiatan`
  MODIFY `id_kegiatan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `panitia`
--
ALTER TABLE `panitia`
  MODIFY `id_panitia` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `pemenang_lomba`
--
ALTER TABLE `pemenang_lomba`
  MODIFY `id_pemenang` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id_pendaftaran` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT untuk tabel `siswa`
--
ALTER TABLE `siswa`
  MODIFY `id_siswa` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `agenda_sekolah`
--
ALTER TABLE `agenda_sekolah`
  ADD CONSTRAINT `fk_agenda_panitia` FOREIGN KEY (`id_panitia`) REFERENCES `panitia` (`id_panitia`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `bagan_pertandingan`
--
ALTER TABLE `bagan_pertandingan`
  ADD CONSTRAINT `fk_bagan_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `kegiatan`
--
ALTER TABLE `kegiatan`
  ADD CONSTRAINT `kegiatan_ibfk_1` FOREIGN KEY (`id_panitia`) REFERENCES `panitia` (`id_panitia`);

--
-- Ketidakleluasaan untuk tabel `log_aktivitas`
--
ALTER TABLE `log_aktivitas`
  ADD CONSTRAINT `fk_log_panitia` FOREIGN KEY (`id_panitia`) REFERENCES `panitia` (`id_panitia`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pemenang_lomba`
--
ALTER TABLE `pemenang_lomba`
  ADD CONSTRAINT `fk_pemenang_kegiatan` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_pemenang_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `pendaftaran_ibfk_1` FOREIGN KEY (`id_siswa`) REFERENCES `siswa` (`id_siswa`),
  ADD CONSTRAINT `pendaftaran_ibfk_2` FOREIGN KEY (`id_kegiatan`) REFERENCES `kegiatan` (`id_kegiatan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
