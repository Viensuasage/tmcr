-- Manual SQL script to create CoOwners table
-- Run this in phpMyAdmin or your database management tool

-- Drop table if it exists (optional)
-- DROP TABLE IF EXISTS `CoOwners`;

-- Create CoOwners table
CREATE TABLE IF NOT EXISTS `CoOwners` (
  `CoOwner_ID` int(11) NOT NULL AUTO_INCREMENT,
  `Owner_ID` int(11) NOT NULL,
  `Fname` varchar(50) DEFAULT NULL,
  `Mname` varchar(50) DEFAULT NULL,
  `Lname` varchar(50) DEFAULT NULL,
  `Created_At` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`CoOwner_ID`),
  KEY `Owner_ID` (`Owner_ID`),
  CONSTRAINT `coowners_ibfk_1` FOREIGN KEY (`Owner_ID`) REFERENCES `Owner` (`Owner_ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Add index for better performance
CREATE INDEX idx_coowners_owner_id ON CoOwners(Owner_ID);

-- Insert some test data (optional)
-- Replace '1' with an actual Owner_ID from your Owner table
INSERT INTO CoOwners (Owner_ID, Fname, Mname, Lname) VALUES 
(1, 'John', 'A', 'Smith'),
(1, 'Jane', 'B', 'Doe'),
(1, 'Mike', 'C', 'Johnson');

-- Verify the table was created
SELECT * FROM CoOwners;
