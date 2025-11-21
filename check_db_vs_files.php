<?php
require 'db_connect.php';

echo "<h1>Database vs Files Comparison</h1>";
echo "<style>
body{font-family:Arial;padding:20px;background:#f5f5f5;}
.card{background:white;padding:20px;margin:10px 0;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
table{width:100%;border-collapse:collapse;}
th,td{border:1px solid #ddd;padding:8px;}
th{background:#007bff;color:white;}
.success{color:green;font-weight:bold;}
.error{color:red;font-weight:bold;}
code{background:#f8f9fa;padding:2px 6px;border-radius:3px;font-size:11px;}
</style>";

// Get all registrations with image data
$stmt = $pdo->query("
    SELECT id, fname, lname, property_images, id_image, pin 
    FROM pending_registrations 
    WHERE (property_images IS NOT NULL AND property_images != '' AND property_images != '[]' AND property_images != 'null')
       OR (id_image IS NOT NULL AND id_image != '' AND id_image != 'null')
    ORDER BY id DESC
    LIMIT 20
");

$registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<div class='card'>";
echo "<h2>Checking " . count($registrations) . " Registrations with Image Data</h2>";

echo "<table>";
echo "<tr>
        <th>ID</th>
        <th>Name</th>
        <th>PIN</th>
        <th>Property Images<br>in DB</th>
        <th>Files Exist?</th>
        <th>ID Image<br>in DB</th>
        <th>File Exists?</th>
        <th>Status</th>
      </tr>";

$totalChecked = 0;
$totalWithFiles = 0;
$totalMissingFiles = 0;

foreach ($registrations as $reg) {
    $totalChecked++;
    echo "<tr>";
    echo "<td><strong>" . $reg['id'] . "</strong></td>";
    echo "<td>" . htmlspecialchars($reg['fname'] . ' ' . $reg['lname']) . "</td>";
    echo "<td><code>" . htmlspecialchars(substr($reg['pin'], 0, 20)) . "...</code></td>";
    
    // Check property images
    echo "<td>";
    $hasPropertyImages = false;
    $propertyFilesExist = false;
    if (!empty($reg['property_images']) && $reg['property_images'] !== '[]' && $reg['property_images'] !== 'null') {
        $hasPropertyImages = true;
        $images = json_decode($reg['property_images'], true);
        if (is_array($images)) {
            echo "<strong>" . count($images) . " images</strong><br>";
            foreach ($images as $imgPath) {
                $cleanPath = str_replace('\\/', '/', $imgPath);
                $cleanPath = ltrim($cleanPath, '/');
                $fullPath = __DIR__ . '/' . $cleanPath;
                
                if (file_exists($fullPath)) {
                    echo "<span class='success'>✅</span> ";
                    $propertyFilesExist = true;
                } else {
                    echo "<span class='error'>❌</span> ";
                }
                echo "<small>" . basename($cleanPath) . "</small><br>";
            }
        }
    } else {
        echo "<span style='color:#999;'>None</span>";
    }
    echo "</td>";
    
    echo "<td>";
    if ($hasPropertyImages) {
        echo $propertyFilesExist ? "<span class='success'>✅ YES</span>" : "<span class='error'>❌ NO</span>";
    } else {
        echo "-";
    }
    echo "</td>";
    
    // Check ID image
    echo "<td>";
    $hasIdImage = false;
    $idFileExists = false;
    if (!empty($reg['id_image']) && $reg['id_image'] !== 'null') {
        $hasIdImage = true;
        $idPath = str_replace('\\/', '/', $reg['id_image']);
        $idPath = ltrim($idPath, '/');
        echo "<code>" . htmlspecialchars(basename($idPath)) . "</code>";
        
        $fullPath = __DIR__ . '/' . $idPath;
        if (file_exists($fullPath)) {
            $idFileExists = true;
        }
    } else {
        echo "<span style='color:#999;'>None</span>";
    }
    echo "</td>";
    
    echo "<td>";
    if ($hasIdImage) {
        echo $idFileExists ? "<span class='success'>✅ YES</span>" : "<span class='error'>❌ NO</span>";
    } else {
        echo "-";
    }
    echo "</td>";
    
    // Status
    echo "<td>";
    if ($hasPropertyImages && $propertyFilesExist && $hasIdImage && $idFileExists) {
        echo "<span class='success'>✅ All OK</span>";
        $totalWithFiles++;
    } elseif ($hasPropertyImages || $hasIdImage) {
        echo "<span class='error'>❌ Files Missing</span>";
        $totalMissingFiles++;
    } else {
        echo "-";
    }
    echo "</td>";
    
    echo "</tr>";
}

echo "</table>";

echo "<h3>Summary:</h3>";
echo "<p>Total checked: <strong>$totalChecked</strong></p>";
echo "<p>Registrations with files on disk: <strong class='success'>$totalWithFiles</strong></p>";
echo "<p>Registrations missing files: <strong class='error'>$totalMissingFiles</strong></p>";

echo "</div>";

// Show which files actually exist
echo "<div class='card'>";
echo "<h2>Files That Actually Exist on Server:</h2>";

$propertyFiles = glob('uploads/property_images/*.jpg');
$idFiles = glob('uploads/id_images/*.jpg');

echo "<h3>Property Images (" . count($propertyFiles) . " files):</h3>";
echo "<ul>";
foreach ($propertyFiles as $file) {
    echo "<li><code>" . basename($file) . "</code></li>";
}
echo "</ul>";

echo "<h3>ID Images (" . count($idFiles) . " files):</h3>";
echo "<ul>";
foreach ($idFiles as $file) {
    echo "<li><code>" . basename($file) . "</code></li>";
}
echo "</ul>";

echo "</div>";

// Find registrations that match existing files
if (count($propertyFiles) > 0 || count($idFiles) > 0) {
    echo "<div class='card'>";
    echo "<h2>🎯 Test These Registrations (Files Exist):</h2>";
    echo "<ul>";
    
    foreach ($registrations as $reg) {
        $shouldDisplay = false;
        
        // Check property images
        if (!empty($reg['property_images'])) {
            $images = json_decode($reg['property_images'], true);
            if (is_array($images)) {
                foreach ($images as $imgPath) {
                    $cleanPath = basename(str_replace('\\/', '/', $imgPath));
                    foreach ($propertyFiles as $existingFile) {
                        if (basename($existingFile) === $cleanPath) {
                            $shouldDisplay = true;
                            break 2;
                        }
                    }
                }
            }
        }
        
        // Check ID image
        if (!empty($reg['id_image'])) {
            $idCleanPath = basename(str_replace('\\/', '/', $reg['id_image']));
            foreach ($idFiles as $existingFile) {
                if (basename($existingFile) === $idCleanPath) {
                    $shouldDisplay = true;
                    break;
                }
            }
        }
        
        if ($shouldDisplay) {
            echo "<li><strong>Registration ID {$reg['id']}</strong> - {$reg['fname']} {$reg['lname']} (PIN: {$reg['pin']}) - <span class='success'>✅ Files exist, should display!</span></li>";
        }
    }
    
    echo "</ul>";
    echo "</div>";
}
?>


