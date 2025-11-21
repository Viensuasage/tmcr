<?php
/**
 * Debug script to check owner forecasting data
 */

session_start();
require_once 'db_connect.php';

echo "<h1>Debug: Owner Forecasting Data</h1>";

// Check session
echo "<h2>1. Session Check</h2>";
if (isset($_SESSION['owner_id'])) {
    echo "✅ Owner ID: " . $_SESSION['owner_id'] . "<br>";
    echo "✅ Owner Name: " . ($_SESSION['owner_name'] ?? 'Not set') . "<br>";
} else {
    echo "❌ No owner session found<br>";
    echo "Available session data:<br>";
    echo "<pre>";
    print_r($_SESSION);
    echo "</pre>";
}

// Check database connection
echo "<h2>2. Database Connection</h2>";
try {
    $pdo->query("SELECT 1");
    echo "✅ Database connected successfully<br>";
} catch (PDOException $e) {
    echo "❌ Database connection failed: " . $e->getMessage() . "<br>";
}

// Check if owner has properties
if (isset($_SESSION['owner_id'])) {
    $owner_id = $_SESSION['owner_id'];
    
    echo "<h2>3. Owner Properties Check</h2>";
    
    // Check pending registrations
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM pending_registrations 
            WHERE submitted_by_owner_id = ? AND status = 'approved'
        ");
        $stmt->execute([$owner_id]);
        $reg_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "✅ Approved registrations: " . $reg_count . "<br>";
    } catch (PDOException $e) {
        echo "❌ Error checking registrations: " . $e->getMessage() . "<br>";
    }
    
    // Check pending revisions
    try {
        $stmt = $pdo->prepare("
            SELECT COUNT(*) as count
            FROM pending_revisions 
            WHERE property_owner_id = ? AND status = 'approved'
        ");
        $stmt->execute([$owner_id]);
        $rev_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "✅ Approved revisions: " . $rev_count . "<br>";
    } catch (PDOException $e) {
        echo "❌ Error checking revisions: " . $e->getMessage() . "<br>";
    }
    
    // Check owner records
    try {
        $stmt = $pdo->prepare("
            SELECT o.owner_id, o.fname, o.lname, o.email
            FROM owner o
            WHERE EXISTS (
                SELECT 1 FROM pending_registrations pr
                WHERE pr.status = 'approved'
                AND pr.submitted_by_owner_id = ?
                AND (
                    (pr.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY pr.tdn = BINARY o.TDN)
                    OR (BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname)
                )
            )
            OR EXISTS (
                SELECT 1 FROM pending_revisions prv
                WHERE prv.status = 'approved'
                AND prv.property_owner_id = ?
                AND (
                    (prv.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY prv.tdn = BINARY o.TDN)
                    OR (prv.new_owner_name IS NOT NULL AND BINARY o.Lname LIKE BINARY CONCAT('%', TRIM(SUBSTRING_INDEX(prv.new_owner_name, ',', 1)), '%'))
                )
            )
        ");
        $stmt->execute([$owner_id, $owner_id]);
        $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "✅ Found " . count($owners) . " owner records:<br>";
        foreach ($owners as $owner) {
            echo "- ID: " . $owner['owner_id'] . ", Name: " . $owner['fname'] . " " . $owner['lname'] . "<br>";
        }
        
        if (count($owners) > 0) {
            $owner_ids = array_column($owners, 'owner_id');
            $placeholders = str_repeat('?,', count($owner_ids) - 1) . '?';
            
            // Check properties
            $stmt = $pdo->prepare("
                SELECT 
                    p.Property_ID,
                    p.pin,
                    p.barangay,
                    p.Owner_ID,
                    CONCAT(o.fname, ' ', o.lname) as owner_name,
                    a.Assessment_ID,
                    a.kind,
                    a.class,
                    a.unit_value,
                    a.area
                FROM property p
                JOIN owner o ON p.Owner_ID = o.Owner_ID
                LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                WHERE p.Owner_ID IN ($placeholders)
                  AND a.unit_value > 0
                ORDER BY a.kind, p.Property_ID
            ");
            $stmt->execute($owner_ids);
            $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<br>✅ Found " . count($properties) . " properties with assessments:<br>";
            foreach ($properties as $prop) {
                echo "- PIN: " . $prop['pin'] . ", Type: " . $prop['kind'] . ", Class: " . $prop['class'] . ", Value: ₱" . number_format($prop['unit_value'], 2) . "/sqm<br>";
            }
        }
        
    } catch (PDOException $e) {
        echo "❌ Error checking owner records: " . $e->getMessage() . "<br>";
    }
}

// Test the forecasting class
echo "<h2>4. Forecasting Class Test</h2>";
try {
    // Include the forecasting class
    include_once 'owner_unit_value_forecasting.php';
    
    if (isset($_SESSION['owner_id'])) {
        $forecaster = new OwnerPropertyForecaster($pdo);
        $properties = $forecaster->getOwnerProperties($_SESSION['owner_id']);
        
        echo "✅ Forecasting class loaded successfully<br>";
        echo "✅ Found " . count($properties) . " properties for forecasting<br>";
        
        if (count($properties) > 0) {
            $summary = $forecaster->getPortfolioSummary($_SESSION['owner_id']);
            echo "✅ Portfolio summary generated<br>";
            echo "Total properties: " . $summary['total_properties'] . "<br>";
            echo "Current value: ₱" . number_format($summary['current_total_value'], 2) . "<br>";
        }
    }
} catch (Exception $e) {
    echo "❌ Error with forecasting class: " . $e->getMessage() . "<br>";
}

echo "<h2>5. Quick Links</h2>";
echo "<a href='owner_unit_value_forecasting.php'>Go to Forecasting Page</a><br>";
echo "<a href='owner_dashboard.php'>Go to Owner Dashboard</a><br>";
echo "<a href='owner_login.php'>Go to Owner Login</a><br>";

?>
