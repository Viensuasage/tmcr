<?php
session_start();
require 'db_connect.php';

// Secure role check and redirect
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Database Co-Owners Check</h2>";

try {
    // Check if coowners table exists
    $pdo->query("SELECT 1 FROM coowners LIMIT 1");
    echo "<p style='color: green;'>✅ coowners table exists</p>";
    
    // Count total co-owners
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM coowners");
    $count = $stmt->fetch(PDO::FETCH_ASSOC)['count'];
    echo "<p><strong>Total co-owners in database:</strong> $count</p>";
    
    if ($count > 0) {
        // Show all co-owners
        $stmt = $pdo->query("SELECT * FROM coowners ORDER BY CoOwner_ID DESC LIMIT 10");
        $coowners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h3>Recent Co-Owners:</h3>";
        echo "<table border='1' style='border-collapse: collapse;'>";
        echo "<tr><th>CoOwner_ID</th><th>Owner_ID</th><th>First Name</th><th>Middle Name</th><th>Last Name</th><th>Created At</th></tr>";
        foreach ($coowners as $coowner) {
            echo "<tr>";
            echo "<td>" . $coowner['CoOwner_ID'] . "</td>";
            echo "<td>" . $coowner['Owner_ID'] . "</td>";
            echo "<td>" . $coowner['Fname'] . "</td>";
            echo "<td>" . $coowner['Mname'] . "</td>";
            echo "<td>" . $coowner['Lname'] . "</td>";
            echo "<td>" . $coowner['Created_At'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Check if owners exist for these co-owners
        echo "<h3>Owner-CoOwner Relationship Check:</h3>";
        $stmt = $pdo->query("SELECT o.Owner_ID, o.Fname, o.Lname, COUNT(co.CoOwner_ID) as co_owner_count 
                            FROM Owner o 
                            LEFT JOIN coowners co ON o.Owner_ID = co.Owner_ID 
                            GROUP BY o.Owner_ID 
                            HAVING co_owner_count > 0 
                            ORDER BY o.Owner_ID DESC 
                            LIMIT 5");
        $owners_with_coowners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (count($owners_with_coowners) > 0) {
            echo "<table border='1' style='border-collapse: collapse;'>";
            echo "<tr><th>Owner_ID</th><th>Owner Name</th><th>Co-Owner Count</th></tr>";
            foreach ($owners_with_coowners as $owner) {
                echo "<tr>";
                echo "<td>" . $owner['Owner_ID'] . "</td>";
                echo "<td>" . $owner['Fname'] . " " . $owner['Lname'] . "</td>";
                echo "<td>" . $owner['co_owner_count'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p style='color: red;'>❌ No owners found with co-owners!</p>";
        }
        
    } else {
        echo "<p style='color: red;'>❌ No co-owners found in database!</p>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<br><a href='owner_management.php'>Back to Owner Management</a>";
?>
