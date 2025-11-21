-- Create Property table for Assessment Management System
-- This table is required for the assessment_management.php to work properly

CREATE TABLE IF NOT EXISTS `Property` (
  `Property_ID` int(11) NOT NULL AUTO_INCREMENT,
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
  `unit_no` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`Property_ID`),
  UNIQUE KEY `TD_No` (`TD_No`),
  UNIQUE KEY `Property_Identification_No` (`Property_Identification_No`),
  KEY `Owner_ID` (`Owner_ID`),
  KEY `fk_barangay_id` (`barangay_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create Owner table if it doesn't exist
CREATE TABLE IF NOT EXISTS `Owner` (
  `Owner_ID` int(11) NOT NULL AUTO_INCREMENT,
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
  `Kind_of_Property` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`Owner_ID`),
  UNIQUE KEY `TIN` (`TIN`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create Assessment table if it doesn't exist
CREATE TABLE IF NOT EXISTS `Assessment` (
  `Assessment_ID` int(11) NOT NULL AUTO_INCREMENT,
  `Property_ID` int(11) NOT NULL,
  `Kind` varchar(100) NOT NULL,
  `Class` varchar(50) NOT NULL,
  `Actual_Use` varchar(100) NOT NULL,
  `Sub_Class` varchar(100) DEFAULT NULL,
  `Area` decimal(10,2) NOT NULL,
  `Unit_Value` decimal(12,2) NOT NULL,
  `Base_Market` decimal(12,2) NOT NULL,
  `Adjusted_Market_Value` decimal(12,2) NOT NULL,
  `Assessment_Level` decimal(5,2) NOT NULL,
  `Assessment_Value` decimal(12,2) NOT NULL,
  `Classification_ID` int(11) DEFAULT NULL,
  `Effectivity_Date` date NOT NULL,
  `Created_At` timestamp DEFAULT CURRENT_TIMESTAMP,
  `Updated_At` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`Assessment_ID`),
  KEY `Property_ID` (`Property_ID`),
  KEY `Classification_ID` (`Classification_ID`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add foreign key constraints
ALTER TABLE `Property`
  ADD CONSTRAINT `property_ibfk_1` FOREIGN KEY (`Owner_ID`) REFERENCES `Owner` (`Owner_ID`) ON DELETE CASCADE;

ALTER TABLE `Assessment`
  ADD CONSTRAINT `assessment_ibfk_1` FOREIGN KEY (`Property_ID`) REFERENCES `Property` (`Property_ID`) ON DELETE CASCADE;

-- Insert sample data for testing
INSERT INTO `Owner` (`Fname`, `Mname`, `Lname`, `Address`, `Contact`) VALUES
('Juan', 'Santos', 'Dela Cruz', 'Brgy. Mabini, Pulupandan, Negros Occidental', '09123456789'),
('Maria', 'Garcia', 'Santos', 'Brgy. Ma-ao, Bago City, Negros Occidental', '09234567890');

-- Insert sample properties
INSERT INTO `Property` (`Property_Identification_No`, `Owner_ID`, `Barangay`, `Area`, `Kind_of_Property`) VALUES
('144-01-010-01-001', 1, 'Mabini', 150.00, 'Land'),
('144-01-010-01-002', 2, 'Ma-ao', 200.00, 'Land');

-- Insert sample assessments
INSERT INTO `Assessment` (`Property_ID`, `Kind`, `Class`, `Actual_Use`, `Sub_Class`, `Area`, `Unit_Value`, `Base_Market`, `Adjusted_Market_Value`, `Assessment_Level`, `Assessment_Value`, `Effectivity_Date`) VALUES
(1, 'Land', 'Residential', 'Single Family House', 'Residential Lot', 150.00, 5000.00, 750000.00, 750000.00, 30.00, 225000.00, '2024-01-01'),
(2, 'Land', 'Agricultural', 'Rice Field', 'Agricultural Land', 200.00, 2000.00, 400000.00, 400000.00, 45.00, 180000.00, '2024-01-01');

-- Show confirmation
SELECT 'Property table created successfully!' as message;
SELECT COUNT(*) as property_count FROM Property;
SELECT COUNT(*) as owner_count FROM Owner;
SELECT COUNT(*) as assessment_count FROM Assessment;
