-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 04, 2026 at 09:35 PM
-- Server version: 11.8.8-MariaDB-log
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
CREATE DATABASE IF NOT EXISTS `u481271677_careerMetaData` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `u481271677_careerMetaData`;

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
('active_subjectlist', '[\"Science\",\"Physics\",\"Chemistry\",\"Biology\",\"Social Science\",\"History\",\"Civics\",\"Geography\",\"Economics\",\"English\",\"Mathematics\",\"Hindi\",\"Sanskrit\",\"Political Science\",\"Psychology\",\"Sociology\",\"Home Sciences\"]'),
('app_status', 'DEPLOYED_MODE');

-- --------------------------------------------------------

--
-- Table structure for table `app_errorLog`
--

CREATE TABLE `app_errorLog` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `error_code` varchar(32) NOT NULL,
  `error_usercode` varchar(255) DEFAULT NULL,
  `error_user_role` varchar(16) DEFAULT NULL,
  `error_url` varchar(255) NOT NULL,
  `error_type` varchar(32) NOT NULL,
  `error_desc` text NOT NULL,
  `error_severity` varchar(16) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_errorLog`
--

INSERT INTO `app_errorLog` (`id`, `error_code`, `error_usercode`, `error_user_role`, `error_url`, `error_type`, `error_desc`, `error_severity`, `created_at`) VALUES
(1, 'CI-FUNC-DB_R-019', NULL, NULL, 'https://localhost/login/', 'DB_R', 'Database column existence check fails.: Error checking Database Column Exists: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near \'?\' at line 1', 'error', '2026-07-02 11:06:14'),
(2, 'CI-FUNC-DB_R-019', 'CI-ST20260001', 'student', 'https://localhost/profile/', 'DB_R', 'Database column existence check fails.: Error checking Database Column Exists: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near \'?\' at line 1', 'error', '2026-07-02 11:15:30'),
(3, 'CI-FUNC-DB_R-019', 'CI-AD20250001', 'admin', 'https://localhost/profile/', 'DB_R', 'Database column existence check fails.: Error checking Database Column Exists: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near \'?\' at line 1', 'error', '2026-07-02 11:19:47'),
(4, 'CI-FUNC-DB_R-021', NULL, NULL, 'https://localhost/login/', 'DB_R', 'Database column existence check fails.: Error checking Database Column Exists: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near \'?\' at line 1', 'error', '2026-07-04 20:09:51');

-- --------------------------------------------------------

--
-- Table structure for table `app_rate_limits`
--

CREATE TABLE `app_rate_limits` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `limiter_key` char(64) NOT NULL,
  `action_key` varchar(80) NOT NULL,
  `identity_hash` char(64) NOT NULL,
  `attempts` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `window_started_at` datetime NOT NULL,
  `blocked_until` datetime DEFAULT NULL,
  `last_attempt_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_rate_limits`
--

INSERT INTO `app_rate_limits` (`id`, `limiter_key`, `action_key`, `identity_hash`, `attempts`, `window_started_at`, `blocked_until`, `last_attempt_at`, `created_at`, `updated_at`) VALUES
(1, '0e7d370b7112b872a1801783370354048c210e155024d3cabe38410f3db7306a', 'accounts_student_registration', '220f7de81e41cc9087932f84add8240edabe286ad8610c62d63057496786b585', 3, '2026-07-04 14:50:34', NULL, '2026-07-04 14:56:31', '2026-07-04 09:20:34', '2026-07-04 14:56:31'),
(2, '7c9a6ce7b38b173a2602fbf45d253b54df0be3370099650e1bf0600f49a72596', 'accounts_login', '933144432418b6b19bffdb5b12ff41029ca565eecce38c91f8690772863953da', 0, '2026-07-04 14:57:40', '2026-07-04 15:02:40', '2026-07-04 14:57:40', '2026-07-04 09:21:03', '2026-07-04 14:57:40');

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
(2, '12-CBSE-Science', '2026-06-07 00:00:00', '[\"CI-ST20260001\"]'),
(7, '12-CBSE-Science', '2026-06-08 03:30:00', '[\"CI-ST20260001\"]');

-- --------------------------------------------------------

--
-- Table structure for table `class_rank_cache`
--

CREATE TABLE `class_rank_cache` (
  `batch_code` varchar(64) NOT NULL,
  `academic_year_start` smallint(5) UNSIGNED NOT NULL,
  `rank_data` mediumtext NOT NULL,
  `computed_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_rank_cache`
--

INSERT INTO `class_rank_cache` (`batch_code`, `academic_year_start`, `rank_data`, `computed_at`) VALUES
('12-CBSE-Science', 2026, '{\"CI-ST20260001\":{\"avg_pct\":81.82,\"rank\":1}}', '2026-07-03 18:07:19');

-- --------------------------------------------------------

--
-- Table structure for table `class_records`
--

CREATE TABLE `class_records` (
  `record_id` int(10) UNSIGNED NOT NULL,
  `faculty_usercode` varchar(64) NOT NULL,
  `batch_code` varchar(64) NOT NULL,
  `subject` varchar(64) NOT NULL,
  `chapter` varchar(255) NOT NULL,
  `topic` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `word_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `record_timestamp` datetime NOT NULL DEFAULT current_timestamp(),
  `payment_ref` char(16) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `class_record_payments`
--

CREATE TABLE `class_record_payments` (
  `payment_id` int(10) UNSIGNED NOT NULL,
  `payment_ref` char(16) NOT NULL,
  `faculty_usercode` varchar(64) NOT NULL,
  `paid_by_usercode` varchar(64) NOT NULL,
  `period_from` date NOT NULL,
  `period_to` date NOT NULL,
  `record_count` smallint(5) UNSIGNED NOT NULL DEFAULT 0,
  `notes` varchar(255) DEFAULT NULL,
  `payment_timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `class_record_payments`
--

INSERT INTO `class_record_payments` (`payment_id`, `payment_ref`, `faculty_usercode`, `paid_by_usercode`, `period_from`, `period_to`, `record_count`, `notes`, `payment_timestamp`) VALUES
(1, 'PAY2606242E5CE82', 'CI-FC20260001', 'CI-AD20250001', '2026-06-22', '2026-06-24', 1, NULL, '2026-06-24 08:30:27'),
(2, 'PAY2606249F8E294', 'CI-FC20260001', 'CI-AD20250001', '2026-06-22', '2026-06-24', 1, 'Test Payment', '2026-06-24 08:33:34');

-- --------------------------------------------------------

--
-- Table structure for table `cron_run_log`
--

CREATE TABLE `cron_run_log` (
  `cron_name` varchar(64) NOT NULL,
  `last_run_timestamp` datetime DEFAULT NULL,
  `last_status` varchar(16) DEFAULT NULL,
  `last_summary` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `cron_run_log`
--

INSERT INTO `cron_run_log` (`cron_name`, `last_run_timestamp`, `last_status`, `last_summary`) VALUES
('clearDeviceDetails', '2026-07-02 12:57:05', 'OK', 'Sessions deleted: 0'),
('clearExpiredNotifications', '2026-07-04 17:13:06', 'OK', 'Notifications deleted: 0'),
('deleteDeactivatedUsers', '2026-07-04 17:13:06', 'OK', 'Students deleted: 0'),
('sendQueuedEmails', '2026-07-05 03:04:06', 'OK', 'Sent: 0, Failed: 0');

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

-- --------------------------------------------------------

--
-- Table structure for table `test_definitions`
--

CREATE TABLE `test_definitions` (
  `test_id` int(10) UNSIGNED NOT NULL,
  `admin_usercode` varchar(64) NOT NULL,
  `batch_code` varchar(64) NOT NULL,
  `subject` varchar(64) NOT NULL,
  `chapter` varchar(255) NOT NULL,
  `full_marks` smallint(5) UNSIGNED NOT NULL,
  `test_date` date NOT NULL,
  `created_timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_definitions`
--

INSERT INTO `test_definitions` (`test_id`, `admin_usercode`, `batch_code`, `subject`, `chapter`, `full_marks`, `test_date`, `created_timestamp`) VALUES
(1, 'CI-AD20250001', '12-CBSE-Science', 'Physics', 'Electrostatics', 100, '2026-04-06', '2026-07-03 18:05:40'),
(2, 'CI-AD20250001', '12-CBSE-Science', 'Chemistry', 'Solid State', 50, '2026-04-09', '2026-07-03 18:05:40'),
(3, 'CI-AD20250001', '12-CBSE-Science', 'Mathematics', 'Relations and Functions', 80, '2026-04-14', '2026-07-03 18:05:40'),
(4, 'CI-AD20250001', '12-CBSE-Science', 'English', 'Prose Unit 1', 30, '2026-04-20', '2026-07-03 18:05:40'),
(5, 'CI-AD20250001', '12-CBSE-Science', 'Physics', 'Current Electricity', 60, '2026-04-27', '2026-07-03 18:05:40'),
(6, 'CI-AD20250001', '12-CBSE-Science', 'Chemistry', 'Solutions', 50, '2026-05-04', '2026-07-03 18:05:40'),
(7, 'CI-AD20250001', '12-CBSE-Science', 'Mathematics', 'Inverse Trigonometric Functions', 25, '2026-05-08', '2026-07-03 18:05:40'),
(8, 'CI-AD20250001', '12-CBSE-Science', 'Physics', 'Magnetic Effects of Current', 100, '2026-05-13', '2026-07-03 18:05:40'),
(9, 'CI-AD20250001', '12-CBSE-Science', 'Biology', 'Reproduction in Organisms', 40, '2026-05-18', '2026-07-03 18:05:40'),
(10, 'CI-AD20250001', '12-CBSE-Science', 'Mathematics', 'Matrices', 80, '2026-05-25', '2026-07-03 18:05:40'),
(11, 'CI-AD20250001', '12-CBSE-Science', 'Chemistry', 'Electrochemistry', 60, '2026-05-29', '2026-07-03 18:05:40'),
(12, 'CI-AD20250001', '12-CBSE-Science', 'Physics', 'Electromagnetic Induction', 50, '2026-06-03', '2026-07-03 18:05:40'),
(13, 'CI-AD20250001', '12-CBSE-Science', 'English', 'Poetry Unit 1', 20, '2026-06-08', '2026-07-03 18:05:40'),
(14, 'CI-AD20250001', '12-CBSE-Science', 'Mathematics', 'Determinants', 100, '2026-06-12', '2026-07-03 18:05:40'),
(15, 'CI-AD20250001', '12-CBSE-Science', 'Chemistry', 'Chemical Kinetics', 50, '2026-06-17', '2026-07-03 18:05:40'),
(16, 'CI-AD20250001', '12-CBSE-Science', 'Physics', 'Electromagnetic Waves', 30, '2026-06-22', '2026-07-03 18:05:40'),
(17, 'CI-AD20250001', '12-CBSE-Science', 'Biology', 'Genetics and Evolution', 60, '2026-06-27', '2026-07-03 18:05:40'),
(18, 'CI-AD20250001', '12-CBSE-Science', 'Mathematics', 'Continuity and Differentiability', 80, '2026-07-01', '2026-07-03 18:05:40');

-- --------------------------------------------------------

--
-- Table structure for table `test_scores`
--

CREATE TABLE `test_scores` (
  `score_id` int(10) UNSIGNED NOT NULL,
  `test_id` int(10) UNSIGNED NOT NULL,
  `student_usercode` varchar(64) NOT NULL,
  `marks_obtained` decimal(6,2) DEFAULT NULL,
  `status` enum('present','absent') NOT NULL DEFAULT 'present'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_scores`
--

INSERT INTO `test_scores` (`score_id`, `test_id`, `student_usercode`, `marks_obtained`, `status`) VALUES
(1, 1, 'CI-ST20260001', 82.00, 'present'),
(2, 2, 'CI-ST20260001', 41.50, 'present'),
(3, 3, 'CI-ST20260001', 65.00, 'present'),
(4, 4, 'CI-ST20260001', 24.00, 'present'),
(5, 5, 'CI-ST20260001', NULL, 'absent'),
(6, 6, 'CI-ST20260001', 38.00, 'present'),
(7, 7, 'CI-ST20260001', 19.50, 'present'),
(8, 8, 'CI-ST20260001', 91.00, 'present'),
(9, 9, 'CI-ST20260001', 33.00, 'present'),
(10, 10, 'CI-ST20260001', 70.00, 'present'),
(11, 11, 'CI-ST20260001', NULL, 'absent'),
(12, 12, 'CI-ST20260001', 44.00, 'present'),
(13, 13, 'CI-ST20260001', 16.00, 'present'),
(14, 14, 'CI-ST20260001', 88.00, 'present'),
(15, 15, 'CI-ST20260001', 29.50, 'present'),
(16, 16, 'CI-ST20260001', 27.00, 'present'),
(17, 17, 'CI-ST20260001', 52.00, 'present'),
(18, 18, 'CI-ST20260001', 61.00, 'present');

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
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_usercode` (`error_usercode`),
  ADD KEY `idx_error_type` (`error_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `app_rate_limits`
--
ALTER TABLE `app_rate_limits`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_app_rate_limits_limiter` (`limiter_key`),
  ADD KEY `idx_app_rate_limits_action_identity` (`action_key`,`identity_hash`),
  ADD KEY `idx_app_rate_limits_blocked_until` (`blocked_until`);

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
-- Indexes for table `class_rank_cache`
--
ALTER TABLE `class_rank_cache`
  ADD PRIMARY KEY (`batch_code`,`academic_year_start`);

--
-- Indexes for table `class_records`
--
ALTER TABLE `class_records`
  ADD PRIMARY KEY (`record_id`),
  ADD KEY `idx_cr_faculty` (`faculty_usercode`),
  ADD KEY `idx_cr_batch` (`batch_code`),
  ADD KEY `idx_cr_faculty_batch_subj` (`faculty_usercode`,`batch_code`,`subject`),
  ADD KEY `idx_cr_timestamp` (`record_timestamp`),
  ADD KEY `idx_cr_chapter_lookup` (`faculty_usercode`,`batch_code`,`subject`,`chapter`),
  ADD KEY `idx_cr_payment_ref` (`payment_ref`);

--
-- Indexes for table `class_record_payments`
--
ALTER TABLE `class_record_payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD UNIQUE KEY `uq_crp_ref` (`payment_ref`),
  ADD KEY `idx_crp_faculty` (`faculty_usercode`),
  ADD KEY `idx_crp_ts` (`payment_timestamp`);

--
-- Indexes for table `cron_run_log`
--
ALTER TABLE `cron_run_log`
  ADD PRIMARY KEY (`cron_name`);

--
-- Indexes for table `notification_records`
--
ALTER TABLE `notification_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notification_role_expiry` (`notification_user_role`,`notification_expire_timestamp`);

--
-- Indexes for table `test_definitions`
--
ALTER TABLE `test_definitions`
  ADD PRIMARY KEY (`test_id`),
  ADD KEY `idx_td_batch_subject` (`batch_code`,`subject`),
  ADD KEY `idx_td_batch_date` (`batch_code`,`test_date`),
  ADD KEY `idx_td_date` (`test_date`);

--
-- Indexes for table `test_scores`
--
ALTER TABLE `test_scores`
  ADD PRIMARY KEY (`score_id`),
  ADD UNIQUE KEY `uq_ts_test_student` (`test_id`,`student_usercode`),
  ADD KEY `idx_ts_student` (`student_usercode`),
  ADD KEY `idx_ts_test` (`test_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `app_errorLog`
--
ALTER TABLE `app_errorLog`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `app_rate_limits`
--
ALTER TABLE `app_rate_limits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `attendance_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `class_records`
--
ALTER TABLE `class_records`
  MODIFY `record_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `class_record_payments`
--
ALTER TABLE `class_record_payments`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notification_records`
--
ALTER TABLE `notification_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `test_definitions`
--
ALTER TABLE `test_definitions`
  MODIFY `test_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `test_scores`
--
ALTER TABLE `test_scores`
  MODIFY `score_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `test_scores`
--
ALTER TABLE `test_scores`
  ADD CONSTRAINT `fk_ts_test` FOREIGN KEY (`test_id`) REFERENCES `test_definitions` (`test_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
