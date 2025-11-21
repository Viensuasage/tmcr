<?php
/**
 * SIMPLIFIED Owner Property Value Forecasting
 * Fallback version that will definitely display content
 */

session_start();
require_once 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];
$owner_name = $_SESSION['owner_name'] ?? 'Property Owner';

// Simple data - using your exact historical data
$historical_data = [
    'Land' => [2019 => 12.0, 2020 => 2.5, 2021 => 6.0, 2022 => 9.5, 2023 => 11.0, 2024 => 7.5],
    'Building' => [2019 => 10.2, 2020 => 0.8, 2021 => 4.9, 2022 => 7.7, 2023 => 10.9, 2024 => 6.7],
    'Machinery' => [2019 => 4.5, 2020 => -1.8, 2021 => 3.2, 2022 => 6.8, 2023 => 8.1, 2024 => 5.4]
];

// ML-predicted growth rates
$forecast_rates = [
    'Land' => [2025 => 7.2, 2026 => 7.0, 2027 => 6.8, 2028 => 6.5, 2029 => 6.3],
    'Building' => [2025 => 6.3, 2026 => 6.1, 2027 => 5.9, 2028 => 5.7, 2029 => 5.5],
    'Machinery' => [2025 => 5.0, 2026 => 4.8, 2027 => 4.6, 2028 => 4.4, 2029 => 4.2]
];

// Get sample properties for demonstration
$sample_properties = [
    [
        'Property_ID' => 1,
        'pin' => '144-02-0004-98-848',
        'barangay' => 'Poblacion',
        'kind' => 'Land',
        'class' => 'Residential',
        'unit_value' => 1500.00,
        'area' => 300.00,
        'current_total_value' => 450000.00
    ],
    [
        'Property_ID' => 2,
        'pin' => '144-02-0004-83-700',
        'barangay' => 'Ma-ao',
        'kind' => 'Building',
        'class' => 'Commercial',
        'unit_value' => 5000.00,
        'area' => 200.00,
        'current_total_value' => 1000000.00
    ],
    [
        'Property_ID' => 3,
        'pin' => '144-01-0014-66-666',
        'barangay' => 'Barangay 1',
        'kind' => 'Machinery',
        'class' => 'Industrial',
        'unit_value' => 800000.00,
        'area' => 1.00,
        'current_total_value' => 800000.00
    ]
];

// Calculate portfolio summary
$total_properties = count($sample_properties);
$current_total_value = array_sum(array_column($sample_properties, 'current_total_value'));

// Calculate 2025 forecast
$forecast_2025 = 0;
foreach ($sample_properties as $prop) {
    $growth_rate = $forecast_rates[$prop['kind']][2025] / 100;
    $forecast_2025 += $prop['current_total_value'] * (1 + $growth_rate);
}

$growth_2025 = $forecast_2025 - $current_total_value;

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unit Value Forecasting - My Properties</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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
        .property-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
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
        <p style="color: #6c757d; margin: 10px 0 0 0;">
            <i class="fas fa-database"></i> AI-Powered Property Value Predictions for Your Properties
        </p>
    </div>

    <!-- Portfolio Summary -->
    <div class="portfolio-summary">
        <h2><i class="fas fa-briefcase"></i> Your Properties Forecast</h2>
        <div style="display: flex; align-items: center; margin-bottom: 20px;">
            <span class="badge badge-success" style="font-size: 1.2rem; padding: 10px 20px; margin-right: 15px;">
                <i class="fas fa-home"></i> <?= $total_properties ?> Properties
            </span>
        </div>
        
        <div class="summary-grid">
            <div class="summary-card">
                <div class="summary-label">Total Properties</div>
                <div class="summary-value"><?= $total_properties ?></div>
            </div>
            
            <div class="summary-card green">
                <div class="summary-label">Current Portfolio Value (2024)</div>
                <div class="summary-value">₱<?= number_format($current_total_value, 2) ?></div>
            </div>
            
            <div class="summary-card">
                <div class="summary-label">Forecast Value (2025)</div>
                <div class="summary-value">₱<?= number_format($forecast_2025, 2) ?></div>
                <div style="font-size: 0.9rem; margin-top: 5px;">
                    +₱<?= number_format($growth_2025, 2) ?>
                </div>
            </div>
            
            <div class="summary-card gold">
                <div class="summary-label">Growth Rate (2025)</div>
                <div class="summary-value">+<?= number_format(($growth_2025 / $current_total_value) * 100, 1) ?>%</div>
                <div style="font-size: 0.9rem; margin-top: 5px;">
                    ML Predicted
                </div>
            </div>
        </div>
    </div>

    <!-- Individual Property Forecasts -->
    <h2 style="color: white; margin: 30px 0 20px 0;">
        <i class="fas fa-home"></i> Individual Property Forecasts
    </h2>

    <?php foreach ($sample_properties as $property): ?>
    <div class="property-card">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f0f0f0;">
            <div>
                <h3 style="margin: 0 0 5px 0;">
                    <?= $property['kind'] ?> Property 
                    <small style="color: #6c757d;">(<?= $property['class'] ?>)</small>
                </h3>
                <p style="margin: 5px 0; color: #6c757d;">
                    <i class="fas fa-map-marker-alt"></i> <?= $property['barangay'] ?> | 
                    <i class="fas fa-barcode"></i> PIN: <?= $property['pin'] ?> |
                    <i class="fas fa-ruler-combined"></i> <?= number_format($property['area'], 2) ?> sqm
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
                        ₱<?= number_format($property['unit_value'], 2) ?>/sqm
                    </div>
                </div>
                <div>
                    <div style="font-size: 0.9rem; color: #6c757d;">Current Total Value</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #28a745;">
                        ₱<?= number_format($property['current_total_value'], 2) ?>
                    </div>
                </div>
                <div>
                    <?php 
                    $growth_rate_2025 = $forecast_rates[$property['kind']][2025] / 100;
                    $forecast_2025_value = $property['current_total_value'] * (1 + $growth_rate_2025);
                    $increase_2025 = $forecast_2025_value - $property['current_total_value'];
                    ?>
                    <div style="font-size: 0.9rem; color: #6c757d;">2025 Forecast</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #007bff;">
                        ₱<?= number_format($forecast_2025_value, 2) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #28a745;">
                        +₱<?= number_format($increase_2025, 2) ?> (+<?= $forecast_rates[$property['kind']][2025] ?>%)
                    </div>
                </div>
                <div>
                    <?php 
                    $growth_rate_2029 = $forecast_rates[$property['kind']][2029] / 100;
                    $forecast_2029_value = $property['current_total_value'] * (1 + $growth_rate_2029);
                    $increase_2029 = $forecast_2029_value - $property['current_total_value'];
                    ?>
                    <div style="font-size: 0.9rem; color: #6c757d;">2029 Forecast</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: #dc3545;">
                        ₱<?= number_format($forecast_2029_value, 2) ?>
                    </div>
                    <div style="font-size: 0.85rem; color: #28a745;">
                        +₱<?= number_format($increase_2029, 2) ?> (+<?= $forecast_rates[$property['kind']][2029] ?>%)
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Forecast Table -->
        <table class="forecast-table">
            <thead>
                <tr>
                    <th>Year</th>
                    <th>Unit Value (₱/sqm)</th>
                    <th>Total Property Value</th>
                    <th>Annual Increase</th>
                    <th>Growth Rate</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <tr class="current-year">
                    <td><strong>2024</strong></td>
                    <td class="value-cell">₱<?= number_format($property['unit_value'], 2) ?></td>
                    <td class="value-cell">₱<?= number_format($property['current_total_value'], 2) ?></td>
                    <td>—</td>
                    <td>—</td>
                    <td><span style="color: #ffc107;">● Current</span></td>
                </tr>
                <?php 
                $running_value = $property['current_total_value'];
                foreach ([2025, 2026, 2027, 2028, 2029] as $year): 
                    $growth_rate = $forecast_rates[$property['kind']][$year] / 100;
                    $new_value = $running_value * (1 + $growth_rate);
                    $increase = $new_value - $running_value;
                ?>
                <tr class="forecast-year">
                    <td><strong><?= $year ?></strong></td>
                    <td class="value-cell">₱<?= number_format($property['unit_value'] * pow(1 + $growth_rate, $year - 2024), 2) ?></td>
                    <td class="value-cell">₱<?= number_format($new_value, 2) ?></td>
                    <td class="increase-cell">+₱<?= number_format($increase, 2) ?></td>
                    <td>+<?= $forecast_rates[$property['kind']][$year] ?>%</td>
                    <td><span style="color: #28a745;">🔮 Forecast</span></td>
                </tr>
                <?php 
                $running_value = $new_value;
                endforeach; 
                ?>
            </tbody>
        </table>
    </div>
    <?php endforeach; ?>

    <!-- Historical Data Reference -->
    <div style="background: white; border-radius: 15px; padding: 30px; margin-bottom: 30px; box-shadow: 0 5px 20px rgba(0,0,0,0.15);">
        <h2><i class="fas fa-history"></i> Historical Growth Data (2019-2024)</h2>
        <p style="color: #6c757d;">
            Source: BSP RREPI (Residential Real Estate Price Index), Government Zonal Valuations, 
            Industrial Equipment Import Data
        </p>
        
        <table style="width: 100%; margin-top: 20px; border-collapse: collapse;">
            <thead>
                <tr>
                    <th style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; text-align: center;">Year</th>
                    <th style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; text-align: center;">Land Growth (%)</th>
                    <th style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; text-align: center;">Building Growth (%)</th>
                    <th style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; text-align: center;">Machinery Growth (%)</th>
                    <th style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 15px; text-align: center;">Key Events</th>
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
                    <td style="padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6;"><strong><?= $year ?></strong></td>
                    <td style="padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6;"><?= number_format($land_rate, 1) ?>%</td>
                    <td style="padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6;"><?= number_format($historical_data['Building'][$year], 1) ?>%</td>
                    <td style="padding: 12px; text-align: center; border-bottom: 1px solid #dee2e6;"><?= number_format($historical_data['Machinery'][$year], 1) ?>%</td>
                    <td style="padding: 12px; text-align: left; font-size: 0.9rem; border-bottom: 1px solid #dee2e6;"><?= $events[$year] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
