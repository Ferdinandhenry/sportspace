-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 06:19 AM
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
-- Database: `sportspace_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_logs`
--

CREATE TABLE `admin_logs` (
  `log_id` int(11) NOT NULL,
  `admin_id` int(11) DEFAULT NULL,
  `module` varchar(50) NOT NULL,
  `action` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_logs`
--

INSERT INTO `admin_logs` (`log_id`, `admin_id`, `module`, `action`, `created_at`) VALUES
(1, 1, 'Venue', 'Mengelola Unggul Sport Center Malang (Futsal, Voli, Badminton & Basket dalam 1 Hall Utama)', '2026-12-06 09:59:13'),
(2, 1, 'Turnamen', 'Menyetujui publikasi Elite Pro Championship (Basket - Half Round Robin + Playoff)', '2026-12-06 09:59:13'),
(3, 1, 'Pengguna', 'Mengubah status aktif user #2 -> 0', '2026-12-06 10:18:13'),
(4, 1, 'Pengguna', 'Mengubah status aktif user #2 -> 1', '2026-12-06 10:18:15'),
(5, 1, 'Turnamen', 'Mengubah status turnamen #2 -> published', '2026-12-06 10:18:45'),
(6, 1, 'Keuangan', 'Mengubah status pembayaran #2 -> paid', '2026-12-06 10:18:55'),
(7, 1, 'Keuangan', 'Mengubah status pembayaran #3 -> paid', '2026-12-06 10:19:04'),
(8, 1, 'Keuangan', 'Mengubah status pembayaran #6 -> paid', '2026-12-09 04:59:03');

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `booking_id` int(11) NOT NULL,
  `facility_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `booking_date` date NOT NULL,
  `start_hour` int(11) NOT NULL,
  `end_hour` int(11) NOT NULL,
  `total_price` int(11) NOT NULL,
  `purpose` varchar(200) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending',
  `reject_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`booking_id`, `facility_id`, `user_id`, `booking_date`, `start_hour`, `end_hour`, `total_price`, `purpose`, `status`, `reject_reason`, `created_at`) VALUES
(1, 6, 3, '2026-12-09', 10, 12, 500000, 'Latihan Tim Kaltim Elite — Elite Pro Championship', 'approved', NULL, '2026-12-06 09:59:13'),
(2, 4, 3, '2026-12-07', 16, 18, 170000, 'Latihan Ganda Putra Unggul Sport Center', 'approved', NULL, '2026-12-06 09:59:13'),
(3, 3, 3, '2026-12-06', 18, 20, 300000, 'Sparring Voli Komunitas Malang', 'pending', NULL, '2026-12-06 09:59:13'),
(4, 4, 3, '2026-12-08', 18, 19, 85000, 'fun cuy', 'approved', NULL, '2026-12-06 10:10:00'),
(5, 6, 3, '2026-12-08', 9, 10, 250000, 'santay men', 'approved', NULL, '2026-12-07 10:27:40'),
(6, 2, 3, '2026-12-21', 16, 20, 700000, 'Coach Justin fc', 'approved', NULL, '2026-12-09 04:55:06');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `event_id` int(11) NOT NULL,
  `organizer_id` int(11) NOT NULL,
  `sport_id` int(11) NOT NULL,
  `category` varchar(100) DEFAULT NULL,
  `title` varchar(160) NOT NULL,
  `event_type` varchar(40) NOT NULL DEFAULT 'tournament',
  `format` varchar(80) NOT NULL DEFAULT 'Half Round Robin + Playoff',
  `quota` int(11) NOT NULL DEFAULT 12,
  `max_players` int(11) NOT NULL DEFAULT 12,
  `fee` int(11) NOT NULL DEFAULT 500000,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'published'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`event_id`, `organizer_id`, `sport_id`, `category`, `title`, `event_type`, `format`, `quota`, `max_players`, `fee`, `start_date`, `end_date`, `description`, `status`) VALUES
(1, 2, 4, 'Putra (Men\'s Basketball)', 'Elite Pro Championship', 'tournament', 'Half Round Robin + Playoff', 12, 12, 500000, '2026-12-07', '2026-12-12', 'Kejuaraan bola basket antar klub elite nasional di Lapangan Basket Utama (Court A) Unggul Sport Center dengan sistem Half Round Robin + Playoff.', 'published'),
(2, 2, 3, 'Ganda Putra (Men\'s Doubles) — MD', 'Sunib Badminton Cup', 'tournament', 'knockout', 8, 4, 300000, '2026-12-09', '2026-12-12', 'total hadiah :\r\nJuara 1 = 5jt\r\nJuara 2 = 2,5jt\r\nJuara 3 : 1jt', 'published');

-- --------------------------------------------------------

--
-- Table structure for table `event_registrations`
--

CREATE TABLE `event_registrations` (
  `reg_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `team_name` varchar(120) NOT NULL,
  `members_text` text DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'confirmed',
  `payment_status` varchar(30) NOT NULL DEFAULT 'unpaid'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_registrations`
--

INSERT INTO `event_registrations` (`reg_id`, `event_id`, `user_id`, `team_name`, `members_text`, `status`, `payment_status`) VALUES
(1, 1, 2, 'Dewa United Elite', 'Raditya Pratama, Kevin Wijaya, Darren Santoso, Farrel Kusuma, Bintang Ramadhan, Alvian Nugroho, Gavin Halim, Nicolas Tan, Rayhan Saputra, Brandon Hartono, Joshua Salim, Kenneth Setiawan', 'confirmed', 'paid'),
(2, 1, 2, 'MVP Basketball', 'Reza Mahendra, Nathan Kurniawan, Akbar Hidayat, Gerald Wibowo, Tristan Gunawan, Calvin Suryadi, Fajar Permana, Bryan Wijaya, Naufal Hakim, Reno Prasetyo, Evan Lie, Vincent Tanjung', 'confirmed', 'paid'),
(3, 1, 2, 'Go Jakarta', 'Adrian Mahendra, Daffa Kurniawan, Bagas Wicaksono, Dimas Saputra, Rafael Tanuwijaya, Satria Wibowo, Keanu Pratama, Arkan Syahputra, Gibran Nugroho, Fathan Wijaya, Rizky Akbar, Zaki Ramadhan', 'confirmed', 'paid'),
(4, 1, 2, 'Spartan Academy', 'Matthew Pranata, Gideon Santoso, Timothy Siahaan, Samuel Kristianto, Daniel Tuhumury, Yehezkiel Tampubolon, Josua Simanjuntak, Kevin Manurung, Christian Sitorus, Gabriel Pangaribuan, Andreas Situmorang, Stefanus Wibowo', 'confirmed', 'paid'),
(5, 1, 2, 'Pacific Surabaya', 'Steven Hartono, Michael Wijaya, Jason Tanoto, Andrew Kusuma, William Sutanto, Nicholas Ongko, Christopher Lim, Hendra Gunawan, Alvin Setiawan, Richard Tjandra, Felix Halim, Jonathan Chandra', 'confirmed', 'paid'),
(6, 1, 2, 'Hang Tuah Academy', 'Rayhan Alfarizi, Sultan Hidayat, Rafa Kusuma, Malik Setiawan, Arya Kurniawan, Farrel Permana, Gilang Ramadhan, Yoga Mahendra, Bagas Aditya, Daffa Hakim, Aldi Saputra, Reza Pahlevi', 'confirmed', 'paid'),
(7, 1, 2, 'Rajawali Medan', 'Dionisius Sinaga, Partogi Hutapea, Horas Lumbantobing, Mangapul Siregar, Togar Simbolon, Hotman Nainggolan, Sahat Pardede, Poltak Nababan, Maruli Sitompul, Jhonny Panjaitan, Binsar Gultom, Bonar Silalahi', 'confirmed', 'paid'),
(8, 1, 2, 'CLS Knight', 'Kenneth Wijaya, Darren Tan, Leonardus Surya, Albertus Ong, Kevin Hartono, Justin Santoso, Brian Kusuma, Aaron Gunawan, Sean Pratama, Ryan Setiawan, Owen Halim, Dylan Saputra', 'confirmed', 'paid'),
(9, 1, 3, 'Kaltim Elite', 'Ferdinand Henry, Rafly Pratama, Aldi Firmansyah, Wildan Nugroho, Fauzan Ramadhan, Haikal Saputra, Bayu Kurniawan, Rendi Wijaya, Ilham Setiawan, Yusuf Maulana, Wahyu Hidayat, Tegar Kusuma', 'confirmed', 'paid');

-- --------------------------------------------------------

--
-- Table structure for table `facilities`
--

CREATE TABLE `facilities` (
  `facility_id` int(11) NOT NULL,
  `venue_id` int(11) NOT NULL,
  `sport_id` int(11) NOT NULL,
  `hall_name` varchar(100) NOT NULL DEFAULT 'Hall Utama',
  `name` varchar(120) NOT NULL,
  `hourly_rate` int(11) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 12,
  `open_hour` int(11) NOT NULL DEFAULT 7,
  `close_hour` int(11) NOT NULL DEFAULT 22,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `photo_url` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `facilities`
--

INSERT INTO `facilities` (`facility_id`, `venue_id`, `sport_id`, `hall_name`, `name`, `hourly_rate`, `capacity`, `open_hour`, `close_hour`, `is_active`, `photo_url`) VALUES
(1, 1, 1, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Futsal 1 (Interlock)', 175000, 14, 7, 22, 1, 'futsal(unggul).jpg'),
(2, 1, 1, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Futsal 2 (Interlock)', 175000, 14, 7, 22, 1, 'futsal(unggul).jpg'),
(3, 1, 2, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Voli Indoor (Court V1)', 150000, 12, 7, 22, 1, 'voli(unggul).jpg'),
(4, 1, 3, 'Hall Utama (Multi-Sport Arena)', 'Court Badminton 1 (Karpet)', 85000, 4, 7, 22, 1, 'badminton(unggul).jpg'),
(5, 1, 3, 'Hall Utama (Multi-Sport Arena)', 'Court Badminton 2 (Karpet)', 85000, 4, 7, 22, 1, 'badminton(unggul).jpg'),
(6, 1, 4, 'Hall Utama (Multi-Sport Arena)', 'Lapangan Basket Utama (Court A)', 250000, 12, 7, 22, 1, 'basket(unggul).jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `match_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `round_label` varchar(80) NOT NULL,
  `team_a` varchar(120) NOT NULL,
  `team_b` varchar(120) NOT NULL,
  `score_a` int(11) NOT NULL DEFAULT 0,
  `score_b` int(11) NOT NULL DEFAULT 0,
  `match_date` date NOT NULL,
  `start_hour` int(11) NOT NULL DEFAULT 9,
  `status` varchar(30) NOT NULL DEFAULT 'scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `matches`
--

INSERT INTO `matches` (`match_id`, `event_id`, `round_label`, `team_a`, `team_b`, `score_a`, `score_b`, `match_date`, `start_hour`, `status`) VALUES
(1, 1, 'Half Round Robin · Grup A', 'Kaltim Elite', 'Go Jakarta', 82, 76, '2026-12-07', 10, 'completed'),
(2, 1, 'Half Round Robin · Grup A', 'Dewa United Elite', 'MVP Basketball', 89, 84, '2026-12-07', 12, 'completed'),
(3, 1, 'Half Round Robin · Grup B', 'CLS Knight', 'Pacific Surabaya', 74, 71, '2026-12-07', 14, 'completed'),
(4, 1, 'Half Round Robin · Grup B', 'Hang Tuah Academy', 'Spartan Academy', 68, 65, '2026-12-07', 16, 'completed'),
(5, 1, 'Half Round Robin · Grup A', 'Kaltim Elite', 'Rajawali Medan', 0, 0, '2026-12-08', 14, 'scheduled'),
(6, 1, 'Playoff · Semifinal 1', 'Kaltim Elite', 'CLS Knight', 87, 79, '2026-12-10', 16, 'completed'),
(7, 1, 'Playoff · Semifinal 2', 'Dewa United Elite', 'Hang Tuah Academy', 0, 0, '2026-12-10', 18, 'scheduled'),
(8, 1, 'Playoff · Grand Final', 'Pemenang SF 1', 'Pemenang SF 2', 0, 0, '2026-12-12', 20, 'scheduled');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `ref_type` varchar(30) NOT NULL,
  `ref_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` int(11) NOT NULL,
  `method` varchar(80) NOT NULL DEFAULT 'Virtual Account BCA',
  `va_number` varchar(60) DEFAULT '8801008560001',
  `status` varchar(30) NOT NULL DEFAULT 'unpaid',
  `paid_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`payment_id`, `ref_type`, `ref_id`, `user_id`, `amount`, `method`, `va_number`, `status`, `paid_at`) VALUES
(1, 'booking', 1, 3, 500000, 'Virtual Account BCA', '8801008560001', 'paid', '2026-12-06 10:59:13'),
(2, 'booking', 2, 3, 170000, 'Virtual Account Mandiri', '8950808560002', 'paid', '2026-12-06 17:18:55'),
(3, 'booking', 3, 3, 300000, 'Virtual Account BNI', '8277008560003', 'paid', '2026-12-06 17:19:04'),
(4, 'booking', 4, 3, 85000, 'Virtual Account BCA', '8801008560004', 'paid', '2026-12-06 17:10:19'),
(5, 'booking', 5, 3, 250000, 'Virtual Account BCA', '8801008560005', 'paid', '2026-12-07 17:29:45'),
(6, 'booking', 6, 3, 700000, 'Virtual Account BRI', '2621508560006', 'paid', '2026-12-09 11:59:03');

-- --------------------------------------------------------

--
-- Table structure for table `sparring_requests`
--

CREATE TABLE `sparring_requests` (
  `sparring_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `team_name` varchar(120) NOT NULL,
  `sport_name` varchar(50) NOT NULL,
  `skill_level` varchar(40) NOT NULL,
  `venue_area` varchar(80) NOT NULL,
  `play_date` varchar(100) NOT NULL,
  `split_fee` int(11) NOT NULL DEFAULT 80000,
  `notes` text DEFAULT NULL,
  `opponent_team` varchar(120) DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'open'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sparring_requests`
--

INSERT INTO `sparring_requests` (`sparring_id`, `user_id`, `team_name`, `sport_name`, `skill_level`, `venue_area`, `play_date`, `split_fee`, `notes`, `opponent_team`, `status`) VALUES
(1, 3, 'Kaltim Elite', 'Basket', 'Kompetitif', 'Unggul Sport Center (Karanglo)', 'Besok, 19:00 - 21:00 WIB', 125000, 'Scrimmage game 4x10 menit di Lapangan Basket Utama (Court A).', NULL, 'open'),
(2, 2, 'Karanglo Spikers', 'Voli', 'Menengah', 'Unggul Sport Center (Karanglo)', 'Sabtu, 18:00 - 20:00 WIB', 75000, 'Sparring voli 3 set di Lapangan Voli Indoor Hall Utama.', NULL, 'open'),
(3, 3, 'Singosari Shuttle', 'Badminton', 'Fun / Santai', 'Unggul Sport Center (Karanglo)', 'Minggu, 09:00 - 11:00 WIB', 42500, 'Booking Court Badminton 1 & 2 di Hall Utama.', NULL, 'open');

-- --------------------------------------------------------

--
-- Table structure for table `sports`
--

CREATE TABLE `sports` (
  `sport_id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sports`
--

INSERT INTO `sports` (`sport_id`, `name`) VALUES
(3, 'Badminton'),
(4, 'Basket'),
(1, 'Futsal'),
(2, 'Voli');

-- --------------------------------------------------------

--
-- Table structure for table `teams`
--

CREATE TABLE `teams` (
  `team_id` int(11) NOT NULL,
  `captain_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `sport_name` varchar(50) NOT NULL,
  `members_list` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `teams`
--

INSERT INTO `teams` (`team_id`, `captain_id`, `name`, `sport_name`, `members_list`) VALUES
(1, 3, 'Kaltim Elite', 'Basket', 'Ferdinand Henry, Rafly Pratama, Aldi Firmansyah, Wildan Nugroho, Fauzan Ramadhan, Haikal Saputra, Bayu Kurniawan, Rendi Wijaya, Ilham Setiawan, Yusuf Maulana, Wahyu Hidayat, Tegar Kusuma');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password` varchar(255) NOT NULL,
  `phone` varchar(30) DEFAULT '0812-0000-0000',
  `role` varchar(30) NOT NULL DEFAULT 'participant',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `phone`, `role`, `is_active`, `created_at`) VALUES
(1, 'Bryan Adams', 'admin@sportspace.id', '$2y$10$5nVi4dCvG4iv7RG56M./vOX6sIVyLW6KWF/.0T/9Ln2y3fKqjqgy.', '0811-2900-4455', 'admin', 1, '2026-12-06 09:59:13'),
(2, 'Tyrese Maxey', 'organizer@sportspace.id', '$2y$10$5nVi4dCvG4iv7RG56M./vOX6sIVyLW6KWF/.0T/9Ln2y3fKqjqgy.', '0812-3400-1122', 'organizer', 1, '2026-12-06 09:59:13'),
(3, 'Ferdinand Henry', 'user@sportspace.id', '$2y$10$5nVi4dCvG4iv7RG56M./vOX6sIVyLW6KWF/.0T/9Ln2y3fKqjqgy.', '0856-7711-2233', 'participant', 1, '2026-12-06 09:59:13');

-- --------------------------------------------------------

--
-- Table structure for table `venues`
--

CREATE TABLE `venues` (
  `venue_id` int(11) NOT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `city` varchar(60) NOT NULL DEFAULT 'Malang',
  `area` varchar(80) NOT NULL,
  `address` text NOT NULL,
  `description` text DEFAULT NULL,
  `booking_policy` varchar(30) NOT NULL DEFAULT 'instant',
  `is_verified` tinyint(1) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `photo_url` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `venues`
--

INSERT INTO `venues` (`venue_id`, `owner_id`, `name`, `city`, `area`, `address`, `description`, `booking_policy`, `is_verified`, `is_active`, `photo_url`) VALUES
(1, 1, 'Unggul Sport Center', 'Malang', 'Karanglo', 'Jl. Raya Karanglo No. 84, Banjararum, Singosari, Malang', 'Gedung olahraga terpadu yang dikelola Admin dengan 1 Hall Utama berisi beberapa lapangan (Futsal, Voli, Badminton, dan Basket) dalam satu area.', 'instant', 1, 1, 'gedung(unggul).jpg');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_log_admin` (`admin_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`booking_id`),
  ADD KEY `fk_bk_fac` (`facility_id`),
  ADD KEY `fk_bk_user` (`user_id`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `fk_ev_org` (`organizer_id`),
  ADD KEY `fk_ev_sport` (`sport_id`);

--
-- Indexes for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD PRIMARY KEY (`reg_id`),
  ADD KEY `fk_reg_ev` (`event_id`),
  ADD KEY `fk_reg_user` (`user_id`);

--
-- Indexes for table `facilities`
--
ALTER TABLE `facilities`
  ADD PRIMARY KEY (`facility_id`),
  ADD KEY `fk_fac_venue` (`venue_id`),
  ADD KEY `fk_fac_sport` (`sport_id`);

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`match_id`),
  ADD KEY `fk_match_ev` (`event_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `fk_pay_user` (`user_id`);

--
-- Indexes for table `sparring_requests`
--
ALTER TABLE `sparring_requests`
  ADD PRIMARY KEY (`sparring_id`),
  ADD KEY `fk_spar_user` (`user_id`);

--
-- Indexes for table `sports`
--
ALTER TABLE `sports`
  ADD PRIMARY KEY (`sport_id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `teams`
--
ALTER TABLE `teams`
  ADD PRIMARY KEY (`team_id`),
  ADD KEY `fk_team_cap` (`captain_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `venues`
--
ALTER TABLE `venues`
  ADD PRIMARY KEY (`venue_id`),
  ADD KEY `fk_venues_owner` (`owner_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_logs`
--
ALTER TABLE `admin_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `booking_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `event_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `event_registrations`
--
ALTER TABLE `event_registrations`
  MODIFY `reg_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `facilities`
--
ALTER TABLE `facilities`
  MODIFY `facility_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `match_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `sparring_requests`
--
ALTER TABLE `sparring_requests`
  MODIFY `sparring_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `sports`
--
ALTER TABLE `sports`
  MODIFY `sport_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `teams`
--
ALTER TABLE `teams`
  MODIFY `team_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `venues`
--
ALTER TABLE `venues`
  MODIFY `venue_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_logs`
--
ALTER TABLE `admin_logs`
  ADD CONSTRAINT `fk_log_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bk_fac` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`facility_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_bk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `fk_ev_org` FOREIGN KEY (`organizer_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ev_sport` FOREIGN KEY (`sport_id`) REFERENCES `sports` (`sport_id`);

--
-- Constraints for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD CONSTRAINT `fk_reg_ev` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reg_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `facilities`
--
ALTER TABLE `facilities`
  ADD CONSTRAINT `fk_fac_sport` FOREIGN KEY (`sport_id`) REFERENCES `sports` (`sport_id`),
  ADD CONSTRAINT `fk_fac_venue` FOREIGN KEY (`venue_id`) REFERENCES `venues` (`venue_id`) ON DELETE CASCADE;

--
-- Constraints for table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `fk_match_ev` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_pay_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `sparring_requests`
--
ALTER TABLE `sparring_requests`
  ADD CONSTRAINT `fk_spar_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `teams`
--
ALTER TABLE `teams`
  ADD CONSTRAINT `fk_team_cap` FOREIGN KEY (`captain_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `venues`
--
ALTER TABLE `venues`
  ADD CONSTRAINT `fk_venues_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
