<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$page_title = "Reports";
include 'includes/header.php';

// Get current month and year
$currentMonth = date('F');
$currentYear = date('Y');
$currentMonthYear = $currentMonth . ' ' . $currentYear;

// Function to get property assessment count for a specific month
function getPropertyAssessmentCount($month, $year) {
    global $pdo;
    if (!$pdo) return 0;
    
    try {
        // Use assessment table for actual assessments - check multiple possible date columns
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assessment WHERE MONTH(Effectivity_Date) = ? AND YEAR(Effectivity_Date) = ?");
        $stmt->execute([$month, $year]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        try {
            // Fallback to check if there are any assessments at all
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM assessment");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e2) {
            return 0;
        }
    }
}

// Function to get tax computation count for a specific month
function getTaxComputationCount($month, $year) {
    global $pdo;
    if (!$pdo) return 0;
    
    try {
        // Use assessment table for tax computations (assessments with tax calculations)
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assessment WHERE MONTH(Effectivity_Date) = ? AND YEAR(Effectivity_Date) = ? AND tax_amount > 0");
        $stmt->execute([$month, $year]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        try {
            // Fallback - count all assessments with tax_amount > 0
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM assessment WHERE tax_amount > 0");
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['count'] ?? 0;
        } catch (Exception $e2) {
            return 0;
        }
    }
}

// Function to get land transaction count for a specific month (only pending_registrations)
function getLandTransactionCount($month, $year) {
    global $pdo;
    if (!$pdo) return 0;
    
    try {
        // Count only pending registrations for land transactions (to avoid double-counting with assessments)
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_registrations WHERE MONTH(submitted_at) = ? AND YEAR(submitted_at) = ?");
        $stmt->execute([$month, $year]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Function to get total properties
function getTotalProperties() {
    global $pdo;
    if (!$pdo) return 0;
    
    try {
        // Count from main property table
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM property");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Function to get total assessments
function getTotalAssessments() {
    global $pdo;
    if (!$pdo) return 0;
    
    try {
        // Count from assessment table
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM assessment");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
    }
}

// Get current month and year for default display
$currentMonthNum = date('n');
$currentYearNum = date('Y');

// Dynamic dashboard data from database - show accurate monthly counts
$propertyAssessments = getPropertyAssessmentCount($currentMonthNum, $currentYearNum);
$taxComputations = getTaxComputationCount($currentMonthNum, $currentYearNum);
$landTransactions = getLandTransactionCount($currentMonthNum, $currentYearNum);
$totalProperties = getTotalProperties();
$totalAssessments = getTotalAssessments();

// Additional dynamic metrics
function getAssessmentsByType($month = null, $year = null) {
    global $pdo;
    if (!$pdo) return [];
    
    try {
        $sql = "SELECT class as classification, COUNT(*) as count FROM assessment";
        $params = [];
        
        if ($month && $year) {
            $sql .= " WHERE MONTH(Effectivity_Date) = ? AND YEAR(Effectivity_Date) = ?";
            $params = [$month, $year];
        }
        
        $sql .= " GROUP BY class";
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        try {
            // Fallback - get all assessments by type
            $stmt = $pdo->query("SELECT class as classification, COUNT(*) as count FROM assessment GROUP BY class");
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e2) {
            return [];
        }
    }
}

function getMonthlyData($year = null) {
    global $pdo;
    if (!$pdo) return [];
    
    try {
        $year = $year ?: date('Y');
        
        // Get monthly data from multiple sources
        $sql = "SELECT 
            MONTH(submitted_at) as month,
            COUNT(*) as transactions
            FROM pending_registrations 
            WHERE YEAR(submitted_at) = ? 
            GROUP BY MONTH(submitted_at)
            ORDER BY month";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$year]);
        $transactionData = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get assessment data
        $sql2 = "SELECT 
            MONTH(Effectivity_Date) as month,
            COUNT(*) as assessments
            FROM assessment 
            WHERE YEAR(Effectivity_Date) = ? 
            GROUP BY MONTH(Effectivity_Date)
            ORDER BY month";
        $stmt2 = $pdo->prepare($sql2);
        $stmt2->execute([$year]);
        $assessmentData = $stmt2->fetchAll(PDO::FETCH_ASSOC);
        
        // Merge the data
        $result = [];
        for ($i = 1; $i <= 12; $i++) {
            $result[$i] = ['month' => $i, 'transactions' => 0, 'assessments' => 0];
        }
        
        foreach ($transactionData as $row) {
            $result[$row['month']]['transactions'] = $row['transactions'];
        }
        
        foreach ($assessmentData as $row) {
            $result[$row['month']]['assessments'] = $row['assessments'];
        }
        
        return array_values($result);
    } catch (Exception $e) {
        return [];
    }
}

function getRecentTransactions($limit = 10) {
    global $pdo;
    if (!$pdo) return [];
    
    try {
        $limit = (int)$limit; // Ensure it's an integer for security
        $stmt = $pdo->prepare("SELECT * FROM pending_registrations ORDER BY submitted_at DESC LIMIT " . $limit);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

// Get data for charts
$assessmentsByType = getAssessmentsByType();
$monthlyData = getMonthlyData($currentYearNum);
$recentTransactions = getRecentTransactions(5);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Property Management Reports</title>
    <!-- AdminLTE CSS -->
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
            --light: #f8f9fa;
            --dark: #343a40;
        }
        
        body {
            background: #f5f7fb;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            overflow-x: hidden;
            min-height: 100vh;
        }
        
        .container-fluid {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 15px;
        }
        
        .dashboard-container {
            max-width: 1200px;
            margin: 20px auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 25px rgba(0,0,0,0.08);
            overflow: hidden;
            width: 100%;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .dashboard-header {
            background: linear-gradient(135deg, #007bff 0%, #0056b3 100%);
            color: white;
            padding: 20px;
            text-align: center;
            position: relative;
            overflow: hidden;
        }
        
        .dashboard-header::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -50%;
            width: 200%;
            height: 200%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            transform: rotate(30deg);
        }
        
        .dashboard-title {
            font-size: 1.8rem;
            font-weight: bold;
            margin-bottom: 5px;
            position: relative;
        }
        
        .dashboard-subtitle {
            font-size: 0.9rem;
            opacity: 0.9;
            position: relative;
        }
        
        .controls-bar {
            background: #f8f9fa;
            padding: 15px 20px;
            border-bottom: 1px solid #e9ecef;
        }
        
        .metrics-container {
            padding: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
        }
        
        .metric-card {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            border-left: 4px solid var(--primary);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            height: 120px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        
        .metric-card:nth-child(1) { 
            border-left-color: var(--primary); 
            animation-delay: 0.1s;
        }
        .metric-card:nth-child(2) { 
            border-left-color: var(--danger); 
            animation-delay: 0.2s;
        }
        .metric-card:nth-child(3) { 
            border-left-color: var(--success); 
            animation-delay: 0.3s;
        }
        .metric-card:nth-child(4) { 
            border-left-color: var(--warning); 
            animation-delay: 0.4s;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .metric-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.1);
        }
        
        .metric-number {
            font-size: 2.2rem;
            font-weight: bold;
            margin-bottom: 10px;
            line-height: 1;
            color: var(--dark);
            transition: all 0.3s ease;
        }
        
        .metric-card:hover .metric-number {
            transform: scale(1.05);
        }
        
        .metric-label {
            font-size: 0.85rem;
            color: var(--secondary);
            margin-bottom: 5px;
            font-weight: 500;
            line-height: 1.3;
        }
        
        .charts-container {
            padding: 0 20px 20px;
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 20px;
            max-width: 100%;
        }
        
        .chart-box {
            background: white;
            border-radius: 10px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            height: 350px;
            position: relative;
            overflow: hidden;
        }
        
        .chart-box canvas {
            max-height: 280px !important;
            width: 100% !important;
            height: auto !important;
            object-fit: contain;
        }
        
        .chart-box {
            display: flex;
            flex-direction: column;
        }
        
        .chart-box > div {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .chart-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--dark);
            margin: 0;
        }
        
        .reports-container {
            padding: 0 20px 20px;
        }
        
        .reports-box {
            background: white;
            border-radius: 10px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            animation: fadeIn 0.7s ease-out;
        }
        
        .reports-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid var(--light);
        }
        
        .report-item {
            margin-bottom: 15px;
            padding-left: 15px;
            border-left: 3px solid transparent;
            transition: all 0.3s ease;
        }
        
        .report-item:hover {
            border-left-color: var(--primary);
            padding-left: 20px;
        }
        
        .report-item-title {
            font-weight: 600;
            color: var(--primary);
            margin-bottom: 5px;
        }
        
        .report-item-desc {
            color: var(--secondary);
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .loading {
            display: none;
            text-align: center;
            padding: 40px 20px;
        }
        
        .spinner-border {
            color: var(--primary);
            width: 2rem;
            height: 2rem;
            margin-bottom: 15px;
        }
        
        .btn-primary {
            background: linear-gradient(to right, #007bff, #0069d9);
            border: none;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(0,123,255,0.3);
        }
        
        /* Responsive adjustments */
        @media (max-width: 992px) {
            .charts-container {
                grid-template-columns: 1fr;
            }
            
            .metrics-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .metrics-container {
                grid-template-columns: 1fr;
            }
            
            .dashboard-title {
                font-size: 1.5rem;
            }
            
            .metric-number {
                font-size: 1.8rem;
            }
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <div class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1 class="m-0">Reports Analytics</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                            <li class="breadcrumb-item active">Reports</li>
                        </ol>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="dashboard-container">
        <!-- Controls -->
        <div class="controls-bar">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <div class="input-group input-group-sm" style="max-width: 350px;">
                        <span class="input-group-text"><i class="fas fa-calendar"></i></span>
                        <select class="form-select" id="monthSelect">
                            <option value="1" <?php echo $currentMonthNum == 1 ? 'selected' : ''; ?>>January</option>
                            <option value="2" <?php echo $currentMonthNum == 2 ? 'selected' : ''; ?>>February</option>
                            <option value="3" <?php echo $currentMonthNum == 3 ? 'selected' : ''; ?>>March</option>
                            <option value="4" <?php echo $currentMonthNum == 4 ? 'selected' : ''; ?>>April</option>
                            <option value="5" <?php echo $currentMonthNum == 5 ? 'selected' : ''; ?>>May</option>
                            <option value="6" <?php echo $currentMonthNum == 6 ? 'selected' : ''; ?>>June</option>
                            <option value="7" <?php echo $currentMonthNum == 7 ? 'selected' : ''; ?>>July</option>
                            <option value="8" <?php echo $currentMonthNum == 8 ? 'selected' : ''; ?>>August</option>
                            <option value="9" <?php echo $currentMonthNum == 9 ? 'selected' : ''; ?>>September</option>
                            <option value="10" <?php echo $currentMonthNum == 10 ? 'selected' : ''; ?>>October</option>
                            <option value="11" <?php echo $currentMonthNum == 11 ? 'selected' : ''; ?>>November</option>
                            <option value="12" <?php echo $currentMonthNum == 12 ? 'selected' : ''; ?>>December</option>
                        </select>
                        <select class="form-select" id="yearSelect">
                            <option value="2023" <?php echo $currentYearNum == 2023 ? 'selected' : ''; ?>>2023</option>
                            <option value="2024" <?php echo $currentYearNum == 2024 ? 'selected' : ''; ?>>2024</option>
                            <option value="2025" <?php echo $currentYearNum == 2025 ? 'selected' : ''; ?>>2025</option>
                        </select>
                        <button class="btn btn-primary" onclick="loadReport()">
                            <i class="fas fa-search me-1"></i> Load
                        </button>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Loading Indicator -->
        <div class="loading" id="loadingIndicator">
            <div class="spinner-border" role="status">
                <span class="visually-hidden">Loading...</span>
            </div>
            <p class="mt-2">Generating report data...</p>
        </div>
        
        <!-- Main Content -->
        <div id="reportContent">
            <!-- Key Metrics Cards -->
            <div class="metrics-container">
                <div class="metric-card">
                    <div class="metric-number" id="propertyAssessments"><?php echo $propertyAssessments; ?></div>
                    <div class="metric-label">
                        <i class="fas fa-clipboard-check me-1"></i> PROPERTY ASSESSMENTS THIS MONTH
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-number" id="taxComputations"><?php echo $taxComputations; ?></div>
                    <div class="metric-label">
                        <i class="fas fa-calculator me-1"></i> TAX COMPUTATIONS PERFORMED
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-number" id="landTransactions"><?php echo $landTransactions; ?></div>
                    <div class="metric-label">
                        <i class="fas fa-exchange-alt me-1"></i> LAND TRANSACTIONS & MODIFICATIONS
                    </div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-number" id="totalProperties"><?php echo $totalProperties; ?></div>
                    <div class="metric-label">
                        <i class="fas fa-building me-1"></i> TOTAL REGISTERED PROPERTIES
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-container">
                <div class="chart-box">
                    <div class="chart-header">
                        <h6 class="chart-title">Property Assessments by Month</h6>
                        <i class="fas fa-chart-bar text-primary"></i>
                    </div>
                    <canvas id="circulationChart" height="250"></canvas>
                </div>
                
                <div class="chart-box">
                    <div class="chart-header">
                        <h6 class="chart-title">Assessments by Type</h6>
                        <i class="fas fa-chart-pie text-success"></i>
                    </div>
                    <canvas id="performanceChart" height="250"></canvas>
                </div>
            </div>
            
        </div>
                </div>
            </div>
        </section>
    </div>
    <!-- /.content-wrapper -->

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
</div>
<!-- ./wrapper -->

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize charts
        let circulationChart, performanceChart;
        
        function initCharts() {
            // Get initial data from PHP
            const monthlyData = <?php echo json_encode($monthlyData); ?>;
            const assessmentsByType = <?php echo json_encode($assessmentsByType); ?>;
            
            // Prepare monthly data
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const transactionsData = new Array(12).fill(0);
            const assessmentsData = new Array(12).fill(0);
            
            monthlyData.forEach(item => {
                transactionsData[item.month - 1] = parseInt(item.transactions) || 0;
                assessmentsData[item.month - 1] = parseInt(item.assessments) || 0;
            });
            
            // Prepare assessment type data
            const typeLabels = ['Agricultural', 'Residential', 'Commercial', 'Industrial', 'Others'];
            const typeData = [0, 0, 0, 0, 0];
            
            assessmentsByType.forEach(item => {
                const classification = item.classification ? item.classification.toLowerCase() : '';
                if (classification.includes('agricultural') || classification.includes('farm')) {
                    typeData[0] += parseInt(item.count) || 0;
                } else if (classification.includes('residential') || classification.includes('house')) {
                    typeData[1] += parseInt(item.count) || 0;
                } else if (classification.includes('commercial') || classification.includes('business')) {
                    typeData[2] += parseInt(item.count) || 0;
                } else if (classification.includes('industrial') || classification.includes('factory')) {
                    typeData[3] += parseInt(item.count) || 0;
                } else {
                    typeData[4] += parseInt(item.count) || 0;
                }
            });
            
            // Circulation Chart
            const circulationCtx = document.getElementById('circulationChart').getContext('2d');
            circulationChart = new Chart(circulationCtx, {
                type: 'line',
                data: {
                    labels: monthNames,
                    datasets: [{
                        label: 'Transactions',
                        data: transactionsData,
                        borderColor: '#007bff',
                        backgroundColor: 'rgba(0, 123, 255, 0.1)',
                        tension: 0.4,
                        fill: true,
                        borderWidth: 2,
                        pointBackgroundColor: '#007bff',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }, {
                        label: 'Assessments',
                        data: assessmentsData,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.1)',
                        tension: 0.4,
                        fill: true,
                        borderWidth: 2,
                        pointBackgroundColor: '#28a745',
                        pointRadius: 4,
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    aspectRatio: 2,
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                font: { size: 12 },
                                padding: 15
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            grid: {
                                drawBorder: false
                            },
                            ticks: { font: { size: 11 } }
                        },
                        x: {
                            grid: {
                                display: false
                            },
                            ticks: { font: { size: 11 } }
                        }
                    },
                    animation: {
                        duration: 1500,
                        easing: 'easeOutQuart'
                    }
                }
            });
            
            // Performance Chart (Donut Chart)
            const performanceCtx = document.getElementById('performanceChart').getContext('2d');
            performanceChart = new Chart(performanceCtx, {
                type: 'doughnut',
                data: {
                    labels: typeLabels,
                    datasets: [{
                        data: typeData,
                        backgroundColor: [
                            '#007bff',
                            '#28a745',
                            '#ffc107',
                            '#dc3545',
                            '#6c757d'
                        ],
                        borderWidth: 0,
                        hoverOffset: 15
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    aspectRatio: 2,
                    plugins: {
                        legend: {
                            position: 'bottom',
                            labels: {
                                font: { size: 11 },
                                padding: 15,
                                boxWidth: 15
                            }
                        }
                    },
                    cutout: '65%',
                    animation: {
                        animateScale: true,
                        animateRotate: true,
                        duration: 1500,
                        easing: 'easeOutQuart'
                    }
                }
            });
        }
        
        function updateCharts(monthlyData, assessmentsByType) {
            // Update line chart with monthly data
            const monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
            const transactionsData = new Array(12).fill(0);
            const assessmentsData = new Array(12).fill(0);
            
            monthlyData.forEach(item => {
                transactionsData[item.month - 1] = item.transactions;
                assessmentsData[item.month - 1] = item.assessments;
            });
            
            circulationChart.data.datasets[0].data = transactionsData;
            circulationChart.data.datasets[1].data = assessmentsData;
            circulationChart.update();
            
            // Update donut chart with assessment types
            const typeLabels = ['Agricultural', 'Residential', 'Commercial', 'Industrial', 'Others'];
            const typeData = [0, 0, 0, 0, 0];
            
            assessmentsByType.forEach(item => {
                const classification = item.classification ? item.classification.toLowerCase() : '';
                if (classification.includes('agricultural') || classification.includes('farm')) {
                    typeData[0] += parseInt(item.count);
                } else if (classification.includes('residential') || classification.includes('house')) {
                    typeData[1] += parseInt(item.count);
                } else if (classification.includes('commercial') || classification.includes('business')) {
                    typeData[2] += parseInt(item.count);
                } else if (classification.includes('industrial') || classification.includes('factory')) {
                    typeData[3] += parseInt(item.count);
                } else {
                    typeData[4] += parseInt(item.count);
                }
            });
            
            performanceChart.data.datasets[0].data = typeData;
            performanceChart.update();
        }
        
        function loadReport() {
            const month = document.getElementById('monthSelect').value;
            const year = document.getElementById('yearSelect').value;
            
            showLoading(true);
            
            fetch('dashboard_ajax.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    action: 'loadReport',
                    month: month,
                    year: year
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateMetrics(data.data);
                    updateCharts(data.data.monthlyData, data.data.assessmentsByType);
                } else {
                    console.error('Error:', data.error);
                    showNotification('Error loading report data', 'error');
                }
                showLoading(false);
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Error loading report data', 'error');
                showLoading(false);
            });
        }
        
        function loadReportData() {
            const currentMonth = <?php echo $currentMonthNum; ?>;
            const currentYear = <?php echo $currentYearNum; ?>;
            
            document.getElementById('monthSelect').value = currentMonth;
            document.getElementById('yearSelect').value = currentYear;
        }
        
        function updateMetrics(data) {
            animateValue('propertyAssessments', 0, data.propertyAssessments, 1000);
            animateValue('taxComputations', 0, data.taxComputations, 1000);
            animateValue('landTransactions', 0, data.landTransactions, 1000);
            animateValue('totalProperties', 0, data.totalProperties, 1000);
        }
        
        function animateValue(id, start, end, duration) {
            const obj = document.getElementById(id);
            let startTimestamp = null;
            const step = (timestamp) => {
                if (!startTimestamp) startTimestamp = timestamp;
                const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                obj.innerHTML = Math.floor(progress * (end - start) + start);
                if (progress < 1) {
                    window.requestAnimationFrame(step);
                }
            };
            window.requestAnimationFrame(step);
        }
        
        
        function showLoading(show) {
            const loadingIndicator = document.getElementById('loadingIndicator');
            if (show) {
                loadingIndicator.style.display = 'block';
            } else {
                loadingIndicator.style.display = 'none';
            }
        }
        
        function showNotification(message, type = 'info') {
            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 3000,
                timerProgressBar: true,
            });
            
            Toast.fire({
                icon: type,
                title: message
            });
        }
        
        
        // Initialize charts when page loads
        document.addEventListener('DOMContentLoaded', function() {
            initCharts();
            loadReportData();
        });
    </script>
    
    <!-- SweetAlert for notifications -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- AdminLTE JS -->
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@3.2/dist/js/adminlte.min.js"></script>

<?php include 'includes/footer.php'; ?>
</body>
</html>