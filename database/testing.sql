-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 10, 2026 at 07:51 AM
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
-- Database: `testing`
--

-- --------------------------------------------------------

--
-- Table structure for table `academic_staff`
--

CREATE TABLE `academic_staff` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(100) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `department_id` int(11) NOT NULL,
  `email_address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `academic_staff`
--

INSERT INTO `academic_staff` (`id`, `user_id`, `title`, `full_name`, `department_id`, `email_address`) VALUES
(1, 5, '', 'academic staff', 6, 'acs@test.com'),
(2, 6, 'Ms', 'aca staff', 14, 'staff2@test.my'),
(3, 8, 'Ms', 'testing', 13, 'qq@aa.my');

-- --------------------------------------------------------

--
-- Table structure for table `analytical_instrument`
--

CREATE TABLE `analytical_instrument` (
  `id` int(11) NOT NULL,
  `acronym` varchar(50) DEFAULT NULL,
  `instrument_name` varchar(255) NOT NULL,
  `model` varchar(255) DEFAULT NULL,
  `manufacturer` varchar(255) DEFAULT NULL,
  `svc_contract` varchar(50) DEFAULT NULL,
  `pm_date` date DEFAULT NULL,
  `rate` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `analytical_instrument`
--

INSERT INTO `analytical_instrument` (`id`, `acronym`, `instrument_name`, `model`, `manufacturer`, `svc_contract`, `pm_date`, `rate`, `created_at`) VALUES
(4, 'AAS', 'Atomic Absorption Spectroscopy', 'AAnalyst™ 400', 'Perkin Elmer', NULL, NULL, 25.00, '2026-10-18 23:34:58'),
(5, 'ASAP', 'Surface Area and Porosimetry System', 'ASAP2020', 'Micromeritics', '', NULL, 30.00, '2026-10-18 23:37:19'),
(6, 'FESEM', 'Field-Emission Scanning Electron Microscope', 'Quanta400F', 'FEI', '', NULL, 50.00, '2026-10-18 23:39:14'),
(7, 'TGA1', 'Thermogravimetric Analyzer / Differential Scanning Calorimetry', 'TGA-DSC1', 'Metler Toledo', '', NULL, 30.00, '2026-10-29 00:55:35'),
(8, 'TGA2', 'Thermogravimetric Analyzer / Differential Scanning Calorimetry', 'STA6000', 'Perkin Elmer', '', NULL, 30.00, '2026-10-29 22:47:50'),
(9, 'UV-Vis', 'UV-Vis Spectrometer', 'Lamda 35', 'Perkin Elmer', NULL, NULL, 20.00, '2026-11-03 19:03:22'),
(11, 'XRD', 'Powder X-ray Diffraction System', 'X\'pert Powder Pro', 'PANalytical', '', NULL, 30.00, '2026-11-10 19:26:15'),
(12, 'Zetasizer', 'Nano-Particle Analyzer', 'Nano zs', 'Malvern', '', NULL, 20.00, '2026-11-10 19:26:56'),
(13, 'GCMS', 'Gas chromatography–mass spectrometry', 'Clarus 680', 'Perkin Elmer', '', NULL, 30.00, '2026-11-10 19:27:32'),
(14, 'HPLC', 'High Performance Liquid Chromatography', 'Infinity 2600', 'Agilent', '', NULL, 20.00, '2026-11-10 19:28:04'),
(15, 'DMA', 'Dynamic Mechanical Analyzer', 'DMA8000', 'Perkin Elmer', '', NULL, 20.00, '2026-11-10 19:29:05'),
(16, 'DSC', 'Differential Scanning Calorimeter', 'Q2000', 'TA Instrument', '', NULL, 35.00, '2026-11-10 19:29:46'),
(17, 'testg', 'test', 'test', 'test', NULL, NULL, 1212.00, '2026-12-10 03:20:19');

-- --------------------------------------------------------

--
-- Table structure for table `department`
--

CREATE TABLE `department` (
  `id` int(11) NOT NULL,
  `department_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `department`
--

INSERT INTO `department` (`id`, `department_name`) VALUES
(1, 'Chemical Engineering'),
(2, 'Mechanical Engineering'),
(3, 'Electrical & Electronics Eng.'),
(4, 'Civil Engineering'),
(5, 'Foundation Engineering'),
(6, 'Pharmacy'),
(7, 'Biomedical Sciences'),
(8, 'Bioscience'),
(9, 'Analytical Unit'),
(10, 'Applied Mathematics'),
(11, 'Foundation Science'),
(12, 'Env & Geographical Science'),
(13, 'External'),
(14, 'Faculty of Science and Engineering - Technical');

-- --------------------------------------------------------

--
-- Table structure for table `instrument_usage`
--

CREATE TABLE `instrument_usage` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `instrument_id` int(11) NOT NULL,
  `usage_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `duration` decimal(5,2) DEFAULT NULL,
  `charges` decimal(10,2) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `instrument_usage`
--

INSERT INTO `instrument_usage` (`id`, `user_id`, `instrument_id`, `usage_date`, `start_time`, `end_time`, `duration`, `charges`, `created_at`) VALUES
(2, 1, 4, '2026-12-08', '09:00:00', '17:00:00', 8.00, 200.00, '2026-12-09 09:24:42'),
(3, 1, 14, '2026-12-08', '10:00:00', '17:00:00', 7.00, 140.00, '2026-12-09 09:24:42'),
(4, 2, 6, '2026-12-10', '08:00:00', '20:00:00', 12.00, 600.00, '2026-12-10 04:00:15'),
(5, 2, 14, '2026-12-10', '08:00:00', '20:00:00', 12.00, 240.00, '2026-12-10 04:00:15'),
(6, 2, 17, '2026-12-10', '08:00:00', '20:00:00', 12.00, 14544.00, '2026-12-10 04:00:15'),
(8, 5, 6, '2026-12-10', '08:00:00', '18:00:00', 10.00, 500.00, '2026-12-10 06:45:43'),
(9, 5, 7, '2026-12-10', '08:00:00', '18:00:00', 10.00, 300.00, '2026-12-10 06:45:43');

-- --------------------------------------------------------

--
-- Table structure for table `manager`
--

CREATE TABLE `manager` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `email_address` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `operator`
--

CREATE TABLE `operator` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `operator`
--

INSERT INTO `operator` (`id`, `user_id`, `full_name`) VALUES
(1, 3, 'wida');

-- --------------------------------------------------------

--
-- Table structure for table `operator_instrument`
--

CREATE TABLE `operator_instrument` (
  `operator_id` int(11) NOT NULL,
  `instrument_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `operator_instrument`
--

INSERT INTO `operator_instrument` (`operator_id`, `instrument_id`) VALUES
(1, 5);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `role_name` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `role_name`) VALUES
(5, 'academic_staff'),
(1, 'admin'),
(2, 'manager'),
(3, 'operator'),
(4, 'student');

-- --------------------------------------------------------

--
-- Table structure for table `student`
--

CREATE TABLE `student` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `department_id` int(11) NOT NULL,
  `email_address` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `academic_staff_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student`
--

INSERT INTO `student` (`id`, `user_id`, `full_name`, `department_id`, `email_address`, `created_at`, `academic_staff_id`) VALUES
(1, 4, 'hana', 14, 'hana@test.my', '2026-12-09 03:40:53', 1),
(2, 7, 'fikriah', 14, 'fikriah@test.my', '2026-12-09 09:02:39', 2);

-- --------------------------------------------------------

--
-- Table structure for table `supervisor`
--

CREATE TABLE `supervisor` (
  `id` int(11) NOT NULL,
  `title` varchar(20) DEFAULT NULL,
  `supervisor_name` varchar(100) NOT NULL,
  `department_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `upload_file`
--

CREATE TABLE `upload_file` (
  `id` int(11) NOT NULL,
  `usage_id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_type` varchar(255) DEFAULT NULL,
  `uploaded_on` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `upload_file`
--

INSERT INTO `upload_file` (`id`, `usage_id`, `title`, `description`, `file_name`, `file_type`, `uploaded_on`) VALUES
(1, 2, 'popopo', NULL, 'dff71b34b3522d5fb724eb84afbc1a5b.pdf', 'application/octet-stream', '2026-12-10 03:47:24'),
(2, 3, 'lll', NULL, '46077b9116cafab8ea3012ca379cf1a4.docx', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', '2026-12-10 03:49:13'),
(3, 2, 'kkkk', NULL, '8c3ba8bf4bd6923aea8406016c65cfad.pdf', 'application/octet-stream', '2026-12-10 03:49:41'),
(4, 2, 'lklklk', NULL, '66e44a868837c7edad8cee59770c51c7.pdf', 'application/octet-stream', '2026-12-10 03:52:48'),
(5, 3, 'asdf', NULL, 'd52ce2255885212839499beb67bc9d78.pdf', 'application/octet-stream', '2026-12-10 03:53:29'),
(6, 2, 'mnn', NULL, 'cb5b9bb5536b77abdccad6f5f54cc4af.pdf', 'application/octet-stream', '2026-12-10 03:54:21');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role_id` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `profile_completed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password_hash`, `role_id`, `is_active`, `profile_completed`, `created_at`) VALUES
(1, 'najihah', '$2y$10$lc93x0GrzHXwfzeWqaZNqujwTXeXJQwkMKKV8yJnazZy6HqPfWojC', 1, 1, 0, '2026-12-08 11:45:03'),
(2, 'manager', '$2y$10$0SBYQy72hR2eizi7dC9joe5FkAEcHpxl3egc8gVHOHuB0XZUJ4GVO', 2, 1, 0, '2026-12-08 12:00:56'),
(3, 'operator', '$2y$10$kA6tfCXFqr85VD4BsJy3C.03LpVmN.6RIzy4L4EPVQa1jc.AiQ122', 3, 1, 1, '2026-12-08 12:01:25'),
(4, 'student', '$2y$10$dxkgzcnhLUWCT.9bHBldde3YAwe9vV/B1aaSXr3ru6kqCgsTbkedu', 4, 1, 1, '2026-12-08 12:01:42'),
(5, 'staff', '$2y$10$jJ.qKCCFJ4FTpWTQWsTdk..IGXEVjXo3IvbYqPwPZr3rNaIQUogKO', 5, 1, 1, '2026-12-08 12:01:55'),
(6, 'staff2', '$2y$12$YF3rm9bwvXeabAqKhaxua.KcEyfs/DafY96vZMC1kdhCxKwQ/fz/q', 5, 1, 1, '2026-12-09 04:09:32'),
(7, 'student2', '$2y$12$W78REh430t4XjOz/YA8khuJ6M4OwLsWg.8SzU9S76Py7DCDIuwtOO', 4, 1, 1, '2026-12-09 09:01:46'),
(8, 'test2', '$2y$12$3ZlNTarXHg7h9BsjzIjn0OpL5FrwphzeGQcQGoiVtIOhNqsgmjLNe', 5, 1, 1, '2026-12-10 02:50:09');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `academic_staff`
--
ALTER TABLE `academic_staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `analytical_instrument`
--
ALTER TABLE `analytical_instrument`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `department`
--
ALTER TABLE `department`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `instrument_usage`
--
ALTER TABLE `instrument_usage`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `instrument_id` (`instrument_id`);

--
-- Indexes for table `manager`
--
ALTER TABLE `manager`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `operator`
--
ALTER TABLE `operator`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `operator_instrument`
--
ALTER TABLE `operator_instrument`
  ADD PRIMARY KEY (`operator_id`,`instrument_id`),
  ADD KEY `instrument_id` (`instrument_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_name` (`role_name`);

--
-- Indexes for table `student`
--
ALTER TABLE `student`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `department_id` (`department_id`),
  ADD KEY `academic_staff_id` (`academic_staff_id`);

--
-- Indexes for table `supervisor`
--
ALTER TABLE `supervisor`
  ADD PRIMARY KEY (`id`),
  ADD KEY `department_id` (`department_id`);

--
-- Indexes for table `upload_file`
--
ALTER TABLE `upload_file`
  ADD PRIMARY KEY (`id`),
  ADD KEY `usage_id` (`usage_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `academic_staff`
--
ALTER TABLE `academic_staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `analytical_instrument`
--
ALTER TABLE `analytical_instrument`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `department`
--
ALTER TABLE `department`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `instrument_usage`
--
ALTER TABLE `instrument_usage`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `manager`
--
ALTER TABLE `manager`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `operator`
--
ALTER TABLE `operator`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `student`
--
ALTER TABLE `student`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `supervisor`
--
ALTER TABLE `supervisor`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `upload_file`
--
ALTER TABLE `upload_file`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `academic_staff`
--
ALTER TABLE `academic_staff`
  ADD CONSTRAINT `academic_staff_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `academic_staff_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `department` (`id`);

--
-- Constraints for table `instrument_usage`
--
ALTER TABLE `instrument_usage`
  ADD CONSTRAINT `instrument_usage_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `instrument_usage_ibfk_2` FOREIGN KEY (`instrument_id`) REFERENCES `analytical_instrument` (`id`);

--
-- Constraints for table `manager`
--
ALTER TABLE `manager`
  ADD CONSTRAINT `manager_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `operator`
--
ALTER TABLE `operator`
  ADD CONSTRAINT `operator_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `operator_instrument`
--
ALTER TABLE `operator_instrument`
  ADD CONSTRAINT `operator_instrument_ibfk_1` FOREIGN KEY (`operator_id`) REFERENCES `operator` (`id`),
  ADD CONSTRAINT `operator_instrument_ibfk_2` FOREIGN KEY (`instrument_id`) REFERENCES `analytical_instrument` (`id`);

--
-- Constraints for table `student`
--
ALTER TABLE `student`
  ADD CONSTRAINT `student_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `student_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `department` (`id`),
  ADD CONSTRAINT `student_ibfk_3` FOREIGN KEY (`academic_staff_id`) REFERENCES `academic_staff` (`id`);

--
-- Constraints for table `supervisor`
--
ALTER TABLE `supervisor`
  ADD CONSTRAINT `supervisor_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `department` (`id`);

--
-- Constraints for table `upload_file`
--
ALTER TABLE `upload_file`
  ADD CONSTRAINT `upload_file_ibfk_1` FOREIGN KEY (`usage_id`) REFERENCES `instrument_usage` (`id`);

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `users_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
