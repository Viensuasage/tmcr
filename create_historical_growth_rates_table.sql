-- Create table for manually fed historical growth rate data
-- 
-- IMPORTANT: This is the ONLY data source for ML/AI forecasting
-- The machine learning algorithm learns from YOUR historical data to predict future growth rates
-- No assessment data is used - only the data you manually feed into this table
--
-- How it works:
-- 1. You feed historical growth rates (e.g., 2019-2024) into this table
-- 2. The ML/AI algorithm analyzes patterns, trends, and momentum
-- 3. The algorithm predicts future growth rates (2025-2030) based on learned patterns

CREATE TABLE IF NOT EXISTS `historical_growth_rates` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `year` INT NOT NULL,
  `kind` VARCHAR(100) NOT NULL,
  `growth_rate` DECIMAL(5,2) NOT NULL COMMENT 'Growth rate percentage (e.g., 7.5 for 7.5%)',
  `source` VARCHAR(255) DEFAULT NULL COMMENT 'Source of the data (e.g., BSP RREPI, Government Data)',
  `notes` TEXT DEFAULT NULL COMMENT 'Additional notes or references',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_year_kind` (`year`, `kind`),
  INDEX `idx_year` (`year`),
  INDEX `idx_kind` (`kind`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert sample historical data (2019-2024) based on your provided data
-- Growth rates represent the annual percentage change for that year
-- You can modify or delete these and add your own data

INSERT INTO `historical_growth_rates` (`year`, `kind`, `growth_rate`, `source`, `notes`) VALUES
(2019, 'Land', 12.0, 'BSP RREPI', 'Base year data'),
(2020, 'Land', 2.5, 'BSP RREPI', 'Pandemic impact'),
(2021, 'Land', 6.0, 'BSP RREPI', 'Recovery period'),
(2022, 'Land', 9.5, 'BSP RREPI', 'Growth period'),
(2023, 'Land', 11.0, 'BSP RREPI', 'Peak growth'),
(2024, 'Land', 7.5, 'BSP RREPI', 'Normalization'),

(2019, 'Building', 10.2, 'Government Zonal Valuations', 'Base year data'),
(2020, 'Building', 0.8, 'Government Zonal Valuations', 'Pandemic impact'),
(2021, 'Building', 4.9, 'Government Zonal Valuations', 'Recovery period'),
(2022, 'Building', 7.7, 'Government Zonal Valuations', 'Growth period'),
(2023, 'Building', 10.9, 'Government Zonal Valuations', 'Peak growth'),
(2024, 'Building', 6.7, 'Government Zonal Valuations', 'Normalization'),

(2019, 'Machinery', 4.5, 'Industrial Equipment Import Data', 'Base year data'),
(2020, 'Machinery', -1.8, 'Industrial Equipment Import Data', 'Pandemic impact (negative growth)'),
(2021, 'Machinery', 3.2, 'Industrial Equipment Import Data', 'Recovery period'),
(2022, 'Machinery', 6.8, 'Industrial Equipment Import Data', 'Growth period'),
(2023, 'Machinery', 8.1, 'Industrial Equipment Import Data', 'Peak growth'),
(2024, 'Machinery', 5.4, 'Industrial Equipment Import Data', 'Normalization')

ON DUPLICATE KEY UPDATE 
  `growth_rate` = VALUES(`growth_rate`),
  `source` = VALUES(`source`),
  `notes` = VALUES(`notes`),
  `updated_at` = CURRENT_TIMESTAMP;

-- Usage Notes:
-- 1. The growth_rate column stores percentage values (e.g., 7.5 means 7.5%)
-- 2. Manual data in this table takes PRIORITY over calculated rates from assessments
-- 3. If a year/kind combination exists here, it will be used instead of calculated data
-- 4. Gaps in manual data will be filled with calculated data from assessment table
-- 5. To add new data: INSERT INTO historical_growth_rates (year, kind, growth_rate, source) VALUES (2025, 'Land', 7.2, 'Your Source');

