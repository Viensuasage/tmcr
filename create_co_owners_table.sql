-- Create co_owners table with the correct structure
-- Run this in phpMyAdmin or your database management tool

-- Drop existing table if it exists (to avoid conflicts)
DROP TABLE IF EXISTS `co_owners`;

-- Create co_owners table with the correct structure
CREATE TABLE `co_owners` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `primary_owner_id` int(11) NOT NULL,
    `property_id` int(11) NOT NULL,
    `fname` varchar(100) DEFAULT NULL,
    `mname` varchar(100) DEFAULT NULL,
    `lname` varchar(100) DEFAULT NULL,
    `address` text DEFAULT NULL,
    `contact` varchar(50) DEFAULT NULL,
    `ownership_percentage` decimal(5,2) DEFAULT 50.00,
    `relationship` varchar(100) DEFAULT NULL,
    `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `primary_owner_id` (`primary_owner_id`),
    KEY `property_id` (`property_id`),
    CONSTRAINT `co_owners_ibfk_1` FOREIGN KEY (`primary_owner_id`) REFERENCES `Owner` (`Owner_ID`) ON DELETE CASCADE,
    CONSTRAINT `co_owners_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `property` (`Property_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Add indexes for better performance
CREATE INDEX idx_co_owners_primary_owner ON co_owners(primary_owner_id);
CREATE INDEX idx_co_owners_property ON co_owners(property_id);

-- Verify the table was created
SELECT 'co_owners table created successfully!' as message;
