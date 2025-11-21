<?php
session_start();
require_once 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized']);
    exit();
}

// Set content type to JSON
header('Content-Type: application/json');

// Function to get property assessment count for a specific month
function getPropertyAssessmentCount($month, $year) {
    global $pdo;
    if (!$pdo) return 0;
    
    try {
        // Use assessment table for actual assessments
        $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM assessment WHERE MONTH(Effectivity_Date) = ? AND YEAR(Effectivity_Date) = ?");
        $stmt->execute([$month, $year]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result['count'] ?? 0;
    } catch (Exception $e) {
        return 0;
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
        return 0;
    }
}

// Function to get land transaction count for a specific month
function getLandTransactionCount($month, $year) {
    global $pdo;
    if (!$pdo) return 0;
    
    try {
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

// Function to get assessments by type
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
        return [];
    }
}

// Function to get monthly data
function getMonthlyData($year = null) {
    global $pdo;
    if (!$pdo) return [];
    
    try {
        $year = $year ?: date('Y');
        
        // Get monthly transaction data from pending_registrations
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
        
        // Get assessment data from assessment table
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

// Function to get recent transactions
function getRecentTransactions($limit = 10) {
    global $pdo;
    if (!$pdo) return [];
    
    try {
        $limit = (int)$limit;
        $stmt = $pdo->prepare("SELECT * FROM pending_registrations ORDER BY submitted_at DESC LIMIT " . $limit);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Exception $e) {
        return [];
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['action'])) {
        switch ($input['action']) {
            case 'loadReport':
                $month = isset($input['month']) ? (int)$input['month'] : date('n');
                $year = isset($input['year']) ? (int)$input['year'] : date('Y');
                
                $data = [
                    'propertyAssessments' => getPropertyAssessmentCount($month, $year),
                    'taxComputations' => getTaxComputationCount($month, $year),
                    'landTransactions' => getLandTransactionCount($month, $year),
                    'totalProperties' => getTotalProperties(),
                    'assessmentsByType' => getAssessmentsByType($month, $year),
                    'monthlyData' => getMonthlyData($year),
                    'recentTransactions' => getRecentTransactions(5)
                ];
                
                echo json_encode(['success' => true, 'data' => $data]);
                break;
                
            default:
                echo json_encode(['success' => false, 'error' => 'Invalid action']);
                break;
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'No action specified']);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}
?>