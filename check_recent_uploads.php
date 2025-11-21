<?php
require 'db_connect.php';

echo "<h1>Recent Registration Image Check</h1>";
echo "<style>table{border-collapse:collapse;width:100%;}th,td{border:1px solid #ddd;padding:8px;}th{background:#007bff;color:white;}.success{color:green;}.error{color:red;}</style>";

// Get last 5 registrations
$stmt = $pdo->query("
    SELECT id, fname, lname, property_images, id_image, submitted_at,
           LENGTH(property_images) as img_len,
           LENGTH(id_image) as id_len
    FROM pending_registrations 
    ORDER BY id DESC 
    LIMIT 5
");

echo "<table><tr><th>ID</th><th>Name</th><th>Submitted</th><th>Property Images</th><th>ID Image</th><th>Files on Disk</th></tr>";

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td><strong>{$row['id']}</strong></td>";
    echo "<td>" . htmlspecialchars($row['fname'] . ' ' . $row['lname']) . "</td>";
    echo "<td>" . htmlspecialchars($row['submitted_at']) . "</td>";
    
    // Property Images
    echo "<td>";
    if ($row['img_len'] > 2) {
        $images = json_decode($row['property_images'], true);
        if (is_array($images) && count($images) > 0) {
            echo count($images) . " images:<br>";
            foreach ($images as $img) {
                $exists = file_exists($img);
                echo ($exists ? '<span class="success">✅' : '<span class="error">❌') . ' ' . basename($img) . "</span><br>";
            }
        } else {
            echo '<span class="error">Invalid format</span>';
        }
    } else {
        echo '<span class="error">Empty</span>';
    }
    echo "</td>";
    
    // ID Image
    echo "<td>";
    if ($row['id_len'] > 0) {
        $exists = file_exists($row['id_image']);
        echo ($exists ? '<span class="success">✅ ' : '<span class="error">❌ ') . basename($row['id_image']) . "</span>";
    } else {
        echo '<span class="error">Empty</span>';
    }
    echo "</td>";
    
    // Files on disk
    echo "<td>";
    $img_count = 0;
    $id_count = 0;
    if ($row['img_len'] > 2) {
        $images = json_decode($row['property_images'], true);
        if (is_array($images)) {
            foreach ($images as $img) {
                if (file_exists($img)) $img_count++;
            }
        }
    }
    if ($row['id_len'] > 0 && file_exists($row['id_image'])) {
        $id_count = 1;
    }
    echo "Property: $img_count<br>ID: $id_count";
    echo "</td>";
    
    echo "</tr>";
}

echo "</table>";

// Check upload directories
echo "<h2>Upload Directories</h2>";
echo "<p>Property Images: " . count(glob('uploads/property_images/*')) . " files</p>";
echo "<p>ID Images: " . count(glob('uploads/id_images/*')) . " files</p>";
?>
















