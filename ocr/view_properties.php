<?php
require 'db_connect.php';

// ✅ Flash message (success or error)
if (isset($_GET['success'])) {
    echo '<div style="background-color: #d4edda; color: #155724; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
        ✅ ' . htmlspecialchars($_GET['success']) . '
    </div>';
}

if (isset($_GET['error'])) {
    echo '<div style="background-color: #f8d7da; color: #721c24; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
        ❌ ' . htmlspecialchars($_GET['error']) . '
    </div>';
}

// ✅ 1. Kuhaa ang property ID halin sa URL
$property_id = $_GET['id'] ?? null;

// ✅ 2. I-check kun may ara gid nga ID kag kun numero siya
if (!$property_id || !is_numeric($property_id)) {

    exit;
}

// ✅ 3. I-query ang property
$stmt = $pdo->prepare("
    SELECT 
        p.Property_ID,
        p.Property_Identification_No AS PIN,
        p.Property_Location AS Location,
        p.Area,
        c.Classification_Name AS Classification
    FROM property p
    LEFT JOIN classification c ON p.Classification_ID = c.Classification_ID
    WHERE p.Property_ID = ?
");
$stmt->execute([$property_id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

// ✅ 4. I-check kun may result
if (!$row) {
    exit;
}
?>

<!-- ✅ 5. Display sang property info -->
<h2>Property Details</h2>
<p><strong>Location:</strong> <?= htmlspecialchars($row['Location']) ?></p>
<p><strong>PIN:</strong> <?= htmlspecialchars($row['PIN']) ?></p>
<p><strong>Area (sqm):</strong> <?= htmlspecialchars($row['Area']) ?></p>
<p><strong>Classification:</strong> <?= htmlspecialchars($row['Classification']) ?></p>
