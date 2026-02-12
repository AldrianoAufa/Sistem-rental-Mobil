-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 17 Nov 2025 pada 01.28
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
-- Database: `rental_aldo2`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `car_id` int(11) NOT NULL,
  `driver_id` int(11) DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `return_deadline` timestamp NULL DEFAULT NULL,
  `fine_amount` decimal(10,2) DEFAULT 0.00,
  `pickup_time` time DEFAULT NULL,
  `pickup_location_manual` varchar(255) DEFAULT NULL,
  `dropoff_location_manual` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `duration_days` int(11) DEFAULT 1,
  `total_price` decimal(10,2) NOT NULL,
  `status` enum('pending','menunggu_pembayaran','menunggu_konfirmasi_pembayaran','dikonfirmasi','selesai','dibatalkan','completed','cancelled') NOT NULL DEFAULT 'pending',
  `payment_proof` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `payment_deadline` timestamp NULL DEFAULT NULL,
  `driver_commission` decimal(10,2) DEFAULT 0.00,
  `payment_status` enum('paid','unpaid') DEFAULT 'unpaid',
  `ktp_photo` varchar(255) DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `bookings`
--

INSERT INTO `bookings` (`booking_id`, `user_id`, `car_id`, `driver_id`, `start_date`, `end_date`, `return_deadline`, `fine_amount`, `pickup_time`, `pickup_location_manual`, `dropoff_location_manual`, `notes`, `duration_days`, `total_price`, `status`, `payment_proof`, `created_at`, `payment_deadline`, `driver_commission`, `payment_status`, `ktp_photo`, `rejection_reason`) VALUES
(50, 18, 17, 25, '2025-11-14', '2025-11-15', '2025-11-14 18:00:00', 50000.00, '00:43:00', 'dsfdfh', 'sdfs', 'sf', 1, 800000.00, 'selesai', 'uploads/payment_proofs/payment_50_1763083261.jpeg', '2025-11-13 19:20:47', '2025-11-13 19:50:47', 75000.00, 'paid', 'uploads/ktp_photos/ktp_50_1763083261.jpeg', NULL),
(51, 9, 2, NULL, '2025-11-14', '2025-11-15', NULL, 0.00, '00:00:00', '', '', '', 1, 250000.00, 'dibatalkan', 'uploads/payment_proofs/payment_51_1763083544.jpg', '2025-11-13 19:25:31', '2025-11-13 19:55:31', 0.00, 'unpaid', 'uploads/ktp_photos/ktp_51_1763083544.jpeg', 'ktp belum benar'),
(52, 16, 17, NULL, '2025-11-16', '2025-11-17', '2025-11-16 18:00:00', 0.00, '00:00:00', '', '', '', 1, 300000.00, 'selesai', 'uploads/payment_proofs/payment_52_1763091484.jpeg', '2025-11-13 21:37:54', '2025-11-13 22:07:54', 0.00, 'paid', 'uploads/ktp_photos/ktp_52_1763091484.jpeg', NULL),
(53, 16, 3, 23, '2025-11-16', '2025-11-17', '2025-11-16 18:00:00', 0.00, '15:01:00', 'bandara soekarno hatta', 'pekalongan', 'tepat waktu', 1, 1250000.00, 'selesai', 'uploads/payment_proofs/payment_53_1763280161.png', '2025-11-16 02:02:28', '2025-11-16 02:32:28', 75000.00, 'paid', 'uploads/ktp_photos/ktp_53_1763280161.jpeg', NULL),
(54, 17, 22, 23, '2025-11-16', '2025-11-17', '2025-11-16 18:00:00', 0.00, '21:39:00', 'terminal jakarta', 'bandara semarang', 'tepat waktu', 1, 700000.00, 'selesai', 'uploads/payment_proofs/payment_54_1763304043.jpeg', '2025-11-16 08:40:12', '2025-11-16 09:10:12', 75000.00, 'paid', 'uploads/ktp_photos/ktp_54_1763304043.png', NULL),
(55, 17, 1, 24, '2025-11-16', '2025-11-17', '2025-11-16 18:00:00', 0.00, '21:50:00', 'mall jakarta', 'bandara soekarno hatta', 'tepat waktu', 1, 800000.00, 'dikonfirmasi', 'uploads/payment_proofs/payment_55_1763304688.png', '2025-11-16 08:51:12', '2025-11-16 09:21:12', 75000.00, 'paid', 'uploads/ktp_photos/ktp_55_1763304688.jpeg', NULL),
(56, 27, 14, 26, '2025-11-16', '2025-11-17', '2025-11-16 18:00:00', 0.00, '22:10:00', 'masjid agung jakarta', 'bandung', 'tepat wktu', 1, 880000.00, 'selesai', 'uploads/payment_proofs/payment_56_1763305862.jpeg', '2025-11-16 09:10:49', '2025-11-16 09:40:49', 75000.00, 'paid', 'uploads/ktp_photos/ktp_56_1763305862.jpeg', NULL),
(57, 16, 14, NULL, '2025-11-17', '2025-11-18', '2025-11-17 18:00:00', 0.00, '00:00:00', '', '', '', 1, 380000.00, 'selesai', 'uploads/payment_proofs/payment_57_1763332694.png', '2025-11-16 16:37:58', '2025-11-16 17:07:58', 0.00, 'paid', 'uploads/ktp_photos/ktp_57_1763332694.jpeg', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `cars`
--

CREATE TABLE `cars` (
  `car_id` int(11) NOT NULL,
  `vendor_id` int(11) NOT NULL,
  `brand` varchar(100) NOT NULL,
  `model` varchar(100) NOT NULL,
  `year` int(4) NOT NULL,
  `license_plate` varchar(20) NOT NULL,
  `description` text DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `image_url` varchar(255) DEFAULT NULL,
  `jenis_mobil` varchar(50) NOT NULL,
  `transmisi` enum('manual','matic') NOT NULL,
  `harga_harian` decimal(10,2) NOT NULL,
  `harga_mingguan` decimal(10,2) NOT NULL,
  `harga_bulanan` decimal(10,2) NOT NULL,
  `harga_tahunan` decimal(10,2) NOT NULL,
  `jumlah_kursi` int(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `cars`
--

INSERT INTO `cars` (`car_id`, `vendor_id`, `brand`, `model`, `year`, `license_plate`, `description`, `is_available`, `image_url`, `jenis_mobil`, `transmisi`, `harga_harian`, `harga_mingguan`, `harga_bulanan`, `harga_tahunan`, `jumlah_kursi`) VALUES
(1, 1, 'Toyota', 'Avanza', 2023, 'B 1234 ABC', 'Mobil keluarga yang nyaman dan irit.', 0, 'uploads/cars/6906cad69aef4_avanza.jpg', 'MPV', 'manual', 300000.00, 2000000.00, 7500000.00, 80000000.00, 7),
(2, 1, 'Honda', 'Brio', 2020, 'B 5678 DEF', 'Mobil lincah dan hemat bahan bakar.', 1, 'uploads/cars/6906c7135de88_brio.jpg', 'Hatchback', 'matic', 250000.00, 1600000.00, 6000000.00, 65000000.00, 5),
(3, 2, 'Toyota', 'Camry', 2024, 'B 3001 SJA', 'Sedan premium dengan kenyamanan dan kemewahan.', 1, 'uploads/cars/6906cb040ae75_camry.jpg', 'Sedan', 'matic', 750000.00, 4800000.00, 18000000.00, 99999999.99, 5),
(4, 2, 'Honda', 'Accord', 2024, 'B 3002 SJA', 'Kombinasi sempurna antara performa, gaya, dan teknologi.', 1, 'uploads/cars/6906c84ebefb8_accord.jpg', 'Sedan', 'matic', 700000.00, 4500000.00, 17000000.00, 99999999.99, 5),
(5, 3, 'BMW', '3 Series', 2025, 'B 3003 SJA', 'Pengalaman berkendara sporty yang tak tertandingi.', 1, 'uploads/cars/6906ba88cb85a_bmw3.jpeg', 'Sedan', 'matic', 1200000.00, 7800000.00, 30000000.00, 99999999.99, 5),
(6, 3, 'Mercedes-Benz', 'C-Class', 2025, 'B 3004 SJA', 'Kemewahan modern dan kenyamanan superior.', 1, 'uploads/cars/6906c91c6ae18_Mercedes.jpg', 'Sedan', 'matic', 1300000.00, 8500000.00, 32000000.00, 99999999.99, 5),
(7, 4, 'Audi', 'A4', 2024, 'B 3005 SJA', 'Desain elegan dengan teknologi canggih dari Jerman.', 1, 'uploads/cars/6906c6c9d6340_audi.jpg', 'Sedan', 'matic', 1100000.00, 7200000.00, 28000000.00, 99999999.99, 5),
(8, 4, 'Hyundai', 'Sonata', 2024, 'B 3006 SJA', 'Sedan dengan desain futuristik dan fitur lengkap.', 1, 'uploads/cars/6906c8abd1651_sonata.jpg', 'Sedan', 'matic', 600000.00, 3800000.00, 14000000.00, 99999999.99, 5),
(9, 5, 'Nissan', 'Teana', 2024, 'B 3007 SJA', 'Kenyamanan sofa di dalam sebuah sedan yang elegan.', 1, 'uploads/cars/6906c9da63bc8_taena.jpg', 'Sedan', 'matic', 550000.00, 3500000.00, 13000000.00, 99999999.99, 5),
(10, 1, 'Toyota', 'Alphard', 2024, 'B 3008 MPV', 'MPV mewah untuk kenyamanan maksimal penumpang.', 1, 'uploads/cars/6906cb1b75f56_alpart.jpeg', 'MPV', 'matic', 1500000.00, 9800000.00, 38000000.00, 99999999.99, 7),
(11, 2, 'Honda', 'Odyssey', 2024, 'B 3009 MPV', 'MPV premium dengan handling setara sedan.', 1, 'uploads/cars/6906c88446521_Odyssey.jpeg', 'MPV', 'matic', 800000.00, 5200000.00, 20000000.00, 99999999.99, 7),
(12, 3, 'Suzuki', 'Ertiga', 2025, 'B 3010 MPV', 'MPV keluarga yang irit dan handal.', 1, 'uploads/cars/6906ca1b8c14a_ertiga.jpg', 'MPV', 'manual', 350000.00, 2200000.00, 8500000.00, 95000000.00, 7),
(13, 4, 'Mitsubishi', 'Xpander', 2025, 'B 3011 MPV', 'Desain futuristik dan kabin yang senyap.', 1, 'uploads/cars/6906c9b243a6e_Xpander.jpg', 'MPV', 'matic', 400000.00, 2600000.00, 10000000.00, 99999999.99, 7),
(14, 5, 'Wuling', 'Cortez', 2024, 'B 3012 MPV', 'MPV dengan fitur lengkap dan harga terjangkau.', 1, 'uploads/cars/6906cb3f70fb3_cortex.jpg', 'MPV', 'matic', 380000.00, 2400000.00, 9000000.00, 99999999.99, 8),
(15, 1, 'Kia', 'Carnival', 2024, 'B 3013 MPV', 'Grand Utility Vehicle, MPV super luas dan mewah.', 1, 'uploads/cars/6906c8d18ec38_carnival.jpg', 'MPV', 'matic', 1200000.00, 7800000.00, 30000000.00, 99999999.99, 8),
(16, 2, 'Hyundai', 'Stargazer', 2025, 'B 3014 MPV', 'MPV modern dengan desain out-of-the-box.', 1, 'uploads/cars/6906c8b8c4553_stargazer.jpeg', 'MPV', 'matic', 420000.00, 2700000.00, 10500000.00, 99999999.99, 7),
(17, 3, 'Daihatsu', 'Xenia', 2025, 'B 3015 MPV', 'Saudara kembar Avanza yang tak kalah handal.', 1, 'uploads/cars/6905d4fd51665_xenia.jpg', 'MPV', 'manual', 300000.00, 2000000.00, 7500000.00, 85000000.00, 7),
(18, 4, 'Toyota', 'Fortuner', 2024, 'B 3016 SUV', 'SUV tangguh dan gagah untuk segala medan.', 1, 'uploads/cars/6906cb2877382_fortuner.jpeg', 'SUV', 'matic', 650000.00, 4200000.00, 16000000.00, 99999999.99, 7),
(19, 5, 'Honda', 'CR-V', 2025, 'B 3017 SUV', 'SUV premium dengan sentuhan teknologi hybrid.', 1, 'uploads/cars/6906c89dab952_crv.jpg', 'SUV', 'matic', 700000.00, 4500000.00, 17000000.00, 99999999.99, 5),
(20, 1, 'Hyundai', 'Palisade', 2024, 'B 3018 SUV', 'SUV flagship yang besar, mewah, dan berani.', 1, 'uploads/cars/6906c8c437dc6_palisade.jpg', 'SUV', 'matic', 1400000.00, 9100000.00, 35000000.00, 99999999.99, 7),
(22, 2, 'honda', 'mobilio', 2012, 'vw3252', 'blablababalbalblba', 0, 'uploads/cars/69197bd8188fc_mobilio.jpeg', 'MPV', 'matic', 200000.00, 1200000.00, 5500000.00, 60000000.00, 5);

-- --------------------------------------------------------

--
-- Struktur dari tabel `drivers`
--

CREATE TABLE `drivers` (
  `driver_id` int(11) NOT NULL,
  `driver_name` varchar(150) NOT NULL,
  `driver_phone` varchar(20) DEFAULT NULL,
  `driver_status` enum('available','on_duty','unavailable') NOT NULL DEFAULT 'available',
  `vendor_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `drivers`
--

INSERT INTO `drivers` (`driver_id`, `driver_name`, `driver_phone`, `driver_status`, `vendor_id`) VALUES
(22, 'affan', '324653264326436', 'available', 4),
(23, 'yuk', '364326324632', 'available', 2),
(24, 'yoyok', '36243743753', 'on_duty', 1),
(25, 'alex', '34626346346', 'available', 3),
(26, 'rizal', '2623623464324', 'available', 5),
(29, 'hendra', '12562362463246346432', 'available', 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `booking_id` int(11) NOT NULL,
  `type` enum('return_reminder','overdue_fine','booking_cancelled') NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifications`
--

INSERT INTO `notifications` (`id`, `booking_id`, `type`, `message`, `is_read`, `created_at`) VALUES
(16, 53, 'return_reminder', 'Booking #53 telah selesai. Mobil perlu dikembalikan. Tenggat waktu pengembalian: 17 Nov 2025 01:00', 1, '2025-11-16 08:04:21'),
(17, 54, 'return_reminder', 'Booking #54 telah selesai. Mobil perlu dikembalikan. Tenggat waktu pengembalian: 17 Nov 2025 01:00', 1, '2025-11-16 14:41:52'),
(18, 50, 'overdue_fine', 'Denda sebesar Rp 50.000 telah dikenakan untuk booking #50 karena pengembalian terlambat.', 0, '2025-11-16 15:05:10'),
(19, 56, 'return_reminder', 'Booking #56 telah selesai. Mobil perlu dikembalikan. Tenggat waktu pengembalian: 17 Nov 2025 01:00', 1, '2025-11-16 15:11:57');

-- --------------------------------------------------------

--
-- Struktur dari tabel `roles`
--

CREATE TABLE `roles` (
  `role_id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `roles`
--

INSERT INTO `roles` (`role_id`, `role_name`) VALUES
(1, 'Customer'),
(2, 'Vendor'),
(3, 'Driver'),
(4, 'Admin');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','approved','rejected') DEFAULT 'approved',
  `username` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`user_id`, `email`, `password_hash`, `role_id`, `created_at`, `status`, `username`) VALUES
(1, 'aldriano@gmail.com', '$2y$10$TqnREh2gJBiKVQHUitJHveObFGN2DOHblSt6n6cmIs9mbKoXeZLGO', 4, '2025-10-31 14:26:01', 'approved', NULL),
(2, 'bimo@gmail.com', '$2y$10$oUpS9V5CY.UCVKoWgTTaGOcvnsoDgSy72InFwaPAcJhA5ARwJCfHq', 2, '2025-10-31 14:26:01', 'approved', NULL),
(3, 'ciamong@gmail.com', '$2y$10$FnGfaNKH1qZHpaglrvBRPO6b8KxPFEQmeXBL.9wE5aFD4MH8/j3E2', 2, '2025-10-31 14:26:01', 'approved', NULL),
(4, 'fifi@gmail.com', '$2y$10$OF/W9hjMI91yY/otpLQ4/ekHh3Mbd4qg2fk0ID3Jd8k9O4xhr39Qq', 2, '2025-10-31 14:26:01', 'approved', NULL),
(5, 'andin@gmail.com', '$2y$10$I31SLmq7nZF.RqOaLNalv.XFQ6uSsA2m7SB/vNoN6/oqdSIKXQDzC', 2, '2025-10-31 14:26:01', 'approved', NULL),
(6, 'dimas@gmail.com', '$2y$10$tTfSMBuysLKQ2K1kocZZTeotE70zIA3LhwoVfgRHy8sFWSAYpKjhm', 2, '2025-10-31 14:26:01', 'approved', NULL),
(9, 'yanto@gmail.com', '$2y$10$UZRaOosS9SSOLA8fX48ZZ.yAKLP3zvpxlzsHHJws7S9E8iwehEju2', 1, '2025-11-01 10:29:13', 'approved', 'yanto'),
(16, 'aldo@gmail.com', '$2y$10$cPgD2KByIp7jnsfI8.j9BeRcQVNNhfLl.MTNN7hhgo.aFqocO/QEq', 1, '2025-11-02 05:25:56', 'approved', 'aldo'),
(17, 'rian@gmail.com', '$2y$10$eu/5.4LJCKl4zym92Nxh5.vJeQSxUeDu9bvh30Q42jo/hlq4KpQV.', 1, '2025-11-05 04:28:26', 'approved', 'rian'),
(18, 'rafael@gmail.com', '$2y$10$UWLZe0H9YVQ9H8NSn15cW.c2lh6jTgPpy8Lp4RgkyYy74UC1Vcfwm', 1, '2025-11-07 02:33:37', 'approved', 'rafael'),
(19, 'fian@gmail.com', '$2y$10$j5E9OSnxRGEGx32BZpFQh.OOMezzY7uP/M8fYEw6vL9Df1NnN2sMK', 1, '2025-11-10 06:15:16', 'approved', 'fian'),
(22, 'affan@gmail.com', '$2y$10$KJvim1e.iQRDoc5yhsYUEe5YC.tqAI6sugSBkUFzlnLve5cu4b.AO', 3, '2025-11-12 00:21:57', 'approved', NULL),
(23, 'yu@gmail.com', '$2y$10$.NVM0P7mSzO0pIwJizhntu9qs64zyhcfcDG9PyandU.F1Di0TAeJ2', 3, '2025-11-12 03:28:26', 'approved', NULL),
(24, 'yoyok@gmail.com', '$2y$10$YK.Kr1NODVmt4TFcWrD0o.EPFqPXsd99BmqP7QCdvyeAsja./UO6G', 3, '2025-11-12 03:43:17', 'approved', NULL),
(25, 'alex@gmail.com', '$2y$10$zE/f930/YxW/jbKTnJ3mueAV62.YkQ9fTKpZu7Bcb3ZNWK5DTnWJi', 3, '2025-11-12 03:43:59', 'approved', NULL),
(26, 'rizal@gmail.com', '$2y$10$u7A8fwL2W6FpHiHR8b.4R.lZI/YKbcX51teRMVdrfcoegqlHtuYNW', 3, '2025-11-12 03:44:30', 'approved', NULL),
(27, 'gogo@gmail.com', '$2y$10$BIUwY.AQR.fITQ06gxE33OLO17NKcxL.Lb.OkvBLTmn9C/9RHPpr.', 1, '2025-11-14 01:08:14', 'approved', 'gogo'),
(28, 'fufu@gmail.com', '$2y$10$HIUE2Xz4PNxQZaW74KIULOIPeD9bPp7O.fUBkUmayHEZtcEXyC1ji', 2, '2025-11-14 01:16:11', 'approved', NULL),
(29, 'hendra@gmail.com', '$2y$10$c/aszmjiYQwP44j.Bvc2Pufiti0dKKJKFBAys.U80jVbIExEfwozu', 3, '2025-11-16 22:27:48', 'approved', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `vendors`
--

CREATE TABLE `vendors` (
  `vendor_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `vendor_name` varchar(150) NOT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'approved'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `vendors`
--

INSERT INTO `vendors` (`vendor_id`, `user_id`, `vendor_name`, `contact_phone`, `address`, `status`) VALUES
(1, 6, 'Jakarta Car Rental', '081234567890', 'Jl. Sudirman No. 1, Jakarta', 'approved'),
(2, 2, 'Bandung Auto Rent', '081234567891', 'Jl. Asia Afrika No. 2, Bandung', 'approved'),
(3, 3, 'Surabaya Wheels', '081234567892', 'Jl. Tunjungan No. 3, Surabaya', 'approved'),
(4, 4, 'Medan Motor Lease', '081234567893', 'Jl. Thamrin No. 4, Medan', 'approved'),
(5, 5, 'Bali Island Cars', '081234567894', 'Jl. Legian No. 5, Bali', 'approved'),
(6, 28, 'fufu rent', '432452352', 'dsnfsdnfljsf', 'approved');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `car_id` (`car_id`),
  ADD KEY `driver_id` (`driver_id`),
  ADD KEY `idx_payment_deadline` (`payment_deadline`),
  ADD KEY `idx_return_deadline` (`return_deadline`),
  ADD KEY `idx_status_created` (`status`,`created_at`);

--
-- Indeks untuk tabel `cars`
--
ALTER TABLE `cars`
  ADD PRIMARY KEY (`car_id`),
  ADD UNIQUE KEY `license_plate` (`license_plate`),
  ADD KEY `vendor_id` (`vendor_id`);

--
-- Indeks untuk tabel `drivers`
--
ALTER TABLE `drivers`
  ADD PRIMARY KEY (`driver_id`);

--
-- Indeks untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `booking_id` (`booking_id`),
  ADD KEY `idx_is_read_created` (`is_read`,`created_at`);

--
-- Indeks untuk tabel `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`role_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`);

--
-- Indeks untuk tabel `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`vendor_id`),
  ADD KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT untuk tabel `cars`
--
ALTER TABLE `cars`
  MODIFY `car_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT untuk tabel `drivers`
--
ALTER TABLE `drivers`
  MODIFY `driver_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=32;

--
-- AUTO_INCREMENT untuk tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT untuk tabel `roles`
--
ALTER TABLE `roles`
  MODIFY `role_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `vendors`
--
ALTER TABLE `vendors`
  MODIFY `vendor_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`),
  ADD CONSTRAINT `bookings_ibfk_3` FOREIGN KEY (`driver_id`) REFERENCES `drivers` (`driver_id`);

--
-- Ketidakleluasaan untuk tabel `cars`
--
ALTER TABLE `cars`
  ADD CONSTRAINT `cars_ibfk_1` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`vendor_id`);

--
-- Ketidakleluasaan untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`);

--
-- Ketidakleluasaan untuk tabel `vendors`
--
ALTER TABLE `vendors`
  ADD CONSTRAINT `vendors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
