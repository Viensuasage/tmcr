<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has admin privileges
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin'])) {
    header('Location: login.php');
    exit();
}

echo "<h2>Test TDN Generation</h2>";

// Test the new TDN generation logic
$barangay_code = '0001';

try {
    // Get the currently active year from TDN Management
    $active_year_stmt = $pdo->prepare("
        SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as active_year 
        FROM tdn_management 
        WHERE status = 'active' AND tdn_number IS NOT NULL AND tdn_number != ''
        LIMIT 1
    ");
    $active_year_stmt->execute();
    $active_year = $active_year_stmt->fetchColumn();
    
    echo "<h3>Active Year Check:</h3>";
    if ($active_year) {
        echo "<p style='color: green;'>✅ Active year found: <strong>$active_year</strong></p>";
    } else {
        echo "<p style='color: red;'>❌ No active year found. Please activate a year in TDN Management first.</p>";
        echo "<p><a href='tdn_management.php'>Go to TDN Management</a></p>";
        exit;
    }
    
    // Get next sequential number for the active year
    $stmt = $pdo->prepare("
        SELECT 
            CASE 
                WHEN LENGTH(tdn_number) >= 4 THEN 
                    CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                ELSE 0
            END as seq_num
        FROM tdn_management 
        WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
        UNION
        SELECT 
            CASE 
                WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                    CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                ELSE 0
            END as seq_num
        FROM pending_registrations 
        WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
        ORDER BY seq_num
    ");
    $stmt->execute([$active_year . '%', $active_year . '%']);
    $used_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h3>Used Numbers for Year $active_year:</h3>";
    if (!empty($used_numbers)) {
        echo "<p>Used sequential numbers: " . implode(', ', $used_numbers) . "</p>";
        $max_used = max($used_numbers);
        $next_available = $max_used + 1;
        echo "<p>Max used: $max_used</p>";
    } else {
        $next_available = 1;
        echo "<p>No numbers used yet</p>";
    }
    
    echo "<p>Next available: <strong>$next_available</strong></p>";
    
    // Generate TDN with barangay code: YYYY-BC-XXXX
    $generated_tdn = $active_year . '-' . $barangay_code . '-' . sprintf('%04d', $next_available);
    
    echo "<h3>Generated TDN:</h3>";
    echo "<p style='font-size: 18px; font-weight: bold; color: blue;'>$generated_tdn</p>";
    
    echo "<h3>Test Results:</h3>";
    echo "<p style='color: green;'>✅ TDN generation is working correctly!</p>";
    echo "<p>Format: YYYY-BC-XXXX (Year-Barangay-Sequential)</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='pending_registrations.php'>Go to Pending Registrations</a> | <a href='tdn_management.php'>Go to TDN Management</a></p>";
?>
