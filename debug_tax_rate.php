<?php
require 'db_connect.php';

echo "<h2>Debug Tax Rate API</h2>";

try {
    // Test 1: Check if we can connect to database
    echo "<h3>1. Database Connection Test:</h3>";
    echo "<p>✅ Database connection successful</p>";
    
    // Test 2: Check what's in the tax_rates table
    echo "<h3>2. All Tax Rates in Database:</h3>";
    $stmt = $pdo->query("SELECT id, tax_rate, year, is_active, created_at FROM tax_rates ORDER BY id DESC");
    $tax_rates = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($tax_rates)) {
        echo "<p style='color: red;'>❌ No tax rates found in database!</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>ID</th><th>Tax Rate (Decimal)</th><th>Tax Rate (%)</th><th>Year</th><th>Active</th><th>Created</th></tr>";
        foreach ($tax_rates as $rate) {
            $is_active = ($rate['is_active'] == 1) ? '✅ Yes' : '❌ No';
            $tax_rate_percent = floatval($rate['tax_rate']) * 100;
            echo "<tr>";
            echo "<td>" . $rate['id'] . "</td>";
            echo "<td>" . $rate['tax_rate'] . "</td>";
            echo "<td>" . $tax_rate_percent . "%</td>";
            echo "<td>" . $rate['year'] . "</td>";
            echo "<td>" . $is_active . "</td>";
            echo "<td>" . $rate['created_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    echo "<hr>";
    
    // Test 3: Get active tax rate (same logic as get_active_tax_rate.php)
    echo "<h3>3. Active Tax Rate Query:</h3>";
    $stmt = $pdo->prepare("SELECT tax_rate FROM tax_rates WHERE is_active = 1 ORDER BY created_at DESC LIMIT 1");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        $tax_rate = floatval($result['tax_rate']) * 100;
        echo "<p style='color: green;'>✅ Active tax rate found: " . $tax_rate . "%</p>";
        echo "<p>Raw value from database: " . $result['tax_rate'] . "</p>";
        echo "<p>Converted to percentage: " . $tax_rate . "%</p>";
    } else {
        echo "<p style='color: red;'>❌ No active tax rate found!</p>";
    }
    
    echo "<hr>";
    
    // Test 4: Simulate the API response
    echo "<h3>4. API Response Simulation:</h3>";
    if ($result) {
        $tax_rate = floatval($result['tax_rate']) * 100;
        $api_response = [
            'success' => true,
            'tax_rate' => $tax_rate,
            'message' => 'Active tax rate found'
        ];
        echo "<p>API Response:</p>";
        echo "<pre>" . json_encode($api_response, JSON_PRETTY_PRINT) . "</pre>";
    } else {
        $api_response = [
            'success' => false,
            'message' => 'No active tax rate found. Please activate a tax rate in Tax Rate Management.',
            'tax_rate' => 0
        ];
        echo "<p>API Response:</p>";
        echo "<pre>" . json_encode($api_response, JSON_PRETTY_PRINT) . "</pre>";
    }
    
    echo "<hr>";
    echo "<h3>5. Manual Test:</h3>";
    echo "<p>Try visiting this URL in your browser:</p>";
    echo "<p><a href='get_active_tax_rate.php' target='_blank'>http://localhost/capstone1/get_active_tax_rate.php</a></p>";
    echo "<p>You should see a JSON response like: {\"success\":true,\"tax_rate\":4.00,\"message\":\"Active tax rate found\"}</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Database error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Debug Tax Rate API</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <div class="container mt-4">
        <!-- Content will be inserted here by PHP -->
    </div>
</body>
</html>
