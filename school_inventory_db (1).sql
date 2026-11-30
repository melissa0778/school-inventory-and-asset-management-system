-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Oct 07, 2026 at 02:29 PM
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
-- Database: `school_inventory_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `assets`
--

CREATE TABLE `assets` (
  `asset_id` int(11) NOT NULL,
  `asset_tag` varchar(30) NOT NULL,
  `asset_name` varchar(120) NOT NULL,
  `category_id` int(11) NOT NULL,
  `serial_number` varchar(60) DEFAULT NULL,
  `model` varchar(80) DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `purchase_cost` decimal(14,2) DEFAULT NULL,
  `supplier` varchar(120) DEFAULT NULL,
  `location_id` int(11) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `custodian_id` int(11) DEFAULT NULL,
  `condition_status` enum('New','Good','Fair','Needs Repair','Obsolete','Lost','Disposed') NOT NULL DEFAULT 'Good',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assets`
--

INSERT INTO `assets` (`asset_id`, `asset_tag`, `asset_name`, `category_id`, `serial_number`, `model`, `purchase_date`, `purchase_cost`, `supplier`, `location_id`, `department_id`, `custodian_id`, `condition_status`, `created_at`, `updated_at`) VALUES
(1, 'AST-0001', 'Dell OptiPlex Desktop', 1, 'SN-DELL-001', 'OptiPlex 3080', '2024-01-15', 1800000.00, 'Dell Uganda', 1, NULL, 1, 'Good', '2026-09-25 14:51:06', NULL),
(2, 'AST-0002', 'HP LaserJet Printer', 1, 'SN-HP-002', 'LaserJet M404', '2024-02-20', 850000.00, 'HP Reseller', 5, NULL, 2, 'Good', '2026-09-25 14:51:06', NULL),
(3, 'AST-0003', 'Wooden Teacher Desk', 2, NULL, 'Standard', '2023-08-10', 350000.00, 'Local Carpenter', 7, NULL, 3, 'Good', '2026-09-25 14:51:06', NULL),
(4, 'AST-0004', 'Microscope - Binocular', 3, 'SN-MIC-004', 'Olympus CX23', '2024-03-05', 620000.00, 'SciLab Supplies', 8, NULL, 3, 'New', '2026-09-25 14:51:06', NULL),
(5, 'nbv', 'chalk boxes', 5, NULL, NULL, NULL, NULL, NULL, 4, NULL, NULL, 'Lost', '2026-10-01 07:52:45', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `asset_allocations`
--

CREATE TABLE `asset_allocations` (
  `allocation_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `from_location_id` int(11) DEFAULT NULL,
  `to_location_id` int(11) NOT NULL,
  `custodian_id` int(11) DEFAULT NULL,
  `allocation_date` date NOT NULL,
  `reason` varchar(200) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `asset_categories`
--

CREATE TABLE `asset_categories` (
  `category_id` int(11) NOT NULL,
  `category_name` varchar(60) NOT NULL,
  `category_type` enum('Fixed Asset','Consumable','Equipment','Furniture','Vehicle','Building') NOT NULL,
  `depreciation_rate` decimal(5,2) DEFAULT NULL,
  `useful_life_years` tinyint(4) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `asset_categories`
--

INSERT INTO `asset_categories` (`category_id`, `category_name`, `category_type`, `depreciation_rate`, `useful_life_years`, `created_at`, `updated_at`) VALUES
(1, 'Computers', 'Equipment', 20.00, 5, '2026-09-25 14:51:06', NULL),
(2, 'Furniture', 'Furniture', 10.00, 10, '2026-09-25 14:51:06', NULL),
(3, 'Lab Equipment', 'Equipment', 15.00, 7, '2026-09-25 14:51:06', NULL),
(4, 'Sports Gear', 'Equipment', 25.00, 4, '2026-09-25 14:51:06', NULL),
(5, 'Stationery', 'Consumable', NULL, NULL, '2026-09-25 14:51:06', NULL),
(6, 'Cleaning Supplies', 'Consumable', NULL, NULL, '2026-09-25 14:51:06', NULL),
(7, 'Vehicles', 'Vehicle', 12.50, 8, '2026-09-25 14:51:06', NULL),
(8, 'Buildings', 'Building', 2.00, 50, '2026-09-25 14:51:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `asset_disposals`
--

CREATE TABLE `asset_disposals` (
  `disposal_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `disposal_date` date NOT NULL,
  `disposal_method` enum('Sale','Donation','Scrapping','Write Off','Trade In') NOT NULL,
  `proceeds` decimal(12,2) DEFAULT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_log`
--

CREATE TABLE `audit_log` (
  `log_id` bigint(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(30) NOT NULL,
  `table_affected` varchar(60) NOT NULL,
  `record_id` varchar(40) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `action_time` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `audit_log`
--

INSERT INTO `audit_log` (`log_id`, `user_id`, `action`, `table_affected`, `record_id`, `details`, `action_time`) VALUES
(1, NULL, 'INSERT', 'users', '4', 'Created user \'cherry\' with role Administrator (public registration)', '2026-09-25 15:33:18'),
(2, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-09-25 15:33:30'),
(3, 4, 'LOGOUT', 'users', '4', 'User logged out', '2026-09-25 15:40:59'),
(4, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-09-25 15:46:54'),
(5, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-09-25 16:42:21'),
(6, 4, 'LOGOUT', 'users', '4', 'User logged out', '2026-09-25 17:08:20'),
(7, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-09-25 17:23:28'),
(8, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-09-25 17:23:46'),
(9, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-09-25 17:23:48'),
(10, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-09-30 16:47:32'),
(11, 4, 'LOGOUT', 'users', '4', 'User logged out', '2026-09-30 17:12:12'),
(12, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-09-30 17:12:47'),
(13, 4, 'LOGOUT', 'users', '4', 'User logged out', '2026-09-30 17:15:02'),
(14, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-09-30 18:26:36'),
(15, 4, 'INSERT', 'users', '5', 'Created user \'cherry1\' with role Head Teacher (public registration)', '2026-09-30 18:49:27'),
(16, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-09-30 19:07:35'),
(17, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-10-01 07:48:37'),
(18, 4, 'INSERT', 'assets', '5', 'Created asset nbv', '2026-10-01 07:52:45'),
(19, 4, 'INSERT', 'stock_receipts', '1', 'Received 3 x STN-001', '2026-10-01 07:54:39'),
(20, 4, 'LOGOUT', 'users', '4', 'User logged out', '2026-10-01 07:55:24'),
(21, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-10-01 07:58:24'),
(22, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 15:49:32'),
(23, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 15:49:37'),
(24, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 15:49:39'),
(25, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 15:53:51'),
(26, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 16:18:11'),
(27, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 16:18:13'),
(28, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 16:18:17'),
(41, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 17:01:08'),
(42, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 17:03:32'),
(43, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 17:38:07'),
(44, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 17:38:18'),
(45, 4, 'LOGOUT', 'users', '4', 'User logged out via API', '2026-10-02 17:38:35'),
(46, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 17:39:46'),
(47, 4, 'LOGOUT', 'users', '4', 'User logged out via API', '2026-10-02 17:44:29'),
(48, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 17:58:17'),
(49, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 18:13:58'),
(50, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 18:14:39'),
(51, 4, 'LOGOUT', 'users', '4', 'User logged out via API', '2026-10-02 18:15:32'),
(52, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 18:15:41'),
(53, 4, 'LOGOUT', 'users', '4', 'User logged out via API', '2026-10-02 18:15:51'),
(54, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 18:16:13'),
(55, 4, 'LOGOUT', 'users', '4', 'User logged out via API', '2026-10-02 18:18:20'),
(56, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 18:18:31'),
(57, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-10-02 18:19:33'),
(58, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-10-02 18:22:02'),
(59, 4, 'LOGOUT', 'users', '4', 'User logged out via API', '2026-10-02 18:38:02'),
(60, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 18:38:18'),
(61, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-10-02 18:39:56'),
(62, 4, 'LOGOUT', 'users', '4', 'User logged out via API', '2026-10-02 18:41:35'),
(63, 4, 'LOGIN', 'users', '4', 'User logged in', '2026-10-02 18:41:44'),
(64, 4, 'LOGIN', 'users', '4', 'Logged in via web', '2026-10-06 01:48:43');

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `department_id` int(11) NOT NULL,
  `department_name` varchar(60) NOT NULL,
  `head_name` varchar(100) DEFAULT NULL,
  `contact_phone` varchar(20) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`department_id`, `department_name`, `head_name`, `contact_phone`, `created_at`, `updated_at`) VALUES
(1, 'Administration', 'Mrs. Nakato', '0700123456', '2026-09-25 14:51:06', NULL),
(2, 'Science', 'Mr. Okello', '0700234567', '2026-09-25 14:51:06', NULL),
(3, 'ICT', 'Mr. Ssemakula', '0700345678', '2026-09-25 14:51:06', NULL),
(4, 'Library', 'Ms. Auma', '0700456789', '2026-09-25 14:51:06', NULL),
(5, 'Sports', 'Coach Wekesa', '0700567890', '2026-09-25 14:51:06', NULL),
(6, 'Boarding', 'Mrs. Achieng', '0700678901', '2026-09-25 14:51:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `depreciation`
--

CREATE TABLE `depreciation` (
  `depreciation_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `financial_year` varchar(9) NOT NULL,
  `opening_value` decimal(14,2) NOT NULL,
  `depreciation_amount` decimal(14,2) NOT NULL,
  `closing_value` decimal(14,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `locations`
--

CREATE TABLE `locations` (
  `location_id` int(11) NOT NULL,
  `location_name` varchar(80) NOT NULL,
  `location_type` enum('Classroom','Laboratory','Office','Store','Library','Dormitory','Field','Kitchen') NOT NULL,
  `building` varchar(60) DEFAULT NULL,
  `custodian` varchar(100) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `locations`
--

INSERT INTO `locations` (`location_id`, `location_name`, `location_type`, `building`, `custodian`, `created_at`, `updated_at`) VALUES
(1, 'Computer Lab A', 'Laboratory', 'Science Block', NULL, '2026-09-25 14:51:06', NULL),
(2, 'Computer Lab B', 'Laboratory', 'Science Block', NULL, '2026-09-25 14:51:06', NULL),
(3, 'Main Library', 'Library', 'Administration Block', NULL, '2026-09-25 14:51:06', NULL),
(4, 'Main Store', 'Store', 'Stores Block', NULL, '2026-09-25 14:51:06', NULL),
(5, 'Head Teacher Office', 'Office', 'Administration Block', NULL, '2026-09-25 14:51:06', NULL),
(6, 'Bursar Office', 'Office', 'Administration Block', NULL, '2026-09-25 14:51:06', NULL),
(7, 'Form 1 Classroom', 'Classroom', 'Classroom Block A', NULL, '2026-09-25 14:51:06', NULL),
(8, 'Chemistry Lab', 'Laboratory', 'Science Block', NULL, '2026-09-25 14:51:06', NULL),
(9, 'Kitchen', 'Kitchen', 'Dining Hall', NULL, '2026-09-25 14:51:06', NULL),
(10, 'Sports Field', 'Field', NULL, NULL, '2026-09-25 14:51:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `maintenance_records`
--

CREATE TABLE `maintenance_records` (
  `maintenance_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `maintenance_type` enum('Routine Service','Repair','Inspection','Upgrade') NOT NULL,
  `reported_fault` varchar(255) DEFAULT NULL,
  `service_provider` varchar(120) DEFAULT NULL,
  `start_date` date NOT NULL,
  `completion_date` date DEFAULT NULL,
  `cost` decimal(12,2) DEFAULT NULL,
  `status` enum('Reported','In Progress','Completed','Abandoned') NOT NULL DEFAULT 'Reported',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `staff`
--

CREATE TABLE `staff` (
  `staff_id` int(11) NOT NULL,
  `staff_no` varchar(20) NOT NULL,
  `first_name` varchar(50) NOT NULL,
  `last_name` varchar(50) NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `staff_type` enum('Teaching','Non-Teaching','Administration') NOT NULL,
  `status` enum('Active','On Leave','Suspended','Exited') NOT NULL DEFAULT 'Active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `staff`
--

INSERT INTO `staff` (`staff_id`, `staff_no`, `first_name`, `last_name`, `gender`, `phone`, `email`, `staff_type`, `status`, `created_at`, `updated_at`) VALUES
(1, 'STF-001', 'John', 'Ssemakula', 'Male', '0700111111', 'john.ssemakula@school.ac.ug', 'Teaching', 'Active', '2026-09-25 14:51:06', NULL),
(2, 'STF-002', 'Mary', 'Nakato', 'Female', '0700222222', 'mary.nakato@school.ac.ug', 'Administration', 'Active', '2026-09-25 14:51:06', NULL),
(3, 'STF-003', 'Peter', 'Okello', 'Male', '0700333333', 'peter.okello@school.ac.ug', 'Teaching', 'Active', '2026-09-25 14:51:06', NULL),
(4, 'STF-004', 'Grace', 'Auma', 'Female', '0700444444', 'grace.auma@school.ac.ug', 'Non-Teaching', 'Active', '2026-09-25 14:51:06', NULL),
(5, 'STF-005', 'David', 'Wekesa', 'Male', '0700555555', 'david.wekesa@school.ac.ug', 'Teaching', 'Active', '2026-09-25 14:51:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `stock_issues`
--

CREATE TABLE `stock_issues` (
  `issue_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `department_id` int(11) DEFAULT NULL,
  `issued_to` int(11) DEFAULT NULL,
  `purpose` varchar(150) DEFAULT NULL,
  `issue_date` date NOT NULL,
  `issued_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `stock_items`
--

CREATE TABLE `stock_items` (
  `item_id` int(11) NOT NULL,
  `item_code` varchar(25) NOT NULL,
  `item_name` varchar(100) NOT NULL,
  `category_id` int(11) NOT NULL,
  `unit_of_measure` varchar(20) NOT NULL,
  `reorder_level` int(11) NOT NULL DEFAULT 0,
  `quantity_in_stock` int(11) NOT NULL DEFAULT 0,
  `unit_cost` decimal(10,2) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_items`
--

INSERT INTO `stock_items` (`item_id`, `item_code`, `item_name`, `category_id`, `unit_of_measure`, `reorder_level`, `quantity_in_stock`, `unit_cost`, `created_at`, `updated_at`) VALUES
(1, 'STN-001', 'A4 Printing Paper (Ream)', 5, 'Ream', 20, 153, 12000.00, '2026-09-25 14:51:06', '2026-10-01 07:54:39'),
(2, 'STN-002', 'Blue Ballpoint Pens', 5, 'Box', 10, 45, 8000.00, '2026-09-25 14:51:06', NULL),
(3, 'STN-003', 'Whiteboard Markers', 5, 'Pack', 15, 10, 6000.00, '2026-09-25 14:51:06', NULL),
(4, 'CLN-001', 'Toilet Paper (Roll)', 6, 'Roll', 50, 200, 1500.00, '2026-09-25 14:51:06', NULL),
(5, 'CLN-002', 'Hand Sanitiser (500ml)', 6, 'Bottle', 25, 30, 9000.00, '2026-09-25 14:51:06', NULL),
(6, 'CLN-003', 'Floor Detergent (5L)', 6, 'Jerrycan', 8, 4, 18000.00, '2026-09-25 14:51:06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `stock_receipts`
--

CREATE TABLE `stock_receipts` (
  `receipt_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_cost` decimal(10,2) DEFAULT NULL,
  `supplier` varchar(120) DEFAULT NULL,
  `delivery_note_no` varchar(40) DEFAULT NULL,
  `receipt_date` date NOT NULL,
  `received_by` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `stock_receipts`
--

INSERT INTO `stock_receipts` (`receipt_id`, `item_id`, `quantity`, `unit_cost`, `supplier`, `delivery_note_no`, `receipt_date`, `received_by`, `created_at`, `updated_at`) VALUES
(1, 1, 3, 20000.00, 'Nile shoppers', 'nbvvvc', '2026-10-01', 4, '2026-10-01 07:54:39', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('Administrator','Bursar','Storekeeper','Head Teacher','Auditor') NOT NULL,
  `linked_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `email`, `phone`, `password_hash`, `full_name`, `role`, `linked_id`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', NULL, NULL, '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HcWZXQ8n0Tz4dN1lLzW6y0mY5F3f5u', 'System Administrator', 'Administrator', NULL, 1, NULL, '2026-09-25 14:51:06', NULL),
(2, 'storekeeper', NULL, NULL, '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HcWZXQ8n0Tz4dN1lLzW6y0mY5F3f5u', 'Main Storekeeper', 'Storekeeper', NULL, 1, NULL, '2026-09-25 14:51:06', NULL),
(3, 'bursar', NULL, NULL, '$2y$10$e0MYzXyjpJS7Pd0RVvHwHe1HcWZXQ8n0Tz4dN1lLzW6y0mY5F3f5u', 'School Bursar', 'Bursar', NULL, 1, NULL, '2026-09-25 14:51:06', NULL),
(4, 'cherry', NULL, NULL, '$2y$10$GAP9nbPnr7l10TsGqjWHR.Al33nwaSoFf2TUdTm4wDAPqeVsmQj0W', 'Cherry', 'Administrator', NULL, 1, '2026-10-06 01:48:43', '2026-09-25 15:33:18', NULL),
(5, 'cherry1', NULL, NULL, '$2y$10$TYxyDxFROALl.mGMuHEfcecfZ7GHwrJgkadipkhhPqty8f.87Nmvu', 'Melissa', 'Head Teacher', NULL, 1, NULL, '2026-09-30 18:49:27', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `verification_exercises`
--

CREATE TABLE `verification_exercises` (
  `verification_id` int(11) NOT NULL,
  `asset_id` int(11) NOT NULL,
  `verification_date` date NOT NULL,
  `found_status` enum('Found','Not Found','Damaged','Relocated') NOT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `remarks` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `assets`
--
ALTER TABLE `assets`
  ADD PRIMARY KEY (`asset_id`),
  ADD UNIQUE KEY `asset_tag` (`asset_tag`),
  ADD KEY `fk_assets_category_id` (`category_id`),
  ADD KEY `fk_assets_location_id` (`location_id`),
  ADD KEY `fk_assets_department_id` (`department_id`),
  ADD KEY `fk_assets_custodian_id` (`custodian_id`);

--
-- Indexes for table `asset_allocations`
--
ALTER TABLE `asset_allocations`
  ADD PRIMARY KEY (`allocation_id`),
  ADD KEY `fk_asset_allocations_asset_id` (`asset_id`),
  ADD KEY `fk_asset_allocations_from_location_id` (`from_location_id`),
  ADD KEY `fk_asset_allocations_to_location_id` (`to_location_id`),
  ADD KEY `fk_asset_allocations_custodian_id` (`custodian_id`);

--
-- Indexes for table `asset_categories`
--
ALTER TABLE `asset_categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `asset_disposals`
--
ALTER TABLE `asset_disposals`
  ADD PRIMARY KEY (`disposal_id`),
  ADD UNIQUE KEY `asset_id` (`asset_id`),
  ADD KEY `fk_asset_disposals_approved_by` (`approved_by`);

--
-- Indexes for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `fk_audit_log_user_id` (`user_id`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`department_id`),
  ADD UNIQUE KEY `department_name` (`department_name`);

--
-- Indexes for table `depreciation`
--
ALTER TABLE `depreciation`
  ADD PRIMARY KEY (`depreciation_id`),
  ADD KEY `fk_depreciation_asset_id` (`asset_id`);

--
-- Indexes for table `locations`
--
ALTER TABLE `locations`
  ADD PRIMARY KEY (`location_id`),
  ADD UNIQUE KEY `location_name` (`location_name`);

--
-- Indexes for table `maintenance_records`
--
ALTER TABLE `maintenance_records`
  ADD PRIMARY KEY (`maintenance_id`),
  ADD KEY `fk_maintenance_records_asset_id` (`asset_id`);

--
-- Indexes for table `staff`
--
ALTER TABLE `staff`
  ADD PRIMARY KEY (`staff_id`),
  ADD UNIQUE KEY `staff_no` (`staff_no`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `stock_issues`
--
ALTER TABLE `stock_issues`
  ADD PRIMARY KEY (`issue_id`),
  ADD KEY `fk_stock_issues_item_id` (`item_id`),
  ADD KEY `fk_stock_issues_department_id` (`department_id`),
  ADD KEY `fk_stock_issues_issued_to` (`issued_to`),
  ADD KEY `fk_stock_issues_issued_by` (`issued_by`);

--
-- Indexes for table `stock_items`
--
ALTER TABLE `stock_items`
  ADD PRIMARY KEY (`item_id`),
  ADD UNIQUE KEY `item_code` (`item_code`),
  ADD KEY `fk_stock_items_category_id` (`category_id`);

--
-- Indexes for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  ADD PRIMARY KEY (`receipt_id`),
  ADD KEY `fk_stock_receipts_item_id` (`item_id`),
  ADD KEY `fk_stock_receipts_received_by` (`received_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- Indexes for table `verification_exercises`
--
ALTER TABLE `verification_exercises`
  ADD PRIMARY KEY (`verification_id`),
  ADD KEY `fk_verification_exercises_asset_id` (`asset_id`),
  ADD KEY `fk_verification_exercises_verified_by` (`verified_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `assets`
--
ALTER TABLE `assets`
  MODIFY `asset_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `asset_allocations`
--
ALTER TABLE `asset_allocations`
  MODIFY `allocation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `asset_categories`
--
ALTER TABLE `asset_categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `asset_disposals`
--
ALTER TABLE `asset_disposals`
  MODIFY `disposal_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_log`
--
ALTER TABLE `audit_log`
  MODIFY `log_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `department_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `depreciation`
--
ALTER TABLE `depreciation`
  MODIFY `depreciation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `locations`
--
ALTER TABLE `locations`
  MODIFY `location_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `maintenance_records`
--
ALTER TABLE `maintenance_records`
  MODIFY `maintenance_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `staff`
--
ALTER TABLE `staff`
  MODIFY `staff_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `stock_issues`
--
ALTER TABLE `stock_issues`
  MODIFY `issue_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `stock_items`
--
ALTER TABLE `stock_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  MODIFY `receipt_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `verification_exercises`
--
ALTER TABLE `verification_exercises`
  MODIFY `verification_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assets`
--
ALTER TABLE `assets`
  ADD CONSTRAINT `fk_assets_category_id` FOREIGN KEY (`category_id`) REFERENCES `asset_categories` (`category_id`),
  ADD CONSTRAINT `fk_assets_custodian_id` FOREIGN KEY (`custodian_id`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_assets_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `fk_assets_location_id` FOREIGN KEY (`location_id`) REFERENCES `locations` (`location_id`);

--
-- Constraints for table `asset_allocations`
--
ALTER TABLE `asset_allocations`
  ADD CONSTRAINT `fk_asset_allocations_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`asset_id`),
  ADD CONSTRAINT `fk_asset_allocations_custodian_id` FOREIGN KEY (`custodian_id`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_asset_allocations_from_location_id` FOREIGN KEY (`from_location_id`) REFERENCES `locations` (`location_id`),
  ADD CONSTRAINT `fk_asset_allocations_to_location_id` FOREIGN KEY (`to_location_id`) REFERENCES `locations` (`location_id`);

--
-- Constraints for table `asset_disposals`
--
ALTER TABLE `asset_disposals`
  ADD CONSTRAINT `fk_asset_disposals_approved_by` FOREIGN KEY (`approved_by`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_asset_disposals_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`asset_id`);

--
-- Constraints for table `audit_log`
--
ALTER TABLE `audit_log`
  ADD CONSTRAINT `fk_audit_log_user_id` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`);

--
-- Constraints for table `depreciation`
--
ALTER TABLE `depreciation`
  ADD CONSTRAINT `fk_depreciation_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`asset_id`);

--
-- Constraints for table `maintenance_records`
--
ALTER TABLE `maintenance_records`
  ADD CONSTRAINT `fk_maintenance_records_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`asset_id`);

--
-- Constraints for table `stock_issues`
--
ALTER TABLE `stock_issues`
  ADD CONSTRAINT `fk_stock_issues_department_id` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`),
  ADD CONSTRAINT `fk_stock_issues_issued_by` FOREIGN KEY (`issued_by`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_stock_issues_issued_to` FOREIGN KEY (`issued_to`) REFERENCES `staff` (`staff_id`),
  ADD CONSTRAINT `fk_stock_issues_item_id` FOREIGN KEY (`item_id`) REFERENCES `stock_items` (`item_id`);

--
-- Constraints for table `stock_items`
--
ALTER TABLE `stock_items`
  ADD CONSTRAINT `fk_stock_items_category_id` FOREIGN KEY (`category_id`) REFERENCES `asset_categories` (`category_id`);

--
-- Constraints for table `stock_receipts`
--
ALTER TABLE `stock_receipts`
  ADD CONSTRAINT `fk_stock_receipts_item_id` FOREIGN KEY (`item_id`) REFERENCES `stock_items` (`item_id`),
  ADD CONSTRAINT `fk_stock_receipts_received_by` FOREIGN KEY (`received_by`) REFERENCES `staff` (`staff_id`);

--
-- Constraints for table `verification_exercises`
--
ALTER TABLE `verification_exercises`
  ADD CONSTRAINT `fk_verification_exercises_asset_id` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`asset_id`),
  ADD CONSTRAINT `fk_verification_exercises_verified_by` FOREIGN KEY (`verified_by`) REFERENCES `staff` (`staff_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
