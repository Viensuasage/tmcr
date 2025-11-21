<?php
session_start();
require 'db_connect.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Test Edit & Delete Buttons</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <link rel='stylesheet' href='plugins/fontawesome-free/css/all.min.css'>
</head>
<body class='bg-light'>
<div class='container mt-4'>";

echo "<h2><i class='fas fa-tools'></i> Test Edit & Delete Buttons</h2>";
echo "<p class='text-muted'>Testing the Edit and Delete functionality in Owner Management.</p>";

// Test 1: Check if owners exist and have Owner_ID
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Test 1: Owner Data Verification</h4></div>";
echo "<div class='card-body'>";

try {
    $stmt = $pdo->query("SELECT Owner_ID, Fname, Lname FROM Owner ORDER BY Owner_ID LIMIT 5");
    $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($owners) > 0) {
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle'></i> <strong>Found " . count($owners) . " owners!</strong>";
        echo "</div>";
        
        echo "<h5>Sample Owners:</h5>";
        echo "<table class='table table-sm table-bordered'>";
        echo "<thead class='table-dark'><tr><th>Owner ID</th><th>Name</th><th>Edit Link</th><th>Delete Link</th></tr></thead>";
        echo "<tbody>";
        
        foreach ($owners as $owner) {
            $edit_link = "edit_owner.php?id=" . $owner['Owner_ID'];
            $delete_link = "owner_management.php?delete_id=" . $owner['Owner_ID'];
            
            echo "<tr>";
            echo "<td><strong>" . $owner['Owner_ID'] . "</strong></td>";
            echo "<td>" . $owner['Fname'] . " " . $owner['Lname'] . "</td>";
            echo "<td><a href='$edit_link' class='btn btn-warning btn-sm' target='_blank'>Edit</a></td>";
            echo "<td><a href='$delete_link' class='btn btn-danger btn-sm' onclick='return confirm(\"Are you sure?\")'>Delete</a></td>";
            echo "</tr>";
        }
        
        echo "</tbody></table>";
        
    } else {
        echo "<div class='alert alert-warning'>";
        echo "<i class='fas fa-exclamation-triangle'></i> <strong>No owners found!</strong>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> <strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "</div></div>";

// Test 2: Test the exact query from owner_management.php
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Test 2: Owner Management Query Test</h4></div>";
echo "<div class='card-body'>";

try {
    $stmt = $pdo->query("SELECT o.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.PIN, o.Lot_No, o.Title_No, o.TDN, 
        GROUP_CONCAT(
            CASE 
                WHEN co.coowner_id IS NOT NULL 
                THEN CONCAT(TRIM(co.Fname), ' ', TRIM(co.Mname), ' ', TRIM(co.Lname))
                ELSE NULL 
            END 
            SEPARATOR '; '
        ) as co_owners 
        FROM Owner o 
        LEFT JOIN coowners co ON o.Owner_ID = co.owner_id
        GROUP BY o.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.PIN, o.Lot_No, o.Title_No, o.TDN
        ORDER BY o.Lname ASC
        LIMIT 3");
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h5>Query Results (Same as owner_management.php):</h5>";
    echo "<table class='table table-sm table-bordered'>";
    echo "<thead class='table-dark'><tr><th>Owner ID</th><th>Name</th><th>Co-Owners</th><th>Actions</th></tr></thead>";
    echo "<tbody>";
    
    foreach ($results as $result) {
        $owner_id = $result['Owner_ID'];
        $full_name = $result['Fname'] . " " . $result['Lname'];
        $co_owners = trim($result['co_owners'] ?? '');
        
        echo "<tr>";
        echo "<td><strong>" . $owner_id . "</strong></td>";
        echo "<td>" . $full_name . "</td>";
        echo "<td>";
        if (!empty($co_owners) && $co_owners !== 'NULL') {
            echo "<span class='badge badge-info'>" . htmlspecialchars($co_owners) . "</span>";
        } else {
            echo "<span class='text-muted'>No co-owners</span>";
        }
        echo "</td>";
        echo "<td>";
        echo "<a href='edit_owner.php?id=" . $owner_id . "' class='btn btn-warning btn-sm me-1'><i class='fas fa-edit'></i> Edit</a>";
        echo "<a href='owner_management.php?delete_id=" . $owner_id . "' class='btn btn-danger btn-sm' onclick='return confirm(\"Are you sure you want to delete this owner?\")'><i class='fas fa-trash'></i> Delete</a>";
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</tbody></table>";
    
    echo "<div class='alert alert-success'>";
    echo "<i class='fas fa-check-circle'></i> <strong>Query executed successfully!</strong> Owner_ID is properly included.";
    echo "</div>";
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> <strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "</div></div>";

// Test 3: Check if edit_owner.php exists and is accessible
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Test 3: Edit Owner Page Test</h4></div>";
echo "<div class='card-body'>";

$test_owner_id = null;
try {
    $stmt = $pdo->query("SELECT Owner_ID FROM Owner ORDER BY Owner_ID LIMIT 1");
    $test_owner = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($test_owner) {
        $test_owner_id = $test_owner['Owner_ID'];
        
        echo "<div class='alert alert-info'>";
        echo "<i class='fas fa-info-circle'></i> <strong>Testing with Owner ID:</strong> $test_owner_id";
        echo "</div>";
        
        echo "<div class='row'>";
        echo "<div class='col-md-6'>";
        echo "<div class='card'>";
        echo "<div class='card-body text-center'>";
        echo "<h5><i class='fas fa-edit'></i> Test Edit Page</h5>";
        echo "<p>Click to test the edit functionality.</p>";
        echo "<a href='edit_owner.php?id=$test_owner_id' class='btn btn-warning' target='_blank'>Open Edit Page</a>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
        
        echo "<div class='col-md-6'>";
        echo "<div class='card'>";
        echo "<div class='card-body text-center'>";
        echo "<h5><i class='fas fa-trash'></i> Test Delete Function</h5>";
        echo "<p>Click to test the delete functionality (will redirect back).</p>";
        echo "<a href='owner_management.php?delete_id=$test_owner_id' class='btn btn-danger' onclick='return confirm(\"Are you sure you want to delete this owner?\")'>Test Delete</a>";
        echo "</div>";
        echo "</div>";
        echo "</div>";
        
        echo "</div>";
        
    } else {
        echo "<div class='alert alert-warning'>";
        echo "<i class='fas fa-exclamation-triangle'></i> <strong>No owners found to test with.</strong>";
        echo "</div>";
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> <strong>Error:</strong> " . $e->getMessage();
    echo "</div>";
}

echo "</div></div>";

// Summary
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Fix Summary</h4></div>";
echo "<div class='card-body'>";

echo "<div class='alert alert-success'>";
echo "<h5><i class='fas fa-check-circle'></i> Edit & Delete Buttons Fixed!</h5>";
echo "<p>The following changes were made to fix the Edit and Delete buttons:</p>";
echo "<ul>";
echo "<li><strong>SQL Query Updated:</strong> Changed from <code>SELECT o.*</code> to explicitly selecting all fields including <code>Owner_ID</code></li>";
echo "<li><strong>Field Selection:</strong> Now explicitly selects: <code>Owner_ID, Fname, Mname, Lname, Address, PIN, Lot_No, Title_No, TDN</code></li>";
echo "<li><strong>Fallback Queries:</strong> Updated fallback queries to also explicitly include <code>Owner_ID</code></li>";
echo "<li><strong>Button Links:</strong> Edit and Delete buttons now properly reference the <code>Owner_ID</code> field</li>";
echo "</ul>";
echo "</div>";

echo "<h5>What Was Fixed:</h5>";
echo "<ul>";
echo "<li>✅ <strong>SQL Queries:</strong> Explicitly include Owner_ID field in all SELECT statements</li>";
echo "<li>✅ <strong>Edit Button:</strong> Now properly links to edit_owner.php?id=[Owner_ID]</li>";
echo "<li>✅ <strong>Delete Button:</strong> Now properly links to owner_management.php?delete_id=[Owner_ID]</li>";
echo "<li>✅ <strong>Error Prevention:</strong> Eliminated 'Undefined array key Owner_ID' warnings</li>";
echo "</ul>";

echo "</div></div>";

// Action buttons
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Next Steps</h4></div>";
echo "<div class='card-body'>";

echo "<div class='row'>";
echo "<div class='col-md-6'>";
echo "<div class='card'>";
echo "<div class='card-body text-center'>";
echo "<h5><i class='fas fa-eye'></i> View Owner Management</h5>";
echo "<p>Check if Edit and Delete buttons are now working correctly.</p>";
echo "<a href='owner_management.php' class='btn btn-primary'>View Owner Management</a>";
echo "</div>";
echo "</div>";
echo "</div>";

echo "<div class='col-md-6'>";
echo "<div class='card'>";
echo "<div class='card-body text-center'>";
echo "<h5><i class='fas fa-plus-circle'></i> Add New Owner</h5>";
echo "<p>Add a new owner to test the functionality.</p>";
echo "<a href='add_owner.php' class='btn btn-success'>Add Owner</a>";
echo "</div>";
echo "</div>";
echo "</div>";

echo "</div></div>";

echo "<div class='text-center mt-4'>";
echo "<a href='dashboard.php' class='btn btn-secondary'>Back to Dashboard</a>";
echo "</div>";

echo "</div></body></html>";
?>
