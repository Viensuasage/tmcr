<?php
/**
 * Owner Property Value Forecasting System
 * 
 * Python ML/AI-Based Forecasting:
 * - Uses Python ML algorithms (ARIMA, weighted average, trend analysis)
 * - Learns from manually fed historical growth rate data in database
 * - Predicts future growth rates using advanced ML techniques
 * - Falls back to PHP-based ML if Python is not available
 * 
 * Data Source: historical_growth_rates table (manually fed by admin)
 * ML Engine: Python (ARIMA + statistical models) with PHP fallback
 */

session_start();
require_once 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];
$owner_name = $_SESSION['owner_name'];
$owner_username = $_SESSION['owner_username'];

// Get owner information (same as owner_properties.php)
$stmt = $pdo->prepare("SELECT * FROM property_owners WHERE id = ?");
$stmt->execute([$owner_id]);
$owner = $stmt->fetch();

// Check if owner exists (same as owner_properties.php)
if (!$owner) {
    $owner = [
        'first_name' => $owner_name ?? 'Unknown',
        'last_name' => 'User',
        'id' => $owner_id
    ];
}

/**
 * Function to get barangay name from PIN code (same as owner_properties.php)
 */
function getBarangayFromPIN($pin) {
    $barangays = [
        '0001' => 'POBLACION',
        '0002' => 'ABUANAN',
        '0003' => 'ALIANZA',
        '0004' => 'ATIPULUAN',
        '0005' => 'BACONG-MONTILLA',
        '0006' => 'BAGROY',
        '0007' => 'BALINGASAG',
        '0008' => 'BINUBUHAN',
        '0009' => 'BUSAY',
        '0010' => 'CALUMANGAN',
        '0011' => 'CARIDAD',
        '0012' => 'DULAO',
        '0013' => 'ILIJAN',
        '0014' => 'LAG-ASAN',
        '0015' => 'MA-AO BO',
        '0016' => 'DON JORGE L. ARANETA',
        '0017' => 'MAILUM',
        '0018' => 'MALINGIN',
        '0019' => 'NAPOLES',
        '0020' => 'PACOL',
        '0021' => 'SAGASA',
        '0022' => 'SAMPINIT',
        '0023' => 'TABUNAN',
        '0024' => 'TALOC'
    ];
    
    $parts = explode('-', $pin);
    if (count($parts) >= 3) {
        $barangay_code = $parts[2];
        return isset($barangays[$barangay_code]) ? 'Brgy. ' . $barangays[$barangay_code] : 'N/A';
    }
    
    return 'N/A';
}

/**
 * Function to get properties claimed/registered by the logged-in owner
 * EXACT SAME FUNCTION AS owner_properties.php
 */
function getOwnerApprovedProperties($pdo, $owner_id, $owner_first_name, $owner_last_name) {
    try {
        error_log("=== FETCHING OWNER PROPERTIES FOR FORECASTING ===");
        error_log("Property Owner ID: " . $owner_id);
        
        // STEP 1: Find all Owner_IDs (in owner table) that were created from this account's registrations
        $owner_ids_query = $pdo->prepare("
            SELECT DISTINCT o.owner_id
            FROM owner o
            WHERE EXISTS (
                SELECT 1 FROM pending_registrations pr
                WHERE pr.status = 'approved'
                AND pr.submitted_by_owner_id = ?
                AND (
                    (pr.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY pr.tdn = BINARY o.TDN)
                    OR (BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname)
                )
            )
            OR EXISTS (
                SELECT 1 FROM pending_revisions prv
                WHERE prv.status = 'approved'
                AND prv.property_owner_id = ?
                AND (
                    (prv.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY prv.tdn = BINARY o.TDN)
                    OR (prv.new_owner_name IS NOT NULL AND BINARY o.Lname LIKE BINARY CONCAT('%', TRIM(SUBSTRING_INDEX(prv.new_owner_name, ',', 1)), '%'))
                )
            )
        ");
        $owner_ids_query->execute([$owner_id, $owner_id]);
        $owner_ids = $owner_ids_query->fetchAll(PDO::FETCH_COLUMN);
        
        error_log("Owner IDs found: " . count($owner_ids));
        error_log("Owner ID list: " . json_encode($owner_ids));
        
        // If no owner IDs found, return empty array
        if (empty($owner_ids)) {
            error_log("No owner records found for this owner account");
            return [];
        }
        
        // STEP 2: Get ALL properties for these owner IDs from property table
        $placeholders = str_repeat('?,', count($owner_ids) - 1) . '?';
        
        $sql = "
            SELECT DISTINCT
                p.Property_ID as id,
                p.TDN as tdn,
                COALESCE(p.Property_Identification_No, p.PIN) as Property_Identification_No,
                p.Kind_of_Property,
                p.Classification,
                COALESCE(
                    a.unit_value,
                    pr.unit_value,
                    CASE 
                        WHEN p.Area > 0 THEN p.Area * 1000
                        ELSE 0
                    END
                ) as unit_value,
                p.Actual_Use as actual_use,
                p.Lot_No as lot_no,
                CONCAT(o.Fname, ' ', COALESCE(o.Mname, ''), ' ', o.Lname) as owner_name_display,
                o.Fname as fname,
                o.Mname as mname,
                o.Lname as lname,
                o.Address as owner_address,
                p.Barangay as barangay,
                COALESCE(p.Area, 0) as Area,
                'approved' as status,
                NOW() as created_at,
                NOW() as approved_at,
                ? as submitted_by_owner_id,
                'property_table' as source
            FROM property p
            LEFT JOIN owner o ON p.Owner_ID = o.owner_id
            LEFT JOIN (
                SELECT Property_ID, unit_value, area,
                       ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC, Assessment_ID DESC) as rn
                FROM assessment
            ) a ON p.Property_ID = a.Property_ID AND a.rn = 1
            LEFT JOIN pending_registrations pr ON (
                (p.TDN IS NOT NULL AND p.TDN != '' AND BINARY p.TDN = BINARY pr.tdn)
                OR (COALESCE(p.Property_Identification_No, p.PIN) IS NOT NULL 
                    AND COALESCE(p.Property_Identification_No, p.PIN) != '' 
                    AND BINARY COALESCE(p.Property_Identification_No, p.PIN) = BINARY pr.pin)
            ) AND pr.status = 'approved'
            WHERE p.Owner_ID IN ($placeholders)
            ORDER BY p.Property_ID DESC
        ";
        
        $params = array_merge([$owner_id], $owner_ids);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        error_log("Properties found in property table: " . count($properties));
        
        // Add formatted owner_name to each property
        $properties = array_map(function($property) {
            if (isset($property['owner_name_display'])) {
                $property['owner_name'] = $property['owner_name_display'];
            } else {
                $property['owner_name'] = trim($property['fname'] . ' ' . ($property['mname'] ?? '') . ' ' . $property['lname']);
            }
            
            // Ensure Area and unit_value are numeric
            $property['Area'] = floatval($property['Area'] ?? 0);
            $property['unit_value'] = floatval($property['unit_value'] ?? 0);
            
            return $property;
        }, $properties);
        
        return $properties;
    } catch (PDOException $e) {
        error_log("Error fetching owner properties: " . $e->getMessage());
        return [];
    }
}

// Get approved properties for the logged-in owner (SAME AS owner_properties.php)
$properties = getOwnerApprovedProperties($pdo, $owner_id, $owner['first_name'] ?? 'Unknown', $owner['last_name'] ?? 'User');

// Ensure properties is always an array
if (!is_array($properties)) {
    $properties = [];
}

// Transform properties to match forecasting format
$forecast_properties = [];
foreach ($properties as $prop) {
    // Normalize kind name to match database format (Capitalize first letter)
    $normalized_kind = ucfirst(strtolower(trim($prop['Kind_of_Property'] ?? '')));
    
    $forecast_properties[] = [
        'Property_ID' => $prop['id'],
        'pin' => $prop['Property_Identification_No'],
        'barangay' => getBarangayFromPIN($prop['Property_Identification_No']),
        'kind' => $normalized_kind,
        'class' => $prop['Classification'],
        'unit_value' => $prop['unit_value'],
        'area' => $prop['Area'],
        'current_total_value' => $prop['unit_value'] * $prop['Area']
    ];
}

/**
 * Call Python ML script to get forecast rates
 * Uses Python ML algorithms (ARIMA, weighted average, trend analysis)
 */
function getMLForecastRates($property_kinds) {
    try {
        $python_script = __DIR__ . '/property_trend_analysis/ml_forecast_api.py';
        
        // Check if Python script exists
        if (!file_exists($python_script)) {
            error_log("Warning: Python ML script not found at: $python_script");
            return null;
        }
        
        // Try different Python commands (Windows: py, Linux/Mac: python3, python)
        $python_commands = ['py', 'python3', 'python'];
        $python_cmd = null;
        
        foreach ($python_commands as $cmd) {
            $test_output = shell_exec("$cmd --version 2>&1");
            if (!empty($test_output) && (strpos($test_output, 'Python') !== false || strpos($test_output, 'python') !== false)) {
                $python_cmd = $cmd;
                break;
            }
        }
        
        if (!$python_cmd) {
            error_log("Warning: Python not found. Install Python or use PHP fallback.");
            return null;
        }
        
        // Build command - pass property kinds as arguments
        $kinds_arg = implode(' ', array_map('escapeshellarg', $property_kinds));
        $command = sprintf(
            '%s "%s" %s 2>&1',
            escapeshellcmd($python_cmd),
            $python_script,
            $kinds_arg
        );
        
        // Execute Python script
        $output = shell_exec($command);
        
        if (empty($output)) {
            error_log("Warning: Python ML script returned no output. Command: $command");
            return null;
        }
        
        // Parse JSON response
        $result = json_decode(trim($output), true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            error_log("Error parsing Python ML output: " . json_last_error_msg());
            error_log("Python output: " . substr($output, 0, 500));
            return null;
        }
        
        if (isset($result['success']) && $result['success'] && isset($result['forecast_rates'])) {
            error_log("✅ Python ML forecasting successful");
            return $result['forecast_rates'];
        } else {
            $error = $result['error'] ?? 'Unknown error from Python ML script';
            error_log("Python ML script error: " . $error);
            return null;
        }
        
    } catch (Exception $e) {
        error_log("Error calling Python ML script: " . $e->getMessage());
        return null;
    }
}

/**
 * Fetch manually configured historical growth rates from database
 * This is the data source for Python ML to learn from
 * Returns growth rates by year and kind from historical_growth_rates table
 */
function getHistoricalGrowthRates($pdo) {
    try {
        // Check if historical_growth_rates table exists, if not create it
        $check_table = $pdo->query("SHOW TABLES LIKE 'historical_growth_rates'");
        if ($check_table->rowCount() == 0) {
            error_log("Warning: historical_growth_rates table does not exist. Creating table...");
            
            // Create the table
            $create_sql = "
                CREATE TABLE IF NOT EXISTS `historical_growth_rates` (
                  `id` INT AUTO_INCREMENT PRIMARY KEY,
                  `year` INT NOT NULL,
                  `kind` VARCHAR(100) NOT NULL,
                  `growth_rate` DECIMAL(5,2) NOT NULL,
                  `source` VARCHAR(255) DEFAULT NULL,
                  `notes` TEXT DEFAULT NULL,
                  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                  UNIQUE KEY `unique_year_kind` (`year`, `kind`),
                  INDEX `idx_year` (`year`),
                  INDEX `idx_kind` (`kind`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ";
            $pdo->exec($create_sql);
            
            // Insert default historical data
            $insert_sql = "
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
                (2020, 'Machinery', -1.8, 'Industrial Equipment Import Data', 'Pandemic impact'),
                (2021, 'Machinery', 3.2, 'Industrial Equipment Import Data', 'Recovery period'),
                (2022, 'Machinery', 6.8, 'Industrial Equipment Import Data', 'Growth period'),
                (2023, 'Machinery', 8.1, 'Industrial Equipment Import Data', 'Peak growth'),
                (2024, 'Machinery', 5.4, 'Industrial Equipment Import Data', 'Normalization')
                ON DUPLICATE KEY UPDATE 
                  `growth_rate` = VALUES(`growth_rate`),
                  `source` = VALUES(`source`),
                  `notes` = VALUES(`notes`),
                  `updated_at` = CURRENT_TIMESTAMP
            ";
            $pdo->exec($insert_sql);
        }
        
        // Get manually configured historical growth rates - THIS IS THE ONLY DATA SOURCE
        $sql = "
            SELECT 
                year,
                LTRIM(RTRIM(kind)) as kind,
                growth_rate
            FROM historical_growth_rates
            WHERE growth_rate IS NOT NULL
            ORDER BY kind, year ASC
        ";
        
        $stmt = $pdo->query($sql);
        $manual_rates = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($manual_rates)) {
            error_log("Warning: No historical growth rate data found in historical_growth_rates table.");
            return [];
        }
        
        // Organize by kind and year (normalize kind names)
        $historical_data = [];
        foreach ($manual_rates as $row) {
            $kind = trim($row['kind']);
            // Normalize kind name (capitalize first letter, rest lowercase)
            $kind = ucfirst(strtolower($kind));
            $year = (int)$row['year'];
            $rate = (float)$row['growth_rate'];
            
            if (!isset($historical_data[$kind])) {
                $historical_data[$kind] = [];
            }
            $historical_data[$kind][$year] = $rate;
        }
        
        return $historical_data;
        
    } catch (PDOException $e) {
        error_log("Error fetching historical growth rates: " . $e->getMessage());
        return [];
    } catch (Exception $e) {
        error_log("Error in getHistoricalGrowthRates: " . $e->getMessage());
        return [];
    }
}

/**
 * Machine Learning / AI-based forecast calculation
 * Learns patterns from manually fed historical data
 * Uses time series analysis, trend detection, and pattern recognition
 */
function calculateForecastFromHistorical($historical_growth_rates, $kind, $forecast_years) {
    // Normalize kind name for matching
    $normalized_kind = ucfirst(strtolower(trim($kind)));
    
    // Try to find matching kind (exact match first, then try variations)
    $growth_rates = [];
    if (isset($historical_growth_rates[$normalized_kind])) {
        $growth_rates = $historical_growth_rates[$normalized_kind];
    } elseif (isset($historical_growth_rates[$kind])) {
        $growth_rates = $historical_growth_rates[$kind];
    } else {
        // Try case-insensitive search
        foreach ($historical_growth_rates as $db_kind => $rates) {
            if (strcasecmp($db_kind, $kind) == 0 || strcasecmp($db_kind, $normalized_kind) == 0) {
                $growth_rates = $rates;
                break;
            }
        }
    }
    
    if (empty($growth_rates)) {
        // No historical data - cannot make predictions without training data
        error_log("Warning: No historical data found for kind: {$kind} (normalized: {$normalized_kind}). Available kinds: " . implode(', ', array_keys($historical_growth_rates)));
        $forecast_rates = [];
        foreach ($forecast_years as $year) {
            $forecast_rates[$year] = 0.0; // Return 0 if no data
        }
        return $forecast_rates;
    }
    
    // Sort by year to ensure chronological order
    ksort($growth_rates);
    $values = array_values($growth_rates);
    $years = array_keys($growth_rates);
    $n = count($values);
    
    if ($n < 2) {
        // Not enough training data - need at least 2 data points for ML
        $avg = $n > 0 ? array_sum($values) / $n : 0.0;
        $forecast_rates = [];
        foreach ($forecast_years as $year) {
            $forecast_rates[$year] = round($avg, 2);
        }
        return $forecast_rates;
    }
    
    // === MACHINE LEARNING / AI PREDICTION ALGORITHM ===
    
    // 1. Calculate weighted moving average (ML: Give more importance to recent patterns)
    // Recent 3 years get 60% weight, overall average gets 40%
    $recent_avg = array_sum(array_slice($values, -3)) / min(3, $n);
    $overall_avg = array_sum($values) / $n;
    
    // 2. Trend Analysis (ML: Detect direction and strength of trend)
    $changes = [];
    for ($i = 1; $i < $n; $i++) {
        $changes[] = $values[$i] - $values[$i-1];
    }
    $avg_change = count($changes) > 0 ? array_sum($changes) / count($changes) : 0;
    
    // 3. Momentum Calculation (ML: Detect acceleration/deceleration)
    $recent_changes = array_slice($changes, -2);
    $momentum = count($recent_changes) > 0 ? array_sum($recent_changes) / count($recent_changes) : 0;
    
    // 4. Volatility Analysis (ML: Measure market stability)
    $volatility = 0;
    foreach ($values as $v) {
        $volatility += abs($v - $overall_avg);
    }
    $volatility = $volatility / $n;
    
    // 5. Pattern Recognition (ML: ARIMA-like approach)
    // Combine recent average (60%), overall average (40%), and momentum (20%)
    $base_prediction = ($recent_avg * 0.6) + ($overall_avg * 0.4) + ($momentum * 0.2);
    
    // 6. Market Stabilization Factor (ML: Predict natural deceleration)
    // Higher volatility leads to more deceleration (markets tend to stabilize)
    $deceleration_factor = min(0.99, max(0.95, 1 - ($volatility / 100)));
    
    // 7. Generate ML-based forecasts for each future year
    $forecast_rates = [];
    $running_rate = $base_prediction;
    
    foreach ($forecast_years as $year_offset => $year) {
        // Apply ML-predicted rate with gradual stabilization
        $forecast_rates[$year] = round($running_rate, 2);
        
        // Gradually apply deceleration (ML: Markets tend to normalize over time)
        $running_rate = $running_rate * $deceleration_factor;
    }
    
    return $forecast_rates;
}

// Get unique kinds from properties
$property_kinds = array_unique(array_column($forecast_properties, 'kind'));
if (empty($property_kinds)) {
    // Default kinds if no properties
    $property_kinds = ['Land', 'Building', 'Machinery'];
}

// Try to get forecasts from Python ML first
$forecast_rates = getMLForecastRates($property_kinds);

// If Python ML fails, fall back to PHP-based ML
if ($forecast_rates === null || empty($forecast_rates)) {
    error_log("Python ML not available, falling back to PHP-based ML");
    
    // Fetch historical growth rates from database
    $historical_growth_rates = getHistoricalGrowthRates($pdo);
    
    // Calculate forecast rates using PHP ML (fallback)
    $forecast_rates = [];
    foreach ($property_kinds as $kind) {
        $forecast_rates[$kind] = calculateForecastFromHistorical($historical_growth_rates, $kind, [2025, 2026, 2027, 2028, 2029, 2030]);
    }
    
    // If no historical data exists for a kind, use default rates
    $default_kinds = ['Land', 'Building', 'Machinery'];
    foreach ($default_kinds as $kind) {
        if (!isset($forecast_rates[$kind])) {
            $forecast_rates[$kind] = calculateForecastFromHistorical($historical_growth_rates, $kind, [2025, 2026, 2027, 2028, 2029, 2030]);
        }
    }
}

// Calculate property counts by kind
$total_properties = count($forecast_properties);
$property_counts = [
    'Land' => 0,
    'Building' => 0,
    'Machinery' => 0
];

foreach ($forecast_properties as $prop) {
    $kind = ucfirst(strtolower(trim($prop['kind'])));
    if (isset($property_counts[$kind])) {
        $property_counts[$kind]++;
    } else {
        // For any other kind, categorize it
        $property_counts['Land']++; // Default to Land if unknown
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unit Value Forecasting - My Properties</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <style>
        body {
            background: #f5f5f5;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .container-fluid {
            max-width: 1800px;
            margin: 20px auto;
            padding: 20px;
        }
        .page-header {
            background: #0066ff;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .page-header h1 {
            color: white;
            margin: 0 0 10px 0;
        }
        .page-header p {
            color: rgba(255, 255, 255, 0.9);
        }
        .portfolio-summary {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .portfolio-summary h2 {
            color: #0066ff;
            margin: 0 0 20px 0;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .summary-card {
            background: #0066ff;
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .summary-card.green {
            background: #0066ff;
        }
        .summary-card.gold {
            background: #0066ff;
        }
        .summary-label {
            font-size: 0.9rem;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        .summary-value {
            font-size: 2rem;
            font-weight: bold;
        }
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 25px;
            margin-bottom: 30px;
        }
        
        @media (max-width: 1400px) {
            .properties-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }
        
        @media (max-width: 1024px) {
            .properties-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .properties-grid {
                grid-template-columns: 1fr;
            }
        }
        
        .property-card {
            background: white;
            border-radius: 15px;
            padding: 30px 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            height: 200px;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .property-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.25);
        }
        
        @media (max-width: 768px) {
            .property-card {
                padding: 20px 15px;
                height: 180px;
            }
        }
        .property-badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
            display: inline-block;
        }
        .badge-land { background: #43e97b; color: white; }
        .badge-building { background: #fa709a; color: white; }
        .badge-machinery { background: #30cfd0; color: white; }
        .forecast-table {
            width: 100%;
            margin-top: 20px;
            border-collapse: collapse;
            font-size: 0.85rem;
        }
        .forecast-table th {
            background: #f8f9fa;
            padding: 8px 6px;
            text-align: center;
            font-weight: bold;
            border-bottom: 2px solid #dee2e6;
            font-size: 0.8rem;
        }
        .forecast-table td {
            padding: 8px 6px;
            text-align: center;
            border-bottom: 1px solid #dee2e6;
        }
        .forecast-table tr.current-year {
            background: #fff3cd;
        }
        .forecast-table tr.forecast-year {
            background: #d4edda;
        }
        .value-cell {
            font-weight: bold;
            color: #28a745;
        }
        .increase-cell {
            color: #28a745;
            font-size: 0.9rem;
        }
        .back-btn {
            position: fixed;
            top: 20px;
            left: 20px;
            background: white;
            padding: 10px 20px;
            border-radius: 25px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.2);
            text-decoration: none;
            color: #667eea;
            font-weight: bold;
            z-index: 1000;
        }
        .back-btn:hover {
            background: #667eea;
            color: white;
        }
        .type-breakdown {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }
        .type-card {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        .type-card h4 {
            margin: 0 0 10px 0;
            font-size: 1.1rem;
        }
        
        .property-card h3 {
            font-size: 1.3rem;
            margin: 10px 0;
            color: #333;
            line-height: 1.3;
        }
        
        .property-card .current-value-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        @media (max-width: 768px) {
            .property-card .current-value-grid {
                grid-template-columns: 1fr;
            }
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.7);
            animation: fadeIn 0.3s;
        }
        
        .modal.active {
            display: block;
        }
        
        .modal-content {
            background-color: white;
            margin: 2% auto;
            padding: 0;
            border-radius: 15px;
            width: 90%;
            max-width: 1200px;
            max-height: 90vh;
            overflow-y: auto;
            animation: slideDown 0.3s;
            box-shadow: 0 10px 50px rgba(0,0,0,0.5);
        }
        
        .modal-header {
            background: #0066ff;
            color: white;
            padding: 25px 30px;
            border-radius: 15px 15px 0 0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .modal-header h2 {
            margin: 0;
            font-size: 1.5rem;
        }
        
        .modal-close {
            color: white;
            font-size: 2rem;
            font-weight: bold;
            cursor: pointer;
            background: none;
            border: none;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: background 0.3s;
        }
        
        .modal-close:hover {
            background: rgba(255,255,255,0.2);
        }
        
        .modal-body {
            padding: 30px;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        
        @keyframes slideDown {
            from {
                transform: translateY(-50px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        
        .property-card-icon {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.8;
        }
        
        .property-card h3 {
            font-size: 1.3rem;
            margin: 10px 0;
            color: #333;
        }
        
        .property-card .pin-text {
            font-size: 1rem;
            color: #6c757d;
            margin: 5px 0;
        }
    </style>
</head>
<body>

<a href="owner_dashboard.php" class="back-btn">
    <i class="fas fa-arrow-left"></i> Back to Dashboard
</a>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fas fa-chart-line"></i> Unit Value Forecasting</h1>
        <p style="color: rgba(255, 255, 255, 0.9); margin: 10px 0 0 0;">
            <i class="fas fa-database"></i> AI-Powered Property Value Predictions for Your Properties
        </p>
    </div>

    <!-- Portfolio Summary -->
    <div class="portfolio-summary">
        <h2><i class="fas fa-briefcase"></i> Your Properties Forecast</h2>
        
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-label">Total Properties</div>
                <div class="summary-value"><?= $total_properties ?></div>
            </div>
            
            <div class="summary-card green">
                <div class="summary-label">
                    <i class="fas fa-map-marked-alt"></i> Land Properties
                </div>
                <div class="summary-value"><?= $property_counts['Land'] ?></div>
            </div>
            
            <div class="summary-card">
                <div class="summary-label">
                    <i class="fas fa-building"></i> Building Properties
                </div>
                <div class="summary-value"><?= $property_counts['Building'] ?></div>
            </div>
            
            <div class="summary-card gold">
                <div class="summary-label">
                    <i class="fas fa-cogs"></i> Machinery Properties
                </div>
                <div class="summary-value"><?= $property_counts['Machinery'] ?></div>
            </div>
        </div>
    </div>

    <!-- Individual Property Forecasts -->
    <h2 style="color: #333; margin: 30px 0 20px 0;">
        <i class="fas fa-home"></i> Individual Property Forecasts
    </h2>

    <div class="properties-grid">
    <?php foreach ($forecast_properties as $property): ?>
    <div class="property-card" onclick="openModal(<?= $property['Property_ID'] ?>)">
        <div class="property-card-icon">
            <?php if ($property['kind'] == 'Land'): ?>
                <i class="fas fa-map-marked-alt" style="color: #43e97b;"></i>
            <?php elseif ($property['kind'] == 'Building'): ?>
                <i class="fas fa-building" style="color: #fa709a;"></i>
            <?php else: ?>
                <i class="fas fa-cogs" style="color: #30cfd0;"></i>
            <?php endif; ?>
        </div>
        <span class="property-badge badge-<?= strtolower($property['kind']) ?>">
            <?= $property['kind'] ?>
        </span>
        <h3><?= $property['kind'] ?> Property</h3>
        <div class="pin-text">
            <i class="fas fa-barcode"></i> <?= $property['pin'] ?>
        </div>
    </div>
    <?php endforeach; ?>
    </div>

    <!-- Modal for Property Details -->
    <div id="propertyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitle">Property Details</h2>
                <button class="modal-close" onclick="closeModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalBody">
                <!-- Content will be inserted here -->
            </div>
        </div>
    </div>

</div>

<script>
// Store property data for modal
const propertyData = <?php 
// Prepare property data array for JSON encoding
$js_property_data = [];
foreach ($forecast_properties as $property) {
    $kind = $property['kind'];
    $default_rate = 5.0; // Default 5% if no forecast data
    
    // Calculate forecast values - 2025 is first forecasted year based on historical data
    $forecast_values = [$property['current_total_value']]; // 2024/2025 base value
    $running_value = $property['current_total_value'];
    foreach ([2025, 2026, 2027, 2028, 2029, 2030] as $year) {
        $growth_rate = isset($forecast_rates[$kind][$year]) ? $forecast_rates[$kind][$year] : $default_rate;
        $running_value = $running_value * (1 + $growth_rate / 100);
        $forecast_values[] = $running_value;
    }
    
    $js_property_data[$property['Property_ID']] = [
        'id' => (int)$property['Property_ID'],
        'pin' => $property['pin'],
        'barangay' => $property['barangay'],
        'kind' => $property['kind'],
        'class' => $property['class'],
        'unit_value' => (float)$property['unit_value'],
        'area' => (float)$property['area'],
        'current_total_value' => (float)$property['current_total_value'],
        'chartData' => [
            'years' => [2025, 2026, 2027, 2028, 2029, 2030],
            'values' => $forecast_values
        ],
        'forecastRates' => [
            2025 => (float)(isset($forecast_rates[$kind][2025]) ? $forecast_rates[$kind][2025] : $default_rate),
            2026 => (float)(isset($forecast_rates[$kind][2026]) ? $forecast_rates[$kind][2026] : $default_rate),
            2027 => (float)(isset($forecast_rates[$kind][2027]) ? $forecast_rates[$kind][2027] : $default_rate),
            2028 => (float)(isset($forecast_rates[$kind][2028]) ? $forecast_rates[$kind][2028] : $default_rate),
            2029 => (float)(isset($forecast_rates[$kind][2029]) ? $forecast_rates[$kind][2029] : $default_rate),
            2030 => (float)(isset($forecast_rates[$kind][2030]) ? $forecast_rates[$kind][2030] : $default_rate)
        ]
    ];
}
echo json_encode($js_property_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>;

// Function to open modal
function openModal(propertyId) {
    const property = propertyData[propertyId];
    const modal = document.getElementById('propertyModal');
    const modalTitle = document.getElementById('modalTitle');
    const modalBody = document.getElementById('modalBody');
    
    // Set modal title
    modalTitle.innerHTML = `<i class="fas fa-home"></i> ${property.kind} Property Details`;
    
    // Calculate forecast values
    const forecast2025UnitValue = property.unit_value * (1 + property.forecastRates[2025] / 100);
    const forecast2025Increase = property.unit_value * (property.forecastRates[2025] / 100);
    
    let forecast2030UnitValue = property.unit_value;
    for (let y = 2025; y <= 2030; y++) {
        forecast2030UnitValue = forecast2030UnitValue * (1 + property.forecastRates[y] / 100);
    }
    const forecast2030Increase = forecast2030UnitValue - property.unit_value;
    const forecast2030Growth = ((forecast2030UnitValue / property.unit_value - 1) * 100);
    
    // Build modal content
    let content = `
        <div style="margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0;">
            <div style="display: flex; justify-content: space-between; align-items: start; flex-wrap: wrap; gap: 10px;">
                <div>
                    <h3 style="margin: 0 0 10px 0; color: #667eea;">
                        ${property.kind} Property <small style="color: #6c757d;">(${property.class})</small>
                    </h3>
                    <p style="margin: 5px 0; color: #6c757d;">
                        <i class="fas fa-map-marker-alt"></i> ${property.barangay}<br>
                        <i class="fas fa-barcode"></i> PIN: ${property.pin}<br>
                        <i class="fas fa-ruler-combined"></i> ${property.area.toLocaleString('en-PH', {minimumFractionDigits: 2})} sqm
                    </p>
                </div>
                <span class="property-badge badge-${property.kind.toLowerCase()}">
                    ${property.kind}
                </span>
            </div>
        </div>
        
        <!-- Current Value Highlight -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">Current Unit Value</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #333;">
                        ₱${property.unit_value.toLocaleString('en-PH', {minimumFractionDigits: 2})}
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">2025 Forecasted Unit Value</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #007bff;">
                        ₱${forecast2025UnitValue.toLocaleString('en-PH', {minimumFractionDigits: 2})}
                    </div>
                    <div style="font-size: 0.85rem; color: #28a745;">
                        +₱${forecast2025Increase.toLocaleString('en-PH', {minimumFractionDigits: 2})} (+${property.forecastRates[2025]}%)
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">2030 Forecasted Unit Value</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #dc3545;">
                        ₱${forecast2030UnitValue.toLocaleString('en-PH', {minimumFractionDigits: 2})}
                    </div>
                    <div style="font-size: 0.85rem; color: #28a745;">
                        +₱${forecast2030Increase.toLocaleString('en-PH', {minimumFractionDigits: 2})} (+${forecast2030Growth.toFixed(2)}%)
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Forecast Table -->
        <table class="forecast-table">
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Current Unit Value (₱)</th>
                    <th>Growth Rate (%)</th>
                    <th>Estimated Annual Increase (₱)</th>
                    <th>Forecasted Unit Value (₱)</th>
                </tr>
            </thead>
            <tbody>`;
    
    // Start with the current (base) unit value
    let currentUnitValue = property.unit_value;
    const forecastYears = [2025, 2026, 2027, 2028, 2029, 2030];
    
    // Generate rows for each forecast year
    forecastYears.forEach((year) => {
        if (property.forecastRates && property.forecastRates[year] !== undefined) {
            const growthRatePercent = property.forecastRates[year];
            const growthRate = growthRatePercent / 100;
            
            // Current Unit Value: unit value at the start of this year
            const currentUnitValueDisplay = currentUnitValue;
            
            // Estimated Annual Increase = Growth Rate × Current Unit Value
            const estimatedAnnualIncrease = currentUnitValue * growthRate;
            
            // Forecasted Unit Value = Current Unit Value + Estimated Annual Increase
            const forecastedUnitValue = currentUnitValue + estimatedAnnualIncrease;
        
        content += `
                <tr class="forecast-year">
                    <td><strong>${year}</strong></td>
                    <td class="value-cell">₱${currentUnitValueDisplay.toLocaleString('en-PH', {minimumFractionDigits: 2})}</td>
                    <td>${growthRatePercent >= 0 ? '+' : ''}${growthRatePercent.toFixed(2)}%</td>
                    <td class="increase-cell">${estimatedAnnualIncrease >= 0 ? '+' : ''}₱${estimatedAnnualIncrease.toLocaleString('en-PH', {minimumFractionDigits: 2})}</td>
                    <td class="value-cell">₱${forecastedUnitValue.toLocaleString('en-PH', {minimumFractionDigits: 2})}</td>
                </tr>`;
            
            // Update current unit value for next year (compound growth)
            currentUnitValue = forecastedUnitValue;
        } else {
            // Fallback if rate not available
            content += `
                <tr class="forecast-year">
                    <td><strong>${year}</strong></td>
                    <td class="value-cell">₱${currentUnitValue.toLocaleString('en-PH', {minimumFractionDigits: 2})}</td>
                    <td>—</td>
                    <td>—</td>
                    <td class="value-cell">₱${currentUnitValue.toLocaleString('en-PH', {minimumFractionDigits: 2})}</td>
                </tr>`;
        }
    });
    
    content += `
            </tbody>
        </table>
    `;
    
    modalBody.innerHTML = content;
    
    // Show modal
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

// Function to close modal
function closeModal() {
    const modal = document.getElementById('propertyModal');
    modal.classList.remove('active');
    document.body.style.overflow = 'auto';
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('propertyModal');
    if (event.target == modal) {
        closeModal();
    }
}

// Close modal on Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeModal();
    }
});
</script>

</body>
</html>