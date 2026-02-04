-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 04, 2026 at 06:05 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `organization_tool`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password`, `email`, `created_at`) VALUES
(1, 'admin', '$2y$10$ABC123ABC123ABC123ABC123ABC123ABC123ABC123ABC123ABC123ABC123AB', 'admin@organization.com', '2026-01-29 16:36:02');

-- --------------------------------------------------------

--
-- Table structure for table `castes`
--

CREATE TABLE `castes` (
  `id` int(11) NOT NULL,
  `caste_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `castes`
--

INSERT INTO `castes` (`id`, `caste_name`, `created_at`) VALUES
(1, 'General', '2026-01-29 16:36:02'),
(2, 'OBC', '2026-01-29 16:36:02'),
(3, 'SC', '2026-01-29 16:36:02'),
(4, 'ST', '2026-01-29 16:36:02'),
(5, 'Other', '2026-01-29 16:36:02'),
(6, 'Kapu', '2026-01-31 05:55:34');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `username`, `password`, `full_name`, `email`, `phone`, `is_active`, `created_by`, `created_at`) VALUES
(1, 'pravalika', '$2y$10$fVRUbw8Xx77V/8hq2AIGae5GeAj1Hs7Cdho9R9x7iAutnBFdnQbqe', 'pravalika', 'p@gmail.com', '8978155892', 1, 1, '2026-01-29 16:38:19');

-- --------------------------------------------------------

--
-- Table structure for table `leads`
--

CREATE TABLE `leads` (
  `id` int(11) NOT NULL,
  `profile_id` int(11) NOT NULL,
  `lead_name` varchar(100) NOT NULL,
  `lead_number` varchar(20) NOT NULL,
  `lead_date` date NOT NULL,
  `employee_id` int(11) NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `leads`
--

INSERT INTO `leads` (`id`, `profile_id`, `lead_name`, `lead_number`, `lead_date`, `employee_id`, `notes`, `created_at`) VALUES
(1, 1, 'sravani', '9701576497', '2026-01-31', 1, 'software', '2026-01-31 06:13:22'),
(2, 1, 'gedhala', '9701597854', '2026-02-03', 1, 'hansome', '2026-01-31 06:14:53');

-- --------------------------------------------------------

--
-- Table structure for table `matches`
--

CREATE TABLE `matches` (
  `id` int(11) NOT NULL,
  `profile_id` int(11) NOT NULL,
  `match_date` date NOT NULL,
  `description` text DEFAULT NULL,
  `employee_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `matches`
--

INSERT INTO `matches` (`id`, `profile_id`, `match_date`, `description`, `employee_id`, `created_at`) VALUES
(1, 1, '2026-02-04', 'deff', 1, '2026-02-04 16:49:43');

-- --------------------------------------------------------

--
-- Table structure for table `profiles`
--

CREATE TABLE `profiles` (
  `id` int(11) NOT NULL,
  `customer_name` varchar(100) NOT NULL,
  `surname` varchar(100) NOT NULL,
  `caste_id` int(11) NOT NULL,
  `sub_caste_id` int(11) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `alternate_phone` varchar(20) DEFAULT NULL,
  `marriage_status` enum('1st_marriage','2nd_marriage') NOT NULL,
  `gender` enum('male','female','other') NOT NULL,
  `date_of_birth` date NOT NULL,
  `education` varchar(100) DEFAULT NULL,
  `job` varchar(100) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `profiles`
--

INSERT INTO `profiles` (`id`, `customer_name`, `surname`, `caste_id`, `sub_caste_id`, `phone_number`, `alternate_phone`, `marriage_status`, `gender`, `date_of_birth`, `education`, `job`, `salary`, `photo`, `created_by`, `created_at`) VALUES
(1, 'Durga', 'kumili', 6, 14, '7569575863', '8978155892', '1st_marriage', 'male', '2002-01-03', 'MCA', 'Software Engineer', 4.00, 'uploads/photos/1769839638_WhatsApp Image 2026-01-28 at 4.12.17 PM.jpeg', 1, '2026-01-31 06:07:18');

-- --------------------------------------------------------

--
-- Table structure for table `profile_assignments`
--

CREATE TABLE `profile_assignments` (
  `id` int(11) NOT NULL,
  `profile_id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `assigned_by` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `profile_assignments`
--

INSERT INTO `profile_assignments` (`id`, `profile_id`, `employee_id`, `start_date`, `end_date`, `assigned_by`, `assigned_at`) VALUES
(1, 1, 1, '2026-01-31', '2026-02-15', 1, '2026-01-31 06:10:06');

-- --------------------------------------------------------

--
-- Table structure for table `sub_castes`
--

CREATE TABLE `sub_castes` (
  `id` int(11) NOT NULL,
  `caste_id` int(11) NOT NULL,
  `sub_caste_name` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `sub_castes`
--

INSERT INTO `sub_castes` (`id`, `caste_id`, `sub_caste_name`, `created_at`) VALUES
(1, 1, 'Brahmin', '2026-01-29 16:36:02'),
(2, 1, 'Kshatriya', '2026-01-29 16:36:02'),
(3, 1, 'Vaishya', '2026-01-29 16:36:02'),
(4, 2, 'Yadav', '2026-01-29 16:36:02'),
(5, 2, 'Kurmi', '2026-01-29 16:36:02'),
(6, 2, 'Jat', '2026-01-29 16:36:02'),
(7, 3, 'Chamar', '2026-01-29 16:36:02'),
(8, 3, 'Dhobi', '2026-01-29 16:36:02'),
(9, 3, 'Mali', '2026-01-29 16:36:02'),
(10, 4, 'Bhil', '2026-01-29 16:36:02'),
(11, 4, 'Gond', '2026-01-29 16:36:02'),
(12, 4, 'Santhal', '2026-01-29 16:36:02'),
(13, 5, 'Other Category', '2026-01-29 16:36:02'),
(14, 6, 'thurupu kapu', '2026-01-31 05:55:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `castes`
--
ALTER TABLE `castes`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `leads`
--
ALTER TABLE `leads`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profile_id` (`profile_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `matches`
--
ALTER TABLE `matches`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profile_id` (`profile_id`),
  ADD KEY `employee_id` (`employee_id`);

--
-- Indexes for table `profiles`
--
ALTER TABLE `profiles`
  ADD PRIMARY KEY (`id`),
  ADD KEY `caste_id` (`caste_id`),
  ADD KEY `sub_caste_id` (`sub_caste_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `profile_assignments`
--
ALTER TABLE `profile_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `profile_id` (`profile_id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `assigned_by` (`assigned_by`);

--
-- Indexes for table `sub_castes`
--
ALTER TABLE `sub_castes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `caste_id` (`caste_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `castes`
--
ALTER TABLE `castes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `leads`
--
ALTER TABLE `leads`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `matches`
--
ALTER TABLE `matches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `profiles`
--
ALTER TABLE `profiles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `profile_assignments`
--
ALTER TABLE `profile_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sub_castes`
--
ALTER TABLE `sub_castes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `admins` (`id`);

--
-- Constraints for table `leads`
--
ALTER TABLE `leads`
  ADD CONSTRAINT `leads_ibfk_1` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leads_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`);

--
-- Constraints for table `matches`
--
ALTER TABLE `matches`
  ADD CONSTRAINT `matches_ibfk_1` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `matches_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`);

--
-- Constraints for table `profiles`
--
ALTER TABLE `profiles`
  ADD CONSTRAINT `profiles_ibfk_1` FOREIGN KEY (`caste_id`) REFERENCES `castes` (`id`),
  ADD CONSTRAINT `profiles_ibfk_2` FOREIGN KEY (`sub_caste_id`) REFERENCES `sub_castes` (`id`),
  ADD CONSTRAINT `profiles_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `employees` (`id`);

--
-- Constraints for table `profile_assignments`
--
ALTER TABLE `profile_assignments`
  ADD CONSTRAINT `profile_assignments_ibfk_1` FOREIGN KEY (`profile_id`) REFERENCES `profiles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `profile_assignments_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `profile_assignments_ibfk_3` FOREIGN KEY (`assigned_by`) REFERENCES `admins` (`id`);

--
-- Constraints for table `sub_castes`
--
ALTER TABLE `sub_castes`
  ADD CONSTRAINT `sub_castes_ibfk_1` FOREIGN KEY (`caste_id`) REFERENCES `castes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
