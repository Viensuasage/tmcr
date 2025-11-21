<?php
/**
 * Exact Unit Value Forecasting for 2025
 * Predicts actual unit values (₱/sqm) based on current data + ML growth rates
 */

session_start();
require_once 'db_connect.php';

// Check authentication
if (!isset($_SESSION['admin_id']) && !isset($_SESSION['owner_id'])) {
    // Uncomment to require login
    // header("Location: index.php");
    // exit();
}

class ExactUnitValuePredictor {
    private $pdo;
    
    // ML-predicted growth rates for 2025
    private $growth_rates = [
        'Land' => 0.072,      // 7.2%
        'Building' => 0.063,  // 6.3%
        'Machinery' => 0.050  // 5.0%
    ];
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Get current unit values by property type and classification
     */
    public function getCurrentUnitValues() {
        try {
            $sql = "
                SELECT 
                    kind,
                    class,
                    AVG(unit_value) as avg_unit_value,
                    MIN(unit_value) as min_unit_value,
                    MAX(unit_value) as max_unit_value,
                    COUNT(*) as property_count,
                    YEAR(CURRENT_DATE) as current_year
                FROM assessment
                WHERE unit_value > 0
                GROUP BY kind, class
                ORDER BY kind, class
            ";
            
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }
    
    /**
     * Get current values by barangay
     */
    public function getCurrentValuesByBarangay() {
        try {
            $sql = "
                SELECT 
                    p.barangay,
                    a.kind,
                    AVG(a.unit_value) as avg_unit_value,
                    COUNT(*) as property_count
                FROM assessment a
                JOIN property p ON a.Property_ID = p.Property_ID
                WHERE a.unit_value > 0
                GROUP BY p.barangay, a.kind
                ORDER BY p.barangay, a.kind
            ";
            
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Predict 2025 unit values
     */
    public function predict2025Values($currentData) {
        $predictions = [];
        
        foreach ($currentData as $row) {
            $kind = $row['kind'];
            $class = $row['class'];
            $current_avg = floatval($row['avg_unit_value']);
            $current_min = floatval($row['min_unit_value']);
            $current_max = floatval($row['max_unit_value']);
            
            // Get growth rate for this property type
            $growth_rate = $this->growth_rates[$kind] ?? 0.05;
            
            // Calculate 2025 predictions
            $predicted_avg = $current_avg * (1 + $growth_rate);
            $predicted_min = $current_min * (1 + $growth_rate);
            $predicted_max = $current_max * (1 + $growth_rate);
            
            // Calculate monetary increase
            $increase_avg = $predicted_avg - $current_avg;
            
            $predictions[] = [
                'kind' => $kind,
                'class' => $class,
                'current_avg' => $current_avg,
                'current_min' => $current_min,
                'current_max' => $current_max,
                'predicted_avg' => $predicted_avg,
                'predicted_min' => $predicted_min,
                'predicted_max' => $predicted_max,
                'increase_avg' => $increase_avg,
                'growth_rate' => $growth_rate * 100,
                'property_count' => $row['property_count']
            ];
        }
        
        return $predictions;
    }
    
    /**
     * Predict values by barangay
     */
    public function predictByBarangay($barangayData) {
        $predictions = [];
        
        foreach ($barangayData as $row) {
            $kind = $row['kind'];
            $barangay = $row['barangay'];
            $current_avg = floatval($row['avg_unit_value']);
            
            $growth_rate = $this->growth_rates[$kind] ?? 0.05;
            $predicted_avg = $current_avg * (1 + $growth_rate);
            $increase = $predicted_avg - $current_avg;
            
            $predictions[] = [
                'barangay' => $barangay,
                'kind' => $kind,
                'current_avg' => $current_avg,
                'predicted_avg' => $predicted_avg,
                'increase' => $increase,
                'growth_rate' => $growth_rate * 100,
                'property_count' => $row['property_count']
            ];
        }
        
        return $predictions;
    }
    
    /**
     * Get overall statistics
     */
    public function getOverallStats() {
        try {
            $stats = [];
            
            foreach (array_keys($this->growth_rates) as $kind) {
                $sql = "
                    SELECT 
                        AVG(unit_value) as avg_value,
                        MIN(unit_value) as min_value,
                        MAX(unit_value) as max_value,
                        COUNT(*) as total_count,
                        STDDEV(unit_value) as std_dev
                    FROM assessment
                    WHERE kind = ? AND unit_value > 0
                ";
                
                $stmt = $this->pdo->prepare($sql);
                $stmt->execute([$kind]);
                $data = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($data) {
                    $current_avg = floatval($data['avg_value']);
                    $growth_rate = $this->growth_rates[$kind];
                    
                    $stats[$kind] = [
                        'current_avg' => $current_avg,
                        'predicted_avg' => $current_avg * (1 + $growth_rate),
                        'increase' => $current_avg * $growth_rate,
                        'growth_rate' => $growth_rate * 100,
                        'min_value' => floatval($data['min_value']),
                        'max_value' => floatval($data['max_value']),
                        'std_dev' => floatval($data['std_dev']),
                        'total_count' => $data['total_count']
                    ];
                }
            }
            
            return $stats;
            
        } catch (PDOException $e) {
            return [];
        }
    }
}

// Initialize predictor
$predictor = new ExactUnitValuePredictor($pdo);
$currentValues = $predictor->getCurrentUnitValues();
$predictions = $predictor->predict2025Values($currentValues);
$barangayData = $predictor->getCurrentValuesByBarangay();
$barangayPredictions = $predictor->predictByBarangay($barangayData);
$overallStats = $predictor->getOverallStats();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Exact Unit Value Forecast 2025 - Real Property Assessment</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .forecast-container {
            max-width: 1600px;
            margin: 30px auto;
            padding: 20px;
        }
        .header-banner {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            text-align: center;
        }
        .header-banner h1 {
            color: #667eea;
            font-size: 2.5rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card.land {
            border-top: 4px solid #43e97b;
        }
        .stat-card.building {
            border-top: 4px solid #fa709a;
        }
        .stat-card.machinery {
            border-top: 4px solid #30cfd0;
        }
        .stat-header {
            display: flex;
            align-items: center;
            margin-bottom: 20px;
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            margin-right: 15px;
            color: white;
        }
        .stat-icon.land { background: linear-gradient(135deg, #43e97b, #38f9d7); }
        .stat-icon.building { background: linear-gradient(135deg, #fa709a, #fee140); }
        .stat-icon.machinery { background: linear-gradient(135deg, #30cfd0, #330867); }
        
        .value-comparison {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 15px;
            align-items: center;
            margin: 15px 0;
        }
        .value-box {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }
        .value-box.current {
            border: 2px solid #6c757d;
        }
        .value-box.predicted {
            border: 2px solid #28a745;
            background: #d4edda;
        }
        .value-label {
            font-size: 0.85rem;
            color: #6c757d;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 5px;
        }
        .value-amount {
            font-size: 1.8rem;
            font-weight: bold;
            color: #333;
        }
        .arrow-icon {
            font-size: 2rem;
            color: #28a745;
        }
        .increase-badge {
            background: #28a745;
            color: white;
            padding: 8px 15px;
            border-radius: 20px;
            font-weight: bold;
            display: inline-block;
            margin-top: 10px;
        }
        .predictions-table {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
            overflow-x: auto;
        }
        .table-custom {
            width: 100%;
            margin-top: 20px;
        }
        .table-custom th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px 10px;
            text-align: center;
            font-weight: bold;
            font-size: 0.9rem;
        }
        .table-custom td {
            padding: 12px 10px;
            text-align: center;
            border-bottom: 1px solid #dee2e6;
            vertical-align: middle;
        }
        .table-custom tr:hover {
            background: #f8f9fa;
        }
        .property-type-badge {
            padding: 5px 12px;
            border-radius: 15px;
            font-weight: bold;
            font-size: 0.85rem;
            display: inline-block;
        }
        .badge-land { background: #43e97b; color: white; }
        .badge-building { background: #fa709a; color: white; }
        .badge-machinery { background: #30cfd0; color: white; }
        
        .classification-badge {
            padding: 4px 10px;
            border-radius: 10px;
            font-size: 0.8rem;
            background: #e9ecef;
            color: #495057;
        }
        .currency {
            font-weight: bold;
            color: #28a745;
        }
        .growth-indicator {
            color: #28a745;
            font-weight: bold;
        }
        .chart-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .chart-container {
            position: relative;
            height: 400px;
            margin-top: 20px;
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
            transition: all 0.3s;
            z-index: 1000;
        }
        .back-btn:hover {
            background: #667eea;
            color: white;
            transform: scale(1.05);
        }
        .methodology-box {
            background: #f8f9fa;
            border-left: 4px solid #667eea;
            padding: 20px;
            border-radius: 8px;
            margin-top: 20px;
        }
        .barangay-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-top: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .range-display {
            font-size: 0.9rem;
            color: #6c757d;
            margin-top: 5px;
        }
    </style>
</head>
<body>

<a href="dashboard.php" class="back-btn">
    <i class="fas fa-arrow-left"></i> Back to Dashboard
</a>

<div class="forecast-container">
    <!-- Header -->
    <div class="header-banner">
        <h1><i class="fas fa-calculator"></i> Exact Unit Value Forecast 2025</h1>
        <p style="font-size: 1.2rem; color: #6c757d;">
            Predicted Property Unit Values (₱/sqm) Based on Current Data + ML Growth Rates
        </p>
        <p style="font-size: 0.9rem; color: #999; margin-top: 10px;">
            <i class="fas fa-database"></i> Real Database Values | 
            <i class="fas fa-brain"></i> ARIMA Machine Learning | 
            <i class="fas fa-calendar"></i> <?= date('F j, Y') ?>
        </p>
    </div>

    <!-- Overall Statistics -->
    <div class="stats-overview">
        <?php foreach ($overallStats as $kind => $stats): ?>
        <div class="stat-card <?= strtolower($kind) ?>">
            <div class="stat-header">
                <div class="stat-icon <?= strtolower($kind) ?>">
                    <?php if ($kind == 'Land'): ?>
                        <i class="fas fa-map-marked-alt"></i>
                    <?php elseif ($kind == 'Building'): ?>
                        <i class="fas fa-building"></i>
                    <?php else: ?>
                        <i class="fas fa-cog"></i>
                    <?php endif; ?>
                </div>
                <div>
                    <h3 style="margin: 0;"><?= $kind ?></h3>
                    <p style="margin: 0; color: #6c757d; font-size: 0.9rem;">
                        <?= number_format($stats['total_count']) ?> Properties
                    </p>
                </div>
            </div>
            
            <div class="value-comparison">
                <div class="value-box current">
                    <div class="value-label">2024 Current</div>
                    <div class="value-amount">₱<?= number_format($stats['current_avg'], 2) ?></div>
                    <div class="range-display">
                        Range: ₱<?= number_format($stats['min_value'], 0) ?> - ₱<?= number_format($stats['max_value'], 0) ?>
                    </div>
                </div>
                
                <div class="arrow-icon">
                    <i class="fas fa-arrow-right"></i>
                </div>
                
                <div class="value-box predicted">
                    <div class="value-label">2025 Forecast</div>
                    <div class="value-amount">₱<?= number_format($stats['predicted_avg'], 2) ?></div>
                    <div class="range-display growth-indicator">
                        +<?= number_format($stats['growth_rate'], 1) ?>% Growth
                    </div>
                </div>
            </div>
            
            <div class="increase-badge">
                <i class="fas fa-arrow-up"></i> 
                Increase: ₱<?= number_format($stats['increase'], 2) ?>/sqm
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Detailed Predictions by Classification -->
    <div class="predictions-table">
        <h2 style="color: #667eea; margin-bottom: 10px;">
            <i class="fas fa-list-alt"></i> Detailed Unit Value Predictions by Classification
        </h2>
        <p style="color: #6c757d; margin-bottom: 20px;">
            Current values from database + ML-predicted growth rates
        </p>
        
        <table class="table-custom">
            <thead>
                <tr>
                    <th>Property Type</th>
                    <th>Classification</th>
                    <th>Properties</th>
                    <th>2024 Current<br><small>(Avg/sqm)</small></th>
                    <th>2024 Range<br><small>(Min-Max)</small></th>
                    <th>2025 Forecast<br><small>(Avg/sqm)</small></th>
                    <th>2025 Range<br><small>(Min-Max)</small></th>
                    <th>Increase<br><small>(₱/sqm)</small></th>
                    <th>Growth<br>Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($predictions as $pred): ?>
                <tr>
                    <td>
                        <span class="property-type-badge badge-<?= strtolower($pred['kind']) ?>">
                            <?= $pred['kind'] ?>
                        </span>
                    </td>
                    <td>
                        <span class="classification-badge"><?= $pred['class'] ?></span>
                    </td>
                    <td><?= number_format($pred['property_count']) ?></td>
                    <td class="currency">₱<?= number_format($pred['current_avg'], 2) ?></td>
                    <td style="font-size: 0.85rem;">
                        ₱<?= number_format($pred['current_min'], 0) ?><br>
                        ₱<?= number_format($pred['current_max'], 0) ?>
                    </td>
                    <td class="currency" style="background: #d4edda;">
                        ₱<?= number_format($pred['predicted_avg'], 2) ?>
                    </td>
                    <td style="font-size: 0.85rem; background: #d4edda;">
                        ₱<?= number_format($pred['predicted_min'], 0) ?><br>
                        ₱<?= number_format($pred['predicted_max'], 0) ?>
                    </td>
                    <td class="growth-indicator">
                        +₱<?= number_format($pred['increase_avg'], 2) ?>
                    </td>
                    <td class="growth-indicator">
                        +<?= number_format($pred['growth_rate'], 1) ?>%
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        
        <div class="methodology-box">
            <h4><i class="fas fa-info-circle"></i> Calculation Method</h4>
            <p><strong>Formula:</strong> 2025 Forecast = Current Value × (1 + Growth Rate)</p>
            <p style="margin-top: 10px;">
                <strong>Example (Residential Land):</strong><br>
                Current: ₱<?= isset($predictions[0]) ? number_format($predictions[0]['current_avg'], 2) : '0.00' ?>/sqm<br>
                Growth Rate: <?= isset($predictions[0]) ? number_format($predictions[0]['growth_rate'], 1) : '0' ?>%<br>
                Forecast: ₱<?= isset($predictions[0]) ? number_format($predictions[0]['predicted_avg'], 2) : '0.00' ?>/sqm
            </p>
        </div>
    </div>

    <!-- Predictions by Barangay -->
    <?php if (!empty($barangayPredictions)): ?>
    <div class="barangay-section">
        <h2 style="color: #667eea; margin-bottom: 20px;">
            <i class="fas fa-map-marker-alt"></i> Unit Value Forecasts by Barangay
        </h2>
        
        <table class="table-custom">
            <thead>
                <tr>
                    <th>Barangay</th>
                    <th>Property Type</th>
                    <th>Properties</th>
                    <th>Current Value<br><small>(₱/sqm)</small></th>
                    <th>2025 Forecast<br><small>(₱/sqm)</small></th>
                    <th>Increase</th>
                    <th>Growth Rate</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($barangayPredictions as $bPred): ?>
                <tr>
                    <td><strong><?= htmlspecialchars($bPred['barangay']) ?></strong></td>
                    <td>
                        <span class="property-type-badge badge-<?= strtolower($bPred['kind']) ?>">
                            <?= $bPred['kind'] ?>
                        </span>
                    </td>
                    <td><?= number_format($bPred['property_count']) ?></td>
                    <td class="currency">₱<?= number_format($bPred['current_avg'], 2) ?></td>
                    <td class="currency" style="background: #d4edda;">
                        ₱<?= number_format($bPred['predicted_avg'], 2) ?>
                    </td>
                    <td class="growth-indicator">
                        +₱<?= number_format($bPred['increase'], 2) ?>
                    </td>
                    <td class="growth-indicator">
                        +<?= number_format($bPred['growth_rate'], 1) ?>%
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <!-- Comparison Chart -->
    <div class="chart-section">
        <h2 style="color: #667eea; text-align: center; margin-bottom: 20px;">
            <i class="fas fa-chart-bar"></i> 2024 vs 2025 Unit Value Comparison
        </h2>
        <div class="chart-container">
            <canvas id="comparisonChart"></canvas>
        </div>
    </div>
</div>

<script>
// Prepare data for chart
const chartData = {
    labels: <?= json_encode(array_column($predictions, 'kind') . ' - ' . array_column($predictions, 'class')) ?>,
    current: <?= json_encode(array_column($predictions, 'current_avg')) ?>,
    forecast: <?= json_encode(array_column($predictions, 'predicted_avg')) ?>
};

// Create comparison chart
const ctx = document.getElementById('comparisonChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: [
            <?php foreach ($predictions as $pred): ?>
            '<?= $pred['kind'] ?> - <?= $pred['class'] ?>',
            <?php endforeach; ?>
        ],
        datasets: [{
            label: '2024 Current (₱/sqm)',
            data: [
                <?php foreach ($predictions as $pred): ?>
                <?= $pred['current_avg'] ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: 'rgba(108, 117, 125, 0.7)',
            borderColor: 'rgba(108, 117, 125, 1)',
            borderWidth: 2
        }, {
            label: '2025 Forecast (₱/sqm)',
            data: [
                <?php foreach ($predictions as $pred): ?>
                <?= $pred['predicted_avg'] ?>,
                <?php endforeach; ?>
            ],
            backgroundColor: 'rgba(40, 167, 69, 0.7)',
            borderColor: 'rgba(40, 167, 69, 1)',
            borderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            title: {
                display: false
            },
            legend: {
                display: true,
                position: 'top'
            },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.dataset.label + ': ₱' + context.parsed.y.toFixed(2);
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                ticks: {
                    callback: function(value) {
                        return '₱' + value.toFixed(0);
                    }
                },
                title: {
                    display: true,
                    text: 'Unit Value (₱/sqm)'
                }
            },
            x: {
                ticks: {
                    maxRotation: 45,
                    minRotation: 45
                }
            }
        }
    }
});

// Print functionality
function printForecast() {
    window.print();
}
</script>

</body>
</html>

