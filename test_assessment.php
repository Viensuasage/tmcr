<?php
// test_assessment.php - Simple test version
session_start();
require 'db_connect.php';

echo "<h1>Assessment Management Test</h1>";
echo "<p>PHP is working!</p>";
echo "<p>Database connection: " . (isset($pdo) ? 'OK' : 'FAILED') . "</p>";

// Test database query
try {
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM assessment");
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "<p>Total assessments: " . $result['count'] . "</p>";
} catch (Exception $e) {
    echo "<p>Database error: " . $e->getMessage() . "</p>";
}

echo "<p>Test complete!</p>";
?>
