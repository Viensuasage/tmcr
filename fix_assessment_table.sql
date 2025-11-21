-- Fix Assessment table by adding missing columns
-- This script safely adds columns without causing errors

USE admin_system;

-- Check if Property_ID column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Property_ID') = 0,
    'ALTER TABLE Assessment ADD COLUMN Property_ID INT NOT NULL AFTER Assessment_ID',
    'SELECT "Property_ID column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Kind column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Kind') = 0,
    'ALTER TABLE Assessment ADD COLUMN Kind VARCHAR(100) NOT NULL AFTER Property_ID',
    'SELECT "Kind column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Class column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Class') = 0,
    'ALTER TABLE Assessment ADD COLUMN Class VARCHAR(50) NOT NULL AFTER Kind',
    'SELECT "Class column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Sub_Class column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Sub_Class') = 0,
    'ALTER TABLE Assessment ADD COLUMN Sub_Class VARCHAR(100) AFTER Actual_Use',
    'SELECT "Sub_Class column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Area column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Area') = 0,
    'ALTER TABLE Assessment ADD COLUMN Area DECIMAL(10,2) NOT NULL AFTER Sub_Class',
    'SELECT "Area column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Unit_Value column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Unit_Value') = 0,
    'ALTER TABLE Assessment ADD COLUMN Unit_Value DECIMAL(12,2) NOT NULL AFTER Area',
    'SELECT "Unit_Value column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Base_Market column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Base_Market') = 0,
    'ALTER TABLE Assessment ADD COLUMN Base_Market DECIMAL(12,2) NOT NULL AFTER Unit_Value',
    'SELECT "Base_Market column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Adjusted_Market_Value column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Adjusted_Market_Value') = 0,
    'ALTER TABLE Assessment ADD COLUMN Adjusted_Market_Value DECIMAL(12,2) NOT NULL AFTER Base_Market',
    'SELECT "Adjusted_Market_Value column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Check if Assessment_Value column exists, if not add it
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND COLUMN_NAME = 'Assessment_Value') = 0,
    'ALTER TABLE Assessment ADD COLUMN Assessment_Value DECIMAL(12,2) NOT NULL AFTER Assessment_Level',
    'SELECT "Assessment_Value column already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Add foreign key constraint if it doesn't exist
SET @sql = (SELECT IF(
    (SELECT COUNT(*) FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE 
     WHERE TABLE_SCHEMA = 'admin_system' 
     AND TABLE_NAME = 'Assessment' 
     AND CONSTRAINT_NAME = 'fk_assessment_property') = 0,
    'ALTER TABLE Assessment ADD CONSTRAINT fk_assessment_property FOREIGN KEY (Property_ID) REFERENCES Property(Property_ID) ON DELETE CASCADE',
    'SELECT "Foreign key constraint already exists" as Status'
));
PREPARE stmt FROM @sql;
EXECUTE stmt;
DEALLOCATE PREPARE stmt;

-- Show the final table structure
DESCRIBE Assessment;

SELECT 'Assessment table updated successfully!' as Status; 