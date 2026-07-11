-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 11, 2026 at 05:08 PM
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
-- Database: `u481271677_careerUser`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_configurations`
--

CREATE TABLE `admin_configurations` (
  `admin_id` int(10) NOT NULL,
  `admin_usercode` varchar(255) NOT NULL,
  `admin_email` varchar(255) NOT NULL,
  `admin_current_active_session` varchar(255) DEFAULT NULL,
  `admin_account_activation_status` tinyint(1) NOT NULL DEFAULT 1,
  `admin_has_updated_password` tinyint(1) NOT NULL DEFAULT 0,
  `admin_has_opted_email_communication` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_configurations`
--

INSERT INTO `admin_configurations` (`admin_id`, `admin_usercode`, `admin_email`, `admin_current_active_session`, `admin_account_activation_status`, `admin_has_updated_password`, `admin_has_opted_email_communication`) VALUES
(1, 'CI-AD20250001', 'careerinstitutepatna@gmail.com', NULL, 1, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `admin_details`
--

CREATE TABLE `admin_details` (
  `admin_id` int(10) NOT NULL,
  `admin_usercode` varchar(255) DEFAULT NULL,
  `admin_email` varchar(255) DEFAULT NULL,
  `admin_username` varchar(255) DEFAULT NULL,
  `admin_name` varchar(255) DEFAULT NULL,
  `admin_password` varchar(255) DEFAULT NULL,
  `admin_bio` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_details`
--

INSERT INTO `admin_details` (`admin_id`, `admin_usercode`, `admin_email`, `admin_username`, `admin_name`, `admin_password`, `admin_bio`) VALUES
(1, 'CI-AD20250001', 'careerinstitutepatna@gmail.com', 'navinkumarsinha', 'Navin Kumar Sinha', '$2y$10$2OD3/ahGNUTtOU1RAxPJWO/3QnDnL1ymkMw29V5vOgBgje6czWMxy', 'Hey, I\'m using Career Institute\'s App.');

-- --------------------------------------------------------

--
-- Table structure for table `admin_devicedetails`
--

CREATE TABLE `admin_devicedetails` (
  `entry_id` int(11) NOT NULL,
  `admin_id` int(11) NOT NULL,
  `admin_usercode` varchar(255) NOT NULL,
  `admin_email` varchar(255) NOT NULL,
  `admin_IP_address` varchar(255) DEFAULT NULL,
  `admin_browser` varchar(255) DEFAULT NULL,
  `admin_browser_version` varchar(255) DEFAULT NULL,
  `admin_platform` varchar(255) DEFAULT NULL,
  `admin_device_type` varchar(255) DEFAULT NULL,
  `admin_user_agent` varchar(255) DEFAULT NULL,
  `admin_session_ID` varchar(255) DEFAULT NULL,
  `admin_session_creation_timestamp` varchar(255) NOT NULL DEFAULT '01/01/2000 00:00:00	',
  `admin_session_expire_timestamp` varchar(255) NOT NULL DEFAULT '01/01/2000 00:00:00	',
  `admin_opted_for_remember_me` tinyint(1) DEFAULT NULL,
  `admin_last_activity_timestamp` datetime DEFAULT NULL,
  `admin_session_token_hash` char(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_devicedetails`
--

INSERT INTO `admin_devicedetails` (`entry_id`, `admin_id`, `admin_usercode`, `admin_email`, `admin_IP_address`, `admin_browser`, `admin_browser_version`, `admin_platform`, `admin_device_type`, `admin_user_agent`, `admin_session_ID`, `admin_session_creation_timestamp`, `admin_session_expire_timestamp`, `admin_opted_for_remember_me`, `admin_last_activity_timestamp`, `admin_session_token_hash`) VALUES
(3, 1, 'CI-AD20250001', 'careerinstitutepatna@gmail.com', '::1', 'Microsoft Edge', '150.0.0.0', 'Windows', 'Desktop', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36 Edg/150.0.0.0', 'QCb9B4hZIrht02K8SKEGFyTET3DYdrB2', '2026-07-11 18:03:50', '2026-07-18 18:03:50', 1, '2026-07-11 18:42:29', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `admin_timestamps`
--

CREATE TABLE `admin_timestamps` (
  `admin_id` int(10) NOT NULL,
  `admin_usercode` varchar(255) NOT NULL,
  `admin_email` varchar(255) NOT NULL,
  `admin_last_login_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `admin_last_OTP_request_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `admin_last_email_request_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `admin_password_change_rate_limit_timestamp` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admin_timestamps`
--

INSERT INTO `admin_timestamps` (`admin_id`, `admin_usercode`, `admin_email`, `admin_last_login_timestamp`, `admin_last_OTP_request_timestamp`, `admin_last_email_request_timestamp`, `admin_password_change_rate_limit_timestamp`) VALUES
(1, 'CI-AD20250001', 'careerinstitutepatna@gmail.com', '2026-07-11 18:03:50', '2026-06-15 13:36:41', '01/01/2000 00:00:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `approval_users`
--

CREATE TABLE `approval_users` (
  `approval_id` int(10) UNSIGNED NOT NULL,
  `approval_email` varchar(255) NOT NULL,
  `approval_password` varchar(255) NOT NULL,
  `approval_code` varchar(8) NOT NULL,
  `approval_name` varchar(255) NOT NULL,
  `approval_father_name` varchar(255) NOT NULL,
  `approval_batch_details` varchar(255) NOT NULL,
  `approval_opted_email_communication` tinyint(1) DEFAULT 1,
  `approval_IP_address` varchar(255) DEFAULT NULL,
  `approval_timestamp` varchar(255) NOT NULL DEFAULT '	01/01/2000 00:00:00	',
  `approval_rate_limiting_timestamp` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `approval_users`
--

INSERT INTO `approval_users` (`approval_id`, `approval_email`, `approval_password`, `approval_code`, `approval_name`, `approval_father_name`, `approval_batch_details`, `approval_opted_email_communication`, `approval_IP_address`, `approval_timestamp`, `approval_rate_limiting_timestamp`) VALUES
(2, 'aranyabarnawal@gmail.com', '$2y$10$y/8ldwN2YZeAc4CwwpFuf.wNHJ5NQH1jxyJ9nJm/5VhpBuGf4godu', '9MNOCC8U', 'Raunit kumar', 'Mukesh kumar', '9-CBSE-NULL', 1, '152.58.189.237', '05/06/2026 18:49:21', '2026-06-05 13:19:21'),
(3, 'Mayankbachhan345@gmail.com', '$2y$10$uZRVCn6QeiFDNJO7AlJcueXvEMytdvfQ3JKaLyODFWwVc8pIcYpYq', 'LCFEODXR', 'Mayank Bachhan ', 'Sudhir Kumar ', '10-CBSE-NULL', 1, '157.35.42.35', '05/06/2026 18:56:06', '2026-06-05 13:26:06'),
(4, 'ashishnoob2204@gmail.com', '$2y$10$qoL4.K9Om0xJawVAUTPsL.CNHEbda3GMab5FOD6LL2prKd1pR56LW', 'Y15IBG74', 'Ashish Raushan ', 'Rajnish Raushan ', '10-CBSE-NULL', 1, '152.58.188.77', '05/06/2026 19:34:30', '2026-06-05 14:04:30'),
(5, 'samarthsingh971@gmail.com', '$2y$10$LNvkO.5kxRcJpQp/g1Md6eDpmg.IgEsmiQcjnL7Wd8eYXskXMqTYG', '35MAC9TK', 'Samarth', 'Ajoy Kumar', '8-CBSE-NULL', 1, '49.47.131.185', '05/06/2026 19:43:54', '2026-06-05 14:13:54'),
(6, 'tulsi95466@gmail.com', '$2y$10$jdEUUXXmdJyXYnQvhm5ynu6BdX2TW41wAy3XPw.i795D9WM2G17Tu', '5ZGJLS7S', 'Supriya Kumari ', 'Tulsi thakur ', '11-BSEB-Science', 1, '152.59.145.152', '05/06/2026 19:53:54', '2026-06-05 14:23:54'),
(7, 'ankit241131@gmail.com', '$2y$10$xJQH5VGP7G2Xl1i/GPljYOi4KyQ/hkEhmZsNT6oXc3CIbGbpwqEn6', 'MHTUDWAU', 'Ankit kumar', 'Ajit kumar', '12-CBSE-Science', 1, '152.56.135.120', '05/06/2026 20:18:46', '2026-06-05 14:48:46'),
(8, 'solarnexus2711@gmail.com', '$2y$10$rGrutvJXwxKFWc41SQbbhe0/K8fYJE46giACsuhbVqD..4dQB4CtW', 'MZQ10NXS', 'Ankit kumar', 'Ajit kumar', '12-CBSE-Science', 1, '152.56.135.0', '05/06/2026 20:24:31', '2026-06-05 14:54:31'),
(9, 'kavyarai1707@gmail.com', '$2y$10$4pCKJRabarcANOOrC5imde1Gr86/kcKgq6jQumBoKwwO0MWFSnw5W', '1CO38C5S', 'Kavya Kumari ', 'Vinay Kumar ', '10-CBSE-NULL', 1, '152.58.132.168', '05/06/2026 21:20:35', '2026-06-05 15:50:35'),
(10, 'agsabhishek5u@gmail.com', '$2y$10$obocYlPWpnLv/.KMcWarj.D4LdjrID3tZQKz4B3gPReiL8h2XM3Ou', 'O4N6AWK8', 'Abhishek Kumar ', 'Arun Kumar ', '10-CBSE-NULL', 1, '152.59.170.183', '06/06/2026 10:46:46', '2026-06-06 05:16:46'),
(11, 'rajm790790@gmail.com', '$2y$10$xQzpiyyBQTTWFBjJvVLD0OcQ1EBsQetQY6qVvxohCTT4iKJyfCPj2', 'KRG0SX9O', 'Mohit kumar ', 'Pankaj Kumar ', '9-CBSE-NULL', 1, '157.35.61.14', '08/06/2026 21:27:34', '2026-06-08 15:57:34'),
(12, 'rajm79076@gmail.com', '$2y$10$CKMGcI8/EO2JT6ZY/Zr9V.mxKsjM9HfKqawMxpCcluiGMgQIOdqoq', 'RL7KG5UP', 'Mohit Kumar ', 'Pankaj Kumar ', '9-CBSE-NULL', 1, '157.35.61.14', '08/06/2026 21:28:54', '2026-06-08 15:58:54'),
(14, 'amitanand75008@gmail.com', '$2y$10$GQIiHzUGgU1i3NY5VCE4geD3k1wBhBbl56nkYojaeZDDIq6prFIWa', 'ZS6MKFKC', 'Amit Anand', 'Manoj Kumar', '11-BSEB-Science', 1, '157.42.224.0', '2026-06-18 21:59:46', '2026-06-18 16:29:46'),
(15, 'ka0467593@gmail.com', '$2y$10$kH/DXXyRJz0kaWlpEQMO7eU3hAmyaomynGAKjju5aM37UHYUl20IC', 'X1IRY6FR', 'Shahin parveen', 'Khurshid alam', '9-CBSE-NULL', 1, '223.235.97.41', '2026-06-18 22:02:04', '2026-06-18 16:32:04'),
(16, 'rajeetsharmq@gmail.com', '$2y$10$NONMawvFo7gbGJIUNW4LeO2bWtIa7gx1vd4Qi/QetLgVI7f0Tda.m', '786JYZJX', 'Aabha sharma', 'Arvind sharma', '10-CBSE-NULL', 1, '152.58.135.101', '2026-06-18 22:02:17', '2026-06-18 16:32:17'),
(17, 'adityakumar0op9@gmail.com', '$2y$10$VE3ZRVIYOq/oHrWJyob6mOITHAf0ErU78DxuGpLPuk28kI58A5tiy', 'PX2IW8JE', 'Aditya Singh', 'Ajay Kumar', '10-CBSE-NULL', 1, '223.181.28.70', '2026-06-18 22:05:50', '2026-06-18 16:35:50'),
(18, 'blacksagexgamer777@gmail.com', '$2y$10$Pa.mDxgDr4a3u8rsnMCxwOatm.hN.HnESkwYJ/vDvtK8XfTq0gNPC', 'QWB6SPX8', 'Aaryan kumar', 'Amit ranjan patel', '10-CBSE-NULL', 1, '152.59.146.26', '2026-06-19 13:00:38', '2026-06-19 07:30:38'),
(19, 'amiy93805@gmail.com', '$2y$10$9z074M2YJkQN1Wgdgjp49eeWTuLYJ.4zCsTw.WBW4sayIN3HDO9KK', 'X2A4J3VC', 'Amit', 'Manoj Kumar', '11-BSEB-Science', 1, '157.42.207.235', '2026-06-19 13:46:19', '2026-06-19 08:16:19'),
(20, 'n3936160@gmail.com', '$2y$10$0RJn1hLZgic22k9Tw2hm9unmyQPzk7C3ivhYGMZEX6FH3pCYEWTna', 'PQ2BQQBO', 'Mayank Bachhan', 'Sudhir Kumar', '10-CBSE-NULL', 1, '157.35.60.125', '2026-06-19 14:26:28', '2026-06-19 08:56:28'),
(21, 'chiragraj355@gmail.com', '$2y$10$77wIoFPOlTd8T0rB6FqosOZpAVC6VQbhfllvD6bTwlBGNJyJiUJP6', 'XEPMF8AZ', 'Chirag raj', 'Rakesh Kumar', '12-BSEB-Science', 1, '2401:4900:b550:f147:a3dd:4013:3a1f:86c4', '2026-06-19 21:58:10', '2026-06-19 16:28:10'),
(22, 'ramesh070220@gmail.com', '$2y$10$2W2/gD9J2pbhMiICBy58Ee1tew17dH/vUMcJVqgtfBaoRCpnccxme', '1NH2B0FW', 'RAMESH', 'MOOL CHANDRA', '', 1, '42.107.217.148', '2026-07-04 14:50:34', '2026-07-04 09:20:34'),
(23, 'rameshtyagi070220@gmail.com', '$2y$10$jtEHz0QjnHXYvRUTLfAG9eXyruwE.zyvAYQnatkfwjij3yeI3Lr.i', 'G6HOMI51', 'RAMESH', 'MOOL CHANDRA', '', 1, '42.107.217.148', '2026-07-04 14:56:31', '2026-07-04 09:26:31');

-- --------------------------------------------------------

--
-- Table structure for table `enquiry_details`
--

CREATE TABLE `enquiry_details` (
  `enquiry_id` int(10) NOT NULL,
  `enquiry_type` varchar(255) DEFAULT NULL,
  `enquiry_category` varchar(255) DEFAULT NULL,
  `enquiry_metadata` longtext DEFAULT NULL,
  `enquiry_timestamp` varchar(255) DEFAULT '01/01/2000 00:00:00',
  `enquiry_has_been_previewed` int(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `faculty_configurations`
--

CREATE TABLE `faculty_configurations` (
  `faculty_id` int(10) NOT NULL,
  `faculty_usercode` varchar(255) NOT NULL,
  `faculty_email` varchar(255) NOT NULL,
  `faculty_account_activation_status` tinyint(1) NOT NULL DEFAULT 0,
  `faculty_batch_subject_map` text DEFAULT NULL,
  `faculty_has_updated_username` tinyint(1) NOT NULL DEFAULT 0,
  `faculty_has_updated_account_profile` tinyint(1) NOT NULL DEFAULT 0,
  `faculty_has_updated_password` tinyint(1) NOT NULL DEFAULT 0,
  `faculty_has_opted_email_communication` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculty_configurations`
--

INSERT INTO `faculty_configurations` (`faculty_id`, `faculty_usercode`, `faculty_email`, `faculty_account_activation_status`, `faculty_batch_subject_map`, `faculty_has_updated_username`, `faculty_has_updated_account_profile`, `faculty_has_updated_password`, `faculty_has_opted_email_communication`) VALUES
(1, 'CI-FC20260001', 'mail.tanmaysinha@gmail.com', 1, '[{\"batch\":\"12-CBSE-Science\",\"subject\":\"Physics\"},{\"batch\":\"12-CBSE-Science\",\"subject\":\"Chemistry\"},{\"batch\":\"12-CBSE-Science\",\"subject\":\"Mathematics\"}]', 0, 0, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `faculty_details`
--

CREATE TABLE `faculty_details` (
  `faculty_id` int(10) NOT NULL,
  `faculty_usercode` varchar(255) DEFAULT NULL,
  `faculty_email` varchar(255) NOT NULL,
  `faculty_username` varchar(255) DEFAULT NULL,
  `faculty_name` varchar(255) DEFAULT NULL,
  `faculty_password` varchar(255) DEFAULT NULL,
  `faculty_reference_code` varchar(8) DEFAULT NULL,
  `faculty_bio` varchar(255) DEFAULT 'Hey, I''m using Career Institute''s App.'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculty_details`
--

INSERT INTO `faculty_details` (`faculty_id`, `faculty_usercode`, `faculty_email`, `faculty_username`, `faculty_name`, `faculty_password`, `faculty_reference_code`, `faculty_bio`) VALUES
(1, 'CI-FC20260001', 'mail.tanmaysinha@gmail.com', NULL, 'Tanmay Sinha', '$2y$10$BoozMCosfqfthwMi1SroVuvYk8.8O0EGU8uhRAKnOHQPPweu26KyS', 'MAIFS869', 'Hey, I\'m using Career Institute\'s App.');

-- --------------------------------------------------------

--
-- Table structure for table `faculty_devicedetails`
--

CREATE TABLE `faculty_devicedetails` (
  `entry_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `faculty_usercode` varchar(255) NOT NULL,
  `faculty_email` varchar(255) NOT NULL,
  `faculty_IP_address` varchar(255) DEFAULT NULL,
  `faculty_browser` varchar(255) DEFAULT NULL,
  `faculty_browser_version` varchar(255) DEFAULT NULL,
  `faculty_platform` varchar(255) DEFAULT NULL,
  `faculty_device_type` varchar(255) DEFAULT NULL,
  `faculty_user_agent` varchar(255) DEFAULT NULL,
  `faculty_session_ID` varchar(255) DEFAULT NULL,
  `faculty_session_creation_timestamp` varchar(255) NOT NULL DEFAULT '01/01/2000 00:00:00',
  `faculty_session_expire_timestamp` varchar(255) NOT NULL DEFAULT '01/01/2000 00:00:00',
  `faculty_opted_for_remember_me` tinyint(1) DEFAULT NULL,
  `faculty_last_activity_timestamp` datetime DEFAULT NULL,
  `faculty_session_token_hash` char(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculty_devicedetails`
--

INSERT INTO `faculty_devicedetails` (`entry_id`, `faculty_id`, `faculty_usercode`, `faculty_email`, `faculty_IP_address`, `faculty_browser`, `faculty_browser_version`, `faculty_platform`, `faculty_device_type`, `faculty_user_agent`, `faculty_session_ID`, `faculty_session_creation_timestamp`, `faculty_session_expire_timestamp`, `faculty_opted_for_remember_me`, `faculty_last_activity_timestamp`, `faculty_session_token_hash`) VALUES
(1, 1, 'CI-FC20260001', 'mail.tanmaysinha@gmail.com', '::1', 'Google Chrome', '150.0.0.0', 'Windows', 'Desktop', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/150.0.0.0 Safari/537.36', 'AomdYAknV7haIlG35FfrjkPdtF49S9NH', '2026-07-11 18:00:39', '2026-07-18 18:00:39', 1, '2026-07-11 18:54:49', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `faculty_timestamps`
--

CREATE TABLE `faculty_timestamps` (
  `faculty_id` int(10) NOT NULL,
  `faculty_usercode` varchar(255) NOT NULL,
  `faculty_email` varchar(255) NOT NULL,
  `faculty_account_activation_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `faculty_account_creation_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `faculty_last_login_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `faculty_profile_updating_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `faculty_last_OTP_request_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `faculty_last_email_request_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `faculty_profile_rate_limit_timestamp` datetime DEFAULT NULL,
  `faculty_password_change_rate_limit_timestamp` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faculty_timestamps`
--

INSERT INTO `faculty_timestamps` (`faculty_id`, `faculty_usercode`, `faculty_email`, `faculty_account_activation_timestamp`, `faculty_account_creation_timestamp`, `faculty_last_login_timestamp`, `faculty_profile_updating_timestamp`, `faculty_last_OTP_request_timestamp`, `faculty_last_email_request_timestamp`, `faculty_profile_rate_limit_timestamp`, `faculty_password_change_rate_limit_timestamp`) VALUES
(1, 'CI-FC20260001', 'mail.tanmaysinha@gmail.com', '2000-01-01 00:00:00', '2026-07-10 00:57:07', '2026-07-11 18:00:39', '2000-01-01 00:00:00', '2026-07-11 18:00:54', '2000-01-01 00:00:00', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `student_configurations`
--

CREATE TABLE `student_configurations` (
  `student_id` int(10) NOT NULL,
  `student_usercode` varchar(255) NOT NULL,
  `student_email` varchar(255) NOT NULL,
  `student_account_activation_status` tinyint(1) NOT NULL DEFAULT 0,
  `student_has_updated_username` tinyint(1) NOT NULL DEFAULT 0,
  `student_has_updated_account_profile` tinyint(1) NOT NULL DEFAULT 0,
  `student_has_updated_password` tinyint(1) NOT NULL DEFAULT 1,
  `student_has_opted_email_communication` tinyint(1) NOT NULL DEFAULT 1,
  `student_malpractice_counter` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_configurations`
--

INSERT INTO `student_configurations` (`student_id`, `student_usercode`, `student_email`, `student_account_activation_status`, `student_has_updated_username`, `student_has_updated_account_profile`, `student_has_updated_password`, `student_has_opted_email_communication`, `student_malpractice_counter`) VALUES
(1, 'CI-ST20260001', 'mail.tanmaysinha@gmail.com', 1, 1, 1, 1, 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `student_details`
--

CREATE TABLE `student_details` (
  `student_id` int(10) NOT NULL,
  `student_usercode` varchar(255) DEFAULT NULL,
  `student_email` varchar(255) NOT NULL,
  `student_username` varchar(255) DEFAULT NULL,
  `student_name` varchar(255) DEFAULT NULL,
  `student_password` varchar(255) DEFAULT NULL,
  `student_father_name` varchar(255) DEFAULT NULL,
  `student_guardian_name` varchar(255) DEFAULT NULL,
  `student_batch_details` varchar(255) DEFAULT NULL,
  `student_school_name` varchar(255) DEFAULT NULL,
  `student_bio` varchar(255) DEFAULT 'Hey! I''m a student of Career Institute.'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_details`
--

INSERT INTO `student_details` (`student_id`, `student_usercode`, `student_email`, `student_username`, `student_name`, `student_password`, `student_father_name`, `student_guardian_name`, `student_batch_details`, `student_school_name`, `student_bio`) VALUES
(1, 'CI-ST20260001', 'mail.tanmaysinha@gmail.com', 'tanmaysinhx14', 'Tanmay', '$2y$10$1djjyX3CE3XifvzN0zprVeVp1SVfyw3gn0kXEwWNgjSE5EzmiIUrm', 'Navin Kumar Sinha', 'Navin Kumar Sinha', '12-CBSE-Science', 'Open Minds - A Birla School', 'Hey! I\'m a student of Career Institute.');

-- --------------------------------------------------------

--
-- Table structure for table `student_devicedetails`
--

CREATE TABLE `student_devicedetails` (
  `entry_id` int(11) NOT NULL,
  `student_id` int(10) NOT NULL,
  `student_usercode` varchar(255) NOT NULL,
  `student_email` varchar(255) NOT NULL,
  `student_IP_address` varchar(255) DEFAULT NULL,
  `student_browser` varchar(255) DEFAULT NULL,
  `student_browser_version` varchar(255) DEFAULT NULL,
  `student_platform` varchar(255) DEFAULT NULL,
  `student_device_type` varchar(255) DEFAULT NULL,
  `student_user_agent` varchar(255) DEFAULT NULL,
  `student_session_ID` varchar(255) NOT NULL,
  `student_session_creation_timestamp` varchar(255) DEFAULT '01/01/2000 00:00:00',
  `student_session_expire_timestamp` varchar(255) NOT NULL DEFAULT '01/01/2000 00:00:00',
  `student_opted_for_remember_me` tinyint(1) NOT NULL DEFAULT 1,
  `student_last_activity_timestamp` datetime DEFAULT NULL,
  `student_session_token_hash` char(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_malpractice_events`
--

CREATE TABLE `student_malpractice_events` (
  `event_id` bigint(20) UNSIGNED NOT NULL,
  `student_usercode` varchar(255) NOT NULL,
  `event_type` enum('INCREMENT','DECAY','ADMIN_RESET') NOT NULL,
  `counter_value_after` tinyint(4) NOT NULL,
  `triggered_url` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_timestamps`
--

CREATE TABLE `student_timestamps` (
  `student_id` int(10) NOT NULL,
  `student_usercode` varchar(255) NOT NULL,
  `student_email` varchar(255) NOT NULL,
  `student_account_creation_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `student_last_login_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `student_last_OTP_request_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `student_last_email_request_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `student_batch_updating_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `student_profile_updating_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `student_account_deactivation_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00',
  `student_malpractice_last_incremented_timestamp` varchar(255) NOT NULL DEFAULT '2000-01-01 00:00:00	',
  `student_profile_rate_limit_timestamp` datetime DEFAULT NULL,
  `student_deactivation_rate_limit_timestamp` datetime DEFAULT NULL,
  `student_reactivation_rate_limit_timestamp` datetime DEFAULT NULL,
  `student_password_change_rate_limit_timestamp` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `student_timestamps`
--

INSERT INTO `student_timestamps` (`student_id`, `student_usercode`, `student_email`, `student_account_creation_timestamp`, `student_last_login_timestamp`, `student_last_OTP_request_timestamp`, `student_last_email_request_timestamp`, `student_batch_updating_timestamp`, `student_profile_updating_timestamp`, `student_account_deactivation_timestamp`, `student_malpractice_last_incremented_timestamp`, `student_profile_rate_limit_timestamp`, `student_deactivation_rate_limit_timestamp`, `student_reactivation_rate_limit_timestamp`, `student_password_change_rate_limit_timestamp`) VALUES
(1, 'CI-ST20260001', 'mail.tanmaysinha@gmail.com', '2026-06-12 21:11:21', '2026-07-06 13:52:21', '2026-07-11 13:26:22', '01/01/2000 00:00:00', '2026-06-12 21:11:21', '2026-07-10 00:29:12', '2000-01-01 00:00:00', '2000-01-01 00:00:00	', NULL, NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_configurations`
--
ALTER TABLE `admin_configurations`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `admin_usercode` (`admin_usercode`);

--
-- Indexes for table `admin_details`
--
ALTER TABLE `admin_details`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `admin_email` (`admin_email`),
  ADD UNIQUE KEY `admin_usercode` (`admin_usercode`),
  ADD UNIQUE KEY `admin_username` (`admin_username`);

--
-- Indexes for table `admin_devicedetails`
--
ALTER TABLE `admin_devicedetails`
  ADD PRIMARY KEY (`entry_id`),
  ADD UNIQUE KEY `uq_admin_session` (`admin_session_ID`),
  ADD KEY `admin_id` (`admin_id`),
  ADD KEY `admin_usercode` (`admin_usercode`),
  ADD KEY `admin_email` (`admin_email`),
  ADD KEY `idx_admin_device_session` (`admin_session_ID`);

--
-- Indexes for table `admin_timestamps`
--
ALTER TABLE `admin_timestamps`
  ADD UNIQUE KEY `uq_admin_timestamps_id` (`admin_id`),
  ADD KEY `idx_admin_timestamps_usercode` (`admin_usercode`),
  ADD KEY `idx_admin_timestamps_email` (`admin_email`);

--
-- Indexes for table `approval_users`
--
ALTER TABLE `approval_users`
  ADD PRIMARY KEY (`approval_id`),
  ADD UNIQUE KEY `uq_approval_email` (`approval_email`),
  ADD KEY `idx_approval_IP_createdAt` (`approval_IP_address`,`approval_rate_limiting_timestamp`);

--
-- Indexes for table `enquiry_details`
--
ALTER TABLE `enquiry_details`
  ADD PRIMARY KEY (`enquiry_id`),
  ADD KEY `enquiry_type` (`enquiry_type`),
  ADD KEY `enquiry_category` (`enquiry_category`);

--
-- Indexes for table `faculty_configurations`
--
ALTER TABLE `faculty_configurations`
  ADD PRIMARY KEY (`faculty_id`,`faculty_usercode`,`faculty_email`),
  ADD UNIQUE KEY `uq_faculty_config_id` (`faculty_id`),
  ADD KEY `idx_faculty_config_usercode` (`faculty_usercode`),
  ADD KEY `idx_faculty_config_email` (`faculty_email`);

--
-- Indexes for table `faculty_details`
--
ALTER TABLE `faculty_details`
  ADD PRIMARY KEY (`faculty_id`),
  ADD UNIQUE KEY `faculty_usercode` (`faculty_usercode`),
  ADD UNIQUE KEY `faculty_email` (`faculty_email`),
  ADD UNIQUE KEY `faculty_username` (`faculty_username`);

--
-- Indexes for table `faculty_devicedetails`
--
ALTER TABLE `faculty_devicedetails`
  ADD PRIMARY KEY (`entry_id`),
  ADD UNIQUE KEY `uq_faculty_session` (`faculty_session_ID`),
  ADD KEY `faculty_id_idx` (`faculty_id`),
  ADD KEY `faculty_usercode_idx` (`faculty_usercode`),
  ADD KEY `faculty_email_idx` (`faculty_email`),
  ADD KEY `idx_faculty_device_session` (`faculty_session_ID`);

--
-- Indexes for table `faculty_timestamps`
--
ALTER TABLE `faculty_timestamps`
  ADD PRIMARY KEY (`faculty_id`,`faculty_usercode`,`faculty_email`),
  ADD UNIQUE KEY `uq_faculty_timestamps_id` (`faculty_id`),
  ADD KEY `idx_faculty_timestamps_usercode` (`faculty_usercode`),
  ADD KEY `idx_faculty_timestamps_email` (`faculty_email`);

--
-- Indexes for table `student_configurations`
--
ALTER TABLE `student_configurations`
  ADD PRIMARY KEY (`student_id`,`student_usercode`,`student_email`),
  ADD UNIQUE KEY `uq_student_config_id` (`student_id`),
  ADD KEY `idx_student_config_usercode` (`student_usercode`),
  ADD KEY `idx_student_config_email` (`student_email`);

--
-- Indexes for table `student_details`
--
ALTER TABLE `student_details`
  ADD PRIMARY KEY (`student_id`),
  ADD UNIQUE KEY `uq_student_usercode` (`student_usercode`),
  ADD UNIQUE KEY `uq_student_email` (`student_email`),
  ADD UNIQUE KEY `uq_student_username` (`student_username`);

--
-- Indexes for table `student_devicedetails`
--
ALTER TABLE `student_devicedetails`
  ADD PRIMARY KEY (`entry_id`),
  ADD UNIQUE KEY `uq_student_session` (`student_session_ID`),
  ADD KEY `student_id` (`student_id`,`student_usercode`,`student_email`),
  ADD KEY `idx_student_device_session` (`student_session_ID`),
  ADD KEY `idx_student_device_usercode` (`student_usercode`);

--
-- Indexes for table `student_malpractice_events`
--
ALTER TABLE `student_malpractice_events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `idx_usercode_created` (`student_usercode`,`created_at`);

--
-- Indexes for table `student_timestamps`
--
ALTER TABLE `student_timestamps`
  ADD PRIMARY KEY (`student_id`,`student_usercode`,`student_email`),
  ADD UNIQUE KEY `uq_student_timestamps_id` (`student_id`),
  ADD KEY `idx_student_timestamps_usercode` (`student_usercode`),
  ADD KEY `idx_student_timestamps_email` (`student_email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_details`
--
ALTER TABLE `admin_details`
  MODIFY `admin_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admin_devicedetails`
--
ALTER TABLE `admin_devicedetails`
  MODIFY `entry_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `approval_users`
--
ALTER TABLE `approval_users`
  MODIFY `approval_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `enquiry_details`
--
ALTER TABLE `enquiry_details`
  MODIFY `enquiry_id` int(10) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `faculty_details`
--
ALTER TABLE `faculty_details`
  MODIFY `faculty_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `faculty_devicedetails`
--
ALTER TABLE `faculty_devicedetails`
  MODIFY `entry_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_details`
--
ALTER TABLE `student_details`
  MODIFY `student_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `student_devicedetails`
--
ALTER TABLE `student_devicedetails`
  MODIFY `entry_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_malpractice_events`
--
ALTER TABLE `student_malpractice_events`
  MODIFY `event_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
