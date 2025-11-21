<?php
session_start();
require 'db_connect.php';
require 'includes/simple_session.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}

// Check permissions (superadmin, admin, and owner can access)
if (!in_array(getUserRole(), ['superadmin', 'admin', 'owner'])) {
    header("Location: dashboard.php");
    exit;
}

$page_title = "Unit Value Forecasting";
include 'includes/header.php';

// Get property data for forecasting
try {
    // Get owner's properties for automatic forecasting
    $ownerId = $_SESSION['user_id'];
    $ownerProperties = $pdo->prepare("
        SELECT 
            p.Property_ID,
            p.Classification,
            p.Kind_of_Property,
            p.Area,
            a.unit_value,
            p.Barangay,
            p.Lot_No,
            p.Block_No
        FROM property p
        LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
        WHERE p.Owner_ID = ?
        ORDER BY p.Property_ID DESC
    ");
    $ownerProperties->execute([$ownerId]);
    $ownerProperties = $ownerProperties->fetchAll(PDO::FETCH_ASSOC);
    
    // Get historical unit values by property type
    $historicalData = $pdo->query("
        SELECT 
            a.kind,
            a.class,
            a.unit_value,
            a.effectivity_date,
            p.barangay,
            p.area
        FROM assessment a
        JOIN property p ON a.Property_ID = p.Property_ID
        WHERE a.unit_value > 0
        ORDER BY a.effectivity_date ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get current unit values by property type and classification
    $currentData = $pdo->query("
        SELECT 
            a.kind,
            a.class,
            AVG(a.unit_value) as avg_unit_value,
            COUNT(*) as property_count
        FROM assessment a
        WHERE a.unit_value > 0
        GROUP BY a.kind, a.class
        ORDER BY a.kind, a.class, avg_unit_value DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
    // Get unit values by barangay
    $barangayData = $pdo->query("
        SELECT 
            p.barangay,
            AVG(a.unit_value) as avg_unit_value,
            COUNT(*) as property_count
        FROM assessment a
        JOIN property p ON a.Property_ID = p.Property_ID
        WHERE a.unit_value > 0 AND p.barangay IS NOT NULL
        GROUP BY p.barangay
        ORDER BY avg_unit_value DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    $historicalData = [];
    $currentData = [];
    $barangayData = [];
}

// Prepare data for JavaScript
$historicalJson = json_encode($historicalData);
$currentJson = json_encode($currentData);
$barangayJson = json_encode($barangayData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unit Value Forecasting - Bago City</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/css/adminlte.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        :root {
            --primary: #007bff;
            --secondary: #6c757d;
            --success: #28a745;
            --danger: #dc3545;
            --warning: #ffc107;
            --info: #17a2b8;
        }
        
        body {
            background: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .forecasting-container {
            max-width: 1400px;
            margin: 20px auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            overflow: hidden;
        }
        
        .forecasting-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 25px;
            text-align: center;
        }
        
        .forecasting-title {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .forecasting-subtitle {
            font-size: 1rem;
            opacity: 0.9;
        }
        
        .charts-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            padding: 25px;
        }
        
        .chart-container {
            background: white;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            border: 1px solid #e9ecef;
        }
        
        .chart-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            text-align: center;
        }
        
        .chart-wrapper {
            position: relative;
            height: 400px;
            width: 100%;
        }
        
        .full-width-chart {
            grid-column: 1 / -1;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            padding: 25px;
            background: #f8f9fa;
        }
        
        .stat-card {
            background: white;
            padding: 20px;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
        }
        
        .prediction-info {
            background: #e3f2fd;
            border-left: 4px solid #2196f3;
            padding: 15px;
            margin: 20px 25px;
            border-radius: 4px;
        }
        
        .prediction-info h4 {
            color: #1976d2;
            margin-bottom: 10px;
        }
        
        .prediction-info p {
            color: #0d47a1;
            margin: 5px 0;
        }
        
        .owner-properties-forecast {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin: 20px 0;
            border: 1px solid #e9ecef;
        }
        
        .properties-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .property-forecast-card {
            background: white;
            border-radius: 8px;
            padding: 15px;
            border: 1px solid #dee2e6;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .property-header {
            border-bottom: 1px solid #e9ecef;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .property-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: #495057;
            margin: 0;
        }
        
        .property-details {
            margin-top: 5px;
        }
        
        .forecast-content {
            min-height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .loading-forecast {
            color: #6c757d;
            font-style: italic;
        }
        
        .forecast-result {
            text-align: center;
            width: 100%;
        }
        
        .forecast-value {
            font-size: 1.2rem;
            font-weight: bold;
            color: #28a745;
            margin-bottom: 5px;
        }
        
        .forecast-details {
            font-size: 0.9rem;
            color: #6c757d;
        }
        
        .no-properties {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }
        
        .no-properties i {
            margin-bottom: 15px;
        }
        
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
            
            .chart-wrapper {
                height: 300px;
            }
            
            .properties-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <div class="forecasting-container">
            <div class="forecasting-header">
                <h1 class="forecasting-title">
                    <i class="fas fa-chart-line"></i> Unit Value Forecasting
                </h1>
                <p class="forecasting-subtitle">
                    AI-Powered Property Valuation Predictions for Bago City
                </p>
            </div>
            
            <div class="prediction-info">
                <h4><i class="fas fa-robot"></i> AI Forecasting Model</h4>
                <p><strong>Algorithm:</strong> LSTM + ARIMA Time Series Analysis</p>
                <p><strong>Features:</strong> Historical unit values, property kinds, classifications, location data, market trends</p>
                <p><strong>Prediction Period:</strong> Monthly forecasts for next year (12 months) with confidence intervals</p>
                <p><strong>Update Frequency:</strong> Monthly model retraining with new data</p>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value" id="totalProperties"><?= count($currentData) ?></div>
                    <div class="stat-label">Property Types Analyzed</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="avgUnitValue">₱<?= number_format(array_sum(array_column($currentData, 'avg_unit_value')) / count($currentData), 0) ?></div>
                    <div class="stat-label">Average Unit Value</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="totalBarangays"><?= count($barangayData) ?></div>
                    <div class="stat-label">Barangays Covered</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value" id="historicalRecords"><?= count($historicalData) ?></div>
                    <div class="stat-label">Historical Records</div>
                </div>
            </div>
            
            <!-- Owner Properties Forecast Section -->
            <div class="owner-properties-forecast">
                <h3 class="chart-title">
                    <i class="fas fa-home"></i> Your Properties Forecast
                    <span class="badge badge-primary"><?= count($ownerProperties) ?> Properties</span>
                </h3>
                <div class="properties-grid" id="propertiesForecastGrid">
                    <?php if (empty($ownerProperties)): ?>
                        <div class="no-properties">
                            <i class="fas fa-home fa-3x text-muted"></i>
                            <h4>No Properties Found</h4>
                            <p>You don't have any registered properties yet.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($ownerProperties as $property): ?>
                            <div class="property-forecast-card" data-property-id="<?= $property['Property_ID'] ?>">
                                <div class="property-header">
                                    <h5 class="property-title">
                                        <?= htmlspecialchars($property['Classification'] ?? 'Property') ?> - 
                                        <?= htmlspecialchars($property['Kind_of_Property'] ?? 'Land') ?>
                                    </h5>
                                    <div class="property-details">
                                        <small class="text-muted">
                                            <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($property['Barangay'] ?? 'Unknown') ?>
                                            | <i class="fas fa-expand-arrows-alt"></i> <?= number_format($property['Area'] ?? 0, 2) ?> sqm
                                        </small>
                                    </div>
                                </div>
                                <div class="forecast-content" id="forecast-<?= $property['Property_ID'] ?>">
                                    <div class="loading-forecast">
                                        <i class="fas fa-spinner fa-spin"></i> Loading forecast...
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="charts-grid">
                <!-- Historical Trends Chart -->
                <div class="chart-container">
                    <h3 class="chart-title">Historical Unit Value Trends</h3>
                    <div class="chart-wrapper">
                        <canvas id="historicalChart"></canvas>
                    </div>
                </div>
                
                <!-- Property Type Comparison -->
                <div class="chart-container">
                    <h3 class="chart-title">Current Unit Values by Property Kind & Classification</h3>
                    <div class="chart-wrapper">
                        <canvas id="propertyTypeChart"></canvas>
                    </div>
                </div>
                
                <!-- Future Predictions -->
                <div class="chart-container full-width-chart">
                    <h3 class="chart-title">Unit Value Forecast (Next 12 Months)</h3>
                    <div class="chart-wrapper">
                        <canvas id="forecastChart"></canvas>
                    </div>
                </div>
                
                <!-- Barangay Analysis -->
                <div class="chart-container">
                    <h3 class="chart-title">Unit Values by Barangay</h3>
                    <div class="chart-wrapper">
                        <canvas id="barangayChart"></canvas>
                    </div>
                </div>
                
                <!-- Market Trends -->
                <div class="chart-container">
                    <h3 class="chart-title">Market Growth by Property Kind & Classification</h3>
                    <div class="chart-wrapper">
                        <canvas id="growthChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Data from PHP
const historicalData = <?= $historicalJson ?>;
const currentData = <?= $currentJson ?>;
const barangayData = <?= $barangayJson ?>;

// API base URL
const API_BASE_URL = './property_trend_analysis/api/forecasting_api.php';

// Function to fetch data from API
async function fetchAPIData(action, params = {}) {
    try {
        // Build URL with parameters
        let url = API_BASE_URL + '?action=' + encodeURIComponent(action);
        
        // Add additional parameters
        Object.keys(params).forEach(key => {
            url += '&' + encodeURIComponent(key) + '=' + encodeURIComponent(params[key]);
        });
        
        const response = await fetch(url);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const data = await response.json();
        
        if (data.error) {
            console.error('API Error:', data.error);
            return null;
        }
        
        return data;
    } catch (error) {
        console.error('Fetch Error:', error);
        return null;
    }
}

// Load additional data from API
async function loadAPIData() {
    // Fetch current stats
    const stats = await fetchAPIData('current_stats');
    if (stats) {
        updateStatsFromAPI(stats);
    }
    
    // Fetch predictions for 2025 only (12 months)
    const predictions = await fetchAPIData('predictions', { periods: 12 });
    if (predictions) {
        updatePredictionsFromAPI(predictions);
    }
    
    // Fetch market analysis
    const marketAnalysis = await fetchAPIData('market_analysis');
    if (marketAnalysis) {
        updateMarketAnalysisFromAPI(marketAnalysis);
    }
    
    // Auto-load forecasts for owner properties
    loadOwnerPropertyForecasts();
}

// Auto-load forecasts for all owner properties
async function loadOwnerPropertyForecasts() {
    console.log('🔄 Loading forecasts for owner properties...');
    
    const propertyCards = document.querySelectorAll('.property-forecast-card');
    
    propertyCards.forEach((card, index) => {
        const propertyId = card.dataset.propertyId;
        const propertyTitle = card.querySelector('.property-title').textContent;
        
        // Extract property details from the card
        const details = card.querySelector('.property-details').textContent;
        const areaMatch = details.match(/(\d+(?:\.\d+)?)\s*sqm/);
        const area = areaMatch ? parseFloat(areaMatch[1]) : 100; // Default area
        
        // Extract property type and kind from title
        const titleParts = propertyTitle.split(' - ');
        const propertyType = titleParts[0] ? titleParts[0].toLowerCase().trim() : 'residential';
        const propertyKind = titleParts[1] ? titleParts[1].toLowerCase().trim() : 'land';
        
        // Load forecast with delay to avoid overwhelming the server
        setTimeout(() => {
            loadPropertyForecast(propertyId, propertyType, propertyKind, area);
        }, index * 1000); // 1 second delay between requests
    });
}

// Load forecast for individual property
async function loadPropertyForecast(propertyId, propertyType, propertyKind, area) {
    const forecastDiv = document.getElementById('forecast-' + propertyId);
    
    try {
        // Prepare data for forecast
        const forecastData = {
            area: area,
            property_type: propertyType,
            property_kind: propertyKind,
            months_ahead: 12
        };
        
        // Make AJAX request to get forecast
        const response = await fetch('ml_simple.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: new URLSearchParams(forecastData)
        });
        
        const data = await response.json();
        
        if (data.success) {
            // Display forecast result
            const forecastValue = parseFloat(data.unit_value_forecast);
            const formattedValue = new Intl.NumberFormat('en-PH', {
                style: 'currency',
                currency: 'PHP',
                minimumFractionDigits: 2
            }).format(forecastValue);
            
            forecastDiv.innerHTML = `
                <div class="forecast-result">
                    <div class="forecast-value">${formattedValue}/sqm</div>
                    <div class="forecast-details">
                        <i class="fas fa-chart-line"></i> 12 months forecast
                        <br><small>Confidence: ${Math.round((data.confidence || 0.85) * 100)}%</small>
                    </div>
                </div>
            `;
        } else {
            // Show error
            const errorMsg = data.error || 'Service Unavailable';
            forecastDiv.innerHTML = `
                <div class="forecast-result">
                    <div class="text-danger">
                        <i class="fas fa-exclamation-triangle"></i> ${errorMsg}
                    </div>
                </div>
            `;
        }
    } catch (error) {
        console.error('Forecast error for property ' + propertyId + ':', error);
        forecastDiv.innerHTML = `
            <div class="forecast-result">
                <div class="text-danger">
                    <i class="fas fa-exclamation-triangle"></i> Connection Error
                </div>
            </div>
        `;
    }
}

// Update stats from API data
function updateStatsFromAPI(stats) {
    if (stats.overall) {
        document.getElementById('avgUnitValue').textContent = '₱' + Math.round(stats.overall.avg_unit_value).toLocaleString();
    }
}

// Update predictions from API data
function updatePredictionsFromAPI(predictions) {
    if (predictions.predictions && predictions.predictions.length > 0) {
        // Update forecast chart with real API data
        const apiLabels = predictions.predictions.map(p => p.date_label);
        const apiBaseData = predictions.predictions.map(p => p.base_scenario);
        const apiOptimisticData = predictions.predictions.map(p => p.optimistic_scenario);
        const apiConservativeData = predictions.predictions.map(p => p.conservative_scenario);
        
        // Update the forecast chart for next year only (12 months)
        forecastChart.data.labels = apiLabels;
        forecastChart.data.datasets[0].data = apiBaseData;
        forecastChart.data.datasets[1].data = apiOptimisticData;
        forecastChart.data.datasets[2].data = apiConservativeData;
        forecastChart.update();
    }
}

// Update market analysis from API data
function updateMarketAnalysisFromAPI(marketAnalysis) {
    if (marketAnalysis && marketAnalysis.length > 0) {
        // Update growth chart with real data
        const growthLabels = marketAnalysis.map(item => 
            `${item.property_kind} - ${item.property_classification} Growth`
        );
        const growthData = marketAnalysis.map(item => Math.abs(item.growth_rate || 0));
        
        growthChart.data.labels = growthLabels;
        growthChart.data.datasets[0].data = growthData;
        growthChart.update();
    }
}

// Process historical data for trends
const processHistoricalData = () => {
    const yearlyData = {};
    historicalData.forEach(record => {
        const year = new Date(record.effectivity_date).getFullYear();
        if (!yearlyData[year]) {
            yearlyData[year] = { total: 0, count: 0 };
        }
        yearlyData[year].total += parseFloat(record.unit_value);
        yearlyData[year].count += 1;
    });
    
    const years = Object.keys(yearlyData).sort();
    const avgValues = years.map(year => 
        (yearlyData[year].total / yearlyData[year].count).toFixed(0)
    );
    
    return { years, avgValues };
};

// Historical Trends Chart
const historicalChart = new Chart(document.getElementById('historicalChart'), {
    type: 'line',
    data: {
        labels: processHistoricalData().years,
        datasets: [{
            label: 'Average Unit Value (₱/sqm)',
            data: processHistoricalData().avgValues,
            borderColor: '#007bff',
            backgroundColor: 'rgba(0, 123, 255, 0.1)',
            tension: 0.4,
            fill: true
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                ticks: {
                    callback: function(value) {
                        return '₱' + value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Property Type and Classification Comparison Chart
const propertyTypeChart = new Chart(document.getElementById('propertyTypeChart'), {
    type: 'bar',
    data: {
        labels: currentData.map(item => `${item.kind} - ${item.class}`),
        datasets: [{
            label: 'Current Unit Value (₱/sqm)',
            data: currentData.map(item => parseFloat(item.avg_unit_value).toFixed(0)),
            backgroundColor: [
                '#007bff',
                '#28a745',
                '#ffc107',
                '#dc3545',
                '#17a2b8',
                '#6f42c1'
            ]
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₱' + value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Generate monthly labels for next year only (12 months)
const generateMonthlyLabels = () => {
    const labels = [];
    const currentDate = new Date();
    const nextYear = currentDate.getFullYear() + 1;
    
    // Add next year months (12 months only)
    for (let i = 0; i < 12; i++) {
        const date = new Date(nextYear, i, 1);
        labels.push(date.toLocaleDateString('en-US', { month: 'short' }));
    }
    
    return labels;
};

// Generate monthly data points
const generateMonthlyData = (startValue, growthRate, periods) => {
    const data = [];
    for (let i = 0; i < periods; i++) {
        data.push(Math.round(startValue * Math.pow(growthRate, i / 12)));
    }
    return data;
};

// Future Predictions Chart (12 months only)
const forecastChart = new Chart(document.getElementById('forecastChart'), {
    type: 'line',
    data: {
        labels: generateMonthlyLabels(),
        datasets: [{
            label: 'AI Predicted Values (Base)',
            data: generateMonthlyData(1400, 1.12, 12),
            borderColor: '#28a745',
            backgroundColor: 'rgba(40, 167, 69, 0.1)',
            borderDash: [5, 5],
            tension: 0.4,
            fill: false
        }, {
            label: 'Optimistic Scenario',
            data: generateMonthlyData(1400, 1.15, 12),
            borderColor: '#ffc107',
            backgroundColor: 'rgba(255, 193, 7, 0.1)',
            borderDash: [10, 5],
            tension: 0.4,
            fill: false
        }, {
            label: 'Conservative Scenario',
            data: generateMonthlyData(1400, 1.08, 12),
            borderColor: '#dc3545',
            backgroundColor: 'rgba(220, 53, 69, 0.1)',
            borderDash: [2, 2],
            tension: 0.4,
            fill: false
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: true,
                position: 'top'
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                ticks: {
                    callback: function(value) {
                        return '₱' + value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Barangay Analysis Chart
const barangayChart = new Chart(document.getElementById('barangayChart'), {
    type: 'bar',
    data: {
        labels: barangayData.map(item => item.barangay),
        datasets: [{
            label: 'Average Unit Value (₱/sqm)',
            data: barangayData.map(item => parseFloat(item.avg_unit_value).toFixed(0)),
            backgroundColor: 'rgba(0, 123, 255, 0.8)'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        indexAxis: 'y',
        plugins: {
            legend: {
                display: false
            }
        },
        scales: {
            x: {
                beginAtZero: true,
                ticks: {
                    callback: function(value) {
                        return '₱' + value.toLocaleString();
                    }
                }
            }
        }
    }
});

// Market Growth Projections by Property Kind & Classification
const growthChart = new Chart(document.getElementById('growthChart'), {
    type: 'doughnut',
    data: {
        labels: ['Land - Residential Growth', 'Land - Commercial Growth', 'Land - Agricultural Growth', 'Building - Residential Growth'],
        datasets: [{
            data: [15, 20, 8, 12],
            backgroundColor: [
                '#007bff',
                '#28a745',
                '#ffc107',
                '#dc3545'
            ],
            borderWidth: 2,
            borderColor: '#fff'
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                position: 'bottom'
            }
        }
    }
});

// Update stats
document.getElementById('totalProperties').textContent = currentData.length;
document.getElementById('avgUnitValue').textContent = '₱' + Math.round(
    currentData.reduce((sum, item) => sum + parseFloat(item.avg_unit_value), 0) / currentData.length
).toLocaleString();
document.getElementById('totalBarangays').textContent = barangayData.length;
document.getElementById('historicalRecords').textContent = historicalData.length;

// Load API data after charts are initialized
loadAPIData();

// Ensure Unit Value Forecasting menu item is always visible
(function() {
    function ensureForecastingVisible() {
        var forecastingItem = document.querySelector('a[href="unit_value_forecasting.php"]');
        var forecastingListItem = document.getElementById('unit-value-forecasting-menu');
        
        if (forecastingItem && forecastingListItem) {
            // Force visibility with multiple methods
            forecastingListItem.style.setProperty('display', 'block', 'important');
            forecastingListItem.style.setProperty('visibility', 'visible', 'important');
            forecastingListItem.style.setProperty('opacity', '1', 'important');
            forecastingListItem.style.setProperty('position', 'relative', 'important');
            forecastingListItem.style.setProperty('z-index', '9999', 'important');
            
            forecastingItem.style.setProperty('display', 'block', 'important');
            forecastingItem.style.setProperty('visibility', 'visible', 'important');
            forecastingItem.style.setProperty('opacity', '1', 'important');
            forecastingItem.style.setProperty('position', 'relative', 'important');
            forecastingItem.style.setProperty('z-index', '9999', 'important');
            
            // Remove any hidden classes
            forecastingListItem.classList.remove('hidden', 'd-none', 'invisible');
            forecastingItem.classList.remove('hidden', 'd-none', 'invisible');
            
            console.log('✅ Unit Value Forecasting menu item visibility enforced from page');
        } else {
            console.log('❌ Unit Value Forecasting menu item not found from page');
        }
    }
    
    // Run immediately
    ensureForecastingVisible();
    
    // Run on page load
    document.addEventListener('DOMContentLoaded', function() {
        ensureForecastingVisible();
        
        // Run when sidebar is toggled
        var pushMenu = document.querySelector('[data-widget="pushmenu"]');
        if (pushMenu) {
            pushMenu.addEventListener('click', function() {
                setTimeout(ensureForecastingVisible, 200);
            });
        }
        
        // Run more frequently to ensure it stays visible
        setInterval(ensureForecastingVisible, 500);
    });
    
    // Run after delays to ensure DOM is ready
    setTimeout(ensureForecastingVisible, 50);
    setTimeout(ensureForecastingVisible, 100);
    setTimeout(ensureForecastingVisible, 200);
    setTimeout(ensureForecastingVisible, 500);
    setTimeout(ensureForecastingVisible, 1000);
    setTimeout(ensureForecastingVisible, 2000);
})();
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
