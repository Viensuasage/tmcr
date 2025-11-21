-- Create Classification table if it doesn't exist
CREATE TABLE IF NOT EXISTS Classification (
    class_id INT AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert sample classifications
INSERT IGNORE INTO Classification (class_name, description) VALUES
('Residential', 'Properties used for residential purposes'),
('Agricultural', 'Properties used for agricultural activities'),
('Commercial', 'Properties used for commercial/business purposes'),
('Industrial', 'Properties used for industrial/manufacturing purposes'),
('Institutional', 'Properties used for institutional purposes (schools, hospitals, etc.)'),
('Mixed Use', 'Properties with multiple uses'),
('Vacant Land', 'Unimproved land without structures'),
('Special Use', 'Properties with special or unique uses');

-- Show the table structure
DESCRIBE Classification;
