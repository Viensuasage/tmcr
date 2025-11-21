-- SQL script to create the revision_history table
-- Run this in your database if the table doesn't exist

CREATE TABLE IF NOT EXISTS revision_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(50) NOT NULL,
    record_id INT NOT NULL,
    action_type ENUM('CREATE', 'UPDATE', 'DELETE', 'RESTORE') NOT NULL,
    old_data JSON,
    new_data JSON,
    change_summary TEXT,
    reason TEXT,
    changed_by_name VARCHAR(100),
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    is_current BOOLEAN DEFAULT TRUE,
    comments TEXT
);

-- Add some sample data for testing (optional)
INSERT INTO revision_history (table_name, record_id, action_type, change_summary, reason, changed_by_name) VALUES
('property', 1, 'CREATE', 'Property created', 'Initial property registration', 'System'),
('property', 2, 'UPDATE', 'Property classification updated', 'Classification change request', 'System');
