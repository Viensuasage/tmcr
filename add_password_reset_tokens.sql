-- Add password reset token fields to admin table
ALTER TABLE `admin` 
ADD COLUMN `reset_token` VARCHAR(100) DEFAULT NULL AFTER `password`,
ADD COLUMN `reset_token_expiry` DATETIME DEFAULT NULL AFTER `reset_token`,
ADD COLUMN `email` VARCHAR(255) DEFAULT NULL AFTER `username`;

-- Add index for faster lookups
ALTER TABLE `admin`
ADD INDEX `idx_reset_token` (`reset_token`);

-- Add password reset token fields to property_owners table if it exists
-- Note: Run this only if property_owners table exists
ALTER TABLE `property_owners` 
ADD COLUMN `reset_token` VARCHAR(100) DEFAULT NULL AFTER `password`,
ADD COLUMN `reset_token_expiry` DATETIME DEFAULT NULL AFTER `reset_token`;

-- Add index for faster lookups
ALTER TABLE `property_owners`
ADD INDEX `idx_reset_token` (`reset_token`);

