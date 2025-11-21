<?php
require 'db_connect.php';

// Simple test to check if we can get owner properties
$owner_id = $_GET['owner_id'] ?? '';

if (empty($owner_id)) {
    echo "Owner ID is required";
    exit;
}

echo "<h1>Testing Owner Properties for ID: $owner_id</h1>";

try {
    // Test 1: Check if owner exists
    echo "<h2>Test 1: Owner Check</h2>";
    $owner_stmt = $pdo->prepare("SELECT * FROM owner WHERE owner_id = ?");
    $owner_stmt->execute([$owner_id]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($owner) {
        echo "<p>✅ Owner found: " . $owner['Fname'] . " " . $owner['Lname'] . "</p>";
        echo "<p>TDN: " . ($owner['TDN'] ?: 'NULL') . "</p>";
    } else {
        echo "<p>❌ Owner not found</p>";
        exit;
    }
    
    // Test 2: Check direct properties
    echo "<h2>Test 2: Direct Properties</h2>";
    $direct_stmt = $pdo->prepare("SELECT * FROM property WHERE Owner_ID = ?");
    $direct_stmt->execute([$owner_id]);
    $direct_properties = $direct_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Direct properties found: " . count($direct_properties) . "</p>";
    if (count($direct_properties) > 0) {
        echo "<pre>" . print_r($direct_properties, true) . "</pre>";
    }
    
    // Test 3: Check approved registrations by TDN
    echo "<h2>Test 3: Approved Registrations by TDN</h2>";
    if (!empty($owner['TDN'])) {
        $approved_stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE status = 'approved' AND tdn = ?");
        $approved_stmt->execute([$owner['TDN']]);
        $approved_properties = $approved_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<p>Approved properties by TDN: " . count($approved_properties) . "</p>";
        if (count($approved_properties) > 0) {
            echo "<pre>" . print_r($approved_properties, true) . "</pre>";
        }
    } else {
        echo "<p>No TDN available for this owner</p>";
    }
    
    // Test 4: Check approved registrations by name
    echo "<h2>Test 4: Approved Registrations by Name</h2>";
    $name_stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE status = 'approved' AND fname = ? AND lname = ?");
    $name_stmt->execute([$owner['Fname'], $owner['Lname']]);
    $name_properties = $name_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Approved properties by name: " . count($name_properties) . "</p>";
    if (count($name_properties) > 0) {
        echo "<pre>" . print_r($name_properties, true) . "</pre>";
    }
    
    // Test 5: Check all pending registrations
    echo "<h2>Test 5: All Pending Registrations</h2>";
    $all_stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE status = 'approved' LIMIT 10");
    $all_stmt->execute();
    $all_properties = $all_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<p>Total approved registrations: " . count($all_properties) . "</p>";
    if (count($all_properties) > 0) {
        echo "<pre>" . print_r($all_properties, true) . "</pre>";
    }
    
} catch (PDOException $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
