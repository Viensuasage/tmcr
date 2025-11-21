-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 06, 2025 at 01:33 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `admin_system`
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
(1, 'Vivien', 'Vien', 'vien23@gmail.com', '$2y$10$p4cfHDhGkTpifos.ecFnuuzURl5oyWfXnqv/aWZzyGdMqH0Q7VL8e', 'admin'),
(2, 'Shane', 'Sheng', 'shane21@gmail.com', '$2y$10$jl4yWQrfb.aSuQlWxRWUIubwLLDXdgXMIFBQlyo93l7c8hVvKlJpW', 'admin'),
(3, 'Via', 'Vi', 'viaparaiso18@gmail.com', '$2y$10$rtKWPUZ8cTYsUyGtD5BnMeLsyygTAdVaDUHenwORMrbC4S7ZUlllu', 'admin'),
(4, 'Kiray', 'kikay', 'kiray20@gmail.com', '$2y$10$ysP5awCSH0FUcKtNvm2c5Ojm0YnVyOXvm7KGeOJ6XGPKCO1pCm9WS', 'admin'),
(5, 'Via', 'Viyang22', 'viaparaiso22@gmail.com', '$2y$10$Hvjbz0N4OP/H5mUSQT2XhuEOvEA6YqLl2ZWC1FgumnmdF.QMt4eyK', 'admin');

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
  `Total_Assessed_Value` decimal(15,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessment`
--

INSERT INTO `assessment` (`id`, `classification_id`, `kind`, `class`, `actual_use`, `sub_class`, `area`, `Market_Value`, `unit_value`, `base_market`, `adjusted_market_value`, `assessment_level`, `assessment_value`, `assessment_id`, `Property_ID`, `Effectivity_Date`, `Total_Assessed_Value`) VALUES
(1, NULL, 'Building', 'Agricultural', 'AA', 'COCO-2', 2.50, 725000.00, 290000.00, 725000.00, 725000.00, 35.00, 253750.00, NULL, 66, '2025-08-06', NULL),
(2, NULL, 'Land', 'Agricultural', 'AA', 'COCO-2', 2.50, NULL, 290000.00, 99999999.99, 725000.00, 23.00, 166750.00, NULL, 66, '2025-08-06', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `assessment_levels`
--

CREATE TABLE `assessment_levels` (
  `id` int(11) NOT NULL,
  `property_type` varchar(50) DEFAULT NULL,
  `min_value` decimal(12,2) DEFAULT NULL,
  `max_value` decimal(12,2) DEFAULT NULL,
  `assessment_level` decimal(5,2) DEFAULT NULL,
  `effectivity_year` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `assessment_levels`
--

INSERT INTO `assessment_levels` (`id`, `property_type`, `min_value`, `max_value`, `assessment_level`, `effectivity_year`) VALUES
(1, 'residential', 0.00, 175000.00, 0.00, 2025),
(2, 'residential', 175001.00, 300000.00, 0.10, 2025),
(3, 'residential', 300001.00, 500000.00, 0.20, 2025),
(4, 'residential', 500001.00, 750000.00, 0.25, 2025),
(5, 'residential', 750001.00, 1000000.00, 0.30, 2025),
(6, 'residential', 1000001.00, 2000000.00, 0.35, 2025),
(7, 'residential', 2000001.00, 5000000.00, 0.40, 2025),
(8, 'residential', 5000001.00, 10000000.00, 0.50, 2025),
(9, 'residential', 10000001.00, 999999999.00, 0.60, 2025),
(10, 'agricultural', 0.00, 300000.00, 0.25, 2025),
(11, 'agricultural', 300001.00, 500000.00, 0.30, 2025),
(12, 'agricultural', 500001.00, 750000.00, 0.35, 2025),
(13, 'agricultural', 750001.00, 1000000.00, 0.40, 2025),
(14, 'agricultural', 1000001.00, 2000000.00, 0.45, 2025),
(15, 'agricultural', 2000001.00, 999999999.00, 0.50, 2025),
(16, 'commercial/industrial', 0.00, 300000.00, 0.30, 2025),
(17, 'commercial/industrial', 300001.00, 500000.00, 0.35, 2025),
(18, 'commercial/industrial', 500001.00, 750000.00, 0.40, 2025),
(19, 'commercial/industrial', 750001.00, 1000000.00, 0.50, 2025),
(20, 'commercial/industrial', 1000001.00, 2000000.00, 0.60, 2025),
(21, 'commercial/industrial', 2000001.00, 5000000.00, 0.70, 2025),
(22, 'commercial/industrial', 5000001.00, 10000000.00, 0.75, 2025),
(23, 'commercial/industrial', 10000001.00, 999999999.00, 0.80, 2025);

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
  `class_name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classification`
--

INSERT INTO `classification` (`class_id`, `class_name`) VALUES
(1, 'Residential'),
(2, 'Resedential');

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
(45, '03-05-0007', '', 50.00, '2025-07-24 03:15:22'),
(56, '144-01-010-01-001', '{\"type\":\"Polygon\",\"coordinates\":[[[122.89253,10.541331],[122.89267,10.541331],[122.89267,10.541469],[122.89253,10.541469],[122.89253,10.541331]]]}', 234.00, '2025-08-04 12:40:49');

-- --------------------------------------------------------

--
-- Table structure for table `owner`
--

CREATE TABLE `owner` (
  `Owner_ID` int(11) NOT NULL,
  `PIN` varchar(100) DEFAULT NULL,
  `Lot_No` varchar(100) DEFAULT NULL,
  `Title_No` varchar(100) DEFAULT NULL,
  `TDN` varchar(100) DEFAULT NULL,
  `Fname` varchar(100) DEFAULT NULL,
  `Mname` varchar(100) DEFAULT NULL,
  `Lname` varchar(100) DEFAULT NULL,
  `Address` text DEFAULT NULL,
  `TIN` varchar(30) DEFAULT NULL,
  `Telephone_No` varchar(20) DEFAULT NULL,
  `Contact` varchar(50) DEFAULT NULL,
  `Kind_of_Property` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `owner`
--

INSERT INTO `owner` (`Owner_ID`, `PIN`, `Lot_No`, `Title_No`, `TDN`, `Fname`, `Mname`, `Lname`, `Address`, `TIN`, `Telephone_No`, `Contact`, `Kind_of_Property`) VALUES
(11, '144-01-010-01-001', 'LOT 620', 'T-094-12345', '1234567', 'Via', 'Ortigas', 'Vicentino', 'Brgy. Mabini Pulupandan Negros Occidental', NULL, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `property`
--

CREATE TABLE `property` (
  `Property_ID` int(11) NOT NULL,
  `Property_Name` varchar(150) DEFAULT NULL,
  `Owner_ID` int(11) DEFAULT NULL,
  `TD_No` varchar(50) DEFAULT NULL,
  `Property_Identification_No` varchar(100) DEFAULT NULL,
  `Boundaries` text DEFAULT NULL,
  `Kind_of_Property` varchar(100) DEFAULT NULL,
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

INSERT INTO `property` (`Property_ID`, `Property_Name`, `Owner_ID`, `TD_No`, `Property_Identification_No`, `Boundaries`, `Kind_of_Property`, `Actual_Use`, `History`, `Area`, `location`, `barangay_id`, `Tax_Declaration`, `latitude`, `longitude`, `Effectivity_Date`, `Declaration_Date`, `Classification`, `Lot_No`, `Survey_No`, `Barangay`, `TDN`, `PIN`, `Coordinates`, `Title_No`, `Remarks`, `TIN`, `floor`, `unit_no`) VALUES
(55, NULL, NULL, '2025-0037', '03-05-0007', NULL, NULL, NULL, NULL, 50.00, 'Balingasag', NULL, NULL, NULL, NULL, NULL, NULL, 'Residential ', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(66, NULL, 11, NULL, '144-01-010-01-001', NULL, 'Land', NULL, NULL, 234.00, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 'Agricultural', 'LOT 620', 'PSU-123456', 'Ma-ao', '1234567', NULL, '{\"type\":\"Polygon\",\"coordinates\":[[[122.89253,10.541331],[122.89267,10.541331],[122.89267,10.541469],[122.89253,10.541469],[122.89253,10.541331]]]}', 'T-094-12345', NULL, '888-999-777-666', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `tax_rates`
--

CREATE TABLE `tax_rates` (
  `id` int(11) NOT NULL,
  `rate` decimal(5,2) DEFAULT NULL,
  `effectivity_year` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tax_rates`
--

INSERT INTO `tax_rates` (`id`, `rate`, `effectivity_year`) VALUES
(4, 6.00, 2025),
(7, 10.00, 2025),
(9, 10.00, 2025);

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

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` varchar(50) NOT NULL,
  `full_name` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `role`, `full_name`) VALUES
(1, 'admin', '$2y$10$z6Od4z0ZjvWV52GvBM9nz.XL4.nUrbNG8UzNnuZ7s2bZhk2ai51ri', 'superadmin', 'System Administrator'),
(3, 'operator1', '$2y$10$GayYFOYnQMb0VFgmJP6SD.dsuCREUFwZGkB4tTD5oByDuVtWiu46O', 'operator', 'Computer Operator');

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
  ADD KEY `classification_id` (`classification_id`);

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
-- Indexes for table `gis_map`
--
ALTER TABLE `gis_map`
  ADD PRIMARY KEY (`id`),
  ADD KEY `gis_map_ibfk_1` (`pin`);

--
-- Indexes for table `owner`
--
ALTER TABLE `owner`
  ADD PRIMARY KEY (`Owner_ID`),
  ADD UNIQUE KEY `TIN` (`TIN`);

--
-- Indexes for table `property`
--
ALTER TABLE `property`
  ADD PRIMARY KEY (`Property_ID`),
  ADD UNIQUE KEY `TD_No` (`TD_No`),
  ADD UNIQUE KEY `Property_Identification_No` (`Property_Identification_No`),
  ADD KEY `Owner_ID` (`Owner_ID`),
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
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `assessment`
--
ALTER TABLE `assessment`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `assessment_levels`
--
ALTER TABLE `assessment_levels`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=24;

--
-- AUTO_INCREMENT for table `barangay`
--
ALTER TABLE `barangay`
  MODIFY `barangay_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `classification`
--
ALTER TABLE `classification`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `gis_map`
--
ALTER TABLE `gis_map`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=57;

--
-- AUTO_INCREMENT for table `owner`
--
ALTER TABLE `owner`
  MODIFY `Owner_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `property`
--
ALTER TABLE `property`
  MODIFY `Property_ID` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=67;

--
-- AUTO_INCREMENT for table `tax_rates`
--
ALTER TABLE `tax_rates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `assessment`
--
ALTER TABLE `assessment`
  ADD CONSTRAINT `assessment_ibfk_1` FOREIGN KEY (`classification_id`) REFERENCES `classification` (`class_id`);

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
  ADD CONSTRAINT `property_ibfk_1` FOREIGN KEY (`Owner_ID`) REFERENCES `owner` (`Owner_ID`) ON DELETE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`owner_id`) REFERENCES `owner` (`Owner_ID`),
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `property` (`Property_ID`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
