-- Revision History System for TMCR & GIS
-- This script creates the necessary tables and functions for tracking changes

-- Create revision_history table
CREATE TABLE IF NOT EXISTS revision_history (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(100) NOT NULL,
    record_id INT NOT NULL,
    revision_number INT NOT NULL,
    action_type ENUM('CREATE', 'UPDATE', 'DELETE', 'RESTORE') NOT NULL,
    old_data JSON,
    new_data JSON,
    changed_fields JSON,
    change_summary TEXT,
    changed_by INT,
    changed_by_name VARCHAR(255),
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    ip_address VARCHAR(45),
    user_agent TEXT,
    reason TEXT,
    is_current BOOLEAN DEFAULT FALSE,
    INDEX idx_table_record (table_name, record_id),
    INDEX idx_changed_by (changed_by),
    INDEX idx_changed_at (changed_at),
    INDEX idx_action_type (action_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create revision_comments table for additional notes
CREATE TABLE IF NOT EXISTS revision_comments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    revision_id INT NOT NULL,
    comment TEXT NOT NULL,
    commented_by INT,
    commented_by_name VARCHAR(255),
    commented_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (revision_id) REFERENCES revision_history(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create revision_attachments table for file attachments
CREATE TABLE IF NOT EXISTS revision_attachments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    revision_id INT NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    file_size INT,
    file_type VARCHAR(100),
    uploaded_by INT,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (revision_id) REFERENCES revision_history(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Create revision_settings table for configuration
CREATE TABLE IF NOT EXISTS revision_settings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    table_name VARCHAR(100) NOT NULL UNIQUE,
    track_changes BOOLEAN DEFAULT TRUE,
    max_revisions INT DEFAULT 50,
    retention_days INT DEFAULT 365,
    exclude_fields JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Insert default settings for main tables
INSERT INTO revision_settings (table_name, track_changes, max_revisions, retention_days, exclude_fields) VALUES
('property', TRUE, 50, 365, '["created_at", "updated_at"]'),
('owner', TRUE, 50, 365, '["created_at", "updated_at"]'),
('assessment', TRUE, 50, 365, '["created_at", "updated_at"]'),
('pending_registrations', TRUE, 30, 180, '["submitted_at", "processed_at"]'),
('tax_declarations', TRUE, 30, 180, '["created_at", "updated_at"]')
ON DUPLICATE KEY UPDATE
track_changes = VALUES(track_changes),
max_revisions = VALUES(max_revisions),
retention_days = VALUES(retention_days),
exclude_fields = VALUES(exclude_fields);

-- Create indexes for better performance
CREATE INDEX idx_revision_current ON revision_history(table_name, record_id, is_current);
CREATE INDEX idx_revision_number ON revision_history(table_name, record_id, revision_number);
