<?php
require 'db_connect.php';

$stmt = $pdo->prepare("SELECT id, property_images, id_image, fname, lname FROM pending_registrations WHERE id = 106");
$stmt->execute();
$reg = $reg = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<h1>Registration 106 - Exact Format Check</h1>";
echo "<style>pre{background:#f5f5f5;padding:15px;border:1px solid #ddd;border-radius:5px;overflow-x:auto;} .json{color:#333;} .path{color:#0066cc;font-weight:bold;}</style>";

echo "<h2>Registration Info:</h2>";
echo "<p><strong>ID:</strong> " . $reg['id'] . "</p>";
echo "<p><strong>Name:</strong> " . htmlspecialchars($reg['fname'] . ' ' . $reg['lname']) . "</p>";

echo "<h2>Property Images (raw from DB):</h2>";
echo "<pre class='json'>" . htmlspecialchars($reg['property_images']) . "</pre>";

$decoded = json_decode($reg['property_images'], true);
echo "<h2>Property Images (decoded as array):</h2>";
echo "<pre>";
print_r($decoded);
echo "</pre>";

echo "<h2>Individual Image Paths:</h2>";
if (is_array($decoded)) {
    foreach ($decoded as $i => $path) {
        echo "<p><strong>Image " . ($i + 1) . ":</strong></p>";
        echo "<pre class='path'>" . htmlspecialchars($path) . "</pre>";
        echo "<p>Length: " . strlen($path) . " chars</p>";
        echo "<p>Starts with 'uploads/': " . (strpos($path, 'uploads/') === 0 ? 'YES ✅' : 'NO ❌') . "</p>";
        echo "<p>Starts with '/capstone1/': " . (strpos($path, '/capstone1/') === 0 ? 'YES ✅' : 'NO ❌') . "</p>";
        
        // Test if file exists
        $cleanPath = str_replace('\\/', '/', $path);
        $filePath = __DIR__ . '/' . ltrim($cleanPath, '/');
        echo "<p>File exists: " . (file_exists($filePath) ? 'YES ✅ - ' . $filePath : 'NO ❌ - ' . $filePath) . "</p>";
        
        // Show what the URL should be
        echo "<p>Should load from: <code>http://localhost" . ($cleanPath[0] === '/' ? '' : '/capstone1/') . $cleanPath . "</code></p>";
        echo "<hr>";
    }
}

echo "<h2>ID Image (raw from DB):</h2>";
echo "<pre class='path'>" . htmlspecialchars($reg['id_image']) . "</pre>";
echo "<p>Length: " . strlen($reg['id_image']) . " chars</p>";
echo "<p>Starts with 'uploads/': " . (strpos($reg['id_image'], 'uploads/') === 0 ? 'YES ✅' : 'NO ❌') . "</p>";
echo "<p>Starts with '/capstone1/': " . (strpos($reg['id_image'], '/capstone1/') === 0 ? 'YES ✅' : 'NO ❌') . "</p>";

// Test if file exists
$idCleanPath = str_replace('\\/', '/', $reg['id_image']);
$idFilePath = __DIR__ . '/' . ltrim($idCleanPath, '/');
echo "<p>File exists: " . (file_exists($idFilePath) ? 'YES ✅ - ' . $idFilePath : 'NO ❌ - ' . $idFilePath) . "</p>";
echo "<p>Should load from: <code>http://localhost" . ($idCleanPath[0] === '/' ? '' : '/capstone1/') . $idCleanPath . "</code></p>";

echo "<h2>🎯 EXACT PATHS TO USE IN CODE:</h2>";
echo "<p>Based on the working test page, use these exact formats:</p>";
echo "<pre>";
if (is_array($decoded)) {
    foreach ($decoded as $i => $path) {
        $clean = str_replace('\\/', '/', $path);
        $final = ($clean[0] === '/' ? '' : '/capstone1/') . $clean;
        echo "Property Image " . ($i + 1) . ": " . $final . "\n";
    }
}
$idFinal = ($idCleanPath[0] === '/' ? '' : '/capstone1/') . $idCleanPath;
echo "ID Image: " . $idFinal . "\n";
echo "</pre>";
?>
















