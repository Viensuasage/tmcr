<?php
require 'db_connect.php';

echo "<h1>Image Paths vs Files - Diagnostic</h1>";
echo "<style>
table{border-collapse:collapse;width:100%;margin:10px 0;}
th,td{border:1px solid #ddd;padding:8px;text-align:left;}
th{background:#007bff;color:white;}
.success{color:green;}
.error{color:red;}
</style>";

// Get all registrations with image data
$stmt = $pdo->query("
    SELECT id, fname, lname, property_images, id_image 
    FROM pending_registrations 
    WHERE (property_images IS NOT NULL AND property_images != '' AND property_images != '[]')
       OR (id_image IS NOT NULL AND id_image != '' AND id_image != 'null')
    ORDER BY id DESC
    LIMIT 20
");

echo "<table>";
echo "<tr><th>ID</th><th>Name</th><th>Property Images in DB</th><th>Files Exist?</th><th>ID Image in DB</th><th>File Exists?</th><th>Fix Needed?</th></tr>";

while ($reg = $stmt->fetch(PDO::FETCH_ASSOC)) {
    echo "<tr>";
    echo "<td><strong>{$reg['id']}</strong></td>";
    echo "<td>" . htmlspecialchars($reg['fname'] . ' ' . $reg['lname']) . "</td>";
    
    // Check property images
    echo "<td>";
    $propertyIssues = [];
    if (!empty($reg['property_images']) && $reg['property_images'] !== '[]') {
        $images = json_decode($reg['property_images'], true);
        if (is_array($images)) {
            echo count($images) . " images:<br>";
            foreach ($images as $img) {
                $cleanPath = str_replace('\\/', '/', $img);
                $cleanPath = ltrim($cleanPath, '/');
                $fullPath = __DIR__ . '/' . $cleanPath;
                $exists = file_exists($fullPath);
                
                if ($exists) {
                    echo "<span class='success'>✅ " . basename($cleanPath) . "</span><br>";
                } else {
                    echo "<span class='error'>❌ " . basename($cleanPath) . " - NOT FOUND</span><br>";
                    $propertyIssues[] = $cleanPath;
                }
            }
        }
    } else {
        echo "None";
    }
    echo "</td>";
    
    echo "<td>";
    echo empty($propertyIssues) ? "<span class='success'>✅ All OK</span>" : "<span class='error'>❌ " . count($propertyIssues) . " missing</span>";
    echo "</td>";
    
    // Check ID image
    echo "<td>";
    $idIssue = false;
    if (!empty($reg['id_image']) && $reg['id_image'] !== 'null') {
        $idPath = str_replace('\\/', '/', $reg['id_image']);
        $idPath = ltrim($idPath, '/');
        echo htmlspecialchars(basename($idPath));
        $fullPath = __DIR__ . '/' . $idPath;
        $idExists = file_exists($fullPath);
        if (!$idExists) {
            $idIssue = true;
        }
    } else {
        echo "None";
    }
    echo "</td>";
    
    echo "<td>";
    if (!empty($reg['id_image']) && $reg['id_image'] !== 'null') {
        $idPath = str_replace('\\/', '/', $reg['id_image']);
        $idPath = ltrim($idPath, '/');
        $fullPath = __DIR__ . '/' . $idPath;
        $idExists = file_exists($fullPath);
        echo $idExists ? "<span class='success'>✅</span>" : "<span class='error'>❌</span>";
    } else {
        echo "-";
    }
    echo "</td>";
    
    echo "<td>";
    if (!empty($propertyIssues) || $idIssue) {
        echo "<span class='error'>❌ Fix needed</span>";
    } else {
        echo "<span class='success'>✅ OK</span>";
    }
    echo "</td>";
    
    echo "</tr>";
}

echo "</table>";

echo "<h2>Summary:</h2>";
echo "<p>This shows which registrations have image paths in the database that don't match files on the server.</p>";
echo "<p><strong>Issue:</strong> If paths are in DB but files don't exist, the files were either never uploaded or were deleted.</p>";
?>
















