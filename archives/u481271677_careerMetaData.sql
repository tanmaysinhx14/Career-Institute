-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 03, 2026 at 05:59 PM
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
(3, 'CI-FUNC-DB_R-019', 'CI-AD20250001', 'admin', 'https://localhost/profile/', 'DB_R', 'Database column existence check fails.: Error checking Database Column Exists: SQLSTATE[42000]: Syntax error or access violation: 1064 You have an error in your SQL syntax; check the manual that corresponds to your MariaDB server version for the right syntax to use near \'?\' at line 1', 'error', '2026-07-02 11:19:47');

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
('clearExpiredNotifications', '2026-07-03 17:12:13', 'OK', 'Notifications deleted: 0'),
('deleteDeactivatedUsers', '2026-07-03 17:12:13', 'OK', 'Students deleted: 0'),
('sendQueuedEmails', '2026-07-03 17:41:06', 'OK', 'Sent: 0, Failed: 0');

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

--
-- Dumping data for table `email_records`
--

INSERT INTO `email_records` (`email_usercode`, `email_subject`, `email_body`, `email_recipient`) VALUES
('CI-AD20250001', 'Login Attempt Notification | Career Institute', '<!DOCTYPE html>\n          <html lang=\"en\">\n          <head>\n            <meta charset=\"UTF-8\">\n            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n            <title>New Login Detected</title>\n          </head>\n          <body style=\"margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;\">\n            <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"background-color:#f4f7f9; padding:20px 0;\">\n              <tr>\n                <td align=\"center\" style=\"padding:40px 16px;\">\n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);\">\n\n                    <tr>\n                      <td align=\"center\" style=\"background-color:#007BFF; padding:15px 24px;\">\n                        <h1 style=\"margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;\">Career Institute</h1>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:36px 32px 24px;\">\n                        <h2 style=\"margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;\">New Login Detected</h2>\n                        <p style=\"margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;\">\n                          A successful login was recorded for <strong style=\"color:#111827;\">careerinstitutepatna@gmail.com</strong>.\n                          Here are the details of the session:\n                        </p>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;\">\n                          \n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Time</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">2026-07-03 20:51:25</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">IP Address</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">::1</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Browser</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Microsoft Edge 150.0.0.0</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Platform</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">Windows</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Device Type</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Desktop</td>\n    </tr>\n                        </table>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;\">\n                          <tr>\n                            <td style=\"padding:16px;\">\n                              <p style=\"margin:0; font-size:14px; color:#92400e; line-height:1.6;\">\n                                <strong>Don\'t recognize this activity?</strong> Change your password immediately or contact\n                                <a href=\"mailto:careerinstitutepatna@gmail.com\" style=\"color:#d97706; text-decoration:underline; font-weight:500;\">Career Institute support</a>.\n                              </p>\n                            </td>\n                          </tr>\n                        </table>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:0 32px 32px;\">\n                        <hr style=\"border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;\">\n                        <p style=\"margin:0 0 4px; font-size:14px; color:#4b5563;\">Best regards,</p>\n                        <p style=\"margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;\">The Career Institute Team</p>\n                        <p style=\"margin:0; font-size:13px; color:#9ca3af; font-style:italic;\">Your Future, Our Commitment.</p>\n                      </td>\n                    </tr>\n\n                  </table>\n                  \n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px;\">\n                    <tr>\n                      <td align=\"center\" style=\"padding:24px 20px; color:#9ca3af;\">\n                        <p style=\"margin:0 0 8px; font-size:12px; line-height:1.6;\">\n                          You received this because a login was detected on your\n                          <a href=\"https://careerinstitute.co.in\" style=\"color:#9ca3af; text-decoration:underline;\">Career Institute</a> account.\n                        </p>\n                        <p style=\"margin:0; font-size:12px;\">\n                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020\n                        </p>\n                      </td>\n                    </tr>\n                  </table>\n\n                </td>\n              </tr>\n            </table>\n          </body>\n          </html>', 'careerinstitutepatna@gmail.com');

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `app_rate_limits`
--
ALTER TABLE `app_rate_limits`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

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
  MODIFY `test_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `test_scores`
--
ALTER TABLE `test_scores`
  MODIFY `score_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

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
