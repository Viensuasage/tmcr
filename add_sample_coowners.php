<?php
session_start();
require 'db_connect.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='utf-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Add Sample Co-Owners</title>
    <link rel='stylesheet' href='https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css'>
    <link rel='stylesheet' href='plugins/fontawesome-free/css/all.min.css'>
</head>
<body class='bg-light'>
<div class='container mt-4'>";

echo "<h2><i class='fas fa-users'></i> Add Sample Co-Owners</h2>";
echo "<p class='text-muted'>This script will add sample co-owners to existing owners for testing purposes.</p>";

// Check if coowners table exists
try {
    $pdo->query("SELECT 1 FROM coowners LIMIT 1");
    echo "<div class='alert alert-success'>";
    echo "<i class='fas fa-check-circle'></i> CoOwners table exists!";
    echo "</div>";
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>";
    echo "<i class='fas fa-times-circle'></i> CoOwners table does not exist. Creating it...";
    echo "</div>";
    
    // Create the coowners table
    $create_table_sql = "CREATE TABLE IF NOT EXISTS coowners (
        coowner_id INT AUTO_INCREMENT PRIMARY KEY,
        owner_id INT NOT NULL,
        Fname VARCHAR(50),
        Mname VARCHAR(50),
        Lname VARCHAR(50),
        Created_At TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (owner_id) REFERENCES owner(Owner_ID) ON DELETE CASCADE
    )";
    
    try {
        $pdo->exec($create_table_sql);
        echo "<div class='alert alert-success'>";
        echo "<i class='fas fa-check-circle'></i> CoOwners table created successfully!";
        echo "</div>";
    } catch (PDOException $e) {
        echo "<div class='alert alert-danger'>";
        echo "<i class='fas fa-times-circle'></i> Error creating coowners table: " . $e->getMessage();
        echo "</div>";
        exit;
    }
}

// Get existing owners
$stmt = $pdo->query("SELECT Owner_ID, Fname, Lname FROM owner ORDER BY Owner_ID LIMIT 10");
$owners = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (empty($owners)) {
    echo "<div class='alert alert-warning'>";
    echo "<i class='fas fa-exclamation-triangle'></i> No owners found in the database.";
    echo "</div>";
    echo "<div class='text-center mt-4'>";
    echo "<a href='add_owner.php' class='btn btn-primary'>Add Owner First</a>";
    echo "</div>";
    echo "</div></body></html>";
    exit;
}

// Sample co-owners data
$sample_coowners = [
    ['Fname' => 'Maria', 'Mname' => 'Santos', 'Lname' => 'Garcia'],
    ['Fname' => 'Juan', 'Mname' => 'Cruz', 'Lname' => 'Reyes'],
    ['Fname' => 'Ana', 'Mname' => 'Lopez', 'Lname' => 'Martinez'],
    ['Fname' => 'Pedro', 'Mname' => 'Gonzalez', 'Lname' => 'Torres'],
    ['Fname' => 'Carmen', 'Mname' => 'Rodriguez', 'Lname' => 'Flores'],
    ['Fname' => 'Luis', 'Mname' => 'Perez', 'Lname' => 'Morales'],
    ['Fname' => 'Isabel', 'Mname' => 'Hernandez', 'Lname' => 'Vargas'],
    ['Fname' => 'Roberto', 'Mname' => 'Jimenez', 'Lname' => 'Castro'],
    ['Fname' => 'Elena', 'Mname' => 'Moreno', 'Lname' => 'Ortiz'],
    ['Fname' => 'Carlos', 'Mname' => 'Ruiz', 'Lname' => 'Silva']
];

$added_count = 0;
$errors = [];

echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Adding Sample Co-Owners</h4></div>";
echo "<div class='card-body'>";

foreach ($owners as $index => $owner) {
    // Add 1-3 co-owners per owner
    $num_coowners = rand(1, 3);
    
    for ($i = 0; $i < $num_coowners; $i++) {
        $coowner = $sample_coowners[array_rand($sample_coowners)];
        
        try {
                           $stmt = $pdo->prepare("INSERT INTO coowners (owner_id, Fname, Mname, Lname) VALUES (?, ?, ?, ?)");
            $stmt->execute([$owner['Owner_ID'], $coowner['Fname'], $coowner['Mname'], $coowner['Lname']]);
            $added_count++;
            
            echo "<div class='alert alert-success'>";
            echo "<i class='fas fa-plus-circle'></i> Added co-owner: <strong>" . $coowner['Fname'] . " " . $coowner['Mname'] . " " . $coowner['Lname'] . "</strong> to owner: <strong>" . $owner['Fname'] . " " . $owner['Lname'] . "</strong>";
            echo "</div>";
        } catch (PDOException $e) {
            $errors[] = "Error adding co-owner for owner " . $owner['Fname'] . " " . $owner['Lname'] . ": " . $e->getMessage();
            echo "<div class='alert alert-danger'>";
            echo "<i class='fas fa-times-circle'></i> Error adding co-owner for owner " . $owner['Fname'] . " " . $owner['Lname'] . ": " . $e->getMessage();
            echo "</div>";
        }
    }
}

echo "</div></div>";

// Show summary
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Summary</h4></div>";
echo "<div class='card-body'>";

echo "<div class='alert alert-info'>";
echo "<h5><i class='fas fa-info-circle'></i> Operation Complete!</h5>";
echo "<ul>";
echo "<li><strong>Total co-owners added:</strong> $added_count</li>";
echo "<li><strong>Owners processed:</strong> " . count($owners) . "</li>";
echo "<li><strong>Errors:</strong> " . count($errors) . "</li>";
echo "</ul>";
echo "</div>";

if (!empty($errors)) {
    echo "<div class='alert alert-warning'>";
    echo "<h5><i class='fas fa-exclamation-triangle'></i> Errors Encountered:</h5>";
    echo "<ul>";
    foreach ($errors as $error) {
        echo "<li>$error</li>";
    }
    echo "</ul>";
    echo "</div>";
}

echo "</div></div>";

// Test the co-owners display
echo "<div class='card mb-4'>";
echo "<div class='card-header'><h4>Test Co-Owners Display</h4></div>";
echo "<div class='card-body'>";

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

$test_results = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<h5>Sample Results:</h5>";
echo "<table class='table table-sm table-bordered'>";
echo "<thead class='table-dark'><tr><th>Owner</th><th>Co-Owners</th></tr></thead>";
echo "<tbody>";

foreach ($test_results as $result) {
    $co_owners = trim($result['co_owners'] ?? '');
    $has_co_owners = !empty($co_owners) && $co_owners !== 'NULL' && $co_owners !== '';
    
    echo "<tr>";
    echo "<td><strong>" . $result['Fname'] . " " . $result['Lname'] . "</strong></td>";
    echo "<td>";
    if ($has_co_owners) {
        $co_owners_array = explode(';', $co_owners);
        foreach ($co_owners_array as $co_owner) {
            $co_owner = trim($co_owner);
            if (!empty($co_owner)) {
                echo "<span class='badge badge-info me-1'>" . htmlspecialchars($co_owner) . "</span>";
            }
        }
    } else {
        echo "<span class='text-muted'>No co-owners</span>";
    }
    echo "</td>";
    echo "</tr>";
}

echo "</tbody></table>";
echo "</div></div>";

echo "<div class='text-center mt-4'>";
echo "<a href='owner_management.php' class='btn btn-primary'>View Owner Management</a>";
echo "<a href='dashboard.php' class='btn btn-secondary ms-2'>Back to Dashboard</a>";
echo "</div>";

echo "</div></body></html>";
?>
