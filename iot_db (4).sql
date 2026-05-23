-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Feb 23, 2026 at 03:15 PM
-- Server version: 11.2.2-MariaDB-log
-- PHP Version: 8.1.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `iot_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `devices`
--

CREATE TABLE `devices` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `status` enum('ON','OFF') DEFAULT 'OFF',
  `pin` varchar(10) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `type` enum('input','output') NOT NULL DEFAULT 'output',
  `active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `devices`
--

INSERT INTO `devices` (`id`, `name`, `status`, `pin`, `created_at`, `type`, `active`) VALUES
(22, 'dfgh', 'ON', '13', '2025-12-06 16:18:18', 'output', 1),
(23, 'xcvbnm,', 'ON', '12', '2025-12-06 16:18:28', 'output', 1);

-- --------------------------------------------------------

--
-- Table structure for table `device_logs`
--

CREATE TABLE `device_logs` (
  `id` int(11) NOT NULL,
  `device_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` enum('ON','OFF') NOT NULL,
  `duration` int(11) DEFAULT 0,
  `timestamp` timestamp NULL DEFAULT current_timestamp(),
  `end_time` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `device_logs`
--

INSERT INTO `device_logs` (`id`, `device_id`, `user_id`, `action`, `duration`, `timestamp`, `end_time`) VALUES
(371, 22, 1, 'ON', -25196, '2026-01-19 07:17:19', '2026-01-19 07:17:23'),
(372, 22, 1, 'ON', -25195, '2026-01-19 07:17:24', '2026-01-19 07:17:29'),
(373, 23, 1, 'ON', -25198, '2026-01-19 07:17:25', '2026-01-19 07:17:27'),
(374, 22, 1, 'ON', -25181, '2026-01-19 07:17:29', '2026-01-19 07:17:48'),
(375, 22, 1, 'ON', -25199, '2026-01-19 07:17:49', '2026-01-19 07:17:50'),
(376, 22, 1, 'ON', -24993, '2026-01-19 07:17:51', '2026-01-19 07:21:18'),
(377, 23, 1, 'ON', -25198, '2026-01-19 07:21:36', '2026-01-19 07:21:38'),
(378, 23, 1, 'ON', -25199, '2026-01-19 07:21:40', '2026-01-19 07:21:41'),
(379, 23, 1, 'ON', -25193, '2026-01-19 07:21:46', '2026-01-19 07:21:53'),
(380, 22, 1, 'ON', -25199, '2026-01-19 07:21:50', '2026-01-19 07:21:51'),
(381, 23, 1, 'ON', -25199, '2026-01-19 07:21:54', '2026-01-19 07:21:55'),
(382, 23, 1, 'ON', -25195, '2026-01-19 07:21:56', '2026-01-19 07:22:01'),
(383, 22, 1, 'ON', -25199, '2026-01-19 07:21:58', '2026-01-19 07:21:59'),
(384, 22, 1, 'ON', 0, '2026-01-19 07:21:59', NULL),
(385, 23, 1, 'ON', -25198, '2026-01-19 07:22:01', '2026-01-19 07:22:03'),
(386, 23, 1, 'ON', -25199, '2026-01-19 07:22:03', '2026-01-19 07:22:04'),
(387, 23, 1, 'ON', -25199, '2026-01-19 07:22:04', '2026-01-19 07:22:05'),
(388, 23, 1, 'ON', -25199, '2026-01-19 07:22:06', '2026-01-19 07:22:07'),
(389, 23, 1, 'ON', -25199, '2026-01-19 07:22:10', '2026-01-19 07:22:11'),
(390, 23, 1, 'ON', -25200, '2026-01-19 07:22:11', '2026-01-19 07:22:11'),
(391, 23, 1, 'ON', 0, '2026-01-19 07:22:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `esp_pins`
--

CREATE TABLE `esp_pins` (
  `id` int(11) NOT NULL,
  `pin_number` varchar(10) NOT NULL,
  `pin_type` enum('DIGITAL','ANALOG','PWM') NOT NULL,
  `description` text DEFAULT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `esp_pins`
--

INSERT INTO `esp_pins` (`id`, `pin_number`, `pin_type`, `description`, `is_used`, `created_at`, `updated_at`) VALUES
(1, 'D2', 'DIGITAL', 'GPIO4 - SDA (I2C), PWM, Touch T0', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(2, 'D4', 'DIGITAL', 'GPIO2 - Built-in LED, Boot mode, Touch T2', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(3, 'D5', 'DIGITAL', 'GPIO14 - SCK (SPI), PWM, Touch T6', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(4, 'D16', 'DIGITAL', 'GPIO16 - Wake up from deep sleep, PWM', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(5, 'D17', 'DIGITAL', 'GPIO17 - Digital I/O, PWM', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(6, 'D18', 'DIGITAL', 'GPIO18 - Digital I/O, PWM, SCK (SPI)', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(7, 'D19', 'DIGITAL', 'GPIO19 - Digital I/O, PWM, MISO (SPI)', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(8, 'D21', 'DIGITAL', 'GPIO21 - Digital I/O, PWM, SDA (I2C)', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(9, 'D22', 'DIGITAL', 'GPIO22 - Digital I/O, PWM, SCL (I2C)', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(10, 'D23', 'DIGITAL', 'GPIO23 - Digital I/O, PWM, MOSI (SPI)', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(11, 'D25', 'DIGITAL', 'GPIO25 - Digital I/O, PWM, DAC1', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(12, 'D26', 'DIGITAL', 'GPIO26 - Digital I/O, PWM, DAC2', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(13, 'D27', 'DIGITAL', 'GPIO27 - Digital I/O, PWM', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(14, 'D32', 'DIGITAL', 'GPIO32 - Digital I/O, PWM, Touch T9', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(15, 'D33', 'DIGITAL', 'GPIO33 - Digital I/O, PWM, Touch T8', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14'),
(16, 'D34', 'DIGITAL', 'GPIO34 - Input only, No PWM', 0, '2025-11-27 11:08:14', '2025-11-27 11:08:14');

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `login_time` timestamp NULL DEFAULT current_timestamp(),
  `logout_time` timestamp NULL DEFAULT NULL,
  `status` enum('success','failed') DEFAULT 'success'
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `login_logs`
--

INSERT INTO `login_logs` (`id`, `user_id`, `username`, `ip_address`, `user_agent`, `login_time`, `logout_time`, `status`) VALUES
(14, 1, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-30 20:09:44', NULL, 'success'),
(15, NULL, 'ucup', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-30 20:28:43', NULL, 'failed'),
(17, 1, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-11-30 20:29:13', NULL, 'success'),
(18, 1, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-06 15:40:05', NULL, 'success'),
(19, 1, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', '2025-12-09 17:04:39', NULL, 'success'),
(20, 1, 'admin', '127.0.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/143.0.0.0 Safari/537.36', '2026-01-19 07:15:52', NULL, 'success');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `role` enum('admin','user') DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `nama`, `username`, `password`, `email`, `role`, `created_at`) VALUES
(1, 'Wibisono', 'admin', '$2y$10$.lOkIGM1mUTg0O5aMsz5AuuePCkAINVG5PM3EYXDOgnzwRgmROU/O', 'wiisnuwb@gmail.com', 'admin', '2025-11-26 18:48:55');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `devices`
--
ALTER TABLE `devices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `device_logs`
--
ALTER TABLE `device_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `device_id` (`device_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `esp_pins`
--
ALTER TABLE `esp_pins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`),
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
-- AUTO_INCREMENT for table `devices`
--
ALTER TABLE `devices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `device_logs`
--
ALTER TABLE `device_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=392;

--
-- AUTO_INCREMENT for table `esp_pins`
--
ALTER TABLE `esp_pins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `device_logs`
--
ALTER TABLE `device_logs`
  ADD CONSTRAINT `device_logs_ibfk_1` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`),
  ADD CONSTRAINT `device_logs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD CONSTRAINT `login_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
