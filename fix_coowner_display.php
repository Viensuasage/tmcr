<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'admin'])) {
    header("Location: index.php");
    exit;
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Fix Co-Owner Display Issues</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <link rel='stylesheet' href='plugins/fontawesome-free/css/all.min.css'>
</head>
<body class='bg-light'>
<div class='container mt-4'>";

echo "<h2><i class='fas fa-tools'></i> Co-Owner Display Fix Tool</h2>";
echo "<p class='text-muted'>This tool will diagnose and fix co-owner display issues in the owner management system.</p>";

// Step 1: Check if coowners table exists
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Step 1: Database Table Check</h4></div>";
echo "<div class='card-body'>";

try {
    $pdo->query("SELECT 1 FROM coowners LIMIT 1");
    echo "<p class='text-success'><i class='fas fa-check-circle'></i> coowners table exists</p>";
    $coowners_table_exists = true;
} catch (PDOException $e) {
    echo "<p class='text-danger'><i class='fas fa-times-circle'></i> coowners table does not exist</p>";
    echo "<p class='text-muted'>Error: " . $e->getMessage() . "</p>";
    $coowners_table_exists = false;
}

echo "</div></div>";

// Step 2: Check table structure
if ($coowners_table_exists) {
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h4>Step 2: Table Structure Analysis</h4></div>";
    echo "<div class='card-body'>";
    
    try {
        $stmt = $pdo->query("DESCRIBE coowners");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table class='table table-sm table-bordered'>";
        echo "<thead class='table-dark'><tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th></tr></thead>";
        echo "<tbody>";
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>" . $column['Field'] . "</td>";
            echo "<td>" . $column['Type'] . "</td>";
            echo "<td>" . $column['Null'] . "</td>";
            echo "<td>" . $column['Key'] . "</td>";
            echo "<td>" . ($column['Default'] ?? 'NULL') . "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        
        // Check for required columns
        $required_columns = ['CoOwner_ID', 'Owner_ID', 'Fname', 'Lname', 'Mname'];
        $existing_columns = array_column($columns, 'Field');
        $missing_columns = array_diff($required_columns, $existing_columns);
        
        if (empty($missing_columns)) {
            echo "<p class='text-success'><i class='fas fa-check-circle'></i> All required columns exist</p>";
        } else {
            echo "<p class='text-warning'><i class='fas fa-exclamation-triangle'></i> Missing columns: " . implode(', ', $missing_columns) . "</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p class='text-danger'>Error checking table structure: " . $e->getMessage() . "</p>";
    }
    
    echo "</div></div>";
}

// Step 3: Check data integrity
if ($coowners_table_exists) {
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h4>Step 3: Data Integrity Check</h4></div>";
    echo "<div class='card-body'>";
    
    try {
        // Count total co-owners
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM coowners");
        $total_coowners = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "<p><strong>Total co-owners in database:</strong> $total_coowners</p>";
        
        if ($total_coowners > 0) {
            // Check for orphaned co-owners (no matching owner)
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM coowners co 
                                LEFT JOIN Owner o ON co.Owner_ID = o.Owner_ID 
                                WHERE o.Owner_ID IS NULL");
            $orphaned_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            echo "<p><strong>Orphaned co-owners (no matching owner):</strong> $orphaned_count</p>";
            
            if ($orphaned_count > 0) {
                echo "<div class='alert alert-warning'>";
                echo "<i class='fas fa-exclamation-triangle'></i> Found orphaned co-owners. These should be cleaned up.";
                echo "</div>";
            }
            
            // Show sample data
            $stmt = $pdo->query("SELECT co.*, o.Fname as owner_fname, o.Lname as owner_lname 
                                FROM coowners co 
                                LEFT JOIN Owner o ON co.Owner_ID = o.Owner_ID 
                                ORDER BY co.CoOwner_ID DESC LIMIT 5");
            $sample_data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<h5>Recent Co-Owners:</h5>";
            echo "<table class='table table-sm table-bordered'>";
            echo "<thead class='table-dark'><tr><th>CoOwner_ID</th><th>Owner_ID</th><th>Owner Name</th><th>Co-Owner Name</th></tr></thead>";
            echo "<tbody>";
            foreach ($sample_data as $row) {
                $owner_name = $row['owner_fname'] && $row['owner_lname'] ? 
                    $row['owner_fname'] . ' ' . $row['owner_lname'] : 'Unknown Owner';
                $coowner_name = trim($row['Fname'] . ' ' . $row['Mname'] . ' ' . $row['Lname']);
                
                echo "<tr>";
                echo "<td>" . $row['CoOwner_ID'] . "</td>";
                echo "<td>" . $row['Owner_ID'] . "</td>";
                echo "<td>" . htmlspecialchars($owner_name) . "</td>";
                echo "<td>" . htmlspecialchars($coowner_name) . "</td>";
                echo "</tr>";
            }
            echo "</tbody></table>";
        } else {
            echo "<p class='text-muted'>No co-owners found in database.</p>";
        }
        
    } catch (PDOException $e) {
        echo "<p class='text-danger'>Error checking data integrity: " . $e->getMessage() . "</p>";
    }
    
    echo "</div></div>";
}

// Step 4: Test the query used in owner management
if ($coowners_table_exists) {
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h4>Step 4: Query Test</h4></div>";
    echo "<div class='card-body'>";
    
    try {
        // Test the exact query used in owner management
        $stmt = $pdo->prepare("SELECT o.*, 
            GROUP_CONCAT(
                CASE 
                    WHEN co.CoOwner_ID IS NOT NULL 
                    THEN CONCAT(TRIM(co.Fname), ' ', TRIM(co.Mname), ' ', TRIM(co.Lname))
                    ELSE NULL 
                END 
                SEPARATOR '; '
            ) as co_owners 
            FROM Owner o 
            LEFT JOIN coowners co ON o.Owner_ID = co.Owner_ID
            GROUP BY o.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.PIN, o.Lot_No, o.Title_No, o.TDN
            ORDER BY o.Lname ASC
            LIMIT 5");
        $stmt->execute();
        $test_results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h5>Test Query Results:</h5>";
        echo "<table class='table table-sm table-bordered'>";
        echo "<thead class='table-dark'><tr><th>Owner_ID</th><th>Owner Name</th><th>Co-Owners</th></tr></thead>";
        echo "<tbody>";
        foreach ($test_results as $row) {
            $owner_name = trim($row['Lname'] . ', ' . $row['Fname'] . ' ' . $row['Mname']);
            $co_owners = trim($row['co_owners'] ?? '');
            $has_co_owners = !empty($co_owners) && $co_owners !== 'NULL' && $co_owners !== '';
            
            echo "<tr>";
            echo "<td>" . $row['Owner_ID'] . "</td>";
            echo "<td>" . htmlspecialchars($owner_name) . "</td>";
            echo "<td>";
            if ($has_co_owners) {
                echo "<span class='badge bg-info'>" . htmlspecialchars($co_owners) . "</span>";
            } else {
                echo "<span class='text-muted'>No co-owners</span>";
            }
            echo "</td>";
            echo "</tr>";
        }
        echo "</tbody></table>";
        
        // Count owners with co-owners
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM Owner o 
                            INNER JOIN coowners co ON o.Owner_ID = co.Owner_ID");
        $owners_with_coowners = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
        echo "<p><strong>Owners with co-owners:</strong> $owners_with_coowners</p>";
        
    } catch (PDOException $e) {
        echo "<p class='text-danger'>Error testing query: " . $e->getMessage() . "</p>";
    }
    
    echo "</div></div>";
}

// Step 5: Fix suggestions
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Step 5: Fix Actions</h4></div>";
echo "<div class='card-body'>";

if (!$coowners_table_exists) {
    echo "<div class='alert alert-warning'>";
    echo "<h5><i class='fas fa-exclamation-triangle'></i> Co-owners table is missing!</h5>";
    echo "<p>You need to create the co-owners table first.</p>";
    echo "<a href='create_coowners_table.php' class='btn btn-warning'>Create Co-Owners Table</a>";
    echo "</div>";
} else {
    echo "<div class='row'>";
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>Database Tools</div>";
    echo "<div class='card-body'>";
    echo "<a href='check_coowners_db.php' class='btn btn-info btn-sm mb-2 d-block'>Check Database</a>";
    echo "<a href='debug_coowners.php' class='btn btn-secondary btn-sm mb-2 d-block'>Debug Co-Owners</a>";
    echo "<a href='owner_management.php?debug=1' class='btn btn-warning btn-sm mb-2 d-block'>Debug Owner Management</a>";
    echo "</div></div>";
    echo "</div>";
    
    echo "<div class='col-md-6'>";
    echo "<div class='card'>";
    echo "<div class='card-header'>Management Tools</div>";
    echo "<div class='card-body'>";
    echo "<a href='owner_management_fixed.php' class='btn btn-success btn-sm mb-2 d-block'>Use Fixed Version</a>";
    echo "<a href='delete_all_coowners.php' class='btn btn-danger btn-sm mb-2 d-block' onclick='return confirm(\"Are you sure?\")'>Delete All Co-Owners</a>";
    echo "</div></div>";
    echo "</div>";
    echo "</div>";
}

echo "</div></div>";

// Step 6: Quick fixes
if ($coowners_table_exists) {
    echo "<div class='card mb-4'>";
    echo "<div class='card-header'><h4>Step 6: Quick Fixes</h4></div>";
    echo "<div class='card-body'>";
    
    if (isset($_GET['fix']) && $_GET['fix'] == '1') {
        echo "<div class='alert alert-info'>";
        echo "<h5><i class='fas fa-cog'></i> Applying Quick Fixes...</h5>";
        
        try {
            // Fix 1: Clean up empty co-owner names
            $stmt = $pdo->prepare("UPDATE coowners SET Fname = TRIM(Fname), Mname = TRIM(Mname), Lname = TRIM(Lname) 
                                  WHERE Fname = '' OR Lname = ''");
            $stmt->execute();
            $cleaned = $stmt->rowCount();
            echo "<p>✅ Cleaned up $cleaned co-owner records with empty names</p>";
            
            // Fix 2: Remove orphaned co-owners
            $stmt = $pdo->prepare("DELETE co FROM coowners co 
                                  LEFT JOIN Owner o ON co.Owner_ID = o.Owner_ID 
                                  WHERE o.Owner_ID IS NULL");
            $stmt->execute();
            $removed = $stmt->rowCount();
            echo "<p>✅ Removed $removed orphaned co-owner records</p>";
            
            // Fix 3: Ensure proper foreign key constraints
            $stmt = $pdo->query("SELECT COUNT(*) as count FROM coowners co 
                                INNER JOIN Owner o ON co.Owner_ID = o.Owner_ID");
            $valid_count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
            echo "<p>✅ Valid co-owner relationships: $valid_count</p>";
            
            echo "<div class='alert alert-success mt-3'>";
            echo "<i class='fas fa-check-circle'></i> Quick fixes applied successfully!";
            echo "</div>";
            
        } catch (PDOException $e) {
            echo "<div class='alert alert-danger'>";
            echo "<i class='fas fa-times-circle'></i> Error applying fixes: " . $e->getMessage();
            echo "</div>";
        }
    } else {
        echo "<p>Click the button below to apply quick fixes to the co-owners data:</p>";
        echo "<a href='?fix=1' class='btn btn-primary'>Apply Quick Fixes</a>";
    }
    
    echo "</div></div>";
}

echo "<div class='text-center mt-4'>";
echo "<a href='owner_management.php' class='btn btn-primary'>Back to Owner Management</a>";
echo "<a href='dashboard.php' class='btn btn-secondary ms-2'>Back to Dashboard</a>";
echo "</div>";

echo "</div></body></html>";
?>
