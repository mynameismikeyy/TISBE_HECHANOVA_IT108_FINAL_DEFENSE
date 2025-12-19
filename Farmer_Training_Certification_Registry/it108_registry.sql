-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2025 at 06:51 PM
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
-- Database: `it108_registry`
--

-- --------------------------------------------------------

--
-- Table structure for table `announcements`
--

CREATE TABLE `announcements` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `content` text NOT NULL,
  `audience` enum('public','farmers','trainers','all') DEFAULT 'all',
  `published_at` datetime DEFAULT current_timestamp(),
  `published_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `announcements`
--

INSERT INTO `announcements` (`id`, `title`, `content`, `audience`, `published_at`, `published_by`) VALUES
(1, 'JASON GWAPO', 'JASON GWAPO SA TANAN WAHAHAHAH', 'all', '2025-12-06 00:20:46', 1),
(2, 'JASON GWAPO', 'JASON GWAPO SA TANAN WAHAHAHAH', 'all', '2025-12-06 00:20:51', 1);

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `training_id` int(11) NOT NULL,
  `farmer_user_id` int(11) NOT NULL,
  `attended_at` datetime NOT NULL,
  `method` enum('qr','manual') NOT NULL,
  `scanner_user_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `training_id`, `farmer_user_id`, `attended_at`, `method`, `scanner_user_id`) VALUES
(1, 1, 13, '2025-12-06 11:01:14', 'manual', 14),
(2, 1, 13, '2025-12-06 11:23:50', 'manual', 1),
(3, 2, 13, '2025-12-06 11:23:56', 'manual', 1),
(4, 2, 13, '2025-12-06 11:24:03', 'manual', 1),
(5, 1, 16, '2025-12-06 11:41:34', 'manual', 1),
(6, 2, 16, '2025-12-06 11:47:43', '', 1);

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entity` varchar(100) NOT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`id`, `user_id`, `action`, `entity`, `entity_id`, `details`, `created_at`) VALUES
(1, 1, 'user_activated', 'user', 2, NULL, '2025-12-05 23:14:41'),
(2, 1, 'user_deactivated', 'user', 2, NULL, '2025-12-05 23:14:42'),
(3, 1, 'user_activated', 'user', 2, NULL, '2025-12-05 23:15:15'),
(4, 1, 'role_assigned', 'user', 2, 'role_id=1', '2025-12-05 23:15:19'),
(5, 1, 'role_assigned', 'user', 2, 'role_id=2', '2025-12-05 23:15:21'),
(6, 1, 'role_removed', 'user', 2, 'role_id=2', '2025-12-05 23:15:24'),
(7, 1, 'role_removed', 'user', 2, 'role_id=1', '2025-12-05 23:15:24'),
(8, 1, 'role_assigned', 'user', 2, 'role_id=1', '2025-12-05 23:15:33'),
(9, 1, 'role_removed', 'user', 2, 'role_id=1', '2025-12-05 23:15:34'),
(10, 1, 'role_removed', 'user', 2, 'role_id=1', '2025-12-05 23:15:47'),
(11, 1, 'user_deactivated', 'user', 2, NULL, '2025-12-05 23:15:57'),
(12, 1, 'user_activated', 'user', 2, NULL, '2025-12-05 23:15:58'),
(13, 1, 'user_activated', 'user', 3, NULL, '2025-12-05 23:17:34'),
(14, 1, 'announcement_published', 'announcement', NULL, 'audience=all', '2025-12-06 00:20:46'),
(15, 1, 'announcement_published', 'announcement', NULL, 'audience=all', '2025-12-06 00:20:51'),
(16, 1, 'document_uploaded', 'user', 7, 'owner_type=trainer,title=qweqweqwe', '2025-12-06 00:21:51'),
(17, 1, 'user_deactivated', 'user', 7, NULL, '2025-12-06 00:22:06'),
(18, 1, 'user_activated', 'user', 7, NULL, '2025-12-06 00:22:07'),
(19, 1, 'user_deactivated', 'user', 6, NULL, '2025-12-06 00:22:08'),
(20, 1, 'user_activated', 'user', 6, NULL, '2025-12-06 00:22:09'),
(21, 1, 'role_assigned', 'user', 7, 'role_id=4', '2025-12-06 00:22:17'),
(22, 1, 'role_removed', 'user', 7, 'role_id=4', '2025-12-06 00:22:19'),
(23, 1, 'role_assigned', 'user', 7, 'role_id=4', '2025-12-06 00:22:22'),
(24, 1, 'role_assigned', 'user', 6, 'role_id=2', '2025-12-06 00:22:35'),
(25, 1, 'trainer_assigned', 'training', 1, 'trainer_user_id=7', '2025-12-06 00:26:21'),
(26, 1, 'user_activated', 'user', 12, NULL, '2025-12-06 02:57:37'),
(27, 1, 'user_deactivated', 'user', 12, NULL, '2025-12-06 02:57:40'),
(28, 1, 'user_activated', 'user', 12, NULL, '2025-12-06 02:57:40'),
(29, 1, 'user_deactivated', 'user', 12, NULL, '2025-12-06 02:57:40'),
(30, 1, 'user_activated', 'user', 12, NULL, '2025-12-06 02:57:41'),
(31, 1, 'user_deactivated', 'user', 12, NULL, '2025-12-06 02:57:41'),
(32, 1, 'user_activated', 'user', 12, NULL, '2025-12-06 02:57:41'),
(33, 1, 'trainer_assigned', 'training', 2, 'trainer_user_id=12', '2025-12-06 03:02:02'),
(34, 1, 'trainer_assigned', 'training', 2, 'trainer_user_id=12', '2025-12-06 03:02:11'),
(35, 1, 'trainer_assigned', 'training', 2, 'trainer_user_id=7', '2025-12-06 03:02:13'),
(36, 1, 'trainer_assigned', 'training', 2, 'trainer_user_id=6', '2025-12-06 03:02:15'),
(37, 1, 'trainer_assigned', 'training', 2, 'trainer_user_id=6', '2025-12-06 03:02:33'),
(38, 1, 'role_assigned', 'user', 9, 'role_id=1', '2025-12-06 03:03:53'),
(39, 1, 'user_activated', 'user', 14, NULL, '2025-12-06 03:10:33'),
(40, 1, 'approved', 'enrollment', 1, NULL, '2025-12-06 03:51:51'),
(41, 1, 'approved', 'enrollment', 1, NULL, '2025-12-06 03:52:13'),
(42, 1, 'user_activated', 'user', 15, NULL, '2025-12-06 08:31:56'),
(43, 1, 'material_uploaded', 'training', 1, 'title=This is what you\'ll bring', '2025-12-06 10:38:21'),
(44, 1, 'approved', 'enrollment', 2, NULL, '2025-12-06 10:39:56'),
(45, 14, 'attendance_recorded', 'attendance', NULL, 'training_id=1,farmer_user_id=13', '2025-12-06 11:01:14'),
(46, 1, 'attendance_recorded', 'attendance', NULL, 'training_id=1,farmer_user_id=13', '2025-12-06 11:23:50'),
(47, 1, 'attendance_recorded', 'attendance', NULL, 'training_id=2,farmer_user_id=13', '2025-12-06 11:23:56'),
(48, 1, 'attendance_recorded', 'attendance', NULL, 'training_id=2,farmer_user_id=13', '2025-12-06 11:24:03'),
(49, 1, 'approved', 'enrollment', 3, NULL, '2025-12-06 11:41:18'),
(50, 1, 'approved', 'enrollment', 4, NULL, '2025-12-06 11:41:22'),
(51, 1, 'attendance_recorded', 'attendance', NULL, 'training_id=1,farmer_user_id=16', '2025-12-06 11:41:34'),
(52, 1, 'attendance_recorded', 'attendance', NULL, 'training_id=2,farmer_user_id=16,override_reason=qweqwe', '2025-12-06 11:47:43'),
(53, 1, 'enrollment_completed', 'enrollment', 4, NULL, '2025-12-06 17:14:18'),
(54, 1, 'enrollment_completed', 'enrollment', 2, NULL, '2025-12-06 17:14:19'),
(55, 1, 'enrollment_completed', 'enrollment', 3, NULL, '2025-12-06 17:14:27'),
(56, 1, 'enrollment_completed', 'enrollment', 1, NULL, '2025-12-06 17:14:27'),
(57, 1, 'training_deleted', 'training', 3, 'title=Pagpag', '2025-12-07 01:46:45'),
(58, 1, 'material_deleted', 'training', 1, 'title=This is what you\'ll bring', '2025-12-07 01:51:31');

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `id` int(11) NOT NULL,
  `certificate_uuid` char(36) NOT NULL,
  `training_id` int(11) NOT NULL,
  `farmer_user_id` int(11) NOT NULL,
  `trainer_user_id` int(11) NOT NULL,
  `completion_date` date NOT NULL,
  `pdf_path` varchar(255) NOT NULL,
  `qr_payload` varchar(255) NOT NULL,
  `status` enum('issued','revoked','expired') DEFAULT 'issued',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `thumbnail` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `title`, `description`, `thumbnail`, `created_at`) VALUES
(1, 'Technoprenuership', 'bla bla', NULL, '2025-12-08 01:11:56');

-- --------------------------------------------------------

--
-- Table structure for table `course_attempts`
--

CREATE TABLE `course_attempts` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `score` int(11) NOT NULL,
  `total` int(11) NOT NULL,
  `passed` tinyint(1) NOT NULL DEFAULT 0,
  `attempted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_certificates`
--

CREATE TABLE `course_certificates` (
  `id` int(11) NOT NULL,
  `certificate_uuid` char(36) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('issued','revoked') DEFAULT 'issued',
  `completion_date` date NOT NULL,
  `pdf_path` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_enrollments`
--

CREATE TABLE `course_enrollments` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('enrolled','completed','dropped') DEFAULT 'enrolled',
  `progress` decimal(5,2) DEFAULT 0.00,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `course_quizzes`
--

CREATE TABLE `course_quizzes` (
  `id` int(11) NOT NULL,
  `course_id` int(11) NOT NULL,
  `question` text NOT NULL,
  `option_a` varchar(500) NOT NULL,
  `option_b` varchar(500) NOT NULL,
  `option_c` varchar(500) NOT NULL,
  `option_d` varchar(500) NOT NULL,
  `correct_option` enum('a','b','c','d') NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `course_quizzes`
--

INSERT INTO `course_quizzes` (`id`, `course_id`, `question`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `created_at`) VALUES
(1, 1, 'Who is the most handsome person in the world?', 'Jason', 'Mark', 'Hope', 'Jackpot', 'a', '2025-12-07 17:13:16');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `owner_user_id` int(11) NOT NULL,
  `owner_type` enum('farmer','trainer') NOT NULL,
  `title` varchar(200) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_by` int(11) NOT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `owner_user_id`, `owner_type`, `title`, `file_path`, `uploaded_by`, `uploaded_at`) VALUES
(1, 7, 'trainer', 'qweqweqwe', '/Farmer_Training_Certification_Registry/uploads/documents/5e70e3a2fdd5f83e.jpg', 1, '2025-12-06 00:21:51');

-- --------------------------------------------------------

--
-- Table structure for table `enrollments`
--

CREATE TABLE `enrollments` (
  `id` int(11) NOT NULL,
  `training_id` int(11) NOT NULL,
  `farmer_user_id` int(11) NOT NULL,
  `status` enum('pending','approved','denied','completed','failed') DEFAULT 'pending',
  `applied_at` datetime DEFAULT current_timestamp(),
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `enrollments`
--

INSERT INTO `enrollments` (`id`, `training_id`, `farmer_user_id`, `status`, `applied_at`, `approved_by`, `approved_at`) VALUES
(1, 1, 13, 'completed', '2025-12-06 03:51:02', 1, '2025-12-06 03:52:13'),
(2, 2, 13, 'completed', '2025-12-06 10:29:46', 1, '2025-12-06 10:39:56'),
(3, 1, 16, 'completed', '2025-12-06 11:40:00', 1, '2025-12-06 11:41:18'),
(4, 2, 16, 'completed', '2025-12-06 11:40:04', 1, '2025-12-06 11:41:22');

-- --------------------------------------------------------

--
-- Table structure for table `farmers`
--

CREATE TABLE `farmers` (
  `user_id` int(11) NOT NULL,
  `farmer_id_code` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `farm_type` enum('crop','livestock','mixed','organic','other') DEFAULT 'other',
  `documents_path` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `status` enum('pending','approved','archived') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `farmers`
--

INSERT INTO `farmers` (`user_id`, `farmer_id_code`, `address`, `farm_type`, `documents_path`, `approved_by`, `approved_at`, `status`) VALUES
(10, 'F1764959943', 'Marcos', 'other', NULL, NULL, '2025-12-06 02:39:03', 'approved'),
(11, 'F1764960197', 'qweqweqwe', 'other', NULL, NULL, '2025-12-06 02:43:17', 'approved'),
(13, 'F1764961602', 'Purok Purok 2, Barangay Marcos, Magallanes, Agusan del Norte', 'other', NULL, NULL, '2025-12-06 03:06:42', 'approved'),
(16, 'F1764992384', 'Marcos', 'other', NULL, NULL, '2025-12-06 11:39:44', 'approved');

-- --------------------------------------------------------

--
-- Table structure for table `materials`
--

CREATE TABLE `materials` (
  `id` int(11) NOT NULL,
  `training_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_type` varchar(50) DEFAULT NULL,
  `uploaded_by` int(11) NOT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `modules`
--

CREATE TABLE `modules` (
  `id` int(11) NOT NULL,
  `course_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `google_slides_link` varchar(500) DEFAULT NULL,
  `ppt_file` varchar(255) DEFAULT NULL,
  `order_number` int(11) DEFAULT NULL,
  `google_form_link` varchar(1000) DEFAULT NULL,
  `quiz_form_url` varchar(500) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `modules`
--

INSERT INTO `modules` (`id`, `course_id`, `title`, `google_slides_link`, `ppt_file`, `order_number`, `google_form_link`, `quiz_form_url`) VALUES
(1, 1, 'Course Material', NULL, '/Farmer_Training_Certification_Registry/uploads/courses/course_6935b55c2f4981.33860560.pptx', 1, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `channel` enum('email','sms') NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('queued','sent','failed') DEFAULT 'queued',
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
(1, 'admin', 'System administrator'),
(2, 'trainer', 'Training facilitator'),
(4, 'farmer', 'Registered farmer');

-- --------------------------------------------------------

--
-- Table structure for table `trainers`
--

CREATE TABLE `trainers` (
  `user_id` int(11) NOT NULL,
  `qualification` text DEFAULT NULL,
  `documents_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainers`
--

INSERT INTO `trainers` (`user_id`, `qualification`, `documents_path`) VALUES
(14, 'qweqwe', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `trainings`
--

CREATE TABLE `trainings` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `type` enum('crop','livestock','organic','fishery','agri-tech','other') NOT NULL,
  `description` text DEFAULT NULL,
  `requirements` text DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `location` varchar(255) DEFAULT NULL,
  `barangay` varchar(120) DEFAULT NULL,
  `capacity` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `is_published` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainings`
--

INSERT INTO `trainings` (`id`, `title`, `type`, `description`, `requirements`, `start_date`, `end_date`, `location`, `barangay`, `capacity`, `created_by`, `is_published`) VALUES
(1, 'Palautog', 'livestock', 'Qwewewe', 'Qwewewe', '2025-11-19', '2025-12-15', 'Magallanes', 'Caloc-an', 10, 1, 1),
(2, 'bombala', 'fishery', 'qweqwe', 'qweqweqwewqe', '0111-11-11', '1111-11-11', 'qweqwe', 'qweqwe', 20, 1, 1),
(4, 'High-Yield Rice Cultivation & Water Management', 'crop', 'Training on modern rice farming techniques, efficient water use, and disease prevention to increase yield and sustainability.', 'At least 1/2 hectare of rice farm (or interest in rice farming)\r\nBasic understanding of local farming practices\r\nRegistration form from MAO', '2025-12-18', '2025-12-21', 'Municipal Hall', 'Marcos', 30, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `training_trainers`
--

CREATE TABLE `training_trainers` (
  `training_id` int(11) NOT NULL,
  `trainer_user_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `training_trainers`
--

INSERT INTO `training_trainers` (`training_id`, `trainer_user_id`) VALUES
(1, 7),
(2, 6),
(2, 7),
(2, 12);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `sex` enum('male','female','other') DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `barangay` varchar(120) DEFAULT NULL,
  `purok` varchar(100) DEFAULT NULL,
  `city_town` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `phone`, `password_hash`, `first_name`, `last_name`, `sex`, `birth_date`, `barangay`, `purok`, `city_town`, `province`, `is_active`, `created_at`) VALUES
(1, 'zerojason0@gmail.com', NULL, '$2y$10$8Y/y/uiKwmSEJOf/y3Xi8ubLmmqm5EIdlxbjeglafMW3xWVJumkvC', 'Jason', 'Hechanova', NULL, NULL, NULL, NULL, NULL, NULL, 1, '2025-11-29 12:38:49'),
(2, 'joanh@gmail.com', NULL, '$2y$10$Clo0vOsBSeoOYpaTl07sneJrMUKONZssgNoP5OBO4ue7.Gt5ZylKy', 'Joan', 'Hechanova', 'male', '2605-11-11', 'Marcos', NULL, NULL, NULL, 1, '2025-12-05 23:13:59'),
(3, 'jason@gmail.com', NULL, '$2y$10$xO78IeJy7gWPietrD95k8u2JYh3vALOR7QHS1fYbX5VSjka4vbpry', 'jason', 'hecha', 'female', '2001-11-11', 'Marcos', NULL, NULL, NULL, 1, '2025-12-05 23:17:29'),
(4, 'qweqwe@qweqwe.com', NULL, '$2y$10$eFNrAmdj1GtcRVmjeqAP2.xgm5t.0Q9uKwOSR/2VI2uF5HLrdPnOS', 'jason', 'hecha', 'male', '1111-11-11', 'Marcos', NULL, NULL, NULL, 1, '2025-12-06 00:01:15'),
(5, 'testuser@example.com', NULL, '$2y$10$HMFzZaD.sO3bdppd7FhZ0OS58G4hEfQUICfEQBRla4JdYOYziX5Wq', 'Test', 'User', 'male', '2001-11-11', 'Marcos', NULL, NULL, NULL, 1, '2025-12-06 00:02:51'),
(6, 'testuser1@example.com', NULL, '$2y$10$0KUNxfD9L3.nBv4W2jui2uod1/F0gagQWcfDlw9aGoOyyyubYpEc.', 'Test', 'User', 'male', '2112-11-11', 'qweqwe', NULL, NULL, NULL, 1, '2025-12-06 00:04:40'),
(7, 'jasonh@gmail.com', NULL, '$2y$10$cFbQm/8kGSE1oANzZTxhqusnY4MHEoKUU6qTltAAGBWRLNZwAEe/q', 'jason', 'heehee', NULL, NULL, NULL, NULL, NULL, NULL, 1, '2025-12-06 00:19:59'),
(8, 'admin@barangay.ph', '09123456789', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Barangay', 'Admin', NULL, NULL, 'Poblacion', NULL, NULL, NULL, 1, '2025-12-06 00:52:35'),
(9, 'jasongwapo@gmail.com', NULL, '$2y$10$8Ex2jv7A7H.ap8Cl5Xu1q.xJ3fh1ssL4AW8QN7SFQCd7KCV6AtOQW', 'jason', 'gwapo', 'male', '1111-11-11', 'marcos', NULL, NULL, NULL, 1, '2025-12-06 00:57:15'),
(10, 'jason0@gmail.com', NULL, '$2y$10$oF2GcojftYloWv17bnKLquDyxVG55iepV3cTwnjs9ppFExJEQJ8XS', 'Jasonyax', 'Hehe', 'male', '2000-12-11', 'Marcos', NULL, NULL, NULL, 1, '2025-12-06 02:39:03'),
(11, 'joan@gmail.com', NULL, '$2y$10$JnX0jk14GAu./Ng6pZruTePH7G8adG8KLL7OtZttNUXtsDUMoVLp6', 'joan', 'de', 'male', '1111-11-11', 'qweqweqwe', NULL, NULL, NULL, 1, '2025-12-06 02:43:17'),
(12, 'joand@gmail.com', 'qwewe', '$2y$10$to8Qim6mVsW3TGtRViuS7OWYQWTmX6R53kk53sjyTFuS8LG1sBGqG', 'joan', 'anjo', NULL, NULL, NULL, NULL, NULL, NULL, 1, '2025-12-06 02:44:19'),
(13, 'palautogman@gmail.com', NULL, '$2y$10$VjUSYuFalqTohfzUsfHlcePZzvG7HVIObRnegxAdlIExzNApMksPG', 'Jason', 'Hechanova', 'male', '1111-12-21', 'Marcos', 'Purok 2', 'Magallanes', 'Agusan del Norte', 1, '2025-12-06 03:06:42'),
(14, 'palautogman1@gmail.com', NULL, '$2y$10$E6zLpdSFxpsIFceEArp6HeZsbZ83rY4xEBv5oRaqT262Wl4WHk47C', 'palautog', 'man', NULL, NULL, NULL, NULL, NULL, NULL, 1, '2025-12-06 03:10:07'),
(15, 'palautogman0@gmail.com', NULL, '$2y$10$sJKQKIFadMpzKmIlBO6tzewwOhlKvjNykKlBE3GwgTZH/0aBQL0aW', 'jason', 'hey', NULL, NULL, NULL, NULL, NULL, NULL, 1, '2025-12-06 08:30:57'),
(16, 'jason1@gmail.com', NULL, '$2y$10$q7VVwwjzsBkwVhO31uW1.Oq0JdCw.Hy.krvaVn0fRMKbfY3XN5.a6', 'jason', 'hechava', 'male', '2003-11-10', 'Marcos', NULL, NULL, NULL, 1, '2025-12-06 11:39:44');

-- --------------------------------------------------------

--
-- Table structure for table `user_progress`
--

CREATE TABLE `user_progress` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `module_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `completed` tinyint(1) DEFAULT 0,
  `completed_at` datetime DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_id` int(11) NOT NULL,
  `role_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`user_id`, `role_id`) VALUES
(1, 1),
(2, 4),
(3, 4),
(4, 4),
(5, 4),
(6, 2),
(6, 4),
(7, 2),
(7, 4),
(8, 1),
(9, 1),
(9, 4),
(10, 4),
(11, 4),
(12, 2),
(13, 4),
(14, 2),
(15, 2),
(16, 4);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `announcements`
--
ALTER TABLE `announcements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `published_by` (`published_by`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `farmer_user_id` (`farmer_user_id`),
  ADD KEY `scanner_user_id` (`scanner_user_id`),
  ADD KEY `training_id` (`training_id`,`farmer_user_id`,`attended_at`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `certificate_uuid` (`certificate_uuid`),
  ADD KEY `training_id` (`training_id`),
  ADD KEY `trainer_user_id` (`trainer_user_id`),
  ADD KEY `farmer_user_id` (`farmer_user_id`,`training_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `course_attempts`
--
ALTER TABLE `course_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ca_course` (`course_id`);

--
-- Indexes for table `course_certificates`
--
ALTER TABLE `course_certificates`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `certificate_uuid` (`certificate_uuid`),
  ADD KEY `course_id` (`course_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `course_enrollments`
--
ALTER TABLE `course_enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `course_id` (`course_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `course_quizzes`
--
ALTER TABLE `course_quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_cq_course` (`course_id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `owner_user_id` (`owner_user_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `training_id` (`training_id`,`farmer_user_id`),
  ADD KEY `farmer_user_id` (`farmer_user_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `farmers`
--
ALTER TABLE `farmers`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `farmer_id_code` (`farmer_id_code`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `materials`
--
ALTER TABLE `materials`
  ADD PRIMARY KEY (`id`),
  ADD KEY `training_id` (`training_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `modules`
--
ALTER TABLE `modules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `trainers`
--
ALTER TABLE `trainers`
  ADD PRIMARY KEY (`user_id`);

--
-- Indexes for table `trainings`
--
ALTER TABLE `trainings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `training_trainers`
--
ALTER TABLE `training_trainers`
  ADD PRIMARY KEY (`training_id`,`trainer_user_id`),
  ADD KEY `trainer_user_id` (`trainer_user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_progress`
--
ALTER TABLE `user_progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `module_id` (`module_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `role_id` (`role_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `announcements`
--
ALTER TABLE `announcements`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `course_attempts`
--
ALTER TABLE `course_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_certificates`
--
ALTER TABLE `course_certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_enrollments`
--
ALTER TABLE `course_enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `course_quizzes`
--
ALTER TABLE `course_quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `enrollments`
--
ALTER TABLE `enrollments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `materials`
--
ALTER TABLE `materials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `modules`
--
ALTER TABLE `modules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `trainings`
--
ALTER TABLE `trainings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `user_progress`
--
ALTER TABLE `user_progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `announcements`
--
ALTER TABLE `announcements`
  ADD CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`),
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`farmer_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `attendance_ibfk_3` FOREIGN KEY (`scanner_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `certificates`
--
ALTER TABLE `certificates`
  ADD CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`),
  ADD CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`farmer_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `certificates_ibfk_3` FOREIGN KEY (`trainer_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `course_attempts`
--
ALTER TABLE `course_attempts`
  ADD CONSTRAINT `fk_ca_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_certificates`
--
ALTER TABLE `course_certificates`
  ADD CONSTRAINT `cc_course_fk` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cc_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_enrollments`
--
ALTER TABLE `course_enrollments`
  ADD CONSTRAINT `ce_course_fk` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `ce_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `course_quizzes`
--
ALTER TABLE `course_quizzes`
  ADD CONSTRAINT `fk_cq_course` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`owner_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `enrollments`
--
ALTER TABLE `enrollments`
  ADD CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`),
  ADD CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`farmer_user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `enrollments_ibfk_3` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `farmers`
--
ALTER TABLE `farmers`
  ADD CONSTRAINT `farmers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `farmers_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `materials`
--
ALTER TABLE `materials`
  ADD CONSTRAINT `materials_ibfk_1` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`),
  ADD CONSTRAINT `materials_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `modules`
--
ALTER TABLE `modules`
  ADD CONSTRAINT `modules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `trainers`
--
ALTER TABLE `trainers`
  ADD CONSTRAINT `trainers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `trainings`
--
ALTER TABLE `trainings`
  ADD CONSTRAINT `trainings_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Constraints for table `training_trainers`
--
ALTER TABLE `training_trainers`
  ADD CONSTRAINT `training_trainers_ibfk_1` FOREIGN KEY (`training_id`) REFERENCES `trainings` (`id`),
  ADD CONSTRAINT `training_trainers_ibfk_2` FOREIGN KEY (`trainer_user_id`) REFERENCES `users` (`id`);

--
-- Constraints for table `user_progress`
--
ALTER TABLE `user_progress`
  ADD CONSTRAINT `user_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_progress_ibfk_2` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`),
  ADD CONSTRAINT `user_progress_ibfk_3` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `user_roles_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `user_roles_ibfk_2` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
