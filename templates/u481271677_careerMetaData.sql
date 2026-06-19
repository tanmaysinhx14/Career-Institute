-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jun 12, 2026 at 02:56 PM
-- Server version: 11.8.6-MariaDB-log
-- PHP Version: 7.2.34

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u481271677_careerMetaData`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_configurations`
--

CREATE TABLE `app_configurations` (
  `parameter` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `app_configurations`
--

INSERT INTO `app_configurations` (`parameter`, `value`) VALUES
('active_batchlist', '[\"5-CBSE-NULL\",\"6-CBSE-NULL\",\"7-CBSE-NULL\",\"8-CBSE-NULL\",\"9-CBSE-NULL\",\"10-CBSE-NULL\",\"11-CBSE-Science\",\"11-CBSE-Arts\",\"12-CBSE-Science\",\"12-CBSE-Arts\",\"7-BSEB-NULL\",\"8-BSEB-NULL\",\"9-BSEB-NULL\",\"10-BSEB-NULL\",\"11-BSEB-Science\",\"11-BSEB-Arts\",\"12-BSEB-Science\",\"12-BSEB-Arts\"]'),
('app_status', 'DEPLOYED_MODE');

-- --------------------------------------------------------

--
-- Table structure for table `app_errorLog`
--

CREATE TABLE `app_errorLog` (
  `error_usercode` varchar(255) DEFAULT NULL,
  `error_url` varchar(255) DEFAULT NULL,
  `error_type` varchar(255) DEFAULT NULL,
  `error_desc` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_errorLog`
--

INSERT INTO `app_errorLog` (`error_usercode`, `error_url`, `error_type`, `error_desc`) VALUES
(NULL, 'http://localhost/notifications/', 'DATABASE', 'Error creating notification: SQLSTATE[42S02]: Base table or view not found: 1146 Table \'u481271677_careerUser.notification_recorrds\' doesn\'t exist'),
(NULL, 'http://localhost/notifications/', 'DATABASE', 'Error creating notification: SQLSTATE[42S02]: Base table or view not found: 1146 Table \'u481271677_careerUser.notification_recorrds\' doesn\'t exist'),
(NULL, 'http://localhost/notifications/', 'DATABASE', 'Error creating notification: SQLSTATE[42S02]: Base table or view not found: 1146 Table \'u481271677_careerUser.notification_recorrds\' doesn\'t exist'),
('CI-AD20250001', 'http://localhost/batchlistManager/', 'DATABASE', 'Error occured while Updating Batchlist: SQLSTATE[42S02]: Base table or view not found: 1146 Table \'u481271677_careerUser.app_configurations\' doesn\'t exist'),
(NULL, 'http://localhost/facultyManager/', 'DATABASE', 'Error creating faculty record: SQLSTATE[42S22]: Column not found: 1054 Unknown column \'faculty_batch_list\' in \'INSERT INTO\'');

-- --------------------------------------------------------

--
-- Table structure for table `app_requestCounter`
--

CREATE TABLE `app_requestCounter` (
  `page_identifier` varchar(255) NOT NULL,
  `page_request_count` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_requestCounter`
--

INSERT INTO `app_requestCounter` (`page_identifier`, `page_request_count`) VALUES
('about_us', 1047),
('admission_procedure', 1063),
('changelogs', 308),
('contact_us', 647),
('courses', 1167),
('director_message', 412),
('faculties', 0),
('our_mission', 921),
('page_metrics', 389),
('routine_sitemap', 21628),
('routines', 24773),
('sitemaps', 390),
('terms_and_service', 262),
('welcome_page', 10678);

-- --------------------------------------------------------

--
-- Table structure for table `attendance_records`
--

CREATE TABLE `attendance_records` (
  `attendance_id` int(10) NOT NULL,
  `attendance_batch_code` varchar(255) NOT NULL,
  `attendance_timestamp` datetime DEFAULT NULL,
  `attendance_value` mediumtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `attendance_records`
--

INSERT INTO `attendance_records` (`attendance_id`, `attendance_batch_code`, `attendance_timestamp`, `attendance_value`) VALUES
(1, '12-CBSE-Science', '2026-06-08 00:00:00', '[\"CI-ST20260001\"]'),
(2, '12-CBSE-Science', '2026-06-07 00:00:00', '[\"CI-ST20260001\"]');

-- --------------------------------------------------------

--
-- Table structure for table `email_records`
--

CREATE TABLE `email_records` (
  `email_usercode` varchar(255) NOT NULL,
  `email_subject` varchar(255) NOT NULL,
  `email_body` longtext NOT NULL,
  `email_recipient` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notification_records`
--

CREATE TABLE `notification_records` (
  `id` int(11) NOT NULL,
  `notification_heading` varchar(255) NOT NULL,
  `notification_subheading` varchar(255) NOT NULL,
  `notification_expire_timestamp` varchar(255) NOT NULL,
  `notification_user_role` varchar(255) NOT NULL,
  `notification_batch_value` mediumtext NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notification_records`
--

INSERT INTO `notification_records` (`id`, `notification_heading`, `notification_subheading`, `notification_expire_timestamp`, `notification_user_role`, `notification_batch_value`) VALUES
(1, 'Welcome to Career Institute&#039;s Online Platform', 'We are introducing a new online platform designed to consolidate all academic solutions into a single, unified system.', '2027-01-01T00:00', 'student', '[\"5-CBSE-NULL\",\"6-CBSE-NULL\",\"7-CBSE-NULL\",\"8-CBSE-NULL\",\"9-CBSE-NULL\",\"10-CBSE-NULL\",\"11-CBSE-Science\",\"11-CBSE-Arts\",\"12-CBSE-Science\",\"12-CBSE-Arts\",\"7-BSEB-NULL\",\"8-BSEB-NULL\",\"9-BSEB-NULL\",\"10-BSEB-NULL\",\"11-BSEB-Science\",\"11-BSEB-Arts\",\"12-BSEB-Science\",\"12-BSEB-Arts\"]');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_configurations`
--
ALTER TABLE `app_configurations`
  ADD UNIQUE KEY `parameter` (`parameter`);

--
-- Indexes for table `app_errorLog`
--
ALTER TABLE `app_errorLog`
  ADD KEY `err_usercode` (`error_usercode`);

--
-- Indexes for table `app_requestCounter`
--
ALTER TABLE `app_requestCounter`
  ADD UNIQUE KEY `page_identifier` (`page_identifier`);

--
-- Indexes for table `attendance_records`
--
ALTER TABLE `attendance_records`
  ADD PRIMARY KEY (`attendance_id`),
  ADD KEY `attendance_batch_code` (`attendance_batch_code`);

--
-- Indexes for table `notification_records`
--
ALTER TABLE `notification_records`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `attendance_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notification_records`
--
ALTER TABLE `notification_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
