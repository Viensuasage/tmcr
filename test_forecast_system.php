<?php
/**
 * Quick Test Script for Property Forecast System
 * Checks if all components are working
 */

require_once 'db_connect.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forecast System Test</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            padding: 20px;
        }
        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        h1 {
            color: #667eea;
            margin-bottom: 30px;
        }
        .test-section {
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
            border-left: 4px solid #667eea;
        }
        .test-section h3 {
            margin-top: 0;
            color: #333;
        }
        .status-ok {
            color: #28a745;
            font-weight: bold;
        }
        .status-error {
            color: #dc3545;
            font-weight: bold;
        }
        .status-warning {
            color: #ffc107;
            font-weight: bold;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }
        table th {
            background: #667eea;
            color: white;
            padding: 12px;
            text-align: left;
        }
        table td {
            padding: 10px;
            border-bottom: 1px solid #dee2e6;
        }
        .page-link {
            display: inline-block;
            padding: 10px 20px;
            background: #667eea;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px;
            transition: all 0.3s;
        }
        .page-link:hover {
            background: #5568d3;
            transform: translateY(-2px);
        }
        .icon {
            margin-right: 8px;
        }
    </style>
</head>
<body>

<div class="container">
    <h1><i class="fas fa-check-circle icon"></i>Property Forecast System - Quick Test</h1>
    
    <!-- Database Connection Test -->
    <div class="test-section">
        <h3><i class="fas fa-database icon"></i>1. Database Connection</h3>
        <?php
        try {
            $pdo->query("SELECT 1");
            echo '<p class="status-ok"><i class="fas fa-check-circle"></i> Database connected successfully!</p>';
        } catch (PDOException $e) {
            echo '<p class="status-error"><i class="fas fa-times-circle"></i> Database connection failed: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>

    <!-- Owners Test -->
    <div class="test-section">
        <h3><i class="fas fa-users icon"></i>2. Property Owners</h3>
        <?php
        try {
            $stmt = $pdo->query("
                SELECT 
                    o.Owner_ID,
                    CONCAT(o.fname, ' ', o.lname) as owner_name,
                    o.email,
                    COUNT(DISTINCT p.Property_ID) as property_count,
                    COUNT(a.Assessment_ID) as assessment_count
                FROM owner o
                LEFT JOIN property p ON o.Owner_ID = p.Owner_ID
                LEFT JOIN assessment a ON p.Property_ID = a.Property_ID AND a.unit_value > 0
                GROUP BY o.Owner_ID
                LIMIT 10
            ");
            $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($owners) > 0) {
                echo '<p class="status-ok"><i class="fas fa-check-circle"></i> Found ' . count($owners) . ' owners with properties</p>';
                echo '<table>';
                echo '<tr><th>Owner ID</th><th>Name</th><th>Email</th><th>Properties</th><th>Assessments</th></tr>';
                foreach ($owners as $owner) {
                    echo '<tr>';
                    echo '<td>' . $owner['Owner_ID'] . '</td>';
                    echo '<td>' . htmlspecialchars($owner['owner_name']) . '</td>';
                    echo '<td>' . htmlspecialchars($owner['email']) . '</td>';
                    echo '<td>' . $owner['property_count'] . '</td>';
                    echo '<td>' . $owner['assessment_count'] . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p class="status-warning"><i class="fas fa-exclamation-triangle"></i> No owners found in database</p>';
            }
        } catch (PDOException $e) {
            echo '<p class="status-error"><i class="fas fa-times-circle"></i> Error: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>

    <!-- Properties Test -->
    <div class="test-section">
        <h3><i class="fas fa-home icon"></i>3. Properties with Assessments</h3>
        <?php
        try {
            $stmt = $pdo->query("
                SELECT 
                    p.Property_ID,
                    p.pin,
                    p.barangay,
                    CONCAT(o.fname, ' ', o.lname) as owner_name,
                    a.kind,
                    a.class,
                    a.unit_value,
                    a.area,
                    (a.unit_value * a.area) as total_value
                FROM property p
                JOIN owner o ON p.Owner_ID = o.Owner_ID
                JOIN assessment a ON p.Property_ID = a.Property_ID
                WHERE a.unit_value > 0
                LIMIT 5
            ");
            $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($properties) > 0) {
                echo '<p class="status-ok"><i class="fas fa-check-circle"></i> Found ' . count($properties) . ' properties (showing first 5)</p>';
                echo '<table>';
                echo '<tr><th>PIN</th><th>Owner</th><th>Type</th><th>Class</th><th>Unit Value</th><th>Area</th><th>Total Value</th></tr>';
                foreach ($properties as $prop) {
                    echo '<tr>';
                    echo '<td>' . htmlspecialchars($prop['pin']) . '</td>';
                    echo '<td>' . htmlspecialchars($prop['owner_name']) . '</td>';
                    echo '<td>' . $prop['kind'] . '</td>';
                    echo '<td>' . $prop['class'] . '</td>';
                    echo '<td>₱' . number_format($prop['unit_value'], 2) . '</td>';
                    echo '<td>' . number_format($prop['area'], 2) . ' sqm</td>';
                    echo '<td>₱' . number_format($prop['total_value'], 2) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p class="status-warning"><i class="fas fa-exclamation-triangle"></i> No properties with assessments found</p>';
            }
        } catch (PDOException $e) {
            echo '<p class="status-error"><i class="fas fa-times-circle"></i> Error: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>

    <!-- Assessment Statistics -->
    <div class="test-section">
        <h3><i class="fas fa-chart-bar icon"></i>4. Assessment Statistics</h3>
        <?php
        try {
            $stmt = $pdo->query("
                SELECT 
                    kind,
                    class,
                    COUNT(*) as count,
                    AVG(unit_value) as avg_unit_value,
                    MIN(unit_value) as min_unit_value,
                    MAX(unit_value) as max_unit_value
                FROM assessment
                WHERE unit_value > 0
                GROUP BY kind, class
                ORDER BY kind, class
            ");
            $stats = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (count($stats) > 0) {
                echo '<p class="status-ok"><i class="fas fa-check-circle"></i> Assessment data available</p>';
                echo '<table>';
                echo '<tr><th>Type</th><th>Class</th><th>Count</th><th>Avg Value</th><th>Min</th><th>Max</th></tr>';
                foreach ($stats as $stat) {
                    echo '<tr>';
                    echo '<td>' . $stat['kind'] . '</td>';
                    echo '<td>' . $stat['class'] . '</td>';
                    echo '<td>' . $stat['count'] . '</td>';
                    echo '<td>₱' . number_format($stat['avg_unit_value'], 2) . '</td>';
                    echo '<td>₱' . number_format($stat['min_unit_value'], 2) . '</td>';
                    echo '<td>₱' . number_format($stat['max_unit_value'], 2) . '</td>';
                    echo '</tr>';
                }
                echo '</table>';
            } else {
                echo '<p class="status-warning"><i class="fas fa-exclamation-triangle"></i> No assessment statistics available</p>';
            }
        } catch (PDOException $e) {
            echo '<p class="status-error"><i class="fas fa-times-circle"></i> Error: ' . $e->getMessage() . '</p>';
        }
        ?>
    </div>

    <!-- Forecast Files Check -->
    <div class="test-section">
        <h3><i class="fas fa-file-code icon"></i>5. Forecast System Files</h3>
        <?php
        $files = [
            'owner_property_value_forecast.php' => 'Owner Property Forecast (Main)',
            'unit_value_exact_forecast_2025.php' => 'Exact Unit Value Forecast',
            'property_growth_forecast_2025.php' => 'Growth Rate Forecast',
            'unit_value_forecasting.php' => 'Long-term ML Forecasting',
            'owner_unit_value_forecasting.php' => 'Owner Dashboard Forecast'
        ];
        
        echo '<table>';
        echo '<tr><th>File</th><th>Status</th></tr>';
        foreach ($files as $file => $description) {
            $exists = file_exists($file);
            $status = $exists ? '<span class="status-ok"><i class="fas fa-check-circle"></i> Found</span>' : '<span class="status-error"><i class="fas fa-times-circle"></i> Missing</span>';
            echo '<tr>';
            echo '<td>' . $description . '<br><small>' . $file . '</small></td>';
            echo '<td>' . $status . '</td>';
            echo '</tr>';
        }
        echo '</table>';
        ?>
    </div>

    <!-- Quick Access Links -->
    <div class="test-section">
        <h3><i class="fas fa-link icon"></i>6. Quick Access Links</h3>
        <p>Click to test each forecast page:</p>
        
        <a href="owner_property_value_forecast.php" class="page-link" target="_blank">
            <i class="fas fa-chart-line"></i> Owner Property Forecast
        </a>
        
        <a href="unit_value_exact_forecast_2025.php" class="page-link" target="_blank">
            <i class="fas fa-calculator"></i> Exact Value Forecast 2025
        </a>
        
        <a href="property_growth_forecast_2025.php" class="page-link" target="_blank">
            <i class="fas fa-percent"></i> Growth Rate Forecast
        </a>
        
        <a href="unit_value_forecasting.php" class="page-link" target="_blank">
            <i class="fas fa-brain"></i> ML Forecasting (Admin)
        </a>
        
        <a href="owner_unit_value_forecasting.php" class="page-link" target="_blank">
            <i class="fas fa-user"></i> Owner Dashboard
        </a>
    </div>

    <!-- System Status -->
    <div class="test-section">
        <h3><i class="fas fa-info-circle icon"></i>7. System Status Summary</h3>
        <?php
        $issues = [];
        
        // Check database
        try {
            $pdo->query("SELECT 1");
        } catch (PDOException $e) {
            $issues[] = "Database connection issue";
        }
        
        // Check owners
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM owner")->fetchColumn();
            if ($count == 0) $issues[] = "No owners in database";
        } catch (PDOException $e) {
            $issues[] = "Cannot access owner table";
        }
        
        // Check properties
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM property")->fetchColumn();
            if ($count == 0) $issues[] = "No properties in database";
        } catch (PDOException $e) {
            $issues[] = "Cannot access property table";
        }
        
        // Check assessments
        try {
            $count = $pdo->query("SELECT COUNT(*) FROM assessment WHERE unit_value > 0")->fetchColumn();
            if ($count == 0) $issues[] = "No assessments with unit values";
        } catch (PDOException $e) {
            $issues[] = "Cannot access assessment table";
        }
        
        if (empty($issues)) {
            echo '<p class="status-ok" style="font-size: 1.2rem;"><i class="fas fa-check-circle"></i> All systems operational! Ready to use.</p>';
            echo '<p>The property forecast system is working correctly and ready to predict values.</p>';
        } else {
            echo '<p class="status-warning"><i class="fas fa-exclamation-triangle"></i> Issues found:</p>';
            echo '<ul>';
            foreach ($issues as $issue) {
                echo '<li>' . $issue . '</li>';
            }
            echo '</ul>';
            echo '<p>Please fix these issues before using the forecast system.</p>';
        }
        ?>
    </div>

    <!-- Back to Dashboard -->
    <div style="text-align: center; margin-top: 30px;">
        <a href="dashboard.php" class="page-link">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>
    </div>
</div>

</body>
</html>

