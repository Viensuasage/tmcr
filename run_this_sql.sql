-- DIRECT SQL FIX FOR PASSWORD RESET ERROR
-- Copy and paste this into phpMyAdmin SQL tab and run it

-- Fix 1: Add missing columns to admin table
ALTER TABLE `admin` 
ADD COLUMN `reset_token` VARCHAR(100) DEFAULT NULL,
ADD COLUMN `reset_token_expiry` DATETIME DEFAULT NULL,
ADD COLUMN `email` VARCHAR(255) DEFAULT NULL;

-- Fix 2: Add email addresses to existing admin accounts
UPDATE `admin` SET `email` = CONCAT(username, '@tmcr-gis.com') WHERE `email` IS NULL OR `email` = '';

-- Fix 3: Add columns to property_owners table if it exists
-- (This will only run if the table exists)
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.TABLES 
     WHERE TABLE_SCHEMA = DATABASE() 
     AND TABLE_NAME = 'property_owners') > 0,
    'ALTER TABLE `property_owners` ADD COLUMN `reset_token` VARCHAR(100) DEFAULT NULL, ADD COLUMN `reset_token_expiry` DATETIME DEFAULT NULL',
    'SELECT "Property owners table does not exist" as message'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Fix 4: Add indexes for better performance
ALTER TABLE `admin` ADD INDEX `idx_reset_token` (`reset_token`);

-- Fix 5: Show the results
SELECT 'Database fix completed successfully!' as status;
SELECT id, username, email FROM admin;
