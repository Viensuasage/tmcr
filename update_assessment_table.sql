-- Update Assessment table structure for Real Property Assessment
-- This script adds new fields and modifies existing ones

-- First, backup existing data (if any)
CREATE TABLE IF NOT EXISTS Assessment_backup AS SELECT * FROM Assessment;

-- Drop existing Assessment table if it exists
DROP TABLE IF EXISTS Assessment;

-- Create new Assessment table with updated structure
CREATE TABLE Assessment (
    Assessment_ID INT AUTO_INCREMENT PRIMARY KEY,
    Property_ID INT NOT NULL,
    Kind VARCHAR(100) NOT NULL,
    Class VARCHAR(50) NOT NULL,
    Actual_Use VARCHAR(100) NOT NULL,
    Sub_Class VARCHAR(100),
    Area DECIMAL(10,2) NOT NULL,
    Unit_Value DECIMAL(12,2) NOT NULL,
    Base_Market DECIMAL(12,2) NOT NULL,
    Adjusted_Market_Value DECIMAL(12,2) NOT NULL,
    Assessment_Level DECIMAL(5,2) NOT NULL,
    Assessment_Value DECIMAL(12,2) NOT NULL,
    Classification_ID INT,
    Effectivity_Date DATE NOT NULL,
    Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Updated_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (Property_ID) REFERENCES Property(Property_ID) ON DELETE CASCADE,
    FOREIGN KEY (Classification_ID) REFERENCES Classification(class_id) ON DELETE SET NULL
);

-- Add indexes for better performance
CREATE INDEX idx_assessment_property ON Assessment(Property_ID);
CREATE INDEX idx_assessment_class ON Assessment(Class);
CREATE INDEX idx_assessment_date ON Assessment(Effectivity_Date);
CREATE INDEX idx_assessment_classification ON Assessment(Classification_ID);

-- Insert sample data for testing (optional)
INSERT INTO Assessment (
    Property_ID, Kind, Class, Actual_Use, Sub_Class, Area, Unit_Value, 
    Base_Market, Adjusted_Market_Value, Assessment_Level, Assessment_Value, Classification_ID, Effectivity_Date
) VALUES 
(1, 'Land', 'Residential', 'Single Family House', 'Residential Lot', 150.00, 5000.00, 750000.00, 750000.00, 30.00, 225000.00, 1, '2024-01-01'),
(2, 'Land', 'Agricultural', 'Rice Field', 'Agricultural Land', 500.00, 2000.00, 1000000.00, 1000000.00, 45.00, 450000.00, 2, '2024-01-01'),
(3, 'Land', 'Commercial/Industrial', 'Commercial Building', 'Commercial Lot', 200.00, 8000.00, 1600000.00, 1600000.00, 60.00, 960000.00, 3, '2024-01-01');

-- Show the new table structure
DESCRIBE Assessment; 