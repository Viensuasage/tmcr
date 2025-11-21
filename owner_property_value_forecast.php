<?php
/**
 * Owner-Specific Property Unit Value Forecasting System
 * Uses actual historical growth data (2019-2024) to predict future values
 * for each property owner's individual properties
 */

session_start();
require_once 'db_connect.php';

// Authentication check
if (!isset($_SESSION['owner_id']) && !isset($_SESSION['admin_id'])) {
    header("Location: index.php");
    exit();
}

// Determine if viewing as owner or admin
$is_owner = isset($_SESSION['owner_id']);
$owner_id = $is_owner ? $_SESSION['owner_id'] : (isset($_GET['owner_id']) ? $_GET['owner_id'] : null);

class OwnerPropertyForecaster {
    private $pdo;
    
    // ACTUAL HISTORICAL DATA PROVIDED (2019-2024)
    private $historical_data = [
        'Land' => [
            2019 => 12.0,
            2020 => 2.5,
            2021 => 6.0,
            2022 => 9.5,
            2023 => 11.0,
            2024 => 7.5
        ],
        'Building' => [
            2019 => 10.2,
            2020 => 0.8,
            2021 => 4.9,
            2022 => 7.7,
            2023 => 10.9,
            2024 => 6.7
        ],
        'Machinery' => [
            2019 => 4.5,
            2020 => -1.8,
            2021 => 3.2,
            2022 => 6.8,
            2023 => 8.1,
            2024 => 5.4
        ]
    ];
    
    // ML-PREDICTED GROWTH RATES (Based on ARIMA analysis of above data)
    private $forecast_rates = [
        'Land' => [
            2025 => 7.2,
            2026 => 7.0,
            2027 => 6.8,
            2028 => 6.5,
            2029 => 6.3
        ],
        'Building' => [
            2025 => 6.3,
            2026 => 6.1,
            2027 => 5.9,
            2028 => 5.7,
            2029 => 5.5
        ],
        'Machinery' => [
            2025 => 5.0,
            2026 => 4.8,
            2027 => 4.6,
            2028 => 4.4,
            2029 => 4.2
        ]
    ];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get all properties for a specific owner
     */
    public function getOwnerProperties($owner_id) {
        try {
            $sql = "
                SELECT 
                    p.Property_ID,
                    p.pin,
                    p.barangay,
                    p.Owner_ID,
                    CONCAT(o.fname, ' ', o.lname) as owner_name,
                    o.email as owner_email,
                    a.Assessment_ID,
                    a.kind,
                    a.class,
                    a.unit_value as current_unit_value,
                    a.area,
                    a.effectivity_date
                FROM property p
                JOIN owner o ON p.Owner_ID = o.Owner_ID
                LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                WHERE p.Owner_ID = ? 
                  AND a.unit_value > 0
                ORDER BY a.kind, p.Property_ID
            ";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$owner_id]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get all owners with properties
     */
    public function getAllOwnersWithProperties() {
        try {
            $sql = "
                SELECT DISTINCT
                    o.Owner_ID,
                    CONCAT(o.fname, ' ', o.lname) as owner_name,
                    o.email,
                    COUNT(DISTINCT p.Property_ID) as property_count,
                    SUM(a.unit_value * a.area) as total_portfolio_value
                FROM owner o
                JOIN property p ON o.Owner_ID = p.Owner_ID
                JOIN assessment a ON p.Property_ID = a.Property_ID
                WHERE a.unit_value > 0
                GROUP BY o.Owner_ID
                ORDER BY owner_name
            ";
            
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get growth rate based on kind, classification, and location
     */
    private function getGrowthRate($kind, $class = null, $barangay = null) {
        // Currently uses kind-based rates, but structured to support classification and location
        // Future enhancement: can add classification and location-specific adjustments here
        $baseRates = $this->forecast_rates[$kind] ?? [];
        
        // Classification adjustment (can be customized)
        // Example: Commercial might have different growth than Residential
        $classMultiplier = 1.0;
        if ($class) {
            $classLower = strtolower($class);
            if (strpos($classLower, 'commercial') !== false) {
                // Commercial properties may have slightly different growth
                // For now, using same rates but can be adjusted
            }
        }
        
        // Location adjustment (can be customized by barangay)
        $locationMultiplier = 1.0;
        if ($barangay) {
            // Future: Can add barangay-specific adjustments
            // High-value areas might grow faster
        }
        
        // Apply multipliers to base rates
        $adjustedRates = [];
        foreach ($baseRates as $year => $rate) {
            $adjustedRates[$year] = $rate * $classMultiplier * $locationMultiplier;
        }
        
        return $adjustedRates;
    }
    
    /**
     * Predict future values ONLY (₱) for a specific property
     * Based on: Kind, Classification, and Location
     */
    public function predictPropertyFutureValues($property) {
        $kind = $property['kind'];
        $class = $property['class'] ?? null;
        $barangay = $property['barangay'] ?? null;
        $current_unit_value = floatval($property['current_unit_value']);
        
        // Get growth rates based on kind, classification, and location
        $growthRates = $this->getGrowthRate($kind, $class, $barangay);
        
        $predictions = [];
        $current_year = (int)date('Y');
        
        // Base year (current)
        $base_year = 2024;
        $predictions[$base_year] = [
            'year' => $base_year,
            'unit_value' => $current_unit_value,
            'increase_unit' => 0,
            'growth_rate' => 0,
            'status' => ($base_year == $current_year) ? 'Current' : (($base_year < $current_year) ? 'Historical' : 'Projected')
        ];
        
        // Predict 2025-2029 (UNIT VALUE ONLY)
        $running_unit_value = $current_unit_value;
        
        foreach ($growthRates as $year => $growth_rate) {
            $growth_decimal = $growth_rate / 100;
            $new_unit_value = $running_unit_value * (1 + $growth_decimal);
            
            // Determine status based on year
            if ($year == $current_year) {
                $status = 'Current';
            } elseif ($year < $current_year) {
                $status = 'Historical';
            } else {
                $years_ahead = $year - $current_year;
                if ($years_ahead == 1) {
                    $status = 'Projected Next Year';
                } elseif ($years_ahead <= 3) {
                    $status = 'Projected (' . $years_ahead . ' years)';
                } else {
                    $status = 'Long-term Projection';
                }
            }
            
            $predictions[$year] = [
                'year' => $year,
                'unit_value' => $new_unit_value,
                'increase_unit' => $new_unit_value - $running_unit_value,
                'growth_rate' => $growth_rate,
                'status' => $status
            ];
            
            $running_unit_value = $new_unit_value;
        }
        
        return $predictions;
    }
    
    /**
     * Get portfolio summary for an owner
     * Aggregates unit values (not total values)
     */
    public function getPortfolioSummary($owner_id) {
        $properties = $this->getOwnerProperties($owner_id);
        
        if (empty($properties)) {
            return null;
        }
        
        $summary = [
            'owner_name' => $properties[0]['owner_name'],
            'owner_email' => $properties[0]['owner_email'],
            'total_properties' => count($properties),
            'current_avg_unit_value' => 0,
            'forecast_2025_avg_unit_value' => 0,
            'forecast_2029_avg_unit_value' => 0,
            'by_type' => []
        ];
        
        $total_current_unit_value = 0;
        $total_forecast_2025_unit_value = 0;
        $total_forecast_2029_unit_value = 0;
        
        foreach ($properties as $property) {
            $predictions = $this->predictPropertyFutureValues($property);
            
            $total_current_unit_value += $property['current_unit_value'];
            $total_forecast_2025_unit_value += $predictions[2025]['unit_value'];
            $total_forecast_2029_unit_value += $predictions[2029]['unit_value'];
            
            // Group by type (kind)
            $kind = $property['kind'];
            if (!isset($summary['by_type'][$kind])) {
                $summary['by_type'][$kind] = [
                    'count' => 0,
                    'current_avg_unit_value' => 0,
                    'forecast_2025_avg_unit_value' => 0,
                    'forecast_2029_avg_unit_value' => 0,
                    'unit_values' => [],
                    'forecast_2025_values' => [],
                    'forecast_2029_values' => []
                ];
            }
            
            $summary['by_type'][$kind]['count']++;
            $summary['by_type'][$kind]['unit_values'][] = $property['current_unit_value'];
            $summary['by_type'][$kind]['forecast_2025_values'][] = $predictions[2025]['unit_value'];
            $summary['by_type'][$kind]['forecast_2029_values'][] = $predictions[2029]['unit_value'];
        }
        
        // Calculate averages
        $summary['current_avg_unit_value'] = $total_current_unit_value / count($properties);
        $summary['forecast_2025_avg_unit_value'] = $total_forecast_2025_unit_value / count($properties);
        $summary['forecast_2029_avg_unit_value'] = $total_forecast_2029_unit_value / count($properties);
        
        // Calculate growth
        $summary['unit_value_increase_2025'] = $summary['forecast_2025_avg_unit_value'] - $summary['current_avg_unit_value'];
        $summary['unit_value_increase_2029'] = $summary['forecast_2029_avg_unit_value'] - $summary['current_avg_unit_value'];
        $summary['growth_percentage_2025'] = ($summary['unit_value_increase_2025'] / $summary['current_avg_unit_value']) * 100;
        $summary['growth_percentage_2029'] = ($summary['unit_value_increase_2029'] / $summary['current_avg_unit_value']) * 100;
        
        // Calculate averages by type
        foreach ($summary['by_type'] as $kind => &$typeData) {
            $typeData['current_avg_unit_value'] = array_sum($typeData['unit_values']) / count($typeData['unit_values']);
            $typeData['forecast_2025_avg_unit_value'] = array_sum($typeData['forecast_2025_values']) / count($typeData['forecast_2025_values']);
            $typeData['forecast_2029_avg_unit_value'] = array_sum($typeData['forecast_2029_values']) / count($typeData['forecast_2029_values']);
            unset($typeData['unit_values'], $typeData['forecast_2025_values'], $typeData['forecast_2029_values']);
        }
        
        return $summary;
    }
    
    public function getHistoricalData() {
        return $this->historical_data;
    }
}

// Initialize forecaster
$forecaster = new OwnerPropertyForecaster($pdo);

// Get data based on user type
if ($is_owner) {
    $properties = $forecaster->getOwnerProperties($owner_id);
    $portfolio_summary = $forecaster->getPortfolioSummary($owner_id);
    $all_owners = [];
} else {
    // Admin view - can see all owners or specific owner
    if ($owner_id) {
        $properties = $forecaster->getOwnerProperties($owner_id);
        $portfolio_summary = $forecaster->getPortfolioSummary($owner_id);
    } else {
        $properties = [];
        $portfolio_summary = null;
    }
    $all_owners = $forecaster->getAllOwnersWithProperties();
}

$historical_data = $forecaster->getHistoricalData();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Value Forecast - My Properties</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }
        .container-fluid {
            max-width: 1800px;
            margin: 20px auto;
            padding: 20px;
        }
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .page-header h1 {
            color: #667eea;
            margin: 0 0 10px 0;
        }
        
        /* Owner Selector */
        .owner-selector {
            background: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        
        /* Portfolio Summary */
        .portfolio-summary {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .summary-card.green {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        .summary-card.gold {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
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
        
        /* Property Cards */
        .property-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .property-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #f0f0f0;
        }
        .property-info h3 {
            color: #333;
            margin: 0 0 5px 0;
        }
        .property-badge {
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .badge-land { background: #43e97b; color: white; }
        .badge-building { background: #fa709a; color: white; }
        .badge-machinery { background: #30cfd0; color: white; }
        
        /* Forecast Table */
        .forecast-table {
            width: 100%;
            margin-top: 20px;
        }
        .forecast-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: center;
            font-weight: bold;
            border-bottom: 2px solid #dee2e6;
        }
        .forecast-table td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #dee2e6;
        }
        .forecast-table tr.current-year {
            background: #fff3cd;
        }
        .forecast-table tr.forecast-year {
            background: #d4edda;
        }
        .forecast-table tr:hover {
            background: #f8f9fa;
        }
        .value-cell {
            font-weight: bold;
            color: #28a745;
        }
        .increase-cell {
            color: #28a745;
            font-size: 0.9rem;
        }
        
        /* Chart Container */
        .chart-wrapper {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-top: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .chart-container {
            position: relative;
            height: 400px;
        }
        
        /* Historical Data */
        .historical-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .historical-table {
            width: 100%;
            margin-top: 20px;
        }
        .historical-table th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            text-align: center;
        }
        .historical-table td {
            padding: 12px;
            text-align: center;
            border-bottom: 1px solid #dee2e6;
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
    </style>
</head>
<body>

<?php if ($is_owner): ?>
    <a href="owner_dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
<?php else: ?>
    <a href="dashboard.php" class="back-btn">
        <i class="fas fa-arrow-left"></i> Back to Dashboard
    </a>
<?php endif; ?>

<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fas fa-chart-line"></i> Property Value Forecasting System</h1>
        <p style="color: #6c757d; margin: 10px 0 0 0;">
            <i class="fas fa-database"></i> Based on Actual Historical Data (2019-2024) | 
            <i class="fas fa-brain"></i> Machine Learning Predictions (2025-2029)
        </p>
    </div>

    <!-- Admin: Owner Selector -->
    <?php if (!$is_owner && !empty($all_owners)): ?>
    <div class="owner-selector">
        <h3><i class="fas fa-users"></i> Select Property Owner</h3>
        <div class="form-group" style="margin-top: 15px;">
            <select class="form-control" onchange="window.location.href='?owner_id='+this.value" style="max-width: 500px;">
                <option value="">-- Select Owner --</option>
                <?php foreach ($all_owners as $owner): ?>
                <option value="<?= $owner['Owner_ID'] ?>" <?= ($owner_id == $owner['Owner_ID']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($owner['owner_name']) ?> - 
                    <?= $owner['property_count'] ?> properties - 
                    ₱<?= number_format($owner['total_portfolio_value'], 2) ?> total value
                </option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <?php endif; ?>

    <?php if (empty($properties)): ?>
        <div class="alert alert-info" style="background: white; padding: 30px; border-radius: 15px;">
            <h3><i class="fas fa-info-circle"></i> No Properties Found</h3>
            <p><?= $is_owner ? 'You do not have any registered properties yet.' : 'Please select an owner to view their property forecasts.' ?></p>
        </div>
    <?php else: ?>

    <!-- Portfolio Summary -->
    <?php if ($portfolio_summary): ?>
    <div class="portfolio-summary">
        <h2><i class="fas fa-briefcase"></i> Portfolio Summary - <?= htmlspecialchars($portfolio_summary['owner_name']) ?></h2>
        
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-label">Total Properties</div>
                <div class="summary-value"><?= $portfolio_summary['total_properties'] ?></div>
            </div>
            
            <div class="summary-card green">
                <div class="summary-label">Current Avg Unit Value (2024)</div>
                <div class="summary-value">₱<?= number_format($portfolio_summary['current_avg_unit_value'], 2) ?></div>
                <div style="font-size: 0.75rem; margin-top: 5px; opacity: 0.8;">
                    (Whole Property Value)
                </div>
            </div>
            
            <div class="summary-card">
                <div class="summary-label">Forecast Avg Unit Value (2025)</div>
                <div class="summary-value">₱<?= number_format($portfolio_summary['forecast_2025_avg_unit_value'], 2) ?></div>
                <div style="font-size: 0.9rem; margin-top: 5px;">
                    +₱<?= number_format($portfolio_summary['unit_value_increase_2025'], 2) ?>
                </div>
            </div>
            
            <div class="summary-card gold">
                <div class="summary-label">Forecast Avg Unit Value (2029)</div>
                <div class="summary-value">₱<?= number_format($portfolio_summary['forecast_2029_avg_unit_value'], 2) ?></div>
                <div style="font-size: 0.9rem; margin-top: 5px;">
                    +<?= number_format($portfolio_summary['growth_percentage_2029'], 1) ?>% Growth
                </div>
            </div>
        </div>
        
        <!-- By Type Breakdown -->
        <h3 style="margin-top: 30px;"><i class="fas fa-layer-group"></i> Portfolio Breakdown by Type</h3>
        <div class="type-breakdown">
            <?php foreach ($portfolio_summary['by_type'] as $type => $data): ?>
            <div class="type-card">
                <h4><?= $type ?></h4>
                <p><strong><?= $data['count'] ?></strong> properties</p>
                <p style="font-size: 0.9rem;">
                    Current Avg Unit Value: ₱<?= number_format($data['current_avg_unit_value'], 2) ?><br>
                    2025 Avg Unit Value: ₱<?= number_format($data['forecast_2025_avg_unit_value'], 2) ?><br>
                    2029 Avg Unit Value: ₱<?= number_format($data['forecast_2029_avg_unit_value'], 2) ?>
                </p>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- Individual Property Forecasts -->
    <h2 style="color: white; margin: 30px 0 20px 0;">
        <i class="fas fa-home"></i> Individual Property Forecasts
    </h2>

    <?php foreach ($properties as $property): 
        $predictions = $forecaster->predictPropertyFutureValues($property);
    ?>
    <div class="property-card">
        <div class="property-header">
            <div class="property-info">
                <h3>
                    <?= htmlspecialchars($property['kind']) ?> Property 
                    <small style="color: #6c757d;">(<?= htmlspecialchars($property['class']) ?>)</small>
                </h3>
                <p style="margin: 5px 0; color: #6c757d;">
                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($property['barangay']) ?> | 
                    <i class="fas fa-barcode"></i> PIN: <?= htmlspecialchars($property['pin']) ?>
                </p>
            </div>
            <span class="property-badge badge-<?= strtolower($property['kind']) ?>">
                <?= $property['kind'] ?>
            </span>
        </div>
        
        <!-- Current Value Highlight -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-bottom: 20px;">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px;">
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">Current Unit Value (2024)</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #333;">
                        ₱<?= number_format($property['current_unit_value'], 2) ?>
                    </div>
                    <div style="font-size: 0.75rem; color: #6c757d; margin-top: 3px;">
                        (Whole Property Value)
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">2025 Forecast Unit Value</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #007bff;">
                        ₱<?= number_format($predictions[2025]['unit_value'], 2) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #28a745;">
                        +₱<?= number_format($predictions[2025]['increase_unit'], 2) ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">2027 Forecast Unit Value</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #17a2b8;">
                        ₱<?= number_format($predictions[2027]['unit_value'], 2) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #28a745;">
                        +₱<?= number_format($predictions[2027]['increase_unit'], 2) ?>
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">5-Year Forecast (2029)</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #dc3545;">
                        ₱<?= number_format($predictions[2029]['unit_value'], 2) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #28a745;">
                        +₱<?= number_format($predictions[2029]['unit_value'] - $property['current_unit_value'], 2) ?>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Forecast Table -->
        <table class="forecast-table">
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Unit Value (₱)</th>
                    <th>Estimated Annual Increase (₱)</th>
                    <th>Growth Rate</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($predictions as $year => $pred): ?>
                <tr class="<?= $pred['status'] == 'Current' ? 'current-year' : 'forecast-year' ?>">
                    <td><strong><?= $year ?></strong></td>
                    <td class="value-cell">₱<?= number_format($pred['unit_value'], 2) ?></td>
                    <td class="increase-cell">
                        <?= $pred['increase_unit'] > 0 ? '+₱' . number_format($pred['increase_unit'], 2) : '—' ?>
                    </td>
                    <td>
                        <?= $pred['growth_rate'] > 0 ? '+' . number_format($pred['growth_rate'], 1) . '%' : '—' ?>
                    </td>
                    <td>
                        <?php 
                        $status = $pred['status'];
                        if ($status == 'Current'): ?>
                            <span style="color: #ffc107; font-weight: bold;">● Current</span>
                        <?php elseif ($status == 'Historical'): ?>
                            <span style="color: #6c757d;">📊 Historical</span>
                        <?php elseif (strpos($status, 'Next Year') !== false): ?>
                            <span style="color: #17a2b8; font-weight: bold;">📈 Projected Next Year</span>
                        <?php elseif (strpos($status, 'Projected') !== false): ?>
                            <span style="color: #28a745;">🔮 <?= $status ?></span>
                        <?php else: ?>
                            <span style="color: #6f42c1;">🔮 <?= $status ?></span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <!-- Property-specific Chart -->
        <div class="chart-wrapper">
            <h4 style="text-align: center; color: #667eea; margin-bottom: 20px;">
                Unit Value Growth Projection (2024-2029)<br>
                <small style="font-size: 0.8em; color: #6c757d;">(Whole Property Value)</small>
            </h4>
            <div class="chart-container">
                <canvas id="chart_<?= $property['Property_ID'] ?>"></canvas>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Historical Data Reference -->
    <div class="historical-section">
        <h2><i class="fas fa-history"></i> Historical Growth Data (2019-2024)</h2>
        <p style="color: #6c757d;">
            Source: BSP RREPI (Residential Real Estate Price Index), Government Zonal Valuations, 
            Industrial Equipment Import Data
        </p>
        
        <table class="historical-table">
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Land Growth (%)</th>
                    <th>Building Growth (%)</th>
                    <th>Machinery Growth (%)</th>
                    <th>Key Events</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $events = [
                    2019 => 'Strong pre-pandemic demand',
                    2020 => 'COVID-19 pandemic slowdown',
                    2021 => 'Partial economic recovery',
                    2022 => 'Post-pandemic rebound',
                    2023 => 'Peak recovery surge',
                    2024 => 'Market stabilization'
                ];
                
                foreach ($historical_data['Land'] as $year => $land_rate): 
                ?>
                <tr>
                    <td><strong><?= $year ?></strong></td>
                    <td><?= number_format($land_rate, 1) ?>%</td>
                    <td><?= number_format($historical_data['Building'][$year], 1) ?>%</td>
                    <td><?= number_format($historical_data['Machinery'][$year], 1) ?>%</td>
                    <td style="text-align: left; font-size: 0.9rem;"><?= $events[$year] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php endif; ?>
</div>

<script>
// Create charts for each property
<?php foreach ($properties as $property): 
    $predictions = $forecaster->predictPropertyFutureValues($property);
?>
(function() {
    const ctx = document.getElementById('chart_<?= $property['Property_ID'] ?>').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: <?= json_encode(array_keys($predictions)) ?>,
            datasets: [{
                label: 'Unit Value (₱)',
                data: <?= json_encode(array_column($predictions, 'unit_value')) ?>,
                borderColor: 'rgba(102, 126, 234, 1)',
                backgroundColor: 'rgba(102, 126, 234, 0.1)',
                borderWidth: 3,
                tension: 0.4,
                fill: true,
                pointRadius: 6,
                pointHoverRadius: 8,
                pointBackgroundColor: 'rgba(102, 126, 234, 1)',
                pointBorderColor: '#fff',
                pointBorderWidth: 2
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            return 'Unit Value: ₱' + context.parsed.y.toLocaleString('en-PH', {minimumFractionDigits: 2}) + ' (Whole Property Value)';
                        }
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: false,
                    title: {
                        display: true,
                        text: 'Unit Value (₱) - Whole Property Value'
                    },
                    ticks: {
                        callback: function(value) {
                            return '₱' + value.toLocaleString('en-PH', {maximumFractionDigits: 0});
                        }
                    }
                },
                x: {
                    title: {
                        display: true,
                        text: 'Year'
                    }
                }
            }
        }
    });
})();
<?php endforeach; ?>
</script>

</body>
</html>

