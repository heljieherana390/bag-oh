-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 25, 2026 at 10:00 AM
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
-- Database: `ecotrade_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `account_verifications`
--

CREATE TABLE `account_verifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `code_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `account_verifications`
--

INSERT INTO `account_verifications` (`id`, `user_id`, `code_hash`, `expires_at`, `created_at`) VALUES
(1, 6, '$2y$10$ku0nc2cvic7GEo6OtmQ5ouTO5g6SpTDwpMXTgv2kFbDGZIDCwgYeS', '2026-08-21 15:05:27', '2026-08-21 12:50:27'),
(3, 8, '$2y$10$hsLcrddyBYmJgY4pl0z0DOcgwGUUlZ/Y19Rx0mxd96wsHUcrwIgT.', '2026-08-21 15:10:53', '2026-08-21 12:55:53'),
(4, 9, '$2y$10$c3UNSBeqazyyWwia6N2Ovue8qszkr3MKWqkYzd7QCRGZhY175hJdK', '2026-08-21 15:13:29', '2026-08-21 12:58:29'),
(5, 10, '$2y$10$3uT4wpnTehlJjdatrXfytebCTRQ91mKLcK/75NMIiqKSfgpvE47JO', '2026-08-21 15:14:15', '2026-08-21 12:59:15'),
(6, 11, '$2y$10$HoTtdQbkKiMvunE02SMNaeSZv36Rsyi5PaI2Kl2RY56iSCpVFGsWO', '2026-08-21 15:16:38', '2026-08-21 13:01:38'),
(7, 12, '$2y$10$0f4DNrRIicvKQprtJU8FBeQT2n1kuen8N9LjtCxnVE4UbY0DKQqgy', '2026-08-21 15:19:11', '2026-08-21 13:04:11'),
(8, 13, '$2y$10$OJmGr8wr3ugrI5wFWvQhweIlv/SrpYA4F53ZXA6PxIY1JrTdQv5E2', '2026-08-21 15:21:45', '2026-08-21 13:06:45'),
(9, 14, '$2y$10$/aq0KosTYFBeGBZ9uOb2aeTlrXwpQUf6DLBjbhtEAJ3xb10L3DE3C', '2026-08-21 15:42:38', '2026-08-21 13:27:38'),
(10, 15, '$2y$10$X/0dXne5LvDy51fF6KD6cOASocrnlqsjTpSGW2k7Lt9A9YgWJ91tW', '2026-08-21 15:42:56', '2026-08-21 13:27:56'),
(11, 3, '$2y$10$Vui9tbhCKfD6RJLaCgTcCeIbHcX6dQOhM58Qcq9FWZKjtsB1a0LFy', '2026-08-21 15:45:09', '2026-08-21 13:30:09');

-- --------------------------------------------------------

--
-- Table structure for table `admin_items`
--

CREATE TABLE `admin_items` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL DEFAULT 0.00,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_items`
--

INSERT INTO `admin_items` (`id`, `item_name`, `category`, `price_per_kg`, `archived_at`, `created_at`) VALUES
(1, 'plastic', 'plastic', 12.00, NULL, '2026-08-21 17:45:18'),
(2, 'metal', 'metal', 30.00, NULL, '2026-08-21 18:05:19'),
(3, 'kartoon', 'paper', 30.00, NULL, '2026-08-22 04:37:13');

-- --------------------------------------------------------

--
-- Table structure for table `archived_waste_items`
--

CREATE TABLE `archived_waste_items` (
  `id` int(11) NOT NULL,
  `original_item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `archived_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `community_ratings`
--

CREATE TABLE `community_ratings` (
  `id` int(11) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `reviewer_name` varchar(100) DEFAULT '',
  `comment` varchar(500) DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `community_ratings`
--

INSERT INTO `community_ratings` (`id`, `rating`, `reviewer_name`, `comment`, `created_at`) VALUES
(1, 5, 'sadas', 'dsfsdf', '2026-08-22 06:34:11'),
(2, 5, 'sadas', 'dansdkadka', '2026-08-25 04:25:56');

-- --------------------------------------------------------

--
-- Table structure for table `junk_shops`
--

CREATE TABLE `junk_shops` (
  `id` int(11) NOT NULL,
  `owner_user_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `address` varchar(255) NOT NULL,
  `phone` varchar(80) NOT NULL,
  `hours` varchar(120) NOT NULL,
  `status` varchar(80) NOT NULL DEFAULT 'Open',
  `approval_status` varchar(40) NOT NULL DEFAULT 'Approved',
  `business_permit_no` varchar(120) DEFAULT '',
  `valid_id_type` varchar(120) DEFAULT '',
  `valid_id_no` varchar(120) DEFAULT '',
  `registration_no` varchar(120) DEFAULT '',
  `lat` decimal(10,7) NOT NULL,
  `lng` decimal(10,7) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `junk_shops`
--

INSERT INTO `junk_shops` (`id`, `owner_user_id`, `name`, `address`, `phone`, `hours`, `status`, `approval_status`, `business_permit_no`, `valid_id_type`, `valid_id_no`, `registration_no`, `lat`, `lng`, `created_at`) VALUES
(4, 5, 'Jankshop', 'MacArthur Highway, Matina, 74-A Matina Crossing, Talomo District, Davao City, Davao Region, 8000, Philippines', '121141414', 'Mon-Sat, 8:00 AM - 5:00 PM', 'Open', 'Approved', '1214214', 'National ID', '14141414', '141414', 7.0618821, 125.5936507, '2026-05-03 12:32:44'),
(5, 16, 'patotoya', 'Moeses Street, South Villa Heights II, Escuela, Catalunan Grande, Talomo District, Davao City, Davao Region, 8000, Philippines', '0930544703', 'Mon-Fri, 9:00 AM - 6:00 PM', 'Open', 'Approved', '12345', 'National ID', '123456', '1234', 7.0811381, 125.5424697, '2026-08-21 13:47:30'),
(6, 17, 'james', 'Catalunan Grande Road, Stone Rock Village, Escuela, Catalunan Grande, Talomo District, Davao City, Davao Region, 8000, Philippines', '09758642783', 'Mon-Fri, 9:00 AM - 6:00 PM', 'Open', 'Approved', '4321', 'National ID', '4321', '54321', 7.0815015, 125.5419550, '2026-08-21 13:49:13'),
(7, 18, 'adan hub', 'San Rafael Street, Skyline 1, Bula, Catalunan Grande, Talomo District, Davao City, Davao Region, 8000, Philippines', '114000000000004', 'Mon-Sat, 8:00 AM - 5:00 PM', 'Open', 'Approved', '1234', 'National ID', '1234', '1234', 7.0789847, 125.5495038, '2026-08-21 14:06:17'),
(8, 19, 'iloys', 'Catalunan Grande Road, Stone Rock Village, Escuela, Catalunan Grande, Talomo District, Davao City, Davao Region, 8000, Philippines', '1797919', 'Mon-Fri, 9:00 AM - 6:00 PM', 'Open', 'Approved', '1234', 'National ID', '1234', '1234', 7.0815016, 125.5419978, '2026-08-21 14:17:10'),
(9, 20, 'mokmoy oh', 'Davao-Bukidnon Road, Purok 5, Upper Lacson, Lacson, Calinan District, Davao City, Davao Region, 8000, Philippines', '0974961148', 'Mon-Sat, 8:00 AM - 6:00 PM', 'Open', 'Approved', '1234', 'National ID', '1234', '1234', 7.2153624, 125.4249915, '2026-08-22 06:46:51'),
(10, 21, 'toks', 'Purok 5, Upper Lacson, Lacson, Calinan District, Davao City, Davao Region, 8000, Philippines', '169197575', 'Mon-Sat, 8:00 AM - 5:00 PM', 'Open', 'Approved', '1234', 'Passport', '1234', '1234', 7.2184175, 125.4265421, '2026-08-22 06:56:25'),
(11, 23, 'Ikaw shop', 'Davao-Bukidnon Road, Purok 5, Upper Lacson, Lacson, Calinan District, Davao City, Davao Region, 8000, Philippines', '647977', 'Mon-Fri, 8:00 AM - 5:00 PM', 'Open', 'Approved', '1234', 'Driver\'s License', '1234', '1234', 7.2139663, 125.4307162, '2026-08-25 03:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `recipient_role` varchar(40) NOT NULL,
  `recipient_user_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT '',
  `report_id` int(11) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `recipient_role`, `recipient_user_id`, `title`, `message`, `link`, `report_id`, `is_read`, `created_at`) VALUES
(1, 'admin', NULL, 'New owner account pending', 'test owner registered Jankshop and is waiting for admin approval.', 'admin.php?page=users', NULL, 1, '2026-05-03 12:32:44'),
(2, 'owner', 5, 'Owner account approved', 'Your owner account has been approved. You can now log in to the owner portal.', 'owner-login.php', NULL, 0, '2026-05-03 12:33:35'),
(3, 'owner', 5, 'New transaction request', 'TestUser sent a Plastic transaction request to Jankshop. Open Transactions to accept or decline it.', 'owner.php?page=transactions&focus_transaction=3#transaction-3', NULL, 0, '2026-08-21 11:56:08'),
(4, 'admin', NULL, 'New owner account pending', 'haha registered patotoya and is waiting for admin approval.', 'pages/admin.php?page=users', NULL, 1, '2026-08-21 13:47:30'),
(5, 'admin', NULL, 'New owner account pending', 'mao registered james and is waiting for admin approval.', 'pages/admin.php?page=users', NULL, 1, '2026-08-21 13:49:13'),
(6, 'owner', 17, 'Owner account approved', 'Your owner account was approved by the admin.', '/eco/auth/owner-login.php?success=Your+owner+account+was+approved+by+the+admin.', NULL, 0, '2026-08-21 14:04:10'),
(7, 'admin', NULL, 'New owner account pending', 'adan registered adan hub and is waiting for admin approval.', 'pages/admin.php?page=users', NULL, 1, '2026-08-21 14:06:17'),
(8, 'owner', 18, 'Owner account approved', 'Your owner account was approved by the admin.', '/eco/auth/owner-login.php?success=Your+owner+account+was+approved+by+the+admin.', NULL, 1, '2026-08-21 14:09:55'),
(9, 'owner', 16, 'Owner account approved', 'Your owner account was approved by the admin.', '/eco/auth/owner-login.php?success=Your+owner+account+was+approved+by+the+admin.', NULL, 0, '2026-08-21 14:11:49'),
(10, 'user', NULL, 'New owner approved', 'A new junkshop is now approved and visible to users on the dashboard.', 'pages/user.php?page=waste-pricing', NULL, 1, '2026-08-21 14:11:49'),
(11, 'admin', NULL, 'New owner account pending', 'iloy registered iloys and is waiting for admin approval.', 'pages/admin.php?page=users', NULL, 1, '2026-08-21 14:17:10'),
(12, 'owner', 19, 'Owner account approved', 'Your owner account was approved by the admin.', '/eco/auth/owner-login.php?success=Your+owner+account+was+approved+by+the+admin.', NULL, 1, '2026-08-21 14:19:14'),
(13, 'user', NULL, 'New owner approved', 'A new junkshop is now approved and visible to users on the dashboard.', 'pages/user.php?page=waste-pricing', NULL, 1, '2026-08-21 14:19:14'),
(14, 'admin', NULL, 'New junkshop product', 'iloys listed plastics at ₱5.40/kg.', 'pages/admin.php?page=overview', NULL, 1, '2026-08-21 14:32:29'),
(15, 'user', 2, 'New junkshop product', 'iloys listed plastics for ₱5.40/kg.', 'pages/user.php?page=geolocation', NULL, 0, '2026-08-21 14:32:29'),
(16, 'user', 3, 'New junkshop product', 'iloys listed plastics for ₱5.40/kg.', 'pages/user.php?page=geolocation', NULL, 1, '2026-08-21 14:32:29'),
(18, 'user', 3, 'Transaction accepted', 'Jankshop accepted your Plastic waste request.', 'pages/user.php?page=geolocation', NULL, 1, '2026-08-21 14:51:40'),
(19, 'owner', 5, 'New waste transaction', 'TestUser submitted a Plastic request to Jankshop for review.', 'owner.php?page=transactions', NULL, 0, '2026-08-21 15:15:58'),
(20, 'user', 3, 'Transaction declined', 'Jankshop declined your Plastic waste request.', 'pages/user.php?page=geolocation', NULL, 1, '2026-08-21 15:16:19'),
(21, 'owner', 19, 'New waste transaction', 'TestUser submitted a plastics request to iloys for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-21 15:28:18'),
(22, 'user', 3, 'Transaction accepted', 'iloys accepted your plastics waste request.', 'user.php?page=geolocation', NULL, 1, '2026-08-21 15:28:38'),
(23, 'admin', NULL, 'New user report', 'TestUser submitted a Junkshop report: fix that issue', 'admin.php?page=reports', NULL, 1, '2026-08-21 15:33:56'),
(24, 'admin', NULL, 'New user report', 'TestUser submitted a Junkshop report: review that junkshop', 'admin.php?page=reports', NULL, 1, '2026-08-21 15:35:03'),
(25, 'owner', 19, 'New waste transaction', 'TestUser submitted a plastics request to iloys for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-21 16:43:00'),
(26, 'owner', 19, 'New waste transaction', 'TestUser submitted a plastics request to iloys for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-21 16:43:21'),
(27, 'owner', 19, 'New waste transaction', 'TestUser submitted a plastics request to iloys for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-21 16:44:41'),
(28, 'user', 3, 'Transaction accepted', 'iloys accepted your plastics waste request.', 'user.php?page=geolocation', NULL, 1, '2026-08-21 16:45:17'),
(29, 'admin', NULL, 'New junkshop product', 'iloys listed kartoon at ₱10.10/kg.', 'pages/admin.php?page=overview', NULL, 1, '2026-08-21 16:49:07'),
(30, 'user', 2, 'New junkshop product', 'iloys listed kartoon for ₱10.10/kg.', 'pages/user.php?page=geolocation', NULL, 0, '2026-08-21 16:49:07'),
(31, 'user', 3, 'New junkshop product', 'iloys listed kartoon for ₱10.10/kg.', 'pages/user.php?page=geolocation', NULL, 1, '2026-08-21 16:49:07'),
(33, 'user', 3, 'Transaction declined', 'iloys declined your plastics waste request.', 'user.php?page=geolocation', NULL, 1, '2026-08-21 16:51:03'),
(34, 'user', 3, 'Transaction declined', 'iloys declined your plastics waste request.', 'user.php?page=geolocation', NULL, 1, '2026-08-21 16:51:06'),
(35, 'owner', 19, 'New waste transaction', 'TestUser submitted a kartoon request to iloys for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-21 17:37:01'),
(36, 'user', 3, 'Transaction accepted', 'iloys accepted your kartoon waste request.', 'user.php?page=geolocation', NULL, 1, '2026-08-21 17:37:50'),
(37, 'owner', 5, 'New suggested market price', 'Admin suggested a new market price: plastic at ₱12.00/kg.', 'owner.php?page=dashboard', NULL, 0, '2026-08-21 17:45:18'),
(38, 'owner', 16, 'New suggested market price', 'Admin suggested a new market price: plastic at ₱12.00/kg.', 'owner.php?page=dashboard', NULL, 0, '2026-08-21 17:45:18'),
(39, 'owner', 17, 'New suggested market price', 'Admin suggested a new market price: plastic at ₱12.00/kg.', 'owner.php?page=dashboard', NULL, 0, '2026-08-21 17:45:18'),
(40, 'owner', 18, 'New suggested market price', 'Admin suggested a new market price: plastic at ₱12.00/kg.', 'owner.php?page=dashboard', NULL, 1, '2026-08-21 17:45:18'),
(41, 'owner', 19, 'New suggested market price', 'Admin suggested a new market price: plastic at ₱12.00/kg.', 'owner.php?page=dashboard', NULL, 1, '2026-08-21 17:45:18'),
(44, 'owner', 5, 'New suggested market price', 'Admin suggested a new market price: metal at ₱30.00/kg.', 'owner.php?page=dashboard', NULL, 0, '2026-08-21 18:05:19'),
(45, 'owner', 16, 'New suggested market price', 'Admin suggested a new market price: metal at ₱30.00/kg.', 'owner.php?page=dashboard', NULL, 0, '2026-08-21 18:05:19'),
(46, 'owner', 17, 'New suggested market price', 'Admin suggested a new market price: metal at ₱30.00/kg.', 'owner.php?page=dashboard', NULL, 0, '2026-08-21 18:05:19'),
(47, 'owner', 18, 'New suggested market price', 'Admin suggested a new market price: metal at ₱30.00/kg.', 'owner.php?page=dashboard', NULL, 1, '2026-08-21 18:05:19'),
(48, 'owner', 19, 'New suggested market price', 'Admin suggested a new market price: metal at ₱30.00/kg.', 'owner.php?page=dashboard', NULL, 1, '2026-08-21 18:05:19'),
(51, 'user', 2, 'Product price updated', 'iloys updated kartoon from ₱10.10/kg to ₱9.84/kg.', 'pages/user.php?page=geolocation', NULL, 0, '2026-08-21 18:18:55'),
(52, 'user', 3, 'Product price updated', 'iloys updated kartoon from ₱10.10/kg to ₱9.84/kg.', 'pages/user.php?page=geolocation', NULL, 1, '2026-08-21 18:18:55'),
(54, 'admin', NULL, 'New user report', 'TestUser submitted a Junkshop report about iloys: review that junkshop', 'admin.php?page=reports', NULL, 1, '2026-08-21 18:29:22'),
(55, 'owner', 19, 'Admin notice: junkshop report', 'A user reported iloys. Admin message: warning you violates the price', 'owner.php?page=dashboard', NULL, 1, '2026-08-21 18:29:55'),
(56, 'owner', 19, 'Admin notice: junkshop report', 'A user reported iloys. Admin message: nakasala ka', 'owner.php?page=dashboard', NULL, 1, '2026-08-21 18:30:19'),
(57, 'owner', 5, 'New suggested market price', 'Admin suggested a new market price: kartoon at ₱30.00/kg.', 'owner.php?page=suggested-market-prices', NULL, 0, '2026-08-22 04:37:13'),
(58, 'owner', 16, 'New suggested market price', 'Admin suggested a new market price: kartoon at ₱30.00/kg.', 'owner.php?page=suggested-market-prices', NULL, 0, '2026-08-22 04:37:13'),
(59, 'owner', 17, 'New suggested market price', 'Admin suggested a new market price: kartoon at ₱30.00/kg.', 'owner.php?page=suggested-market-prices', NULL, 0, '2026-08-22 04:37:13'),
(60, 'owner', 18, 'New suggested market price', 'Admin suggested a new market price: kartoon at ₱30.00/kg.', 'owner.php?page=suggested-market-prices', NULL, 1, '2026-08-22 04:37:13'),
(61, 'owner', 19, 'New suggested market price', 'Admin suggested a new market price: kartoon at ₱30.00/kg.', 'owner.php?page=suggested-market-prices', NULL, 0, '2026-08-22 04:37:13'),
(64, 'admin', NULL, 'New junkshop product', 'adan hub listed kartoon at ₱10.10/kg.', 'pages/admin.php?page=overview', NULL, 1, '2026-08-22 04:49:58'),
(65, 'user', 2, 'New junkshop product', 'adan hub listed kartoon for ₱10.10/kg.', 'pages/user.php?page=geolocation', NULL, 0, '2026-08-22 04:49:58'),
(66, 'user', 3, 'New junkshop product', 'adan hub listed kartoon for ₱10.10/kg.', 'pages/user.php?page=geolocation', NULL, 1, '2026-08-22 04:49:58'),
(68, 'owner', 18, 'New waste transaction', 'TestUser submitted a kartoon request to adan hub for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-22 04:50:09'),
(69, 'user', 3, 'Transaction accepted', 'adan hub accepted your kartoon waste request.', 'user.php?page=geolocation', NULL, 1, '2026-08-22 04:50:52'),
(70, 'admin', NULL, 'New user report', 'TestUser submitted a Transaction report about adan hub: review that junkshop', 'admin.php?page=reports', NULL, 1, '2026-08-22 05:26:24'),
(71, 'owner', 18, 'Admin notice: junkshop report', 'A user reported adan hub. Admin message: warning you violates the price', 'owner.php?page=dashboard', NULL, 1, '2026-08-22 05:26:50'),
(72, 'owner', 18, 'New waste transaction', 'TestUser submitted a kartoon request to adan hub for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-22 05:33:09'),
(73, 'owner', 18, 'Admin notice: junkshop report', 'A user reported adan hub. Admin message: warning you violates the price', 'owner.php?page=dashboard', 4, 1, '2026-08-22 05:49:25'),
(74, 'admin', NULL, 'Owner reply: junkshop report', 'adan (adan hub) replied: sorry', 'admin.php?page=reports', 4, 1, '2026-08-22 05:50:05'),
(75, 'owner', 18, 'New waste transaction', 'TestUser submitted a kartoon request to adan hub for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-22 05:51:05'),
(76, 'user', 3, 'Transaction accepted', 'adan hub accepted your kartoon waste request.', 'user.php?page=geolocation', NULL, 1, '2026-08-22 05:51:17'),
(77, 'owner', 18, 'Admin notice: junkshop report', 'A user reported adan hub. Admin message: warning you violates the price', 'owner.php?page=dashboard', 4, 1, '2026-08-22 05:53:20'),
(78, 'owner', 18, 'New waste transaction', 'TestUser submitted a kartoon request to adan hub for review.', 'owner.php?page=transactions', NULL, 1, '2026-08-22 05:56:46'),
(79, 'admin', NULL, 'New owner account pending', 'mokmoy registered mokmoy oh and is waiting for admin approval.', 'admin.php?page=users', NULL, 1, '2026-08-22 06:46:51'),
(80, 'owner', 20, 'Owner account approved', 'Your owner account was approved by the admin.', '/eco/auth/owner-login.php?success=Your+owner+account+was+approved+by+the+admin.', NULL, 1, '2026-08-22 06:51:28'),
(81, 'user', NULL, 'New owner approved', 'A new junkshop is now approved and visible to users on the dashboard.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-22 06:51:28'),
(82, 'admin', NULL, 'New owner account pending', 'toks registered toks and is waiting for admin approval.', 'admin.php?page=owner-users', NULL, 1, '2026-08-22 06:56:25'),
(83, 'owner', 21, 'Owner account approved', 'Your owner account was approved by the admin.', '/eco/auth/owner-login.php?success=Your+owner+account+was+approved+by+the+admin.', NULL, 1, '2026-08-22 06:56:42'),
(84, 'user', NULL, 'New owner approved', 'A new junkshop is now approved and visible to users on the dashboard.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-22 06:56:42'),
(85, 'admin', NULL, 'New junkshop product', 'toks listed kartoon at ₱0.14/kg.', 'admin.php?page=overview', NULL, 1, '2026-08-24 02:13:46'),
(86, 'user', 2, 'New junkshop product', 'toks listed kartoon for ₱0.14/kg.', 'user.php?page=waste-pricing', NULL, 0, '2026-08-24 02:13:46'),
(87, 'user', 3, 'New junkshop product', 'toks listed kartoon for ₱0.14/kg.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-24 02:13:46'),
(88, 'user', 22, 'New junkshop product', 'toks listed kartoon for ₱0.14/kg.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-24 02:13:46'),
(89, 'admin', NULL, 'New junkshop product', 'toks listed kartoon at ₱0.14/kg.', 'admin.php?page=overview', NULL, 1, '2026-08-24 02:16:17'),
(90, 'user', 2, 'New junkshop product', 'toks listed kartoon for ₱0.14/kg.', 'user.php?page=waste-pricing', NULL, 0, '2026-08-24 02:16:17'),
(91, 'user', 3, 'New junkshop product', 'toks listed kartoon for ₱0.14/kg.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-24 02:16:17'),
(92, 'user', 22, 'New junkshop product', 'toks listed kartoon for ₱0.14/kg.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-24 02:16:17'),
(93, 'admin', NULL, 'New junkshop product', 'adan hub listed parlanes at ₱25.00/kg.', 'admin.php?page=overview', NULL, 1, '2026-08-25 03:11:47'),
(94, 'user', 2, 'New junkshop product', 'adan hub listed parlanes for ₱25.00/kg.', 'user.php?page=waste-pricing', NULL, 0, '2026-08-25 03:11:47'),
(95, 'user', 3, 'New junkshop product', 'adan hub listed parlanes for ₱25.00/kg.', 'user.php?page=waste-pricing', NULL, 0, '2026-08-25 03:11:47'),
(96, 'user', 22, 'New junkshop product', 'adan hub listed parlanes for ₱25.00/kg.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-25 03:11:47'),
(97, 'admin', NULL, 'New owner account pending', 'ikaw na registered Ikaw shop and is waiting for admin approval.', 'admin.php?page=owner-users', NULL, 1, '2026-08-25 03:47:37'),
(98, 'owner', 23, 'Owner account approved', 'Your owner account was approved by the admin.', '/eco/auth/owner-login.php?success=Your+owner+account+was+approved+by+the+admin.', NULL, 0, '2026-08-25 03:47:57'),
(99, 'user', NULL, 'New owner approved', 'A new junkshop is now approved and visible to users on the dashboard.', 'user.php?page=waste-pricing', NULL, 1, '2026-08-25 03:47:57'),
(100, 'owner', 18, 'New waste transaction', 'TestUser submitted a request for parlanes, kartoon to adan hub for review.', 'owner.php?page=transactions', NULL, 0, '2026-08-25 05:40:20');

-- --------------------------------------------------------

--
-- Table structure for table `owner_accounts`
--

CREATE TABLE `owner_accounts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `fullname` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `signup_password` varchar(255) DEFAULT '',
  `approval_status` varchar(40) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `owner_accounts`
--

INSERT INTO `owner_accounts` (`id`, `user_id`, `shop_id`, `fullname`, `email`, `signup_password`, `approval_status`, `created_at`) VALUES
(1, 5, 4, 'test owner', 'testowner@gmail.com', '', 'Approved', '2026-05-03 12:32:44'),
(46, 16, 5, 'haha', 'haha@gmail.com', '12345678', 'Approved', '2026-08-21 13:47:30'),
(50, 17, 6, 'mao', 'her@gmail.com', '12345678', 'Approved', '2026-08-21 13:49:13'),
(59, 18, 7, 'adan', 'adan@gmail.com', '12345678', 'Approved', '2026-08-21 14:06:17'),
(65, 19, 8, 'iloy', 'iloy@gmai.com', '12345678', 'Approved', '2026-08-21 14:17:10'),
(78, 20, 9, 'mokmoy', 'mokmoy@gmail.com', '12345678', 'Approved', '2026-08-22 06:46:51'),
(81, 21, 10, 'toks', 'toks@gmail.com', '12345678', 'Approved', '2026-08-22 06:56:25'),
(86, 23, 11, 'ikaw na', 'ikaw@gmail.com', '12345678', 'Approved', '2026-08-25 03:47:37');

-- --------------------------------------------------------

--
-- Table structure for table `owner_waste_listings`
--

CREATE TABLE `owner_waste_listings` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `owner_user_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `quantity_kg` decimal(10,2) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `description` text DEFAULT NULL,
  `listing_status` varchar(40) NOT NULL DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `shop_products`
--

CREATE TABLE `shop_products` (
  `id` int(11) NOT NULL,
  `shop_id` int(11) NOT NULL,
  `owner_user_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `availability_status` varchar(40) NOT NULL DEFAULT 'Available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shop_products`
--

INSERT INTO `shop_products` (`id`, `shop_id`, `owner_user_id`, `item_name`, `category`, `price_per_kg`, `availability_status`, `created_at`) VALUES
(1, 4, 5, 'Plastic', 'Plastic', 12.00, 'Available', '2026-05-10 09:54:08'),
(2, 8, 19, 'plastics', 'plastic', 5.40, 'Available', '2026-08-21 14:32:29'),
(3, 8, 19, 'kartoon', 'paper', 9.84, 'Available', '2026-08-21 16:49:07'),
(4, 7, 18, 'kartoon', 'paper', 10.10, 'Available', '2026-08-22 04:49:58'),
(5, 10, 21, 'kartoon', 'plastic', 0.14, 'Available', '2026-08-24 02:13:46'),
(6, 10, 21, 'kartoon', 'plastic', 0.14, 'Available', '2026-08-24 02:16:17'),
(7, 7, 18, 'parlanes', 'metal', 25.00, 'Available', '2026-08-25 03:11:47');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin','owner') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `email_verified` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `password`, `role`, `created_at`, `email_verified`) VALUES
(1, 'System Admin', 'admin@ecotrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2026-04-02 04:21:26', 0),
(2, 'John Doe', 'user@ecotrade.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '2026-04-02 04:21:26', 0),
(3, 'TestUser', 'test@gmail.com', '$2y$10$B8gg26LiQUoJigNWXvv6LOslv.OK/c4dN3yF70MDInBa/abZoCITC', 'user', '2026-04-02 05:48:36', 0),
(4, 'test admin', 'testadmin@gmail.com', '$2y$10$dyy38Ce19WLAKPWr/l34fecoLD9dWWp4QaxT8uagunUu0wzNWcp6e', 'admin', '2026-04-02 05:49:16', 0),
(5, 'test owner', 'testowner@gmail.com', '$2y$10$A5KFGzstsC8FgND7x7PJdOrECFLnSLZLv/H9fyzrMc8FKr2//dQ.2', 'owner', '2026-05-03 12:32:44', 0),
(16, 'haha', 'haha@gmail.com', '$2y$10$yteJhH85I3hzAchZ3GuyN.8U5C9yu9xsUj47KpcsvCUWuMs0QcE6C', 'owner', '2026-08-21 13:47:30', 1),
(17, 'mao', 'her@gmail.com', '$2y$10$RanuyONeMiu/FM8IYNhiaO9ikDZghAalsmFt5MrUyj1VlzVFo2Xbq', 'owner', '2026-08-21 13:49:13', 1),
(18, 'adan', 'adan@gmail.com', '$2y$10$dypYohnK7WLnETpnCtYxnu4V6O2OcDlxAgQfywHb5X0DpG1NCNFK6', 'owner', '2026-08-21 14:06:17', 1),
(19, 'iloy', 'iloy@gmai.com', '$2y$10$hf9JQWREOAbH7kLUmKWdHORUcxbS0NJLdYqs3tRPiacLDewzirm82', 'owner', '2026-08-21 14:17:10', 1),
(20, 'mokmoy', 'mokmoy@gmail.com', '$2y$10$.MV6A5sjOJcMCTgWRqd3H.ZPHCRZ.6eJ2u7ZWJiGdnG1frM/uvhTu', 'owner', '2026-08-22 06:46:51', 1),
(21, 'toks', 'toks@gmail.com', '$2y$10$YEFqO1FWJ2Fuw6otOnXPQemeNnJQzeGOpwCmpfB8IdblBNk4GEe.2', 'owner', '2026-08-22 06:56:25', 1),
(22, 'ako ni', 'akoni@gmail.com', '$2y$10$oq8Qp5FxxdNGiEHkLj7jAOL1GdmXHmslc5S5pdqqrHSDvetMVjBqO', 'user', '2026-08-22 06:57:18', 1),
(23, 'ikaw na', 'ikaw@gmail.com', '$2y$10$9UWOpcmIHPasQ4x/0c41cufsJYBBwBgvmOZIBS4J.z45SM97X6fXa', 'owner', '2026-08-25 03:47:37', 1),
(24, 'Kalbo', 'adminko@gmail.com', '$2y$10$VEESOqZdCI6xIjBcYN.4iedcaWYSyCa7Sc5PVdf5YVHix47XszMp2', 'admin', '2026-08-25 05:32:32', 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_reports`
--

CREATE TABLE `user_reports` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `user_email` varchar(255) NOT NULL,
  `category` varchar(80) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(40) NOT NULL DEFAULT 'New',
  `junk_shop_id` int(11) DEFAULT NULL,
  `junk_shop_name` varchar(255) DEFAULT '',
  `junk_shop_owner_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_reports`
--

INSERT INTO `user_reports` (`id`, `user_id`, `user_name`, `user_email`, `category`, `subject`, `message`, `status`, `junk_shop_id`, `junk_shop_name`, `junk_shop_owner_id`, `created_at`) VALUES
(1, 3, 'TestUser', 'test@gmail.com', 'Junkshop', 'fix that issue', 'this junkshop is violating the price or over price', 'New', NULL, '', NULL, '2026-08-21 15:33:56'),
(2, 3, 'TestUser', 'test@gmail.com', 'Junkshop', 'review that junkshop', 'this junkshop is overprice', 'New', NULL, '', NULL, '2026-08-21 15:35:03'),
(3, 3, 'TestUser', 'test@gmail.com', 'Junkshop', 'review that junkshop', 'they violates the price', 'Owner notified', 8, 'iloys', 19, '2026-08-21 18:29:22'),
(4, 3, 'TestUser', 'test@gmail.com', 'Transaction', 'review that junkshop', 'barato ra kaau iyang palit sakong lata ug bakal', 'Owner notified', 7, 'adan hub', 18, '2026-08-22 05:26:24');

-- --------------------------------------------------------

--
-- Table structure for table `waste_items`
--

CREATE TABLE `waste_items` (
  `id` int(11) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_items`
--

INSERT INTO `waste_items` (`id`, `item_name`, `category`, `price_per_kg`, `created_at`, `updated_at`) VALUES
(1, 'Plastic Bottles (PET)', 'Plastic', 12.00, '2026-04-02 03:56:37', '2026-05-03 11:35:39'),
(2, 'Corrugated Cardboard', 'Paper', 5.50, '2026-04-02 03:56:37', '2026-05-03 11:35:39'),
(5, 'CARDBOARD', 'PAPER', 1.00, '2026-04-02 14:58:28', '2026-05-03 11:35:39'),
(7, 'cardboard', 'paper', 1.00, '2026-04-03 04:30:37', '2026-05-03 11:35:39'),
(9, 'Metal', 'Metal', 5.00, '2026-04-03 04:34:00', '2026-05-03 11:35:39'),
(10, 'Plastic', 'Plastic', 5.00, '2026-04-04 14:14:21', '2026-05-03 11:35:39');

-- --------------------------------------------------------

--
-- Table structure for table `waste_transactions`
--

CREATE TABLE `waste_transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_name` varchar(255) NOT NULL,
  `junk_shop_id` int(11) DEFAULT NULL,
  `junk_shop_name` varchar(255) NOT NULL,
  `item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(255) NOT NULL,
  `price_per_kg` decimal(10,2) NOT NULL,
  `quantity_kg` decimal(10,2) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` varchar(80) NOT NULL DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `waste_transactions`
--

INSERT INTO `waste_transactions` (`id`, `user_id`, `user_name`, `junk_shop_id`, `junk_shop_name`, `item_id`, `item_name`, `category`, `price_per_kg`, `quantity_kg`, `total_amount`, `status`, `created_at`) VALUES
(1, 3, 'TestUser', 1, 'arjiel', 9, 'Metal', 'Metal', 5.00, 1.00, 5.00, 'Accepted', '2026-04-04 14:38:28'),
(2, 3, 'TestUser', 1, 'arjiel', 9, 'Metal', 'Metal', 5.00, 1.00, 5.00, 'Rejected', '2026-04-04 14:46:18'),
(3, 3, 'TestUser', 4, 'Jankshop', 1, 'Plastic', 'Plastic', 12.00, 1.00, 12.00, 'Accepted', '2026-08-21 11:56:08'),
(4, 3, 'TestUser', 4, 'Jankshop', 1, 'Plastic', 'Plastic', 12.00, 1.00, 12.00, 'Declined', '2026-08-21 15:15:58'),
(5, 3, 'TestUser', 8, 'iloys', 2, 'plastics', 'plastic', 5.40, 1.00, 5.40, 'Accepted', '2026-08-21 15:28:18'),
(6, 3, 'TestUser', 8, 'iloys', 2, 'plastics', 'plastic', 5.40, 1.00, 5.40, 'Declined', '2026-08-21 16:43:00'),
(7, 3, 'TestUser', 8, 'iloys', 2, 'plastics', 'plastic', 5.40, 1.00, 5.40, 'Declined', '2026-08-21 16:43:21'),
(8, 3, 'TestUser', 8, 'iloys', 2, 'plastics', 'plastic', 5.40, 1.00, 5.40, 'Accepted', '2026-08-21 16:44:41'),
(9, 3, 'TestUser', 8, 'iloys', 3, 'kartoon', 'paper', 10.10, 1.00, 10.10, 'Accepted', '2026-08-21 17:37:01'),
(10, 3, 'TestUser', 7, 'adan hub', 4, 'kartoon', 'paper', 10.10, 1.00, 10.10, 'Accepted', '2026-08-22 04:50:09'),
(11, 3, 'TestUser', 7, 'adan hub', 4, 'kartoon', 'paper', 10.10, 1.00, 10.10, 'Pending', '2026-08-22 05:33:09'),
(12, 3, 'TestUser', 7, 'adan hub', 4, 'kartoon', 'paper', 10.10, 1.00, 10.10, 'Accepted', '2026-08-22 05:51:05'),
(13, 3, 'TestUser', 7, 'adan hub', 4, 'kartoon', 'paper', 10.10, 1.00, 10.10, 'Pending', '2026-08-22 05:56:46'),
(14, 3, 'TestUser', 7, 'adan hub', 7, 'parlanes', 'metal', 25.00, 90.00, 2250.00, 'Pending', '2026-08-25 05:40:20'),
(15, 3, 'TestUser', 7, 'adan hub', 4, 'kartoon', 'paper', 10.10, 10.00, 101.00, 'Pending', '2026-08-25 05:40:20');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `account_verifications`
--
ALTER TABLE `account_verifications`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- Indexes for table `admin_items`
--
ALTER TABLE `admin_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `archived_waste_items`
--
ALTER TABLE `archived_waste_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `community_ratings`
--
ALTER TABLE `community_ratings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `junk_shops`
--
ALTER TABLE `junk_shops`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `owner_accounts`
--
ALTER TABLE `owner_accounts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `owner_accounts_user_id_unique` (`user_id`),
  ADD UNIQUE KEY `owner_accounts_email_unique` (`email`);

--
-- Indexes for table `owner_waste_listings`
--
ALTER TABLE `owner_waste_listings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `shop_products`
--
ALTER TABLE `shop_products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_reports`
--
ALTER TABLE `user_reports`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `waste_items`
--
ALTER TABLE `waste_items`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `waste_transactions`
--
ALTER TABLE `waste_transactions`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `account_verifications`
--
ALTER TABLE `account_verifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `admin_items`
--
ALTER TABLE `admin_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `archived_waste_items`
--
ALTER TABLE `archived_waste_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `community_ratings`
--
ALTER TABLE `community_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `junk_shops`
--
ALTER TABLE `junk_shops`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=101;

--
-- AUTO_INCREMENT for table `owner_accounts`
--
ALTER TABLE `owner_accounts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=93;

--
-- AUTO_INCREMENT for table `owner_waste_listings`
--
ALTER TABLE `owner_waste_listings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `shop_products`
--
ALTER TABLE `shop_products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `user_reports`
--
ALTER TABLE `user_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `waste_items`
--
ALTER TABLE `waste_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `waste_transactions`
--
ALTER TABLE `waste_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
