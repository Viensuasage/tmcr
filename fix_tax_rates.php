<?php
// fix_tax_rates.php - Script to fix incorrect tax rates in existing assessment records
session_start();
require 'db_connect.php';

// Check if user is authorized (superadmin or computer_operator)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'computer_operator'])) {
    die("Unauthorized access. Please login as superadmin or computer operator.");
}

// Get the active tax rate from tax_rates table
$correct_tax_rate = null;
try {
    $stmt = $pdo->prepare("SELECT rate FROM tax_rates WHERE is_active = 1 ORDER BY updated_at DESC LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && isset($row['rate'])) {
        $correct_tax_rate = (float)$row['rate'];
    }
} catch (PDOException $e) {
    die("Error fetching active tax rate: " . $e->getMessage());
}

if (!$correct_tax_rate || $correct_tax_rate <= 0 || $correct_tax_rate > 100) {
    die("No valid active tax rate found in tax_rates table. Please set up a valid tax rate first.");
}

echo "<!DOCTYPE html>
<html>
<head>
    <title>Fix Tax Rates</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 8px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        h1 { color: #333; border-bottom: 3px solid #007bff; padding-bottom: 10px; }
        .info { background: #e7f3ff; padding: 15px; border-left: 4px solid #007bff; margin: 20px 0; }
        .success { background: #d4edda; padding: 15px; border-left: 4px solid #28a745; margin: 20px 0; color: #155724; }
        .warning { background: #fff3cd; padding: 15px; border-left: 4px solid #ffc107; margin: 20px 0; color: #856404; }
        .error { background: #f8d7da; padding: 15px; border-left: 4px solid #dc3545; margin: 20px 0; color: #721c24; }
        table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        th, td { border: 1px solid #ddd; padding: 12px; text-align: left; }
        th { background: #007bff; color: white; }
        tr:nth-child(even) { background: #f8f9fa; }
        .btn { display: inline-block; padding: 12px 24px; margin: 10px 5px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .btn-primary { background: #007bff; color: white; }
        .btn-primary:hover { background: #0056b3; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-danger:hover { background: #c82333; }
        .btn-secondary { background: #6c757d; color: white; }
        .btn-secondary:hover { background: #545b62; }
    </style>
</head>
<body>
    <div class='container'>
        <h1>Fix Incorrect Tax Rates in Assessment Records</h1>";

// Check for records with invalid tax rates
try {
    $check_stmt = $pdo->prepare("
        SELECT 
            a.id as assessment_id,
            a.tax_rate,
            a.Assessment_Value,
            a.tax_amount,
            p.PIN,
            p.Property_Identification_No,
            CONCAT(o.Lname, ', ', o.Fname) as owner_name
        FROM assessment a
        LEFT JOIN property p ON a.Property_ID = p.Property_ID
        LEFT JOIN owner o ON p.owner_id = o.owner_id
        WHERE a.tax_rate > 100 OR a.tax_rate < 0
        ORDER BY a.id DESC
    ");
    $check_stmt->execute();
    $invalid_records = $check_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (empty($invalid_records)) {
        echo "<div class='success'><strong>✓ All Good!</strong> No invalid tax rates found. All assessment records have valid tax rates.</div>";
        echo "<a href='assessment_management.php' class='btn btn-primary'>← Back to Assessment Management</a>";
    } else {
        echo "<div class='info'><strong>Active Tax Rate:</strong> " . number_format($correct_tax_rate, 2) . "%</div>";
        
        echo "<div class='warning'><strong>⚠ Found " . count($invalid_records) . " assessment record(s) with invalid tax rates:</strong></div>";
        
        echo "<table>
                <thead>
                    <tr>
                        <th>Assessment ID</th>
                        <th>Owner</th>
                        <th>Property PIN</th>
                        <th>Current Tax Rate</th>
                        <th>Assessment Value</th>
                        <th>Current Tax Amount</th>
                        <th>New Tax Amount</th>
                    </tr>
                </thead>
                <tbody>";
        
        foreach ($invalid_records as $record) {
            $assessment_value = (float)$record['Assessment_Value'];
            $current_tax_amount = (float)$record['tax_amount'];
            $new_tax_amount = ($assessment_value * $correct_tax_rate) / 100;
            
            echo "<tr>
                    <td>{$record['assessment_id']}</td>
                    <td>" . htmlspecialchars($record['owner_name'] ?? 'N/A') . "</td>
                    <td>" . htmlspecialchars($record['PIN'] ?? $record['Property_Identification_No'] ?? 'N/A') . "</td>
                    <td><strong style='color: red;'>" . number_format($record['tax_rate'], 2) . "%</strong></td>
                    <td>₱" . number_format($assessment_value, 2) . "</td>
                    <td>₱" . number_format($current_tax_amount, 2) . "</td>
                    <td><strong style='color: green;'>₱" . number_format($new_tax_amount, 2) . "</strong></td>
                  </tr>";
        }
        
        echo "</tbody></table>";
        
        // Handle the fix action
        if (isset($_POST['fix_records'])) {
            try {
                $pdo->beginTransaction();
                
                $update_stmt = $pdo->prepare("
                    UPDATE assessment 
                    SET tax_rate = ?,
                        tax_amount = (Assessment_Value * ?) / 100
                    WHERE tax_rate > 100 OR tax_rate < 0
                ");
                $update_stmt->execute([$correct_tax_rate, $correct_tax_rate]);
                
                $affected_rows = $update_stmt->rowCount();
                
                $pdo->commit();
                
                echo "<div class='success'><strong>✓ Success!</strong> Fixed {$affected_rows} assessment record(s). Tax rates updated to " . number_format($correct_tax_rate, 2) . "% and tax amounts recalculated.</div>";
                echo "<a href='assessment_management.php' class='btn btn-primary'>← Back to Assessment Management</a>";
                
                // Show button to refresh page to see if any more records need fixing
                echo "<a href='fix_tax_rates.php' class='btn btn-secondary'>🔄 Check Again</a>";
                
            } catch (PDOException $e) {
                $pdo->rollBack();
                echo "<div class='error'><strong>✗ Error:</strong> Failed to update records: " . htmlspecialchars($e->getMessage()) . "</div>";
                echo "<a href='assessment_management.php' class='btn btn-secondary'>← Back to Assessment Management</a>";
            }
        } else {
            // Show fix button
            echo "<form method='POST' style='margin: 20px 0;'>
                    <p><strong>This will:</strong></p>
                    <ul>
                        <li>Update all invalid tax rates to <strong>" . number_format($correct_tax_rate, 2) . "%</strong> (your active tax rate)</li>
                        <li>Recalculate all tax amounts based on: <code>Assessment Value × " . number_format($correct_tax_rate, 2) . "%</code></li>
                    </ul>
                    <button type='submit' name='fix_records' class='btn btn-danger' onclick='return confirm(\"Are you sure you want to fix these records? This will update " . count($invalid_records) . " assessment record(s).\");'>
                        🔧 Fix All Invalid Tax Rates
                    </button>
                    <a href='assessment_management.php' class='btn btn-secondary'>Cancel</a>
                  </form>";
        }
    }
    
} catch (PDOException $e) {
    echo "<div class='error'><strong>✗ Database Error:</strong> " . htmlspecialchars($e->getMessage()) . "</div>";
}

echo "    </div>
</body>
</html>";
?>

