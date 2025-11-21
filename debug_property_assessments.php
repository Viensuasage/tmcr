<?php
session_start();
require 'db_connect.php';

// Check if user is authorized
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Debug Property Assessments</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.0/dist/css/bootstrap.min.css">
    <style>
        .has-assessments { background-color: #ffe6e6; }
        .no-assessments { background-color: #e6ffe6; }
    </style>
</head>
<body>
<div class="container-fluid mt-4">
    <h2>Property Assessment Status Debug</h2>
    <p>This page shows all properties and whether they have assessments or not.</p>
    <p>
        <span class="badge badge-danger">Red rows</span> = Has assessments (cannot add new assessment without pending revisions)<br>
        <span class="badge badge-success">Green rows</span> = No assessments (can add assessment freely)
    </p>
    
    <div class="table-responsive">
        <table class="table table-bordered table-sm">
            <thead class="thead-dark">
                <tr>
                    <th>Property ID</th>
                    <th>Property Identification No</th>
                    <th>TDN</th>
                    <th>PIN</th>
                    <th>Owner Name</th>
                    <th>Barangay</th>
                    <th>Assessment Count</th>
                    <th>Can Add Assessment?</th>
                </tr>
            </thead>
            <tbody>
<?php
try {
    $stmt = $pdo->query("
        SELECT p.Property_ID, p.Property_Identification_No, p.TDN, p.PIN, p.barangay,
               CONCAT(o.Fname, ' ', COALESCE(o.Mname, ''), ' ', o.Lname) as owner_name,
               COUNT(a.id) as assessment_count
        FROM property p
        JOIN owner o ON p.Owner_ID = o.Owner_ID
        LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
        GROUP BY p.Property_ID
        ORDER BY p.Property_ID
    ");
    
    $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($properties as $prop) {
        $hasAssessments = $prop['assessment_count'] > 0;
        $rowClass = $hasAssessments ? 'has-assessments' : 'no-assessments';
        $canAdd = !$hasAssessments ? 'Yes' : 'No (needs pending revision)';
        
        echo "<tr class='$rowClass'>";
        echo "<td>{$prop['Property_ID']}</td>";
        echo "<td>{$prop['Property_Identification_No']}</td>";
        echo "<td>" . ($prop['TDN'] ?? 'NULL') . "</td>";
        echo "<td>" . ($prop['PIN'] ?? 'NULL') . "</td>";
        echo "<td>{$prop['owner_name']}</td>";
        echo "<td>{$prop['barangay']}</td>";
        echo "<td><strong>{$prop['assessment_count']}</strong></td>";
        echo "<td>$canAdd</td>";
        echo "</tr>";
    }
} catch (PDOException $e) {
    echo "<tr><td colspan='8' class='text-danger'>Error: " . $e->getMessage() . "</td></tr>";
}
?>
            </tbody>
        </table>
    </div>
    
    <div class="mt-3">
        <a href="add_assessment.php" class="btn btn-primary">Go to Add Assessment</a>
        <a href="assessment_management.php" class="btn btn-secondary">Go to Assessment Management</a>
    </div>
</div>
</body>
</html>

