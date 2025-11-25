-- phpMyAdmin SQL Dump
-- version 4.9.0.1
-- https://www.phpmyadmin.net/
--
-- Host: sql303.infinityfree.com
-- Generation Time: Nov 24, 2025 at 10:25 PM
-- Server version: 11.4.7-MariaDB
-- PHP Version: 7.2.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `if0_40318682_hr_inventory_system`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` enum('Create','Update','Delete','Login','Logout','Assign','Return','Generate','Export','View','Approve','Reject','Transfer','Restore') NOT NULL,
  `entity_type` enum('Employee','Asset','Assignment','User','System','Report','Resignation','Movement','Department','Position','Stock','Vendor','Attendance','Leave','Document','Maintenance') NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `description` text NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `additional_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

--
-- Dumping data for table `activity_logs`
--

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `user_agent`, `additional_data`, `created_at`) VALUES
(1, 1, 'Create', 'Asset', NULL, 'Added asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:51:23'),
(2, 1, 'Update', 'Asset', NULL, 'Updated asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:51:31'),
(3, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Owner Owner', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:54:31'),
(4, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Owner Owner', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:54:49'),
(5, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Rin Dara', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:56:44'),
(6, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Rin Dara', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:57:34'),
(7, 1, 'Return', '', NULL, 'Returned assignment ID: 4', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:57:56'),
(8, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Rin Dara', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:58:13'),
(9, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Pech Seavpeav', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:58:51'),
(10, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Pann Thydaranen', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 10:59:30'),
(11, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Chrin Chanthou', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:00:01'),
(12, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Chen Manich', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:00:42'),
(13, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Chum Chanvirakboth', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:01:13'),
(14, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Chhorn Sopheavatey', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:01:41'),
(15, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Mon Visal', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:02:08'),
(16, 1, 'Create', 'Employee', 137, 'Added employee: Sok SengUn (EMP078)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:03:56'),
(17, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Sok SengUn', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:04:23'),
(18, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Penh Py', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:04:50'),
(19, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to CHUN Chan', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:05:17'),
(20, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to KHOAN Sokhom', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:05:53'),
(21, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Srey Toch', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:06:37'),
(22, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to SOR SiYean', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:07:12'),
(23, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Yang Nut', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:07:34'),
(24, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to MAO Mavrin', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:08:02'),
(25, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to BUN Bross', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:08:23'),
(26, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to CHAUY Ven', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:08:46'),
(27, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to PHOAN Channa', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:10:51'),
(28, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to MEACH Seangly', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:12:45'),
(29, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to RUN Daro', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:13:09'),
(30, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to KROEUN Sotheary', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:13:43'),
(31, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to THON Thai', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:15:11'),
(32, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Choeun Nak', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:15:38'),
(33, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Nhorng Phaon', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:16:22'),
(34, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Chre Kosal', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:16:49'),
(35, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:17:24'),
(36, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Sun Minea', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:18:55'),
(37, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Soum Kuch', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:19:27'),
(38, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to HAV Hoeuy', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:19:46'),
(39, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Thun BunThoeurn', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:20:04'),
(40, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Oeng Vanndy', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:20:41'),
(41, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to HOEUN Tanghun', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:21:04'),
(42, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to NHORN Sophea', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:21:39'),
(43, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Khom Dara', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:21:58'),
(44, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Or Panha', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:22:26'),
(45, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Heang Phearom', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:23:09'),
(46, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Ly Lous', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:23:42'),
(47, 1, 'Return', '', NULL, 'Returned assignment ID: 41', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:24:25'),
(48, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Ly Lous', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:24:54'),
(49, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Ly Lous', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:25:10'),
(50, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to SAL Kanha', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:25:36'),
(51, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to RY Chanreaksmey', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:25:58'),
(52, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Pirom Pirom', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:26:22'),
(53, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to LOR Kimsath', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:26:50'),
(54, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Sek Sanh', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:27:21'),
(55, 1, 'Return', '', NULL, 'Returned assignment ID: 48', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:28:13'),
(56, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Sek Sanh', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:28:35'),
(57, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to HOM Vichika', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:29:25'),
(58, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to HUN Phin', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:29:48'),
(59, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to MON Moeum', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:30:19'),
(60, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Loum Sreymao', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:30:54'),
(61, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to MON Som', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:31:25'),
(62, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Chin Ry', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:31:50'),
(63, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to KHOR Sreynoy', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:32:23'),
(64, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to CHIK Lai', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:32:47'),
(65, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Thouy Saly', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:33:20'),
(66, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to SOKHA Khin', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:55:03'),
(67, 1, 'Update', 'Asset', NULL, 'Adjusted quantity for asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:55:36'),
(68, 1, 'Update', 'Asset', NULL, 'Adjusted quantity for asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:56:00'),
(69, 1, 'Update', 'Asset', NULL, 'Adjusted quantity for asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:56:36'),
(70, 1, 'Update', 'Asset', NULL, 'Adjusted quantity for asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:57:15'),
(71, 1, 'Update', 'Asset', NULL, 'Adjusted quantity for asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:57:35'),
(72, 1, 'Update', 'Asset', NULL, 'Adjusted quantity for asset: T shirt (AST00001)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-12 11:57:56'),
(73, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-13 01:29:25'),
(74, 1, 'Update', 'User', 2, 'Updated user ID: 2 - Username: admin, Role: admin, Status: Inactive', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-13 01:50:42'),
(75, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-13 06:43:12'),
(76, 1, 'Return', '', NULL, 'Returned assignment ID: 56', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-13 06:45:46'),
(77, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to KHOR Sreynoy', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-13 06:46:19'),
(78, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Sour Satharoth', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-13 06:49:47'),
(79, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-14 02:11:40'),
(80, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-14 10:49:54'),
(81, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Sour Satharoth', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-14 10:51:16'),
(82, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Chhorn Sopheavatey', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-14 10:53:44'),
(83, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-16 09:35:40'),
(84, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-17 07:03:48'),
(85, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-18 03:25:07'),
(86, 1, 'Update', 'User', 2, 'Updated user ID: 2 - Username: admin, Role: admin, Status: Active', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-18 03:40:58'),
(87, 2, 'Login', 'System', NULL, 'User logged in', '119.15.85.154', 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_6 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/26.0 Mobile/23A341 Safari/604.1', NULL, '2025-11-18 03:43:36'),
(88, 2, 'Login', 'System', NULL, 'User logged in', '119.15.85.154', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', NULL, '2025-11-18 03:45:54'),
(89, 1, 'Generate', 'Report', NULL, 'Generated Asset Assignments Report from 2025-10-31 to 2025-11-29', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-18 03:46:01'),
(90, 1, 'Generate', 'Report', NULL, 'Generated Asset Assignments Report from 2025-10-31 to 2025-11-29', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-18 03:46:36'),
(91, 2, 'Generate', 'Report', NULL, 'Generated Employee List Report from 2025-10-31 to 2025-11-29', '119.15.85.154', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0.0.0 Safari/537.36', NULL, '2025-11-18 03:59:25'),
(92, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-18 08:16:53'),
(93, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-19 01:40:35'),
(94, 1, 'Create', 'Asset', NULL, 'Added asset: Scaff (AST00002)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-19 01:41:47'),
(95, 1, 'Assign', 'Asset', NULL, 'Assigned AST00002 to HOM Vichika', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-19 01:42:23'),
(96, 1, 'Assign', 'Asset', NULL, 'Assigned AST00002 to KHOR Sreynoy', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-19 01:42:44'),
(97, 1, 'Assign', 'Asset', NULL, 'Assigned AST00002 to Loum Sreymao', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-19 01:43:06'),
(98, 1, 'Assign', 'Asset', NULL, 'Assigned AST00002 to MON Moeum', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-19 01:43:28'),
(99, 1, 'Assign', 'Asset', NULL, 'Assigned AST00002 to MON Som', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-19 01:43:52'),
(100, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-20 04:47:32'),
(101, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-20 07:12:01'),
(102, 1, 'Generate', 'Report', NULL, 'Generated Activity Logs Report from 2025-10-31 to 2025-11-29', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-20 07:19:00'),
(103, 1, 'Logout', 'System', NULL, 'User logged out', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-20 08:13:44'),
(104, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/106.0.0.0 Safari/537.36', NULL, '2025-11-20 09:05:21'),
(105, 1, 'Create', 'Employee', 138, 'Added employee: Pov Veha (EMP079)', '124.199.112.139', 'Mozilla/5.0 (Linux; Android 10; RMX2030) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/106.0.0.0 Mobile Safari/537.36', NULL, '2025-11-20 09:07:13'),
(106, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Pov Veha', '124.199.112.139', 'Mozilla/5.0 (Linux; Android 10; RMX2030) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/106.0.0.0 Mobile Safari/537.36', NULL, '2025-11-20 09:08:07'),
(107, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-21 06:22:01'),
(108, 1, 'Create', 'Employee', 139, 'Added employee: Lean Ponleu (EMP080)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-21 06:23:24'),
(109, 1, 'Create', 'Position', NULL, 'Added position: Assistant to Manager', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-21 06:24:28'),
(110, 1, 'Update', 'Employee', 139, 'Updated employee: Lean Ponleu (ID: 139)', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-21 06:25:18'),
(111, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to Lean Ponleu', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-21 06:25:56'),
(112, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-23 08:47:58'),
(113, 1, 'Login', 'System', NULL, 'User logged in', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-24 08:01:48'),
(114, 1, 'Return', '', NULL, 'Returned assignment ID: 59', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-24 08:05:22'),
(115, 1, 'Assign', 'Asset', NULL, 'Assigned AST00001 to SOKHA Khin', '124.199.112.139', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36 Edg/142.0.0.0', NULL, '2025-11-24 08:05:40'),
(116, 2, 'Login', 'System', NULL, 'User logged in', '119.15.85.154', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/142.0.0.0 Safari/537.36', NULL, '2025-11-25 02:34:45');

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `id` int(11) NOT NULL,
  `asset_code` varchar(50) NOT NULL,
  `name_en` varchar(255) NOT NULL,
  `name_kh` varchar(255) DEFAULT NULL,
  `category_id` int(11) NOT NULL,
  `description` text DEFAULT NULL,
  `model` varchar(255) DEFAULT NULL,
  `serial_number` varchar(255) DEFAULT NULL,
  `manufacturer` varchar(255) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `purchase_price` decimal(15,2) DEFAULT NULL,
  `current_value` decimal(15,2) DEFAULT NULL,
  `warranty_end_date` date DEFAULT NULL,
  `condition_status` enum('New','Good','Fair','Poor','Damaged') DEFAULT 'New',
  `status` enum('Available','Assigned','Maintenance','Lost','Disposed') DEFAULT 'Available',
  `branch_id` int(11) NOT NULL,
  `total_quantity` int(11) DEFAULT 1,
  `available_quantity` int(11) DEFAULT 1,
  `image_url` varchar(500) DEFAULT NULL,
  `qr_code` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`id`, `asset_code`, `name_en`, `name_kh`, `category_id`, `description`, `model`, `serial_number`, `manufacturer`, `purchase_date`, `purchase_price`, `current_value`, `warranty_end_date`, `condition_status`, `status`, `branch_id`, `total_quantity`, `available_quantity`, `image_url`, `qr_code`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'AST00001', 'T shirt', 'អាវយឺត', 5, '', 'uniform', '', '', '2025-11-07', '4.50', '4.50', '0000-00-00', 'New', 'Available', 2, 210, 96, NULL, NULL, '', '2025-11-12 10:51:23', '2025-11-24 08:05:40'),
(2, 'AST00002', 'Scaff', 'ក្រមាគួចចង្កេះ', 5, '', '', '', '', '2025-11-07', '1.00', '1.00', '0000-00-00', 'New', 'Available', 2, 20, 10, NULL, NULL, '', '2025-11-19 01:41:47', '2025-11-19 01:43:52');

-- --------------------------------------------------------

--
-- Table structure for table `asset_assignments`
--

CREATE TABLE `asset_assignments` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `assignment_date` date NOT NULL,
  `expected_return_date` date DEFAULT NULL,
  `actual_return_date` date DEFAULT NULL,
  `condition_on_assignment` enum('New','Good','Fair','Poor') NOT NULL,
  `condition_on_return` enum('New','Good','Fair','Poor','Damaged') DEFAULT NULL,
  `status` enum('Assigned','Returned','Overdue','Lost') DEFAULT 'Assigned',
  `notes` text DEFAULT NULL,
  `assigned_by` int(11) NOT NULL,
  `returned_to` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `asset_assignments`
--

INSERT INTO `asset_assignments` (`id`, `employee_id`, `asset_id`, `variant_id`, `quantity`, `assignment_date`, `expected_return_date`, `actual_return_date`, `condition_on_assignment`, `condition_on_return`, `status`, `notes`, `assigned_by`, `returned_to`, `created_at`, `updated_at`) VALUES
(1, 122, 1, 19, 2, '2025-11-07', NULL, NULL, 'New', NULL, 'Assigned', 'Owner Taken', 1, NULL, '2025-11-12 10:54:31', '2025-11-12 10:54:31'),
(2, 122, 1, 13, 1, '2025-11-07', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 10:54:49', '2025-11-12 10:54:49'),
(3, 1, 1, 14, 1, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 10:56:44', '2025-11-12 10:56:44'),
(4, 1, 1, 14, 2, '2025-11-12', NULL, '2025-11-12', 'New', 'Good', 'Returned', '\nReturned: ', 1, 1, '2025-11-12 10:57:34', '2025-11-12 10:57:56'),
(5, 1, 1, 14, 1, '2025-11-12', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 10:58:13', '2025-11-12 10:58:13'),
(6, 2, 1, 12, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 10:58:51', '2025-11-12 10:58:51'),
(7, 33, 1, 11, 2, '2025-11-07', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 10:59:30', '2025-11-12 10:59:30'),
(8, 28, 1, 12, 2, '2025-11-10', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:00:01', '2025-11-12 11:00:01'),
(9, 29, 1, 11, 2, '2025-11-07', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:00:42', '2025-11-12 11:00:42'),
(10, 31, 1, 14, 2, '2025-11-07', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:01:13', '2025-11-12 11:01:13'),
(11, 30, 1, 12, 2, '2025-11-07', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:01:41', '2025-11-12 11:01:41'),
(12, 32, 1, 14, 2, '2025-11-07', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:02:08', '2025-11-12 11:02:08'),
(13, 137, 1, 19, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:04:23', '2025-11-12 11:04:23'),
(14, 41, 1, 18, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:04:50', '2025-11-12 11:04:50'),
(15, 116, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:05:17', '2025-11-12 11:05:17'),
(16, 117, 1, 18, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:05:53', '2025-11-12 11:05:53'),
(17, 133, 1, 16, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:06:37', '2025-11-12 11:06:37'),
(18, 70, 1, 19, 2, '2025-11-10', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:07:12', '2025-11-12 11:07:12'),
(19, 76, 1, 18, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:07:34', '2025-11-12 11:07:34'),
(20, 72, 1, 19, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:08:02', '2025-11-12 11:08:02'),
(21, 66, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:08:23', '2025-11-12 11:08:23'),
(22, 68, 1, 18, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:08:46', '2025-11-12 11:08:46'),
(23, 67, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:10:51', '2025-11-12 11:10:51'),
(24, 75, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:12:45', '2025-11-12 11:12:45'),
(25, 74, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:13:09', '2025-11-12 11:13:09'),
(26, 69, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:13:43', '2025-11-12 11:13:43'),
(27, 71, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:15:11', '2025-11-12 11:15:11'),
(28, 4, 1, 12, 2, '2025-11-10', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:15:38', '2025-11-12 11:15:38'),
(29, 126, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:16:22', '2025-11-12 11:16:22'),
(30, 125, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:16:49', '2025-11-12 11:16:49'),
(31, 123, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:18:55', '2025-11-12 11:18:55'),
(32, 134, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:19:27', '2025-11-12 11:19:27'),
(33, 104, 1, 18, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:19:46', '2025-11-12 11:19:46'),
(34, 136, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:20:04', '2025-11-12 11:20:04'),
(35, 132, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:20:41', '2025-11-12 11:20:41'),
(36, 114, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:21:04', '2025-11-12 11:21:04'),
(37, 55, 1, 12, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:21:39', '2025-11-12 11:21:39'),
(38, 131, 1, 12, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:21:58', '2025-11-12 11:21:58'),
(39, 127, 1, 12, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:22:26', '2025-11-12 11:22:26'),
(40, 48, 1, 13, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:23:09', '2025-11-12 11:23:09'),
(41, 34, 1, 14, 2, '2025-11-09', NULL, '2025-11-12', 'New', 'New', 'Returned', '\nReturned: wrong assigned', 1, 1, '2025-11-12 11:23:42', '2025-11-12 11:24:25'),
(42, 34, 1, 19, 1, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:24:54', '2025-11-12 11:24:54'),
(43, 34, 1, 14, 1, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:25:10', '2025-11-12 11:25:10'),
(44, 52, 1, 13, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:25:36', '2025-11-12 11:25:36'),
(45, 51, 1, 11, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:25:58', '2025-11-12 11:25:58'),
(46, 130, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:26:22', '2025-11-12 11:26:22'),
(47, 63, 1, 18, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:26:50', '2025-11-12 11:26:50'),
(48, 128, 1, 13, 2, '2025-11-08', NULL, '2025-11-12', 'New', 'New', 'Returned', '\nReturned: wrong assignment', 1, 1, '2025-11-12 11:27:21', '2025-11-12 11:28:13'),
(49, 128, 1, 14, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:28:35', '2025-11-12 11:28:35'),
(50, 57, 1, 11, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:29:25', '2025-11-12 11:29:25'),
(51, 64, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:29:48', '2025-11-12 11:29:48'),
(52, 60, 1, 18, 2, '2025-11-12', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:30:19', '2025-11-12 11:30:19'),
(53, 58, 1, 11, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:30:54', '2025-11-12 11:30:54'),
(54, 61, 1, 17, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:31:25', '2025-11-12 11:31:25'),
(55, 135, 1, 17, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:31:50', '2025-11-12 11:31:50'),
(56, 59, 1, 12, 2, '2025-11-08', NULL, '2025-11-13', 'New', 'New', 'Returned', '\nReturned: ', 1, 1, '2025-11-12 11:32:23', '2025-11-13 06:45:46'),
(57, 62, 1, 17, 2, '2025-11-10', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:32:47', '2025-11-12 11:32:47'),
(58, 124, 1, 16, 2, '2025-11-09', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-12 11:33:20', '2025-11-12 11:33:20'),
(59, 73, 1, 20, 2, '2025-11-09', NULL, '2025-11-24', 'New', 'New', 'Returned', '\nReturned: ', 1, 1, '2025-11-12 11:55:03', '2025-11-24 08:05:22'),
(60, 59, 1, 11, 2, '2025-11-13', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-13 06:46:19', '2025-11-13 06:46:19'),
(61, 129, 1, 14, 1, '2025-11-13', NULL, NULL, 'New', NULL, 'Assigned', 'ខ្ចីអាវពាក់ថត​ ព្រឹកថ្ងៃ១៣', 1, NULL, '2025-11-13 06:49:47', '2025-11-13 06:49:47'),
(62, 129, 1, 14, 1, '2025-11-14', NULL, NULL, 'New', NULL, 'Assigned', 'យកមួយទៀត Assigned សរុប​ 2 + ថ្ងៃ១៣មួយ', 1, NULL, '2025-11-14 10:51:16', '2025-11-14 10:51:16'),
(63, 30, 1, 12, 1, '2025-11-13', NULL, NULL, 'New', NULL, 'Assigned', 'ខ្ចីពាក់នៅកោះមួយ', 1, NULL, '2025-11-14 10:53:44', '2025-11-14 10:53:44'),
(64, 57, 2, NULL, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-19 01:42:23', '2025-11-19 01:42:23'),
(65, 59, 2, NULL, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-19 01:42:44', '2025-11-19 01:42:44'),
(66, 58, 2, NULL, 2, '2025-11-08', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-19 01:43:06', '2025-11-19 01:43:06'),
(67, 60, 2, NULL, 2, '2025-11-18', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-19 01:43:28', '2025-11-19 01:43:28'),
(68, 61, 2, NULL, 2, '2025-11-18', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-19 01:43:52', '2025-11-19 01:43:52'),
(69, 138, 1, 19, 2, '2025-11-20', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-20 09:08:07', '2025-11-20 09:08:07'),
(70, 139, 1, 14, 2, '2025-11-21', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-21 06:25:56', '2025-11-21 06:25:56'),
(71, 73, 1, 12, 2, '2025-11-24', NULL, NULL, 'New', NULL, 'Assigned', '', 1, NULL, '2025-11-24 08:05:40', '2025-11-24 08:05:40');

-- --------------------------------------------------------

--
-- Table structure for table `asset_categories`
--

CREATE TABLE `asset_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `depreciation_rate` decimal(5,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `asset_categories`
--

INSERT INTO `asset_categories` (`id`, `name`, `code`, `description`, `depreciation_rate`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Computers and Laptops', 'COMP', 'Desktop computers and laptops', '20.00', 1, '2025-11-09 06:17:59', '2025-11-09 06:18:20'),
(2, 'Mobile Devices', 'MOB', 'Smartphones and tablets', '25.00', 1, '2025-11-09 06:18:45', '2025-11-09 06:18:45'),
(3, 'Office Equipment', 'OFF', 'Printers, scanners, and office machines', '15.00', 1, '2025-11-09 06:19:27', '2025-11-09 06:19:27'),
(4, 'Vehicles', 'VEH', 'Company vehicles', '20.00', 1, '2025-11-09 06:20:09', '2025-11-09 06:20:09'),
(5, 'Uniforms', 'UNI', 'Employee uniforms and workwear', '30.00', 1, '2025-11-09 06:20:58', '2025-11-09 06:20:58');

-- --------------------------------------------------------

--
-- Table structure for table `asset_maintenance`
--

CREATE TABLE `asset_maintenance` (
  `id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `issue_description` text NOT NULL,
  `maintenance_type` enum('Repair','Inspection','Upgrade','Cleaning','Service') NOT NULL,
  `maintenance_start` date NOT NULL,
  `maintenance_end` date DEFAULT NULL,
  `service_provider` varchar(255) DEFAULT NULL,
  `cost` decimal(15,2) DEFAULT NULL,
  `performed_by` int(11) DEFAULT NULL,
  `status` enum('Ongoing','Completed','Pending','Cancelled') DEFAULT 'Ongoing',
  `next_maintenance_date` date DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `asset_transactions`
--

CREATE TABLE `asset_transactions` (
  `id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `variant_id` int(11) DEFAULT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `transaction_type` enum('Added','Updated','Assigned','Returned','Maintenance','Repaired','Transferred','Lost','Disposed') NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `reference_id` int(11) DEFAULT NULL,
  `from_branch_id` int(11) DEFAULT NULL,
  `to_branch_id` int(11) DEFAULT NULL,
  `previous_status` enum('Available','Assigned','Maintenance','Lost','Disposed') DEFAULT NULL,
  `new_status` enum('Available','Assigned','Maintenance','Lost','Disposed') DEFAULT NULL,
  `previous_condition` enum('New','Good','Fair','Poor','Damaged') DEFAULT NULL,
  `new_condition` enum('New','Good','Fair','Poor','Damaged') DEFAULT NULL,
  `cost` decimal(15,2) DEFAULT NULL,
  `performed_by` int(11) NOT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `asset_transactions`
--

INSERT INTO `asset_transactions` (`id`, `asset_id`, `variant_id`, `employee_id`, `transaction_type`, `quantity`, `reference_id`, `from_branch_id`, `to_branch_id`, `previous_status`, `new_status`, `previous_condition`, `new_condition`, `cost`, `performed_by`, `remarks`, `created_at`) VALUES
(1, 1, NULL, NULL, 'Added', 210, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 'Asset added: T shirt with variants', '2025-11-12 10:51:23'),
(2, 1, NULL, NULL, 'Updated', 210, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Asset updated: T shirt', '2025-11-12 10:51:31'),
(3, 1, 19, 122, 'Assigned', 2, 1, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 10:54:31'),
(4, 1, 13, 122, 'Assigned', 1, 2, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-12 10:54:49'),
(5, 1, 14, 1, 'Assigned', 1, 3, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-12 10:56:44'),
(6, 1, 14, 1, 'Assigned', 2, 4, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 10:57:34'),
(7, 1, 14, 1, 'Returned', 2, 4, NULL, NULL, NULL, 'Available', NULL, NULL, NULL, 1, 'Returned 2 item(s) from employee', '2025-11-12 10:57:56'),
(8, 1, 14, 1, 'Assigned', 1, 5, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-12 10:58:13'),
(9, 1, 12, 2, 'Assigned', 2, 6, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 10:58:51'),
(10, 1, 11, 33, 'Assigned', 2, 7, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 10:59:30'),
(11, 1, 12, 28, 'Assigned', 2, 8, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:00:01'),
(12, 1, 11, 29, 'Assigned', 2, 9, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:00:42'),
(13, 1, 14, 31, 'Assigned', 2, 10, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:01:13'),
(14, 1, 12, 30, 'Assigned', 2, 11, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:01:41'),
(15, 1, 14, 32, 'Assigned', 2, 12, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:02:08'),
(16, 1, 19, 137, 'Assigned', 2, 13, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:04:23'),
(17, 1, 18, 41, 'Assigned', 2, 14, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:04:50'),
(18, 1, 17, 116, 'Assigned', 2, 15, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:05:17'),
(19, 1, 18, 117, 'Assigned', 2, 16, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:05:53'),
(20, 1, 16, 133, 'Assigned', 2, 17, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:06:37'),
(21, 1, 19, 70, 'Assigned', 2, 18, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:07:12'),
(22, 1, 18, 76, 'Assigned', 2, 19, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:07:34'),
(23, 1, 19, 72, 'Assigned', 2, 20, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:08:02'),
(24, 1, 17, 66, 'Assigned', 2, 21, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:08:23'),
(25, 1, 18, 68, 'Assigned', 2, 22, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:08:46'),
(26, 1, 17, 67, 'Assigned', 2, 23, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:10:51'),
(27, 1, 17, 75, 'Assigned', 2, 24, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:12:45'),
(28, 1, 17, 74, 'Assigned', 2, 25, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:13:09'),
(29, 1, 17, 69, 'Assigned', 2, 26, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:13:43'),
(30, 1, 17, 71, 'Assigned', 2, 27, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:15:11'),
(31, 1, 12, 4, 'Assigned', 2, 28, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:15:38'),
(32, 1, 17, 126, 'Assigned', 2, 29, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:16:22'),
(33, 1, 17, 125, 'Assigned', 2, 30, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:16:49'),
(34, 1, 17, 123, 'Assigned', 2, 31, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:18:55'),
(35, 1, 17, 134, 'Assigned', 2, 32, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:19:27'),
(36, 1, 18, 104, 'Assigned', 2, 33, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:19:46'),
(37, 1, 17, 136, 'Assigned', 2, 34, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:20:04'),
(38, 1, 17, 132, 'Assigned', 2, 35, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:20:41'),
(39, 1, 17, 114, 'Assigned', 2, 36, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:21:04'),
(40, 1, 12, 55, 'Assigned', 2, 37, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:21:39'),
(41, 1, 12, 131, 'Assigned', 2, 38, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:21:58'),
(42, 1, 12, 127, 'Assigned', 2, 39, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:22:26'),
(43, 1, 13, 48, 'Assigned', 2, 40, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:23:09'),
(44, 1, 14, 34, 'Assigned', 2, 41, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:23:42'),
(45, 1, 14, 34, 'Returned', 2, 41, NULL, NULL, NULL, 'Available', NULL, NULL, NULL, 1, 'Returned 2 item(s) from employee', '2025-11-12 11:24:25'),
(46, 1, 19, 34, 'Assigned', 1, 42, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-12 11:24:54'),
(47, 1, 14, 34, 'Assigned', 1, 43, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-12 11:25:10'),
(48, 1, 13, 52, 'Assigned', 2, 44, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:25:36'),
(49, 1, 11, 51, 'Assigned', 2, 45, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:25:58'),
(50, 1, 17, 130, 'Assigned', 2, 46, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:26:22'),
(51, 1, 18, 63, 'Assigned', 2, 47, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:26:50'),
(52, 1, 13, 128, 'Assigned', 2, 48, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:27:21'),
(53, 1, 13, 128, 'Returned', 2, 48, NULL, NULL, NULL, 'Available', NULL, NULL, NULL, 1, 'Returned 2 item(s) from employee', '2025-11-12 11:28:13'),
(54, 1, 14, 128, 'Assigned', 2, 49, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:28:35'),
(55, 1, 11, 57, 'Assigned', 2, 50, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:29:25'),
(56, 1, 17, 64, 'Assigned', 2, 51, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:29:48'),
(57, 1, 18, 60, 'Assigned', 2, 52, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:30:19'),
(58, 1, 11, 58, 'Assigned', 2, 53, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:30:54'),
(59, 1, 17, 61, 'Assigned', 2, 54, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:31:25'),
(60, 1, 17, 135, 'Assigned', 2, 55, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:31:50'),
(61, 1, 12, 59, 'Assigned', 2, 56, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:32:23'),
(62, 1, 17, 62, 'Assigned', 2, 57, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:32:47'),
(63, 1, 16, 124, 'Assigned', 2, 58, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:33:20'),
(64, 1, 20, 73, 'Assigned', 2, 59, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-12 11:55:03'),
(65, 1, 13, NULL, 'Added', 1, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Quantity adjustment (Stock Correction): +1. ', '2025-11-12 11:55:36'),
(66, 1, 14, NULL, 'Disposed', 1, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Quantity adjustment (Stock Correction): -1. ', '2025-11-12 11:56:00'),
(67, 1, 16, NULL, 'Added', 1, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Quantity adjustment (Stock Correction): +1. ', '2025-11-12 11:56:36'),
(68, 1, 17, NULL, 'Disposed', 1, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Quantity adjustment (Stock Correction): -1. ', '2025-11-12 11:57:15'),
(69, 1, 18, NULL, 'Disposed', 2, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Quantity adjustment (Stock Correction): -2. ', '2025-11-12 11:57:35'),
(70, 1, 19, NULL, 'Added', 2, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Quantity adjustment (Stock Correction): +2. ', '2025-11-12 11:57:56'),
(71, 1, 12, 59, 'Returned', 2, 56, NULL, NULL, NULL, 'Available', NULL, NULL, NULL, 1, 'Returned 2 item(s) from employee', '2025-11-13 06:45:46'),
(72, 1, 11, 59, 'Assigned', 2, 60, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-13 06:46:19'),
(73, 1, 14, 129, 'Assigned', 1, 61, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-13 06:49:47'),
(74, 1, 14, 129, 'Assigned', 1, 62, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-14 10:51:16'),
(75, 1, 12, 30, 'Assigned', 1, 63, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 1 item(s) to employee', '2025-11-14 10:53:44'),
(76, 2, NULL, NULL, 'Added', 20, NULL, NULL, NULL, NULL, 'Available', NULL, 'New', NULL, 1, 'Asset added: Scaff', '2025-11-19 01:41:47'),
(77, 2, NULL, 57, 'Assigned', 2, 64, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-19 01:42:23'),
(78, 2, NULL, 59, 'Assigned', 2, 65, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-19 01:42:44'),
(79, 2, NULL, 58, 'Assigned', 2, 66, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-19 01:43:06'),
(80, 2, NULL, 60, 'Assigned', 2, 67, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-19 01:43:28'),
(81, 2, NULL, 61, 'Assigned', 2, 68, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-19 01:43:52'),
(82, 1, 19, 138, 'Assigned', 2, 69, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-20 09:08:07'),
(83, 1, 14, 139, 'Assigned', 2, 70, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-21 06:25:56'),
(84, 1, 20, 73, 'Returned', 2, 59, NULL, NULL, NULL, 'Available', NULL, NULL, NULL, 1, 'Returned 2 item(s) from employee', '2025-11-24 08:05:22'),
(85, 1, 12, 73, 'Assigned', 2, 71, NULL, NULL, NULL, 'Assigned', NULL, NULL, NULL, 1, 'Assigned 2 item(s) to employee', '2025-11-24 08:05:40');

-- --------------------------------------------------------

--
-- Table structure for table `asset_variants`
--

CREATE TABLE `asset_variants` (
  `id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `variant_code` varchar(100) DEFAULT NULL,
  `color` varchar(100) DEFAULT NULL,
  `size` varchar(100) DEFAULT NULL,
  `material` varchar(100) DEFAULT NULL,
  `gender` enum('Male','Female','Unisex') DEFAULT NULL,
  `other_attributes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL
) ;

--
-- Dumping data for table `asset_variants`
--

INSERT INTO `asset_variants` (`id`, `asset_id`, `variant_code`, `color`, `size`, `material`, `gender`, `other_attributes`, `total_quantity`, `available_quantity`, `condition_status`, `status`, `notes`, `created_at`, `updated_at`) VALUES
(11, 1, 'AST00001-V002', 'Short-Hand', 'S', 'Cotton', '', NULL, 22, 10, 'New', 'Available', 'Short-Hand', '2025-11-12 10:51:31', '2025-11-13 06:46:19'),
(12, 1, 'AST00001-V003', 'Short-Hand', 'M', 'Cotton', '', NULL, 22, 5, 'New', 'Available', 'Short-Hand', '2025-11-12 10:51:31', '2025-11-24 08:05:40'),
(13, 1, 'AST00001-V004', 'Short-Hand', 'L', 'Cotton', '', NULL, 16, 11, 'New', 'Available', 'Short-Hand', '2025-11-12 10:51:31', '2025-11-12 11:55:36'),
(14, 1, 'AST00001-V005', 'Short-Hand', 'XL', 'Cotton', '', NULL, 14, 1, 'New', 'Available', 'Short-Hand', '2025-11-12 10:51:31', '2025-11-21 06:25:56'),
(15, 1, 'AST00001-V006', 'Short-Hand', '2XL', 'Cotton', '', NULL, 16, 16, 'New', 'Available', 'Short-Hand', '2025-11-12 10:51:31', '2025-11-12 10:51:31'),
(16, 1, 'AST00001-V007', 'Long-Hand', 'S', 'Cotton', '', NULL, 12, 8, 'New', 'Available', 'Long-Hand', '2025-11-12 10:51:31', '2025-11-12 11:56:36'),
(17, 1, 'AST00001-V008', 'Long-Hand', 'M', 'Cotton', '', NULL, 56, 18, 'New', 'Available', 'Long-Hand', '2025-11-12 10:51:31', '2025-11-12 11:57:15'),
(18, 1, 'AST00001-V009', 'Long-Hand', 'L', 'Cotton', '', NULL, 25, 11, 'New', 'Available', 'Long-Hand', '2025-11-12 10:51:31', '2025-11-12 11:57:35'),
(19, 1, 'AST00001-V010', 'Long-Hand', 'XL', 'Cotton', '', NULL, 22, 11, 'New', 'Available', 'Long-Hand', '2025-11-12 10:51:31', '2025-11-20 09:08:07'),
(20, 1, 'AST00001-V011', 'Long-Hand', '2XL', 'Cotton', '', NULL, 5, 5, 'New', 'Available', 'Long-Hand', '2025-11-12 10:51:31', '2025-11-24 08:05:22');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `status` enum('Present','Absent','Late','Half Day','On Leave','Holiday') DEFAULT 'Present',
  `work_hours` decimal(5,2) DEFAULT NULL,
  `overtime_hours` decimal(5,2) DEFAULT 0.00,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `branches`
--

CREATE TABLE `branches` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `branches`
--

INSERT INTO `branches` (`id`, `name`, `code`, `address`, `city`, `state`, `country`, `postal_code`, `phone`, `email`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Head Office', 'PP-HQ', 'Boeng Kok, Phnom Penh', 'Phnom Penh', NULL, 'Cambodia', NULL, NULL, NULL, 1, '2025-11-08 12:13:59', '2025-11-08 12:13:59'),
(2, 'La Passion by Achariyak Resort', 'LP-RESORT', 'Koh Rong Sanloem, Preah Sihanouk Province', 'Preah Sihanouk', '', 'Cambodia', '', '', '', 1, '2025-11-08 12:13:59', '2025-11-08 12:14:44');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `manager_id` int(11) DEFAULT NULL,
  `parent_department_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `code`, `description`, `manager_id`, `parent_department_id`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'HR and Admin', 'HR-ADM', 'Handles human resources, recruitment, and administrative tasks', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(2, 'Account and Finance', 'ACC-FIN', 'Manages accounting, payroll, and financial records', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(3, 'Sales and Marketing', 'SAL-MKT', 'Handles resort promotions, reservations, and online marketing', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(4, 'Culinary', 'CUL', 'Prepares food and manages kitchen operations', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(5, 'Food and Beverage', 'FNB', 'Manages restaurant and bar operations', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(6, 'Front Office', 'FRONT', 'Handles guest reception and reservations', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(7, 'Housekeeping', 'HK', 'Responsible for room and area cleanliness', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(8, 'Engineering', 'ENG', 'Handles maintenance, repair, and technical operations', NULL, NULL, 1, '2025-11-08 12:15:12', '2025-11-08 12:15:12'),
(9, 'Owner', 'Owner', 'Owner', NULL, NULL, 1, '2025-11-09 08:59:16', '2025-11-09 08:59:16');

-- --------------------------------------------------------

--
-- Table structure for table `employees`
--

CREATE TABLE `employees` (
  `id` int(11) NOT NULL,
  `employee_code` varchar(50) NOT NULL,
  `first_name_en` varchar(100) NOT NULL,
  `last_name_en` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('Male','Female','Other') DEFAULT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  `marital_status` enum('Single','Married','Divorced','Widowed') DEFAULT NULL,
  `current_address` text DEFAULT NULL,
  `permanent_address` text DEFAULT NULL,
  `photo_url` varchar(500) DEFAULT NULL,
  `branch_id` int(11) DEFAULT NULL,
  `department_id` int(11) NOT NULL,
  `position_id` int(11) NOT NULL,
  `employment_type` enum('Full-time','Part-time','Contract','Intern') DEFAULT 'Full-time',
  `hire_date` date NOT NULL,
  `probation_end_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `salary` decimal(15,2) DEFAULT NULL,
  `shift_type` enum('Morning','Evening','Night','Flexible','Split') DEFAULT 'Morning',
  `emergency_contact_name` varchar(200) DEFAULT NULL,
  `emergency_contact_phone` varchar(50) DEFAULT NULL,
  `emergency_contact_relationship` varchar(100) DEFAULT NULL,
  `status` enum('Active','Resigned','Terminated','On Leave','Probation') DEFAULT 'Active',
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `work_start_time` time DEFAULT '09:00:00' COMMENT 'Shift start time',
  `work_end_time` time DEFAULT '17:00:00' COMMENT 'Shift end time'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `employees`
--

INSERT INTO `employees` (`id`, `employee_code`, `first_name_en`, `last_name_en`, `email`, `phone`, `date_of_birth`, `gender`, `nationality`, `marital_status`, `current_address`, `permanent_address`, `photo_url`, `branch_id`, `department_id`, `position_id`, `employment_type`, `hire_date`, `probation_end_date`, `contract_end_date`, `salary`, `shift_type`, `emergency_contact_name`, `emergency_contact_phone`, `emergency_contact_relationship`, `status`, `user_id`, `created_at`, `updated_at`, `work_start_time`, `work_end_time`) VALUES
(1, 'EMP001', 'Rin', 'Dara', 'rindara@example.com', '015556886', NULL, 'Male', 'Cambodian', 'Single', 'Boeng Kok, Phnom Penh', 'Phnom Penh, Cambodia', NULL, 1, 1, 1, 'Full-time', '2025-08-12', NULL, NULL, '1200.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:28:58', '2025-11-08 12:28:58', '09:00:00', '17:00:00'),
(2, 'EMP002', 'Pech', 'Seavpeav', 'pechseavpeav@example.com', '016700896', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Kampong Thom, Cambodia', NULL, 2, 1, 2, 'Full-time', '2025-11-01', NULL, NULL, '250.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:28:58', '2025-11-08 12:28:58', '09:00:00', '17:00:00'),
(3, 'EMP003', 'Hoy', 'Veasna', 'hoyveasna@example.com', '010545353', NULL, 'Male', 'Cambodian', 'Single', 'Boeng Kok, Phnom Penh', 'Phnom Penh, Cambodia', NULL, 1, 3, 5, 'Full-time', '2025-09-03', NULL, NULL, '1500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:28:58', '2025-11-08 12:28:58', '09:00:00', '17:00:00'),
(4, 'EMP004', 'Choeun', 'Nak', 'choeunnak@example.com', '016416969', NULL, 'Female', 'Cambodian', 'Single', 'Boeng Kok, Phnom Penh', 'Phnom Penh, Cambodia', NULL, 1, 2, 4, 'Full-time', '2025-01-05', NULL, NULL, '800.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:28:58', '2025-11-08 12:28:58', '09:00:00', '17:00:00'),
(28, 'EMP005', 'Chrin', 'Chanthou', 'chrin.chanthou@example.com', '098313130', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 3, 5, 'Full-time', '2020-09-03', NULL, NULL, '1500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(29, 'EMP006', 'Chen', 'Manich', 'chen.manich@example.com', '0969195034', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 3, 6, 'Full-time', '2021-10-24', NULL, NULL, '600.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(30, 'EMP007', 'Chhorn', 'Sopheavatey', 'chhorn.sopheapvatey@example.com', '011203671', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 3, 6, 'Full-time', '2021-11-01', NULL, NULL, '600.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:53:40', '09:00:00', '17:00:00'),
(31, 'EMP008', 'Chum', 'Chanvirakboth', 'chum.chanvirakboth@example.com', '070304399', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 3, 7, 'Full-time', '2024-02-07', NULL, NULL, '500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(32, 'EMP009', 'Mon', 'Visal', 'mon.visal@example.com', '0963668900', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 3, 8, 'Full-time', '2024-02-05', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(33, 'EMP010', 'Pann', 'Thydaranen', 'pann.thydaran@example.com', '010753516', '0000-00-00', 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 3, 9, 'Full-time', '2025-09-10', '0000-00-00', '0000-00-00', '550.00', 'Morning', '', '', '', 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:54:30', '09:00:00', '17:00:00'),
(34, 'EMP011', 'Ly', 'Lous', 'ly.long@example.com', '0886220853', '0000-00-00', 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 10, 'Full-time', '2021-10-20', '0000-00-00', '0000-00-00', '2000.00', 'Morning', '', '', '', 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:54:49', '09:00:00', '17:00:00'),
(35, 'EMP012', 'Sok', 'Leakhena', 'sok.leakhena@example.com', '0979270074', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 11, 'Full-time', '2021-11-14', NULL, NULL, '800.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(36, 'EMP013', 'Pory', 'Pich', 'pory.pich@example.com', '0718231803', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 13, 'Full-time', '2023-01-16', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(37, 'EMP014', 'Phea', 'Bros', 'phea.bros@example.com', '010673472', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 14, 'Full-time', '2023-11-18', NULL, NULL, '350.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(38, 'EMP015', 'Hann', 'Heng', 'hann.heng@example.com', '081491561', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 11, 'Full-time', '2024-11-01', NULL, NULL, '800.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(39, 'EMP016', 'Dy', 'Sovath', 'dy.sovath@example.com', '0718292769', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 12, 'Full-time', '2022-02-07', NULL, NULL, '700.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(40, 'EMP017', 'Hoeun', 'Sokha', 'hoeun.sokha@example.com', '0312362795', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 15, 'Full-time', '2022-02-03', NULL, NULL, '750.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(41, 'EMP018', 'Penh', 'Py', 'penh.py@example.com', NULL, NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 13, 'Full-time', '2023-11-04', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(42, 'EMP019', 'Vong', 'Seyha', 'vong.seyha@example.com', '0939935333', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 16, 'Full-time', '2021-11-12', NULL, NULL, '900.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(43, 'EMP020', 'Siek', 'Vandy', 'siek.vandy@example.com', '088053279', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 12, 'Full-time', '2021-11-14', NULL, NULL, '700.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(44, 'EMP021', 'Sampam', 'Sombo', 'samphim.sombo@example.com', '070308880', '0000-00-00', 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 13, 'Full-time', '2023-11-05', '0000-00-00', '0000-00-00', '400.00', 'Morning', '', '', '', 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:55:43', '09:00:00', '17:00:00'),
(45, 'EMP022', 'Horm', 'Yet', 'horm.yet@example.com', '0881373149', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 13, 'Full-time', '2024-11-01', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(46, 'EMP023', 'Chok', 'Hoy', 'chok.hoy@example.com', '067366082', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 13, 'Full-time', '2024-12-15', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(47, 'EMP024', 'Tek', 'Sophea', 'tek.sophea@example.com', '0887594591', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 4, 13, 'Full-time', '2024-11-01', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(48, 'EMP025', 'Heang', 'Phearom', 'heang.phearom@example.com', '067326947', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 17, 'Full-time', '2025-09-09', NULL, NULL, '800.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(49, 'EMP026', 'Ou', 'Sopheak', 'ou.sopheap@example.com', '', '0000-00-00', 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 18, 'Full-time', '2023-11-13', '0000-00-00', '0000-00-00', '450.00', 'Morning', '', '', '', 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:56:30', '09:00:00', '17:00:00'),
(50, 'EMP027', 'Say', 'Vandy', 'say.vandy@example.com', '0882574870', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 20, 'Full-time', '2023-11-13', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-08 12:51:42', '2025-11-08 12:51:42', '09:00:00', '17:00:00'),
(51, 'EMP028', 'RY', 'Chanreaksmey', 'ry.chanreaksmey@example.com', '0885582956', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 18, 'Full-time', '2023-11-05', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(52, 'EMP029', 'SAL', 'Kanha', 'sal.kanha@example.com', '093381303', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 19, 'Full-time', '2023-09-15', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(53, 'EMP030', 'CHEN', 'Savry', 'chen.savry@example.com', '0719462465', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 20, 'Full-time', '2024-02-07', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(54, 'EMP031', 'PHOV', 'Sophal', 'phov.sophal@example.com', '066571139', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 21, 'Full-time', '2022-02-03', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(55, 'EMP032', 'NHORN', 'Sophea', 'nhorn.sophea@example.com', '0974180693', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 5, 21, 'Full-time', '2023-03-15', NULL, NULL, '500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(56, 'EMP033', 'SOM', 'SOPHEAP', 'som.sopheap@example.com', '012386042', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 1, 6, 22, 'Full-time', '2025-08-27', NULL, NULL, '1200.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(57, 'EMP034', 'HOM', 'Vichika', 'hom.vichika@example.com', '095268100', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 23, 'Full-time', '2024-10-29', NULL, NULL, '500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(58, 'EMP035', 'Loum', 'Sreymao', 'loum.sreymad@example.com', '0717401394', '0000-00-00', 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 23, 'Full-time', '2025-09-10', '0000-00-00', '0000-00-00', '480.00', 'Morning', '', '', '', 'Active', NULL, '2025-11-09 04:25:59', '2025-11-10 08:08:02', '09:00:00', '17:00:00'),
(59, 'EMP036', 'KHOR', 'Sreynoy', 'khor.sreynoy@example.com', '0717401394', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 23, 'Full-time', '2025-09-17', NULL, NULL, '480.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(60, 'EMP037', 'MON', 'Moeum', 'mon.moeum@example.com', '0975091021', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 24, 'Full-time', '2022-11-24', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(61, 'EMP038', 'MON', 'Som', 'mon.som@example.com', NULL, NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 24, 'Full-time', '0000-00-00', NULL, NULL, '400.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(62, 'EMP039', 'CHIK', 'Lai', 'chik.lai@example.com', '0976578611', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 25, 'Full-time', '2023-03-06', NULL, NULL, '500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(63, 'EMP040', 'LOR', 'Kimsath', 'lor.kimsath@example.com', '0889729803', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 26, 'Full-time', '2024-12-19', NULL, NULL, '600.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(64, 'EMP041', 'HUN', 'Phin', 'hun.phin@example.com', '0976578611', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 6, 27, 'Full-time', '2020-03-06', NULL, NULL, '700.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(65, 'EMP042', 'SORN', 'La', 'sorn.la@example.com', '0889729803', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 28, 'Full-time', '2020-05-06', NULL, NULL, '700.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(66, 'EMP043', 'BUN', 'Bross', 'bun.bross@example.com', '0883716440', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 28, 'Full-time', '2024-03-06', NULL, NULL, '650.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(67, 'EMP044', 'PHOAN', 'Channa', 'phoan.channa@example.com', '0892950495', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 29, 'Full-time', '2022-05-03', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(68, 'EMP045', 'CHAUY', 'Ven', 'chauy.ven@example.com', '0718037995', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 29, 'Full-time', '2022-05-11', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(69, 'EMP046', 'KROEUN', 'Sotheary', 'kroeun.sotheary@example.com', '0713392594', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 29, 'Full-time', '2023-01-01', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(70, 'EMP047', 'SOR', 'SiYean', 'sor.siyean@example.com', '0964951843', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 29, 'Full-time', '2023-10-20', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(71, 'EMP048', 'THON', 'Thai', 'thon.thai@example.com', '0964950964', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 29, 'Full-time', '2023-10-20', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(72, 'EMP049', 'MAO', 'Mavrin', 'mao.mavrin@example.com', '087294417', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 29, 'Full-time', '2024-10-26', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(73, 'EMP050', 'SOKHA', 'Khin', 'sokha.khin@example.com', '068803826', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 30, 'Full-time', '2024-10-09', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(74, 'EMP051', 'RUN', 'Daro', 'run.daro@example.com', '069545500', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 29, 'Full-time', '2023-10-26', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(75, 'EMP052', 'MEACH', 'Seangly', 'meach.seangly@example.com', '071427679', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 31, 'Full-time', '2023-05-12', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(76, 'EMP053', 'Yang', 'Nut', 'yang.nut@example.com', '0973002994', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 7, 31, 'Full-time', '2024-03-06', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:25:59', '2025-11-09 04:25:59', '09:00:00', '17:00:00'),
(104, 'EMP054', 'HAV', 'Hoeuy', 'hav.hoeuy@example.com', '0714295817', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 32, 'Full-time', '2024-08-15', NULL, NULL, '700.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:29:42', '2025-11-09 04:29:42', '09:00:00', '17:00:00'),
(114, 'EMP055', 'HOEUN', 'Tanghun', 'hoeun.tanghun@example.com', '0975381144', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 34, 'Full-time', '2024-09-20', NULL, NULL, '600.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:45:53', '2025-11-09 04:45:53', '09:00:00', '17:00:00'),
(115, 'EMP056', 'HENG', 'Sothea', 'heng.sothea@example.com', '0978164266', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 34, 'Full-time', '2024-01-11', NULL, NULL, '600.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:45:53', '2025-11-09 04:45:53', '09:00:00', '17:00:00'),
(116, 'EMP057', 'CHUN', 'Chan', 'chun.chan@example.com', '0714424104', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 35, 'Full-time', '2024-09-21', NULL, NULL, '550.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:45:53', '2025-11-09 04:45:53', '09:00:00', '17:00:00'),
(117, 'EMP058', 'KHOAN', 'Sokhom', 'khoan.sokhom@example.com', '0717476304', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 35, 'Full-time', '2025-06-23', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:45:53', '2025-11-09 04:45:53', '09:00:00', '17:00:00'),
(118, 'EMP059', 'SOK', 'Srey Oun', 'sok.sreyoun@example.com', '0716584949', NULL, 'Female', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 35, 'Full-time', '2024-01-12', NULL, NULL, '450.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:45:53', '2025-11-09 04:45:53', '09:00:00', '17:00:00'),
(120, 'EMP061', 'KHENG', 'Thy', 'kheng.thy@example.com', '0715370281', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 36, 'Full-time', '2023-03-01', NULL, NULL, '500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:45:53', '2025-11-09 04:45:53', '09:00:00', '17:00:00'),
(121, 'EMP062', 'NEN', 'Bunnarith', 'nen.bunnarith@example.com', '067987871', NULL, 'Male', 'Cambodian', 'Single', 'Koh Rong Sanloem, Preah Sihanouk', 'Cambodia', NULL, 2, 8, 36, 'Full-time', '2021-02-21', NULL, NULL, '500.00', 'Morning', NULL, NULL, NULL, 'Active', NULL, '2025-11-09 04:45:53', '2025-11-09 04:45:53', '09:00:00', '17:00:00'),
(122, 'EMP063', 'Owner', 'Owner', 'owner123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 1, 9, 37, 'Full-time', '2025-11-09', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-09 08:59:56', '2025-11-09 08:59:56', '09:00:00', '17:00:00'),
(123, 'EMP064', 'Sun', 'Minea', 'mineasun123@gmail.com', '0884035637', '0000-00-00', 'Male', 'Cambodian', '', '', '', NULL, 2, 8, 33, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 07:47:43', '2025-11-10 07:47:43', '09:00:00', '17:00:00'),
(124, 'EMP065', 'Thouy', 'Saly', 'salythouy123@gmail.com', '0972921962', '0000-00-00', 'Male', 'Cambodian', '', '', '', NULL, 2, 7, 29, 'Part-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 07:50:09', '2025-11-10 07:50:09', '09:00:00', '17:00:00'),
(125, 'EMP066', 'Chre', 'Kosal', 'kosalchre123@gmail.com', '090950722', '0000-00-00', '', 'Cambodian', '', '', '', NULL, 2, 8, 33, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 07:54:21', '2025-11-10 07:54:21', '09:00:00', '17:00:00'),
(126, 'EMP067', 'Nhorng', 'Phaon', 'sophaonnhormh123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 8, 33, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 07:56:26', '2025-11-10 07:57:26', '09:00:00', '17:00:00'),
(127, 'EMP068', 'Or', 'Panha', 'panhaor123@gmail.com', '087925714', '0000-00-00', '', '', '', '', '', NULL, 2, 5, 17, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 07:59:54', '2025-11-10 07:59:54', '09:00:00', '17:00:00'),
(128, 'EMP069', 'Sek', 'Sanh', 'seksanh123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 6, 22, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 08:01:27', '2025-11-10 08:01:27', '09:00:00', '17:00:00'),
(129, 'EMP070', 'Sour', 'Satharoth', 'satharathsour123@gmail.com', '015686462', '0000-00-00', '', 'Cambodian', '', '', '', NULL, 2, 2, 38, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 08:04:11', '2025-11-10 08:05:05', '09:00:00', '17:00:00'),
(130, 'EMP071', 'Pirom', 'Pirom', 'pirom123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 6, 25, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 08:10:44', '2025-11-10 08:10:44', '09:00:00', '17:00:00'),
(131, 'EMP072', 'Khom', 'Dara', 'darakhom123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 5, 19, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 08:12:19', '2025-11-10 08:12:19', '09:00:00', '17:00:00'),
(132, 'EMP073', 'Oeng', 'Vanndy', 'vanndyoeng123@gmail.com', '012412686', '0000-00-00', '', '', '', '', '', NULL, 2, 8, 32, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 08:14:37', '2025-11-10 08:14:37', '09:00:00', '17:00:00'),
(133, 'EMP074', 'Srey', 'Toch', 'sreytoch123@gmail.com', '0975663440', '0000-00-00', '', '', '', '', '', NULL, 2, 7, 29, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 09:02:51', '2025-11-10 09:02:51', '09:00:00', '17:00:00'),
(134, 'EMP075', 'Soum', 'Kuch', 'soemkuch123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 8, 33, 'Full-time', '2025-11-10', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-10 09:04:26', '2025-11-10 09:04:26', '09:00:00', '17:00:00'),
(135, 'EMP076', 'Chin', 'Ry', 'chinry123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 8, 39, 'Part-time', '2025-11-11', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-11 07:42:24', '2025-11-11 07:42:24', '09:00:00', '17:00:00'),
(136, 'EMP077', 'Thun', 'BunThoeurn', 'thunbunthoeurn123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 8, 39, 'Full-time', '2025-11-11', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-11 07:46:04', '2025-11-11 07:46:04', '09:00:00', '17:00:00'),
(137, 'EMP078', 'Sok', 'SengUn', 'sengunsok123@gmail.com', '', '0000-00-00', '', '', '', '', '', NULL, 2, 8, 39, 'Full-time', '2025-11-12', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-12 11:03:56', '2025-11-12 11:03:56', '09:00:00', '17:00:00'),
(138, 'EMP079', 'Pov', 'Veha', 'vehapov123@gmail.com', '012345678', '2025-11-01', '', '', '', '', '', NULL, 2, 6, 25, 'Full-time', '2025-11-21', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-20 09:07:13', '2025-11-20 09:07:13', '09:00:00', '17:00:00'),
(139, 'EMP080', 'Lean', 'Ponleu', 'leanponleu@gmail.com', '093379105', '0000-00-00', 'Male', '', '', '', '', NULL, 2, 5, 40, 'Full-time', '2025-11-22', '0000-00-00', '0000-00-00', NULL, 'Morning', '', '', '', 'Active', NULL, '2025-11-21 06:23:24', '2025-11-21 06:25:18', '09:00:00', '17:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `employee_documents`
--

CREATE TABLE `employee_documents` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `document_type` enum('Resume','ID Card','Passport','Certificate','Contract','Other') NOT NULL,
  `document_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_movements`
--

CREATE TABLE `employee_movements` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `movement_type` enum('Promotion','Transfer','Salary Change','Position Change','Department Change','Branch Transfer') NOT NULL,
  `from_branch_id` int(11) DEFAULT NULL,
  `to_branch_id` int(11) DEFAULT NULL,
  `from_department_id` int(11) DEFAULT NULL,
  `to_department_id` int(11) DEFAULT NULL,
  `from_position_id` int(11) DEFAULT NULL,
  `to_position_id` int(11) DEFAULT NULL,
  `from_salary` decimal(15,2) DEFAULT NULL,
  `from_employment_type` enum('Full-time','Part-time','Contract','Intern') DEFAULT NULL,
  `to_salary` decimal(15,2) DEFAULT NULL,
  `to_employment_type` enum('Full-time','Part-time','Contract','Intern') DEFAULT NULL,
  `effective_date` date NOT NULL,
  `reason` text DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_requests`
--

CREATE TABLE `leave_requests` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `leave_type_id` int(11) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `total_days` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Cancelled') DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `leave_types`
--

CREATE TABLE `leave_types` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `max_days_per_year` int(11) DEFAULT NULL,
  `is_paid` tinyint(1) DEFAULT 1,
  `requires_approval` tinyint(1) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('info','success','warning','error') DEFAULT 'info',
  `is_read` tinyint(1) DEFAULT 0,
  `link` varchar(500) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `positions`
--

CREATE TABLE `positions` (
  `id` int(11) NOT NULL,
  `department_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `level` enum('Entry','Junior','Mid','Senior','Lead','Manager','Director','Executive') DEFAULT 'Entry',
  `min_salary` decimal(15,2) DEFAULT NULL,
  `max_salary` decimal(15,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `positions`
--

INSERT INTO `positions` (`id`, `department_id`, `name`, `code`, `description`, `level`, `min_salary`, `max_salary`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 'Head of HR and Admin', 'HR-HEAD', NULL, 'Manager', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(2, 1, 'IT Intern', 'IT-INTERN', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(3, 2, 'Accounting Manager', 'ACC-MGR', NULL, 'Manager', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(4, 2, 'General Accountant', 'GEN-ACC', NULL, 'Mid', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(5, 3, 'Sales and Marketing Manager', 'SAL-MKT-MGR', NULL, 'Manager', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(6, 3, 'Reservation Officer', 'RSV-OFF', NULL, 'Junior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(7, 3, 'Graphic Designer', 'GRAPH-DES', NULL, 'Junior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(8, 3, 'Cameraman', 'CAM-MAN', NULL, 'Junior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(9, 3, 'Digital Content Creator', 'DCC', NULL, 'Junior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(10, 4, 'Executive Chef', 'EXEC-CHEF', NULL, 'Director', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(11, 4, 'Chef De Partie', 'CDP', NULL, 'Mid', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(12, 4, 'Demi Chef De Partie', 'DCDP', NULL, 'Junior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(13, 4, 'Commis II', 'COMMIS2', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(14, 4, 'Steward', 'STWRD', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(15, 4, 'Steward Supervisor', 'STWRD-SPV', NULL, 'Senior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(16, 4, 'Bakery Chef', 'BAKERY', NULL, 'Mid', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(17, 5, 'Restaurant Supervisor', 'REST-SPV', NULL, 'Senior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(18, 5, 'Cashier', 'CASH', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(19, 5, 'Waiter', 'WAITER', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(20, 5, 'Waitress', 'WAITRESS', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(21, 5, 'Bartender', 'BART', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(22, 6, 'Front Office Manager', 'FOM', NULL, 'Manager', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(23, 6, 'Receptionist', 'RECP', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(24, 6, 'Bellboy', 'BELL', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(25, 6, 'Boat Driver', 'BOAT-DRV', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(26, 6, 'Wooden Boat Captain', 'CAP-WOOD', NULL, 'Senior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(27, 6, 'Senior Boat Captain', 'CAP-SEN', NULL, 'Lead', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(28, 7, 'Housekeeping Supervisor', 'HK-SPV', NULL, 'Senior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(29, 7, 'Room Attendant', 'ROOM-ATT', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(30, 7, 'Laundry Attendant', 'LAUN-ATT', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(31, 7, 'Public Area Attendant', 'PA-ATT', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(32, 8, 'Engineering Supervisor', 'ENG-SPV', NULL, 'Senior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(33, 8, 'Electrician', 'ELEC', NULL, 'Mid', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(34, 8, 'Gardener Supervisor', 'GARD-SPV', NULL, 'Senior', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(35, 8, 'Security Guard', 'SEC-GUARD', NULL, 'Entry', NULL, NULL, 1, '2025-11-08 12:15:37', '2025-11-08 12:15:37'),
(36, 5, 'Pool Attendant', 'POA', NULL, 'Junior', NULL, NULL, 1, '2025-11-09 04:44:19', '2025-11-09 04:44:19'),
(37, 9, 'Owner', 'Owner', 'Owner', 'Executive', NULL, NULL, 1, '2025-11-09 08:59:32', '2025-11-09 08:59:32'),
(38, 2, 'Puchasing', 'PUS', '', 'Mid', NULL, NULL, 1, '2025-11-10 08:04:39', '2025-11-10 08:04:39'),
(39, 8, 'Gardener', 'GDN', '', 'Entry', NULL, NULL, 1, '2025-11-11 07:41:50', '2025-11-11 07:41:50'),
(40, 5, 'Assistant to Manager', 'AM', '', 'Mid', NULL, NULL, 1, '2025-11-21 06:24:28', '2025-11-21 06:24:28');

-- --------------------------------------------------------

--
-- Table structure for table `resignations`
--

CREATE TABLE `resignations` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `resignation_date` date NOT NULL,
  `last_working_day` date NOT NULL,
  `resignation_type` enum('Voluntary','Termination','Retirement','Contract End','Mutual Agreement') NOT NULL,
  `reason` text DEFAULT NULL,
  `notice_period_days` int(11) DEFAULT NULL,
  `status` enum('Pending','Approved','Completed','Cancelled') DEFAULT 'Pending',
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `exit_interview_completed` tinyint(1) DEFAULT 0,
  `exit_interview_notes` text DEFAULT NULL,
  `assets_returned` tinyint(1) DEFAULT 0,
  `final_settlement_amount` decimal(15,2) DEFAULT NULL,
  `clearance_completed` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roster`
--

CREATE TABLE `roster` (
  `id` int(11) NOT NULL,
  `employee_id` int(11) NOT NULL,
  `date` date NOT NULL,
  `shift_start` time DEFAULT '09:00:00',
  `shift_end` time DEFAULT '17:00:00',
  `shift_type` enum('Present','Absent','Late','Half Day','On Leave','Holiday','Annual Leave','Sick Leave','Off','Morning','Evening','Night','Flexible','Split') DEFAULT 'Present',
  `location` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_categories`
--

CREATE TABLE `stock_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_items`
--

CREATE TABLE `stock_items` (
  `id` int(11) NOT NULL,
  `item_code` varchar(50) NOT NULL,
  `name` varchar(255) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `unit_of_measure` varchar(50) DEFAULT NULL,
  `quantity` int(11) DEFAULT 0,
  `min_stock_level` int(11) DEFAULT 0,
  `max_stock_level` int(11) DEFAULT NULL,
  `unit_price` decimal(15,2) DEFAULT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `barcode` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_transactions`
--

CREATE TABLE `stock_transactions` (
  `id` int(11) NOT NULL,
  `stock_item_id` int(11) NOT NULL,
  `transaction_type` enum('Purchase','Issue','Return','Adjustment','Transfer') NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(15,2) DEFAULT NULL,
  `total_amount` decimal(15,2) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `employee_id` int(11) DEFAULT NULL,
  `vendor_id` int(11) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_type` enum('string','number','boolean','json') DEFAULT 'string',
  `description` text DEFAULT NULL,
  `is_public` tinyint(1) DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('root','admin','manager','user') DEFAULT 'user',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'root', '$2y$10$ZeFpUhn4GQyQdeX3QhLV5e1onfBQxSuagBaAwtJW/HEZuxC6PerFa', 'root', 1, '2025-11-24 08:01:48', '2025-11-06 05:17:44', '2025-11-24 08:01:48'),
(2, 'admin', '$2y$10$vtWz3zmQP4wTq77oVgdX1O8BvWamfk2DnliGehqZrO2HsmVcCyQC.', 'admin', 1, '2025-11-25 02:34:45', '2025-11-06 05:17:44', '2025-11-25 02:34:45'),
(3, 'manager', '$2y$10$3V6B2LxdkwDKnc9VoDNNmOuiY2N42RUQzFelAZTVXc.QV2lyZtQpu', 'manager', 0, NULL, '2025-11-06 05:17:44', '2025-11-07 07:51:15'),
(4, 'user', '$2y$10$snegv/KxBj1hG/pnMDAH3.2ExgvpZsgVgxviH8bx5n0AG6VnFFHAC', 'user', 0, '2025-11-11 06:52:48', '2025-11-06 05:17:44', '2025-11-12 07:17:25'),
(5, 'hr_manager', '$2y$10$tvQtaKJTQUoVTObMqJRzp.B0I1OgpFHw2l7luaxoWSw3ubDTuj8GK', 'manager', 0, NULL, '2025-11-06 05:17:44', '2025-11-07 06:45:52'),
(6, 'it_admin', '$2y$10$aA/f9bu.z53tlsnv6bq/BezLxRLR/w7e8wZnxruvDhn7oDnrfnyPu', 'admin', 0, NULL, '2025-11-06 05:17:44', '2025-11-07 06:45:39'),
(7, 'finance_user', '$2y$10$0Ce09n347GXnKE80TVmoruddbCCyx/uLOW0.OG4mNOKtjuHjUgpN2', 'user', 0, NULL, '2025-11-06 05:17:44', '2025-11-07 06:45:26'),
(8, 'operations', '$2y$10$PWqHWuIkqlazws0A8lZLLuq4w.d9a7s2MCA6WUf1PU.4ejqUSX002', 'user', 0, NULL, '2025-11-06 05:17:45', '2025-11-07 07:51:00');

-- --------------------------------------------------------

--
-- Table structure for table `user_sessions`
--

CREATE TABLE `user_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `session_token` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `expires_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vendors`
--

CREATE TABLE `vendors` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `contact_person` varchar(200) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `payment_terms` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `asset_code` (`asset_code`),
  ADD KEY `idx_asset_code` (`asset_code`),
  ADD KEY `idx_name_en` (`name_en`),
  ADD KEY `idx_serial_number` (`serial_number`),
  ADD KEY `idx_category_id` (`category_id`),
  ADD KEY `idx_branch_id` (`branch_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_condition_status` (`condition_status`);

--
-- Indexes for table `asset_assignments`
--
ALTER TABLE `asset_assignments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `assigned_by` (`assigned_by`),
  ADD KEY `returned_to` (`returned_to`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_asset_id` (`asset_id`),
  ADD KEY `idx_variant_id` (`variant_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_assignment_date` (`assignment_date`),
  ADD KEY `idx_expected_return_date` (`expected_return_date`);

--
-- Indexes for table `asset_categories`
--
ALTER TABLE `asset_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_code` (`code`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Indexes for table `asset_maintenance`
--
ALTER TABLE `asset_maintenance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `performed_by` (`performed_by`),
  ADD KEY `idx_asset_id` (`asset_id`),
  ADD KEY `idx_variant_id` (`variant_id`),
  ADD KEY `idx_maintenance_type` (`maintenance_type`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_maintenance_start` (`maintenance_start`);

--
-- Indexes for table `asset_transactions`
--
ALTER TABLE `asset_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `from_branch_id` (`from_branch_id`),
  ADD KEY `to_branch_id` (`to_branch_id`),
  ADD KEY `performed_by` (`performed_by`),
  ADD KEY `idx_asset_id` (`asset_id`),
  ADD KEY `idx_variant_id` (`variant_id`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_transaction_type` (`transaction_type`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_date` (`employee_id`,`date`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `branches`
--
ALTER TABLE `branches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_code` (`code`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `parent_department_id` (`parent_department_id`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_code` (`code`),
  ADD KEY `manager_id` (`manager_id`);

--
-- Indexes for table `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `employee_code` (`employee_code`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `branch_id` (`branch_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `idx_employee_code` (`employee_code`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_department_id` (`department_id`),
  ADD KEY `idx_position_id` (`position_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_hire_date` (`hire_date`),
  ADD KEY `idx_shift_type` (`shift_type`);

--
-- Indexes for table `employee_documents`
--
ALTER TABLE `employee_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `uploaded_by` (`uploaded_by`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_document_type` (`document_type`);

--
-- Indexes for table `employee_movements`
--
ALTER TABLE `employee_movements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `from_branch_id` (`from_branch_id`),
  ADD KEY `to_branch_id` (`to_branch_id`),
  ADD KEY `from_department_id` (`from_department_id`),
  ADD KEY `to_department_id` (`to_department_id`),
  ADD KEY `from_position_id` (`from_position_id`),
  ADD KEY `to_position_id` (`to_position_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_movement_type` (`movement_type`),
  ADD KEY `idx_effective_date` (`effective_date`);

--
-- Indexes for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `leave_type_id` (`leave_type_id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_start_date` (`start_date`);

--
-- Indexes for table `leave_types`
--
ALTER TABLE `leave_types`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_code` (`code`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_department_id` (`department_id`),
  ADD KEY `idx_name` (`name`);

--
-- Indexes for table `resignations`
--
ALTER TABLE `resignations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `approved_by` (`approved_by`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_resignation_date` (`resignation_date`);

--
-- Indexes for table `roster`
--
ALTER TABLE `roster`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_employee_date` (`employee_id`,`date`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_employee_id` (`employee_id`),
  ADD KEY `idx_date` (`date`),
  ADD KEY `idx_shift_type` (`shift_type`);

--
-- Indexes for table `stock_categories`
--
ALTER TABLE `stock_categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_name` (`name`);

--
-- Indexes for table `stock_items`
--
ALTER TABLE `stock_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `item_code` (`item_code`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `idx_item_code` (`item_code`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_category_id` (`category_id`),
  ADD KEY `idx_quantity` (`quantity`);

--
-- Indexes for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employee_id` (`employee_id`),
  ADD KEY `vendor_id` (`vendor_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_stock_item_id` (`stock_item_id`),
  ADD KEY `idx_transaction_type` (`transaction_type`),
  ADD KEY `idx_transaction_date` (`transaction_date`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `idx_setting_key` (`setting_key`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_is_active` (`is_active`);

--
-- Indexes for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `session_token` (`session_token`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_session_token` (`session_token`),
  ADD KEY `idx_expires_at` (`expires_at`);

--
-- Indexes for table `vendors`
--
ALTER TABLE `vendors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `code` (`code`),
  ADD KEY `idx_name` (`name`),
  ADD KEY `idx_code` (`code`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `asset_assignments`
--
ALTER TABLE `asset_assignments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `asset_categories`
--
ALTER TABLE `asset_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `asset_maintenance`
--
ALTER TABLE `asset_maintenance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `asset_transactions`
--
ALTER TABLE `asset_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=86;

--
-- AUTO_INCREMENT for table `asset_variants`
--
ALTER TABLE `asset_variants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `branches`
--
ALTER TABLE `branches`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=140;

--
-- AUTO_INCREMENT for table `employee_documents`
--
ALTER TABLE `employee_documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_movements`
--
ALTER TABLE `employee_movements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_requests`
--
ALTER TABLE `leave_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `leave_types`
--
ALTER TABLE `leave_types`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `positions`
--
ALTER TABLE `positions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT for table `resignations`
--
ALTER TABLE `resignations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roster`
--
ALTER TABLE `roster`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_categories`
--
ALTER TABLE `stock_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_items`
--
ALTER TABLE `stock_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `user_sessions`
--
ALTER TABLE `user_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `vendors`
--
ALTER TABLE `vendors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assets`
--
ALTER TABLE `assets`
  ADD CONSTRAINT `assets_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `asset_categories` (`id`),
  ADD CONSTRAINT `assets_ibfk_2` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`);

--
-- Constraints for table `asset_assignments`
--
ALTER TABLE `asset_assignments`
  ADD CONSTRAINT `asset_assignments_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `asset_assignments_ibfk_2` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `asset_assignments_ibfk_3` FOREIGN KEY (`variant_id`) REFERENCES `asset_variants` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `asset_assignments_ibfk_4` FOREIGN KEY (`assigned_by`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `asset_assignments_ibfk_5` FOREIGN KEY (`returned_to`) REFERENCES `employees` (`id`);

--
-- Constraints for table `asset_maintenance`
--
ALTER TABLE `asset_maintenance`
  ADD CONSTRAINT `asset_maintenance_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `asset_maintenance_ibfk_2` FOREIGN KEY (`variant_id`) REFERENCES `asset_variants` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `asset_maintenance_ibfk_3` FOREIGN KEY (`performed_by`) REFERENCES `employees` (`id`);

--
-- Constraints for table `asset_transactions`
--
ALTER TABLE `asset_transactions`
  ADD CONSTRAINT `asset_transactions_ibfk_1` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `asset_transactions_ibfk_2` FOREIGN KEY (`variant_id`) REFERENCES `asset_variants` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `asset_transactions_ibfk_3` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`),
  ADD CONSTRAINT `asset_transactions_ibfk_4` FOREIGN KEY (`from_branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `asset_transactions_ibfk_5` FOREIGN KEY (`to_branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `asset_transactions_ibfk_6` FOREIGN KEY (`performed_by`) REFERENCES `employees` (`id`);

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `departments`
--
ALTER TABLE `departments`
  ADD CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`parent_department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `departments_ibfk_2` FOREIGN KEY (`manager_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`branch_id`) REFERENCES `branches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `employees_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `employees_ibfk_3` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`),
  ADD CONSTRAINT `employees_ibfk_4` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employee_documents`
--
ALTER TABLE `employee_documents`
  ADD CONSTRAINT `employee_documents_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_documents_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `employee_movements`
--
ALTER TABLE `employee_movements`
  ADD CONSTRAINT `employee_movements_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employee_movements_ibfk_2` FOREIGN KEY (`from_branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `employee_movements_ibfk_3` FOREIGN KEY (`to_branch_id`) REFERENCES `branches` (`id`),
  ADD CONSTRAINT `employee_movements_ibfk_4` FOREIGN KEY (`from_department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `employee_movements_ibfk_5` FOREIGN KEY (`to_department_id`) REFERENCES `departments` (`id`),
  ADD CONSTRAINT `employee_movements_ibfk_6` FOREIGN KEY (`from_position_id`) REFERENCES `positions` (`id`),
  ADD CONSTRAINT `employee_movements_ibfk_7` FOREIGN KEY (`to_position_id`) REFERENCES `positions` (`id`),
  ADD CONSTRAINT `employee_movements_ibfk_8` FOREIGN KEY (`approved_by`) REFERENCES `employees` (`id`);

--
-- Constraints for table `leave_requests`
--
ALTER TABLE `leave_requests`
  ADD CONSTRAINT `leave_requests_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `leave_requests_ibfk_2` FOREIGN KEY (`leave_type_id`) REFERENCES `leave_types` (`id`),
  ADD CONSTRAINT `leave_requests_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `employees` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `positions`
--
ALTER TABLE `positions`
  ADD CONSTRAINT `positions_ibfk_1` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `resignations`
--
ALTER TABLE `resignations`
  ADD CONSTRAINT `resignations_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `resignations_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `employees` (`id`);

--
-- Constraints for table `roster`
--
ALTER TABLE `roster`
  ADD CONSTRAINT `roster_ibfk_1` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `roster_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `employees` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_items`
--
ALTER TABLE `stock_items`
  ADD CONSTRAINT `stock_items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `stock_categories` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_items_ibfk_2` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `stock_transactions`
--
ALTER TABLE `stock_transactions`
  ADD CONSTRAINT `stock_transactions_ibfk_1` FOREIGN KEY (`stock_item_id`) REFERENCES `stock_items` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `stock_transactions_ibfk_2` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_transactions_ibfk_3` FOREIGN KEY (`vendor_id`) REFERENCES `vendors` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `stock_transactions_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_sessions`
--
ALTER TABLE `user_sessions`
  ADD CONSTRAINT `user_sessions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
