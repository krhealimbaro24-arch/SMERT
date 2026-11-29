-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 15, 2026 at 07:56 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `smert`
--

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `table_name` varchar(100) DEFAULT NULL,
  `record_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `table_name`, `record_id`, `description`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 1, 'view_reports', 'audit_logs', NULL, 'Opened the admin incident and activity reports page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:33:21'),
(2, 1, 'view_audit_logs', 'audit_logs', NULL, 'Opened the real-time system audit log page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:40:28'),
(3, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:02'),
(4, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:02'),
(5, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:02'),
(6, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:02'),
(7, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:04'),
(8, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:06'),
(9, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:08'),
(10, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:10'),
(11, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:12'),
(12, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:14'),
(13, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:16'),
(14, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:18'),
(15, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:20'),
(16, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:22'),
(17, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:28'),
(18, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:28'),
(19, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:30'),
(20, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:32'),
(21, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:34'),
(22, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:36'),
(23, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:38'),
(24, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:41'),
(25, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:43'),
(26, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:43'),
(27, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:46'),
(28, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:47'),
(29, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:51'),
(30, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:49:51'),
(31, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:19'),
(32, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:19'),
(33, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:19'),
(34, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:21'),
(35, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:23'),
(36, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:25'),
(37, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:27'),
(38, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:29'),
(39, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:31'),
(40, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:33'),
(41, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:35'),
(42, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:38'),
(43, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:39'),
(44, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:42'),
(45, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:43'),
(46, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:45'),
(47, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:49'),
(48, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:49'),
(49, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:52'),
(50, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:53'),
(51, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:55'),
(52, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:58'),
(53, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:50:59'),
(54, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:02'),
(55, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:03'),
(56, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:05'),
(57, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:08'),
(58, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:09'),
(59, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:12'),
(60, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:13'),
(61, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:16'),
(62, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:17'),
(63, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:20'),
(64, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:21'),
(65, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:23'),
(66, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:25'),
(67, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:28'),
(68, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:29'),
(69, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:32'),
(70, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:33'),
(71, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:36'),
(72, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:51:41'),
(73, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:52:41'),
(74, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:53:41'),
(75, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:54:41'),
(76, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:01'),
(77, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:01'),
(78, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:04'),
(79, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:04'),
(80, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:04'),
(81, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:06'),
(82, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:08'),
(83, 1, 'view_audit_logs', 'audit_logs', NULL, 'Administrator opened the system audit logs page.', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 06:55:10');

-- --------------------------------------------------------

--
-- Table structure for table `authorized_personnel`
--

CREATE TABLE `authorized_personnel` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `designation` varchar(150) NOT NULL DEFAULT 'Authorized Personnel',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `full_name` varchar(200) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `authorized_personnel`
--

INSERT INTO `authorized_personnel` (`id`, `user_id`, `designation`, `is_active`, `created_by`, `created_at`, `updated_at`, `full_name`) VALUES
(1, NULL, 'Authorized Personnel', 1, 2, '2026-11-15 05:51:29', '2026-11-15 05:51:29', 'Juan');

-- --------------------------------------------------------

--
-- Table structure for table `deployments`
--

CREATE TABLE `deployments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `incident_id` bigint(20) UNSIGNED NOT NULL,
  `responder_id` int(10) UNSIGNED NOT NULL,
  `assigned_by` int(10) UNSIGNED DEFAULT NULL,
  `status` enum('assigned','accepted','en_route','on_scene','completed','cancelled') NOT NULL DEFAULT 'assigned',
  `notes` text DEFAULT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  `accepted_at` datetime DEFAULT NULL,
  `arrived_at` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Triggers `deployments`
--
DELIMITER $$
CREATE TRIGGER `trg_deployments_notify_after_insert` AFTER INSERT ON `deployments` FOR EACH ROW BEGIN
    INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
    SELECT u.id,
           'Responder Assigned',
           CONCAT('You have been assigned to Incident #', NEW.incident_id, '.'),
           'assignment',
           NEW.incident_id,
           0,
           NOW()
    FROM users u
    WHERE u.id = NEW.responder_id
      AND u.status = 'active'
      AND NOT EXISTS (
          SELECT 1 FROM notifications n
          WHERE n.user_id = u.id
            AND n.incident_id = NEW.incident_id
            AND n.type = 'assignment'
            AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
      );

    INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
    SELECT u.id,
           'Responder Deployment Updated',
           CONCAT('Responder ', COALESCE(r.full_name, r.username, 'Unknown'),
                  ' was assigned to Incident #', NEW.incident_id, '.'),
           'responder',
           NEW.incident_id,
           0,
           NOW()
    FROM users u
    LEFT JOIN users r ON r.id = NEW.responder_id
    WHERE u.role = 'admin'
      AND u.status = 'active'
      AND NOT EXISTS (
          SELECT 1 FROM notifications n
          WHERE n.user_id = u.id
            AND n.incident_id = NEW.incident_id
            AND n.type = 'responder'
            AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
      );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_deployments_notify_after_update` AFTER UPDATE ON `deployments` FOR EACH ROW BEGIN
    IF NOT (NEW.status <=> OLD.status) THEN
        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Responder Status Updated',
               CONCAT('Responder ', COALESCE(r.full_name, r.username, 'Unknown'),
                      ' changed Incident #', NEW.incident_id,
                      ' deployment status from ', OLD.status, ' to ', NEW.status, '.'),
               'responder',
               NEW.incident_id,
               0,
               NOW()
        FROM users u
        LEFT JOIN users r ON r.id = NEW.responder_id
        WHERE (u.role = 'admin' OR u.id = NEW.responder_id)
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.incident_id
                AND n.type = 'responder'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `facebook_mention_queue`
--

CREATE TABLE `facebook_mention_queue` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `facebook_object_id` varchar(255) NOT NULL,
  `webhook_field` varchar(50) NOT NULL DEFAULT 'mention',
  `payload` longtext NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `processed_at` datetime DEFAULT NULL,
  `processed_incident_id` bigint(20) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `facebook_posts`
--

CREATE TABLE `facebook_posts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `facebook_post_id` varchar(255) NOT NULL,
  `page_id` varchar(255) DEFAULT NULL,
  `page_name` varchar(255) DEFAULT NULL,
  `author_id` varchar(255) DEFAULT NULL,
  `author_name` varchar(255) DEFAULT NULL,
  `message` longtext DEFAULT NULL,
  `permalink_url` varchar(1000) DEFAULT NULL,
  `created_time` datetime DEFAULT NULL,
  `raw_payload` longtext DEFAULT NULL,
  `detected` tinyint(1) NOT NULL DEFAULT 0,
  `confidence` decimal(5,4) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `priority` enum('low','medium','high','critical') DEFAULT NULL,
  `matched_keywords` text DEFAULT NULL,
  `incident_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sync_status` enum('new','processed','ignored','error') NOT NULL DEFAULT 'new',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `incidents`
--

CREATE TABLE `incidents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `emergency_keyword` text DEFAULT NULL,
  `location` varchar(500) DEFAULT NULL,
  `emergency_keywords` text DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `priority` enum('low','medium','high','critical') NOT NULL DEFAULT 'medium',
  `status` enum('new','reported','pending','assigned','responding','on_scene','in_progress','resolved','completed','closed','cancelled') NOT NULL DEFAULT 'pending',
  `source` enum('manual','facebook','phone','radio','web','other') NOT NULL DEFAULT 'manual',
  `source_account_name` varchar(255) DEFAULT NULL,
  `source_account_type` enum('person','page','unknown') NOT NULL DEFAULT 'unknown',
  `source_profile_picture_url` text DEFAULT NULL,
  `source_profile_picture_status` enum('present','missing','unknown') NOT NULL DEFAULT 'unknown',
  `source_reference` varchar(255) DEFAULT NULL,
  `reported_by` int(10) UNSIGNED DEFAULT NULL,
  `assigned_to` int(10) UNSIGNED DEFAULT NULL,
  `assigned_group_id` int(10) UNSIGNED DEFAULT NULL,
  `authorized_person` varchar(150) DEFAULT NULL,
  `responder_id` int(10) UNSIGNED DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `facebook_post_id` varchar(100) DEFAULT NULL,
  `facebook_post_url` text DEFAULT NULL,
  `facebook_account_type` enum('unverified','likely_genuine','suspected_fake') NOT NULL DEFAULT 'unverified'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incidents`
--

INSERT INTO `incidents` (`id`, `title`, `description`, `emergency_keyword`, `location`, `emergency_keywords`, `latitude`, `longitude`, `category`, `priority`, `status`, `source`, `source_account_name`, `source_account_type`, `source_profile_picture_url`, `source_profile_picture_status`, `source_reference`, `reported_by`, `assigned_to`, `assigned_group_id`, `authorized_person`, `responder_id`, `assigned_at`, `resolved_at`, `created_at`, `updated_at`, `facebook_post_id`, `facebook_post_url`, `facebook_account_type`) VALUES
(4, 'may kidnap sa magosilom', 'may kidnap sa magosilom', '#kidnap', 'Magosilom (Poblacion)', NULL, NULL, NULL, 'Crime', 'medium', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 4, NULL, NULL, 4, '2026-09-28 15:39:32', NULL, '2026-09-26 01:57:36', '2026-10-08 09:03:35', '1298989779970020_122097783981492387', 'https://www.facebook.com/122093629047492387/posts/122097783981492387', 'unverified'),
(5, 'fire in magosilom', 'fire in magosilom', '#fire', 'Magosilom (Poblacion)', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-09-28 15:39:32', NULL, '2026-09-26 00:19:10', '2026-10-08 09:03:35', '1298989779970020_122097732669492387', 'https://www.facebook.com/122093629047492387/posts/122097732669492387', 'unverified'),
(6, 'flooding in linintian', 'flooding in linintian', '#flooding', 'Lininti-an (Poblacion)', NULL, NULL, NULL, 'Flood', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, NULL, NULL, 3, '2026-09-28 15:39:32', NULL, '2026-09-26 00:14:21', '2026-10-08 09:03:35', '1298989779970020_122097731409492387', 'https://www.facebook.com/122093629047492387/posts/122097731409492387', 'unverified'),
(7, 'kidnap sa linintian', 'kidnap sa linintian', '#kidnap', 'Lininti-an (Poblacion)', NULL, NULL, NULL, 'Crime', 'medium', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 4, NULL, NULL, 4, '2026-09-28 16:56:02', NULL, '2026-09-28 02:55:56', '2026-10-08 09:03:35', '1298989779970020_122099532897492387', 'https://www.facebook.com/122093629047492387/posts/122099532897492387', 'unverified'),
(8, 'flooding in magasang', 'flooding in magasang', '#flooding', 'Magasang', NULL, NULL, NULL, 'Flood', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, NULL, NULL, 3, '2026-09-28 09:10:08', NULL, '2026-09-28 09:09:47', '2026-10-08 09:03:35', '1298989779970020_122099540721492387', 'https://www.facebook.com/122093629047492387/posts/122099540721492387', 'unverified'),
(9, 'heave rainfall in lobo', 'heave rainfall in lobo', '#rainfall', 'Lobo', NULL, NULL, NULL, 'Disaster', 'medium', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, NULL, NULL, 3, '2026-09-29 11:17:03', NULL, '2026-09-29 11:16:45', '2026-10-08 09:03:35', '1298989779970020_122100368979492387', 'https://www.facebook.com/122093629047492387/posts/122100368979492387', 'unverified'),
(10, 'sunog sa tapi', 'sunog sa tapi', '#sunog', 'Tapi', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-08 09:03:35', NULL, '2026-10-05 07:07:01', '2026-10-08 09:03:35', '1298989779970020_122105805939492387', 'https://www.facebook.com/122093629047492387/posts/122105805939492387', 'unverified'),
(11, 'sunog sa parang', 'sunog sa parang', '#sunog', 'Parang', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-08 09:03:35', NULL, '2026-10-04 09:31:49', '2026-10-08 09:03:35', '1298989779970020_122104908711492387', 'https://www.facebook.com/122093629047492387/posts/122104908711492387', 'unverified'),
(12, 'heavy rainfall in linintian', 'heavy rainfall in linintian', '#rainfall #heavyrainfall', 'Lininti-an (Poblacion)', NULL, NULL, NULL, 'Disaster', 'medium', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, NULL, NULL, 3, '2026-10-08 09:03:35', NULL, '2026-10-04 09:23:20', '2026-10-08 09:03:35', '1298989779970020_122104901799492387', 'https://www.facebook.com/122093629047492387/posts/122104901799492387', 'unverified'),
(13, 'sunog sa magosilom', 'sunog sa magosilom', '#sunog', 'Magosilom (Poblacion)', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-08 09:03:35', NULL, '2026-09-20 08:58:48', '2026-10-08 09:03:35', '1298989779970020_122093701707492387', 'https://www.facebook.com/122093629047492387/posts/122093701707492387', 'unverified'),
(14, 'baha sa magosilom', 'baha sa magosilom', '#baha', 'Magosilom (Poblacion)', NULL, NULL, NULL, 'Flood', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, NULL, NULL, 3, '2026-10-08 09:03:35', NULL, '2026-09-20 05:59:34', '2026-10-08 09:03:35', '1298989779970020_122093610951492387', 'https://www.facebook.com/122093629047492387/posts/122093610951492387', 'unverified'),
(15, 'sunog bugsukan', 'sunog bugsukan', '#sunog', 'Bugsukan', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-09 10:47:17', NULL, '2026-10-09 10:47:13', '2026-10-09 10:47:17', '1298989779970020_122109173487492387', 'https://www.facebook.com/122093629047492387/posts/122109173487492387', 'unverified'),
(16, 'CAN SMERT sunog sa parang', 'CAN SMERT sunog sa parang', '#sunog', 'Parang', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-09 10:56:20', NULL, '2026-10-08 10:03:04', '2026-10-09 10:56:20', '122095906269488401_122111409351488401', 'https://www.facebook.com/122095906269488401/posts/122111409351488401', 'unverified'),
(17, 'CAN SMERT sunog sa linintian', 'CAN SMERT sunog sa linintian', '#sunog', 'Lininti-an (Poblacion)', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-09 10:56:20', NULL, '2026-10-08 09:07:21', '2026-10-09 10:56:20', '122095906269488401_122111386575488401', 'https://www.facebook.com/122095906269488401/posts/122111386575488401', 'unverified'),
(18, 'CAN SMERT baha sa magasang', 'CAN SMERT baha sa magasang', '#baha', 'Magasang', NULL, NULL, NULL, 'Flood', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, NULL, NULL, 3, '2026-10-10 01:48:50', NULL, '2026-10-10 01:48:28', '2026-10-10 01:48:50', '122095906269488401_122112434427488401', 'https://www.facebook.com/122095906269488401/posts/122112434427488401', 'unverified'),
(19, 'hold up sa tapi CAN SMERT', 'hold up sa tapi CAN SMERT', '#holdup', 'Tapi', NULL, NULL, NULL, 'Crime', 'medium', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 4, NULL, NULL, 4, '2026-10-11 04:27:19', NULL, '2026-10-11 04:27:11', '2026-10-11 04:27:19', '122095906269488401_122113035099488401', 'https://www.facebook.com/122095906269488401/posts/122113035099488401', 'unverified'),
(20, 'SUNOG SA MAGOSILOM CAN SMERT', 'SUNOG SA MAGOSILOM CAN SMERT', '#sunog', 'Magosilom (Poblacion)', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-11 12:55:35', NULL, '2026-10-11 12:55:31', '2026-10-11 12:55:35', '122095906269488401_122113228617488401', 'https://www.facebook.com/122095906269488401/posts/122113228617488401', 'unverified'),
(21, 'sunog sa magosilom', 'sunog sa magosilom', '#sunog', 'Magosilom (Poblacion)', NULL, NULL, NULL, 'Fire', 'high', 'responding', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, 3, NULL, 2, '2026-10-11 13:58:05', NULL, '2026-10-11 13:58:01', '2026-10-22 07:51:44', '1298989779970020_122110627569492387', 'https://www.facebook.com/122093629047492387/posts/122110627569492387', 'unverified'),
(22, 'baha sa lobo CAN SMERT', 'baha sa lobo CAN SMERT', '#baha', 'Lobo', NULL, NULL, NULL, 'Flood', 'high', 'responding', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, 4, NULL, 3, '2026-10-11 15:01:38', NULL, '2026-10-11 15:01:35', '2026-10-11 15:14:07', '122095906269488401_122113269807488401', 'https://www.facebook.com/122095906269488401/posts/122113269807488401', 'unverified'),
(23, 'baha sa cabangahan CAN SMERT', 'baha sa cabangahan CAN SMERT', '#baha', 'Cabangahan', NULL, NULL, NULL, 'Flood', 'high', 'responding', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, 5, NULL, 3, '2026-10-11 15:10:56', NULL, '2026-10-11 15:10:49', '2026-10-11 15:14:18', '122095906269488401_122113271391488401', 'https://www.facebook.com/122095906269488401/posts/122113271391488401', 'unverified'),
(24, 'baha sa purok-2 bugsukan CAN SMERT', 'baha sa purok-2 bugsukan CAN SMERT', '#baha', 'Bugsukan', NULL, NULL, NULL, 'Flood', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 3, NULL, NULL, 3, '2026-10-20 05:28:29', NULL, '2026-10-20 05:26:33', '2026-10-20 05:28:29', '122095906269488401_122117004195488401', 'https://www.facebook.com/122095906269488401/posts/122117004195488401', 'unverified'),
(25, 'sunog sa sitio tapa, brgy San Pedro CAN SMERT', 'sunog sa sitio tapa, brgy San Pedro \n\nCAN SMERT', '#sunog', 'San Pedro', NULL, NULL, NULL, 'Fire', 'high', 'on_scene', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-10-22 08:06:41', NULL, '2026-10-22 08:06:36', '2026-10-23 07:07:13', '122148689571354120_1127699822974357', 'https://www.facebook.com/122148689571354120/videos/1127699822974357', 'unverified'),
(26, 'sunog sa parang CAN SMERT', 'sunog sa parang CAN SMERT', '#sunog', 'Parang', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-14 17:57:25', NULL, '2026-11-14 02:57:17', '2026-11-14 09:57:25', '122095906269488401_122125145583488401', 'https://www.facebook.com/122095906269488401/posts/122125145583488401', 'unverified'),
(27, 'sunog sa pag-antayan CAN SMERT', 'sunog sa pag-antayan CAN SMERT', '#sunog', 'Pag-Antayan', NULL, NULL, NULL, 'Fire', 'high', 'responding', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, 3, 'Admin Staff', 2, '2026-11-14 18:08:38', NULL, '2026-11-14 03:08:35', '2026-11-14 11:13:49', '122095906269488401_122125150497488401', 'https://www.facebook.com/122095906269488401/posts/122125150497488401', 'unverified'),
(28, 'sunog sa cabangahan CAN SMERT', 'sunog sa cabangahan CAN SMERT', '#sunog', 'Cabangahan', NULL, NULL, NULL, 'Fire', 'high', 'resolved', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, 3, NULL, 2, '2026-11-14 18:15:24', NULL, '2026-11-14 03:15:19', '2026-11-14 10:54:44', '122095906269488401_122125151751488401', 'https://www.facebook.com/122095906269488401/posts/122125151751488401', 'unverified'),
(29, 'sunog sa tapa, san pedro', 'sunog sa tapa, san pedro', '#sunog', 'San Pedro', NULL, NULL, NULL, 'Fire', 'high', 'resolved', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, 3, 'Juan', 2, '2026-11-15 13:37:00', NULL, '2026-11-14 02:45:55', '2026-11-15 06:20:41', '1298989779970020_122123869935492387', 'https://www.facebook.com/122093629047492387/posts/122123869935492387', 'unverified'),
(30, 'gikawat trycle sa parang, mao kani ang tricycle', 'gikawat trycle sa parang, mao kani ang tricycle', '#gikawat', 'Parang', NULL, NULL, NULL, 'Crime', 'medium', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 4, NULL, NULL, 4, '2026-11-15 13:37:05', NULL, '2026-10-25 01:52:55', '2026-11-15 05:37:05', '1298989779970020_122116773207492387', 'https://www.facebook.com/122093629047492387/posts/122116773207492387', 'unverified'),
(31, 'sunog sa consuelo 9 #Testonly', 'sunog sa consuelo 9\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:08', NULL, '2026-10-24 23:05:13', '2026-11-15 05:37:08', '1298989779970020_122116688349492387', 'https://www.facebook.com/122093629047492387/posts/122116688349492387', 'unverified'),
(32, 'sunog sa consuelo 8 #Testonly', 'sunog sa consuelo 8\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:13', NULL, '2026-10-24 23:04:15', '2026-11-15 05:37:13', '1298989779970020_122116687917492387', 'https://www.facebook.com/122093629047492387/posts/122116687917492387', 'unverified'),
(33, 'sunog sa consuelo 7 #Testonly', 'sunog sa consuelo 7\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:17', NULL, '2026-10-24 23:03:23', '2026-11-15 05:37:17', '1298989779970020_122116686975492387', 'https://www.facebook.com/122093629047492387/posts/122116686975492387', 'unverified'),
(35, 'sunog sa consuelo 5 #Testonly', 'sunog sa consuelo 5\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:26', NULL, '2026-10-24 22:59:39', '2026-11-15 05:37:26', '1298989779970020_122116680723492387', 'https://www.facebook.com/122093629047492387/posts/122116680723492387', 'unverified'),
(36, 'sunog sa consuelo 4 #Testonly', 'sunog sa consuelo 4\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:30', NULL, '2026-10-24 22:54:40', '2026-11-15 05:37:30', '1298989779970020_122116669527492387', 'https://www.facebook.com/122093629047492387/posts/122116669527492387', 'unverified'),
(37, 'sunog sa consuelo 3 #Testonly', 'sunog sa consuelo 3\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:35', NULL, '2026-10-24 22:53:30', '2026-11-15 05:37:35', '1298989779970020_122116667679492387', 'https://www.facebook.com/122093629047492387/posts/122116667679492387', 'unverified'),
(38, 'sunog sa consuelo 3 #Testonly', 'sunog sa consuelo 3\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:40', NULL, '2026-10-24 22:16:29', '2026-11-15 05:37:40', '1298989779970020_122116629069492387', 'https://www.facebook.com/122093629047492387/posts/122116629069492387', 'unverified'),
(39, 'sunog sa consuelo 2 #Testonly', 'sunog sa consuelo 2\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 13:37:44', NULL, '2026-10-24 22:00:20', '2026-11-15 05:37:44', '1298989779970020_122116625841492387', 'https://www.facebook.com/122093629047492387/posts/122116625841492387', 'unverified'),
(40, 'sunog sa consuelo', 'sunog sa consuelo', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'responding', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, 3, 'Juan', 2, '2026-11-15 13:37:49', NULL, '2026-10-24 21:55:10', '2026-11-15 05:57:06', '1298989779970020_122116624611492387', 'https://www.facebook.com/122093629047492387/posts/122116624611492387', 'unverified'),
(41, 'sunog sa consuelo 5 #Testonly', 'sunog sa consuelo 5\n#Testonly', '#sunog', 'Consuelo', NULL, NULL, NULL, 'Fire', 'high', 'assigned', 'facebook', NULL, 'unknown', NULL, 'unknown', NULL, NULL, 2, NULL, NULL, 2, '2026-11-15 14:50:15', NULL, '2026-10-24 23:01:23', '2026-11-15 06:50:15', '1298989779970020_122116683585492387', 'https://www.facebook.com/122093629047492387/posts/122116683585492387', 'unverified');

--
-- Triggers `incidents`
--
DELIMITER $$
CREATE TRIGGER `trg_incidents_before_insert` BEFORE INSERT ON `incidents` FOR EACH ROW BEGIN
    IF NEW.assigned_to IS NULL AND NEW.responder_id IS NOT NULL THEN
        SET NEW.assigned_to = NEW.responder_id;
    ELSEIF NEW.responder_id IS NULL AND NEW.assigned_to IS NOT NULL THEN
        SET NEW.responder_id = NEW.assigned_to;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_incidents_before_update` BEFORE UPDATE ON `incidents` FOR EACH ROW BEGIN
    IF NOT (NEW.assigned_to <=> OLD.assigned_to)
       AND (NEW.responder_id <=> OLD.responder_id) THEN
        SET NEW.responder_id = NEW.assigned_to;
    ELSEIF (NEW.assigned_to <=> OLD.assigned_to)
       AND NOT (NEW.responder_id <=> OLD.responder_id) THEN
        SET NEW.assigned_to = NEW.responder_id;
    END IF;
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_incidents_notify_after_insert` AFTER INSERT ON `incidents` FOR EACH ROW BEGIN
    INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
    SELECT u.id,
           'New Incident Received',
           CONCAT('Incident #', NEW.id, ': ', NEW.title,
                  CASE WHEN NEW.location IS NOT NULL AND NEW.location <> ''
                       THEN CONCAT(' at ', NEW.location) ELSE '' END),
           'incident',
           NEW.id,
           0,
           NOW()
    FROM users u
    WHERE u.role = 'admin'
      AND u.status = 'active'
      AND NOT EXISTS (
          SELECT 1 FROM notifications n
          WHERE n.user_id = u.id
            AND n.incident_id = NEW.id
            AND n.type = 'incident'
            AND n.title = 'New Incident Received'
            AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
      );
END
$$
DELIMITER ;
DELIMITER $$
CREATE TRIGGER `trg_incidents_notify_after_update` AFTER UPDATE ON `incidents` FOR EACH ROW BEGIN
    /* Assignment changed */
    IF NOT (NEW.assigned_to <=> OLD.assigned_to) THEN
        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Incident Assigned',
               CONCAT('Incident #', NEW.id, ' has been assigned to ',
                      COALESCE(u.full_name, u.username), '.'),
               'assignment',
               NEW.id,
               0,
               NOW()
        FROM users u
        WHERE u.id = NEW.assigned_to
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.id
                AND n.type = 'assignment'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );

        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Responder Assignment Updated',
               CONCAT('Incident #', NEW.id, ' assignment changed to ',
                      COALESCE(r.full_name, r.username, 'Unassigned'), '.'),
               'responder',
               NEW.id,
               0,
               NOW()
        FROM users u
        LEFT JOIN users r ON r.id = NEW.assigned_to
        WHERE u.role = 'admin'
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.id
                AND n.type = 'responder'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );
    END IF;

    /* Every incident status change */
    IF NOT (NEW.status <=> OLD.status) THEN
        INSERT INTO notifications (user_id, title, message, type, incident_id, is_read, created_at)
        SELECT u.id,
               'Incident Status Updated',
               CONCAT('Incident #', NEW.id, ' status changed from ',
                      COALESCE(OLD.status, 'unknown'), ' to ', NEW.status, '.'),
               'status',
               NEW.id,
               0,
               NOW()
        FROM users u
        WHERE (u.role = 'admin' OR u.id = NEW.assigned_to)
          AND u.status = 'active'
          AND NOT EXISTS (
              SELECT 1 FROM notifications n
              WHERE n.user_id = u.id
                AND n.incident_id = NEW.id
                AND n.type = 'status'
                AND n.created_at >= DATE_SUB(NOW(), INTERVAL 2 SECOND)
          );
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `incident_resolution_audit`
--

CREATE TABLE `incident_resolution_audit` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `incident_id` int(11) NOT NULL,
  `request_id` int(10) UNSIGNED DEFAULT NULL,
  `event_type` varchar(40) NOT NULL,
  `actor_user_id` int(11) NOT NULL,
  `actor_role` varchar(64) NOT NULL,
  `from_status` varchar(32) DEFAULT NULL,
  `to_status` varchar(32) DEFAULT NULL,
  `action_notes` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(500) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incident_resolution_audit`
--

INSERT INTO `incident_resolution_audit` (`id`, `incident_id`, `request_id`, `event_type`, `actor_user_id`, `actor_role`, `from_status`, `to_status`, `action_notes`, `ip_address`, `user_agent`, `created_at`) VALUES
(1, 28, 1, 'resolution_requested', 2, 'responder', 'in_progress', 'in_progress', 'done qweqw eqweqwe qwe\nEvidence: done qweqwe qwe qwe', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-14 18:51:03'),
(2, 28, 1, 'resolution_approved', 1, 'admin', 'in_progress', 'resolved', 'Check', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-14 18:54:44'),
(3, 29, 2, 'resolution_requested', 2, 'responder', 'in_progress', 'in_progress', 'qweqweeqweqweqweqweqwe\nEvidence: qweqweqweqweqweqw', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 14:12:46'),
(4, 29, 2, 'resolution_approved', 1, 'admin', 'in_progress', 'resolved', 'accepted', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0.0.0 Safari/537.36', '2026-11-15 14:20:41');

-- --------------------------------------------------------

--
-- Table structure for table `incident_resolution_requests`
--

CREATE TABLE `incident_resolution_requests` (
  `id` int(10) UNSIGNED NOT NULL,
  `incident_id` int(11) NOT NULL,
  `responder_id` int(11) NOT NULL,
  `resolution_notes` text NOT NULL,
  `evidence_reference` text NOT NULL,
  `evidence_image` varchar(500) DEFAULT NULL,
  `request_status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp(),
  `reviewed_by` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `incident_resolution_requests`
--

INSERT INTO `incident_resolution_requests` (`id`, `incident_id`, `responder_id`, `resolution_notes`, `evidence_reference`, `evidence_image`, `request_status`, `submitted_at`, `reviewed_by`, `reviewed_at`, `review_notes`) VALUES
(1, 28, 2, 'done qweqw eqweqwe qwe', 'done qweqwe qwe qwe', 'uploads/resolution_evidence/incident_28_1ff085e433f7d003d5685eb5.jpg', 'approved', '2026-11-14 18:51:03', 1, '2026-11-14 18:54:44', 'Check'),
(2, 29, 2, 'qweqweeqweqweqweqweqwe', 'qweqweqweqweqweqw', 'uploads/resolution_evidence/incident_29_ea7302b85e23007bf1761c4e.jpg', 'approved', '2026-11-15 14:12:46', 1, '2026-11-15 14:20:41', 'accepted');

-- --------------------------------------------------------

--
-- Table structure for table `incident_updates`
--

CREATE TABLE `incident_updates` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `incident_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `note` text DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'system',
  `incident_id` bigint(20) UNSIGNED DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `incident_id`, `is_read`, `read_at`, `created_at`) VALUES
(1, 1, 'Incident Status Updated', 'Incident #2 status changed to Responding.', 'incident', NULL, 1, '2026-09-28 16:16:07', '2026-08-24 12:25:07'),
(2, 1, 'Incident Status Updated', 'Incident #2 status changed to Responding.', 'incident', NULL, 1, '2026-09-28 16:16:07', '2026-08-24 12:27:14'),
(3, 1, 'New Incident Received', 'Incident #7: kidnap sa linintian at Lininti-an (Poblacion)', 'incident', 7, 1, '2026-09-28 09:09:59', '2026-09-28 08:56:02'),
(4, 1, 'New Incident Received', 'Incident #8: flooding in magasang at Magasang', 'incident', 8, 1, '2026-09-28 09:10:40', '2026-09-28 09:10:08'),
(5, 1, 'New Incident Received', 'Incident #9: heave rainfall in lobo at Lobo', 'incident', 9, 1, '2026-09-29 11:17:43', '2026-09-29 11:17:03'),
(6, 1, 'New Incident Received', 'Incident #10: sunog sa tapi at Tapi', 'incident', 10, 1, '2026-11-14 17:56:30', '2026-10-08 09:03:35'),
(7, 1, 'New Incident Received', 'Incident #11: sunog sa parang at Parang', 'incident', 11, 1, '2026-11-14 17:56:30', '2026-10-08 09:03:35'),
(8, 1, 'New Incident Received', 'Incident #12: heavy rainfall in linintian at Lininti-an (Poblacion)', 'incident', 12, 1, '2026-11-14 17:56:30', '2026-10-08 09:03:35'),
(9, 1, 'New Incident Received', 'Incident #13: sunog sa magosilom at Magosilom (Poblacion)', 'incident', 13, 1, '2026-11-14 17:56:30', '2026-10-08 09:03:35'),
(10, 1, 'New Incident Received', 'Incident #14: baha sa magosilom at Magosilom (Poblacion)', 'incident', 14, 1, '2026-11-14 17:56:30', '2026-10-08 09:03:35'),
(11, 1, 'New Incident Received', 'Incident #15: sunog bugsukan at Bugsukan', 'incident', 15, 1, '2026-11-14 17:56:30', '2026-10-09 10:47:17'),
(12, 1, 'New Incident Received', 'Incident #16: CAN SMERT sunog sa parang at Parang', 'incident', 16, 1, '2026-11-14 17:56:30', '2026-10-09 10:56:20'),
(13, 1, 'New Incident Received', 'Incident #17: CAN SMERT sunog sa linintian at Lininti-an (Poblacion)', 'incident', 17, 1, '2026-11-14 17:56:30', '2026-10-09 10:56:20'),
(14, 1, 'New Incident Received', 'Incident #18: CAN SMERT baha sa magasang at Magasang', 'incident', 18, 1, '2026-11-14 17:56:30', '2026-10-10 01:48:50'),
(15, 1, 'New Incident Received', 'Incident #19: hold up sa tapi CAN SMERT at Tapi', 'incident', 19, 1, '2026-11-14 17:56:30', '2026-10-11 04:27:19'),
(16, 1, 'New Incident Received', 'Incident #20: SUNOG SA MAGOSILOM CAN SMERT at Magosilom (Poblacion)', 'incident', 20, 1, '2026-11-14 17:56:30', '2026-10-11 12:55:35'),
(17, 1, 'New Incident Received', 'Incident #21: sunog sa magosilom at Magosilom (Poblacion)', 'incident', 21, 1, '2026-11-14 17:56:30', '2026-10-11 13:58:05'),
(18, 1, 'New Incident Received', 'Incident #22: baha sa lobo CAN SMERT at Lobo', 'incident', 22, 1, '2026-11-14 17:56:30', '2026-10-11 15:01:38'),
(19, 1, 'New Incident Received', 'Incident #23: baha sa cabangahan CAN SMERT at Cabangahan', 'incident', 23, 1, '2026-11-14 17:56:30', '2026-10-11 15:10:56'),
(20, 1, 'Incident Status Updated', 'Incident #23 status changed from assigned to responding.', 'status', 23, 1, '2026-11-14 17:56:30', '2026-10-11 15:13:53'),
(21, 3, 'Incident Status Updated', 'Incident #23 status changed from assigned to responding.', 'status', 23, 0, NULL, '2026-10-11 15:13:53'),
(23, 1, 'Incident Status Updated', 'Incident #23 status changed to Responding.', 'incident', 23, 1, '2026-11-14 17:56:30', '2026-10-11 15:13:53'),
(24, 1, 'Incident Status Updated', 'Incident #22 status changed from assigned to responding.', 'status', 22, 1, '2026-11-14 17:56:30', '2026-10-11 15:14:07'),
(25, 3, 'Incident Status Updated', 'Incident #22 status changed from assigned to responding.', 'status', 22, 0, NULL, '2026-10-11 15:14:07'),
(27, 1, 'Incident Status Updated', 'Incident #22 status changed to Responding.', 'incident', 22, 1, '2026-11-14 17:56:30', '2026-10-11 15:14:07'),
(28, 1, 'Incident Status Updated', 'Incident #23 status changed to Responding.', 'incident', 23, 1, '2026-11-14 17:56:30', '2026-10-11 15:14:18'),
(29, 1, 'New Incident Received', 'Incident #24: baha sa purok-2 bugsukan CAN SMERT at Bugsukan', 'incident', 24, 1, '2026-11-14 17:56:30', '2026-10-20 05:28:29'),
(30, 1, 'Incident Status Updated', 'Incident #21 status changed from assigned to responding.', 'status', 21, 1, '2026-11-14 17:56:30', '2026-10-22 07:51:44'),
(31, 2, 'Incident Status Updated', 'Incident #21 status changed from assigned to responding.', 'status', 21, 1, '2026-11-14 18:11:56', '2026-10-22 07:51:44'),
(33, 1, 'Incident Status Updated', 'Incident #21 status changed to Responding.', 'incident', 21, 1, '2026-11-14 17:56:30', '2026-10-22 07:51:44'),
(34, 1, 'New Incident Received', 'Incident #25: sunog sa sitio tapa, brgy San Pedro CAN SMERT at San Pedro', 'incident', 25, 1, '2026-11-14 17:56:30', '2026-10-22 08:06:41'),
(35, 1, 'Incident Status Updated', 'Incident #25 status changed from assigned to responding.', 'status', 25, 1, '2026-11-14 17:56:30', '2026-10-23 07:06:02'),
(36, 2, 'Incident Status Updated', 'Incident #25 status changed from assigned to responding.', 'status', 25, 1, '2026-11-14 18:11:56', '2026-10-23 07:06:02'),
(38, 1, 'Incident Status Updated', 'Incident #25 status changed to Responding.', 'incident', 25, 1, '2026-11-14 17:56:30', '2026-10-23 07:06:02'),
(39, 1, 'Incident Status Updated', 'Incident #25 status changed from responding to on_scene.', 'status', 25, 1, '2026-11-14 17:56:30', '2026-10-23 07:07:13'),
(40, 2, 'Incident Status Updated', 'Incident #25 status changed from responding to on_scene.', 'status', 25, 1, '2026-11-14 18:11:56', '2026-10-23 07:07:13'),
(42, 1, 'Incident Status Updated', 'Incident #25 status changed to On Scene.', 'incident', 25, 1, '2026-11-14 17:56:30', '2026-10-23 07:07:13'),
(43, 1, 'New Incident Received', 'Incident #26: sunog sa parang CAN SMERT at Parang', 'incident', 26, 1, '2026-11-14 17:57:45', '2026-11-14 09:57:25'),
(44, 1, 'New Incident Received', 'Incident #27: sunog sa pag-antayan CAN SMERT at Pag-Antayan', 'incident', 27, 1, '2026-11-14 18:08:52', '2026-11-14 10:08:38'),
(45, 1, 'New Incident Received', 'Incident #28: sunog sa cabangahan CAN SMERT at Cabangahan', 'incident', 28, 1, '2026-11-14 18:16:56', '2026-11-14 10:15:24'),
(46, 1, 'Incident Status Updated', 'Incident #28 status changed from assigned to responding.', 'status', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:33:44'),
(47, 2, 'Incident Status Updated', 'Incident #28 status changed from assigned to responding.', 'status', 28, 1, '2026-11-14 18:34:20', '2026-11-14 10:33:44'),
(49, 1, 'Incident Status Updated', 'Incident #28 status changed to Responding.', 'incident', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:33:44'),
(50, 1, 'Incident Status Updated', 'Incident #28 status changed from responding to on_scene.', 'status', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:34:11'),
(51, 2, 'Incident Status Updated', 'Incident #28 status changed from responding to on_scene.', 'status', 28, 1, '2026-11-14 18:34:20', '2026-11-14 10:34:11'),
(53, 1, 'Incident Status Updated', 'Incident #28 status changed to On Scene.', 'incident', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:34:11'),
(54, 1, 'Incident Status Updated', 'Incident #28 status changed from on_scene to in_progress.', 'status', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:34:29'),
(55, 2, 'Incident Status Updated', 'Incident #28 status changed from on_scene to in_progress.', 'status', 28, 1, '2026-11-14 19:12:33', '2026-11-14 10:34:29'),
(57, 1, 'Incident Status Updated', 'Incident #28 status changed to In Progress.', 'incident', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:34:29'),
(58, 1, 'Incident Resolution Needs Review', 'Responder #2 submitted incident #28 for resolution approval.', 'incident', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:51:03'),
(59, 1, 'Incident Status Updated', 'Incident #28 status changed from in_progress to resolved.', 'status', 28, 1, '2026-11-14 18:54:51', '2026-11-14 10:54:44'),
(60, 2, 'Incident Status Updated', 'Incident #28 status changed from in_progress to resolved.', 'status', 28, 1, '2026-11-14 19:12:33', '2026-11-14 10:54:44'),
(62, 1, 'Incident Status Updated', 'Incident #27 status changed from assigned to responding.', 'status', 27, 1, '2026-11-15 13:38:08', '2026-11-14 11:13:49'),
(63, 2, 'Incident Status Updated', 'Incident #27 status changed from assigned to responding.', 'status', 27, 1, '2026-11-15 14:01:24', '2026-11-14 11:13:49'),
(65, 1, 'Incident Status Updated', 'Incident #27 status changed to Responding.', 'incident', 27, 1, '2026-11-15 13:38:08', '2026-11-14 11:13:49'),
(66, 1, 'New Incident Received', 'Incident #29: sunog sa tapa, san pedro at San Pedro', 'incident', 29, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:00'),
(67, 1, 'New Incident Received', 'Incident #30: gikawat trycle sa parang, mao kani ang tricycle at Parang', 'incident', 30, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:05'),
(68, 1, 'New Incident Received', 'Incident #31: sunog sa consuelo 9 #Testonly at Consuelo', 'incident', 31, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:08'),
(69, 1, 'New Incident Received', 'Incident #32: sunog sa consuelo 8 #Testonly at Consuelo', 'incident', 32, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:13'),
(70, 1, 'New Incident Received', 'Incident #33: sunog sa consuelo 7 #Testonly at Consuelo', 'incident', 33, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:17'),
(71, 1, 'New Incident Received', 'Incident #34: sunog sa consuelo 5 #Testonly at Consuelo', 'incident', NULL, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:22'),
(72, 1, 'New Incident Received', 'Incident #35: sunog sa consuelo 5 #Testonly at Consuelo', 'incident', 35, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:26'),
(73, 1, 'New Incident Received', 'Incident #36: sunog sa consuelo 4 #Testonly at Consuelo', 'incident', 36, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:30'),
(74, 1, 'New Incident Received', 'Incident #37: sunog sa consuelo 3 #Testonly at Consuelo', 'incident', 37, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:35'),
(75, 1, 'New Incident Received', 'Incident #38: sunog sa consuelo 3 #Testonly at Consuelo', 'incident', 38, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:40'),
(76, 1, 'New Incident Received', 'Incident #39: sunog sa consuelo 2 #Testonly at Consuelo', 'incident', 39, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:44'),
(77, 1, 'New Incident Received', 'Incident #40: sunog sa consuelo at Consuelo', 'incident', 40, 1, '2026-11-15 13:38:08', '2026-11-15 05:37:49'),
(78, 1, 'Incident Status Updated', 'Incident #40 status changed from assigned to responding.', 'status', 40, 1, '2026-11-15 14:04:47', '2026-11-15 05:57:06'),
(79, 2, 'Incident Status Updated', 'Incident #40 status changed from assigned to responding.', 'status', 40, 1, '2026-11-15 14:01:24', '2026-11-15 05:57:06'),
(81, 1, 'Incident Status Updated', 'Incident #40 status changed to Responding.', 'incident', 40, 1, '2026-11-15 14:04:47', '2026-11-15 05:57:06'),
(82, 1, 'Incident Status Updated', 'Incident #29 status changed from assigned to responding.', 'status', 29, 1, '2026-11-15 14:04:47', '2026-11-15 06:00:56'),
(83, 2, 'Incident Status Updated', 'Incident #29 status changed from assigned to responding.', 'status', 29, 1, '2026-11-15 14:01:24', '2026-11-15 06:00:56'),
(85, 1, 'Incident Status Updated', 'Incident #29 status changed to Responding.', 'incident', 29, 1, '2026-11-15 14:04:47', '2026-11-15 06:00:56'),
(86, 1, 'Incident Status Updated', 'Incident #29 status changed from responding to on_scene.', 'status', 29, 1, '2026-11-15 14:55:16', '2026-11-15 06:09:46'),
(87, 2, 'Incident Status Updated', 'Incident #29 status changed from responding to on_scene.', 'status', 29, 1, '2026-11-15 14:27:58', '2026-11-15 06:09:46'),
(89, 1, 'Incident Status Updated', 'Incident #29 status changed to On Scene.', 'incident', 29, 1, '2026-11-15 14:55:16', '2026-11-15 06:09:46'),
(90, 1, 'Incident Status Updated', 'Incident #29 status changed from on_scene to in_progress.', 'status', 29, 1, '2026-11-15 14:55:16', '2026-11-15 06:09:54'),
(91, 2, 'Incident Status Updated', 'Incident #29 status changed from on_scene to in_progress.', 'status', 29, 1, '2026-11-15 14:27:58', '2026-11-15 06:09:54'),
(93, 1, 'Incident Status Updated', 'Incident #29 status changed to In Progress.', 'incident', 29, 1, '2026-11-15 14:55:16', '2026-11-15 06:09:54'),
(94, 1, 'Incident Resolution Needs Review', 'Responder #2 submitted incident #29 for resolution approval.', 'incident', 29, 1, '2026-11-15 14:55:16', '2026-11-15 06:12:46'),
(95, 1, 'Incident Status Updated', 'Incident #29 status changed from in_progress to resolved.', 'status', 29, 1, '2026-11-15 14:55:16', '2026-11-15 06:20:41'),
(96, 2, 'Incident Status Updated', 'Incident #29 status changed from in_progress to resolved.', 'status', 29, 1, '2026-11-15 14:27:58', '2026-11-15 06:20:41'),
(98, 1, 'New Incident Received', 'Incident #41: sunog sa consuelo 5 #Testonly at Consuelo', 'incident', 41, 1, '2026-11-15 14:55:16', '2026-11-15 06:50:15');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `token_hash` char(64) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `used_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token_hash`, `expires_at`, `created_at`, `used_at`) VALUES
(1, 1, 'fc695ada2eb318a486692d77aaaaf87d284d673fa30cad00470addce50e0b9c7', '2026-10-20 06:30:38', '2026-10-20 05:30:38', NULL),
(2, 1, '4dfe03f2bd7c8df190f39bb009d4d7902e35651f7bc192554591d0e7181ed542', '2026-10-20 06:35:22', '2026-10-20 05:35:22', NULL),
(3, 1, 'f289167b41cc5e3ebfd31abb69825e89ddcae2860a40a1bfa29e9390814b5183', '2026-10-20 06:37:57', '2026-10-20 05:37:57', NULL),
(4, 1, '6a6c5c59aa76aa373946d249d6a4de645fac158c10a9636ff74f2158971ad093', '2026-10-22 08:53:16', '2026-10-22 07:53:16', NULL),
(5, 1, '20ef7b62d8a527c3badd7ad3a96e9e80426acdf4d1c9cd20015346d2251656bd', '2026-10-22 08:53:59', '2026-10-22 07:53:59', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `responder_groups`
--

CREATE TABLE `responder_groups` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `description` varchar(1000) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `responder_groups`
--

INSERT INTO `responder_groups` (`id`, `name`, `description`, `is_active`, `created_by`, `created_at`, `updated_at`) VALUES
(1, 'BFP Group 1', 'First responder response group.', 1, NULL, '2026-10-11 14:27:56', '2026-10-11 14:27:56'),
(2, 'BF GROUP 2', 'night time', 0, 2, '2026-10-11 14:39:52', '2026-10-11 14:48:58'),
(3, 'BFP GROUP 2', 'NIGHT TIME', 1, 2, '2026-10-11 14:40:12', '2026-10-11 14:40:12'),
(4, 'MDRRMO Group 1', 'Day Time Responder', 1, 3, '2026-10-11 15:11:58', '2026-10-11 15:11:58'),
(5, 'MDRRMO Group 2', 'Night Time Responder', 1, 3, '2026-10-11 15:12:52', '2026-10-11 15:12:52');

-- --------------------------------------------------------

--
-- Table structure for table `responder_group_members`
--

CREATE TABLE `responder_group_members` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `added_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `responder_group_people`
--

CREATE TABLE `responder_group_people` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `group_id` int(10) UNSIGNED NOT NULL,
  `full_name` varchar(160) NOT NULL,
  `age` tinyint(3) UNSIGNED NOT NULL,
  `address` varchar(1000) NOT NULL,
  `added_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `responder_group_people`
--

INSERT INTO `responder_group_people` (`id`, `group_id`, `full_name`, `age`, `address`, `added_by`, `created_at`) VALUES
(1, 1, 'Juan', 25, 'magosilom', 2, '2026-10-11 14:38:57'),
(2, 1, 'Pedro', 25, 'Pag-antayan', 2, '2026-10-11 14:39:21'),
(3, 4, 'Juan', 28, 'Magosilom', 3, '2026-10-11 15:12:13'),
(4, 4, 'Pedro', 21, 'Parang', 3, '2026-10-11 15:12:29'),
(5, 5, 'Pablo', 22, 'Lininitian', 3, '2026-10-11 15:13:14'),
(6, 5, 'Poncio Pilato', 25, 'Pag-antayan', 3, '2026-10-11 15:13:38');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(10) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `updated_by` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 'system_name', 'SMERT - Social Media Emergency Response Tracker', 'System name', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(2, 'system_version', '1.0.0', 'Current system version', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(3, 'facebook_sync_enabled', '1', 'Enable Facebook synchronization', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(4, 'facebook_auto_detect_enabled', '1', 'Enable automatic emergency detection from Facebook posts', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(5, 'notification_new_incident', '1', 'Notify administrators about new incidents', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(6, 'notification_status_update', '1', 'Notify administrators about incident status updates', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47'),
(7, 'notification_responder_activity', '1', 'Notify administrators about responder activity', NULL, '2026-08-23 08:57:47', '2026-08-23 08:57:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(190) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','responder') NOT NULL DEFAULT 'responder',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `phone` varchar(30) DEFAULT NULL,
  `agency` varchar(150) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `full_name`, `username`, `email`, `password`, `role`, `status`, `phone`, `agency`, `position`, `created_at`, `updated_at`) VALUES
(1, 'System Administrator', 'System Administrator', 'admin', 'krheakytheralimbaro@gmail.com', '$2y$10$a09MAP2P91Pbi0zWNMRNVeFJ58RRMD6OOcg1R9gNAmQ4h2RpTqH9K', 'admin', 'active', NULL, NULL, NULL, '2026-08-24 12:00:49', '2026-10-22 07:53:49'),
(2, 'Bureau of Fire Protection - Cantilan', 'Bureau of Fire Protection - Cantilan', 'BFP', 'smertbfpcantilan@gmail.com', '$2y$10$Vh92ZjCvPrtwu4ITDEk59ePCbYFW5/UnBdswe8bPyIjiVLkZq1q1W', 'responder', 'active', NULL, 'SMERT Emergency Unit', 'Responder', '2026-08-24 12:00:49', '2026-10-11 14:26:48'),
(3, 'Municipal Disaster Risk Reduction and Management Office - Cantilan', 'Municipal Disaster Risk Reduction and Management Office', 'MDRRMO', 'mdrrmocantilan@gmail.com', '$2y$10$SCRK.SPb/PiCsflH4Fdp5OewdEh3efFghtSXN1Tj7FMMW8n7CIwYW', 'responder', 'active', NULL, NULL, NULL, '2026-09-28 07:30:22', '2026-10-11 14:36:21'),
(4, 'Philippine National Police - Cantilan', 'Philippine National Police - Cantilan', 'PNP', 'smertpnp@gmail.com', '$2y$10$uluJjNScxDkk8FKc6mHNY.H8xNdmR.Oilzu341UFdx6sKpQDRBxa6', 'responder', 'active', NULL, NULL, NULL, '2026-09-28 07:30:40', '2026-10-11 14:14:38');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_audit_user` (`user_id`),
  ADD KEY `idx_audit_action` (`action`),
  ADD KEY `idx_audit_table_record` (`table_name`,`record_id`),
  ADD KEY `idx_audit_created` (`created_at`);

--
-- Indexes for table `authorized_personnel`
--
ALTER TABLE `authorized_personnel`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `idx_authorized_personnel_active` (`is_active`),
  ADD KEY `idx_authorized_personnel_owner` (`created_by`);

--
-- Indexes for table `deployments`
--
ALTER TABLE `deployments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_deployments_incident` (`incident_id`),
  ADD KEY `idx_deployments_responder` (`responder_id`),
  ADD KEY `idx_deployments_status` (`status`),
  ADD KEY `fk_deployments_assigned_by` (`assigned_by`);

--
-- Indexes for table `facebook_mention_queue`
--
ALTER TABLE `facebook_mention_queue`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_facebook_object_id` (`facebook_object_id`),
  ADD KEY `idx_processed_at` (`processed_at`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `facebook_posts`
--
ALTER TABLE `facebook_posts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_facebook_post_id` (`facebook_post_id`),
  ADD KEY `idx_facebook_created_time` (`created_time`),
  ADD KEY `idx_facebook_detected` (`detected`),
  ADD KEY `idx_facebook_sync_status` (`sync_status`),
  ADD KEY `idx_facebook_incident_id` (`incident_id`);

--
-- Indexes for table `incidents`
--
ALTER TABLE `incidents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `facebook_post_id` (`facebook_post_id`),
  ADD KEY `idx_incidents_status` (`status`),
  ADD KEY `idx_incidents_priority` (`priority`),
  ADD KEY `idx_incidents_category` (`category`),
  ADD KEY `idx_incidents_source` (`source`),
  ADD KEY `idx_incidents_created_at` (`created_at`),
  ADD KEY `idx_incidents_assigned_to` (`assigned_to`),
  ADD KEY `idx_incidents_responder_id` (`responder_id`),
  ADD KEY `fk_incidents_reported_by` (`reported_by`),
  ADD KEY `idx_incidents_assigned_group_id` (`assigned_group_id`);

--
-- Indexes for table `incident_resolution_audit`
--
ALTER TABLE `incident_resolution_audit`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resolution_audit_incident` (`incident_id`,`created_at`),
  ADD KEY `idx_resolution_audit_actor` (`actor_user_id`,`created_at`),
  ADD KEY `idx_resolution_audit_request` (`request_id`);

--
-- Indexes for table `incident_resolution_requests`
--
ALTER TABLE `incident_resolution_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_resolution_status_submitted` (`request_status`,`submitted_at`),
  ADD KEY `idx_resolution_incident` (`incident_id`),
  ADD KEY `idx_resolution_responder` (`responder_id`);

--
-- Indexes for table `incident_updates`
--
ALTER TABLE `incident_updates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_incident_updates_incident` (`incident_id`),
  ADD KEY `idx_incident_updates_user` (`user_id`),
  ADD KEY `idx_incident_updates_created` (`created_at`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user` (`user_id`),
  ADD KEY `idx_notifications_read` (`is_read`),
  ADD KEY `idx_notifications_incident` (`incident_id`),
  ADD KEY `idx_notifications_created` (`created_at`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_password_resets_token_hash` (`token_hash`),
  ADD KEY `idx_password_resets_user_id` (`user_id`),
  ADD KEY `idx_password_resets_expiry` (`expires_at`);

--
-- Indexes for table `responder_groups`
--
ALTER TABLE `responder_groups`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_responder_groups_active_name` (`is_active`,`name`),
  ADD KEY `idx_responder_groups_created_by` (`created_by`);

--
-- Indexes for table `responder_group_members`
--
ALTER TABLE `responder_group_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_responder_group_user` (`group_id`,`user_id`),
  ADD KEY `idx_responder_group_members_user` (`user_id`);

--
-- Indexes for table `responder_group_people`
--
ALTER TABLE `responder_group_people`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_rg_people_group` (`group_id`),
  ADD KEY `idx_rg_people_name` (`full_name`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_system_settings_key` (`setting_key`),
  ADD KEY `fk_system_settings_user` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_username` (`username`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `authorized_personnel`
--
ALTER TABLE `authorized_personnel`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `deployments`
--
ALTER TABLE `deployments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `facebook_mention_queue`
--
ALTER TABLE `facebook_mention_queue`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `facebook_posts`
--
ALTER TABLE `facebook_posts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `incidents`
--
ALTER TABLE `incidents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42;

--
-- AUTO_INCREMENT for table `incident_resolution_audit`
--
ALTER TABLE `incident_resolution_audit`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `incident_resolution_requests`
--
ALTER TABLE `incident_resolution_requests`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `incident_updates`
--
ALTER TABLE `incident_updates`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=99;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `responder_groups`
--
ALTER TABLE `responder_groups`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `responder_group_members`
--
ALTER TABLE `responder_group_members`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `responder_group_people`
--
ALTER TABLE `responder_group_people`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `system_settings`
--
ALTER TABLE `system_settings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `deployments`
--
ALTER TABLE `deployments`
  ADD CONSTRAINT `fk_deployments_assigned_by` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_deployments_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_deployments_responder` FOREIGN KEY (`responder_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `facebook_posts`
--
ALTER TABLE `facebook_posts`
  ADD CONSTRAINT `fk_facebook_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `incidents`
--
ALTER TABLE `incidents`
  ADD CONSTRAINT `fk_incidents_assigned_to` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incidents_reported_by` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incidents_responder_id` FOREIGN KEY (`responder_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `incident_updates`
--
ALTER TABLE `incident_updates`
  ADD CONSTRAINT `fk_incident_updates_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_incident_updates_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_incident` FOREIGN KEY (`incident_id`) REFERENCES `incidents` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `responder_group_members`
--
ALTER TABLE `responder_group_members`
  ADD CONSTRAINT `fk_rgm_group` FOREIGN KEY (`group_id`) REFERENCES `responder_groups` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rgm_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD CONSTRAINT `fk_system_settings_user` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
