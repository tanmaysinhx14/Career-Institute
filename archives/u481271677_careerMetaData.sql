-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 18, 2026 at 09:08 AM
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
('app_status', 'DEPLOYED_MODE'),
('malpractice_threshold', '3');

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
(1, '12-CBSE-Science', '2026-07-01 03:30:00', '[\"CI-ST20260001\"]');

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
('clearDeviceDetails', '2026-07-16 18:23:27', 'OK', 'Sessions deleted: 0'),
('clearExpiredNotifications', '2026-07-16 18:23:28', 'OK', 'Notifications deleted: 0'),
('clearExpiredRateLimits', '2026-07-16 18:23:30', 'OK', 'Rate limit rows deleted: 0'),
('decayMalpracticeCounters', '2026-07-16 18:23:29', 'OK', 'Counters decayed: 0'),
('deleteDeactivatedUsers', '2026-07-16 18:23:28', 'OK', 'Students deleted: 0'),
('reportMalpracticeActivity', '2026-07-16 18:23:30', 'OK', 'Report emails queued: 0'),
('sendQueuedEmails', '2026-07-16 18:23:26', 'OK', 'Sent: 3, \r\n    Failed: 0');

-- --------------------------------------------------------

--
-- Table structure for table `email_records`
--

CREATE TABLE `email_records` (
  `email_id` bigint(20) UNSIGNED NOT NULL,
  `email_usercode` varchar(255) NOT NULL,
  `email_subject` varchar(255) NOT NULL,
  `email_body` longtext NOT NULL,
  `email_recipient` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `email_records`
--

INSERT INTO `email_records` (`email_id`, `email_usercode`, `email_subject`, `email_body`, `email_recipient`) VALUES
(18, 'CI-AD20250001', 'Login Attempt Notification | Career Institute', '<!DOCTYPE html>\r\n            <html lang=\"en\">\r\n            <head>\r\n              <meta charset=\"UTF-8\">\r\n              <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\r\n              <title>New Login Detected</title>\r\n            </head>\r\n            <body style=\"margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;\">\r\n              <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"background-color:#f4f7f9; padding:20px 0;\">\r\n                <tr>\r\n                  <td align=\"center\" style=\"padding:40px 16px;\">\r\n                    <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);\">\r\n  \r\n                      <tr>\r\n                        <td align=\"center\" style=\"background-color:#007BFF; padding:15px 24px;\">\r\n                          <h1 style=\"margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;\">Career Institute</h1>\r\n                        </td>\r\n                      </tr>\r\n  \r\n                      <tr>\r\n                        <td style=\"padding:36px 32px 24px;\">\r\n                          <h2 style=\"margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;\">New Login Detected</h2>\r\n                          <p style=\"margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;\">\r\n                            A successful login was recorded for <strong style=\"color:#111827;\">careerinstitutepatna@gmail.com</strong>.\r\n                            Here are the details of the session:\r\n                          </p>\r\n  \r\n                          <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;\">\r\n                            \r\n    <tr>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Time</td>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">2026-07-17 23:08:43</td>\r\n    </tr>\r\n    <tr>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">IP Address</td>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">::1</td>\r\n    </tr>\r\n    <tr>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Browser</td>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Google Chrome 150.0.0.0</td>\r\n    </tr>\r\n    <tr>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Platform</td>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">Windows</td>\r\n    </tr>\r\n    <tr>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Device Type</td>\r\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Desktop</td>\r\n    </tr>\r\n                          </table>\r\n  \r\n                          <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;\">\r\n                            <tr>\r\n                              <td style=\"padding:16px;\">\r\n                                <p style=\"margin:0; font-size:14px; color:#92400e; line-height:1.6;\">\r\n                                  <strong>Don\'t recognize this activity?</strong> Change your password immediately or contact\r\n                                  <a href=\"mailto:careerinstitutepatna@gmail.com\" style=\"color:#d97706; text-decoration:underline; font-weight:500;\">Career Institute support</a>.\r\n                                </p>\r\n                              </td>\r\n                            </tr>\r\n                          </table>\r\n                        </td>\r\n                      </tr>\r\n  \r\n                      <tr>\r\n                        <td style=\"padding:0 32px 32px;\">\r\n                          <hr style=\"border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;\">\r\n                          <p style=\"margin:0 0 4px; font-size:14px; color:#4b5563;\">Best regards,</p>\r\n                          <p style=\"margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;\">The Career Institute Team</p>\r\n                          <p style=\"margin:0; font-size:13px; color:#9ca3af; font-style:italic;\">Your Future, Our Commitment.</p>\r\n                        </td>\r\n                      </tr>\r\n  \r\n                    </table>\r\n                    \r\n                    <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px;\">\r\n                      <tr>\r\n                        <td align=\"center\" style=\"padding:24px 20px; color:#9ca3af;\">\r\n                          <p style=\"margin:0 0 8px; font-size:12px; line-height:1.6;\">\r\n                            You received this because a login was detected on your\r\n                            <a href=\"https://careerinstitute.co.in\" style=\"color:#9ca3af; text-decoration:underline;\">Career Institute</a> account.\r\n                          </p>\r\n                          <p style=\"margin:0; font-size:12px;\">\r\n                            K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020\r\n                          </p>\r\n                        </td>\r\n                      </tr>\r\n                    </table>\r\n  \r\n                  </td>\r\n                </tr>\r\n              </table>\r\n            </body>\r\n            </html>', 'careerinstitutepatna@gmail.com');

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
(1, 'Welcome to Career Institute', 'This application enables everyone to access their personal information, academic data and services at one platform.', '2026-07-20T00:00', 'student', '[\"5-CBSE-NULL\",\"6-CBSE-NULL\",\"7-CBSE-NULL\",\"8-CBSE-NULL\",\"9-CBSE-NULL\",\"10-CBSE-NULL\",\"11-CBSE-Science\",\"11-CBSE-Arts\",\"12-CBSE-Science\",\"12-CBSE-Arts\",\"7-BSEB-NULL\",\"8-BSEB-NULL\",\"9-BSEB-NULL\",\"10-BSEB-NULL\",\"11-BSEB-Science\",\"11-BSEB-Arts\",\"12-BSEB-Science\",\"12-BSEB-Arts\"]'),
(2, 'Welcome to Career Institute', 'This application enables everyone to access their personal information, academic data and services at one platform.', '2026-07-20T12:00', 'faculty', '[]');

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
-- Indexes for table `email_records`
--
ALTER TABLE `email_records`
  ADD PRIMARY KEY (`email_id`);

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `app_rate_limits`
--
ALTER TABLE `app_rate_limits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `attendance_records`
--
ALTER TABLE `attendance_records`
  MODIFY `attendance_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `class_records`
--
ALTER TABLE `class_records`
  MODIFY `record_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `class_record_payments`
--
ALTER TABLE `class_record_payments`
  MODIFY `payment_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `email_records`
--
ALTER TABLE `email_records`
  MODIFY `email_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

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
