SET foreign_key_checks = 0;
SET unique_checks = 0;
-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 13, 2025 at 01:50 PM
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
-- Database: `library_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `active_sessions`
--

CREATE TABLE `active_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `last_activity` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_type` enum('student','staff') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `active_students`
--

CREATE TABLE `active_students` (
  `id` int(11) NOT NULL,
  `count` int(11) NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `active_students`
--

INSERT INTO `active_students` (`id`, `count`, `last_updated`) VALUES
(1, 500, '2025-04-30 20:43:38');

-- --------------------------------------------------------

--
-- Table structure for table `activities`
--

CREATE TABLE `activities` (
  `id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL COMMENT 'login, book_issue, book_return, reservation, etc',
  `activity_description` varchar(255) NOT NULL,
  `activity_date` datetime NOT NULL DEFAULT current_timestamp(),
  `staff_id` int(11) DEFAULT NULL COMMENT 'ID of staff who performed action',
  `student_id` int(11) DEFAULT NULL COMMENT 'ID of affected student if applicable',
  `book_id` int(11) DEFAULT NULL COMMENT 'ID of affected book if applicable',
  `ip_address` varchar(45) DEFAULT NULL,
  `additional_data` text DEFAULT NULL COMMENT 'JSON data for extra information'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `student_email` varchar(255) DEFAULT NULL,
  `book_id` int(11) DEFAULT NULL,
  `status` enum('booked','borrowed','returned') DEFAULT 'booked',
  `booked_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(255) NOT NULL,
  `edition` varchar(255) DEFAULT NULL,
  `status` varchar(255) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `department` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `title`, `author`, `edition`, `status`, `quantity`, `department`) VALUES
(1, 'The Great Gatsby', 'F. Scott Fitzgerald', '1st', 'available', 5, 'Literature'),
(2, '1984', 'George Orwell', '1st', 'available', 0, 'Literature'),
(3, 'To Kill a Mockingbird', 'Harper Lee', '2nd', 'available', 7, 'Literature'),
(4, 'A Brief History of Time', 'Stephen Hawking', '1st', 'available', 14, 'Science'),
(5, 'The Art of Computer Programming', 'Donald Knuth', '3rd', 'available', 3, 'Computer Science'),
(6, 'Clean Code', 'Robert C. Martin', '1st', 'available', 10, 'Computer Science'),
(7, 'The Catcher in the Rye', 'J.D. Salinger', '1st', 'available', 5, 'Literature'),
(8, 'The Selfish Gene', 'Richard Dawkins', '2nd', 'available', 1, 'Science'),
(9, 'Introduction to Algorithms', 'Thomas H. Cormen', '3rd', 'available', 4, 'Computer Science'),
(10, 'Pride and Prejudice', 'Jane Austen', '1st', 'available', 6, 'Literature');

-- --------------------------------------------------------

--
-- Table structure for table `borrowed_books`
--

CREATE TABLE `borrowed_books` (
  `id` int(11) NOT NULL,
  `count` int(11) NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `borrow_history`
--

CREATE TABLE `borrow_history` (
  `id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `student_email` varchar(255) NOT NULL,
  `borrowed_date` datetime NOT NULL,
  `returned_date` datetime DEFAULT NULL,
  `status` varchar(50) DEFAULT 'borrowed',
  `signature_hash` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `borrow_history`
--

INSERT INTO `borrow_history` (`id`, `book_id`, `student_email`, `borrowed_date`, `returned_date`, `status`, `signature_hash`) VALUES
(103, 6, 'musa@gmail.com', '2025-05-01 22:00:53', '2025-05-01 22:01:20', 'Returned', NULL),
(104, 6, 'musa@gmail.com', '2025-05-01 22:05:01', '2025-05-02 00:10:38', 'Returned', NULL),
(105, 8, 'musa@gmail.com', '2025-05-01 22:13:48', '2025-05-01 22:17:10', 'Returned', NULL),
(106, 8, 'musa@gmail.com', '2025-05-01 22:17:23', '2025-05-01 22:20:03', 'Returned', NULL),
(107, 4, 'musa@gmail.com', '2025-05-01 22:33:11', '2025-05-01 22:33:28', 'Returned', NULL),
(108, 9, 'musa@gmail.com', '2025-05-01 22:50:24', '2025-05-01 22:57:41', 'Returned', NULL),
(109, 6, 'musa@gmail.com', '2025-05-01 22:57:56', '2025-05-01 22:58:16', 'Returned', NULL),
(110, 8, 'anthonymzee10@gmail.com', '2025-05-01 23:00:28', '2025-05-01 23:16:10', 'Returned', NULL),
(111, 2, 'estherlornah2020@gmail.com', '2025-05-01 23:19:01', '2025-05-01 23:19:21', 'Returned', NULL),
(112, 6, 'estherlornah2020@gmail.com', '2025-05-01 23:25:44', '2025-05-01 23:28:42', 'Returned', NULL),
(113, 2, 'anthonymzee10@gmail.com', '2025-05-01 23:32:29', '2025-05-01 23:32:37', 'Returned', NULL),
(114, 2, 'juliuscharo361@gmail.com', '2025-05-01 23:32:52', '2025-05-01 23:33:01', 'Returned', NULL),
(115, 2, 'anthonymzee10@gmail.com', '2025-05-01 23:38:37', '2025-05-01 23:39:00', 'Returned', NULL),
(116, 2, 'anthonymzee10@gmail.com', '2025-05-01 23:39:11', '2025-05-01 23:39:20', 'Returned', NULL),
(117, 2, 'anthonymzee10@gmail.com', '2025-05-02 00:11:40', '2025-05-02 00:11:47', 'Returned', NULL),
(118, 2, 'anthonymzee10@gmail.com', '2025-05-02 00:11:58', '2025-05-02 00:12:04', 'Returned', NULL),
(119, 2, 'anthonymzee10@gmail.com', '2025-05-02 00:31:21', '2025-05-02 00:31:27', 'Returned', NULL),
(120, 2, 'estherlornah2020@gmail.com', '2025-05-02 17:19:34', '2025-05-02 17:35:43', 'Returned', NULL),
(121, 2, 'estherlornah2020@gmail.com', '2025-05-02 17:36:47', '2025-05-02 17:37:15', 'Returned', NULL),
(122, 6, 'estherlornah2020@gmail.com', '2025-05-02 18:34:57', '2025-05-02 18:59:47', 'Returned', NULL),
(123, 2, 'anthonymzee10@gmail.com', '2025-05-03 21:43:40', '2025-05-03 21:44:08', 'Returned', NULL),
(124, 4, 'anthonymzee10@gmail.com', '2025-05-03 21:43:54', '2025-05-03 21:44:12', 'Returned', NULL),
(125, 6, 'anthonymzee10@gmail.com', '2025-05-03 21:43:59', '2025-05-03 21:44:10', 'Returned', NULL),
(126, 9, 'anthonymzee10@gmail.com', '2025-05-03 21:44:05', '2025-05-03 21:44:15', 'Returned', NULL),
(127, 2, 'anthonymzee10@gmail.com', '2025-05-03 21:51:55', '2025-05-03 21:52:27', 'Returned', NULL),
(128, 4, 'anthonymzee10@gmail.com', '2025-05-03 21:51:59', '2025-05-03 21:52:25', 'Returned', NULL),
(129, 6, 'anthonymzee10@gmail.com', '2025-05-03 21:52:01', '2025-05-03 21:52:40', 'Returned', NULL),
(130, 9, 'anthonymzee10@gmail.com', '2025-05-03 21:52:05', '2025-05-03 21:52:38', 'Returned', NULL),
(131, 10, 'anthonymzee10@gmail.com', '2025-05-03 21:52:18', '2025-05-03 21:52:23', 'Returned', NULL),
(132, 2, 'estherlornah2020@gmail.com', '2025-05-03 22:05:12', '2025-05-03 22:16:04', 'Returned', NULL),
(133, 4, 'estherlornah2020@gmail.com', '2025-05-03 22:05:14', '2025-05-03 22:15:58', 'Returned', NULL),
(134, 6, 'estherlornah2020@gmail.com', '2025-05-03 22:05:19', '2025-05-03 22:16:00', 'Returned', NULL),
(135, 9, 'estherlornah2020@gmail.com', '2025-05-03 22:05:23', '2025-05-03 22:15:54', 'Returned', NULL),
(136, 10, 'estherlornah2020@gmail.com', '2025-05-03 22:05:29', '2025-05-03 22:15:51', 'Returned', NULL),
(137, 2, 'anthonymzee10@gmail.com', '2025-05-03 22:16:11', '2025-05-03 22:16:47', 'Returned', NULL),
(138, 4, 'anthonymzee10@gmail.com', '2025-05-03 22:16:15', '2025-05-03 22:16:51', 'Returned', NULL),
(139, 6, 'anthonymzee10@gmail.com', '2025-05-03 22:16:19', '2025-05-03 22:16:49', 'Returned', NULL),
(140, 2, 'anthonymzee10@gmail.com', '2025-05-03 22:16:57', '2025-05-03 22:17:05', 'Returned', NULL),
(141, 2, 'anthonymzee10@gmail.com', '2025-05-04 16:51:08', NULL, 'Issued', NULL),
(142, 4, 'anthonymzee10@gmail.com', '2025-05-04 16:51:14', NULL, 'Issued', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `student_email` varchar(255) DEFAULT NULL,
  `book_id` int(11) DEFAULT NULL,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `student_email`, `book_id`, `added_at`) VALUES
(1, 'Student@2025', 2, '2025-04-26 04:50:41'),
(2, 'Student@2025', 10, '2025-04-26 04:51:09'),
(3, 'Amani@2025', 1, '2025-04-26 14:05:24'),
(4, 'Amani@2025', 6, '2025-04-26 14:05:28'),
(81, 'faith@gmail.com', 2, '2025-04-28 23:58:27'),
(82, 'faith@gmail.com', 4, '2025-04-28 23:58:38'),
(83, 'faith@gmail.com', 6, '2025-04-28 23:58:38'),
(84, 'musa@gmail.com', 2, '2025-04-29 17:50:05'),
(85, 'musa@gmail.com', 4, '2025-04-29 17:50:14'),
(86, 'musa@gmail.com', 6, '2025-04-29 17:50:14'),
(96, 'ECO/2262/20', 4, '2025-04-29 21:46:11'),
(101, 'BBM/2000/20', 5, '2025-05-01 22:00:29'),
(102, 'BBM/2000/20', 4, '2025-05-03 21:57:38');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `message` text NOT NULL,
  `staff_email` varchar(255) NOT NULL,
  `submitted_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`id`, `name`, `email`, `phone`, `message`, `staff_email`, `submitted_at`) VALUES
(11, 'Afrikenya Research', 'afretef@gmail.com', '0711111111', 'my name is Amani John Tsuma', 'booker.library.staff@gmail.com', '2025-05-01 23:11:03'),
(12, 'Afrikenya Research', 'afretef@gmail.com', '0711111111', 'my name is Amani John Tsuma', 'booker.library@gmail.com', '2025-05-02 00:23:40'),
(13, 'Meshack Oramo', 'meshackokoth2019@gmail.com', '0746819174', 'hello i need a job in your library', 'booker.library@gmail.com', '2025-05-03 19:23:42'),
(14, 'Meshack Oramo', 'meshackokoth2019@gmail.com', '0746819174', 'hello i need a job in your library', 'booker.library@gmail.com', '2025-05-03 19:58:27');

-- --------------------------------------------------------

--
-- Table structure for table `contact_message_replies`
--

CREATE TABLE `contact_message_replies` (
  `id` int(11) NOT NULL,
  `contact_message_id` int(11) NOT NULL,
  `reply_message` text NOT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `replied_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contact_message_replies`
--

INSERT INTO `contact_message_replies` (`id`, `contact_message_id`, `reply_message`, `staff_id`, `replied_at`) VALUES
(1, 13, 'hello Oramo what job', 1, '2025-05-03 19:29:40'),
(2, 13, 'hello Oramo what job', 1, '2025-05-03 19:35:56'),
(3, 12, 'what is it', 1, '2025-05-03 19:55:16');

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `id` int(11) NOT NULL,
  `parent_feedback_id` int(11) DEFAULT NULL,
  `full_name` varchar(255) NOT NULL,
  `registration_no` varchar(50) NOT NULL,
  `feedback_message` text NOT NULL,
  `replied_at` timestamp NULL DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `student_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `message` text NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_staff_only` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback`
--

INSERT INTO `feedback` (`id`, `parent_feedback_id`, `full_name`, `registration_no`, `feedback_message`, `replied_at`, `staff_id`, `student_id`, `created_at`, `message`, `submitted_at`, `is_staff_only`) VALUES
(104, NULL, 'Faith Wanjiru', 'ECO/2262/20', '', NULL, NULL, 0, '2025-05-02 22:19:28', 'Library', '2025-05-02 22:19:28', 0),
(106, NULL, 'Faith Wanjiru', 'ECO/2262/20', '', NULL, NULL, 0, '2025-05-02 22:20:31', 'Library', '2025-05-02 22:20:31', 0),
(108, NULL, 'Staff', 'ECO/2262/20', '', NULL, 1, 0, '2025-05-02 22:30:18', 'you are reminded to', '2025-05-02 22:30:18', 0),
(111, NULL, 'Staff', 'ICT/1711/22', '', NULL, 1, 0, '2025-05-02 23:39:43', 'kisumu', '2025-05-02 23:39:43', 0),
(112, NULL, 'Esther Lornah', 'ICT/1711/22', '', NULL, NULL, 0, '2025-05-02 23:40:58', 'what', '2025-05-02 23:40:58', 0),
(113, NULL, 'Esther Lornah', 'ICT/1711/22', '', NULL, NULL, 0, '2025-05-02 23:44:21', 'what is it now', '2025-05-02 23:44:21', 0),
(114, NULL, 'Esther Lornah', 'ICT/1711/22', '', NULL, NULL, 0, '2025-05-02 23:51:33', 'what is it now', '2025-05-02 23:51:33', 0),
(115, NULL, 'Musa Kalu', 'BBM/2000/20', '', NULL, NULL, 0, '2025-05-03 11:20:03', 'my name is musa a 1st year', '2025-05-03 11:20:03', 0),
(117, NULL, 'Musa Kalu', 'BBM/2000/20', '', NULL, NULL, 0, '2025-05-03 12:45:18', 'heyooo', '2025-05-03 12:45:18', 0),
(118, NULL, 'Musa Kalu', 'BBM/2000/20', '', NULL, NULL, 0, '2025-05-03 12:53:38', 'you', '2025-05-03 12:53:38', 0),
(119, NULL, 'Musa Kalu', 'BBM/2000/20', '', NULL, NULL, 0, '2025-05-03 13:16:34', 'kibonzo ni wewe', '2025-05-03 13:16:34', 0),
(120, NULL, 'Musa Kalu', 'BBM/2000/20', '', NULL, NULL, 0, '2025-05-03 16:11:03', 'oe power rada', '2025-05-03 16:11:03', 0);

-- --------------------------------------------------------

--
-- Table structure for table `feedback_replies`
--

CREATE TABLE `feedback_replies` (
  `id` int(11) NOT NULL,
  `feedback_id` int(11) NOT NULL,
  `staff_id` varchar(255) NOT NULL,
  `reply_message` text NOT NULL,
  `replied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_staff_only` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `feedback_replies`
--

INSERT INTO `feedback_replies` (`id`, `feedback_id`, `staff_id`, `reply_message`, `replied_at`, `is_staff_only`) VALUES
(27, 104, '1', 'which one', '2025-05-02 22:20:05', 0),
(28, 104, '1', 'iiiish', '2025-05-02 22:59:01', 0),
(29, 111, '1', 'nothing', '2025-05-02 23:44:47', 0),
(30, 114, '1', 'fine', '2025-05-02 23:58:52', 0),
(31, 114, '1', 'today is frinday or what', '2025-05-03 00:09:15', 0),
(32, 115, '1', 'yes mr musa vipi ukoje', '2025-05-03 11:20:25', 0),
(33, 115, '1', 'kalu', '2025-05-03 11:32:16', 0),
(34, 114, '1', 'you', '2025-05-03 11:33:31', 0),
(35, 115, '1', 'ddddd', '2025-05-03 12:21:23', 0),
(36, 115, '0', 'how is it', '2025-05-03 12:25:23', 0),
(37, 115, '0', 'how is it', '2025-05-03 12:25:37', 0),
(38, 115, '1', 'heyeyey', '2025-05-03 12:37:12', 0),
(39, 117, '1', 'yes ukoje mzee', '2025-05-03 12:45:33', 0),
(40, 118, '1', 'me what', '2025-05-03 12:53:52', 0),
(41, 118, '1', 'kibonzo', '2025-05-03 13:04:52', 0),
(42, 119, '1', 'ni wewe', '2025-05-03 13:23:33', 0),
(43, 119, '1', '.....', '2025-05-03 14:06:10', 0),
(44, 108, '1', 'wewe nawe ni nini', '2025-05-03 14:06:45', 0),
(45, 114, '1', 'kuja bana', '2025-05-03 14:10:56', 0),
(46, 120, '1', 'yoo unasemaje kibonzo', '2025-05-03 16:11:31', 0);

-- --------------------------------------------------------

--
-- Table structure for table `issued_books`
--

CREATE TABLE `issued_books` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `issue_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `source` enum('bookings','manual') NOT NULL DEFAULT 'manual',
  `issued_via_booking` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `issued_books`
--

INSERT INTO `issued_books` (`id`, `student_id`, `book_id`, `issue_date`, `return_date`, `source`, `issued_via_booking`) VALUES
(65, 1, 4, '2025-05-01', '2025-05-01', 'manual', 0),
(67, 1, 9, '2025-05-01', '2025-05-01', 'manual', 0),
(68, 1, 6, '2025-05-01', '2025-05-01', 'manual', 0),
(69, 3, 8, '2025-05-01', '2025-05-01', 'manual', 0),
(70, 4, 2, '2025-05-01', '2025-05-01', 'manual', 0),
(71, 4, 6, '2025-05-01', '2025-05-01', 'manual', 0),
(72, 3, 2, '2025-05-01', '2025-05-01', 'manual', 0),
(74, 3, 2, '2025-05-01', '2025-05-01', 'manual', 0),
(75, 3, 2, '2025-05-01', '2025-05-01', 'manual', 0),
(76, 1, 4, '2025-05-02', '2025-05-02', 'bookings', 1),
(77, 3, 2, '2025-05-02', '2025-05-02', 'manual', 0),
(78, 3, 2, '2025-05-02', '2025-05-02', 'manual', 0),
(79, 1, 4, '2025-05-02', '2025-05-02', 'bookings', 1),
(80, 1, 2, '2025-05-02', '2025-05-02', 'bookings', 1),
(81, 3, 2, '2025-05-02', '2025-05-02', 'manual', 0),
(82, 1, 2, '2025-05-02', '2025-05-02', 'bookings', 1),
(83, 1, 2, '2025-05-02', '2025-05-02', 'bookings', 1),
(84, 1, 4, '2025-05-02', '2025-05-02', 'bookings', 1),
(85, 4, 2, '2025-05-02', '2025-05-02', 'manual', 0),
(86, 1, 4, '2025-05-02', '2025-05-02', 'bookings', 1),
(87, 4, 2, '2025-05-02', '2025-05-02', 'manual', 0),
(88, 4, 4, '2025-05-02', '2025-05-02', 'bookings', 1),
(89, 4, 4, '2025-05-02', '2025-05-02', 'bookings', 1),
(90, 1, 2, '2025-05-02', '2025-05-02', 'bookings', 1),
(91, 1, 2, '2025-05-02', '2025-05-02', 'bookings', 1),
(92, 1, 2, '2025-05-02', '2025-05-02', 'bookings', 1),
(93, 4, 2, '2025-05-02', '2025-05-02', 'bookings', 1),
(94, 4, 6, '2025-05-02', '2025-05-02', 'manual', 0),
(97, 1, 6, '2025-05-03', '2025-05-03', 'bookings', 1),
(98, 1, 10, '2025-05-03', '2025-05-04', 'bookings', 1),
(99, 1, 9, '2025-05-03', '2025-05-04', 'bookings', 1),
(100, 1, 4, '2025-05-03', '2025-05-04', 'bookings', 1),
(101, 1, 2, '2025-05-03', '2025-05-04', 'bookings', 1),
(102, 3, 2, '2025-05-03', '2025-05-03', 'manual', 0),
(103, 3, 4, '2025-05-03', '2025-05-03', 'manual', 0),
(104, 3, 6, '2025-05-03', '2025-05-03', 'manual', 0),
(105, 3, 9, '2025-05-03', '2025-05-03', 'manual', 0),
(106, 3, 2, '2025-05-03', '2025-05-03', 'manual', 0),
(107, 3, 4, '2025-05-03', '2025-05-03', 'manual', 0),
(108, 3, 6, '2025-05-03', '2025-05-03', 'manual', 0),
(109, 3, 9, '2025-05-03', '2025-05-03', 'manual', 0),
(110, 3, 10, '2025-05-03', '2025-05-03', 'manual', 0),
(111, 4, 2, '2025-05-03', '2025-05-03', 'manual', 0),
(112, 4, 4, '2025-05-03', '2025-05-03', 'manual', 0),
(113, 4, 6, '2025-05-03', '2025-05-03', 'manual', 0),
(114, 4, 9, '2025-05-03', '2025-05-03', 'manual', 0),
(115, 4, 10, '2025-05-03', '2025-05-03', 'manual', 0),
(116, 3, 2, '2025-05-03', '2025-05-03', 'manual', 0),
(117, 3, 4, '2025-05-03', '2025-05-03', 'manual', 0),
(118, 3, 6, '2025-05-03', '2025-05-03', 'manual', 0),
(119, 3, 2, '2025-05-03', '2025-05-03', 'manual', 0),
(120, 3, 2, '2025-05-04', NULL, 'manual', 0),
(121, 3, 4, '2025-05-04', NULL, 'manual', 0);

-- --------------------------------------------------------

--
-- Table structure for table `library_stats`
--

CREATE TABLE `library_stats` (
  `id` int(11) NOT NULL,
  `stat_name` varchar(50) NOT NULL,
  `stat_value` int(11) NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `library_stats`
--

INSERT INTO `library_stats` (`id`, `stat_name`, `stat_value`, `last_updated`) VALUES
(1, 'Total Books', 51, '2025-04-26 13:11:27'),
(2, 'Borrowed Books', 0, '2025-04-26 13:11:27'),
(3, 'Active Students', 1, '2025-04-26 13:11:27'),
(4, 'Overdue Returns', 0, '2025-04-26 13:11:27');

-- --------------------------------------------------------

--
-- Table structure for table `overdue_returns`
--

CREATE TABLE `overdue_returns` (
  `id` int(11) NOT NULL,
  `count` int(11) NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `overdue_returns`
--

INSERT INTO `overdue_returns` (`id`, `count`, `last_updated`) VALUES
(1, 25, '2025-04-30 20:43:38');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `student_email` varchar(255) NOT NULL,
  `book_id` int(11) NOT NULL,
  `status` varchar(50) DEFAULT 'Booked',
  `rejected_at` datetime DEFAULT NULL,
  `returned_at` datetime DEFAULT NULL,
  `reservation_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `student_name`, `student_email`, `book_id`, `status`, `rejected_at`, `returned_at`, `reservation_date`) VALUES
(160, 'Esther Lornah', 'estherlornah2020@gmail.com', 4, 'Returned', NULL, '2025-05-02 20:38:12', '2025-05-02 17:37:38'),
(161, 'Esther Lornah', 'estherlornah2020@gmail.com', 4, 'Returned', NULL, '2025-05-02 20:59:20', '2025-05-02 17:38:24'),
(166, 'Esther Lornah', 'estherlornah2020@gmail.com', 2, 'Returned', NULL, '2025-05-02 21:59:38', '2025-05-02 18:33:33'),
(167, 'Julius Charo', 'juliuscharo361@gmail.com', 4, 'Returned', NULL, '2025-05-02 21:48:00', '2025-05-02 18:47:23'),
(168, 'Julius Charo', 'juliuscharo361@gmail.com', 6, 'Returned', NULL, '2025-05-02 21:48:44', '2025-05-02 18:48:18'),
(173, 'Musa Kalu', 'musa@gmail.com', 6, 'Rejected', '2025-05-03 19:08:46', NULL, '2025-05-03 16:08:40');

-- --------------------------------------------------------

--
-- Table structure for table `resources`
--

CREATE TABLE `resources` (
  `id` int(11) NOT NULL,
  `resource_type` enum('notes','past_papers','novels','videos') NOT NULL,
  `title` varchar(255) NOT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `uploaded_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resources`
--

INSERT INTO `resources` (`id`, `resource_type`, `title`, `file_path`, `video_url`, `uploaded_at`, `uploaded_by`) VALUES
(3, 'past_papers', 'Economics', 'resources/past_papers/1746396461_ECF 121 CAT.pdf', NULL, '2025-05-04 22:07:41', 0),
(5, 'notes', 'Research Paper', 'resources/notes/1746396541_Financial Markets.pdf', NULL, '2025-05-04 22:09:01', 0);

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`id`, `first_name`, `last_name`, `email`, `phone`, `role`) VALUES
(1, 'Amani', 'John', 'amanijohntsuma1@gmail.com', '0715896449', 'Librarian');

-- --------------------------------------------------------

--
-- Table structure for table `staff_reminders`
--

CREATE TABLE `staff_reminders` (
  `id` int(11) NOT NULL,
  `student_reg_no` varchar(50) NOT NULL,
  `staff_id` int(11) NOT NULL,
  `reminder_message` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_reminders`
--

INSERT INTO `staff_reminders` (`id`, `student_reg_no`, `staff_id`, `reminder_message`, `created_at`) VALUES
(1, 'BBM/2000/20', 1, 'return your book', '2025-05-02 16:57:18'),
(3, 'ICT/1711/22', 1, 'return book', '2025-05-02 21:02:06'),
(6, 'FE/2591/20', 1, 'fitifiti', '2025-05-02 23:34:32'),
(7, 'FE/2591/20', 1, 'no books', '2025-05-02 23:41:25'),
(20, 'ECO/2262/20', 1, 'pick this book', '2025-05-03 01:54:00'),
(22, 'ICT/1711/22', 1, 'dont dont', '2025-05-03 01:59:52'),
(28, 'ECO/2262/20', 1, 'mombasa', '2025-05-03 02:16:12'),
(32, 'ECO/2262/20', 1, 'mombasa', '2025-05-03 02:37:34'),
(33, 'ICT/1711/22', 1, 'bring your assignment now', '2025-05-03 02:40:28'),
(34, 'BBM/2000/20', 1, 'Mr. Musa come pick your book', '2025-05-03 14:16:42'),
(35, 'BBM/2000/20', 1, 'kesho bana', '2025-05-03 17:07:11');

-- --------------------------------------------------------

--
-- Table structure for table `staff_users`
--

CREATE TABLE `staff_users` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) DEFAULT 'librarian'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff_users`
--

INSERT INTO `staff_users` (`id`, `first_name`, `last_name`, `email`, `phone`, `password`, `role`) VALUES
(1, 'Amani', 'Tsuma', 'amanijohntsuma1@gmail.com', '0715896449', 'Amani@2025', 'librarian'),
(2, 'Laventa', 'Imali', 'laventaimali10@gmail.com', NULL, 'Imali@2025', 'admin');

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `registration_no` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `first_name`, `last_name`, `registration_no`, `email`, `phone`, `created_at`) VALUES
(1, 'Musa', 'Kalu', 'BBM/2000/20', 'musa@gmail.com', '0712123412', '2025-04-30 21:49:45'),
(2, 'Faith', 'Wanjiru', 'ECO/2262/20', 'faith@gmail.com', '0745649149', '2025-04-30 21:49:45'),
(3, 'Anthony', 'Mzee', 'HRM/1017/23', 'anthonymzee10@gmail.com', '0701234567', '2025-04-30 21:49:45'),
(4, 'Esther', 'Lornah', 'ICT/1711/22', 'estherlornah2020@gmail.com', '0793751238', '2025-04-30 21:49:45'),
(5, 'Michael', 'Kiguta', 'PPM/14/17', 'michaelnganga792@gmail.com', '0707427460', '2025-04-30 21:49:45'),
(16, 'Mary ', 'Gathaiya', 'BBM/2262/20', 'faithwanjirugathaiya@gmail.com', '0711121315', '2025-05-03 14:11:51'),
(19, 'Zabibu John', 'Tsuma', 'ICT/2262/20', 'zabibu@gmail.com', '0743627627', '2025-05-03 14:22:48'),
(20, 'Moi ', 'University', 'MOI/2262/20', 'moi@gmail.com', '0715657622', '2025-05-03 14:25:32');

-- --------------------------------------------------------

--
-- Table structure for table `student_feedback_replies`
--

CREATE TABLE `student_feedback_replies` (
  `id` int(11) NOT NULL,
  `feedback_id` int(11) NOT NULL,
  `student_reg_no` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `reply_message` text NOT NULL,
  `replied_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_feedback_replies`
--

INSERT INTO `student_feedback_replies` (`id`, `feedback_id`, `student_reg_no`, `reply_message`, `replied_at`) VALUES
(1, 115, 'BBM/2000/20', 'vipi amani', '2025-05-03 15:37:26'),
(2, 115, 'BBM/2000/20', 'vipi nae', '2025-05-03 15:44:10');

-- --------------------------------------------------------

--
-- Table structure for table `system_settings`
--

CREATE TABLE `system_settings` (
  `id` int(11) NOT NULL,
  `site_name` varchar(255) NOT NULL,
  `library_hours` varchar(255) NOT NULL,
  `max_borrow_days` int(11) NOT NULL,
  `fine_per_day` decimal(10,2) NOT NULL,
  `max_reservations` int(11) NOT NULL DEFAULT 5
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `system_settings`
--

INSERT INTO `system_settings` (`id`, `site_name`, `library_hours`, `max_borrow_days`, `fine_per_day`, `max_reservations`) VALUES
(1, 'Booker Library', '9 AM - 6 PM', 7, 100.00, 4);

-- --------------------------------------------------------

--
-- Table structure for table `total_books`
--

CREATE TABLE `total_books` (
  `id` int(11) NOT NULL,
  `count` int(11) NOT NULL,
  `last_updated` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `total_books`
--

INSERT INTO `total_books` (`id`, `count`, `last_updated`) VALUES
(1, 1200, '2025-04-30 20:43:38');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `registration_no` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`first_name`, `last_name`, `registration_no`, `email`, `phone`, `password`) VALUES
('Musa', 'Kalu', 'BBM/2000/20', 'musa@gmail.com', '0712123412', 'Musa@2025'),
('Mary', 'Gathaiya', 'BBM/2262/20', 'faithwanjirugathaiya@gmail.com', '0711121315', 'Mary@2025'),
('Faith', 'Wanjiru', 'ECO/2262/20', 'faith@gmail.com', '0745649149', 'Faith@2025'),
('Anthony', 'Mzee', 'HRM/1017/23', 'anthonymzee10@gmail.com', '0701234567', 'Tony@2025'),
('Esther', 'Lornah', 'ICT/1711/22', 'estherlornah2020@gmail.com', '0793751238', 'Esther@2025'),
('Michael', 'Kiguta', 'PPM/14/17', 'michaelnganga792@gmail.com', '0707427460', '0707427460');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `active_sessions`
--
ALTER TABLE `active_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_user` (`user_id`,`user_type`);

--
-- Indexes for table `active_students`
--
ALTER TABLE `active_students`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `activities`
--
ALTER TABLE `activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `activity_date` (`activity_date`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `activity_type` (`activity_type`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `borrowed_books`
--
ALTER TABLE `borrowed_books`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `borrow_history`
--
ALTER TABLE `borrow_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_borrow` (`book_id`,`student_email`,`borrowed_date`),
  ADD UNIQUE KEY `signature_hash` (`signature_hash`),
  ADD KEY `idx_student_email` (`student_email`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `contact_message_replies`
--
ALTER TABLE `contact_message_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `contact_message_id` (`contact_message_id`),
  ADD KEY `staff_id` (`staff_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_feedback_id` (`parent_feedback_id`),
  ADD KEY `FK_staff_id` (`staff_id`);

--
-- Indexes for table `feedback_replies`
--
ALTER TABLE `feedback_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `feedback_id` (`feedback_id`);

--
-- Indexes for table `issued_books`
--
ALTER TABLE `issued_books`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `library_stats`
--
ALTER TABLE `library_stats`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `stat_name` (`stat_name`);

--
-- Indexes for table `overdue_returns`
--
ALTER TABLE `overdue_returns`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `resources`
--
ALTER TABLE `resources`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `staff_reminders`
--
ALTER TABLE `staff_reminders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `staff_id` (`staff_id`),
  ADD KEY `student_reg_no` (`student_reg_no`);

--
-- Indexes for table `staff_users`
--
ALTER TABLE `staff_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `registration_no` (`registration_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `student_feedback_replies`
--
ALTER TABLE `student_feedback_replies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `feedback_id` (`feedback_id`);

--
-- Indexes for table `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `total_books`
--
ALTER TABLE `total_books`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD UNIQUE KEY `registration_no` (`registration_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `active_sessions`
--
ALTER TABLE `active_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `active_students`
--
ALTER TABLE `active_students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `activities`
--
ALTER TABLE `activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `borrowed_books`
--
ALTER TABLE `borrowed_books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `borrow_history`
--
ALTER TABLE `borrow_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=143;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=103;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `contact_message_replies`
--
ALTER TABLE `contact_message_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=121;

--
-- AUTO_INCREMENT for table `feedback_replies`
--
ALTER TABLE `feedback_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=48;

--
-- AUTO_INCREMENT for table `issued_books`
--
ALTER TABLE `issued_books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=122;

--
-- AUTO_INCREMENT for table `library_stats`
--
ALTER TABLE `library_stats`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `overdue_returns`
--
ALTER TABLE `overdue_returns`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=225;

--
-- AUTO_INCREMENT for table `resources`
--
ALTER TABLE `resources`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `staff_reminders`
--
ALTER TABLE `staff_reminders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `staff_users`
--
ALTER TABLE `staff_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `student_feedback_replies`
--
ALTER TABLE `student_feedback_replies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `total_books`
--
ALTER TABLE `total_books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `borrow_history`
--
ALTER TABLE `borrow_history`
  ADD CONSTRAINT `borrow_history_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`);

--
-- Constraints for table `contact_message_replies`
--
ALTER TABLE `contact_message_replies`
  ADD CONSTRAINT `contact_message_replies_ibfk_1` FOREIGN KEY (`contact_message_id`) REFERENCES `contact_messages` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `contact_message_replies_ibfk_2` FOREIGN KEY (`staff_id`) REFERENCES `staff_users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `feedback`
--
ALTER TABLE `feedback`
  ADD CONSTRAINT `FK_staff_id` FOREIGN KEY (`staff_id`) REFERENCES `staff_users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`parent_feedback_id`) REFERENCES `feedback` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `feedback_replies`
--
ALTER TABLE `feedback_replies`
  ADD CONSTRAINT `feedback_replies_ibfk_1` FOREIGN KEY (`feedback_id`) REFERENCES `feedback` (`id`);

--
-- Constraints for table `issued_books`
--
ALTER TABLE `issued_books`
  ADD CONSTRAINT `issued_books_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `issued_books_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`);

--
-- Constraints for table `staff_reminders`
--
ALTER TABLE `staff_reminders`
  ADD CONSTRAINT `staff_reminders_ibfk_1` FOREIGN KEY (`staff_id`) REFERENCES `staff_users` (`id`),
  ADD CONSTRAINT `staff_reminders_ibfk_2` FOREIGN KEY (`student_reg_no`) REFERENCES `users` (`registration_no`);

--
-- Constraints for table `student_feedback_replies`
--
ALTER TABLE `student_feedback_replies`
  ADD CONSTRAINT `student_feedback_replies_ibfk_1` FOREIGN KEY (`feedback_id`) REFERENCES `feedback` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_students_registration_no` FOREIGN KEY (`registration_no`) REFERENCES `students` (`registration_no`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
