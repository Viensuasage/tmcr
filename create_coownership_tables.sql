-- Create tables for enhanced ownership system with multiple properties and co-ownership

-- 1. Create property_ownership table to handle multiple properties per owner
CREATE TABLE IF NOT EXISTS `property_ownership` (
  `ownership_id` int(11) NOT NULL AUTO_INCREMENT,
  `owner_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `ownership_percentage` decimal(5,2) DEFAULT 100.00,
  `ownership_type` enum('primary','co-owner') DEFAULT 'primary',
  `date_acquired` date DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`ownership_id`),
  UNIQUE KEY `unique_owner_property` (`owner_id`, `property_id`),
  KEY `fk_ownership_owner` (`owner_id`),
  KEY `fk_ownership_property` (`property_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 2. Create co_owners table for co-ownership relationships
CREATE TABLE IF NOT EXISTS `co_owners` (
  `co_owner_id` int(11) NOT NULL AUTO_INCREMENT,
  `primary_owner_id` int(11) NOT NULL,
  `property_id` int(11) NOT NULL,
  `fname` varchar(100) NOT NULL,
  `mname` varchar(100) DEFAULT NULL,
  `lname` varchar(100) NOT NULL,
  `address` text DEFAULT NULL,
  `contact` varchar(50) DEFAULT NULL,
  `ownership_percentage` decimal(5,2) DEFAULT NULL,
  `relationship` varchar(100) DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`co_owner_id`),
  KEY `fk_coowner_primary` (`primary_owner_id`),
  KEY `fk_coowner_property` (`property_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- 3. Add foreign key constraints
ALTER TABLE `property_ownership`
  ADD CONSTRAINT `fk_ownership_owner` FOREIGN KEY (`owner_id`) REFERENCES `owner` (`Owner_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_ownership_property` FOREIGN KEY (`property_id`) REFERENCES `property` (`Property_ID`) ON DELETE CASCADE;

ALTER TABLE `co_owners`
  ADD CONSTRAINT `fk_coowner_primary` FOREIGN KEY (`primary_owner_id`) REFERENCES `owner` (`Owner_ID`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_coowner_property` FOREIGN KEY (`property_id`) REFERENCES `property` (`Property_ID`) ON DELETE CASCADE;

-- 4. Insert sample data for testing
-- Sample property ownership records
INSERT INTO `property_ownership` (`owner_id`, `property_id`, `ownership_percentage`, `ownership_type`) VALUES
(1, 1, 100.00, 'primary'),
(2, 2, 100.00, 'primary'),
(1, 3, 50.00, 'co-owner'),
(2, 3, 50.00, 'co-owner');

-- Sample co-owners
INSERT INTO `co_owners` (`primary_owner_id`, `property_id`, `fname`, `mname`, `lname`, `address`, `ownership_percentage`, `relationship`) VALUES
(1, 3, 'Maria', 'Santos', 'Garcia', 'Brgy. Ma-ao, Bago City', 50.00, 'Spouse'),
(2, 3, 'Juan', 'Santos', 'Dela Cruz', 'Brgy. Mabini, Pulupandan', 50.00, 'Business Partner');

-- Show confirmation
SELECT 'Co-ownership tables created successfully!' as message;
SELECT COUNT(*) as property_ownership_count FROM property_ownership;
SELECT COUNT(*) as co_owners_count FROM co_owners;
