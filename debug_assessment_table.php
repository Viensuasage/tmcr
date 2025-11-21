<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

echo "<h2>Assessment Table Structure</h2>";
echo "<pre>";

// Check table structure
$columns = $pdo->query("DESCRIBE Assessment")->fetchAll(PDO::FETCH_ASSOC);
echo "Table columns:\n";
foreach ($columns as $column) {
    echo "- " . $column['Field'] . " (" . $column['Type'] . ")\n";
}

echo "\n\nSample data:\n";
    $sample = $pdo->query("SELECT * FROM assessment LIMIT 1")->fetch(PDO::FETCH_ASSOC);
if ($sample) {
    foreach ($sample as $key => $value) {
        echo "- $key: " . (is_null($value) ? 'NULL' : $value) . "\n";
    }
} else {
    echo "No data found in Assessment table\n";
}

echo "\n\nFull query result:\n";
$stmt = $pdo->prepare("
    SELECT a.*, c.class_name, p.Property_Identification_No, p.Barangay,
           o.Fname, o.Mname, o.Lname
    FROM assessment a 
    LEFT JOIN classification c ON a.classification_ID = c.class_id 
    LEFT JOIN Property p ON a.Property_ID = p.Property_ID
    LEFT JOIN Owner o ON p.Owner_ID = o.Owner_ID
    ORDER BY a.Assessment_ID DESC
    LIMIT 1
");
$stmt->execute();
$result = $stmt->fetch(PDO::FETCH_ASSOC);

if ($result) {
    foreach ($result as $key => $value) {
        echo "- $key: " . (is_null($value) ? 'NULL' : $value) . "\n";
    }
} else {
    echo "No data found with joins\n";
}

echo "</pre>";
?>
