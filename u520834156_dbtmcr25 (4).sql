-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 14, 2025 at 10:37 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `u520834156_dbtmcr25`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('superadmin','admin') DEFAULT 'admin'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`id`, `full_name`, `username`, `email`, `password`, `role`) VALUES
(1, 'superadmin', 'superadmin', 'patriciovivien04@gmail.com', '$2y$10$X3ZuC1eLST7WAjYYTypZsO4V0oMpu6j1xGHqZdpN8I/ksJidXlFay', 'superadmin');

-- --------------------------------------------------------

--
-- Table structure for table `assessment`
--

CREATE TABLE `assessment` (
  `id` int(11) NOT NULL,
  `classification_id` int(11) DEFAULT NULL,
  `kind` varchar(100) DEFAULT NULL,
  `class` varchar(100) DEFAULT NULL,
  `actual_use` varchar(100) DEFAULT NULL,
  `sub_class` varchar(100) DEFAULT NULL,
  `area` decimal(10,2) DEFAULT NULL,
  `Market_Value` decimal(15,2) DEFAULT NULL,
  `unit_value` decimal(10,2) DEFAULT NULL,
  `base_market` decimal(10,2) DEFAULT NULL,
  `adjusted_market_value` decimal(10,2) DEFAULT NULL,
  `assessment_level` decimal(5,2) DEFAULT NULL,
  `assessment_value` decimal(10,2) DEFAULT NULL,
  `assessment_id` int(11) DEFAULT NULL,
  `Property_ID` int(11) DEFAULT NULL,
  `Effectivity_Date` date DEFAULT NULL,
  `Total_Assessed_Value` decimal(15,2) DEFAULT NULL,
  `TD_No` varchar(50) DEFAULT NULL,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `tax_amount` decimal(15,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessment`
--

INSERT INTO `assessment` (`id`, `classification_id`, `kind`, `class`, `actual_use`, `sub_class`, `area`, `Market_Value`, `unit_value`, `base_market`, `adjusted_market_value`, `assessment_level`, `assessment_value`, `assessment_id`, `Property_ID`, `Effectivity_Date`, `Total_Assessed_Value`, `TD_No`, `tax_rate`, `tax_amount`) VALUES
(11, NULL, 'Land', 'Commercial', 'Commercial', NULL, 80.00, NULL, 3000.00, 240000.00, 240000.00, 23.00, 55200.00, NULL, 74, '2025-09-12', NULL, NULL, 3.00, 1656.00);

-- --------------------------------------------------------

--
-- Table structure for table `assessment_levels`
--

CREATE TABLE `assessment_levels` (
  `id` int(11) NOT NULL,
  `property_type` varchar(50) DEFAULT NULL,
  `kind` varchar(50) DEFAULT NULL,
  `min_value` decimal(12,2) DEFAULT NULL,
  `max_value` decimal(12,2) DEFAULT NULL,
  `assessment_level` decimal(5,2) DEFAULT NULL,
  `effectivity_year` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessment_levels`
--

INSERT INTO `assessment_levels` (`id`, `property_type`, `kind`, `min_value`, `max_value`, `assessment_level`, `effectivity_year`) VALUES
(185, 'Residential', 'Machinery', 0.00, 999999999.00, 0.80, 2025),
(186, 'Agricultural', 'Machinery', 0.00, 999999999.00, 0.80, 2025),
(187, 'Commercial/Industrial', 'Machinery', 0.00, 999999999.00, 0.80, 2025),
(188, 'Residential', 'Land', 0.00, 999999999.00, 9.00, 2025),
(189, 'Agricultural', 'Land', 0.00, 999999999.00, 22.00, 2025),
(190, 'Commercial', 'Land', 0.00, 999999999.00, 23.00, 2025),
(191, 'Industrial', 'Land', 0.00, 999999999.00, 23.00, 2025),
(192, 'Mineral', 'Land', 0.00, 999999999.00, 20.00, 2025),
(193, 'Timber land', 'Land', 0.00, 999999999.00, 20.00, 2025),
(243, 'Agricultural', 'Building', 0.00, 300000.00, 25.00, 2025),
(244, 'Agricultural', 'Building', 300000.00, 500000.00, 30.00, 2025),
(245, 'Agricultural', 'Building', 500000.00, 750000.00, 35.00, 2025),
(246, 'Agricultural', 'Building', 750000.00, 1000000.00, 40.00, 2025),
(247, 'Agricultural', 'Building', 1000000.00, 2000000.00, 46.00, 2025),
(248, 'Agricultural', 'Building', 2000000.00, 999999999.00, 50.00, 2025),
(249, 'Commercial/Industrial', 'Building', 0.00, 300000.00, 30.00, 2025),
(250, 'Commercial/Industrial', 'Building', 300000.00, 500000.00, 35.00, 2025),
(251, 'Commercial/Industrial', 'Building', 500000.00, 750000.00, 40.00, 2025),
(252, 'Commercial/Industrial', 'Building', 750000.00, 1000000.00, 50.00, 2025),
(253, 'Commercial/Industrial', 'Building', 1000000.00, 2000000.00, 60.00, 2025),
(254, 'Commercial/Industrial', 'Building', 2000000.00, 5000000.00, 70.00, 2025),
(255, 'Commercial/Industrial', 'Building', 5000000.00, 10000000.00, 75.00, 2025),
(256, 'Commercial/Industrial', 'Building', 10000000.00, 999999999.00, 80.00, 2025),
(257, 'Residential', 'Building', 0.00, 175000.00, 0.00, 2025),
(258, 'Residential', 'Building', 176000.00, 300000.00, 10.00, 2025),
(259, 'Residential', 'Building', 300000.00, 500000.00, 20.00, 2025),
(260, 'Residential', 'Building', 500000.00, 750000.00, 25.00, 2025),
(261, 'Residential', 'Building', 750000.00, 1000000.00, 30.00, 2025),
(262, 'Residential', 'Building', 1000000.00, 2000000.00, 35.00, 2025),
(263, 'Residential', 'Building', 2000000.00, 5000000.00, 40.00, 2025),
(264, 'Residential', 'Building', 5000000.00, 10000000.00, 50.00, 2025),
(265, 'Residential', 'Building', 10000000.00, 999999999.00, 60.00, 2025);

-- --------------------------------------------------------

--
-- Table structure for table `barangay`
--

CREATE TABLE `barangay` (
  `barangay_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `code` varchar(20) DEFAULT NULL,
  `boundary` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `barangay_purok`
--

CREATE TABLE `barangay_purok` (
  `barangay` varchar(50) DEFAULT NULL,
  `purok` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `classification`
--

CREATE TABLE `classification` (
  `class_id` int(11) NOT NULL,
  `class_name` varchar(100) NOT NULL,
  `class_type` varchar(20) DEFAULT 'land'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classification`
--

INSERT INTO `classification` (`class_id`, `class_name`, `class_type`) VALUES
(58, 'Residential', 'land'),
(59, 'Commercial', 'land'),
(60, 'Industrial', 'land'),
(61, 'Timber Land', 'land'),
(62, 'Agricultural', 'land'),
(63, 'Mineral', 'land'),
(64, 'Commercial/Industrial', 'building'),
(65, 'Agricultural', 'building'),
(66, 'Residential', 'building'),
(67, 'Agricultural', 'machinery'),
(68, 'Residential', 'machinery'),
(69, 'Commercial', 'machinery'),
(72, 'Special', 'machinery');

-- --------------------------------------------------------

--
-- Table structure for table `co_owners`
--

CREATE TABLE `co_owners` (
  `id` int(11) NOT NULL,
  `registration_id` int(11) NOT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `fname` varchar(100) NOT NULL,
  `mname` varchar(100) DEFAULT NULL,
  `lname` varchar(100) NOT NULL,
  `contact` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `co_owners`
--

INSERT INTO `co_owners` (`id`, `registration_id`, `owner_id`, `fname`, `mname`, `lname`, `contact`, `address`, `created_at`) VALUES
(1, 34, NULL, 'mama', '', 'mama', '', '', '2025-09-12 17:22:53'),
(2, 35, NULL, 'ko', '', 'paps', '', '', '2025-09-12 17:44:14');

-- --------------------------------------------------------

--
-- Table structure for table `gis_map`
--

CREATE TABLE `gis_map` (
  `id` int(11) NOT NULL,
  `pin` varchar(50) DEFAULT NULL,
  `geojson` text DEFAULT NULL,
  `area` decimal(10,2) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gis_map`
--

INSERT INTO `gis_map` (`id`, `pin`, `geojson`, `area`, `updated_at`) VALUES
(61, '328-02-235-701-', '{\"type\":\"Feature\",\"properties\":{},\"geometry\":{\"type\":\"Polygon\",\"coordinates\":[[[122.870476,10.474103],[122.870476,10.476635],[122.872579,10.476635],[122.872579,10.474103],[122.870476,10.474103]]]}}', 200.00, '2025-08-25 15:57:34'),
(62, '440-50-955-746-', '{\"type\":\"Feature\",\"properties\":{},\"geometry\":{\"type\":\"Polygon\",\"coordinates\":[[[122.871463,10.519034],[122.87115,10.5172],[122.870098,10.518466],[122.871463,10.519034]]]}}', 100.00, '2025-08-25 16:00:46');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `registration_id` int(11) DEFAULT NULL,
  `type` enum('approve','decline','general') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `read_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `registration_id`, `type`, `title`, `message`, `is_read`, `created_at`, `read_at`) VALUES
(1, NULL, 14, 'approve', 'Registration Approved', 'Dear CJ campanil,\n\nYour property registration has been APPROVED!\n\nRegistration Details:\n- PIN: 144-01-6899\n- Property Type: Land\n- Classification: Residential\n- Barangay: 0022\n- Area: 13,447.00 sq.m.\n\nAdmin Remarks: Taxable\n\nYour property is now officially registered in our system. You can now proceed with any related transactions.\n\nThank you for choosing our services.\n\nBest regards,\nProperty Assessment Office', 0, '2025-08-30 18:50:26', NULL),
(2, NULL, 13, 'decline', 'Registration Declined', 'Dear Burikat odelmo,\n\nWe regret to inform you that your property registration has been DECLINED.\n\nRegistration Details:\n- PIN: 144-57-1720\n- Property Type: Land\n- Classification: Industrial\n- Barangay: 0001\n\nPlease contact our office for more information about the reason for decline.\n\nYou may submit a new registration with corrected information.\n\nThank you for your understanding.\n\nBest regards,\nProperty Assessment Office', 0, '2025-08-30 19:05:28', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `owner`
--

CREATE TABLE `owner` (
  `owner_id` int(11) NOT NULL,
  `coowner_id` int(11) NOT NULL,
  `PIN` varchar(100) DEFAULT NULL,
  `Lot_No` varchar(100) DEFAULT NULL,
  `Title_No` varchar(100) DEFAULT NULL,
  `TDN` varchar(100) DEFAULT NULL,
  `Fname` varchar(100) DEFAULT NULL,
  `Mname` varchar(100) DEFAULT NULL,
  `Lname` varchar(100) DEFAULT NULL,
  `Address` text DEFAULT NULL,
  `district` varchar(255) NOT NULL,
  `barangay` varchar(255) NOT NULL,
  `TIN` varchar(30) DEFAULT NULL,
  `Telephone_No` varchar(20) DEFAULT NULL,
  `Contact` varchar(50) DEFAULT NULL,
  `Kind_of_Property` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `owner`
--

INSERT INTO `owner` (`owner_id`, `coowner_id`, `PIN`, `Lot_No`, `Title_No`, `TDN`, `Fname`, `Mname`, `Lname`, `Address`, `district`, `barangay`, `TIN`, `Telephone_No`, `Contact`, `Kind_of_Property`) VALUES
(39, 0, '328022357018829', 'block 10 lot 8', 'T-90290', '366372893742', 'Skyler', 'Alvarez', 'Jang', 'bago city', '01', '', NULL, NULL, NULL, NULL),
(41, 0, '440509557463735', 'block 10 lot 8', 'T-24434', '144700505554', 'hahhah', '', 'jshdsidjsojds', 'bago city', '01', '', NULL, NULL, NULL, NULL),
(44, 0, '440509557463730', 'block 10 lot 9', 'T-24343', '144700512345', 'Vivien', 'Alvarez', 'patricio', 'bago city', '02', '0013', NULL, NULL, NULL, NULL),
(45, 0, '440509557463730', 'block 10 lot 9', 'T-24343', '144700512345', 'Joahua', '', 'paul ', 'Bago city', '02', '0013', NULL, NULL, NULL, NULL),
(46, 0, '292928282992029', 'block 11', 'T-12577', '782720382739', 'Vivien', 'Alvarez', 'patricio', 'bago city', '01', '0022', NULL, NULL, NULL, NULL),
(48, 0, '14402001348948238573', 'block 10 lot 20', 'T-78847', '366372893745', 'Gwapa', '', 'Snow', 'Huwan china', '02', '0013', NULL, NULL, NULL, NULL),
(51, 0, '14402001638487483644', 'block 5 lot 10', 'T-90287', '200289188727', 'Jean', 'D', 'May', 'bacolod city negros occidental', '02', '0016', NULL, NULL, NULL, NULL),
(53, 0, '144-02-0427', '156389639996', 'T-52783', '1111-111-11111', 'Layson', '', 'Vivien', 'Bago city engross occidental', '', '', NULL, 'Patriciovivien@gmail', '', 'Land'),
(54, 0, '144-07-0881', 'lot 3 block 10', 'T-90290', '3663-728-93742', 'Vivien', 'pedilo', 'odelmo', 'HAHAHHAHAHwuoqei[', '', '', NULL, '', '', 'Land'),
(55, 0, '144-02-6372', 'lot 3 block 10', 'T-90290', '3663-728-93742', 'Vivien', 'pedilo', 'odelmo', 'HAHAHHAH', '', '', NULL, '', '', 'Land'),
(63, 0, '144-01-7382', 'block 10 lot 8', 'T-90290', '7202-923-88131', 'chrisjhon', 'alavrez', 'odelmo', 'Kapyyyyyppip', '', '', NULL, '', '', 'Land'),
(64, 0, '144-02-0013-99-099', 'block 10 lot 8', 'T-90298', '201883273873', 'Shong', 'Shang', 'Sheng', 'San Estiban phase 2', '02', '0013', NULL, NULL, NULL, NULL),
(67, 0, '144-01-011-43-5628839', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'Snow', 'A', 'Patricio', 'Bacolod city', '', '', NULL, '', '', 'Land'),
(68, 0, '144-01-0001-53-379', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'mercides', 'A', 'May', 'Mailum, Bago City, Negros Occidental, Region VI (Western Visayas)', '', '', NULL, '', '', 'Land'),
(69, 0, '144-01-0007-73-829', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'kapoy', 'A', 'linte', 'Huwan china', '', '', NULL, '', '', 'Land'),
(70, 0, '144-01-0021-75-899', '73782499284', '', '', 'bebe', '', 'bebe', 'HAHHAHA, Sagpat, Kibungan, Benguet, Cordillera Administrative Region (CAR)', '', '', NULL, NULL, NULL, 'Land'),
(71, 0, '144-02-0004', 'SIAOOOA', '', '', 'ko', '', 'bebe', 'hehhe, Luacan, Dinalupihan, Bataan, Region III (Central Luzon)', '', '', NULL, NULL, NULL, 'Land');

-- --------------------------------------------------------

--
-- Table structure for table `pending_registrations`
--

CREATE TABLE `pending_registrations` (
  `id` int(11) NOT NULL,
  `fname` varchar(100) NOT NULL,
  `mname` varchar(100) DEFAULT NULL,
  `lname` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `tin` varchar(30) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `pin` varchar(100) NOT NULL,
  `lot_no` varchar(100) NOT NULL,
  `title_no` varchar(100) NOT NULL,
  `tdn` varchar(100) NOT NULL,
  `kind_of_property` varchar(100) NOT NULL,
  `classification` varchar(100) NOT NULL,
  `barangay` varchar(100) NOT NULL,
  `area` decimal(10,2) NOT NULL,
  `actual_use` varchar(100) DEFAULT NULL,
  `boundaries` text DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `co_owners` text DEFAULT NULL,
  `status` enum('pending','approved','declined') DEFAULT 'pending',
  `admin_remarks` text DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT current_timestamp(),
  `processed_at` timestamp NULL DEFAULT NULL,
  `processed_by` int(11) DEFAULT NULL,
  `additional_properties` text DEFAULT NULL,
  `notification_sent` tinyint(1) DEFAULT 0,
  `notification_sent_at` timestamp NULL DEFAULT NULL,
  `latitude` varchar(20) DEFAULT NULL,
  `longitude` varchar(20) DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `region` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `street_address` varchar(255) DEFAULT NULL,
  `region_text` varchar(255) DEFAULT NULL,
  `province_text` varchar(255) DEFAULT NULL,
  `city_text` varchar(255) DEFAULT NULL,
  `barangay_text` varchar(255) DEFAULT NULL,
  `property_barangay` varchar(100) DEFAULT NULL,
  `property_barangay_text` varchar(255) DEFAULT NULL,
  `manage_property_action` varchar(50) DEFAULT NULL,
  `revision_reason` varchar(100) DEFAULT NULL,
  `new_classification` varchar(50) DEFAULT NULL,
  `tct_cloa_no` varchar(100) DEFAULT NULL,
  `unit_value` decimal(15,2) DEFAULT 0.00,
  `total_land_value` decimal(15,2) DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `pending_registrations`
--

INSERT INTO `pending_registrations` (`id`, `fname`, `mname`, `lname`, `address`, `tin`, `telephone`, `contact`, `pin`, `lot_no`, `title_no`, `tdn`, `kind_of_property`, `classification`, `barangay`, `area`, `actual_use`, `boundaries`, `remarks`, `co_owners`, `status`, `admin_remarks`, `submitted_at`, `processed_at`, `processed_by`, `additional_properties`, `notification_sent`, `notification_sent_at`, `latitude`, `longitude`, `district`, `email`, `region`, `province`, `city`, `street_address`, `region_text`, `province_text`, `city_text`, `barangay_text`, `property_barangay`, `property_barangay_text`, `manage_property_action`, `revision_reason`, `new_classification`, `tct_cloa_no`, `unit_value`, `total_land_value`) VALUES
(1, 'Vivien', '', 'Patricio', 'Mailum bago city', '', '09274616137', '', '144-01-0000', 'lot 3 block 10', 'T-24343', '1263-734-52763', 'Land', 'Commercial', '0021', 2000.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 14:07:55', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(2, 'Vivien', '', 'PAu', 'block 10 bagio city', '', '09274616137', '', '144-02-0000', 'lot 3 block 10', 'T-24343', '1263-734-52763', 'Land', 'Industrial', '0017', 2000.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'approved', '', '2025-08-30 14:15:33', '2025-09-03 21:31:51', 8, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(3, 'Vivien', '', 'PAu', 'Bago city', '', '09274616137', '', '144-01-0675', 'lot 3 block 10', 'T-24343', '1263-734-52763', 'Land', 'Commercial', '0021', 2000.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 14:25:15', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(4, 'emie', '', 'odelmo', 'bacolod city', '', '09274616137', '', '157-67-3889', 'lot 5', 'T-62718', '6372-893-02012', 'Land', 'Residential', '0001', 2000.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 15:26:55', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(5, 'CJ', '', 'campanil', 'Bacolod  Golden field', '', '09245653632', '', '144-01-0777', 'block 10 lot 11', 'T-83792', '0981-726-53653', 'Land', 'Commercial', '0021', 2000.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 15:33:39', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(6, 'CJ', '', 'odelmo', 'bago city', '', '09245653632', '', '144-02-6004', 'block 10 lot 11', 'T-83796', '0981-726-53653', 'Land', 'Agricultural', '0008', 165.80, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 15:47:31', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(7, 'Vivien', '', 'campanil', 'HAHHAHAhakaiou', '', '09274616137', '', '144-01-0637', 'block 10 lot 9', 'T-90290', '7291-830-10391', 'Land', 'Industrial', '0022', 2000.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 15:52:33', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(8, 'paraisro', '', 'Via', 'HHAHAHHAH', '', '', '', '144-01-7266', 'bock 10 lot 8', 'T-31317', '2436-238-19101', 'Land', 'Agricultural', '0021', 175.20, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 16:02:59', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(9, 'chrisjhon', 'alavrez', 'odelmo', 'Kapyyyyyppip', '', '', '', '144-01-7382', 'block 10 lot 8', 'T-90290', '7202-923-88131', 'Land', 'Commercial', '0020', 80.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'approved', '', '2025-08-30 16:09:07', '2025-09-04 00:18:50', 8, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(10, 'emie', '', 'campanil', 'HAHHAHAHHA', '', '', '', '144-01-0003', 'lot 3 block 10', 'T-90290', '7392-038-42232', 'Land', 'Residential', '0021', 80.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', NULL, '2025-08-30 16:17:44', NULL, NULL, '[]', 0, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(11, 'Vivien', 'pedilo', 'odelmo', 'HAHAHHAH', '', '', '', '144-02-6372', 'lot 3 block 10', 'T-90290', '3663-728-93742', 'Land', 'Commercial', '0016', 7654.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'approved', '', '2025-08-30 17:42:28', '2025-09-03 21:17:09', 8, '[]', 0, NULL, '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(12, 'Vivien', 'pedilo', 'odelmo', 'HAHAHHAHAHwuoqei[', '', '', '', '144-07-0881', 'lot 3 block 10', 'T-90290', '3663-728-93742', 'Land', 'Residential', '0001', 15357.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'pending', '', '2025-08-30 17:45:51', '2025-09-03 21:04:32', 8, '[]', 0, NULL, '', '', NULL, 'paulj.candelario@gmail.com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(13, 'Burikat', '', 'odelmo', 'HAHKAi0iw02wq-', '', '', '', '144-57-1720', 'block 10 lot 10', 'T-73629', '6739-220-12111', 'Land', 'Industrial', '0001', 89244.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'declined', '', '2025-08-30 18:02:25', '2025-08-30 19:05:28', 9, '[]', 1, '2025-08-30 19:05:28', '', '', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(14, 'CJ', '', 'campanil', 'KApoyyy', '', '', '', '144-01-6899', 'lot 10', 'T-18207', '0981-726-25638', 'Land', 'Residential', '0022', 13447.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'approved', 'Taxable', '2025-08-30 18:17:17', '2025-08-30 18:50:26', 9, '[]', 1, '2025-08-30 18:50:26', '10.532032', '122.857753', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(15, 'Layson', '', 'Vivien', 'Bago city engross occidental', '', 'Patriciovivien@gmail', '', '144-02-0427', '156389639996', 'T-52783', '1111-111-11111', 'Land', 'Commercial', '0008', 80.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\",\"percentage\":\"\"}]', 'approved', '213312312', '2025-08-31 04:12:48', '2025-09-03 21:04:08', 8, '[]', 0, NULL, '10.530000', '122.830000', '02', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(16, 'Snow', 'A', 'Patricio', 'Bacolod city', '', '', '', '144-01-011-43-5628839', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'Land', 'Agricultural', '011', 200.00, 'House', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'approved', '', '2025-09-06 17:19:30', '2025-09-06 17:33:01', 9, '{\"1\":{\"district\":\"01\",\"barangay\":\"012\",\"tdn\":\"6378-292-01300\",\"pin\":\"144-01-012-\",\"title_no\":\"T-53672\",\"lot_no\":\"LOT10BLOCK45\",\"date\":\"2025-09-06\",\"survey_no\":\"\",\"city_province\":\"BAGO CITY, NEGROS OCCIDENTAL\",\"classification\":\"Commercial\",\"area\":190.4,\"unit_value\":3000,\"actual_use\":\"\",\"boundaries\":\"\",\"remarks\":\"\",\"co_owners\":[]}}', 0, NULL, '10.5379', '122.8353', '01', 'patriciovivien04@gmail.com', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(17, 'mercides', 'A', 'May', 'Mailum, Bago City, Negros Occidental, Region VI (Western Visayas)', '', '', '', '144-01-0001-53-379', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'Land', 'Agricultural', '064502016', 2344433.00, '', '', '', '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'approved', '', '2025-09-08 19:58:11', '2025-09-08 19:58:54', 9, '[]', 0, NULL, '10.535678', '122.838152', '', 'patriciovivien04@gmail.com', '06', '0645', '064502', '', 'Region VI (Western Visayas)', 'Negros Occidental', 'Bago City', 'Mailum', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(18, 'Paul Joshua', '', 'candelario', 'seahorse, Lag-Asan, Bago City, Negros Occidental, Region VI (Western Visayas)', '', '', '', '144-01-0021-48-930', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'Land', 'Residential', '064502013', 203.00, 'House', NULL, NULL, '[{\"lname\":\"Patricio\",\"fname\":\"Vivien\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 15:56:19', NULL, NULL, '{\"1\":{\"district\":\"01\",\"barangay\":\"022\",\"tdn\":\"6320-204-98593\",\"pin\":\"144-01-0226-47-839\",\"title_no\":\"T-53677\",\"lot_no\":\"LOT10BLOCK67\",\"date\":\"2025-09-09\",\"survey_no\":\"\",\"city_province\":\"BAGO CITY, NEGROS OCCIDENTAL\",\"classification\":\"Commercial\",\"area\":0,\"unit_value\":5000000,\"actual_use\":\"\",\"co_owners\":[]}}', 0, NULL, '10.540000', '122.840000', '', 'patriciovivien04@gmail.com', '06', '0645', '064502', 'seahorse', 'Region VI (Western Visayas)', 'Negros Occidental', 'Bago City', 'Lag-Asan', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(19, 'Snow white', 'A', 'Patricio', 'Huwan china', '', '', '', '144-02-0016-88-098', 'BLOCK10LOT8', 'T-25555', '2002-938-21333', 'Land', 'Residential', '129804027', 300.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 16:05:23', NULL, NULL, '[]', 0, NULL, '10.535000', '122.835000', '', 'patriciovivien04@gmail.com', '12', '1298', '129804', 'Huwan china', 'Region XII (SOCCSKSARGEN)', 'Cotabato City', 'Cotabato City', 'Rosary Heights VIII', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(20, 'Roy', 'A', 'Roy', 'Barangay 283, San Nicolas, Ncr, City Of Manila, First District, National Capital Region (NCR)', '', '', '', '144-02-0004-83-083', 'BLOCK10LOT0', 'T-25554', '2002-938-21333', 'Land', 'Commercial', '133904016', 300.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 16:11:02', NULL, NULL, '[]', 0, NULL, '10.535000', '122.835000', '', 'patriciovivien04@gmail.com', '13', '1339', '133904', '', 'National Capital Region (NCR)', 'Ncr, City Of Manila, First District', 'San Nicolas', 'Barangay 283', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(21, 'Roy', 'A', 'Roy', 'Huwan china, Santa Teresa, Magsaysay, Occidental Mindoro, MIMAROPA', '', '', '', '144-01-0011-39-293', 'HEIO2002', 'T-22889', '2002-938-21333', 'Land', 'Commercial', '034903012', 300.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 17:03:34', NULL, NULL, '[]', 0, NULL, '10.540000', '122.840000', '', 'patriciovivien04@gmail.com', '03', '0349', '034903', 'Huwan china', 'Region III (Central Luzon)', 'Nueva Ecija', 'Cabanatuan City', 'Barlis', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(22, 'Snow', 'A', 'Patricio', 'Huwan china', '', '', '', '144-02-0002-98-654', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'Land', 'Agricultural', '042114023', 779702.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 17:20:48', NULL, NULL, '[]', 0, NULL, '10.542700', '122.843400', '', 'patriciovivien04@gmail.com', '04', '0421', '042114', 'Huwan china', 'Region IV-A (CALABARZON)', 'Cavite', 'Mendez (Mendez-nuñez)', 'Miguel Mojica', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(23, 'jam', 'lab', 'epe', 'Huwan china', '', '', '', '144-02-0004-85-829', 'HDI9W011', 'T-63829', '2002-938-21333', 'Land', 'Agricultural', '042103010', 399.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 17:27:23', NULL, NULL, '[]', 0, NULL, '10.535000', '122.835000', '', 'patriciovivien04@gmail.com', '04', '0421', '042103', 'Huwan china', 'Region IV-A (CALABARZON)', 'Cavite', 'Bacoor City', 'Ligas I', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(24, 'Snow', 'A', 'Patricio', 'Huwan china', '', '', '', '144-01-0009-98-556', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'Land', 'Commercial', '031408015', 779683.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 17:31:48', NULL, NULL, '[]', 0, NULL, '10.550000', '122.850000', '', 'patriciovivien04@gmail.com', '03', '0314', '031408', 'Huwan china', 'Region III (Central Luzon)', 'Bulacan', 'Guiguinto', 'Tuktukan', NULL, NULL, NULL, NULL, NULL, NULL, 0.00, 0.00),
(25, 'Snow', 'Alvarez', 'Patricio', 'Bacolod city', '', '', '', '144-02-0003-79-298', 'EY838439-53-', 'T-93094', '3810-381-33139', 'Land', 'Residential', '021513016', 2997.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-09 17:37:12', NULL, NULL, '[]', 0, NULL, '10.550000', '122.850000', '', 'patriciovivien04@gmail.com', '02', '0215', '021513', 'Bacolod city', 'Region II (Cagayan Valley)', 'Cagayan', 'Gattaran', 'Capissayan Sur', '0003', 'ALIANZA', NULL, NULL, NULL, NULL, 0.00, 0.00),
(26, 'kapoy', 'A', 'linte', 'Huwan china', '', '', '', '144-01-0007-73-829', 'BLOCK10LOT7', 'T-24444', '2002-938-21222', 'Land', 'Commercial', '112410016', 779670.00, '', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'approved', '', '2025-09-09 17:40:17', '2025-09-09 17:47:08', 9, '[]', 0, NULL, '10.555000', '122.855000', '', 'patriciovivien04@gmail.com', '11', '1124', '112410', 'Huwan china', 'Region XI (Davao Region)', 'Davao Del Sur', 'Matanao', 'La Suerte', '0007', 'BALINGASAG', NULL, NULL, NULL, NULL, 0.00, 0.00),
(27, 'Alvarez', 'Patricio', 'Vivien', 'Huwan china, Pinamuno, San Isidro, Davao Del Norte, Region XI (Davao Region)', NULL, NULL, NULL, '144-01-0021-94-098', 'BLOCK10LOT7', '', '', 'Land', 'Residential', '097210014', 300.00, 'Residential', NULL, NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-12 13:16:12', NULL, NULL, '[]', 0, NULL, '10.540000', '122.840000', '', 'Patriciovivien04@gmail.com', '09', '0972', '097210', 'Huwan china', 'Region IX (Zamboanga Peninzula)', 'Zamboanga Del Norte', 'Polanco', 'Macleodes', '0021', 'SAGASA', NULL, NULL, NULL, NULL, 0.00, 0.00),
(28, 'Mark', '', 'Angelo', 'HAHHAH, Bannawag, Angadanan, Isabela, Region II (Cagayan Valley)', NULL, NULL, NULL, '144-01-0006-54-678', 'BLOCK10LOT8', '', '', 'Land', 'Residential', '023102004', 203.00, '', 'North: north; South: south; West: easrt', NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-12 15:26:32', NULL, NULL, '[]', 0, NULL, '10.540000', '122.840000', '', 'Patriciovivien04@gmail.com', '02', '0231', '023102', 'HAHHAH', 'Region II (Cagayan Valley)', 'Isabela', 'Angadanan', 'Bannawag', '0006', 'BAGROY', NULL, NULL, NULL, NULL, 0.00, 0.00),
(29, 'jan', '', 'jan', 'hhehehhe, Poblacion IX, Cotabato City, Cotabato City, Region XII (SOCCSKSARGEN)', NULL, NULL, NULL, '144-02-0003-68-264', 'LOT2', '', '', 'Land', 'Residential', '129804019', 203.00, '', 'North: north; East: est; South: sout; West: west', NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-12 15:32:22', NULL, NULL, '[]', 0, NULL, '10.550000', '122.850000', '', 'Patriciovivien04@gmail.com', '12', '1298', '129804', 'hhehehhe', 'Region XII (SOCCSKSARGEN)', 'Cotabato City', 'Cotabato City', 'Poblacion IX', '0003', 'ALIANZA', NULL, NULL, NULL, NULL, 0.00, 0.00),
(30, 'ranier', '', 'ranier', 'hayss, Barangay 761, Santa Ana, Ncr, City Of Manila, First District, National Capital Region (NCR)', NULL, NULL, NULL, '144-01-0022-75-898', 'BLOCK10LOT7', '', '', 'Land', 'Residential', '133914017', 1998.00, '', 'North: north; East: east; South: south; West: west', NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-12 15:39:45', NULL, NULL, '[]', 0, NULL, '10.530100', '122.859600', '', 'Patriciovivien04@gmail.com', '13', '1339', '133914', 'hayss', 'National Capital Region (NCR)', 'Ncr, City Of Manila, First District', 'Santa Ana', 'Barangay 761', '0022', 'SAMPNIT', NULL, NULL, NULL, NULL, 0.00, 0.00),
(31, 'paul', '', 'paul', 'meow, Suligan (Babuan Island), Tabuan-lasa, Basilan, Autonomous Region in Muslim Mindanao (ARMM)', NULL, NULL, NULL, '144-02-0003-85-879', '67389990395-', '', '', 'Land', 'Residential', '150713009', 203.00, '', 'North: HAHHA; East: HAHHAH; South: HHAHAH; West: HAHHAHAH', NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-12 15:44:16', NULL, NULL, '[]', 0, NULL, '10.550000', '122.850000', '', 'Patriciovivien04@gmail.com', '15', '1507', '150713', 'meow', 'Autonomous Region in Muslim Mindanao (ARMM)', 'Basilan', 'Tabuan-lasa', 'Suligan (Babuan Island)', '0003', 'ALIANZA', NULL, NULL, NULL, NULL, 0.00, 0.00),
(32, 'Jake', '', 'May', 'HEHHEHH, Poblacion (Lumbatan), Lumbatan, Lanao Del Sur, Autonomous Region in Muslim Mindanao (ARMM)', NULL, NULL, NULL, '144-01-0021-85-937', '1324526673', '', '', 'Land', 'Residential', '153612043', 2997.00, '', 'North: north; East: south; South: west; West: est', NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'pending', NULL, '2025-09-12 16:44:01', NULL, NULL, '[]', 0, NULL, '10.540000', '122.840000', '', 'Patriciovivien04@gmail.com', '15', '1536', '153612', 'HEHHEHH', 'Autonomous Region in Muslim Mindanao (ARMM)', 'Lanao Del Sur', 'Lumbatan', 'Poblacion (Lumbatan)', '0021', 'SAGASA', 'revision', 'classification_change', 'residential', 'T-63772', 4000.00, 11988000.00),
(33, 'jusko', '', 'hay', 'juskoo, Barangay 318, Santa Cruz, City Of Manila, National Capital Region (NCR)', NULL, NULL, NULL, '144-01-0023-98-479', 'BLOCK10LOT9', '', '', 'Land', 'Residential', '133905020', 1998.00, '', 'North: h; East: h; South: h; West: h', NULL, '[{\"lname\":\"\",\"fname\":\"\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'declined', '', '2025-09-12 16:55:00', '2025-09-13 09:56:14', 9, '[]', 0, NULL, '10.535000', '122.835000', '', 'Patriciovivien04@gmail.com', '13', '1339', '133905', 'juskoo', 'National Capital Region (NCR)', 'City Of Manila', 'Santa Cruz', 'Barangay 318', '0023', 'TABUNAN', 'revision', 'classification_change', 'residential', 'T-66737', 30000.00, 59940000.00),
(34, 'bebe', '', 'bebe', 'HAHHAHA, Sagpat, Kibungan, Benguet, Cordillera Administrative Region (CAR)', NULL, NULL, NULL, '144-01-0021-75-899', '73782499284', '', '', 'Land', 'Agricultural', '141109006', 2997.00, '', 'North: north; East: est; South: sout; West: est', NULL, '[{\"lname\":\"mama\",\"fname\":\"mama\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'approved', '', '2025-09-12 17:22:12', '2025-09-12 17:22:53', 9, '[]', 0, NULL, '10.540000', '122.840000', '', 'Patriciovivien04@gmail.com', '14', '1411', '141109', 'HAHHAHA', 'Cordillera Administrative Region (CAR)', 'Benguet', 'Kibungan', 'Sagpat', '0021', 'SAGASA', '', '', '', 'T-77482', 5000.00, 14985000.00),
(35, 'ko', '', 'bebe', 'hehhe, Luacan, Dinalupihan, Bataan, Region III (Central Luzon)', NULL, NULL, NULL, '144-02-0004', 'SIAOOOA', '', '', 'Land', 'Agricultural', '030804016', 20053.00, '', 'North: north; East: h; South: k; West: k', NULL, '[{\"lname\":\"paps\",\"fname\":\"ko\",\"mname\":\"\",\"contact\":\"\",\"address\":\"\"}]', 'approved', '', '2025-09-12 17:43:51', '2025-09-12 17:44:14', 9, '[]', 0, NULL, '10.535000', '122.835000', '', 'Patriciovivien04@gmail.com', '03', '0308', '030804', 'hehhe', 'Region III (Central Luzon)', 'Bataan', 'Dinalupihan', 'Luacan', '0004', 'ATIPULUAN', 'new_declaration', '', '', 'T-74838', 4990.00, 100064470.00);

-- --------------------------------------------------------

--
-- Table structure for table `ph_barangays`
--

CREATE TABLE `ph_barangays` (
  `id` int(11) NOT NULL,
  `barangay_code` varchar(20) NOT NULL,
  `barangay_name` varchar(255) NOT NULL,
  `psgc_code` varchar(20) NOT NULL,
  `city_code` varchar(20) NOT NULL,
  `province_code` varchar(20) NOT NULL,
  `region_code` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ph_barangays`
--

INSERT INTO `ph_barangays` (`id`, `barangay_code`, `barangay_name`, `psgc_code`, `city_code`, `province_code`, `region_code`, `created_at`) VALUES
(1, '', '', '', '012801', '0128', '01', '2025-09-08 18:13:42');

-- --------------------------------------------------------

--
-- Table structure for table `ph_cities`
--

CREATE TABLE `ph_cities` (
  `id` int(11) NOT NULL,
  `city_code` varchar(20) NOT NULL,
  `city_name` varchar(255) NOT NULL,
  `psgc_code` varchar(20) NOT NULL,
  `province_code` varchar(20) NOT NULL,
  `region_code` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ph_cities`
--

INSERT INTO `ph_cities` (`id`, `city_code`, `city_name`, `psgc_code`, `province_code`, `region_code`, `created_at`) VALUES
(1, '012801', 'Adams', '012801000', '0128', '01', '2025-09-08 18:13:39'),
(2, '012802', 'Bacarra', '012802000', '0128', '01', '2025-09-08 18:13:39'),
(3, '012803', 'Badoc', '012803000', '0128', '01', '2025-09-08 18:13:39'),
(4, '012804', 'Bangui', '012804000', '0128', '01', '2025-09-08 18:13:39'),
(5, '012805', 'City Of Batac', '012805000', '0128', '01', '2025-09-08 18:13:39'),
(6, '012806', 'Burgos', '012806000', '0128', '01', '2025-09-08 18:13:39'),
(7, '012807', 'Carasi', '012807000', '0128', '01', '2025-09-08 18:13:39'),
(8, '012808', 'Currimao', '012808000', '0128', '01', '2025-09-08 18:13:39'),
(9, '012809', 'Dingras', '012809000', '0128', '01', '2025-09-08 18:13:39'),
(10, '012810', 'Dumalneg', '012810000', '0128', '01', '2025-09-08 18:13:39'),
(11, '012811', 'Banna (Espiritu)', '012811000', '0128', '01', '2025-09-08 18:13:39'),
(12, '012812', 'Laoag City (Capital)', '012812000', '0128', '01', '2025-09-08 18:13:39'),
(13, '012813', 'Marcos', '012813000', '0128', '01', '2025-09-08 18:13:39'),
(14, '012814', 'Nueva Era', '012814000', '0128', '01', '2025-09-08 18:13:39'),
(15, '012815', 'Pagudpud', '012815000', '0128', '01', '2025-09-08 18:13:39'),
(16, '012816', 'Paoay', '012816000', '0128', '01', '2025-09-08 18:13:39'),
(17, '012817', 'Pasuquin', '012817000', '0128', '01', '2025-09-08 18:13:39'),
(18, '012818', 'Piddig', '012818000', '0128', '01', '2025-09-08 18:13:39'),
(19, '012819', 'Pinili', '012819000', '0128', '01', '2025-09-08 18:13:39'),
(20, '012820', 'San Nicolas', '012820000', '0128', '01', '2025-09-08 18:13:39'),
(21, '012821', 'Sarrat', '012821000', '0128', '01', '2025-09-08 18:13:39'),
(22, '012822', 'Solsona', '012822000', '0128', '01', '2025-09-08 18:13:39'),
(23, '012823', 'Vintar', '012823000', '0128', '01', '2025-09-08 18:13:39'),
(24, '012901', 'Alilem', '012901000', '0129', '01', '2025-09-08 18:13:39'),
(25, '012902', 'Banayoyo', '012902000', '0129', '01', '2025-09-08 18:13:39'),
(26, '012903', 'Bantay', '012903000', '0129', '01', '2025-09-08 18:13:39'),
(27, '012904', 'Burgos', '012904000', '0129', '01', '2025-09-08 18:13:39'),
(28, '012905', 'Cabugao', '012905000', '0129', '01', '2025-09-08 18:13:39'),
(29, '012906', 'City Of Candon', '012906000', '0129', '01', '2025-09-08 18:13:39'),
(30, '012907', 'Caoayan', '012907000', '0129', '01', '2025-09-08 18:13:39'),
(31, '012908', 'Cervantes', '012908000', '0129', '01', '2025-09-08 18:13:39'),
(32, '012909', 'Galimuyod', '012909000', '0129', '01', '2025-09-08 18:13:39'),
(33, '012910', 'Gregorio Del Pilar (Concepcion)', '012910000', '0129', '01', '2025-09-08 18:13:39'),
(34, '012911', 'Lidlidda', '012911000', '0129', '01', '2025-09-08 18:13:39'),
(35, '012912', 'Magsingal', '012912000', '0129', '01', '2025-09-08 18:13:39'),
(36, '012913', 'Nagbukel', '012913000', '0129', '01', '2025-09-08 18:13:39'),
(37, '012914', 'Narvacan', '012914000', '0129', '01', '2025-09-08 18:13:39'),
(38, '012915', 'Quirino (Angkaki)', '012915000', '0129', '01', '2025-09-08 18:13:39'),
(39, '012916', 'Salcedo (Baugen)', '012916000', '0129', '01', '2025-09-08 18:13:39'),
(40, '012917', 'San Emilio', '012917000', '0129', '01', '2025-09-08 18:13:39'),
(41, '012918', 'San Esteban', '012918000', '0129', '01', '2025-09-08 18:13:39'),
(42, '012919', 'San Ildefonso', '012919000', '0129', '01', '2025-09-08 18:13:39'),
(43, '012920', 'San Juan (Lapog)', '012920000', '0129', '01', '2025-09-08 18:13:39'),
(44, '012921', 'San Vicente', '012921000', '0129', '01', '2025-09-08 18:13:39'),
(45, '012922', 'Santa', '012922000', '0129', '01', '2025-09-08 18:13:39'),
(46, '012923', 'Santa Catalina', '012923000', '0129', '01', '2025-09-08 18:13:39'),
(47, '012924', 'Santa Cruz', '012924000', '0129', '01', '2025-09-08 18:13:39'),
(48, '012925', 'Santa Lucia', '012925000', '0129', '01', '2025-09-08 18:13:39'),
(49, '012926', 'Santa Maria', '012926000', '0129', '01', '2025-09-08 18:13:39'),
(50, '012927', 'Santiago', '012927000', '0129', '01', '2025-09-08 18:13:39'),
(51, '012928', 'Santo Domingo', '012928000', '0129', '01', '2025-09-08 18:13:39'),
(52, '012929', 'Sigay', '012929000', '0129', '01', '2025-09-08 18:13:39'),
(53, '012930', 'Sinait', '012930000', '0129', '01', '2025-09-08 18:13:39'),
(54, '012931', 'Sugpon', '012931000', '0129', '01', '2025-09-08 18:13:39'),
(55, '012932', 'Suyo', '012932000', '0129', '01', '2025-09-08 18:13:39'),
(56, '012933', 'Tagudin', '012933000', '0129', '01', '2025-09-08 18:13:39'),
(57, '012934', 'City Of Vigan (Capital)', '012934000', '0129', '01', '2025-09-08 18:13:39'),
(58, '013301', 'Agoo', '013301000', '0133', '01', '2025-09-08 18:13:39'),
(59, '013302', 'Aringay', '013302000', '0133', '01', '2025-09-08 18:13:39'),
(60, '013303', 'Bacnotan', '013303000', '0133', '01', '2025-09-08 18:13:39'),
(61, '013304', 'Bagulin', '013304000', '0133', '01', '2025-09-08 18:13:39'),
(62, '013305', 'Balaoan', '013305000', '0133', '01', '2025-09-08 18:13:39'),
(63, '013306', 'Bangar', '013306000', '0133', '01', '2025-09-08 18:13:39'),
(64, '013307', 'Bauang', '013307000', '0133', '01', '2025-09-08 18:13:39'),
(65, '013308', 'Burgos', '013308000', '0133', '01', '2025-09-08 18:13:39'),
(66, '013309', 'Caba', '013309000', '0133', '01', '2025-09-08 18:13:39'),
(67, '013310', 'Luna', '013310000', '0133', '01', '2025-09-08 18:13:39'),
(68, '013311', 'Naguilian', '013311000', '0133', '01', '2025-09-08 18:13:39'),
(69, '013312', 'Pugo', '013312000', '0133', '01', '2025-09-08 18:13:39'),
(70, '013313', 'Rosario', '013313000', '0133', '01', '2025-09-08 18:13:39'),
(71, '013314', 'City Of San Fernando (Capital)', '013314000', '0133', '01', '2025-09-08 18:13:39'),
(72, '013315', 'San Gabriel', '013315000', '0133', '01', '2025-09-08 18:13:39'),
(73, '013316', 'San Juan', '013316000', '0133', '01', '2025-09-08 18:13:39'),
(74, '013317', 'Santo Tomas', '013317000', '0133', '01', '2025-09-08 18:13:39'),
(75, '013318', 'Santol', '013318000', '0133', '01', '2025-09-08 18:13:39'),
(76, '013319', 'Sudipen', '013319000', '0133', '01', '2025-09-08 18:13:39'),
(77, '013320', 'Tubao', '013320000', '0133', '01', '2025-09-08 18:13:39'),
(78, '015501', 'Agno', '015501000', '0155', '01', '2025-09-08 18:13:39'),
(79, '015502', 'Aguilar', '015502000', '0155', '01', '2025-09-08 18:13:39'),
(80, '015503', 'City Of Alaminos', '015503000', '0155', '01', '2025-09-08 18:13:39'),
(81, '015504', 'Alcala', '015504000', '0155', '01', '2025-09-08 18:13:39'),
(82, '015505', 'Anda', '015505000', '0155', '01', '2025-09-08 18:13:39'),
(83, '015506', 'Asingan', '015506000', '0155', '01', '2025-09-08 18:13:39'),
(84, '015507', 'Balungao', '015507000', '0155', '01', '2025-09-08 18:13:39'),
(85, '015508', 'Bani', '015508000', '0155', '01', '2025-09-08 18:13:39'),
(86, '015509', 'Basista', '015509000', '0155', '01', '2025-09-08 18:13:39'),
(87, '015510', 'Bautista', '015510000', '0155', '01', '2025-09-08 18:13:39'),
(88, '015511', 'Bayambang', '015511000', '0155', '01', '2025-09-08 18:13:39'),
(89, '015512', 'Binalonan', '015512000', '0155', '01', '2025-09-08 18:13:39'),
(90, '015513', 'Binmaley', '015513000', '0155', '01', '2025-09-08 18:13:39'),
(91, '015514', 'Bolinao', '015514000', '0155', '01', '2025-09-08 18:13:39'),
(92, '015515', 'Bugallon', '015515000', '0155', '01', '2025-09-08 18:13:39'),
(93, '015516', 'Burgos', '015516000', '0155', '01', '2025-09-08 18:13:39'),
(94, '015517', 'Calasiao', '015517000', '0155', '01', '2025-09-08 18:13:39'),
(95, '015518', 'Dagupan City', '015518000', '0155', '01', '2025-09-08 18:13:39'),
(96, '015519', 'Dasol', '015519000', '0155', '01', '2025-09-08 18:13:39'),
(97, '015520', 'Infanta', '015520000', '0155', '01', '2025-09-08 18:13:39'),
(98, '015521', 'Labrador', '015521000', '0155', '01', '2025-09-08 18:13:39'),
(99, '015522', 'Lingayen (Capital)', '015522000', '0155', '01', '2025-09-08 18:13:39'),
(100, '015523', 'Mabini', '015523000', '0155', '01', '2025-09-08 18:13:39'),
(101, '015524', 'Malasiqui', '015524000', '0155', '01', '2025-09-08 18:13:39'),
(102, '015525', 'Manaoag', '015525000', '0155', '01', '2025-09-08 18:13:39'),
(103, '015526', 'Mangaldan', '015526000', '0155', '01', '2025-09-08 18:13:39'),
(104, '015527', 'Mangatarem', '015527000', '0155', '01', '2025-09-08 18:13:39'),
(105, '015528', 'Mapandan', '015528000', '0155', '01', '2025-09-08 18:13:39'),
(106, '015529', 'Natividad', '015529000', '0155', '01', '2025-09-08 18:13:39'),
(107, '015530', 'Pozorrubio', '015530000', '0155', '01', '2025-09-08 18:13:39'),
(108, '015531', 'Rosales', '015531000', '0155', '01', '2025-09-08 18:13:39'),
(109, '015532', 'San Carlos City', '015532000', '0155', '01', '2025-09-08 18:13:39'),
(110, '015533', 'San Fabian', '015533000', '0155', '01', '2025-09-08 18:13:39'),
(111, '015534', 'San Jacinto', '015534000', '0155', '01', '2025-09-08 18:13:39'),
(112, '015535', 'San Manuel', '015535000', '0155', '01', '2025-09-08 18:13:39'),
(113, '015536', 'San Nicolas', '015536000', '0155', '01', '2025-09-08 18:13:39'),
(114, '015537', 'San Quintin', '015537000', '0155', '01', '2025-09-08 18:13:39'),
(115, '015538', 'Santa Barbara', '015538000', '0155', '01', '2025-09-08 18:13:39'),
(116, '015539', 'Santa Maria', '015539000', '0155', '01', '2025-09-08 18:13:39'),
(117, '015540', 'Santo Tomas', '015540000', '0155', '01', '2025-09-08 18:13:39'),
(118, '015541', 'Sison', '015541000', '0155', '01', '2025-09-08 18:13:39'),
(119, '015542', 'Sual', '015542000', '0155', '01', '2025-09-08 18:13:39'),
(120, '015543', 'Tayug', '015543000', '0155', '01', '2025-09-08 18:13:39'),
(121, '015544', 'Umingan', '015544000', '0155', '01', '2025-09-08 18:13:39'),
(122, '015545', 'Urbiztondo', '015545000', '0155', '01', '2025-09-08 18:13:39'),
(123, '015546', 'City Of Urdaneta', '015546000', '0155', '01', '2025-09-08 18:13:39'),
(124, '015547', 'Villasis', '015547000', '0155', '01', '2025-09-08 18:13:39'),
(125, '015548', 'Laoac', '015548000', '0155', '01', '2025-09-08 18:13:39'),
(126, '020901', 'Basco (Capital)', '020901000', '0209', '02', '2025-09-08 18:13:39'),
(127, '020902', 'Itbayat', '020902000', '0209', '02', '2025-09-08 18:13:39'),
(128, '020903', 'Ivana', '020903000', '0209', '02', '2025-09-08 18:13:39'),
(129, '020904', 'Mahatao', '020904000', '0209', '02', '2025-09-08 18:13:39'),
(130, '020905', 'Sabtang', '020905000', '0209', '02', '2025-09-08 18:13:39'),
(131, '020906', 'Uyugan', '020906000', '0209', '02', '2025-09-08 18:13:39'),
(132, '021501', 'Abulug', '021501000', '0215', '02', '2025-09-08 18:13:39'),
(133, '021502', 'Alcala', '021502000', '0215', '02', '2025-09-08 18:13:39'),
(134, '021503', 'Allacapan', '021503000', '0215', '02', '2025-09-08 18:13:39'),
(135, '021504', 'Amulung', '021504000', '0215', '02', '2025-09-08 18:13:39'),
(136, '021505', 'Aparri', '021505000', '0215', '02', '2025-09-08 18:13:39'),
(137, '021506', 'Baggao', '021506000', '0215', '02', '2025-09-08 18:13:39'),
(138, '021507', 'Ballesteros', '021507000', '0215', '02', '2025-09-08 18:13:39'),
(139, '021508', 'Buguey', '021508000', '0215', '02', '2025-09-08 18:13:39'),
(140, '021509', 'Calayan', '021509000', '0215', '02', '2025-09-08 18:13:39'),
(141, '021510', 'Camalaniugan', '021510000', '0215', '02', '2025-09-08 18:13:39'),
(142, '021511', 'Claveria', '021511000', '0215', '02', '2025-09-08 18:13:39'),
(143, '021512', 'Enrile', '021512000', '0215', '02', '2025-09-08 18:13:39'),
(144, '021513', 'Gattaran', '021513000', '0215', '02', '2025-09-08 18:13:39'),
(145, '021514', 'Gonzaga', '021514000', '0215', '02', '2025-09-08 18:13:39'),
(146, '021515', 'Iguig', '021515000', '0215', '02', '2025-09-08 18:13:39'),
(147, '021516', 'Lal-lo', '021516000', '0215', '02', '2025-09-08 18:13:39'),
(148, '021517', 'Lasam', '021517000', '0215', '02', '2025-09-08 18:13:39'),
(149, '021518', 'Pamplona', '021518000', '0215', '02', '2025-09-08 18:13:39'),
(150, '021519', 'Peñablanca', '021519000', '0215', '02', '2025-09-08 18:13:39'),
(151, '021520', 'Piat', '021520000', '0215', '02', '2025-09-08 18:13:39'),
(152, '021521', 'Rizal', '021521000', '0215', '02', '2025-09-08 18:13:39'),
(153, '021522', 'Sanchez-mira', '021522000', '0215', '02', '2025-09-08 18:13:39'),
(154, '021523', 'Santa Ana', '021523000', '0215', '02', '2025-09-08 18:13:39'),
(155, '021524', 'Santa Praxedes', '021524000', '0215', '02', '2025-09-08 18:13:39'),
(156, '021525', 'Santa Teresita', '021525000', '0215', '02', '2025-09-08 18:13:39'),
(157, '021526', 'Santo Niño (Faire)', '021526000', '0215', '02', '2025-09-08 18:13:39'),
(158, '021527', 'Solana', '021527000', '0215', '02', '2025-09-08 18:13:39'),
(159, '021528', 'Tuao', '021528000', '0215', '02', '2025-09-08 18:13:39'),
(160, '021529', 'Tuguegarao City (Capital)', '021529000', '0215', '02', '2025-09-08 18:13:39'),
(161, '023101', 'Alicia', '023101000', '0231', '02', '2025-09-08 18:13:39'),
(162, '023102', 'Angadanan', '023102000', '0231', '02', '2025-09-08 18:13:39'),
(163, '023103', 'Aurora', '023103000', '0231', '02', '2025-09-08 18:13:39'),
(164, '023104', 'Benito Soliven', '023104000', '0231', '02', '2025-09-08 18:13:39'),
(165, '023105', 'Burgos', '023105000', '0231', '02', '2025-09-08 18:13:39'),
(166, '023106', 'Cabagan', '023106000', '0231', '02', '2025-09-08 18:13:39'),
(167, '023107', 'Cabatuan', '023107000', '0231', '02', '2025-09-08 18:13:39'),
(168, '023108', 'City Of Cauayan', '023108000', '0231', '02', '2025-09-08 18:13:39'),
(169, '023109', 'Cordon', '023109000', '0231', '02', '2025-09-08 18:13:39'),
(170, '023110', 'Dinapigue', '023110000', '0231', '02', '2025-09-08 18:13:39'),
(171, '023111', 'Divilacan', '023111000', '0231', '02', '2025-09-08 18:13:39'),
(172, '023112', 'Echague', '023112000', '0231', '02', '2025-09-08 18:13:39'),
(173, '023113', 'Gamu', '023113000', '0231', '02', '2025-09-08 18:13:39'),
(174, '023114', 'Ilagan City (Capital)', '023114000', '0231', '02', '2025-09-08 18:13:39'),
(175, '023115', 'Jones', '023115000', '0231', '02', '2025-09-08 18:13:39'),
(176, '023116', 'Luna', '023116000', '0231', '02', '2025-09-08 18:13:39'),
(177, '023117', 'Maconacon', '023117000', '0231', '02', '2025-09-08 18:13:39'),
(178, '023118', 'Delfin Albano (Magsaysay)', '023118000', '0231', '02', '2025-09-08 18:13:39'),
(179, '023119', 'Mallig', '023119000', '0231', '02', '2025-09-08 18:13:39'),
(180, '023120', 'Naguilian', '023120000', '0231', '02', '2025-09-08 18:13:39'),
(181, '023121', 'Palanan', '023121000', '0231', '02', '2025-09-08 18:13:39'),
(182, '023122', 'Quezon', '023122000', '0231', '02', '2025-09-08 18:13:39'),
(183, '023123', 'Quirino', '023123000', '0231', '02', '2025-09-08 18:13:39'),
(184, '023124', 'Ramon', '023124000', '0231', '02', '2025-09-08 18:13:39'),
(185, '023125', 'Reina Mercedes', '023125000', '0231', '02', '2025-09-08 18:13:39'),
(186, '023126', 'Roxas', '023126000', '0231', '02', '2025-09-08 18:13:39'),
(187, '023127', 'San Agustin', '023127000', '0231', '02', '2025-09-08 18:13:39'),
(188, '023128', 'San Guillermo', '023128000', '0231', '02', '2025-09-08 18:13:39'),
(189, '023129', 'San Isidro', '023129000', '0231', '02', '2025-09-08 18:13:39'),
(190, '023130', 'San Manuel', '023130000', '0231', '02', '2025-09-08 18:13:39'),
(191, '023131', 'San Mariano', '023131000', '0231', '02', '2025-09-08 18:13:39'),
(192, '023132', 'San Mateo', '023132000', '0231', '02', '2025-09-08 18:13:39'),
(193, '023133', 'San Pablo', '023133000', '0231', '02', '2025-09-08 18:13:39'),
(194, '023134', 'Santa Maria', '023134000', '0231', '02', '2025-09-08 18:13:39'),
(195, '023135', 'City Of Santiago', '023135000', '0231', '02', '2025-09-08 18:13:39'),
(196, '023136', 'Santo Tomas', '023136000', '0231', '02', '2025-09-08 18:13:39'),
(197, '023137', 'Tumauini', '023137000', '0231', '02', '2025-09-08 18:13:39'),
(198, '025001', 'Ambaguio', '025001000', '0250', '02', '2025-09-08 18:13:39'),
(199, '025002', 'Aritao', '025002000', '0250', '02', '2025-09-08 18:13:39'),
(200, '025003', 'Bagabag', '025003000', '0250', '02', '2025-09-08 18:13:39'),
(201, '025004', 'Bambang', '025004000', '0250', '02', '2025-09-08 18:13:39'),
(202, '025005', 'Bayombong (Capital)', '025005000', '0250', '02', '2025-09-08 18:13:39'),
(203, '025006', 'Diadi', '025006000', '0250', '02', '2025-09-08 18:13:39'),
(204, '025007', 'Dupax Del Norte', '025007000', '0250', '02', '2025-09-08 18:13:39'),
(205, '025008', 'Dupax Del Sur', '025008000', '0250', '02', '2025-09-08 18:13:39'),
(206, '025009', 'Kasibu', '025009000', '0250', '02', '2025-09-08 18:13:39'),
(207, '025010', 'Kayapa', '025010000', '0250', '02', '2025-09-08 18:13:39'),
(208, '025011', 'Quezon', '025011000', '0250', '02', '2025-09-08 18:13:39'),
(209, '025012', 'Santa Fe', '025012000', '0250', '02', '2025-09-08 18:13:39'),
(210, '025013', 'Solano', '025013000', '0250', '02', '2025-09-08 18:13:39'),
(211, '025014', 'Villaverde', '025014000', '0250', '02', '2025-09-08 18:13:39'),
(212, '025015', 'Alfonso Castaneda', '025015000', '0250', '02', '2025-09-08 18:13:39'),
(213, '025701', 'Aglipay', '025701000', '0257', '02', '2025-09-08 18:13:39'),
(214, '025702', 'Cabarroguis (Capital)', '025702000', '0257', '02', '2025-09-08 18:13:39'),
(215, '025703', 'Diffun', '025703000', '0257', '02', '2025-09-08 18:13:39'),
(216, '025704', 'Maddela', '025704000', '0257', '02', '2025-09-08 18:13:39'),
(217, '025705', 'Saguday', '025705000', '0257', '02', '2025-09-08 18:13:39'),
(218, '025706', 'Nagtipunan', '025706000', '0257', '02', '2025-09-08 18:13:39'),
(219, '030801', 'Abucay', '030801000', '0308', '03', '2025-09-08 18:13:39'),
(220, '030802', 'Bagac', '030802000', '0308', '03', '2025-09-08 18:13:39'),
(221, '030803', 'City Of Balanga (Capital)', '030803000', '0308', '03', '2025-09-08 18:13:39'),
(222, '030804', 'Dinalupihan', '030804000', '0308', '03', '2025-09-08 18:13:39'),
(223, '030805', 'Hermosa', '030805000', '0308', '03', '2025-09-08 18:13:39'),
(224, '030806', 'Limay', '030806000', '0308', '03', '2025-09-08 18:13:39'),
(225, '030807', 'Mariveles', '030807000', '0308', '03', '2025-09-08 18:13:39'),
(226, '030808', 'Morong', '030808000', '0308', '03', '2025-09-08 18:13:39'),
(227, '030809', 'Orani', '030809000', '0308', '03', '2025-09-08 18:13:39'),
(228, '030810', 'Orion', '030810000', '0308', '03', '2025-09-08 18:13:39'),
(229, '030811', 'Pilar', '030811000', '0308', '03', '2025-09-08 18:13:39'),
(230, '030812', 'Samal', '030812000', '0308', '03', '2025-09-08 18:13:39'),
(231, '031401', 'Angat', '031401000', '0314', '03', '2025-09-08 18:13:39'),
(232, '031402', 'Balagtas (Bigaa)', '031402000', '0314', '03', '2025-09-08 18:13:39'),
(233, '031403', 'Baliuag', '031403000', '0314', '03', '2025-09-08 18:13:39'),
(234, '031404', 'Bocaue', '031404000', '0314', '03', '2025-09-08 18:13:39'),
(235, '031405', 'Bulacan', '031405000', '0314', '03', '2025-09-08 18:13:39'),
(236, '031406', 'Bustos', '031406000', '0314', '03', '2025-09-08 18:13:39'),
(237, '031407', 'Calumpit', '031407000', '0314', '03', '2025-09-08 18:13:39'),
(238, '031408', 'Guiguinto', '031408000', '0314', '03', '2025-09-08 18:13:39'),
(239, '031409', 'Hagonoy', '031409000', '0314', '03', '2025-09-08 18:13:39'),
(240, '031410', 'City Of Malolos (Capital)', '031410000', '0314', '03', '2025-09-08 18:13:39'),
(241, '031411', 'Marilao', '031411000', '0314', '03', '2025-09-08 18:13:39'),
(242, '031412', 'City Of Meycauayan', '031412000', '0314', '03', '2025-09-08 18:13:39'),
(243, '031413', 'Norzagaray', '031413000', '0314', '03', '2025-09-08 18:13:39'),
(244, '031414', 'Obando', '031414000', '0314', '03', '2025-09-08 18:13:39'),
(245, '031415', 'Pandi', '031415000', '0314', '03', '2025-09-08 18:13:39'),
(246, '031416', 'Paombong', '031416000', '0314', '03', '2025-09-08 18:13:39'),
(247, '031417', 'Plaridel', '031417000', '0314', '03', '2025-09-08 18:13:39'),
(248, '031418', 'Pulilan', '031418000', '0314', '03', '2025-09-08 18:13:39'),
(249, '031419', 'San Ildefonso', '031419000', '0314', '03', '2025-09-08 18:13:39'),
(250, '031420', 'City Of San Jose Del Monte', '031420000', '0314', '03', '2025-09-08 18:13:39'),
(251, '031421', 'San Miguel', '031421000', '0314', '03', '2025-09-08 18:13:39'),
(252, '031422', 'San Rafael', '031422000', '0314', '03', '2025-09-08 18:13:39'),
(253, '031423', 'Santa Maria', '031423000', '0314', '03', '2025-09-08 18:13:39'),
(254, '031424', 'Doña Remedios Trinidad', '031424000', '0314', '03', '2025-09-08 18:13:39'),
(255, '034901', 'Aliaga', '034901000', '0349', '03', '2025-09-08 18:13:39'),
(256, '034902', 'Bongabon', '034902000', '0349', '03', '2025-09-08 18:13:39'),
(257, '034903', 'Cabanatuan City', '034903000', '0349', '03', '2025-09-08 18:13:39'),
(258, '034904', 'Cabiao', '034904000', '0349', '03', '2025-09-08 18:13:39'),
(259, '034905', 'Carranglan', '034905000', '0349', '03', '2025-09-08 18:13:39'),
(260, '034906', 'Cuyapo', '034906000', '0349', '03', '2025-09-08 18:13:39'),
(261, '034907', 'Gabaldon (Bitulok & Sabani)', '034907000', '0349', '03', '2025-09-08 18:13:39'),
(262, '034908', 'City Of Gapan', '034908000', '0349', '03', '2025-09-08 18:13:39'),
(263, '034909', 'General Mamerto Natividad', '034909000', '0349', '03', '2025-09-08 18:13:39'),
(264, '034910', 'General Tinio (Papaya)', '034910000', '0349', '03', '2025-09-08 18:13:39'),
(265, '034911', 'Guimba', '034911000', '0349', '03', '2025-09-08 18:13:39'),
(266, '034912', 'Jaen', '034912000', '0349', '03', '2025-09-08 18:13:39'),
(267, '034913', 'Laur', '034913000', '0349', '03', '2025-09-08 18:13:39'),
(268, '034914', 'Licab', '034914000', '0349', '03', '2025-09-08 18:13:39'),
(269, '034915', 'Llanera', '034915000', '0349', '03', '2025-09-08 18:13:39'),
(270, '034916', 'Lupao', '034916000', '0349', '03', '2025-09-08 18:13:39'),
(271, '034917', 'Science City Of Muñoz', '034917000', '0349', '03', '2025-09-08 18:13:39'),
(272, '034918', 'Nampicuan', '034918000', '0349', '03', '2025-09-08 18:13:39'),
(273, '034919', 'Palayan City (Capital)', '034919000', '0349', '03', '2025-09-08 18:13:39'),
(274, '034920', 'Pantabangan', '034920000', '0349', '03', '2025-09-08 18:13:39'),
(275, '034921', 'Peñaranda', '034921000', '0349', '03', '2025-09-08 18:13:39'),
(276, '034922', 'Quezon', '034922000', '0349', '03', '2025-09-08 18:13:39'),
(277, '034923', 'Rizal', '034923000', '0349', '03', '2025-09-08 18:13:39'),
(278, '034924', 'San Antonio', '034924000', '0349', '03', '2025-09-08 18:13:39'),
(279, '034925', 'San Isidro', '034925000', '0349', '03', '2025-09-08 18:13:39'),
(280, '034926', 'San Jose City', '034926000', '0349', '03', '2025-09-08 18:13:39'),
(281, '034927', 'San Leonardo', '034927000', '0349', '03', '2025-09-08 18:13:39'),
(282, '034928', 'Santa Rosa', '034928000', '0349', '03', '2025-09-08 18:13:39'),
(283, '034929', 'Santo Domingo', '034929000', '0349', '03', '2025-09-08 18:13:39'),
(284, '034930', 'Talavera', '034930000', '0349', '03', '2025-09-08 18:13:39'),
(285, '034931', 'Talugtug', '034931000', '0349', '03', '2025-09-08 18:13:39'),
(286, '034932', 'Zaragoza', '034932000', '0349', '03', '2025-09-08 18:13:39'),
(287, '035401', 'Angeles City', '035401000', '0354', '03', '2025-09-08 18:13:39'),
(288, '035402', 'Apalit', '035402000', '0354', '03', '2025-09-08 18:13:39'),
(289, '035403', 'Arayat', '035403000', '0354', '03', '2025-09-08 18:13:39'),
(290, '035404', 'Bacolor', '035404000', '0354', '03', '2025-09-08 18:13:39'),
(291, '035405', 'Candaba', '035405000', '0354', '03', '2025-09-08 18:13:39'),
(292, '035406', 'Floridablanca', '035406000', '0354', '03', '2025-09-08 18:13:39'),
(293, '035407', 'Guagua', '035407000', '0354', '03', '2025-09-08 18:13:39'),
(294, '035408', 'Lubao', '035408000', '0354', '03', '2025-09-08 18:13:39'),
(295, '035409', 'Mabalacat City', '035409000', '0354', '03', '2025-09-08 18:13:39'),
(296, '035410', 'Macabebe', '035410000', '0354', '03', '2025-09-08 18:13:39'),
(297, '035411', 'Magalang', '035411000', '0354', '03', '2025-09-08 18:13:39'),
(298, '035412', 'Masantol', '035412000', '0354', '03', '2025-09-08 18:13:39'),
(299, '035413', 'Mexico', '035413000', '0354', '03', '2025-09-08 18:13:39'),
(300, '035414', 'Minalin', '035414000', '0354', '03', '2025-09-08 18:13:39'),
(301, '035415', 'Porac', '035415000', '0354', '03', '2025-09-08 18:13:39'),
(302, '035416', 'City Of San Fernando (Capital)', '035416000', '0354', '03', '2025-09-08 18:13:39'),
(303, '035417', 'San Luis', '035417000', '0354', '03', '2025-09-08 18:13:39'),
(304, '035418', 'San Simon', '035418000', '0354', '03', '2025-09-08 18:13:39'),
(305, '035419', 'Santa Ana', '035419000', '0354', '03', '2025-09-08 18:13:39'),
(306, '035420', 'Santa Rita', '035420000', '0354', '03', '2025-09-08 18:13:39'),
(307, '035421', 'Santo Tomas', '035421000', '0354', '03', '2025-09-08 18:13:39'),
(308, '035422', 'Sasmuan (Sexmoan)', '035422000', '0354', '03', '2025-09-08 18:13:39'),
(309, '036901', 'Anao', '036901000', '0369', '03', '2025-09-08 18:13:39'),
(310, '036902', 'Bamban', '036902000', '0369', '03', '2025-09-08 18:13:39'),
(311, '036903', 'Camiling', '036903000', '0369', '03', '2025-09-08 18:13:39'),
(312, '036904', 'Capas', '036904000', '0369', '03', '2025-09-08 18:13:39'),
(313, '036905', 'Concepcion', '036905000', '0369', '03', '2025-09-08 18:13:39'),
(314, '036906', 'Gerona', '036906000', '0369', '03', '2025-09-08 18:13:39'),
(315, '036907', 'La Paz', '036907000', '0369', '03', '2025-09-08 18:13:39'),
(316, '036908', 'Mayantoc', '036908000', '0369', '03', '2025-09-08 18:13:39'),
(317, '036909', 'Moncada', '036909000', '0369', '03', '2025-09-08 18:13:39'),
(318, '036910', 'Paniqui', '036910000', '0369', '03', '2025-09-08 18:13:39'),
(319, '036911', 'Pura', '036911000', '0369', '03', '2025-09-08 18:13:39'),
(320, '036912', 'Ramos', '036912000', '0369', '03', '2025-09-08 18:13:40'),
(321, '036913', 'San Clemente', '036913000', '0369', '03', '2025-09-08 18:13:40'),
(322, '036914', 'San Manuel', '036914000', '0369', '03', '2025-09-08 18:13:40'),
(323, '036915', 'Santa Ignacia', '036915000', '0369', '03', '2025-09-08 18:13:40'),
(324, '036916', 'City Of Tarlac (Capital)', '036916000', '0369', '03', '2025-09-08 18:13:40'),
(325, '036917', 'Victoria', '036917000', '0369', '03', '2025-09-08 18:13:40'),
(326, '036918', 'San Jose', '036918000', '0369', '03', '2025-09-08 18:13:40'),
(327, '037101', 'Botolan', '037101000', '0371', '03', '2025-09-08 18:13:40'),
(328, '037102', 'Cabangan', '037102000', '0371', '03', '2025-09-08 18:13:40'),
(329, '037103', 'Candelaria', '037103000', '0371', '03', '2025-09-08 18:13:40'),
(330, '037104', 'Castillejos', '037104000', '0371', '03', '2025-09-08 18:13:40'),
(331, '037105', 'Iba (Capital)', '037105000', '0371', '03', '2025-09-08 18:13:40'),
(332, '037106', 'Masinloc', '037106000', '0371', '03', '2025-09-08 18:13:40'),
(333, '037107', 'Olongapo City', '037107000', '0371', '03', '2025-09-08 18:13:40'),
(334, '037108', 'Palauig', '037108000', '0371', '03', '2025-09-08 18:13:40'),
(335, '037109', 'San Antonio', '037109000', '0371', '03', '2025-09-08 18:13:40'),
(336, '037110', 'San Felipe', '037110000', '0371', '03', '2025-09-08 18:13:40'),
(337, '037111', 'San Marcelino', '037111000', '0371', '03', '2025-09-08 18:13:40'),
(338, '037112', 'San Narciso', '037112000', '0371', '03', '2025-09-08 18:13:40'),
(339, '037113', 'Santa Cruz', '037113000', '0371', '03', '2025-09-08 18:13:40'),
(340, '037114', 'Subic', '037114000', '0371', '03', '2025-09-08 18:13:40'),
(341, '037701', 'Baler (Capital)', '037701000', '0377', '03', '2025-09-08 18:13:40'),
(342, '037702', 'Casiguran', '037702000', '0377', '03', '2025-09-08 18:13:40'),
(343, '037703', 'Dilasag', '037703000', '0377', '03', '2025-09-08 18:13:40'),
(344, '037704', 'Dinalungan', '037704000', '0377', '03', '2025-09-08 18:13:40'),
(345, '037705', 'Dingalan', '037705000', '0377', '03', '2025-09-08 18:13:40'),
(346, '037706', 'Dipaculao', '037706000', '0377', '03', '2025-09-08 18:13:40'),
(347, '037707', 'Maria Aurora', '037707000', '0377', '03', '2025-09-08 18:13:40'),
(348, '037708', 'San Luis', '037708000', '0377', '03', '2025-09-08 18:13:40'),
(349, '041001', 'Agoncillo', '041001000', '0410', '04', '2025-09-08 18:13:40'),
(350, '041002', 'Alitagtag', '041002000', '0410', '04', '2025-09-08 18:13:40'),
(351, '041003', 'Balayan', '041003000', '0410', '04', '2025-09-08 18:13:40'),
(352, '041004', 'Balete', '041004000', '0410', '04', '2025-09-08 18:13:40'),
(353, '041005', 'Batangas City (Capital)', '041005000', '0410', '04', '2025-09-08 18:13:40'),
(354, '041006', 'Bauan', '041006000', '0410', '04', '2025-09-08 18:13:40'),
(355, '041007', 'Calaca', '041007000', '0410', '04', '2025-09-08 18:13:40'),
(356, '041008', 'Calatagan', '041008000', '0410', '04', '2025-09-08 18:13:40'),
(357, '041009', 'Cuenca', '041009000', '0410', '04', '2025-09-08 18:13:40'),
(358, '041010', 'Ibaan', '041010000', '0410', '04', '2025-09-08 18:13:40'),
(359, '041011', 'Laurel', '041011000', '0410', '04', '2025-09-08 18:13:40'),
(360, '041012', 'Lemery', '041012000', '0410', '04', '2025-09-08 18:13:40'),
(361, '041013', 'Lian', '041013000', '0410', '04', '2025-09-08 18:13:40'),
(362, '041014', 'Lipa City', '041014000', '0410', '04', '2025-09-08 18:13:40'),
(363, '041015', 'Lobo', '041015000', '0410', '04', '2025-09-08 18:13:40'),
(364, '041016', 'Mabini', '041016000', '0410', '04', '2025-09-08 18:13:40'),
(365, '041017', 'Malvar', '041017000', '0410', '04', '2025-09-08 18:13:40'),
(366, '041018', 'Mataasnakahoy', '041018000', '0410', '04', '2025-09-08 18:13:40'),
(367, '041019', 'Nasugbu', '041019000', '0410', '04', '2025-09-08 18:13:40'),
(368, '041020', 'Padre Garcia', '041020000', '0410', '04', '2025-09-08 18:13:40'),
(369, '041021', 'Rosario', '041021000', '0410', '04', '2025-09-08 18:13:40'),
(370, '041022', 'San Jose', '041022000', '0410', '04', '2025-09-08 18:13:40'),
(371, '041023', 'San Juan', '041023000', '0410', '04', '2025-09-08 18:13:40'),
(372, '041024', 'San Luis', '041024000', '0410', '04', '2025-09-08 18:13:40'),
(373, '041025', 'San Nicolas', '041025000', '0410', '04', '2025-09-08 18:13:40'),
(374, '041026', 'San Pascual', '041026000', '0410', '04', '2025-09-08 18:13:40'),
(375, '041027', 'Santa Teresita', '041027000', '0410', '04', '2025-09-08 18:13:40'),
(376, '041028', 'Santo Tomas', '041028000', '0410', '04', '2025-09-08 18:13:40'),
(377, '041029', 'Taal', '041029000', '0410', '04', '2025-09-08 18:13:40'),
(378, '041030', 'Talisay', '041030000', '0410', '04', '2025-09-08 18:13:40'),
(379, '041031', 'City Of Tanauan', '041031000', '0410', '04', '2025-09-08 18:13:40'),
(380, '041032', 'Taysan', '041032000', '0410', '04', '2025-09-08 18:13:40'),
(381, '041033', 'Tingloy', '041033000', '0410', '04', '2025-09-08 18:13:40'),
(382, '041034', 'Tuy', '041034000', '0410', '04', '2025-09-08 18:13:40'),
(383, '042101', 'Alfonso', '042101000', '0421', '04', '2025-09-08 18:13:40'),
(384, '042102', 'Amadeo', '042102000', '0421', '04', '2025-09-08 18:13:40'),
(385, '042103', 'Bacoor City', '042103000', '0421', '04', '2025-09-08 18:13:40'),
(386, '042104', 'Carmona', '042104000', '0421', '04', '2025-09-08 18:13:40'),
(387, '042105', 'Cavite City', '042105000', '0421', '04', '2025-09-08 18:13:40'),
(388, '042106', 'City Of Dasmariñas', '042106000', '0421', '04', '2025-09-08 18:13:40'),
(389, '042107', 'General Emilio Aguinaldo', '042107000', '0421', '04', '2025-09-08 18:13:40'),
(390, '042108', 'General Trias', '042108000', '0421', '04', '2025-09-08 18:13:40'),
(391, '042109', 'Imus City', '042109000', '0421', '04', '2025-09-08 18:13:40'),
(392, '042110', 'Indang', '042110000', '0421', '04', '2025-09-08 18:13:40'),
(393, '042111', 'Kawit', '042111000', '0421', '04', '2025-09-08 18:13:40'),
(394, '042112', 'Magallanes', '042112000', '0421', '04', '2025-09-08 18:13:40'),
(395, '042113', 'Maragondon', '042113000', '0421', '04', '2025-09-08 18:13:40'),
(396, '042114', 'Mendez (Mendez-nuñez)', '042114000', '0421', '04', '2025-09-08 18:13:40'),
(397, '042115', 'Naic', '042115000', '0421', '04', '2025-09-08 18:13:40'),
(398, '042116', 'Noveleta', '042116000', '0421', '04', '2025-09-08 18:13:40'),
(399, '042117', 'Rosario', '042117000', '0421', '04', '2025-09-08 18:13:40'),
(400, '042118', 'Silang', '042118000', '0421', '04', '2025-09-08 18:13:40'),
(401, '042119', 'Tagaytay City', '042119000', '0421', '04', '2025-09-08 18:13:40'),
(402, '042120', 'Tanza', '042120000', '0421', '04', '2025-09-08 18:13:40'),
(403, '042121', 'Ternate', '042121000', '0421', '04', '2025-09-08 18:13:40'),
(404, '042122', 'Trece Martires City (Capital)', '042122000', '0421', '04', '2025-09-08 18:13:40'),
(405, '042123', 'Gen. Mariano Alvarez', '042123000', '0421', '04', '2025-09-08 18:13:40'),
(406, '043401', 'Alaminos', '043401000', '0434', '04', '2025-09-08 18:13:40'),
(407, '043402', 'Bay', '043402000', '0434', '04', '2025-09-08 18:13:40'),
(408, '043403', 'City Of Biñan', '043403000', '0434', '04', '2025-09-08 18:13:40'),
(409, '043404', 'Cabuyao City', '043404000', '0434', '04', '2025-09-08 18:13:40'),
(410, '043405', 'City Of Calamba', '043405000', '0434', '04', '2025-09-08 18:13:40'),
(411, '043406', 'Calauan', '043406000', '0434', '04', '2025-09-08 18:13:40'),
(412, '043407', 'Cavinti', '043407000', '0434', '04', '2025-09-08 18:13:40'),
(413, '043408', 'Famy', '043408000', '0434', '04', '2025-09-08 18:13:40'),
(414, '043409', 'Kalayaan', '043409000', '0434', '04', '2025-09-08 18:13:40'),
(415, '043410', 'Liliw', '043410000', '0434', '04', '2025-09-08 18:13:40'),
(416, '043411', 'Los Baños', '043411000', '0434', '04', '2025-09-08 18:13:40'),
(417, '043412', 'Luisiana', '043412000', '0434', '04', '2025-09-08 18:13:40'),
(418, '043413', 'Lumban', '043413000', '0434', '04', '2025-09-08 18:13:40'),
(419, '043414', 'Mabitac', '043414000', '0434', '04', '2025-09-08 18:13:40'),
(420, '043415', 'Magdalena', '043415000', '0434', '04', '2025-09-08 18:13:40'),
(421, '043416', 'Majayjay', '043416000', '0434', '04', '2025-09-08 18:13:40'),
(422, '043417', 'Nagcarlan', '043417000', '0434', '04', '2025-09-08 18:13:40'),
(423, '043418', 'Paete', '043418000', '0434', '04', '2025-09-08 18:13:40'),
(424, '043419', 'Pagsanjan', '043419000', '0434', '04', '2025-09-08 18:13:40'),
(425, '043420', 'Pakil', '043420000', '0434', '04', '2025-09-08 18:13:40'),
(426, '043421', 'Pangil', '043421000', '0434', '04', '2025-09-08 18:13:40'),
(427, '043422', 'Pila', '043422000', '0434', '04', '2025-09-08 18:13:40'),
(428, '043423', 'Rizal', '043423000', '0434', '04', '2025-09-08 18:13:40'),
(429, '043424', 'San Pablo City', '043424000', '0434', '04', '2025-09-08 18:13:40'),
(430, '043425', 'City Of San Pedro', '043425000', '0434', '04', '2025-09-08 18:13:40'),
(431, '043426', 'Santa Cruz (Capital)', '043426000', '0434', '04', '2025-09-08 18:13:40'),
(432, '043427', 'Santa Maria', '043427000', '0434', '04', '2025-09-08 18:13:40'),
(433, '043428', 'City Of Santa Rosa', '043428000', '0434', '04', '2025-09-08 18:13:40'),
(434, '043429', 'Siniloan', '043429000', '0434', '04', '2025-09-08 18:13:40'),
(435, '043430', 'Victoria', '043430000', '0434', '04', '2025-09-08 18:13:40'),
(436, '045601', 'Agdangan', '045601000', '0456', '04', '2025-09-08 18:13:40'),
(437, '045602', 'Alabat', '045602000', '0456', '04', '2025-09-08 18:13:40'),
(438, '045603', 'Atimonan', '045603000', '0456', '04', '2025-09-08 18:13:40'),
(439, '045605', 'Buenavista', '045605000', '0456', '04', '2025-09-08 18:13:40'),
(440, '045606', 'Burdeos', '045606000', '0456', '04', '2025-09-08 18:13:40'),
(441, '045607', 'Calauag', '045607000', '0456', '04', '2025-09-08 18:13:40'),
(442, '045608', 'Candelaria', '045608000', '0456', '04', '2025-09-08 18:13:40'),
(443, '045610', 'Catanauan', '045610000', '0456', '04', '2025-09-08 18:13:40'),
(444, '045615', 'Dolores', '045615000', '0456', '04', '2025-09-08 18:13:40'),
(445, '045616', 'General Luna', '045616000', '0456', '04', '2025-09-08 18:13:40'),
(446, '045617', 'General Nakar', '045617000', '0456', '04', '2025-09-08 18:13:40'),
(447, '045618', 'Guinayangan', '045618000', '0456', '04', '2025-09-08 18:13:40'),
(448, '045619', 'Gumaca', '045619000', '0456', '04', '2025-09-08 18:13:40'),
(449, '045620', 'Infanta', '045620000', '0456', '04', '2025-09-08 18:13:40'),
(450, '045621', 'Jomalig', '045621000', '0456', '04', '2025-09-08 18:13:40'),
(451, '045622', 'Lopez', '045622000', '0456', '04', '2025-09-08 18:13:40'),
(452, '045623', 'Lucban', '045623000', '0456', '04', '2025-09-08 18:13:40'),
(453, '045624', 'Lucena City (Capital)', '045624000', '0456', '04', '2025-09-08 18:13:40'),
(454, '045625', 'Macalelon', '045625000', '0456', '04', '2025-09-08 18:13:40'),
(455, '045627', 'Mauban', '045627000', '0456', '04', '2025-09-08 18:13:40'),
(456, '045628', 'Mulanay', '045628000', '0456', '04', '2025-09-08 18:13:40'),
(457, '045629', 'Padre Burgos', '045629000', '0456', '04', '2025-09-08 18:13:40'),
(458, '045630', 'Pagbilao', '045630000', '0456', '04', '2025-09-08 18:13:40'),
(459, '045631', 'Panukulan', '045631000', '0456', '04', '2025-09-08 18:13:40'),
(460, '045632', 'Patnanungan', '045632000', '0456', '04', '2025-09-08 18:13:40'),
(461, '045633', 'Perez', '045633000', '0456', '04', '2025-09-08 18:13:40'),
(462, '045634', 'Pitogo', '045634000', '0456', '04', '2025-09-08 18:13:40'),
(463, '045635', 'Plaridel', '045635000', '0456', '04', '2025-09-08 18:13:40'),
(464, '045636', 'Polillo', '045636000', '0456', '04', '2025-09-08 18:13:40'),
(465, '045637', 'Quezon', '045637000', '0456', '04', '2025-09-08 18:13:40'),
(466, '045638', 'Real', '045638000', '0456', '04', '2025-09-08 18:13:40'),
(467, '045639', 'Sampaloc', '045639000', '0456', '04', '2025-09-08 18:13:40'),
(468, '045640', 'San Andres', '045640000', '0456', '04', '2025-09-08 18:13:40'),
(469, '045641', 'San Antonio', '045641000', '0456', '04', '2025-09-08 18:13:40'),
(470, '045642', 'San Francisco (Aurora)', '045642000', '0456', '04', '2025-09-08 18:13:40'),
(471, '045644', 'San Narciso', '045644000', '0456', '04', '2025-09-08 18:13:40'),
(472, '045645', 'Sariaya', '045645000', '0456', '04', '2025-09-08 18:13:40'),
(473, '045646', 'Tagkawayan', '045646000', '0456', '04', '2025-09-08 18:13:40'),
(474, '045647', 'City Of Tayabas', '045647000', '0456', '04', '2025-09-08 18:13:40'),
(475, '045648', 'Tiaong', '045648000', '0456', '04', '2025-09-08 18:13:40'),
(476, '045649', 'Unisan', '045649000', '0456', '04', '2025-09-08 18:13:40'),
(477, '045801', 'Angono', '045801000', '0458', '04', '2025-09-08 18:13:40'),
(478, '045802', 'City Of Antipolo', '045802000', '0458', '04', '2025-09-08 18:13:40'),
(479, '045803', 'Baras', '045803000', '0458', '04', '2025-09-08 18:13:40'),
(480, '045804', 'Binangonan', '045804000', '0458', '04', '2025-09-08 18:13:40'),
(481, '045805', 'Cainta', '045805000', '0458', '04', '2025-09-08 18:13:40'),
(482, '045806', 'Cardona', '045806000', '0458', '04', '2025-09-08 18:13:40'),
(483, '045807', 'Jala-jala', '045807000', '0458', '04', '2025-09-08 18:13:40'),
(484, '045808', 'Rodriguez (Montalban)', '045808000', '0458', '04', '2025-09-08 18:13:40'),
(485, '045809', 'Morong', '045809000', '0458', '04', '2025-09-08 18:13:40'),
(486, '045810', 'Pililla', '045810000', '0458', '04', '2025-09-08 18:13:40'),
(487, '045811', 'San Mateo', '045811000', '0458', '04', '2025-09-08 18:13:40'),
(488, '045812', 'Tanay', '045812000', '0458', '04', '2025-09-08 18:13:40'),
(489, '045813', 'Taytay', '045813000', '0458', '04', '2025-09-08 18:13:40'),
(490, '045814', 'Teresa', '045814000', '0458', '04', '2025-09-08 18:13:40'),
(491, '174001', 'Boac (Capital)', '174001000', '1740', '17', '2025-09-08 18:13:40'),
(492, '174002', 'Buenavista', '174002000', '1740', '17', '2025-09-08 18:13:40'),
(493, '174003', 'Gasan', '174003000', '1740', '17', '2025-09-08 18:13:40'),
(494, '174004', 'Mogpog', '174004000', '1740', '17', '2025-09-08 18:13:40'),
(495, '174005', 'Santa Cruz', '174005000', '1740', '17', '2025-09-08 18:13:40'),
(496, '174006', 'Torrijos', '174006000', '1740', '17', '2025-09-08 18:13:40'),
(497, '175101', 'Abra De Ilog', '175101000', '1751', '17', '2025-09-08 18:13:40'),
(498, '175102', 'Calintaan', '175102000', '1751', '17', '2025-09-08 18:13:40'),
(499, '175103', 'Looc', '175103000', '1751', '17', '2025-09-08 18:13:40'),
(500, '175104', 'Lubang', '175104000', '1751', '17', '2025-09-08 18:13:40'),
(501, '175105', 'Magsaysay', '175105000', '1751', '17', '2025-09-08 18:13:40'),
(502, '175106', 'Mamburao (Capital)', '175106000', '1751', '17', '2025-09-08 18:13:40'),
(503, '175107', 'Paluan', '175107000', '1751', '17', '2025-09-08 18:13:40'),
(504, '175108', 'Rizal', '175108000', '1751', '17', '2025-09-08 18:13:40'),
(505, '175109', 'Sablayan', '175109000', '1751', '17', '2025-09-08 18:13:40'),
(506, '175110', 'San Jose', '175110000', '1751', '17', '2025-09-08 18:13:40'),
(507, '175111', 'Santa Cruz', '175111000', '1751', '17', '2025-09-08 18:13:40'),
(508, '175201', 'Baco', '175201000', '1752', '17', '2025-09-08 18:13:40'),
(509, '175202', 'Bansud', '175202000', '1752', '17', '2025-09-08 18:13:40'),
(510, '175203', 'Bongabong', '175203000', '1752', '17', '2025-09-08 18:13:40'),
(511, '175204', 'Bulalacao (San Pedro)', '175204000', '1752', '17', '2025-09-08 18:13:40'),
(512, '175205', 'City Of Calapan (Capital)', '175205000', '1752', '17', '2025-09-08 18:13:40'),
(513, '175206', 'Gloria', '175206000', '1752', '17', '2025-09-08 18:13:40'),
(514, '175207', 'Mansalay', '175207000', '1752', '17', '2025-09-08 18:13:40'),
(515, '175208', 'Naujan', '175208000', '1752', '17', '2025-09-08 18:13:40'),
(516, '175209', 'Pinamalayan', '175209000', '1752', '17', '2025-09-08 18:13:40'),
(517, '175210', 'Pola', '175210000', '1752', '17', '2025-09-08 18:13:40'),
(518, '175211', 'Puerto Galera', '175211000', '1752', '17', '2025-09-08 18:13:40'),
(519, '175212', 'Roxas', '175212000', '1752', '17', '2025-09-08 18:13:40'),
(520, '175213', 'San Teodoro', '175213000', '1752', '17', '2025-09-08 18:13:40'),
(521, '175214', 'Socorro', '175214000', '1752', '17', '2025-09-08 18:13:40'),
(522, '175215', 'Victoria', '175215000', '1752', '17', '2025-09-08 18:13:40'),
(523, '175301', 'Aborlan', '175301000', '1753', '17', '2025-09-08 18:13:40'),
(524, '175302', 'Agutaya', '175302000', '1753', '17', '2025-09-08 18:13:40'),
(525, '175303', 'Araceli', '175303000', '1753', '17', '2025-09-08 18:13:40'),
(526, '175304', 'Balabac', '175304000', '1753', '17', '2025-09-08 18:13:40'),
(527, '175305', 'Bataraza', '175305000', '1753', '17', '2025-09-08 18:13:40'),
(528, '175306', 'Brooke\'s Point', '175306000', '1753', '17', '2025-09-08 18:13:40'),
(529, '175307', 'Busuanga', '175307000', '1753', '17', '2025-09-08 18:13:40'),
(530, '175308', 'Cagayancillo', '175308000', '1753', '17', '2025-09-08 18:13:40'),
(531, '175309', 'Coron', '175309000', '1753', '17', '2025-09-08 18:13:40'),
(532, '175310', 'Cuyo', '175310000', '1753', '17', '2025-09-08 18:13:40'),
(533, '175311', 'Dumaran', '175311000', '1753', '17', '2025-09-08 18:13:40'),
(534, '175312', 'El Nido (Bacuit)', '175312000', '1753', '17', '2025-09-08 18:13:40'),
(535, '175313', 'Linapacan', '175313000', '1753', '17', '2025-09-08 18:13:40'),
(536, '175314', 'Magsaysay', '175314000', '1753', '17', '2025-09-08 18:13:40'),
(537, '175315', 'Narra', '175315000', '1753', '17', '2025-09-08 18:13:40'),
(538, '175316', 'Puerto Princesa City (Capital)', '175316000', '1753', '17', '2025-09-08 18:13:40'),
(539, '175317', 'Quezon', '175317000', '1753', '17', '2025-09-08 18:13:40'),
(540, '175318', 'Roxas', '175318000', '1753', '17', '2025-09-08 18:13:40'),
(541, '175319', 'San Vicente', '175319000', '1753', '17', '2025-09-08 18:13:40'),
(542, '175320', 'Taytay', '175320000', '1753', '17', '2025-09-08 18:13:40'),
(543, '175321', 'Kalayaan', '175321000', '1753', '17', '2025-09-08 18:13:40'),
(544, '175322', 'Culion', '175322000', '1753', '17', '2025-09-08 18:13:40'),
(545, '175323', 'Rizal (Marcos)', '175323000', '1753', '17', '2025-09-08 18:13:40'),
(546, '175324', 'Sofronio Española', '175324000', '1753', '17', '2025-09-08 18:13:40'),
(547, '175901', 'Alcantara', '175901000', '1759', '17', '2025-09-08 18:13:40'),
(548, '175902', 'Banton', '175902000', '1759', '17', '2025-09-08 18:13:40'),
(549, '175903', 'Cajidiocan', '175903000', '1759', '17', '2025-09-08 18:13:40'),
(550, '175904', 'Calatrava', '175904000', '1759', '17', '2025-09-08 18:13:40'),
(551, '175905', 'Concepcion', '175905000', '1759', '17', '2025-09-08 18:13:40'),
(552, '175906', 'Corcuera', '175906000', '1759', '17', '2025-09-08 18:13:40'),
(553, '175907', 'Looc', '175907000', '1759', '17', '2025-09-08 18:13:40'),
(554, '175908', 'Magdiwang', '175908000', '1759', '17', '2025-09-08 18:13:40'),
(555, '175909', 'Odiongan', '175909000', '1759', '17', '2025-09-08 18:13:40'),
(556, '175910', 'Romblon (Capital)', '175910000', '1759', '17', '2025-09-08 18:13:40'),
(557, '175911', 'San Agustin', '175911000', '1759', '17', '2025-09-08 18:13:40'),
(558, '175912', 'San Andres', '175912000', '1759', '17', '2025-09-08 18:13:40'),
(559, '175913', 'San Fernando', '175913000', '1759', '17', '2025-09-08 18:13:40'),
(560, '175914', 'San Jose', '175914000', '1759', '17', '2025-09-08 18:13:40'),
(561, '175915', 'Santa Fe', '175915000', '1759', '17', '2025-09-08 18:13:40'),
(562, '175916', 'Ferrol', '175916000', '1759', '17', '2025-09-08 18:13:40'),
(563, '175917', 'Santa Maria (Imelda)', '175917000', '1759', '17', '2025-09-08 18:13:40'),
(564, '050501', 'Bacacay', '050501000', '0505', '05', '2025-09-08 18:13:40'),
(565, '050502', 'Camalig', '050502000', '0505', '05', '2025-09-08 18:13:40'),
(566, '050503', 'Daraga (Locsin)', '050503000', '0505', '05', '2025-09-08 18:13:40'),
(567, '050504', 'Guinobatan', '050504000', '0505', '05', '2025-09-08 18:13:40'),
(568, '050505', 'Jovellar', '050505000', '0505', '05', '2025-09-08 18:13:40'),
(569, '050506', 'Legazpi City (Capital)', '050506000', '0505', '05', '2025-09-08 18:13:40'),
(570, '050507', 'Libon', '050507000', '0505', '05', '2025-09-08 18:13:40'),
(571, '050508', 'City Of Ligao', '050508000', '0505', '05', '2025-09-08 18:13:40'),
(572, '050509', 'Malilipot', '050509000', '0505', '05', '2025-09-08 18:13:40'),
(573, '050510', 'Malinao', '050510000', '0505', '05', '2025-09-08 18:13:40'),
(574, '050511', 'Manito', '050511000', '0505', '05', '2025-09-08 18:13:40'),
(575, '050512', 'Oas', '050512000', '0505', '05', '2025-09-08 18:13:40'),
(576, '050513', 'Pio Duran', '050513000', '0505', '05', '2025-09-08 18:13:40'),
(577, '050514', 'Polangui', '050514000', '0505', '05', '2025-09-08 18:13:40'),
(578, '050515', 'Rapu-rapu', '050515000', '0505', '05', '2025-09-08 18:13:40'),
(579, '050516', 'Santo Domingo (Libog)', '050516000', '0505', '05', '2025-09-08 18:13:40'),
(580, '050517', 'City Of Tabaco', '050517000', '0505', '05', '2025-09-08 18:13:40'),
(581, '050518', 'Tiwi', '050518000', '0505', '05', '2025-09-08 18:13:40'),
(582, '051601', 'Basud', '051601000', '0516', '05', '2025-09-08 18:13:40'),
(583, '051602', 'Capalonga', '051602000', '0516', '05', '2025-09-08 18:13:40'),
(584, '051603', 'Daet (Capital)', '051603000', '0516', '05', '2025-09-08 18:13:40'),
(585, '051604', 'San Lorenzo Ruiz (Imelda)', '051604000', '0516', '05', '2025-09-08 18:13:40'),
(586, '051605', 'Jose Panganiban', '051605000', '0516', '05', '2025-09-08 18:13:40'),
(587, '051606', 'Labo', '051606000', '0516', '05', '2025-09-08 18:13:40'),
(588, '051607', 'Mercedes', '051607000', '0516', '05', '2025-09-08 18:13:40'),
(589, '051608', 'Paracale', '051608000', '0516', '05', '2025-09-08 18:13:40'),
(590, '051609', 'San Vicente', '051609000', '0516', '05', '2025-09-08 18:13:40'),
(591, '051610', 'Santa Elena', '051610000', '0516', '05', '2025-09-08 18:13:40'),
(592, '051611', 'Talisay', '051611000', '0516', '05', '2025-09-08 18:13:40'),
(593, '051612', 'Vinzons', '051612000', '0516', '05', '2025-09-08 18:13:40'),
(594, '051701', 'Baao', '051701000', '0517', '05', '2025-09-08 18:13:40'),
(595, '051702', 'Balatan', '051702000', '0517', '05', '2025-09-08 18:13:40'),
(596, '051703', 'Bato', '051703000', '0517', '05', '2025-09-08 18:13:40'),
(597, '051704', 'Bombon', '051704000', '0517', '05', '2025-09-08 18:13:40'),
(598, '051705', 'Buhi', '051705000', '0517', '05', '2025-09-08 18:13:40'),
(599, '051706', 'Bula', '051706000', '0517', '05', '2025-09-08 18:13:40'),
(600, '051707', 'Cabusao', '051707000', '0517', '05', '2025-09-08 18:13:40'),
(601, '051708', 'Calabanga', '051708000', '0517', '05', '2025-09-08 18:13:40'),
(602, '051709', 'Camaligan', '051709000', '0517', '05', '2025-09-08 18:13:40'),
(603, '051710', 'Canaman', '051710000', '0517', '05', '2025-09-08 18:13:40'),
(604, '051711', 'Caramoan', '051711000', '0517', '05', '2025-09-08 18:13:40'),
(605, '051712', 'Del Gallego', '051712000', '0517', '05', '2025-09-08 18:13:40'),
(606, '051713', 'Gainza', '051713000', '0517', '05', '2025-09-08 18:13:40'),
(607, '051714', 'Garchitorena', '051714000', '0517', '05', '2025-09-08 18:13:40'),
(608, '051715', 'Goa', '051715000', '0517', '05', '2025-09-08 18:13:40'),
(609, '051716', 'Iriga City', '051716000', '0517', '05', '2025-09-08 18:13:40'),
(610, '051717', 'Lagonoy', '051717000', '0517', '05', '2025-09-08 18:13:40'),
(611, '051718', 'Libmanan', '051718000', '0517', '05', '2025-09-08 18:13:40'),
(612, '051719', 'Lupi', '051719000', '0517', '05', '2025-09-08 18:13:40'),
(613, '051720', 'Magarao', '051720000', '0517', '05', '2025-09-08 18:13:40'),
(614, '051721', 'Milaor', '051721000', '0517', '05', '2025-09-08 18:13:40'),
(615, '051722', 'Minalabac', '051722000', '0517', '05', '2025-09-08 18:13:40'),
(616, '051723', 'Nabua', '051723000', '0517', '05', '2025-09-08 18:13:40'),
(617, '051724', 'Naga City', '051724000', '0517', '05', '2025-09-08 18:13:40'),
(618, '051725', 'Ocampo', '051725000', '0517', '05', '2025-09-08 18:13:40'),
(619, '051726', 'Pamplona', '051726000', '0517', '05', '2025-09-08 18:13:40'),
(620, '051727', 'Pasacao', '051727000', '0517', '05', '2025-09-08 18:13:40'),
(621, '051728', 'Pili (Capital)', '051728000', '0517', '05', '2025-09-08 18:13:40'),
(622, '051729', 'Presentacion (Parubcan)', '051729000', '0517', '05', '2025-09-08 18:13:40'),
(623, '051730', 'Ragay', '051730000', '0517', '05', '2025-09-08 18:13:40'),
(624, '051731', 'Sagñay', '051731000', '0517', '05', '2025-09-08 18:13:40'),
(625, '051732', 'San Fernando', '051732000', '0517', '05', '2025-09-08 18:13:40'),
(626, '051733', 'San Jose', '051733000', '0517', '05', '2025-09-08 18:13:40'),
(627, '051734', 'Sipocot', '051734000', '0517', '05', '2025-09-08 18:13:40'),
(628, '051735', 'Siruma', '051735000', '0517', '05', '2025-09-08 18:13:40'),
(629, '051736', 'Tigaon', '051736000', '0517', '05', '2025-09-08 18:13:40'),
(630, '051737', 'Tinambac', '051737000', '0517', '05', '2025-09-08 18:13:40'),
(631, '052001', 'Bagamanoc', '052001000', '0520', '05', '2025-09-08 18:13:40'),
(632, '052002', 'Baras', '052002000', '0520', '05', '2025-09-08 18:13:40'),
(633, '052003', 'Bato', '052003000', '0520', '05', '2025-09-08 18:13:40'),
(634, '052004', 'Caramoran', '052004000', '0520', '05', '2025-09-08 18:13:40'),
(635, '052005', 'Gigmoto', '052005000', '0520', '05', '2025-09-08 18:13:40'),
(636, '052006', 'Pandan', '052006000', '0520', '05', '2025-09-08 18:13:40'),
(637, '052007', 'Panganiban', '052007000', '0520', '05', '2025-09-08 18:13:40'),
(638, '052008', 'San Andres', '052008000', '0520', '05', '2025-09-08 18:13:40'),
(639, '052009', 'San Miguel', '052009000', '0520', '05', '2025-09-08 18:13:40');
INSERT INTO `ph_cities` (`id`, `city_code`, `city_name`, `psgc_code`, `province_code`, `region_code`, `created_at`) VALUES
(640, '052010', 'Viga', '052010000', '0520', '05', '2025-09-08 18:13:40'),
(641, '052011', 'Virac', '052011000', '0520', '05', '2025-09-08 18:13:40'),
(642, '054101', 'Aroroy', '054101000', '0541', '05', '2025-09-08 18:13:40'),
(643, '054102', 'Baleno', '054102000', '0541', '05', '2025-09-08 18:13:40'),
(644, '054103', 'Balud', '054103000', '0541', '05', '2025-09-08 18:13:40'),
(645, '054104', 'Batuan', '054104000', '0541', '05', '2025-09-08 18:13:40'),
(646, '054105', 'Cataingan', '054105000', '0541', '05', '2025-09-08 18:13:40'),
(647, '054106', 'Cawayan', '054106000', '0541', '05', '2025-09-08 18:13:40'),
(648, '054107', 'Claveria', '054107000', '0541', '05', '2025-09-08 18:13:40'),
(649, '054108', 'Dimasalang', '054108000', '0541', '05', '2025-09-08 18:13:40'),
(650, '054109', 'Esperanza', '054109000', '0541', '05', '2025-09-08 18:13:40'),
(651, '054110', 'Mandaon', '054110000', '0541', '05', '2025-09-08 18:13:40'),
(652, '054111', 'City Of Masbate (Capital)', '054111000', '0541', '05', '2025-09-08 18:13:40'),
(653, '054112', 'Milagros', '054112000', '0541', '05', '2025-09-08 18:13:40'),
(654, '054113', 'Mobo', '054113000', '0541', '05', '2025-09-08 18:13:40'),
(655, '054114', 'Monreal', '054114000', '0541', '05', '2025-09-08 18:13:40'),
(656, '054115', 'Palanas', '054115000', '0541', '05', '2025-09-08 18:13:40'),
(657, '054116', 'Pio V. Corpuz (Limbuhan)', '054116000', '0541', '05', '2025-09-08 18:13:40'),
(658, '054117', 'Placer', '054117000', '0541', '05', '2025-09-08 18:13:40'),
(659, '054118', 'San Fernando', '054118000', '0541', '05', '2025-09-08 18:13:40'),
(660, '054119', 'San Jacinto', '054119000', '0541', '05', '2025-09-08 18:13:40'),
(661, '054120', 'San Pascual', '054120000', '0541', '05', '2025-09-08 18:13:40'),
(662, '054121', 'Uson', '054121000', '0541', '05', '2025-09-08 18:13:40'),
(663, '056202', 'Barcelona', '056202000', '0562', '05', '2025-09-08 18:13:40'),
(664, '056203', 'Bulan', '056203000', '0562', '05', '2025-09-08 18:13:40'),
(665, '056204', 'Bulusan', '056204000', '0562', '05', '2025-09-08 18:13:40'),
(666, '056205', 'Casiguran', '056205000', '0562', '05', '2025-09-08 18:13:40'),
(667, '056206', 'Castilla', '056206000', '0562', '05', '2025-09-08 18:13:40'),
(668, '056207', 'Donsol', '056207000', '0562', '05', '2025-09-08 18:13:40'),
(669, '056208', 'Gubat', '056208000', '0562', '05', '2025-09-08 18:13:40'),
(670, '056209', 'Irosin', '056209000', '0562', '05', '2025-09-08 18:13:40'),
(671, '056210', 'Juban', '056210000', '0562', '05', '2025-09-08 18:13:40'),
(672, '056211', 'Magallanes', '056211000', '0562', '05', '2025-09-08 18:13:40'),
(673, '056212', 'Matnog', '056212000', '0562', '05', '2025-09-08 18:13:40'),
(674, '056213', 'Pilar', '056213000', '0562', '05', '2025-09-08 18:13:40'),
(675, '056214', 'Prieto Diaz', '056214000', '0562', '05', '2025-09-08 18:13:40'),
(676, '056215', 'Santa Magdalena', '056215000', '0562', '05', '2025-09-08 18:13:40'),
(677, '056216', 'City Of Sorsogon (Capital)', '056216000', '0562', '05', '2025-09-08 18:13:40'),
(678, '060401', 'Altavas', '060401000', '0604', '06', '2025-09-08 18:13:40'),
(679, '060402', 'Balete', '060402000', '0604', '06', '2025-09-08 18:13:40'),
(680, '060403', 'Banga', '060403000', '0604', '06', '2025-09-08 18:13:40'),
(681, '060404', 'Batan', '060404000', '0604', '06', '2025-09-08 18:13:40'),
(682, '060405', 'Buruanga', '060405000', '0604', '06', '2025-09-08 18:13:40'),
(683, '060406', 'Ibajay', '060406000', '0604', '06', '2025-09-08 18:13:40'),
(684, '060407', 'Kalibo (Capital)', '060407000', '0604', '06', '2025-09-08 18:13:40'),
(685, '060408', 'Lezo', '060408000', '0604', '06', '2025-09-08 18:13:40'),
(686, '060409', 'Libacao', '060409000', '0604', '06', '2025-09-08 18:13:40'),
(687, '060410', 'Madalag', '060410000', '0604', '06', '2025-09-08 18:13:40'),
(688, '060411', 'Makato', '060411000', '0604', '06', '2025-09-08 18:13:40'),
(689, '060412', 'Malay', '060412000', '0604', '06', '2025-09-08 18:13:40'),
(690, '060413', 'Malinao', '060413000', '0604', '06', '2025-09-08 18:13:40'),
(691, '060414', 'Nabas', '060414000', '0604', '06', '2025-09-08 18:13:40'),
(692, '060415', 'New Washington', '060415000', '0604', '06', '2025-09-08 18:13:40'),
(693, '060416', 'Numancia', '060416000', '0604', '06', '2025-09-08 18:13:40'),
(694, '060417', 'Tangalan', '060417000', '0604', '06', '2025-09-08 18:13:40'),
(695, '060601', 'Anini-y', '060601000', '0606', '06', '2025-09-08 18:13:40'),
(696, '060602', 'Barbaza', '060602000', '0606', '06', '2025-09-08 18:13:40'),
(697, '060603', 'Belison', '060603000', '0606', '06', '2025-09-08 18:13:40'),
(698, '060604', 'Bugasong', '060604000', '0606', '06', '2025-09-08 18:13:40'),
(699, '060605', 'Caluya', '060605000', '0606', '06', '2025-09-08 18:13:40'),
(700, '060606', 'Culasi', '060606000', '0606', '06', '2025-09-08 18:13:40'),
(701, '060607', 'Tobias Fornier (Dao)', '060607000', '0606', '06', '2025-09-08 18:13:40'),
(702, '060608', 'Hamtic', '060608000', '0606', '06', '2025-09-08 18:13:40'),
(703, '060609', 'Laua-an', '060609000', '0606', '06', '2025-09-08 18:13:40'),
(704, '060610', 'Libertad', '060610000', '0606', '06', '2025-09-08 18:13:40'),
(705, '060611', 'Pandan', '060611000', '0606', '06', '2025-09-08 18:13:40'),
(706, '060612', 'Patnongon', '060612000', '0606', '06', '2025-09-08 18:13:40'),
(707, '060613', 'San Jose (Capital)', '060613000', '0606', '06', '2025-09-08 18:13:40'),
(708, '060614', 'San Remigio', '060614000', '0606', '06', '2025-09-08 18:13:40'),
(709, '060615', 'Sebaste', '060615000', '0606', '06', '2025-09-08 18:13:40'),
(710, '060616', 'Sibalom', '060616000', '0606', '06', '2025-09-08 18:13:40'),
(711, '060617', 'Tibiao', '060617000', '0606', '06', '2025-09-08 18:13:40'),
(712, '060618', 'Valderrama', '060618000', '0606', '06', '2025-09-08 18:13:40'),
(713, '061901', 'Cuartero', '061901000', '0619', '06', '2025-09-08 18:13:40'),
(714, '061902', 'Dao', '061902000', '0619', '06', '2025-09-08 18:13:40'),
(715, '061903', 'Dumalag', '061903000', '0619', '06', '2025-09-08 18:13:40'),
(716, '061904', 'Dumarao', '061904000', '0619', '06', '2025-09-08 18:13:40'),
(717, '061905', 'Ivisan', '061905000', '0619', '06', '2025-09-08 18:13:40'),
(718, '061906', 'Jamindan', '061906000', '0619', '06', '2025-09-08 18:13:40'),
(719, '061907', 'Ma-ayon', '061907000', '0619', '06', '2025-09-08 18:13:40'),
(720, '061908', 'Mambusao', '061908000', '0619', '06', '2025-09-08 18:13:40'),
(721, '061909', 'Panay', '061909000', '0619', '06', '2025-09-08 18:13:40'),
(722, '061910', 'Panitan', '061910000', '0619', '06', '2025-09-08 18:13:40'),
(723, '061911', 'Pilar', '061911000', '0619', '06', '2025-09-08 18:13:40'),
(724, '061912', 'Pontevedra', '061912000', '0619', '06', '2025-09-08 18:13:40'),
(725, '061913', 'President Roxas', '061913000', '0619', '06', '2025-09-08 18:13:40'),
(726, '061914', 'Roxas City (Capital)', '061914000', '0619', '06', '2025-09-08 18:13:40'),
(727, '061915', 'Sapi-an', '061915000', '0619', '06', '2025-09-08 18:13:40'),
(728, '061916', 'Sigma', '061916000', '0619', '06', '2025-09-08 18:13:40'),
(729, '061917', 'Tapaz', '061917000', '0619', '06', '2025-09-08 18:13:40'),
(730, '063001', 'Ajuy', '063001000', '0630', '06', '2025-09-08 18:13:40'),
(731, '063002', 'Alimodian', '063002000', '0630', '06', '2025-09-08 18:13:40'),
(732, '063003', 'Anilao', '063003000', '0630', '06', '2025-09-08 18:13:40'),
(733, '063004', 'Badiangan', '063004000', '0630', '06', '2025-09-08 18:13:40'),
(734, '063005', 'Balasan', '063005000', '0630', '06', '2025-09-08 18:13:40'),
(735, '063006', 'Banate', '063006000', '0630', '06', '2025-09-08 18:13:40'),
(736, '063007', 'Barotac Nuevo', '063007000', '0630', '06', '2025-09-08 18:13:40'),
(737, '063008', 'Barotac Viejo', '063008000', '0630', '06', '2025-09-08 18:13:40'),
(738, '063009', 'Batad', '063009000', '0630', '06', '2025-09-08 18:13:40'),
(739, '063010', 'Bingawan', '063010000', '0630', '06', '2025-09-08 18:13:40'),
(740, '063012', 'Cabatuan', '063012000', '0630', '06', '2025-09-08 18:13:40'),
(741, '063013', 'Calinog', '063013000', '0630', '06', '2025-09-08 18:13:40'),
(742, '063014', 'Carles', '063014000', '0630', '06', '2025-09-08 18:13:40'),
(743, '063015', 'Concepcion', '063015000', '0630', '06', '2025-09-08 18:13:40'),
(744, '063016', 'Dingle', '063016000', '0630', '06', '2025-09-08 18:13:40'),
(745, '063017', 'Dueñas', '063017000', '0630', '06', '2025-09-08 18:13:40'),
(746, '063018', 'Dumangas', '063018000', '0630', '06', '2025-09-08 18:13:40'),
(747, '063019', 'Estancia', '063019000', '0630', '06', '2025-09-08 18:13:40'),
(748, '063020', 'Guimbal', '063020000', '0630', '06', '2025-09-08 18:13:40'),
(749, '063021', 'Igbaras', '063021000', '0630', '06', '2025-09-08 18:13:40'),
(750, '063022', 'Iloilo City (Capital)', '063022000', '0630', '06', '2025-09-08 18:13:40'),
(751, '063023', 'Janiuay', '063023000', '0630', '06', '2025-09-08 18:13:40'),
(752, '063025', 'Lambunao', '063025000', '0630', '06', '2025-09-08 18:13:40'),
(753, '063026', 'Leganes', '063026000', '0630', '06', '2025-09-08 18:13:40'),
(754, '063027', 'Lemery', '063027000', '0630', '06', '2025-09-08 18:13:40'),
(755, '063028', 'Leon', '063028000', '0630', '06', '2025-09-08 18:13:40'),
(756, '063029', 'Maasin', '063029000', '0630', '06', '2025-09-08 18:13:40'),
(757, '063030', 'Miagao', '063030000', '0630', '06', '2025-09-08 18:13:40'),
(758, '063031', 'Mina', '063031000', '0630', '06', '2025-09-08 18:13:40'),
(759, '063032', 'New Lucena', '063032000', '0630', '06', '2025-09-08 18:13:40'),
(760, '063034', 'Oton', '063034000', '0630', '06', '2025-09-08 18:13:40'),
(761, '063035', 'City Of Passi', '063035000', '0630', '06', '2025-09-08 18:13:40'),
(762, '063036', 'Pavia', '063036000', '0630', '06', '2025-09-08 18:13:40'),
(763, '063037', 'Pototan', '063037000', '0630', '06', '2025-09-08 18:13:40'),
(764, '063038', 'San Dionisio', '063038000', '0630', '06', '2025-09-08 18:13:40'),
(765, '063039', 'San Enrique', '063039000', '0630', '06', '2025-09-08 18:13:40'),
(766, '063040', 'San Joaquin', '063040000', '0630', '06', '2025-09-08 18:13:40'),
(767, '063041', 'San Miguel', '063041000', '0630', '06', '2025-09-08 18:13:40'),
(768, '063042', 'San Rafael', '063042000', '0630', '06', '2025-09-08 18:13:40'),
(769, '063043', 'Santa Barbara', '063043000', '0630', '06', '2025-09-08 18:13:40'),
(770, '063044', 'Sara', '063044000', '0630', '06', '2025-09-08 18:13:40'),
(771, '063045', 'Tigbauan', '063045000', '0630', '06', '2025-09-08 18:13:40'),
(772, '063046', 'Tubungan', '063046000', '0630', '06', '2025-09-08 18:13:40'),
(773, '063047', 'Zarraga', '063047000', '0630', '06', '2025-09-08 18:13:40'),
(774, '064501', 'Bacolod City (Capital)', '064501000', '0645', '06', '2025-09-08 18:13:40'),
(775, '064502', 'Bago City', '064502000', '0645', '06', '2025-09-08 18:13:40'),
(776, '064503', 'Binalbagan', '064503000', '0645', '06', '2025-09-08 18:13:40'),
(777, '064504', 'Cadiz City', '064504000', '0645', '06', '2025-09-08 18:13:40'),
(778, '064505', 'Calatrava', '064505000', '0645', '06', '2025-09-08 18:13:40'),
(779, '064506', 'Candoni', '064506000', '0645', '06', '2025-09-08 18:13:40'),
(780, '064507', 'Cauayan', '064507000', '0645', '06', '2025-09-08 18:13:40'),
(781, '064508', 'Enrique B. Magalona (Saravia)', '064508000', '0645', '06', '2025-09-08 18:13:40'),
(782, '064509', 'City Of Escalante', '064509000', '0645', '06', '2025-09-08 18:13:40'),
(783, '064510', 'City Of Himamaylan', '064510000', '0645', '06', '2025-09-08 18:13:40'),
(784, '064511', 'Hinigaran', '064511000', '0645', '06', '2025-09-08 18:13:40'),
(785, '064512', 'Hinoba-an (Asia)', '064512000', '0645', '06', '2025-09-08 18:13:40'),
(786, '064513', 'Ilog', '064513000', '0645', '06', '2025-09-08 18:13:40'),
(787, '064514', 'Isabela', '064514000', '0645', '06', '2025-09-08 18:13:40'),
(788, '064515', 'City Of Kabankalan', '064515000', '0645', '06', '2025-09-08 18:13:40'),
(789, '064516', 'La Carlota City', '064516000', '0645', '06', '2025-09-08 18:13:40'),
(790, '064517', 'La Castellana', '064517000', '0645', '06', '2025-09-08 18:13:40'),
(791, '064518', 'Manapla', '064518000', '0645', '06', '2025-09-08 18:13:40'),
(792, '064519', 'Moises Padilla (Magallon)', '064519000', '0645', '06', '2025-09-08 18:13:40'),
(793, '064520', 'Murcia', '064520000', '0645', '06', '2025-09-08 18:13:40'),
(794, '064521', 'Pontevedra', '064521000', '0645', '06', '2025-09-08 18:13:40'),
(795, '064522', 'Pulupandan', '064522000', '0645', '06', '2025-09-08 18:13:40'),
(796, '064523', 'Sagay City', '064523000', '0645', '06', '2025-09-08 18:13:40'),
(797, '064524', 'San Carlos City', '064524000', '0645', '06', '2025-09-08 18:13:40'),
(798, '064525', 'San Enrique', '064525000', '0645', '06', '2025-09-08 18:13:40'),
(799, '064526', 'Silay City', '064526000', '0645', '06', '2025-09-08 18:13:40'),
(800, '064527', 'City Of Sipalay', '064527000', '0645', '06', '2025-09-08 18:13:40'),
(801, '064528', 'City Of Talisay', '064528000', '0645', '06', '2025-09-08 18:13:40'),
(802, '064529', 'Toboso', '064529000', '0645', '06', '2025-09-08 18:13:40'),
(803, '064530', 'Valladolid', '064530000', '0645', '06', '2025-09-08 18:13:40'),
(804, '064531', 'City Of Victorias', '064531000', '0645', '06', '2025-09-08 18:13:40'),
(805, '064532', 'Salvador Benedicto', '064532000', '0645', '06', '2025-09-08 18:13:40'),
(806, '067901', 'Buenavista', '067901000', '0679', '06', '2025-09-08 18:13:40'),
(807, '067902', 'Jordan (Capital)', '067902000', '0679', '06', '2025-09-08 18:13:40'),
(808, '067903', 'Nueva Valencia', '067903000', '0679', '06', '2025-09-08 18:13:40'),
(809, '067904', 'San Lorenzo', '067904000', '0679', '06', '2025-09-08 18:13:40'),
(810, '067905', 'Sibunag', '067905000', '0679', '06', '2025-09-08 18:13:40'),
(811, '071201', 'Alburquerque', '071201000', '0712', '07', '2025-09-08 18:13:40'),
(812, '071202', 'Alicia', '071202000', '0712', '07', '2025-09-08 18:13:40'),
(813, '071203', 'Anda', '071203000', '0712', '07', '2025-09-08 18:13:40'),
(814, '071204', 'Antequera', '071204000', '0712', '07', '2025-09-08 18:13:40'),
(815, '071205', 'Baclayon', '071205000', '0712', '07', '2025-09-08 18:13:40'),
(816, '071206', 'Balilihan', '071206000', '0712', '07', '2025-09-08 18:13:40'),
(817, '071207', 'Batuan', '071207000', '0712', '07', '2025-09-08 18:13:40'),
(818, '071208', 'Bilar', '071208000', '0712', '07', '2025-09-08 18:13:40'),
(819, '071209', 'Buenavista', '071209000', '0712', '07', '2025-09-08 18:13:40'),
(820, '071210', 'Calape', '071210000', '0712', '07', '2025-09-08 18:13:40'),
(821, '071211', 'Candijay', '071211000', '0712', '07', '2025-09-08 18:13:40'),
(822, '071212', 'Carmen', '071212000', '0712', '07', '2025-09-08 18:13:40'),
(823, '071213', 'Catigbian', '071213000', '0712', '07', '2025-09-08 18:13:40'),
(824, '071214', 'Clarin', '071214000', '0712', '07', '2025-09-08 18:13:40'),
(825, '071215', 'Corella', '071215000', '0712', '07', '2025-09-08 18:13:40'),
(826, '071216', 'Cortes', '071216000', '0712', '07', '2025-09-08 18:13:40'),
(827, '071217', 'Dagohoy', '071217000', '0712', '07', '2025-09-08 18:13:40'),
(828, '071218', 'Danao', '071218000', '0712', '07', '2025-09-08 18:13:40'),
(829, '071219', 'Dauis', '071219000', '0712', '07', '2025-09-08 18:13:40'),
(830, '071220', 'Dimiao', '071220000', '0712', '07', '2025-09-08 18:13:40'),
(831, '071221', 'Duero', '071221000', '0712', '07', '2025-09-08 18:13:40'),
(832, '071222', 'Garcia Hernandez', '071222000', '0712', '07', '2025-09-08 18:13:40'),
(833, '071223', 'Guindulman', '071223000', '0712', '07', '2025-09-08 18:13:40'),
(834, '071224', 'Inabanga', '071224000', '0712', '07', '2025-09-08 18:13:40'),
(835, '071225', 'Jagna', '071225000', '0712', '07', '2025-09-08 18:13:40'),
(836, '071226', 'Jetafe', '071226000', '0712', '07', '2025-09-08 18:13:40'),
(837, '071227', 'Lila', '071227000', '0712', '07', '2025-09-08 18:13:40'),
(838, '071228', 'Loay', '071228000', '0712', '07', '2025-09-08 18:13:40'),
(839, '071229', 'Loboc', '071229000', '0712', '07', '2025-09-08 18:13:40'),
(840, '071230', 'Loon', '071230000', '0712', '07', '2025-09-08 18:13:40'),
(841, '071231', 'Mabini', '071231000', '0712', '07', '2025-09-08 18:13:40'),
(842, '071232', 'Maribojoc', '071232000', '0712', '07', '2025-09-08 18:13:40'),
(843, '071233', 'Panglao', '071233000', '0712', '07', '2025-09-08 18:13:40'),
(844, '071234', 'Pilar', '071234000', '0712', '07', '2025-09-08 18:13:40'),
(845, '071235', 'Pres. Carlos P. Garcia (Pitogo)', '071235000', '0712', '07', '2025-09-08 18:13:40'),
(846, '071236', 'Sagbayan (Borja)', '071236000', '0712', '07', '2025-09-08 18:13:40'),
(847, '071237', 'San Isidro', '071237000', '0712', '07', '2025-09-08 18:13:40'),
(848, '071238', 'San Miguel', '071238000', '0712', '07', '2025-09-08 18:13:40'),
(849, '071239', 'Sevilla', '071239000', '0712', '07', '2025-09-08 18:13:40'),
(850, '071240', 'Sierra Bullones', '071240000', '0712', '07', '2025-09-08 18:13:40'),
(851, '071241', 'Sikatuna', '071241000', '0712', '07', '2025-09-08 18:13:40'),
(852, '071242', 'Tagbilaran City (Capital)', '071242000', '0712', '07', '2025-09-08 18:13:40'),
(853, '071243', 'Talibon', '071243000', '0712', '07', '2025-09-08 18:13:40'),
(854, '071244', 'Trinidad', '071244000', '0712', '07', '2025-09-08 18:13:40'),
(855, '071245', 'Tubigon', '071245000', '0712', '07', '2025-09-08 18:13:40'),
(856, '071246', 'Ubay', '071246000', '0712', '07', '2025-09-08 18:13:40'),
(857, '071247', 'Valencia', '071247000', '0712', '07', '2025-09-08 18:13:40'),
(858, '071248', 'Bien Unido', '071248000', '0712', '07', '2025-09-08 18:13:40'),
(859, '072201', 'Alcantara', '072201000', '0722', '07', '2025-09-08 18:13:40'),
(860, '072202', 'Alcoy', '072202000', '0722', '07', '2025-09-08 18:13:40'),
(861, '072203', 'Alegria', '072203000', '0722', '07', '2025-09-08 18:13:40'),
(862, '072204', 'Aloguinsan', '072204000', '0722', '07', '2025-09-08 18:13:40'),
(863, '072205', 'Argao', '072205000', '0722', '07', '2025-09-08 18:13:40'),
(864, '072206', 'Asturias', '072206000', '0722', '07', '2025-09-08 18:13:40'),
(865, '072207', 'Badian', '072207000', '0722', '07', '2025-09-08 18:13:40'),
(866, '072208', 'Balamban', '072208000', '0722', '07', '2025-09-08 18:13:40'),
(867, '072209', 'Bantayan', '072209000', '0722', '07', '2025-09-08 18:13:40'),
(868, '072210', 'Barili', '072210000', '0722', '07', '2025-09-08 18:13:40'),
(869, '072211', 'City Of Bogo', '072211000', '0722', '07', '2025-09-08 18:13:40'),
(870, '072212', 'Boljoon', '072212000', '0722', '07', '2025-09-08 18:13:40'),
(871, '072213', 'Borbon', '072213000', '0722', '07', '2025-09-08 18:13:40'),
(872, '072214', 'City Of Carcar', '072214000', '0722', '07', '2025-09-08 18:13:40'),
(873, '072215', 'Carmen', '072215000', '0722', '07', '2025-09-08 18:13:40'),
(874, '072216', 'Catmon', '072216000', '0722', '07', '2025-09-08 18:13:40'),
(875, '072217', 'Cebu City (Capital)', '072217000', '0722', '07', '2025-09-08 18:13:40'),
(876, '072218', 'Compostela', '072218000', '0722', '07', '2025-09-08 18:13:40'),
(877, '072219', 'Consolacion', '072219000', '0722', '07', '2025-09-08 18:13:40'),
(878, '072220', 'Cordova', '072220000', '0722', '07', '2025-09-08 18:13:40'),
(879, '072221', 'Daanbantayan', '072221000', '0722', '07', '2025-09-08 18:13:40'),
(880, '072222', 'Dalaguete', '072222000', '0722', '07', '2025-09-08 18:13:40'),
(881, '072223', 'Danao City', '072223000', '0722', '07', '2025-09-08 18:13:40'),
(882, '072224', 'Dumanjug', '072224000', '0722', '07', '2025-09-08 18:13:40'),
(883, '072225', 'Ginatilan', '072225000', '0722', '07', '2025-09-08 18:13:40'),
(884, '072226', 'Lapu-lapu City (Opon)', '072226000', '0722', '07', '2025-09-08 18:13:40'),
(885, '072227', 'Liloan', '072227000', '0722', '07', '2025-09-08 18:13:40'),
(886, '072228', 'Madridejos', '072228000', '0722', '07', '2025-09-08 18:13:40'),
(887, '072229', 'Malabuyoc', '072229000', '0722', '07', '2025-09-08 18:13:40'),
(888, '072230', 'Mandaue City', '072230000', '0722', '07', '2025-09-08 18:13:40'),
(889, '072231', 'Medellin', '072231000', '0722', '07', '2025-09-08 18:13:40'),
(890, '072232', 'Minglanilla', '072232000', '0722', '07', '2025-09-08 18:13:40'),
(891, '072233', 'Moalboal', '072233000', '0722', '07', '2025-09-08 18:13:40'),
(892, '072234', 'City Of Naga', '072234000', '0722', '07', '2025-09-08 18:13:40'),
(893, '072235', 'Oslob', '072235000', '0722', '07', '2025-09-08 18:13:40'),
(894, '072236', 'Pilar', '072236000', '0722', '07', '2025-09-08 18:13:40'),
(895, '072237', 'Pinamungahan', '072237000', '0722', '07', '2025-09-08 18:13:40'),
(896, '072238', 'Poro', '072238000', '0722', '07', '2025-09-08 18:13:40'),
(897, '072239', 'Ronda', '072239000', '0722', '07', '2025-09-08 18:13:40'),
(898, '072240', 'Samboan', '072240000', '0722', '07', '2025-09-08 18:13:40'),
(899, '072241', 'San Fernando', '072241000', '0722', '07', '2025-09-08 18:13:40'),
(900, '072242', 'San Francisco', '072242000', '0722', '07', '2025-09-08 18:13:40'),
(901, '072243', 'San Remigio', '072243000', '0722', '07', '2025-09-08 18:13:40'),
(902, '072244', 'Santa Fe', '072244000', '0722', '07', '2025-09-08 18:13:40'),
(903, '072245', 'Santander', '072245000', '0722', '07', '2025-09-08 18:13:40'),
(904, '072246', 'Sibonga', '072246000', '0722', '07', '2025-09-08 18:13:40'),
(905, '072247', 'Sogod', '072247000', '0722', '07', '2025-09-08 18:13:40'),
(906, '072248', 'Tabogon', '072248000', '0722', '07', '2025-09-08 18:13:40'),
(907, '072249', 'Tabuelan', '072249000', '0722', '07', '2025-09-08 18:13:40'),
(908, '072250', 'City Of Talisay', '072250000', '0722', '07', '2025-09-08 18:13:40'),
(909, '072251', 'Toledo City', '072251000', '0722', '07', '2025-09-08 18:13:40'),
(910, '072252', 'Tuburan', '072252000', '0722', '07', '2025-09-08 18:13:40'),
(911, '072253', 'Tudela', '072253000', '0722', '07', '2025-09-08 18:13:40'),
(912, '074601', 'Amlan (Ayuquitan)', '074601000', '0746', '07', '2025-09-08 18:13:40'),
(913, '074602', 'Ayungon', '074602000', '0746', '07', '2025-09-08 18:13:40'),
(914, '074603', 'Bacong', '074603000', '0746', '07', '2025-09-08 18:13:40'),
(915, '074604', 'Bais City', '074604000', '0746', '07', '2025-09-08 18:13:40'),
(916, '074605', 'Basay', '074605000', '0746', '07', '2025-09-08 18:13:40'),
(917, '074606', 'City Of Bayawan (Tulong)', '074606000', '0746', '07', '2025-09-08 18:13:40'),
(918, '074607', 'Bindoy (Payabon)', '074607000', '0746', '07', '2025-09-08 18:13:40'),
(919, '074608', 'Canlaon City', '074608000', '0746', '07', '2025-09-08 18:13:40'),
(920, '074609', 'Dauin', '074609000', '0746', '07', '2025-09-08 18:13:40'),
(921, '074610', 'Dumaguete City (Capital)', '074610000', '0746', '07', '2025-09-08 18:13:40'),
(922, '074611', 'City Of Guihulngan', '074611000', '0746', '07', '2025-09-08 18:13:40'),
(923, '074612', 'Jimalalud', '074612000', '0746', '07', '2025-09-08 18:13:40'),
(924, '074613', 'La Libertad', '074613000', '0746', '07', '2025-09-08 18:13:40'),
(925, '074614', 'Mabinay', '074614000', '0746', '07', '2025-09-08 18:13:40'),
(926, '074615', 'Manjuyod', '074615000', '0746', '07', '2025-09-08 18:13:40'),
(927, '074616', 'Pamplona', '074616000', '0746', '07', '2025-09-08 18:13:40'),
(928, '074617', 'San Jose', '074617000', '0746', '07', '2025-09-08 18:13:40'),
(929, '074618', 'Santa Catalina', '074618000', '0746', '07', '2025-09-08 18:13:40'),
(930, '074619', 'Siaton', '074619000', '0746', '07', '2025-09-08 18:13:40'),
(931, '074620', 'Sibulan', '074620000', '0746', '07', '2025-09-08 18:13:40'),
(932, '074621', 'City Of Tanjay', '074621000', '0746', '07', '2025-09-08 18:13:40'),
(933, '074622', 'Tayasan', '074622000', '0746', '07', '2025-09-08 18:13:40'),
(934, '074623', 'Valencia (Luzurriaga)', '074623000', '0746', '07', '2025-09-08 18:13:40'),
(935, '074624', 'Vallehermoso', '074624000', '0746', '07', '2025-09-08 18:13:40'),
(936, '074625', 'Zamboanguita', '074625000', '0746', '07', '2025-09-08 18:13:40'),
(937, '076101', 'Enrique Villanueva', '076101000', '0761', '07', '2025-09-08 18:13:40'),
(938, '076102', 'Larena', '076102000', '0761', '07', '2025-09-08 18:13:40'),
(939, '076103', 'Lazi', '076103000', '0761', '07', '2025-09-08 18:13:40'),
(940, '076104', 'Maria', '076104000', '0761', '07', '2025-09-08 18:13:40'),
(941, '076105', 'San Juan', '076105000', '0761', '07', '2025-09-08 18:13:40'),
(942, '076106', 'Siquijor (Capital)', '076106000', '0761', '07', '2025-09-08 18:13:40'),
(943, '082601', 'Arteche', '082601000', '0826', '08', '2025-09-08 18:13:40'),
(944, '082602', 'Balangiga', '082602000', '0826', '08', '2025-09-08 18:13:40'),
(945, '082603', 'Balangkayan', '082603000', '0826', '08', '2025-09-08 18:13:40'),
(946, '082604', 'City Of Borongan (Capital)', '082604000', '0826', '08', '2025-09-08 18:13:40'),
(947, '082605', 'Can-avid', '082605000', '0826', '08', '2025-09-08 18:13:40'),
(948, '082606', 'Dolores', '082606000', '0826', '08', '2025-09-08 18:13:40'),
(949, '082607', 'General Macarthur', '082607000', '0826', '08', '2025-09-08 18:13:40'),
(950, '082608', 'Giporlos', '082608000', '0826', '08', '2025-09-08 18:13:41'),
(951, '082609', 'Guiuan', '082609000', '0826', '08', '2025-09-08 18:13:41'),
(952, '082610', 'Hernani', '082610000', '0826', '08', '2025-09-08 18:13:41'),
(953, '082611', 'Jipapad', '082611000', '0826', '08', '2025-09-08 18:13:41'),
(954, '082612', 'Lawaan', '082612000', '0826', '08', '2025-09-08 18:13:41'),
(955, '082613', 'Llorente', '082613000', '0826', '08', '2025-09-08 18:13:41'),
(956, '082614', 'Maslog', '082614000', '0826', '08', '2025-09-08 18:13:41'),
(957, '082615', 'Maydolong', '082615000', '0826', '08', '2025-09-08 18:13:41'),
(958, '082616', 'Mercedes', '082616000', '0826', '08', '2025-09-08 18:13:41'),
(959, '082617', 'Oras', '082617000', '0826', '08', '2025-09-08 18:13:41'),
(960, '082618', 'Quinapondan', '082618000', '0826', '08', '2025-09-08 18:13:41'),
(961, '082619', 'Salcedo', '082619000', '0826', '08', '2025-09-08 18:13:41'),
(962, '082620', 'San Julian', '082620000', '0826', '08', '2025-09-08 18:13:41'),
(963, '082621', 'San Policarpo', '082621000', '0826', '08', '2025-09-08 18:13:41'),
(964, '082622', 'Sulat', '082622000', '0826', '08', '2025-09-08 18:13:41'),
(965, '082623', 'Taft', '082623000', '0826', '08', '2025-09-08 18:13:41'),
(966, '083701', 'Abuyog', '083701000', '0837', '08', '2025-09-08 18:13:41'),
(967, '083702', 'Alangalang', '083702000', '0837', '08', '2025-09-08 18:13:41'),
(968, '083703', 'Albuera', '083703000', '0837', '08', '2025-09-08 18:13:41'),
(969, '083705', 'Babatngon', '083705000', '0837', '08', '2025-09-08 18:13:41'),
(970, '083706', 'Barugo', '083706000', '0837', '08', '2025-09-08 18:13:41'),
(971, '083707', 'Bato', '083707000', '0837', '08', '2025-09-08 18:13:41'),
(972, '083708', 'City Of Baybay', '083708000', '0837', '08', '2025-09-08 18:13:41'),
(973, '083710', 'Burauen', '083710000', '0837', '08', '2025-09-08 18:13:41'),
(974, '083713', 'Calubian', '083713000', '0837', '08', '2025-09-08 18:13:41'),
(975, '083714', 'Capoocan', '083714000', '0837', '08', '2025-09-08 18:13:41'),
(976, '083715', 'Carigara', '083715000', '0837', '08', '2025-09-08 18:13:41'),
(977, '083717', 'Dagami', '083717000', '0837', '08', '2025-09-08 18:13:41'),
(978, '083718', 'Dulag', '083718000', '0837', '08', '2025-09-08 18:13:41'),
(979, '083719', 'Hilongos', '083719000', '0837', '08', '2025-09-08 18:13:41'),
(980, '083720', 'Hindang', '083720000', '0837', '08', '2025-09-08 18:13:41'),
(981, '083721', 'Inopacan', '083721000', '0837', '08', '2025-09-08 18:13:41'),
(982, '083722', 'Isabel', '083722000', '0837', '08', '2025-09-08 18:13:41'),
(983, '083723', 'Jaro', '083723000', '0837', '08', '2025-09-08 18:13:41'),
(984, '083724', 'Javier (Bugho)', '083724000', '0837', '08', '2025-09-08 18:13:41'),
(985, '083725', 'Julita', '083725000', '0837', '08', '2025-09-08 18:13:41'),
(986, '083726', 'Kananga', '083726000', '0837', '08', '2025-09-08 18:13:41'),
(987, '083728', 'La Paz', '083728000', '0837', '08', '2025-09-08 18:13:41'),
(988, '083729', 'Leyte', '083729000', '0837', '08', '2025-09-08 18:13:41'),
(989, '083730', 'Macarthur', '083730000', '0837', '08', '2025-09-08 18:13:41'),
(990, '083731', 'Mahaplag', '083731000', '0837', '08', '2025-09-08 18:13:41'),
(991, '083733', 'Matag-ob', '083733000', '0837', '08', '2025-09-08 18:13:41'),
(992, '083734', 'Matalom', '083734000', '0837', '08', '2025-09-08 18:13:41'),
(993, '083735', 'Mayorga', '083735000', '0837', '08', '2025-09-08 18:13:41'),
(994, '083736', 'Merida', '083736000', '0837', '08', '2025-09-08 18:13:41'),
(995, '083738', 'Ormoc City', '083738000', '0837', '08', '2025-09-08 18:13:41'),
(996, '083739', 'Palo', '083739000', '0837', '08', '2025-09-08 18:13:41'),
(997, '083740', 'Palompon', '083740000', '0837', '08', '2025-09-08 18:13:41'),
(998, '083741', 'Pastrana', '083741000', '0837', '08', '2025-09-08 18:13:41'),
(999, '083742', 'San Isidro', '083742000', '0837', '08', '2025-09-08 18:13:41'),
(1000, '083743', 'San Miguel', '083743000', '0837', '08', '2025-09-08 18:13:41'),
(1001, '083744', 'Santa Fe', '083744000', '0837', '08', '2025-09-08 18:13:41'),
(1002, '083745', 'Tabango', '083745000', '0837', '08', '2025-09-08 18:13:41'),
(1003, '083746', 'Tabontabon', '083746000', '0837', '08', '2025-09-08 18:13:41'),
(1004, '083747', 'Tacloban City (Capital)', '083747000', '0837', '08', '2025-09-08 18:13:41'),
(1005, '083748', 'Tanauan', '083748000', '0837', '08', '2025-09-08 18:13:41'),
(1006, '083749', 'Tolosa', '083749000', '0837', '08', '2025-09-08 18:13:41'),
(1007, '083750', 'Tunga', '083750000', '0837', '08', '2025-09-08 18:13:41'),
(1008, '083751', 'Villaba', '083751000', '0837', '08', '2025-09-08 18:13:41'),
(1009, '084801', 'Allen', '084801000', '0848', '08', '2025-09-08 18:13:41'),
(1010, '084802', 'Biri', '084802000', '0848', '08', '2025-09-08 18:13:41'),
(1011, '084803', 'Bobon', '084803000', '0848', '08', '2025-09-08 18:13:41'),
(1012, '084804', 'Capul', '084804000', '0848', '08', '2025-09-08 18:13:41'),
(1013, '084805', 'Catarman (Capital)', '084805000', '0848', '08', '2025-09-08 18:13:41'),
(1014, '084806', 'Catubig', '084806000', '0848', '08', '2025-09-08 18:13:41'),
(1015, '084807', 'Gamay', '084807000', '0848', '08', '2025-09-08 18:13:41'),
(1016, '084808', 'Laoang', '084808000', '0848', '08', '2025-09-08 18:13:41'),
(1017, '084809', 'Lapinig', '084809000', '0848', '08', '2025-09-08 18:13:41'),
(1018, '084810', 'Las Navas', '084810000', '0848', '08', '2025-09-08 18:13:41'),
(1019, '084811', 'Lavezares', '084811000', '0848', '08', '2025-09-08 18:13:41'),
(1020, '084812', 'Mapanas', '084812000', '0848', '08', '2025-09-08 18:13:41'),
(1021, '084813', 'Mondragon', '084813000', '0848', '08', '2025-09-08 18:13:41'),
(1022, '084814', 'Palapag', '084814000', '0848', '08', '2025-09-08 18:13:41'),
(1023, '084815', 'Pambujan', '084815000', '0848', '08', '2025-09-08 18:13:41'),
(1024, '084816', 'Rosario', '084816000', '0848', '08', '2025-09-08 18:13:41'),
(1025, '084817', 'San Antonio', '084817000', '0848', '08', '2025-09-08 18:13:41'),
(1026, '084818', 'San Isidro', '084818000', '0848', '08', '2025-09-08 18:13:41'),
(1027, '084819', 'San Jose', '084819000', '0848', '08', '2025-09-08 18:13:41'),
(1028, '084820', 'San Roque', '084820000', '0848', '08', '2025-09-08 18:13:41'),
(1029, '084821', 'San Vicente', '084821000', '0848', '08', '2025-09-08 18:13:41'),
(1030, '084822', 'Silvino Lobos', '084822000', '0848', '08', '2025-09-08 18:13:41'),
(1031, '084823', 'Victoria', '084823000', '0848', '08', '2025-09-08 18:13:41'),
(1032, '084824', 'Lope De Vega', '084824000', '0848', '08', '2025-09-08 18:13:41'),
(1033, '086001', 'Almagro', '086001000', '0860', '08', '2025-09-08 18:13:41'),
(1034, '086002', 'Basey', '086002000', '0860', '08', '2025-09-08 18:13:41'),
(1035, '086003', 'Calbayog City', '086003000', '0860', '08', '2025-09-08 18:13:41'),
(1036, '086004', 'Calbiga', '086004000', '0860', '08', '2025-09-08 18:13:41'),
(1037, '086005', 'City Of Catbalogan (Capital)', '086005000', '0860', '08', '2025-09-08 18:13:41'),
(1038, '086006', 'Daram', '086006000', '0860', '08', '2025-09-08 18:13:41'),
(1039, '086007', 'Gandara', '086007000', '0860', '08', '2025-09-08 18:13:41'),
(1040, '086008', 'Hinabangan', '086008000', '0860', '08', '2025-09-08 18:13:41'),
(1041, '086009', 'Jiabong', '086009000', '0860', '08', '2025-09-08 18:13:41'),
(1042, '086010', 'Marabut', '086010000', '0860', '08', '2025-09-08 18:13:41'),
(1043, '086011', 'Matuguinao', '086011000', '0860', '08', '2025-09-08 18:13:41'),
(1044, '086012', 'Motiong', '086012000', '0860', '08', '2025-09-08 18:13:41'),
(1045, '086013', 'Pinabacdao', '086013000', '0860', '08', '2025-09-08 18:13:41'),
(1046, '086014', 'San Jose De Buan', '086014000', '0860', '08', '2025-09-08 18:13:41'),
(1047, '086015', 'San Sebastian', '086015000', '0860', '08', '2025-09-08 18:13:41'),
(1048, '086016', 'Santa Margarita', '086016000', '0860', '08', '2025-09-08 18:13:41'),
(1049, '086017', 'Santa Rita', '086017000', '0860', '08', '2025-09-08 18:13:41'),
(1050, '086018', 'Santo Niño', '086018000', '0860', '08', '2025-09-08 18:13:41'),
(1051, '086019', 'Talalora', '086019000', '0860', '08', '2025-09-08 18:13:41'),
(1052, '086020', 'Tarangnan', '086020000', '0860', '08', '2025-09-08 18:13:41'),
(1053, '086021', 'Villareal', '086021000', '0860', '08', '2025-09-08 18:13:41'),
(1054, '086022', 'Paranas (Wright)', '086022000', '0860', '08', '2025-09-08 18:13:41'),
(1055, '086023', 'Zumarraga', '086023000', '0860', '08', '2025-09-08 18:13:41'),
(1056, '086024', 'Tagapul-an', '086024000', '0860', '08', '2025-09-08 18:13:41'),
(1057, '086025', 'San Jorge', '086025000', '0860', '08', '2025-09-08 18:13:41'),
(1058, '086026', 'Pagsanghan', '086026000', '0860', '08', '2025-09-08 18:13:41'),
(1059, '086401', 'Anahawan', '086401000', '0864', '08', '2025-09-08 18:13:41'),
(1060, '086402', 'Bontoc', '086402000', '0864', '08', '2025-09-08 18:13:41'),
(1061, '086403', 'Hinunangan', '086403000', '0864', '08', '2025-09-08 18:13:41'),
(1062, '086404', 'Hinundayan', '086404000', '0864', '08', '2025-09-08 18:13:41'),
(1063, '086405', 'Libagon', '086405000', '0864', '08', '2025-09-08 18:13:41'),
(1064, '086406', 'Liloan', '086406000', '0864', '08', '2025-09-08 18:13:41'),
(1065, '086407', 'City Of Maasin (Capital)', '086407000', '0864', '08', '2025-09-08 18:13:41'),
(1066, '086408', 'Macrohon', '086408000', '0864', '08', '2025-09-08 18:13:41'),
(1067, '086409', 'Malitbog', '086409000', '0864', '08', '2025-09-08 18:13:41'),
(1068, '086410', 'Padre Burgos', '086410000', '0864', '08', '2025-09-08 18:13:41'),
(1069, '086411', 'Pintuyan', '086411000', '0864', '08', '2025-09-08 18:13:41'),
(1070, '086412', 'Saint Bernard', '086412000', '0864', '08', '2025-09-08 18:13:41'),
(1071, '086413', 'San Francisco', '086413000', '0864', '08', '2025-09-08 18:13:41'),
(1072, '086414', 'San Juan (Cabalian)', '086414000', '0864', '08', '2025-09-08 18:13:41'),
(1073, '086415', 'San Ricardo', '086415000', '0864', '08', '2025-09-08 18:13:41'),
(1074, '086416', 'Silago', '086416000', '0864', '08', '2025-09-08 18:13:41'),
(1075, '086417', 'Sogod', '086417000', '0864', '08', '2025-09-08 18:13:41'),
(1076, '086418', 'Tomas Oppus', '086418000', '0864', '08', '2025-09-08 18:13:41'),
(1077, '086419', 'Limasawa', '086419000', '0864', '08', '2025-09-08 18:13:41'),
(1078, '087801', 'Almeria', '087801000', '0878', '08', '2025-09-08 18:13:41'),
(1079, '087802', 'Biliran', '087802000', '0878', '08', '2025-09-08 18:13:41'),
(1080, '087803', 'Cabucgayan', '087803000', '0878', '08', '2025-09-08 18:13:41'),
(1081, '087804', 'Caibiran', '087804000', '0878', '08', '2025-09-08 18:13:41'),
(1082, '087805', 'Culaba', '087805000', '0878', '08', '2025-09-08 18:13:41'),
(1083, '087806', 'Kawayan', '087806000', '0878', '08', '2025-09-08 18:13:41'),
(1084, '087807', 'Maripipi', '087807000', '0878', '08', '2025-09-08 18:13:41'),
(1085, '087808', 'Naval (Capital)', '087808000', '0878', '08', '2025-09-08 18:13:41'),
(1086, '097201', 'Dapitan City', '097201000', '0972', '09', '2025-09-08 18:13:41'),
(1087, '097202', 'Dipolog City (Capital)', '097202000', '0972', '09', '2025-09-08 18:13:41'),
(1088, '097203', 'Katipunan', '097203000', '0972', '09', '2025-09-08 18:13:41'),
(1089, '097204', 'La Libertad', '097204000', '0972', '09', '2025-09-08 18:13:41'),
(1090, '097205', 'Labason', '097205000', '0972', '09', '2025-09-08 18:13:41'),
(1091, '097206', 'Liloy', '097206000', '0972', '09', '2025-09-08 18:13:41'),
(1092, '097207', 'Manukan', '097207000', '0972', '09', '2025-09-08 18:13:41'),
(1093, '097208', 'Mutia', '097208000', '0972', '09', '2025-09-08 18:13:41'),
(1094, '097209', 'Piñan (New Piñan)', '097209000', '0972', '09', '2025-09-08 18:13:41'),
(1095, '097210', 'Polanco', '097210000', '0972', '09', '2025-09-08 18:13:41'),
(1096, '097211', 'Pres. Manuel A. Roxas', '097211000', '0972', '09', '2025-09-08 18:13:41'),
(1097, '097212', 'Rizal', '097212000', '0972', '09', '2025-09-08 18:13:41'),
(1098, '097213', 'Salug', '097213000', '0972', '09', '2025-09-08 18:13:41'),
(1099, '097214', 'Sergio Osmeña Sr.', '097214000', '0972', '09', '2025-09-08 18:13:41'),
(1100, '097215', 'Siayan', '097215000', '0972', '09', '2025-09-08 18:13:41'),
(1101, '097216', 'Sibuco', '097216000', '0972', '09', '2025-09-08 18:13:41'),
(1102, '097217', 'Sibutad', '097217000', '0972', '09', '2025-09-08 18:13:41'),
(1103, '097218', 'Sindangan', '097218000', '0972', '09', '2025-09-08 18:13:41'),
(1104, '097219', 'Siocon', '097219000', '0972', '09', '2025-09-08 18:13:41'),
(1105, '097220', 'Sirawai', '097220000', '0972', '09', '2025-09-08 18:13:41'),
(1106, '097221', 'Tampilisan', '097221000', '0972', '09', '2025-09-08 18:13:41'),
(1107, '097222', 'Jose Dalman (Ponot)', '097222000', '0972', '09', '2025-09-08 18:13:41'),
(1108, '097223', 'Gutalac', '097223000', '0972', '09', '2025-09-08 18:13:41'),
(1109, '097224', 'Baliguian', '097224000', '0972', '09', '2025-09-08 18:13:41'),
(1110, '097225', 'Godod', '097225000', '0972', '09', '2025-09-08 18:13:41'),
(1111, '097226', 'Bacungan (Leon T. Postigo)', '097226000', '0972', '09', '2025-09-08 18:13:41'),
(1112, '097227', 'Kalawit', '097227000', '0972', '09', '2025-09-08 18:13:41'),
(1113, '097302', 'Aurora', '097302000', '0973', '09', '2025-09-08 18:13:41'),
(1114, '097303', 'Bayog', '097303000', '0973', '09', '2025-09-08 18:13:41'),
(1115, '097305', 'Dimataling', '097305000', '0973', '09', '2025-09-08 18:13:41'),
(1116, '097306', 'Dinas', '097306000', '0973', '09', '2025-09-08 18:13:41'),
(1117, '097307', 'Dumalinao', '097307000', '0973', '09', '2025-09-08 18:13:41'),
(1118, '097308', 'Dumingag', '097308000', '0973', '09', '2025-09-08 18:13:41'),
(1119, '097311', 'Kumalarang', '097311000', '0973', '09', '2025-09-08 18:13:41'),
(1120, '097312', 'Labangan', '097312000', '0973', '09', '2025-09-08 18:13:41'),
(1121, '097313', 'Lapuyan', '097313000', '0973', '09', '2025-09-08 18:13:41'),
(1122, '097315', 'Mahayag', '097315000', '0973', '09', '2025-09-08 18:13:41'),
(1123, '097317', 'Margosatubig', '097317000', '0973', '09', '2025-09-08 18:13:41'),
(1124, '097318', 'Midsalip', '097318000', '0973', '09', '2025-09-08 18:13:41'),
(1125, '097319', 'Molave', '097319000', '0973', '09', '2025-09-08 18:13:41'),
(1126, '097322', 'Pagadian City (Capital)', '097322000', '0973', '09', '2025-09-08 18:13:41'),
(1127, '097323', 'Ramon Magsaysay (Liargo)', '097323000', '0973', '09', '2025-09-08 18:13:41'),
(1128, '097324', 'San Miguel', '097324000', '0973', '09', '2025-09-08 18:13:41'),
(1129, '097325', 'San Pablo', '097325000', '0973', '09', '2025-09-08 18:13:41'),
(1130, '097327', 'Tabina', '097327000', '0973', '09', '2025-09-08 18:13:41'),
(1131, '097328', 'Tambulig', '097328000', '0973', '09', '2025-09-08 18:13:41'),
(1132, '097330', 'Tukuran', '097330000', '0973', '09', '2025-09-08 18:13:41'),
(1133, '097332', 'Zamboanga City', '097332000', '0973', '09', '2025-09-08 18:13:41'),
(1134, '097333', 'Lakewood', '097333000', '0973', '09', '2025-09-08 18:13:41'),
(1135, '097337', 'Josefina', '097337000', '0973', '09', '2025-09-08 18:13:41'),
(1136, '097338', 'Pitogo', '097338000', '0973', '09', '2025-09-08 18:13:41'),
(1137, '097340', 'Sominot (Don Mariano Marcos)', '097340000', '0973', '09', '2025-09-08 18:13:41'),
(1138, '097341', 'Vincenzo A. Sagun', '097341000', '0973', '09', '2025-09-08 18:13:41'),
(1139, '097343', 'Guipos', '097343000', '0973', '09', '2025-09-08 18:13:41'),
(1140, '097344', 'Tigbao', '097344000', '0973', '09', '2025-09-08 18:13:41'),
(1141, '098301', 'Alicia', '098301000', '0983', '09', '2025-09-08 18:13:41'),
(1142, '098302', 'Buug', '098302000', '0983', '09', '2025-09-08 18:13:41'),
(1143, '098303', 'Diplahan', '098303000', '0983', '09', '2025-09-08 18:13:41'),
(1144, '098304', 'Imelda', '098304000', '0983', '09', '2025-09-08 18:13:41'),
(1145, '098305', 'Ipil (Capital)', '098305000', '0983', '09', '2025-09-08 18:13:41'),
(1146, '098306', 'Kabasalan', '098306000', '0983', '09', '2025-09-08 18:13:41'),
(1147, '098307', 'Mabuhay', '098307000', '0983', '09', '2025-09-08 18:13:41'),
(1148, '098308', 'Malangas', '098308000', '0983', '09', '2025-09-08 18:13:41'),
(1149, '098309', 'Naga', '098309000', '0983', '09', '2025-09-08 18:13:41'),
(1150, '098310', 'Olutanga', '098310000', '0983', '09', '2025-09-08 18:13:41'),
(1151, '098311', 'Payao', '098311000', '0983', '09', '2025-09-08 18:13:41'),
(1152, '098312', 'Roseller Lim', '098312000', '0983', '09', '2025-09-08 18:13:41'),
(1153, '098313', 'Siay', '098313000', '0983', '09', '2025-09-08 18:13:41'),
(1154, '098314', 'Talusan', '098314000', '0983', '09', '2025-09-08 18:13:41'),
(1155, '098315', 'Titay', '098315000', '0983', '09', '2025-09-08 18:13:41'),
(1156, '098316', 'Tungawan', '098316000', '0983', '09', '2025-09-08 18:13:41'),
(1157, '099701', 'City Of Isabela', '099701000', '0997', '09', '2025-09-08 18:13:41'),
(1158, '101301', 'Baungon', '101301000', '1013', '10', '2025-09-08 18:13:41'),
(1159, '101302', 'Damulog', '101302000', '1013', '10', '2025-09-08 18:13:41'),
(1160, '101303', 'Dangcagan', '101303000', '1013', '10', '2025-09-08 18:13:41'),
(1161, '101304', 'Don Carlos', '101304000', '1013', '10', '2025-09-08 18:13:41'),
(1162, '101305', 'Impasug-ong', '101305000', '1013', '10', '2025-09-08 18:13:41'),
(1163, '101306', 'Kadingilan', '101306000', '1013', '10', '2025-09-08 18:13:41'),
(1164, '101307', 'Kalilangan', '101307000', '1013', '10', '2025-09-08 18:13:41'),
(1165, '101308', 'Kibawe', '101308000', '1013', '10', '2025-09-08 18:13:41'),
(1166, '101309', 'Kitaotao', '101309000', '1013', '10', '2025-09-08 18:13:41'),
(1167, '101310', 'Lantapan', '101310000', '1013', '10', '2025-09-08 18:13:41'),
(1168, '101311', 'Libona', '101311000', '1013', '10', '2025-09-08 18:13:41'),
(1169, '101312', 'City Of Malaybalay (Capital)', '101312000', '1013', '10', '2025-09-08 18:13:41'),
(1170, '101313', 'Malitbog', '101313000', '1013', '10', '2025-09-08 18:13:41'),
(1171, '101314', 'Manolo Fortich', '101314000', '1013', '10', '2025-09-08 18:13:41'),
(1172, '101315', 'Maramag', '101315000', '1013', '10', '2025-09-08 18:13:41'),
(1173, '101316', 'Pangantucan', '101316000', '1013', '10', '2025-09-08 18:13:41'),
(1174, '101317', 'Quezon', '101317000', '1013', '10', '2025-09-08 18:13:41'),
(1175, '101318', 'San Fernando', '101318000', '1013', '10', '2025-09-08 18:13:41'),
(1176, '101319', 'Sumilao', '101319000', '1013', '10', '2025-09-08 18:13:41'),
(1177, '101320', 'Talakag', '101320000', '1013', '10', '2025-09-08 18:13:41'),
(1178, '101321', 'City Of Valencia', '101321000', '1013', '10', '2025-09-08 18:13:41'),
(1179, '101322', 'Cabanglasan', '101322000', '1013', '10', '2025-09-08 18:13:41'),
(1180, '101801', 'Catarman', '101801000', '1018', '10', '2025-09-08 18:13:41'),
(1181, '101802', 'Guinsiliban', '101802000', '1018', '10', '2025-09-08 18:13:41'),
(1182, '101803', 'Mahinog', '101803000', '1018', '10', '2025-09-08 18:13:41'),
(1183, '101804', 'Mambajao (Capital)', '101804000', '1018', '10', '2025-09-08 18:13:41'),
(1184, '101805', 'Sagay', '101805000', '1018', '10', '2025-09-08 18:13:41'),
(1185, '103501', 'Bacolod', '103501000', '1035', '10', '2025-09-08 18:13:41'),
(1186, '103502', 'Baloi', '103502000', '1035', '10', '2025-09-08 18:13:41'),
(1187, '103503', 'Baroy', '103503000', '1035', '10', '2025-09-08 18:13:41'),
(1188, '103504', 'Iligan City', '103504000', '1035', '10', '2025-09-08 18:13:41'),
(1189, '103505', 'Kapatagan', '103505000', '1035', '10', '2025-09-08 18:13:41'),
(1190, '103506', 'Sultan Naga Dimaporo (Karomatan)', '103506000', '1035', '10', '2025-09-08 18:13:41'),
(1191, '103507', 'Kauswagan', '103507000', '1035', '10', '2025-09-08 18:13:41'),
(1192, '103508', 'Kolambugan', '103508000', '1035', '10', '2025-09-08 18:13:41'),
(1193, '103509', 'Lala', '103509000', '1035', '10', '2025-09-08 18:13:41'),
(1194, '103510', 'Linamon', '103510000', '1035', '10', '2025-09-08 18:13:41'),
(1195, '103511', 'Magsaysay', '103511000', '1035', '10', '2025-09-08 18:13:41'),
(1196, '103512', 'Maigo', '103512000', '1035', '10', '2025-09-08 18:13:41'),
(1197, '103513', 'Matungao', '103513000', '1035', '10', '2025-09-08 18:13:41'),
(1198, '103514', 'Munai', '103514000', '1035', '10', '2025-09-08 18:13:41'),
(1199, '103515', 'Nunungan', '103515000', '1035', '10', '2025-09-08 18:13:41'),
(1200, '103516', 'Pantao Ragat', '103516000', '1035', '10', '2025-09-08 18:13:41'),
(1201, '103517', 'Poona Piagapo', '103517000', '1035', '10', '2025-09-08 18:13:41'),
(1202, '103518', 'Salvador', '103518000', '1035', '10', '2025-09-08 18:13:41'),
(1203, '103519', 'Sapad', '103519000', '1035', '10', '2025-09-08 18:13:41'),
(1204, '103520', 'Tagoloan', '103520000', '1035', '10', '2025-09-08 18:13:41'),
(1205, '103521', 'Tangcal', '103521000', '1035', '10', '2025-09-08 18:13:41'),
(1206, '103522', 'Tubod (Capital)', '103522000', '1035', '10', '2025-09-08 18:13:41'),
(1207, '103523', 'Pantar', '103523000', '1035', '10', '2025-09-08 18:13:41'),
(1208, '104201', 'Aloran', '104201000', '1042', '10', '2025-09-08 18:13:41'),
(1209, '104202', 'Baliangao', '104202000', '1042', '10', '2025-09-08 18:13:41'),
(1210, '104203', 'Bonifacio', '104203000', '1042', '10', '2025-09-08 18:13:41'),
(1211, '104204', 'Calamba', '104204000', '1042', '10', '2025-09-08 18:13:41'),
(1212, '104205', 'Clarin', '104205000', '1042', '10', '2025-09-08 18:13:41'),
(1213, '104206', 'Concepcion', '104206000', '1042', '10', '2025-09-08 18:13:41'),
(1214, '104207', 'Jimenez', '104207000', '1042', '10', '2025-09-08 18:13:41'),
(1215, '104208', 'Lopez Jaena', '104208000', '1042', '10', '2025-09-08 18:13:41'),
(1216, '104209', 'Oroquieta City (Capital)', '104209000', '1042', '10', '2025-09-08 18:13:41'),
(1217, '104210', 'Ozamis City', '104210000', '1042', '10', '2025-09-08 18:13:41'),
(1218, '104211', 'Panaon', '104211000', '1042', '10', '2025-09-08 18:13:41'),
(1219, '104212', 'Plaridel', '104212000', '1042', '10', '2025-09-08 18:13:41'),
(1220, '104213', 'Sapang Dalaga', '104213000', '1042', '10', '2025-09-08 18:13:41'),
(1221, '104214', 'Sinacaban', '104214000', '1042', '10', '2025-09-08 18:13:41'),
(1222, '104215', 'Tangub City', '104215000', '1042', '10', '2025-09-08 18:13:41'),
(1223, '104216', 'Tudela', '104216000', '1042', '10', '2025-09-08 18:13:41'),
(1224, '104217', 'Don Victoriano Chiongbian  (Don Mariano Marcos)', '104217000', '1042', '10', '2025-09-08 18:13:41'),
(1225, '104301', 'Alubijid', '104301000', '1043', '10', '2025-09-08 18:13:41'),
(1226, '104302', 'Balingasag', '104302000', '1043', '10', '2025-09-08 18:13:41'),
(1227, '104303', 'Balingoan', '104303000', '1043', '10', '2025-09-08 18:13:41'),
(1228, '104304', 'Binuangan', '104304000', '1043', '10', '2025-09-08 18:13:41'),
(1229, '104305', 'Cagayan De Oro City (Capital)', '104305000', '1043', '10', '2025-09-08 18:13:41'),
(1230, '104306', 'Claveria', '104306000', '1043', '10', '2025-09-08 18:13:41'),
(1231, '104307', 'City Of El Salvador', '104307000', '1043', '10', '2025-09-08 18:13:41'),
(1232, '104308', 'Gingoog City', '104308000', '1043', '10', '2025-09-08 18:13:41'),
(1233, '104309', 'Gitagum', '104309000', '1043', '10', '2025-09-08 18:13:41'),
(1234, '104310', 'Initao', '104310000', '1043', '10', '2025-09-08 18:13:41'),
(1235, '104311', 'Jasaan', '104311000', '1043', '10', '2025-09-08 18:13:41'),
(1236, '104312', 'Kinoguitan', '104312000', '1043', '10', '2025-09-08 18:13:41'),
(1237, '104313', 'Lagonglong', '104313000', '1043', '10', '2025-09-08 18:13:41'),
(1238, '104314', 'Laguindingan', '104314000', '1043', '10', '2025-09-08 18:13:41'),
(1239, '104315', 'Libertad', '104315000', '1043', '10', '2025-09-08 18:13:41'),
(1240, '104316', 'Lugait', '104316000', '1043', '10', '2025-09-08 18:13:41'),
(1241, '104317', 'Magsaysay (Linugos)', '104317000', '1043', '10', '2025-09-08 18:13:41'),
(1242, '104318', 'Manticao', '104318000', '1043', '10', '2025-09-08 18:13:41'),
(1243, '104319', 'Medina', '104319000', '1043', '10', '2025-09-08 18:13:41'),
(1244, '104320', 'Naawan', '104320000', '1043', '10', '2025-09-08 18:13:41'),
(1245, '104321', 'Opol', '104321000', '1043', '10', '2025-09-08 18:13:41'),
(1246, '104322', 'Salay', '104322000', '1043', '10', '2025-09-08 18:13:41'),
(1247, '104323', 'Sugbongcogon', '104323000', '1043', '10', '2025-09-08 18:13:41'),
(1248, '104324', 'Tagoloan', '104324000', '1043', '10', '2025-09-08 18:13:41'),
(1249, '104325', 'Talisayan', '104325000', '1043', '10', '2025-09-08 18:13:41'),
(1250, '104326', 'Villanueva', '104326000', '1043', '10', '2025-09-08 18:13:41'),
(1251, '112301', 'Asuncion (Saug)', '112301000', '1123', '11', '2025-09-08 18:13:41'),
(1252, '112303', 'Carmen', '112303000', '1123', '11', '2025-09-08 18:13:41'),
(1253, '112305', 'Kapalong', '112305000', '1123', '11', '2025-09-08 18:13:41'),
(1254, '112314', 'New Corella', '112314000', '1123', '11', '2025-09-08 18:13:41'),
(1255, '112315', 'City Of Panabo', '112315000', '1123', '11', '2025-09-08 18:13:41'),
(1256, '112317', 'Island Garden City Of Samal', '112317000', '1123', '11', '2025-09-08 18:13:41'),
(1257, '112318', 'Santo Tomas', '112318000', '1123', '11', '2025-09-08 18:13:41'),
(1258, '112319', 'City Of Tagum (Capital)', '112319000', '1123', '11', '2025-09-08 18:13:41'),
(1259, '112322', 'Talaingod', '112322000', '1123', '11', '2025-09-08 18:13:41'),
(1260, '112323', 'Braulio E. Dujali', '112323000', '1123', '11', '2025-09-08 18:13:41'),
(1261, '112324', 'San Isidro', '112324000', '1123', '11', '2025-09-08 18:13:41'),
(1262, '112401', 'Bansalan', '112401000', '1124', '11', '2025-09-08 18:13:41'),
(1263, '112402', 'Davao City', '112402000', '1124', '11', '2025-09-08 18:13:41'),
(1264, '112403', 'City Of Digos (Capital)', '112403000', '1124', '11', '2025-09-08 18:13:41'),
(1265, '112404', 'Hagonoy', '112404000', '1124', '11', '2025-09-08 18:13:41'),
(1266, '112406', 'Kiblawan', '112406000', '1124', '11', '2025-09-08 18:13:41'),
(1267, '112407', 'Magsaysay', '112407000', '1124', '11', '2025-09-08 18:13:41'),
(1268, '112408', 'Malalag', '112408000', '1124', '11', '2025-09-08 18:13:41'),
(1269, '112410', 'Matanao', '112410000', '1124', '11', '2025-09-08 18:13:41'),
(1270, '112411', 'Padada', '112411000', '1124', '11', '2025-09-08 18:13:41'),
(1271, '112412', 'Santa Cruz', '112412000', '1124', '11', '2025-09-08 18:13:41'),
(1272, '112414', 'Sulop', '112414000', '1124', '11', '2025-09-08 18:13:41');
INSERT INTO `ph_cities` (`id`, `city_code`, `city_name`, `psgc_code`, `province_code`, `region_code`, `created_at`) VALUES
(1273, '112501', 'Baganga', '112501000', '1125', '11', '2025-09-08 18:13:41'),
(1274, '112502', 'Banaybanay', '112502000', '1125', '11', '2025-09-08 18:13:41'),
(1275, '112503', 'Boston', '112503000', '1125', '11', '2025-09-08 18:13:41'),
(1276, '112504', 'Caraga', '112504000', '1125', '11', '2025-09-08 18:13:41'),
(1277, '112505', 'Cateel', '112505000', '1125', '11', '2025-09-08 18:13:41'),
(1278, '112506', 'Governor Generoso', '112506000', '1125', '11', '2025-09-08 18:13:41'),
(1279, '112507', 'Lupon', '112507000', '1125', '11', '2025-09-08 18:13:41'),
(1280, '112508', 'Manay', '112508000', '1125', '11', '2025-09-08 18:13:41'),
(1281, '112509', 'City Of Mati (Capital)', '112509000', '1125', '11', '2025-09-08 18:13:41'),
(1282, '112510', 'San Isidro', '112510000', '1125', '11', '2025-09-08 18:13:41'),
(1283, '112511', 'Tarragona', '112511000', '1125', '11', '2025-09-08 18:13:41'),
(1284, '118201', 'Compostela', '118201000', '1182', '11', '2025-09-08 18:13:41'),
(1285, '118202', 'Laak (San Vicente)', '118202000', '1182', '11', '2025-09-08 18:13:41'),
(1286, '118203', 'Mabini (Doña Alicia)', '118203000', '1182', '11', '2025-09-08 18:13:41'),
(1287, '118204', 'Maco', '118204000', '1182', '11', '2025-09-08 18:13:41'),
(1288, '118205', 'Maragusan (San Mariano)', '118205000', '1182', '11', '2025-09-08 18:13:41'),
(1289, '118206', 'Mawab', '118206000', '1182', '11', '2025-09-08 18:13:41'),
(1290, '118207', 'Monkayo', '118207000', '1182', '11', '2025-09-08 18:13:41'),
(1291, '118208', 'Montevista', '118208000', '1182', '11', '2025-09-08 18:13:41'),
(1292, '118209', 'Nabunturan (Capital)', '118209000', '1182', '11', '2025-09-08 18:13:41'),
(1293, '118210', 'New Bataan', '118210000', '1182', '11', '2025-09-08 18:13:41'),
(1294, '118211', 'Pantukan', '118211000', '1182', '11', '2025-09-08 18:13:41'),
(1295, '118601', 'Don Marcelino', '118601000', '1186', '11', '2025-09-08 18:13:41'),
(1296, '118602', 'Jose Abad Santos (Trinidad)', '118602000', '1186', '11', '2025-09-08 18:13:41'),
(1297, '118603', 'Malita', '118603000', '1186', '11', '2025-09-08 18:13:41'),
(1298, '118604', 'Santa Maria', '118604000', '1186', '11', '2025-09-08 18:13:41'),
(1299, '118605', 'Sarangani', '118605000', '1186', '11', '2025-09-08 18:13:41'),
(1300, '124701', 'Alamada', '124701000', '1247', '12', '2025-09-08 18:13:41'),
(1301, '124702', 'Carmen', '124702000', '1247', '12', '2025-09-08 18:13:41'),
(1302, '124703', 'Kabacan', '124703000', '1247', '12', '2025-09-08 18:13:41'),
(1303, '124704', 'City Of Kidapawan (Capital)', '124704000', '1247', '12', '2025-09-08 18:13:41'),
(1304, '124705', 'Libungan', '124705000', '1247', '12', '2025-09-08 18:13:41'),
(1305, '124706', 'Magpet', '124706000', '1247', '12', '2025-09-08 18:13:41'),
(1306, '124707', 'Makilala', '124707000', '1247', '12', '2025-09-08 18:13:41'),
(1307, '124708', 'Matalam', '124708000', '1247', '12', '2025-09-08 18:13:41'),
(1308, '124709', 'Midsayap', '124709000', '1247', '12', '2025-09-08 18:13:41'),
(1309, '124710', 'M\'lang', '124710000', '1247', '12', '2025-09-08 18:13:41'),
(1310, '124711', 'Pigkawayan', '124711000', '1247', '12', '2025-09-08 18:13:41'),
(1311, '124712', 'Pikit', '124712000', '1247', '12', '2025-09-08 18:13:41'),
(1312, '124713', 'President Roxas', '124713000', '1247', '12', '2025-09-08 18:13:41'),
(1313, '124714', 'Tulunan', '124714000', '1247', '12', '2025-09-08 18:13:41'),
(1314, '124715', 'Antipas', '124715000', '1247', '12', '2025-09-08 18:13:41'),
(1315, '124716', 'Banisilan', '124716000', '1247', '12', '2025-09-08 18:13:41'),
(1316, '124717', 'Aleosan', '124717000', '1247', '12', '2025-09-08 18:13:41'),
(1317, '124718', 'Arakan', '124718000', '1247', '12', '2025-09-08 18:13:41'),
(1318, '126302', 'Banga', '126302000', '1263', '12', '2025-09-08 18:13:41'),
(1319, '126303', 'General Santos City (Dadiangas)', '126303000', '1263', '12', '2025-09-08 18:13:41'),
(1320, '126306', 'City Of Koronadal (Capital)', '126306000', '1263', '12', '2025-09-08 18:13:41'),
(1321, '126311', 'Norala', '126311000', '1263', '12', '2025-09-08 18:13:41'),
(1322, '126312', 'Polomolok', '126312000', '1263', '12', '2025-09-08 18:13:41'),
(1323, '126313', 'Surallah', '126313000', '1263', '12', '2025-09-08 18:13:41'),
(1324, '126314', 'Tampakan', '126314000', '1263', '12', '2025-09-08 18:13:41'),
(1325, '126315', 'Tantangan', '126315000', '1263', '12', '2025-09-08 18:13:41'),
(1326, '126316', 'T\'boli', '126316000', '1263', '12', '2025-09-08 18:13:41'),
(1327, '126317', 'Tupi', '126317000', '1263', '12', '2025-09-08 18:13:41'),
(1328, '126318', 'Santo Niño', '126318000', '1263', '12', '2025-09-08 18:13:41'),
(1329, '126319', 'Lake Sebu', '126319000', '1263', '12', '2025-09-08 18:13:41'),
(1330, '126501', 'Bagumbayan', '126501000', '1265', '12', '2025-09-08 18:13:41'),
(1331, '126502', 'Columbio', '126502000', '1265', '12', '2025-09-08 18:13:41'),
(1332, '126503', 'Esperanza', '126503000', '1265', '12', '2025-09-08 18:13:41'),
(1333, '126504', 'Isulan (Capital)', '126504000', '1265', '12', '2025-09-08 18:13:41'),
(1334, '126505', 'Kalamansig', '126505000', '1265', '12', '2025-09-08 18:13:41'),
(1335, '126506', 'Lebak', '126506000', '1265', '12', '2025-09-08 18:13:41'),
(1336, '126507', 'Lutayan', '126507000', '1265', '12', '2025-09-08 18:13:41'),
(1337, '126508', 'Lambayong (Mariano Marcos)', '126508000', '1265', '12', '2025-09-08 18:13:41'),
(1338, '126509', 'Palimbang', '126509000', '1265', '12', '2025-09-08 18:13:41'),
(1339, '126510', 'President Quirino', '126510000', '1265', '12', '2025-09-08 18:13:41'),
(1340, '126511', 'City Of Tacurong', '126511000', '1265', '12', '2025-09-08 18:13:41'),
(1341, '126512', 'Sen. Ninoy Aquino', '126512000', '1265', '12', '2025-09-08 18:13:41'),
(1342, '128001', 'Alabel (Capital)', '128001000', '1280', '12', '2025-09-08 18:13:41'),
(1343, '128002', 'Glan', '128002000', '1280', '12', '2025-09-08 18:13:41'),
(1344, '128003', 'Kiamba', '128003000', '1280', '12', '2025-09-08 18:13:41'),
(1345, '128004', 'Maasim', '128004000', '1280', '12', '2025-09-08 18:13:41'),
(1346, '128005', 'Maitum', '128005000', '1280', '12', '2025-09-08 18:13:41'),
(1347, '128006', 'Malapatan', '128006000', '1280', '12', '2025-09-08 18:13:41'),
(1348, '128007', 'Malungon', '128007000', '1280', '12', '2025-09-08 18:13:41'),
(1349, '129804', 'Cotabato City', '129804000', '1298', '12', '2025-09-08 18:13:41'),
(1350, '133901', 'Tondo I / Ii', '133901000', '1339', '13', '2025-09-08 18:13:41'),
(1351, '133902', 'Binondo', '133902000', '1339', '13', '2025-09-08 18:13:41'),
(1352, '133903', 'Quiapo', '133903000', '1339', '13', '2025-09-08 18:13:41'),
(1353, '133904', 'San Nicolas', '133904000', '1339', '13', '2025-09-08 18:13:41'),
(1354, '133905', 'Santa Cruz', '133905000', '1339', '13', '2025-09-08 18:13:41'),
(1355, '133906', 'Sampaloc', '133906000', '1339', '13', '2025-09-08 18:13:41'),
(1356, '133907', 'San Miguel', '133907000', '1339', '13', '2025-09-08 18:13:41'),
(1357, '133908', 'Ermita', '133908000', '1339', '13', '2025-09-08 18:13:41'),
(1358, '133909', 'Intramuros', '133909000', '1339', '13', '2025-09-08 18:13:41'),
(1359, '133910', 'Malate', '133910000', '1339', '13', '2025-09-08 18:13:41'),
(1360, '133911', 'Paco', '133911000', '1339', '13', '2025-09-08 18:13:41'),
(1361, '133912', 'Pandacan', '133912000', '1339', '13', '2025-09-08 18:13:41'),
(1362, '133913', 'Port Area', '133913000', '1339', '13', '2025-09-08 18:13:41'),
(1363, '133914', 'Santa Ana', '133914000', '1339', '13', '2025-09-08 18:13:41'),
(1364, '137401', 'City Of Mandaluyong', '137401000', '1374', '13', '2025-09-08 18:13:41'),
(1365, '137402', 'City Of Marikina', '137402000', '1374', '13', '2025-09-08 18:13:41'),
(1366, '137403', 'City Of Pasig', '137403000', '1374', '13', '2025-09-08 18:13:41'),
(1367, '137404', 'Quezon City', '137404000', '1374', '13', '2025-09-08 18:13:41'),
(1368, '137405', 'City Of San Juan', '137405000', '1374', '13', '2025-09-08 18:13:41'),
(1369, '137501', 'Caloocan City', '137501000', '1375', '13', '2025-09-08 18:13:41'),
(1370, '137502', 'City Of Malabon', '137502000', '1375', '13', '2025-09-08 18:13:41'),
(1371, '137503', 'City Of Navotas', '137503000', '1375', '13', '2025-09-08 18:13:41'),
(1372, '137504', 'City Of Valenzuela', '137504000', '1375', '13', '2025-09-08 18:13:41'),
(1373, '137601', 'City Of Las Piñas', '137601000', '1376', '13', '2025-09-08 18:13:41'),
(1374, '137602', 'City Of Makati', '137602000', '1376', '13', '2025-09-08 18:13:41'),
(1375, '137603', 'City Of Muntinlupa', '137603000', '1376', '13', '2025-09-08 18:13:41'),
(1376, '137604', 'City Of Parañaque', '137604000', '1376', '13', '2025-09-08 18:13:41'),
(1377, '137605', 'Pasay City', '137605000', '1376', '13', '2025-09-08 18:13:41'),
(1378, '137606', 'Pateros', '137606000', '1376', '13', '2025-09-08 18:13:41'),
(1379, '137607', 'Taguig City', '137607000', '1376', '13', '2025-09-08 18:13:41'),
(1380, '140101', 'Bangued (Capital)', '140101000', '1401', '14', '2025-09-08 18:13:41'),
(1381, '140102', 'Boliney', '140102000', '1401', '14', '2025-09-08 18:13:41'),
(1382, '140103', 'Bucay', '140103000', '1401', '14', '2025-09-08 18:13:41'),
(1383, '140104', 'Bucloc', '140104000', '1401', '14', '2025-09-08 18:13:41'),
(1384, '140105', 'Daguioman', '140105000', '1401', '14', '2025-09-08 18:13:41'),
(1385, '140106', 'Danglas', '140106000', '1401', '14', '2025-09-08 18:13:41'),
(1386, '140107', 'Dolores', '140107000', '1401', '14', '2025-09-08 18:13:41'),
(1387, '140108', 'La Paz', '140108000', '1401', '14', '2025-09-08 18:13:41'),
(1388, '140109', 'Lacub', '140109000', '1401', '14', '2025-09-08 18:13:41'),
(1389, '140110', 'Lagangilang', '140110000', '1401', '14', '2025-09-08 18:13:41'),
(1390, '140111', 'Lagayan', '140111000', '1401', '14', '2025-09-08 18:13:41'),
(1391, '140112', 'Langiden', '140112000', '1401', '14', '2025-09-08 18:13:41'),
(1392, '140113', 'Licuan-baay (Licuan)', '140113000', '1401', '14', '2025-09-08 18:13:41'),
(1393, '140114', 'Luba', '140114000', '1401', '14', '2025-09-08 18:13:41'),
(1394, '140115', 'Malibcong', '140115000', '1401', '14', '2025-09-08 18:13:41'),
(1395, '140116', 'Manabo', '140116000', '1401', '14', '2025-09-08 18:13:41'),
(1396, '140117', 'Peñarrubia', '140117000', '1401', '14', '2025-09-08 18:13:41'),
(1397, '140118', 'Pidigan', '140118000', '1401', '14', '2025-09-08 18:13:41'),
(1398, '140119', 'Pilar', '140119000', '1401', '14', '2025-09-08 18:13:41'),
(1399, '140120', 'Sallapadan', '140120000', '1401', '14', '2025-09-08 18:13:41'),
(1400, '140121', 'San Isidro', '140121000', '1401', '14', '2025-09-08 18:13:41'),
(1401, '140122', 'San Juan', '140122000', '1401', '14', '2025-09-08 18:13:41'),
(1402, '140123', 'San Quintin', '140123000', '1401', '14', '2025-09-08 18:13:41'),
(1403, '140124', 'Tayum', '140124000', '1401', '14', '2025-09-08 18:13:41'),
(1404, '140125', 'Tineg', '140125000', '1401', '14', '2025-09-08 18:13:41'),
(1405, '140126', 'Tubo', '140126000', '1401', '14', '2025-09-08 18:13:41'),
(1406, '140127', 'Villaviciosa', '140127000', '1401', '14', '2025-09-08 18:13:41'),
(1407, '141101', 'Atok', '141101000', '1411', '14', '2025-09-08 18:13:41'),
(1408, '141102', 'Baguio City', '141102000', '1411', '14', '2025-09-08 18:13:41'),
(1409, '141103', 'Bakun', '141103000', '1411', '14', '2025-09-08 18:13:41'),
(1410, '141104', 'Bokod', '141104000', '1411', '14', '2025-09-08 18:13:41'),
(1411, '141105', 'Buguias', '141105000', '1411', '14', '2025-09-08 18:13:41'),
(1412, '141106', 'Itogon', '141106000', '1411', '14', '2025-09-08 18:13:41'),
(1413, '141107', 'Kabayan', '141107000', '1411', '14', '2025-09-08 18:13:41'),
(1414, '141108', 'Kapangan', '141108000', '1411', '14', '2025-09-08 18:13:41'),
(1415, '141109', 'Kibungan', '141109000', '1411', '14', '2025-09-08 18:13:41'),
(1416, '141110', 'La Trinidad (Capital)', '141110000', '1411', '14', '2025-09-08 18:13:41'),
(1417, '141111', 'Mankayan', '141111000', '1411', '14', '2025-09-08 18:13:41'),
(1418, '141112', 'Sablan', '141112000', '1411', '14', '2025-09-08 18:13:41'),
(1419, '141113', 'Tuba', '141113000', '1411', '14', '2025-09-08 18:13:41'),
(1420, '141114', 'Tublay', '141114000', '1411', '14', '2025-09-08 18:13:41'),
(1421, '142701', 'Banaue', '142701000', '1427', '14', '2025-09-08 18:13:41'),
(1422, '142702', 'Hungduan', '142702000', '1427', '14', '2025-09-08 18:13:41'),
(1423, '142703', 'Kiangan', '142703000', '1427', '14', '2025-09-08 18:13:41'),
(1424, '142704', 'Lagawe (Capital)', '142704000', '1427', '14', '2025-09-08 18:13:41'),
(1425, '142705', 'Lamut', '142705000', '1427', '14', '2025-09-08 18:13:41'),
(1426, '142706', 'Mayoyao', '142706000', '1427', '14', '2025-09-08 18:13:41'),
(1427, '142707', 'Alfonso Lista (Potia)', '142707000', '1427', '14', '2025-09-08 18:13:41'),
(1428, '142708', 'Aguinaldo', '142708000', '1427', '14', '2025-09-08 18:13:41'),
(1429, '142709', 'Hingyon', '142709000', '1427', '14', '2025-09-08 18:13:41'),
(1430, '142710', 'Tinoc', '142710000', '1427', '14', '2025-09-08 18:13:41'),
(1431, '142711', 'Asipulo', '142711000', '1427', '14', '2025-09-08 18:13:41'),
(1432, '143201', 'Balbalan', '143201000', '1432', '14', '2025-09-08 18:13:41'),
(1433, '143206', 'Lubuagan', '143206000', '1432', '14', '2025-09-08 18:13:41'),
(1434, '143208', 'Pasil', '143208000', '1432', '14', '2025-09-08 18:13:41'),
(1435, '143209', 'Pinukpuk', '143209000', '1432', '14', '2025-09-08 18:13:41'),
(1436, '143211', 'Rizal (Liwan)', '143211000', '1432', '14', '2025-09-08 18:13:41'),
(1437, '143213', 'City Of Tabuk (Capital)', '143213000', '1432', '14', '2025-09-08 18:13:41'),
(1438, '143214', 'Tanudan', '143214000', '1432', '14', '2025-09-08 18:13:41'),
(1439, '143215', 'Tinglayan', '143215000', '1432', '14', '2025-09-08 18:13:41'),
(1440, '144401', 'Barlig', '144401000', '1444', '14', '2025-09-08 18:13:41'),
(1441, '144402', 'Bauko', '144402000', '1444', '14', '2025-09-08 18:13:41'),
(1442, '144403', 'Besao', '144403000', '1444', '14', '2025-09-08 18:13:41'),
(1443, '144404', 'Bontoc (Capital)', '144404000', '1444', '14', '2025-09-08 18:13:41'),
(1444, '144405', 'Natonin', '144405000', '1444', '14', '2025-09-08 18:13:41'),
(1445, '144406', 'Paracelis', '144406000', '1444', '14', '2025-09-08 18:13:41'),
(1446, '144407', 'Sabangan', '144407000', '1444', '14', '2025-09-08 18:13:41'),
(1447, '144408', 'Sadanga', '144408000', '1444', '14', '2025-09-08 18:13:41'),
(1448, '144409', 'Sagada', '144409000', '1444', '14', '2025-09-08 18:13:41'),
(1449, '144410', 'Tadian', '144410000', '1444', '14', '2025-09-08 18:13:41'),
(1450, '148101', 'Calanasan (Bayag)', '148101000', '1481', '14', '2025-09-08 18:13:41'),
(1451, '148102', 'Conner', '148102000', '1481', '14', '2025-09-08 18:13:41'),
(1452, '148103', 'Flora', '148103000', '1481', '14', '2025-09-08 18:13:41'),
(1453, '148104', 'Kabugao (Capital)', '148104000', '1481', '14', '2025-09-08 18:13:41'),
(1454, '148105', 'Luna', '148105000', '1481', '14', '2025-09-08 18:13:41'),
(1455, '148106', 'Pudtol', '148106000', '1481', '14', '2025-09-08 18:13:41'),
(1456, '148107', 'Santa Marcela', '148107000', '1481', '14', '2025-09-08 18:13:41'),
(1457, '150702', 'City Of Lamitan', '150702000', '1507', '15', '2025-09-08 18:13:41'),
(1458, '150703', 'Lantawan', '150703000', '1507', '15', '2025-09-08 18:13:41'),
(1459, '150704', 'Maluso', '150704000', '1507', '15', '2025-09-08 18:13:41'),
(1460, '150705', 'Sumisip', '150705000', '1507', '15', '2025-09-08 18:13:41'),
(1461, '150706', 'Tipo-tipo', '150706000', '1507', '15', '2025-09-08 18:13:41'),
(1462, '150707', 'Tuburan', '150707000', '1507', '15', '2025-09-08 18:13:41'),
(1463, '150708', 'Akbar', '150708000', '1507', '15', '2025-09-08 18:13:41'),
(1464, '150709', 'Al-barka', '150709000', '1507', '15', '2025-09-08 18:13:41'),
(1465, '150710', 'Hadji Mohammad Ajul', '150710000', '1507', '15', '2025-09-08 18:13:41'),
(1466, '150711', 'Ungkaya Pukan', '150711000', '1507', '15', '2025-09-08 18:13:41'),
(1467, '150712', 'Hadji Muhtamad', '150712000', '1507', '15', '2025-09-08 18:13:41'),
(1468, '150713', 'Tabuan-lasa', '150713000', '1507', '15', '2025-09-08 18:13:41'),
(1469, '153601', 'Bacolod-kalawi (Bacolod Grande)', '153601000', '1536', '15', '2025-09-08 18:13:41'),
(1470, '153602', 'Balabagan', '153602000', '1536', '15', '2025-09-08 18:13:41'),
(1471, '153603', 'Balindong (Watu)', '153603000', '1536', '15', '2025-09-08 18:13:41'),
(1472, '153604', 'Bayang', '153604000', '1536', '15', '2025-09-08 18:13:41'),
(1473, '153605', 'Binidayan', '153605000', '1536', '15', '2025-09-08 18:13:41'),
(1474, '153606', 'Bubong', '153606000', '1536', '15', '2025-09-08 18:13:41'),
(1475, '153607', 'Butig', '153607000', '1536', '15', '2025-09-08 18:13:41'),
(1476, '153609', 'Ganassi', '153609000', '1536', '15', '2025-09-08 18:13:41'),
(1477, '153610', 'Kapai', '153610000', '1536', '15', '2025-09-08 18:13:41'),
(1478, '153611', 'Lumba-bayabao (Maguing)', '153611000', '1536', '15', '2025-09-08 18:13:41'),
(1479, '153612', 'Lumbatan', '153612000', '1536', '15', '2025-09-08 18:13:41'),
(1480, '153613', 'Madalum', '153613000', '1536', '15', '2025-09-08 18:13:41'),
(1481, '153614', 'Madamba', '153614000', '1536', '15', '2025-09-08 18:13:41'),
(1482, '153615', 'Malabang', '153615000', '1536', '15', '2025-09-08 18:13:41'),
(1483, '153616', 'Marantao', '153616000', '1536', '15', '2025-09-08 18:13:41'),
(1484, '153617', 'Marawi City (Capital)', '153617000', '1536', '15', '2025-09-08 18:13:41'),
(1485, '153618', 'Masiu', '153618000', '1536', '15', '2025-09-08 18:13:41'),
(1486, '153619', 'Mulondo', '153619000', '1536', '15', '2025-09-08 18:13:41'),
(1487, '153620', 'Pagayawan (Tatarikan)', '153620000', '1536', '15', '2025-09-08 18:13:41'),
(1488, '153621', 'Piagapo', '153621000', '1536', '15', '2025-09-08 18:13:41'),
(1489, '153622', 'Poona Bayabao (Gata)', '153622000', '1536', '15', '2025-09-08 18:13:41'),
(1490, '153623', 'Pualas', '153623000', '1536', '15', '2025-09-08 18:13:41'),
(1491, '153624', 'Ditsaan-ramain', '153624000', '1536', '15', '2025-09-08 18:13:41'),
(1492, '153625', 'Saguiaran', '153625000', '1536', '15', '2025-09-08 18:13:41'),
(1493, '153626', 'Tamparan', '153626000', '1536', '15', '2025-09-08 18:13:41'),
(1494, '153627', 'Taraka', '153627000', '1536', '15', '2025-09-08 18:13:41'),
(1495, '153628', 'Tubaran', '153628000', '1536', '15', '2025-09-08 18:13:41'),
(1496, '153629', 'Tugaya', '153629000', '1536', '15', '2025-09-08 18:13:41'),
(1497, '153630', 'Wao', '153630000', '1536', '15', '2025-09-08 18:13:41'),
(1498, '153631', 'Marogong', '153631000', '1536', '15', '2025-09-08 18:13:41'),
(1499, '153632', 'Calanogas', '153632000', '1536', '15', '2025-09-08 18:13:41'),
(1500, '153633', 'Buadiposo-buntong', '153633000', '1536', '15', '2025-09-08 18:13:41'),
(1501, '153634', 'Maguing', '153634000', '1536', '15', '2025-09-08 18:13:41'),
(1502, '153635', 'Picong (Sultan Gumander)', '153635000', '1536', '15', '2025-09-08 18:13:41'),
(1503, '153636', 'Lumbayanague', '153636000', '1536', '15', '2025-09-08 18:13:41'),
(1504, '153637', 'Bumbaran', '153637000', '1536', '15', '2025-09-08 18:13:41'),
(1505, '153638', 'Tagoloan Ii', '153638000', '1536', '15', '2025-09-08 18:13:41'),
(1506, '153639', 'Kapatagan', '153639000', '1536', '15', '2025-09-08 18:13:41'),
(1507, '153640', 'Sultan Dumalondong', '153640000', '1536', '15', '2025-09-08 18:13:41'),
(1508, '153641', 'Lumbaca-unayan', '153641000', '1536', '15', '2025-09-08 18:13:41'),
(1509, '153801', 'Ampatuan', '153801000', '1538', '15', '2025-09-08 18:13:41'),
(1510, '153802', 'Buldon', '153802000', '1538', '15', '2025-09-08 18:13:41'),
(1511, '153803', 'Buluan', '153803000', '1538', '15', '2025-09-08 18:13:41'),
(1512, '153805', 'Datu Paglas', '153805000', '1538', '15', '2025-09-08 18:13:41'),
(1513, '153806', 'Datu Piang', '153806000', '1538', '15', '2025-09-08 18:13:41'),
(1514, '153807', 'Datu Odin Sinsuat (Dinaig)', '153807000', '1538', '15', '2025-09-08 18:13:41'),
(1515, '153808', 'Shariff Aguak (Maganoy) (Capital)', '153808000', '1538', '15', '2025-09-08 18:13:41'),
(1516, '153809', 'Matanog', '153809000', '1538', '15', '2025-09-08 18:13:41'),
(1517, '153810', 'Pagalungan', '153810000', '1538', '15', '2025-09-08 18:13:41'),
(1518, '153811', 'Parang', '153811000', '1538', '15', '2025-09-08 18:13:41'),
(1519, '153812', 'Sultan Kudarat (Nuling)', '153812000', '1538', '15', '2025-09-08 18:13:41'),
(1520, '153813', 'Sultan Sa Barongis (Lambayong)', '153813000', '1538', '15', '2025-09-08 18:13:41'),
(1521, '153814', 'Kabuntalan (Tumbao)', '153814000', '1538', '15', '2025-09-08 18:13:41'),
(1522, '153815', 'Upi', '153815000', '1538', '15', '2025-09-08 18:13:41'),
(1523, '153816', 'Talayan', '153816000', '1538', '15', '2025-09-08 18:13:41'),
(1524, '153817', 'South Upi', '153817000', '1538', '15', '2025-09-08 18:13:41'),
(1525, '153818', 'Barira', '153818000', '1538', '15', '2025-09-08 18:13:41'),
(1526, '153819', 'Gen. S. K. Pendatun', '153819000', '1538', '15', '2025-09-08 18:13:41'),
(1527, '153820', 'Mamasapano', '153820000', '1538', '15', '2025-09-08 18:13:41'),
(1528, '153821', 'Talitay', '153821000', '1538', '15', '2025-09-08 18:13:41'),
(1529, '153822', 'Pagagawan', '153822000', '1538', '15', '2025-09-08 18:13:41'),
(1530, '153823', 'Paglat', '153823000', '1538', '15', '2025-09-08 18:13:41'),
(1531, '153824', 'Sultan Mastura', '153824000', '1538', '15', '2025-09-08 18:13:41'),
(1532, '153825', 'Guindulungan', '153825000', '1538', '15', '2025-09-08 18:13:41'),
(1533, '153826', 'Datu Saudi-ampatuan', '153826000', '1538', '15', '2025-09-08 18:13:41'),
(1534, '153827', 'Datu Unsay', '153827000', '1538', '15', '2025-09-08 18:13:41'),
(1535, '153828', 'Datu Abdullah Sangki', '153828000', '1538', '15', '2025-09-08 18:13:41'),
(1536, '153829', 'Rajah Buayan', '153829000', '1538', '15', '2025-09-08 18:13:41'),
(1537, '153830', 'Datu Blah T. Sinsuat', '153830000', '1538', '15', '2025-09-08 18:13:41'),
(1538, '153831', 'Datu Anggal Midtimbang', '153831000', '1538', '15', '2025-09-08 18:13:41'),
(1539, '153832', 'Mangudadatu', '153832000', '1538', '15', '2025-09-08 18:13:41'),
(1540, '153833', 'Pandag', '153833000', '1538', '15', '2025-09-08 18:13:41'),
(1541, '153834', 'Northern Kabuntalan', '153834000', '1538', '15', '2025-09-08 18:13:41'),
(1542, '153835', 'Datu Hoffer Ampatuan', '153835000', '1538', '15', '2025-09-08 18:13:41'),
(1543, '153836', 'Datu Salibo', '153836000', '1538', '15', '2025-09-08 18:13:41'),
(1544, '153837', 'Shariff Saydona Mustapha', '153837000', '1538', '15', '2025-09-08 18:13:41'),
(1545, '156601', 'Indanan', '156601000', '1566', '15', '2025-09-08 18:13:41'),
(1546, '156602', 'Jolo (Capital)', '156602000', '1566', '15', '2025-09-08 18:13:41'),
(1547, '156603', 'Kalingalan Caluang', '156603000', '1566', '15', '2025-09-08 18:13:41'),
(1548, '156604', 'Luuk', '156604000', '1566', '15', '2025-09-08 18:13:41'),
(1549, '156605', 'Maimbung', '156605000', '1566', '15', '2025-09-08 18:13:41'),
(1550, '156606', 'Hadji Panglima Tahil (Marunggas)', '156606000', '1566', '15', '2025-09-08 18:13:41'),
(1551, '156607', 'Old Panamao', '156607000', '1566', '15', '2025-09-08 18:13:41'),
(1552, '156608', 'Pangutaran', '156608000', '1566', '15', '2025-09-08 18:13:41'),
(1553, '156609', 'Parang', '156609000', '1566', '15', '2025-09-08 18:13:41'),
(1554, '156610', 'Pata', '156610000', '1566', '15', '2025-09-08 18:13:41'),
(1555, '156611', 'Patikul', '156611000', '1566', '15', '2025-09-08 18:13:41'),
(1556, '156612', 'Siasi', '156612000', '1566', '15', '2025-09-08 18:13:41'),
(1557, '156613', 'Talipao', '156613000', '1566', '15', '2025-09-08 18:13:41'),
(1558, '156614', 'Tapul', '156614000', '1566', '15', '2025-09-08 18:13:41'),
(1559, '156615', 'Tongkil', '156615000', '1566', '15', '2025-09-08 18:13:41'),
(1560, '156616', 'Panglima Estino (New Panamao)', '156616000', '1566', '15', '2025-09-08 18:13:41'),
(1561, '156617', 'Lugus', '156617000', '1566', '15', '2025-09-08 18:13:41'),
(1562, '156618', 'Pandami', '156618000', '1566', '15', '2025-09-08 18:13:41'),
(1563, '156619', 'Omar', '156619000', '1566', '15', '2025-09-08 18:13:41'),
(1564, '157001', 'Panglima Sugala (Balimbing)', '157001000', '1570', '15', '2025-09-08 18:13:41'),
(1565, '157002', 'Bongao (Capital)', '157002000', '1570', '15', '2025-09-08 18:13:41'),
(1566, '157003', 'Mapun (Cagayan De Tawi-tawi)', '157003000', '1570', '15', '2025-09-08 18:13:41'),
(1567, '157004', 'Simunul', '157004000', '1570', '15', '2025-09-08 18:13:41'),
(1568, '157005', 'Sitangkai', '157005000', '1570', '15', '2025-09-08 18:13:41'),
(1569, '157006', 'South Ubian', '157006000', '1570', '15', '2025-09-08 18:13:41'),
(1570, '157007', 'Tandubas', '157007000', '1570', '15', '2025-09-08 18:13:41'),
(1571, '157008', 'Turtle Islands', '157008000', '1570', '15', '2025-09-08 18:13:41'),
(1572, '157009', 'Languyan', '157009000', '1570', '15', '2025-09-08 18:13:41'),
(1573, '157010', 'Sapa-sapa', '157010000', '1570', '15', '2025-09-08 18:13:41'),
(1574, '157011', 'Sibutu', '157011000', '1570', '15', '2025-09-08 18:13:41'),
(1575, '160201', 'Buenavista', '160201000', '1602', '16', '2025-09-08 18:13:41'),
(1576, '160202', 'Butuan City (Capital)', '160202000', '1602', '16', '2025-09-08 18:13:41'),
(1577, '160203', 'City Of Cabadbaran', '160203000', '1602', '16', '2025-09-08 18:13:41'),
(1578, '160204', 'Carmen', '160204000', '1602', '16', '2025-09-08 18:13:41'),
(1579, '160205', 'Jabonga', '160205000', '1602', '16', '2025-09-08 18:13:41'),
(1580, '160206', 'Kitcharao', '160206000', '1602', '16', '2025-09-08 18:13:41'),
(1581, '160207', 'Las Nieves', '160207000', '1602', '16', '2025-09-08 18:13:41'),
(1582, '160208', 'Magallanes', '160208000', '1602', '16', '2025-09-08 18:13:41'),
(1583, '160209', 'Nasipit', '160209000', '1602', '16', '2025-09-08 18:13:41'),
(1584, '160210', 'Santiago', '160210000', '1602', '16', '2025-09-08 18:13:41'),
(1585, '160211', 'Tubay', '160211000', '1602', '16', '2025-09-08 18:13:41'),
(1586, '160212', 'Remedios T. Romualdez', '160212000', '1602', '16', '2025-09-08 18:13:41'),
(1587, '160301', 'City Of Bayugan', '160301000', '1603', '16', '2025-09-08 18:13:41'),
(1588, '160302', 'Bunawan', '160302000', '1603', '16', '2025-09-08 18:13:41'),
(1589, '160303', 'Esperanza', '160303000', '1603', '16', '2025-09-08 18:13:41'),
(1590, '160304', 'La Paz', '160304000', '1603', '16', '2025-09-08 18:13:41'),
(1591, '160305', 'Loreto', '160305000', '1603', '16', '2025-09-08 18:13:41'),
(1592, '160306', 'Prosperidad (Capital)', '160306000', '1603', '16', '2025-09-08 18:13:41'),
(1593, '160307', 'Rosario', '160307000', '1603', '16', '2025-09-08 18:13:41'),
(1594, '160308', 'San Francisco', '160308000', '1603', '16', '2025-09-08 18:13:41'),
(1595, '160309', 'San Luis', '160309000', '1603', '16', '2025-09-08 18:13:41'),
(1596, '160310', 'Santa Josefa', '160310000', '1603', '16', '2025-09-08 18:13:41'),
(1597, '160311', 'Talacogon', '160311000', '1603', '16', '2025-09-08 18:13:41'),
(1598, '160312', 'Trento', '160312000', '1603', '16', '2025-09-08 18:13:41'),
(1599, '160313', 'Veruela', '160313000', '1603', '16', '2025-09-08 18:13:41'),
(1600, '160314', 'Sibagat', '160314000', '1603', '16', '2025-09-08 18:13:41'),
(1601, '166701', 'Alegria', '166701000', '1667', '16', '2025-09-08 18:13:41'),
(1602, '166702', 'Bacuag', '166702000', '1667', '16', '2025-09-08 18:13:41'),
(1603, '166704', 'Burgos', '166704000', '1667', '16', '2025-09-08 18:13:41'),
(1604, '166706', 'Claver', '166706000', '1667', '16', '2025-09-08 18:13:41'),
(1605, '166707', 'Dapa', '166707000', '1667', '16', '2025-09-08 18:13:41'),
(1606, '166708', 'Del Carmen', '166708000', '1667', '16', '2025-09-08 18:13:41'),
(1607, '166710', 'General Luna', '166710000', '1667', '16', '2025-09-08 18:13:41'),
(1608, '166711', 'Gigaquit', '166711000', '1667', '16', '2025-09-08 18:13:41'),
(1609, '166714', 'Mainit', '166714000', '1667', '16', '2025-09-08 18:13:41'),
(1610, '166715', 'Malimono', '166715000', '1667', '16', '2025-09-08 18:13:41'),
(1611, '166716', 'Pilar', '166716000', '1667', '16', '2025-09-08 18:13:41'),
(1612, '166717', 'Placer', '166717000', '1667', '16', '2025-09-08 18:13:41'),
(1613, '166718', 'San Benito', '166718000', '1667', '16', '2025-09-08 18:13:41'),
(1614, '166719', 'San Francisco (Anao-aon)', '166719000', '1667', '16', '2025-09-08 18:13:41'),
(1615, '166720', 'San Isidro', '166720000', '1667', '16', '2025-09-08 18:13:41'),
(1616, '166721', 'Santa Monica (Sapao)', '166721000', '1667', '16', '2025-09-08 18:13:41'),
(1617, '166722', 'Sison', '166722000', '1667', '16', '2025-09-08 18:13:41'),
(1618, '166723', 'Socorro', '166723000', '1667', '16', '2025-09-08 18:13:41'),
(1619, '166724', 'Surigao City (Capital)', '166724000', '1667', '16', '2025-09-08 18:13:41'),
(1620, '166725', 'Tagana-an', '166725000', '1667', '16', '2025-09-08 18:13:41'),
(1621, '166727', 'Tubod', '166727000', '1667', '16', '2025-09-08 18:13:41'),
(1622, '166801', 'Barobo', '166801000', '1668', '16', '2025-09-08 18:13:41'),
(1623, '166802', 'Bayabas', '166802000', '1668', '16', '2025-09-08 18:13:41'),
(1624, '166803', 'City Of Bislig', '166803000', '1668', '16', '2025-09-08 18:13:41'),
(1625, '166804', 'Cagwait', '166804000', '1668', '16', '2025-09-08 18:13:41'),
(1626, '166805', 'Cantilan', '166805000', '1668', '16', '2025-09-08 18:13:41'),
(1627, '166806', 'Carmen', '166806000', '1668', '16', '2025-09-08 18:13:41'),
(1628, '166807', 'Carrascal', '166807000', '1668', '16', '2025-09-08 18:13:41'),
(1629, '166808', 'Cortes', '166808000', '1668', '16', '2025-09-08 18:13:41'),
(1630, '166809', 'Hinatuan', '166809000', '1668', '16', '2025-09-08 18:13:41'),
(1631, '166810', 'Lanuza', '166810000', '1668', '16', '2025-09-08 18:13:41'),
(1632, '166811', 'Lianga', '166811000', '1668', '16', '2025-09-08 18:13:41'),
(1633, '166812', 'Lingig', '166812000', '1668', '16', '2025-09-08 18:13:41'),
(1634, '166813', 'Madrid', '166813000', '1668', '16', '2025-09-08 18:13:41'),
(1635, '166814', 'Marihatag', '166814000', '1668', '16', '2025-09-08 18:13:41'),
(1636, '166815', 'San Agustin', '166815000', '1668', '16', '2025-09-08 18:13:41'),
(1637, '166816', 'San Miguel', '166816000', '1668', '16', '2025-09-08 18:13:41'),
(1638, '166817', 'Tagbina', '166817000', '1668', '16', '2025-09-08 18:13:42'),
(1639, '166818', 'Tago', '166818000', '1668', '16', '2025-09-08 18:13:42'),
(1640, '166819', 'City Of Tandag (Capital)', '166819000', '1668', '16', '2025-09-08 18:13:42'),
(1641, '168501', 'Basilisa (Rizal)', '168501000', '1685', '16', '2025-09-08 18:13:42'),
(1642, '168502', 'Cagdianao', '168502000', '1685', '16', '2025-09-08 18:13:42'),
(1643, '168503', 'Dinagat', '168503000', '1685', '16', '2025-09-08 18:13:42'),
(1644, '168504', 'Libjo (Albor)', '168504000', '1685', '16', '2025-09-08 18:13:42'),
(1645, '168505', 'Loreto', '168505000', '1685', '16', '2025-09-08 18:13:42'),
(1646, '168506', 'San Jose (Capital)', '168506000', '1685', '16', '2025-09-08 18:13:42'),
(1647, '168507', 'Tubajon', '168507000', '1685', '16', '2025-09-08 18:13:42');

-- --------------------------------------------------------

--
-- Table structure for table `ph_provinces`
--

CREATE TABLE `ph_provinces` (
  `id` int(11) NOT NULL,
  `province_code` varchar(20) NOT NULL,
  `province_name` varchar(255) NOT NULL,
  `psgc_code` varchar(20) NOT NULL,
  `region_code` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ph_provinces`
--

INSERT INTO `ph_provinces` (`id`, `province_code`, `province_name`, `psgc_code`, `region_code`, `created_at`) VALUES
(1, '0128', 'Ilocos Norte', '012800000', '01', '2025-09-08 18:13:39'),
(2, '0129', 'Ilocos Sur', '012900000', '01', '2025-09-08 18:13:39'),
(3, '0133', 'La Union', '013300000', '01', '2025-09-08 18:13:39'),
(4, '0155', 'Pangasinan', '015500000', '01', '2025-09-08 18:13:39'),
(5, '0209', 'Batanes', '020900000', '02', '2025-09-08 18:13:39'),
(6, '0215', 'Cagayan', '021500000', '02', '2025-09-08 18:13:39'),
(7, '0231', 'Isabela', '023100000', '02', '2025-09-08 18:13:39'),
(8, '0250', 'Nueva Vizcaya', '025000000', '02', '2025-09-08 18:13:39'),
(9, '0257', 'Quirino', '025700000', '02', '2025-09-08 18:13:39'),
(10, '0308', 'Bataan', '030800000', '03', '2025-09-08 18:13:39'),
(11, '0314', 'Bulacan', '031400000', '03', '2025-09-08 18:13:39'),
(12, '0349', 'Nueva Ecija', '034900000', '03', '2025-09-08 18:13:39'),
(13, '0354', 'Pampanga', '035400000', '03', '2025-09-08 18:13:39'),
(14, '0369', 'Tarlac', '036900000', '03', '2025-09-08 18:13:39'),
(15, '0371', 'Zambales', '037100000', '03', '2025-09-08 18:13:39'),
(16, '0377', 'Aurora', '037700000', '03', '2025-09-08 18:13:39'),
(17, '0410', 'Batangas', '041000000', '04', '2025-09-08 18:13:39'),
(18, '0421', 'Cavite', '042100000', '04', '2025-09-08 18:13:39'),
(19, '0434', 'Laguna', '043400000', '04', '2025-09-08 18:13:39'),
(20, '0456', 'Quezon', '045600000', '04', '2025-09-08 18:13:39'),
(21, '0458', 'Rizal', '045800000', '04', '2025-09-08 18:13:39'),
(22, '1740', 'Marinduque', '174000000', '17', '2025-09-08 18:13:39'),
(23, '1751', 'Occidental Mindoro', '175100000', '17', '2025-09-08 18:13:39'),
(24, '1752', 'Oriental Mindoro', '175200000', '17', '2025-09-08 18:13:39'),
(25, '1753', 'Palawan', '175300000', '17', '2025-09-08 18:13:39'),
(26, '1759', 'Romblon', '175900000', '17', '2025-09-08 18:13:39'),
(27, '0505', 'Albay', '050500000', '05', '2025-09-08 18:13:39'),
(28, '0516', 'Camarines Norte', '051600000', '05', '2025-09-08 18:13:39'),
(29, '0517', 'Camarines Sur', '051700000', '05', '2025-09-08 18:13:39'),
(30, '0520', 'Catanduanes', '052000000', '05', '2025-09-08 18:13:39'),
(31, '0541', 'Masbate', '054100000', '05', '2025-09-08 18:13:39'),
(32, '0562', 'Sorsogon', '056200000', '05', '2025-09-08 18:13:39'),
(33, '0604', 'Aklan', '060400000', '06', '2025-09-08 18:13:39'),
(34, '0606', 'Antique', '060600000', '06', '2025-09-08 18:13:39'),
(35, '0619', 'Capiz', '061900000', '06', '2025-09-08 18:13:39'),
(36, '0630', 'Iloilo', '063000000', '06', '2025-09-08 18:13:39'),
(37, '0645', 'Negros Occidental', '064500000', '06', '2025-09-08 18:13:39'),
(38, '0679', 'Guimaras', '067900000', '06', '2025-09-08 18:13:39'),
(39, '0712', 'Bohol', '071200000', '07', '2025-09-08 18:13:39'),
(40, '0722', 'Cebu', '072200000', '07', '2025-09-08 18:13:39'),
(41, '0746', 'Negros Oriental', '074600000', '07', '2025-09-08 18:13:39'),
(42, '0761', 'Siquijor', '076100000', '07', '2025-09-08 18:13:39'),
(43, '0826', 'Eastern Samar', '082600000', '08', '2025-09-08 18:13:39'),
(44, '0837', 'Leyte', '083700000', '08', '2025-09-08 18:13:39'),
(45, '0848', 'Northern Samar', '084800000', '08', '2025-09-08 18:13:39'),
(46, '0860', 'Samar (Western Samar)', '086000000', '08', '2025-09-08 18:13:39'),
(47, '0864', 'Southern Leyte', '086400000', '08', '2025-09-08 18:13:39'),
(48, '0878', 'Biliran', '087800000', '08', '2025-09-08 18:13:39'),
(49, '0972', 'Zamboanga Del Norte', '097200000', '09', '2025-09-08 18:13:39'),
(50, '0973', 'Zamboanga Del Sur', '097300000', '09', '2025-09-08 18:13:39'),
(51, '0983', 'Zamboanga Sibugay', '098300000', '09', '2025-09-08 18:13:39'),
(52, '0997', 'City Of Isabela', '099700000', '09', '2025-09-08 18:13:39'),
(53, '1013', 'Bukidnon', '101300000', '10', '2025-09-08 18:13:39'),
(54, '1018', 'Camiguin', '101800000', '10', '2025-09-08 18:13:39'),
(55, '1035', 'Lanao Del Norte', '103500000', '10', '2025-09-08 18:13:39'),
(56, '1042', 'Misamis Occidental', '104200000', '10', '2025-09-08 18:13:39'),
(57, '1043', 'Misamis Oriental', '104300000', '10', '2025-09-08 18:13:39'),
(58, '1123', 'Davao Del Norte', '112300000', '11', '2025-09-08 18:13:39'),
(59, '1124', 'Davao Del Sur', '112400000', '11', '2025-09-08 18:13:39'),
(60, '1125', 'Davao Oriental', '112500000', '11', '2025-09-08 18:13:39'),
(61, '1182', 'Compostela Valley', '118200000', '11', '2025-09-08 18:13:39'),
(62, '1186', 'Davao Occidental', '118600000', '11', '2025-09-08 18:13:39'),
(63, '1247', 'Cotabato (North Cotabato)', '124700000', '12', '2025-09-08 18:13:39'),
(64, '1263', 'South Cotabato', '126300000', '12', '2025-09-08 18:13:39'),
(65, '1265', 'Sultan Kudarat', '126500000', '12', '2025-09-08 18:13:39'),
(66, '1280', 'Sarangani', '128000000', '12', '2025-09-08 18:13:39'),
(67, '1298', 'Cotabato City', '129800000', '12', '2025-09-08 18:13:39'),
(68, '1339', 'Ncr, City Of Manila, First District', '133900000', '13', '2025-09-08 18:13:39'),
(70, '1374', 'Ncr, Second District', '137400000', '13', '2025-09-08 18:13:39'),
(71, '1375', 'Ncr, Third District', '137500000', '13', '2025-09-08 18:13:39'),
(72, '1376', 'Ncr, Fourth District', '137600000', '13', '2025-09-08 18:13:39'),
(73, '1401', 'Abra', '140100000', '14', '2025-09-08 18:13:39'),
(74, '1411', 'Benguet', '141100000', '14', '2025-09-08 18:13:39'),
(75, '1427', 'Ifugao', '142700000', '14', '2025-09-08 18:13:39'),
(76, '1432', 'Kalinga', '143200000', '14', '2025-09-08 18:13:39'),
(77, '1444', 'Mountain Province', '144400000', '14', '2025-09-08 18:13:39'),
(78, '1481', 'Apayao', '148100000', '14', '2025-09-08 18:13:39'),
(79, '1507', 'Basilan', '150700000', '15', '2025-09-08 18:13:39'),
(80, '1536', 'Lanao Del Sur', '153600000', '15', '2025-09-08 18:13:39'),
(81, '1538', 'Maguindanao', '153800000', '15', '2025-09-08 18:13:39'),
(82, '1566', 'Sulu', '156600000', '15', '2025-09-08 18:13:39'),
(83, '1570', 'Tawi-tawi', '157000000', '15', '2025-09-08 18:13:39'),
(84, '1602', 'Agusan Del Norte', '160200000', '16', '2025-09-08 18:13:39'),
(85, '1603', 'Agusan Del Sur', '160300000', '16', '2025-09-08 18:13:39'),
(86, '1667', 'Surigao Del Norte', '166700000', '16', '2025-09-08 18:13:39'),
(87, '1668', 'Surigao Del Sur', '166800000', '16', '2025-09-08 18:13:39'),
(88, '1685', 'Dinagat Islands', '168500000', '16', '2025-09-08 18:13:39');

-- --------------------------------------------------------

--
-- Table structure for table `ph_regions`
--

CREATE TABLE `ph_regions` (
  `id` int(11) NOT NULL,
  `psgc_code` varchar(20) NOT NULL,
  `region_name` varchar(255) NOT NULL,
  `region_code` varchar(10) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ph_regions`
--

INSERT INTO `ph_regions` (`id`, `psgc_code`, `region_name`, `region_code`, `created_at`) VALUES
(1, '010000000', 'Region I (Ilocos Region)', '01', '2025-09-08 18:13:39'),
(2, '020000000', 'Region II (Cagayan Valley)', '02', '2025-09-08 18:13:39'),
(3, '030000000', 'Region III (Central Luzon)', '03', '2025-09-08 18:13:39'),
(4, '040000000', 'Region IV-A (CALABARZON)', '04', '2025-09-08 18:13:39'),
(5, '170000000', 'MIMAROPA', '17', '2025-09-08 18:13:39'),
(6, '050000000', 'Region V (Bicol Region)', '05', '2025-09-08 18:13:39'),
(7, '060000000', 'Region VI (Western Visayas)', '06', '2025-09-08 18:13:39'),
(8, '070000000', 'Region VII (Central Visayas)', '07', '2025-09-08 18:13:39'),
(9, '080000000', 'Region VIII (Eastern Visayas)', '08', '2025-09-08 18:13:39'),
(10, '090000000', 'Region IX (Zamboanga Peninzula)', '09', '2025-09-08 18:13:39'),
(11, '100000000', 'Region X (Northern Mindanao)', '10', '2025-09-08 18:13:39'),
(12, '110000000', 'Region XI (Davao Region)', '11', '2025-09-08 18:13:39'),
(13, '120000000', 'Region XII (SOCCSKSARGEN)', '12', '2025-09-08 18:13:39'),
(14, '130000000', 'National Capital Region (NCR)', '13', '2025-09-08 18:13:39'),
(15, '140000000', 'Cordillera Administrative Region (CAR)', '14', '2025-09-08 18:13:39'),
(16, '150000000', 'Autonomous Region in Muslim Mindanao (ARMM)', '15', '2025-09-08 18:13:39'),
(17, '160000000', 'Region XIII (Caraga)', '16', '2025-09-08 18:13:39');

-- --------------------------------------------------------

--
-- Table structure for table `property`
--

CREATE TABLE `property` (
  `property_id` int(11) NOT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `Kind_of_Property` varchar(100) DEFAULT NULL,
  `TD_No` varchar(50) DEFAULT NULL,
  `Property_Identification_No` varchar(100) DEFAULT NULL,
  `Boundaries` text DEFAULT NULL,
  `Actual_Use` varchar(100) DEFAULT NULL,
  `History` text DEFAULT NULL,
  `Area` decimal(10,2) DEFAULT NULL,
  `location` varchar(255) DEFAULT NULL,
  `barangay_id` int(11) DEFAULT NULL,
  `Tax_Declaration` text DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `Effectivity_Date` date DEFAULT NULL,
  `Declaration_Date` date DEFAULT NULL,
  `Classification` varchar(100) DEFAULT NULL,
  `Lot_No` varchar(50) DEFAULT NULL,
  `Survey_No` varchar(50) DEFAULT NULL,
  `Barangay` varchar(100) DEFAULT NULL,
  `TDN` varchar(100) DEFAULT NULL,
  `PIN` varchar(100) DEFAULT NULL,
  `Coordinates` text DEFAULT NULL,
  `Title_No` varchar(100) DEFAULT NULL,
  `Remarks` text DEFAULT NULL,
  `TIN` varchar(50) DEFAULT NULL,
  `floor` varchar(50) DEFAULT NULL,
  `unit_no` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property`
--

INSERT INTO `property` (`property_id`, `owner_id`, `Kind_of_Property`, `TD_No`, `Property_Identification_No`, `Boundaries`, `Actual_Use`, `History`, `Area`, `location`, `barangay_id`, `Tax_Declaration`, `latitude`, `longitude`, `Effectivity_Date`, `Declaration_Date`, `Classification`, `Lot_No`, `Survey_No`, `Barangay`, `TDN`, `PIN`, `Coordinates`, `Title_No`, `Remarks`, `TIN`, `floor`, `unit_no`) VALUES
(71, 39, 'Machinery', NULL, '328-02-235-701-', NULL, NULL, NULL, 200.00, NULL, NULL, NULL, NULL, NULL, '2025-08-25', '2025-08-25', 'HOuse', 'block 10 lot 8', NULL, '0005', '3663-728-93742', NULL, '{\"type\":\"Feature\",\"properties\":{},\"geometry\":{\"type\":\"Polygon\",\"coordinates\":[[[122.870476,10.474103],[122.870476,10.476635],[122.872579,10.476635],[122.872579,10.474103],[122.870476,10.474103]]]}}', 'T-90290', NULL, NULL, NULL, NULL),
(72, 44, 'Machinery', NULL, '440-50-955-746-', NULL, NULL, NULL, 100.00, NULL, NULL, NULL, 10.5181170, 122.8707800, '2025-08-26', '2025-08-26', 'HOuse', 'block 10 lot 9', NULL, '0023', '1447-005-12345', NULL, '{\"type\":\"Feature\",\"properties\":{},\"geometry\":{\"type\":\"Polygon\",\"coordinates\":[[[122.871463,10.519034],[122.87115,10.5172],[122.870098,10.518466],[122.871463,10.519034]]]}}', 'T-24343', NULL, NULL, NULL, NULL),
(74, 53, 'Land', NULL, '144-02-0427', '', '', NULL, 80.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Commercial', '156389639996', NULL, '0008', '1111-111-11111', '144-02-0427', NULL, 'T-52783', '', NULL, NULL, NULL),
(75, 54, 'Land', NULL, '144-07-0881', '', '', NULL, 15357.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Residential', 'lot 3 block 10', NULL, '0001', '3663-728-93742', '144-07-0881', NULL, 'T-90290', '', NULL, NULL, NULL),
(89, 70, 'Land', NULL, '144-01-0021-75-899', 'North: north; East: est; South: sout; West: est', '', NULL, 2997.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Agricultural', '73782499284', NULL, '141109006', '', '144-01-0021-75-899', NULL, '', NULL, NULL, NULL, NULL),
(90, 71, 'Land', NULL, '144-02-0004', 'North: north; East: h; South: k; West: k', '', NULL, 20053.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Agricultural', 'SIAOOOA', NULL, '030804016', '', '144-02-0004', NULL, '', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `tax_rates`
--

CREATE TABLE `tax_rates` (
  `id` int(11) NOT NULL,
  `tax_rate` decimal(5,4) NOT NULL,
  `year` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tax_rates`
--

INSERT INTO `tax_rates` (`id`, `tax_rate`, `year`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 0.0300, '2024', 1, '2025-08-28 16:03:12', '2025-08-30 07:19:16'),
(2, 0.0500, '2024', 0, '2025-08-28 16:04:55', '2025-08-30 07:19:16'),
(3, 0.0500, '2024', 0, '2025-08-28 16:09:18', '2025-08-30 07:19:16'),
(4, 0.0400, '2026', 0, '2025-08-29 05:37:00', '2025-08-30 07:19:16');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` int(11) NOT NULL,
  `owner_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `assessed_value` decimal(12,2) DEFAULT NULL,
  `annual_tax` decimal(12,2) DEFAULT NULL,
  `tax_year` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `total_due` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `assessment`
--
ALTER TABLE `assessment`
  ADD PRIMARY KEY (`id`),
  ADD KEY `classification_id` (`classification_id`),
  ADD KEY `fk_assessment_tdno` (`TD_No`);

--
-- Indexes for table `assessment_levels`
--
ALTER TABLE `assessment_levels`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `barangay`
--
ALTER TABLE `barangay`
  ADD PRIMARY KEY (`barangay_id`),
  ADD UNIQUE KEY `code` (`code`);

--
-- Indexes for table `classification`
--
ALTER TABLE `classification`
  ADD PRIMARY KEY (`class_id`);

--
-- Indexes for table `co_owners`
--
ALTER TABLE `co_owners`
  ADD PRIMARY KEY (`id`),
  ADD KEY `registration_id` (`registration_id`),
  ADD KEY `owner_id` (`owner_id`);

--
-- Indexes for table `gis_map`
--
ALTER TABLE `gis_map`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gis_map_ibfk_1` (`pin`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_registration_id` (`registration_id`),
  ADD KEY `idx_is_read` (`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indexes for table `owner`
--
ALTER TABLE `owner`
  ADD PRIMARY KEY (`owner_id`),
  ADD UNIQUE KEY `TIN` (`TIN`);

--
-- Indexes for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `ph_barangays`
--
ALTER TABLE `ph_barangays`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_barangay_code` (`barangay_code`),
  ADD UNIQUE KEY `unique_psgc_code` (`psgc_code`),
  ADD KEY `idx_city_code` (`city_code`),
  ADD KEY `idx_province_code` (`province_code`),
  ADD KEY `idx_region_code` (`region_code`);

--
-- Indexes for table `ph_cities`
--
ALTER TABLE `ph_cities`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_city_code` (`city_code`),
  ADD UNIQUE KEY `unique_psgc_code` (`psgc_code`),
  ADD KEY `idx_province_code` (`province_code`),
  ADD KEY `idx_region_code` (`region_code`);

--
-- Indexes for table `ph_provinces`
--
ALTER TABLE `ph_provinces`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_province_code` (`province_code`),
  ADD UNIQUE KEY `unique_psgc_code` (`psgc_code`),
  ADD KEY `idx_region_code` (`region_code`);

--
-- Indexes for table `ph_regions`
--
ALTER TABLE `ph_regions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_region_code` (`region_code`),
  ADD UNIQUE KEY `unique_psgc_code` (`psgc_code`);

--
-- Indexes for table `property`
--
ALTER TABLE `property`
  ADD PRIMARY KEY (`property_id`),
  ADD UNIQUE KEY `TD_No` (`TD_No`),
  ADD UNIQUE KEY `Property_Identification_No` (`Property_Identification_No`),
  ADD KEY `Owner_ID` (`owner_id`),
  ADD KEY `fk_barangay_id` (`barangay_id`);

--
-- Indexes for table `tax_rates`
--
ALTER TABLE `tax_rates`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `owner_id` (`owner_id`),
  ADD KEY `transactions_ibfk_2` (`property_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `assessment`
--
ALTER TABLE `assessment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `assessment_levels`
--
ALTER TABLE `assessment_levels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=283;

--
-- AUTO_INCREMENT for table `barangay`
--
ALTER TABLE `barangay`
  MODIFY `barangay_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classification`
--
ALTER TABLE `classification`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=81;

--
-- AUTO_INCREMENT for table `co_owners`
--
ALTER TABLE `co_owners`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `gis_map`
--
ALTER TABLE `gis_map`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `owner`
--
ALTER TABLE `owner`
  MODIFY `owner_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT for table `pending_registrations`
--
ALTER TABLE `pending_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- AUTO_INCREMENT for table `ph_barangays`
--
ALTER TABLE `ph_barangays`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=42030;

--
-- AUTO_INCREMENT for table `ph_cities`
--
ALTER TABLE `ph_cities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1648;

--
-- AUTO_INCREMENT for table `ph_provinces`
--
ALTER TABLE `ph_provinces`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `ph_regions`
--
ALTER TABLE `ph_regions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `property`
--
ALTER TABLE `property`
  MODIFY `property_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=91;

--
-- AUTO_INCREMENT for table `tax_rates`
--
ALTER TABLE `tax_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assessment`
--
ALTER TABLE `assessment`
  ADD CONSTRAINT `assessment_ibfk_1` FOREIGN KEY (`classification_id`) REFERENCES `classification` (`class_id`),
  ADD CONSTRAINT `fk_assessment_tdno` FOREIGN KEY (`TD_No`) REFERENCES `property` (`TD_No`);

--
-- Constraints for table `co_owners`
--
ALTER TABLE `co_owners`
  ADD CONSTRAINT `co_owners_ibfk_1` FOREIGN KEY (`registration_id`) REFERENCES `pending_registrations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `co_owners_ibfk_2` FOREIGN KEY (`owner_id`) REFERENCES `owner` (`owner_id`) ON DELETE CASCADE;

--
-- Constraints for table `gis_map`
--
ALTER TABLE `gis_map`
  ADD CONSTRAINT `gis_map_ibfk_1` FOREIGN KEY (`pin`) REFERENCES `property` (`Property_Identification_No`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `property`
--
ALTER TABLE `property`
  ADD CONSTRAINT `fk_barangay_id` FOREIGN KEY (`barangay_id`) REFERENCES `barangay` (`barangay_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `property_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `owner` (`owner_id`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `owner` (`owner_id`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `property` (`property_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
