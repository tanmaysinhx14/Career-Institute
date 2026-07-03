-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Generation Time: Jul 03, 2026 at 11:39 AM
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

--
-- Dumping data for table `app_rate_limits`
--

INSERT INTO `app_rate_limits` (`id`, `limiter_key`, `action_key`, `identity_hash`, `attempts`, `window_started_at`, `blocked_until`, `last_attempt_at`, `created_at`, `updated_at`) VALUES
(1, '0be1738bbc5d30d6a0352b0629e0010be545086ada680e5bf0060992fd70a6a3', 'accounts_student_registration', 'c9ce2a84dab3b8c47227c6bad84e1710010f0d8f1c3e0880bfffcff2c28bdfea', 1, '2026-06-12 21:09:53', NULL, '2026-06-12 21:09:53', '2026-06-12 15:39:53', '2026-06-12 21:09:53'),
(11, '7b71ab2df6ef0ac1e9fc84f4fc14cd0145984871db07e41f0817a3fc9206ff11', 'accounts_login', 'c9d347ba396378b516ec9a10bc61b3bd491355fac29fa1706501b02823051fe3', 2, '2026-06-13 18:54:52', NULL, '2026-06-13 18:55:48', '2026-06-13 13:24:52', '2026-06-13 18:55:48'),
(26, 'd84368f230e7e06051f43ce30ddb6475e4d065812aaedeaaab27991f6d1f9359', 'accounts_login', 'adc132e889deaf24b4598fe233852aa896b4dbd75748de6f44600f44ec59749c', 1, '2026-06-16 10:24:34', NULL, '2026-06-16 10:24:34', '2026-06-16 04:54:35', '2026-06-16 10:24:34'),
(31, 'c22f04a22dac88b3304ccb8750b9f0840ba70b84891d601c9053300537a05a8f', 'accounts_login', '0cf37f4d25e6a8a5d88b44285c35866edb53192844bb602b774d7b75527d9112', 1, '2026-06-16 10:31:28', NULL, '2026-06-16 10:31:28', '2026-06-16 05:01:29', '2026-06-16 10:31:28'),
(37, '476d462535c321668e355428da12ed98f65ae9d96afb696c52f18a67bbc35119', 'accounts_login', '3c51558dae6b0a0c7503601101408a08e9e08e8d46084546492d7b5e505721c2', 1, '2026-06-18 21:56:42', NULL, '2026-06-18 21:56:42', '2026-06-18 16:26:42', '2026-06-18 21:56:42'),
(38, '2c761a9caf88f67cd92937a424884982d4b951b5300e0af680eb4c417bcd0e9f', 'accounts_login', '831e6e61e58de2789f81ccd02dfa71701cbcd182635fb8097506866fda0cb27f', 2, '2026-06-18 21:56:46', NULL, '2026-06-18 21:58:00', '2026-06-18 16:26:46', '2026-06-18 21:58:00'),
(40, '95cd1187d90eb6c7264dd26df73eae33f4564f1e3a15a9a565593200d5de3e8f', 'accounts_login', 'b08df31cf2ab688b982a056e93440b1c9a1eeea8bb398e0a988ae982abb6055e', 3, '2026-06-18 21:58:12', NULL, '2026-06-18 21:58:46', '2026-06-18 16:28:12', '2026-06-18 21:58:46'),
(43, 'e619c8e7986516bf8195dc8a299eb4e490074b20cf2b9edcf9e2259f78c7d2b0', 'accounts_login', '468b13683f666cd2e6ebdab56568db00d76c868e19cf3a0a7845b93ae4595cc3', 3, '2026-06-18 21:59:45', NULL, '2026-06-18 22:07:07', '2026-06-18 16:29:45', '2026-06-18 22:07:07'),
(44, '502d9f816b939c6af4e13fbbe72dce200027f00dbd98ac7d33ba32a79f09e771', 'accounts_student_registration', '0e8973392421915dcadc52f9edc0e462205b13c58d40c63962275f0258b1407a', 4, '2026-06-18 21:59:45', NULL, '2026-06-18 22:02:53', '2026-06-18 16:29:45', '2026-06-18 22:02:53'),
(45, 'ef34856344c423f4d6ccbcb4be9ade5c5a5c166cca0645deaf35f1b7ff2ca8ce', 'accounts_login', '029cc65d72b34466e5c43317c69e0ab03666e776226a16e00b3eb950bbdbfdfa', 1, '2026-06-18 22:00:28', NULL, '2026-06-18 22:00:28', '2026-06-18 16:30:28', '2026-06-18 22:00:28'),
(46, '71e2d48b4a7fcaf4d0bd79da7997783a8e93f19c05e67cac161cc54d9f7f05b1', 'accounts_student_registration', 'a366798e119167cea0e33a59f9737fc0f1a754599098040035ef67ee6376f28b', 0, '2026-06-18 22:05:50', '2026-06-18 22:35:50', '2026-06-18 22:05:50', '2026-06-18 16:30:35', '2026-06-18 22:05:50'),
(48, '5887ac3c37c8446d0f08f8774e9bbb5bc25c2ace4bbee8a10db6e98290d89186', 'accounts_student_registration', 'ee4dcd2748e763b0107fd4e68a5b490c6b5f18ae047ffcaa8741f5b08e2aa5f2', 1, '2026-06-18 22:00:51', NULL, '2026-06-18 22:00:51', '2026-06-18 16:30:51', '2026-06-18 22:00:51'),
(51, '12f58f41f1fa66a309b31eb9970cabbfc86c4b51307e5b30dbe6ba4abd5733c9', 'accounts_student_registration', '837d120d6b7df48947c885c80c82cfa9bdf434b0c691c636ae1f09a2977edbeb', 1, '2026-06-18 22:02:04', NULL, '2026-06-18 22:02:04', '2026-06-18 16:32:04', '2026-06-18 22:02:04'),
(52, '64b028952913017b20c2a71ea537776e742fbeab33226883c3042d0651e22c79', 'accounts_student_registration', 'eeffa250a399a61e1515b198d10661d275781420f966b8156d545903da81248f', 3, '2026-06-18 22:02:17', NULL, '2026-06-18 22:07:46', '2026-06-18 16:32:17', '2026-06-18 22:07:46'),
(55, 'fba09bf053cacfacb40f57ec4601bd8816335d8d6574d53bdd28ed8959b4108f', 'accounts_login', '848c57434dd0de8b195fdab7fd0ce9881d8f6ce5bb116297adf070724577e8ac', 1, '2026-06-18 22:03:34', NULL, '2026-06-18 22:03:34', '2026-06-18 16:33:34', '2026-06-18 22:03:34'),
(57, '9436badc71b8f6e8804e759f744b222bdef5c052cfabf30de7aa0471a34f4c69', 'accounts_login', '2b5e4f67e33ce6adef4b89f8b42dae2c8afd5d80f55d0e521f0d5e7f5e606e6e', 3, '2026-06-18 22:04:12', NULL, '2026-06-18 22:14:34', '2026-06-18 16:34:12', '2026-06-18 22:14:34'),
(64, 'c09c4ef773e622e5861378c084243ae31d341c0fffc8fa49fadb687088542809', 'accounts_student_registration', 'cccc4f0426dc57d48a971365a035cdd85b392cf9e376f2b43134d430d1ebf43d', 1, '2026-06-18 22:08:17', NULL, '2026-06-18 22:08:17', '2026-06-18 16:38:17', '2026-06-18 22:08:17'),
(65, 'dddd7bc28930208602226cb241a1a164490740aac0cda0362844ee6b9c571bf1', 'accounts_student_registration', 'd1b571113b508e4efda92afc4b0820b0b838e448948de98e97aad8329f17e7bd', 1, '2026-06-18 22:13:40', NULL, '2026-06-18 22:13:40', '2026-06-18 16:43:40', '2026-06-18 22:13:40'),
(67, 'bb868b22d9d059ff989a9ff5051781581d8105049e9b222781c1923a03703b68', 'accounts_student_registration', 'a57d51c9e80573a0ff3a96550fb80278dd6853c685cb077aa49d059c4ca0b2a0', 4, '2026-06-18 22:15:33', NULL, '2026-06-18 22:18:51', '2026-06-18 16:45:33', '2026-06-18 22:18:51'),
(69, 'b5d1a6e3b1907213b8846cad385e4e5520cf3acbe569b217b70799d0c97c8132', 'accounts_login', 'f911ad50d8848e38eb2896e8da340e276cf6ef3cb35affbfdc5e21298f35efa0', 1, '2026-06-18 22:17:19', NULL, '2026-06-18 22:17:19', '2026-06-18 16:47:19', '2026-06-18 22:17:19'),
(78, '0dc43bcc7dbcc1d3acc2011a0d59b8859fb56e38878c2c60c91b0e48ae118fbe', 'accounts_student_registration', '2774eadf31689b0564ba9d944d4192556f7ae6bbaba73a4794c678e67a2bc45e', 1, '2026-06-19 16:41:50', NULL, '2026-06-19 16:41:50', '2026-06-19 07:05:31', '2026-06-19 16:41:50'),
(79, 'd34bb4a16be2f6e2064780ba12b90feea3a159011fa4cfbaba8f135d6dccef2d', 'accounts_login', 'adc07b9b2249f400c8bde53e4a634871178e1c0ab6425835cd79bc48a257af8c', 1, '2026-06-19 16:48:28', NULL, '2026-06-19 16:48:28', '2026-06-19 07:05:48', '2026-06-19 16:48:28'),
(80, 'af455dd6ff01cc6db85d04fddb6fce5a33fc0d668d8dde4c9eeb4c632163ba36', 'accounts_login', '5823fead500d534aecb3fc2a82ca8d2bcd57b2099cf549a3aefb1fc0614e0df1', 4, '2026-06-19 12:46:22', NULL, '2026-06-19 12:47:53', '2026-06-19 07:16:22', '2026-06-19 12:47:53'),
(84, 'e5bcfe8487a3e87496808b27835adff14aea60bd0a083bbb70371a8c60c1127e', 'accounts_student_registration', '9eaf6d7563c66600ac7e03190d689dfbcc912f6d8b0826f18d04ab27df265b8b', 1, '2026-06-19 13:00:38', NULL, '2026-06-19 13:00:38', '2026-06-19 07:30:38', '2026-06-19 13:00:38'),
(85, 'a0bde5b21517f9f91bd09aa4400372847740bc7869d023a419d188dd26dac6d0', 'accounts_login', 'e5ca0e5ef98bc3b33e4dcbcff609f164711b9340b877f6874fc0d18667cf123b', 0, '2026-06-19 13:46:44', '2026-06-19 13:51:44', '2026-06-19 13:46:44', '2026-06-19 08:13:37', '2026-06-19 13:46:44'),
(89, '0d4fbe48f2e74bb5e55ae5d697297d1743109a971dbfdddb22992e55e54e85cf', 'accounts_student_registration', '76bcab7da43841c11598c43597491e5daea4bae63acd4078537a3653dd1ac76a', 4, '2026-06-19 13:45:32', NULL, '2026-06-19 13:49:07', '2026-06-19 08:15:32', '2026-06-19 13:49:07'),
(92, 'b19b60de771bac2e65ebe9de4bfc86043d86b3d61a5d434112b42397d5b4c901', 'accounts_login', '2704d7583480f9ce4b2288129d3fc7c112dfe215db0fc8a67b250373d55c4dc8', 2, '2026-06-19 13:47:26', NULL, '2026-06-19 13:47:37', '2026-06-19 08:17:26', '2026-06-19 13:47:37'),
(96, 'eebce7f6b01261017a8b43e7dabd5467c37ff34838f8477355bacb4aeddbe034', 'accounts_student_registration', 'af5b6d0f9d3862f1e962786bee95a51d3421b0931ce0617f00f71ba8ad1b1615', 2, '2026-06-19 14:18:47', NULL, '2026-06-19 14:26:28', '2026-06-19 08:48:47', '2026-06-19 14:26:28'),
(97, '6ecd627bd4fdbf1b6cbfab14ffd6b704bd1ef21a382df26463904c3117244c23', 'accounts_login', '12a3909c55ad00c6d9af20f2699c4bbeed67585afdc817cdc9ebd0b0f02a0d8d', 1, '2026-06-19 14:19:39', NULL, '2026-06-19 14:19:39', '2026-06-19 08:49:39', '2026-06-19 14:19:39'),
(99, '4d48090f6bae2e92b053357d7272cecbd74ab884f1966eefa32de09014c67a28', 'accounts_login', 'b9a12a0317584bef47684886331b5d1950d6dc96a253318cdda452be78ce0fa4', 2, '2026-06-19 14:36:57', NULL, '2026-06-19 14:37:33', '2026-06-19 09:06:57', '2026-06-19 14:37:33'),
(101, 'a35f199d7464732c8ce5aee311527b3116df2ddf34041a7a12bc8d2e08123c3b', 'accounts_login', '28b9b0072f10e6f66a4657a910e06855a51748b1e38633b492fd21cbf57be748', 2, '2026-06-19 15:22:31', NULL, '2026-06-19 15:23:03', '2026-06-19 09:52:31', '2026-06-19 15:23:03'),
(103, '714695ba99db0437e87561a64878ad12338b935a4fdd0ae804f586a81f9ec024', 'accounts_student_registration', '75f9a678b16d0eb74b091df23959e76bc68cba9ecc0985b4634b53f7f38918cf', 2, '2026-06-19 16:37:41', NULL, '2026-06-19 16:40:08', '2026-06-19 11:07:41', '2026-06-19 16:40:08'),
(107, 'c4c72983ef995d94316effaf4ec578af8eca68ed0e8b72c41edf5e6b8603445d', 'accounts_login', '1a7ce4d74d9df1a94084348afd81d5d3c71d82e0968aaca4ec6dd502a83e3e23', 2, '2026-06-19 19:39:20', NULL, '2026-06-19 19:39:56', '2026-06-19 14:09:20', '2026-06-19 19:39:56'),
(109, 'b1b49b630ea2aeca1f00a3b009d486ae63ba25ac6dcb3d65bf8e685f5f3475c2', 'accounts_login', 'a81e10e0b9a5e516cba42989d14f0695cbc17ad8aba0b241e6e0775fa9e2a435', 1, '2026-06-19 19:45:50', NULL, '2026-06-19 19:45:50', '2026-06-19 14:15:50', '2026-06-19 19:45:50'),
(110, '2ac8b86b64194a233ee61ad8dc651b286a90505ae17e4cd81b8bedae89e6774b', 'accounts_login', '56610ad6d8cc2c88d29e514131930c89c50589627872cfb55ad6e1c0aa8587ab', 2, '2026-06-19 19:48:22', NULL, '2026-06-19 19:48:55', '2026-06-19 14:18:22', '2026-06-19 19:48:55'),
(112, 'c7df7e1bb06a080eb6630c8d36788f70bab883b8f4b53378d56834322ca77fb9', 'accounts_login', '587d712b77c1336822c732ec36658e0d94d94c7106f0c3f04e6700c4b1125e9b', 3, '2026-06-19 19:52:44', NULL, '2026-06-19 19:54:43', '2026-06-19 14:22:44', '2026-06-19 19:54:43'),
(115, 'b38f355afb8458bd80a64ed5de2d0521d2f4a9f49618f2e8cb92957c2499e2dc', 'accounts_student_registration', '0ae8983e4b270eb51f8818b29abc3aa40c7c6092bca539c7d5012ca06d485fe4', 2, '2026-06-19 19:56:00', NULL, '2026-06-19 19:56:47', '2026-06-19 14:26:00', '2026-06-19 19:56:47'),
(117, '75bac69e0339107bd438d9f6ec22e1448d1e9b90a922eeab7b842005f677a76a', 'accounts_student_registration', '2e8ea4b0ffb7e637aa2fab4358fa114bba1700d03c9ecf57bd27f2b05112ff3a', 2, '2026-06-19 21:57:06', NULL, '2026-06-19 21:58:10', '2026-06-19 16:27:06', '2026-06-19 21:58:10'),
(119, '003cbe7a4b3b524cedba637b4ee49bda3c0f13168eba679b018d36931b870f8e', 'accounts_login', 'e45c99e93e9b7cbc1f0bc40085bcba17af480cd82e98f2e0d426dbacd1dd83db', 2, '2026-06-19 23:24:37', NULL, '2026-06-19 23:29:13', '2026-06-19 17:54:37', '2026-06-19 23:29:13'),
(121, 'd05493c46ed014b22eb9b46dd0a7beb3b1e33f48acc327ab0a61f67af44fe94d', 'accounts_login', '5f554ea8aef7ad877da66dfbfa34631c5892186695e56fae8cc7c88356687955', 1, '2026-06-20 08:26:35', NULL, '2026-06-20 08:26:35', '2026-06-20 02:56:35', '2026-06-20 08:26:35'),
(122, '667f49be1a320dd84221cc0e7827957aa0aa80fb495a4094b542c7762b7f1441', 'accounts_login', '872457d979a5f109b339d85aa26dfedbb4c266976d2e0558f1fca3884163f4ef', 1, '2026-06-20 09:06:55', NULL, '2026-06-20 09:06:55', '2026-06-20 03:36:55', '2026-06-20 09:06:55'),
(123, '32890aaa57bbc5632446f28838508d2b182aeeb324b8504390784291b8b68ff2', 'accounts_student_registration', '74888def8f718736eb27d28f2d1d75bad54603174e02e2e6f97f7302aaaca286', 1, '2026-06-20 09:08:53', NULL, '2026-06-20 09:08:53', '2026-06-20 03:38:53', '2026-06-20 09:08:53'),
(124, '08b772d6aea535d04092afd6108889c38e35b93793f1ae3c2387e5df2b7cf967', 'accounts_login', 'b93e4ab709cc768b51e816911b35739afbf65b779d4a392853c7bc7b80ceecd6', 1, '2026-06-20 14:13:15', NULL, '2026-06-20 14:13:15', '2026-06-20 08:43:15', '2026-06-20 14:13:15'),
(126, '2dc0eb1f577d91fef5c6d4510dccf70bffbe019e17dc1680100bc931d5b2fede', 'accounts_login', '43e8acb8bb6f601a0ab72bbfab9c57557e96003b09db9e0455b94b0d5bdf2b68', 2, '2026-06-22 20:51:08', NULL, '2026-06-22 20:51:11', '2026-06-22 15:21:08', '2026-06-22 20:51:11'),
(134, 'c9e48eec855f42c8166850e14fd2583fed6a3512ced3c1279a09f5d643dd7a22', 'accounts_login', '429bef91c3a03b1d95f32223f2b163ac35a7562fd3c4b77bc376cc463ce01ee7', 1, '2026-06-27 13:08:22', NULL, '2026-06-27 13:08:22', '2026-06-27 07:38:22', '2026-06-27 13:08:22');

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
('clearExpiredNotifications', '2026-07-02 02:11:05', 'OK', 'Notifications deleted: 0'),
('deleteDeactivatedUsers', '2026-07-02 13:01:04', 'OK', 'Students deleted: 0'),
('sendQueuedEmails', '2026-07-02 17:54:04', 'OK', 'Sent: 0, Failed: 0');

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
('CI-AD20250001', 'Login Attempt Notification | Career Institute', '<!DOCTYPE html>\n          <html lang=\"en\">\n          <head>\n            <meta charset=\"UTF-8\">\n            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n            <title>New Login Detected</title>\n          </head>\n          <body style=\"margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;\">\n            <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"background-color:#f4f7f9; padding:20px 0;\">\n              <tr>\n                <td align=\"center\" style=\"padding:40px 16px;\">\n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);\">\n\n                    <tr>\n                      <td align=\"center\" style=\"background-color:#007BFF; padding:15px 24px;\">\n                        <h1 style=\"margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;\">Career Institute</h1>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:36px 32px 24px;\">\n                        <h2 style=\"margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;\">New Login Detected</h2>\n                        <p style=\"margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;\">\n                          A successful login was recorded for <strong style=\"color:#111827;\">careerinstitutepatna@gmail.com</strong>.\n                          Here are the details of the session:\n                        </p>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;\">\n                          \n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Time</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">2026-07-02 20:58:57</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">IP Address</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">::1</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Browser</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Google Chrome 149.0.0.0</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Platform</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">Windows</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Device Type</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Desktop</td>\n    </tr>\n                        </table>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;\">\n                          <tr>\n                            <td style=\"padding:16px;\">\n                              <p style=\"margin:0; font-size:14px; color:#92400e; line-height:1.6;\">\n                                <strong>Don\'t recognize this activity?</strong> Change your password immediately or contact\n                                <a href=\"mailto:careerinstitutepatna@gmail.com\" style=\"color:#d97706; text-decoration:underline; font-weight:500;\">Career Institute support</a>.\n                              </p>\n                            </td>\n                          </tr>\n                        </table>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:0 32px 32px;\">\n                        <hr style=\"border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;\">\n                        <p style=\"margin:0 0 4px; font-size:14px; color:#4b5563;\">Best regards,</p>\n                        <p style=\"margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;\">The Career Institute Team</p>\n                        <p style=\"margin:0; font-size:13px; color:#9ca3af; font-style:italic;\">Your Future, Our Commitment.</p>\n                      </td>\n                    </tr>\n\n                  </table>\n                  \n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px;\">\n                    <tr>\n                      <td align=\"center\" style=\"padding:24px 20px; color:#9ca3af;\">\n                        <p style=\"margin:0 0 8px; font-size:12px; line-height:1.6;\">\n                          You received this because a login was detected on your\n                          <a href=\"https://careerinstitute.co.in\" style=\"color:#9ca3af; text-decoration:underline;\">Career Institute</a> account.\n                        </p>\n                        <p style=\"margin:0; font-size:12px;\">\n                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020\n                        </p>\n                      </td>\n                    </tr>\n                  </table>\n\n                </td>\n              </tr>\n            </table>\n          </body>\n          </html>', 'careerinstitutepatna@gmail.com'),
('CI-ST20260001', 'Login Attempt Notification | Career Institute', '<!DOCTYPE html>\n          <html lang=\"en\">\n          <head>\n            <meta charset=\"UTF-8\">\n            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n            <title>New Login Detected</title>\n          </head>\n          <body style=\"margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;\">\n            <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"background-color:#f4f7f9; padding:20px 0;\">\n              <tr>\n                <td align=\"center\" style=\"padding:40px 16px;\">\n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);\">\n\n                    <tr>\n                      <td align=\"center\" style=\"background-color:#007BFF; padding:15px 24px;\">\n                        <h1 style=\"margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;\">Career Institute</h1>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:36px 32px 24px;\">\n                        <h2 style=\"margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;\">New Login Detected</h2>\n                        <p style=\"margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;\">\n                          A successful login was recorded for <strong style=\"color:#111827;\">mail.tanmaysinha@gmail.com</strong>.\n                          Here are the details of the session:\n                        </p>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;\">\n                          \n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Time</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">2026-07-03 00:24:51</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">IP Address</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">::1</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Browser</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Microsoft Edge 150.0.0.0</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Platform</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">Windows</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Device Type</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Desktop</td>\n    </tr>\n                        </table>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;\">\n                          <tr>\n                            <td style=\"padding:16px;\">\n                              <p style=\"margin:0; font-size:14px; color:#92400e; line-height:1.6;\">\n                                <strong>Don\'t recognize this activity?</strong> Change your password immediately or contact\n                                <a href=\"mailto:careerinstitutepatna@gmail.com\" style=\"color:#d97706; text-decoration:underline; font-weight:500;\">Career Institute support</a>.\n                              </p>\n                            </td>\n                          </tr>\n                        </table>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:0 32px 32px;\">\n                        <hr style=\"border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;\">\n                        <p style=\"margin:0 0 4px; font-size:14px; color:#4b5563;\">Best regards,</p>\n                        <p style=\"margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;\">The Career Institute Team</p>\n                        <p style=\"margin:0; font-size:13px; color:#9ca3af; font-style:italic;\">Your Future, Our Commitment.</p>\n                      </td>\n                    </tr>\n\n                  </table>\n                  \n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px;\">\n                    <tr>\n                      <td align=\"center\" style=\"padding:24px 20px; color:#9ca3af;\">\n                        <p style=\"margin:0 0 8px; font-size:12px; line-height:1.6;\">\n                          You received this because a login was detected on your\n                          <a href=\"https://careerinstitute.co.in\" style=\"color:#9ca3af; text-decoration:underline;\">Career Institute</a> account.\n                        </p>\n                        <p style=\"margin:0; font-size:12px;\">\n                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020\n                        </p>\n                      </td>\n                    </tr>\n                  </table>\n\n                </td>\n              </tr>\n            </table>\n          </body>\n          </html>', 'mail.tanmaysinha@gmail.com'),
('CI-ST20260001', 'Login Attempt Notification | Career Institute', '<!DOCTYPE html>\n          <html lang=\"en\">\n          <head>\n            <meta charset=\"UTF-8\">\n            <meta name=\"viewport\" content=\"width=device-width, initial-scale=1.0\">\n            <title>New Login Detected</title>\n          </head>\n          <body style=\"margin:0; padding:0; background-color:#f4f7f9; font-family:-apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, Helvetica, Arial, sans-serif;\">\n            <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"background-color:#f4f7f9; padding:20px 0;\">\n              <tr>\n                <td align=\"center\" style=\"padding:40px 16px;\">\n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px; background-color:#ffffff; border-radius:8px; overflow:hidden; box-shadow:0 4px 10px rgba(0,0,0,0.05);\">\n\n                    <tr>\n                      <td align=\"center\" style=\"background-color:#007BFF; padding:15px 24px;\">\n                        <h1 style=\"margin:0; font-size:28px; font-weight:700; color:#ffffff; letter-spacing:-0.5px;\">Career Institute</h1>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:36px 32px 24px;\">\n                        <h2 style=\"margin:0 0 16px; font-size:20px; font-weight:600; color:#111827;\">New Login Detected</h2>\n                        <p style=\"margin:0 0 24px; font-size:15px; color:#4b5563; line-height:1.6;\">\n                          A successful login was recorded for <strong style=\"color:#111827;\">mail.tanmaysinha@gmail.com</strong>.\n                          Here are the details of the session:\n                        </p>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"border-collapse:collapse; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb;\">\n                          \n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Time</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">2026-07-03 14:55:25</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">IP Address</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">::1</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Browser</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Google Chrome 149.0.0.0</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#ffffff; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Platform</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#ffffff; font-weight:500; border-bottom:1px solid #f3f4f6;\">Windows</td>\n    </tr>\n    <tr>\n      <td style=\"padding:14px 16px; font-size:13px; color:#6b7280; background-color:#f9fafb; width:120px; font-weight:600; border-bottom:1px solid #f3f4f6;\">Device Type</td>\n      <td style=\"padding:14px 16px; font-size:13px; color:#111827; background-color:#f9fafb; font-weight:500; border-bottom:1px solid #f3f4f6;\">Desktop</td>\n    </tr>\n                        </table>\n\n                        <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"margin:28px 0 0; background-color:#fffbeb; border-left:4px solid #f59e0b; border-radius:4px;\">\n                          <tr>\n                            <td style=\"padding:16px;\">\n                              <p style=\"margin:0; font-size:14px; color:#92400e; line-height:1.6;\">\n                                <strong>Don\'t recognize this activity?</strong> Change your password immediately or contact\n                                <a href=\"mailto:careerinstitutepatna@gmail.com\" style=\"color:#d97706; text-decoration:underline; font-weight:500;\">Career Institute support</a>.\n                              </p>\n                            </td>\n                          </tr>\n                        </table>\n                      </td>\n                    </tr>\n\n                    <tr>\n                      <td style=\"padding:0 32px 32px;\">\n                        <hr style=\"border:none; border-top:1px solid #e5e7eb; margin:0 0 20px;\">\n                        <p style=\"margin:0 0 4px; font-size:14px; color:#4b5563;\">Best regards,</p>\n                        <p style=\"margin:0 0 4px; font-size:14px; font-weight:600; color:#111827;\">The Career Institute Team</p>\n                        <p style=\"margin:0; font-size:13px; color:#9ca3af; font-style:italic;\">Your Future, Our Commitment.</p>\n                      </td>\n                    </tr>\n\n                  </table>\n                  \n                  <table role=\"presentation\" width=\"100%\" cellpadding=\"0\" cellspacing=\"0\" style=\"max-width:600px;\">\n                    <tr>\n                      <td align=\"center\" style=\"padding:24px 20px; color:#9ca3af;\">\n                        <p style=\"margin:0 0 8px; font-size:12px; line-height:1.6;\">\n                          You received this because a login was detected on your\n                          <a href=\"https://careerinstitute.co.in\" style=\"color:#9ca3af; text-decoration:underline;\">Career Institute</a> account.\n                        </p>\n                        <p style=\"margin:0; font-size:12px;\">\n                          K-180 Shashi Complex (2nd Floor), Kali Mandir Road, Kankarbagh, Patna 800020\n                        </p>\n                      </td>\n                    </tr>\n                  </table>\n\n                </td>\n              </tr>\n            </table>\n          </body>\n          </html>', 'mail.tanmaysinha@gmail.com');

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
(1, 'CI-AD20250001', '12-CBSE-Science', 'Physics', 'Kinematics', 100, '2026-06-28', '2026-07-02 18:53:59');

-- --------------------------------------------------------

--
-- Table structure for table `test_scores`
--

CREATE TABLE `test_scores` (
  `score_id` int(10) UNSIGNED NOT NULL,
  `test_id` int(10) UNSIGNED NOT NULL,
  `student_usercode` varchar(64) NOT NULL,
  `marks_obtained` decimal(6,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `test_scores`
--

INSERT INTO `test_scores` (`score_id`, `test_id`, `student_usercode`, `marks_obtained`) VALUES
(1, 1, 'CI-ST20260001', 95.00);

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
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=139;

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
  MODIFY `test_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `test_scores`
--
ALTER TABLE `test_scores`
  MODIFY `score_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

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
