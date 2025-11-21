<?php
session_start();
require 'db_connect.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Co-Owners Status Check</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <link rel='stylesheet' href='plugins/fontawesome-free/css/all.min.css'>
</head>
<body class='bg-light'>
<div class='container mt-4'>";

echo "<h2><i class='fas fa-search'></i> Co-Owners Status Check</h2>";
echo "<p class='text-muted'>Diagnosing why co-owners are not displaying in Owner Management.</p>";

// Check if coowners table exists
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Table Status</h4></div>";
echo "<div class='card-body'>";

try {
    $pdo->query("SELECT 1 FROM coowners LIMIT 1");
    echo "<div class='alert alert-success'>";
    echo "<i class='fas fa-check-circle'></i> <strong>CoOwners table exists!</strong>";
    echo "</div>";
    
    // Check table structure
    $stmt = $pdo->query("DESCRIBE coowners");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h5>Table Structure:</h5>";
    echo "<table class='table table-sm table-bordered'>";
    echo "<thead class='table-dark'><tr><th>Column</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr></thead>";
    echo "<tbody>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>" . $column['Field'] . "</td>";
        echo "<td>" . $column['Type'] . "</td>";
        echo "<td>" . $column['Null'] . "</td>";
        echo "<td>" . $column['Key'] . "</td>";
        echo "<td>" . $column['Default'] . "</td>";
        echo "</tr>";
    }
    echo "</tbody></table>";
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> <strong>CoOwners table does not exist!</strong>";
    echo "<br>Error: " . $e->getMessage();
    echo "</div>";
}

echo "</div></div>";

// Check data in coowners table
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Data Status</h4></div>";
echo "<div class='card-body'>";

try {
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM coowners");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    if ($count == 0) {
        echo "<div class='alert alert-warning'>";
        echo "<i class='fas fa-exclamation-triangle'></i> <strong>No co-owners found!</strong> The coowners table is empty.";
        echo "</div>";
        
        echo "<p>This is why you're seeing 'No co-owners' for all owners. The table exists but has no data.</p>";
        
        echo "<div class='alert alert-info'>";
        echo "<h5><i class='fas fa-lightbulb'></i> Solution:</h5>";
        echo "<p>You need to add co-owners to the database. You can:</p>";
        echo "<ul>";
        echo "<li>Use the 'Add Sample Co-Owners' button below to add test data</li>";
        echo "<li>Add co-owners manually through the Add Owner form</li>";
        echo "<li>Import co-owners from a CSV file</li>";
        echo "</ul>";
        echo "</div>";
    } else {
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle'></i> <strong>Found $count co-owners in the database!</strong>";
        echo "</div>";
        
        // Show sample co-owners
                       $stmt = $pdo->query("SELECT co.*, o.Fname as owner_fname, o.Lname as owner_lname 
                   FROM coowners co 
                   JOIN owner o ON co.owner_id = o.Owner_ID 
                   ORDER BY co.Created_At DESC 
                   LIMIT 5");
        $coowners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h5>Recent Co-Owners:</h5>";
        echo "<table class='table table-sm table-bordered'>";
        echo "<thead class='table-dark'><tr><th>Co-Owner</th><th>Owner</th><th>Created</th></tr></thead>";
        echo "<tbody>";
        foreach ($coowners as $coowner) {
            echo "<tr>";
            echo "<td>" . $coowner['Fname'] . " " . $coowner['Mname'] . " " . $coowner['Lname'] . "</td>";
            echo "<td>" . $coowner['owner_fname'] . " " . $coowner['owner_lname'] . "</td>";
            echo "<td>" . $coowner['Created_At'] . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
    }
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> Error checking co-owners data: " . $e->getMessage();
    echo "</div>";
}

echo "</div></div>";

// Test the query used in owner_management.php
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Query Test</h4></div>";
echo "<div class='card-body'>";

try {
           $stmt = $pdo->query("SELECT o.Owner_ID, o.Fname, o.Lname, 
           GROUP_CONCAT(
               CASE 
                   WHEN co.coowner_id IS NOT NULL 
                   THEN CONCAT(TRIM(co.Fname), ' ', TRIM(co.Mname), ' ', TRIM(co.Lname))
                   ELSE NULL 
               END 
               SEPARATOR '; '
           ) as co_owners 
           FROM owner o 
           LEFT JOIN coowners co ON o.Owner_ID = co.owner_id
           GROUP BY o.Owner_ID, o.Fname, o.Lname
           ORDER BY o.Lname ASC
           LIMIT 5");
    
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h5>Test Query Results (same as owner_management.php):</h5>";
    echo "<table class='table table-sm table-bordered'>";
    echo "<thead class='table-dark'><tr><th>Owner</th><th>Co-Owners (Raw)</th><th>Display Status</th></tr></thead>";
    echo "<tbody>";
    
    foreach ($results as $result) {
        $co_owners = trim($result['co_owners'] ?? '');
        $has_co_owners = !empty($co_owners) && $co_owners !== 'NULL' && $co_owners !== '';
        
        echo "<tr>";
        echo "<td><strong>" . $result['Fname'] . " " . $result['Lname'] . "</strong></td>";
        echo "<td><code>" . htmlspecialchars($co_owners ?: 'NULL') . "</code></td>";
        echo "<td>";
        if ($has_co_owners) {
            echo "<span class='badge badge-success'>Will Display</span>";
        } else {
            echo "<span class='badge badge-secondary'>No co-owners</span>";
        }
        echo "</td>";
        echo "</tr>";
    }
    
    echo "</tbody></table>";
    
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> Error testing query: " . $e->getMessage();
    echo "</div>";
}

echo "</div></div>";

// Action buttons
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Actions</h4></div>";
echo "<div class='card-body'>";

echo "<div class='row'>";
echo "<div class='col-md-6'>";
echo "<div class='card'>";
echo "<div class='card-body text-center'>";
echo "<h5><i class='fas fa-plus-circle'></i> Add Sample Data</h5>";
echo "<p>Add test co-owners to see the functionality in action.</p>";
echo "<a href='add_sample_coowners.php' class='btn btn-primary'>Add Sample Co-Owners</a>";
echo "</div>";
echo "</div>";
echo "</div>";

echo "<div class='col-md-6'>";
echo "<div class='card'>";
echo "<div class='card-body text-center'>";
echo "<h5><i class='fas fa-eye'></i> View Owner Management</h5>";
echo "<p>Go to the Owner Management page to see the results.</p>";
echo "<a href='owner_management.php' class='btn btn-success'>View Owner Management</a>";
echo "</div>";
echo "</div>";
echo "</div>";

echo "</div></div>";

echo "<div class='text-center mt-4'>";
echo "<a href='dashboard.php' class='btn btn-secondary'>Back to Dashboard</a>";
echo "</div>";

echo "</div></body></html>";
?>
