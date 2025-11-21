<?php
require 'db_connect.php';

echo "<h1>Registration 106 Image Test</h1>";
echo "<style>
body{font-family:Arial;padding:20px;background:#f5f5f5;}
.test{background:white;padding:20px;margin:10px 0;border-radius:8px;border:2px solid #28a745;}
img{max-width:300px;margin:10px;border:3px solid #28a745;}
.success{color:green;font-weight:bold;}
</style>";

// Get Registration 106
$stmt = $pdo->prepare("SELECT property_images, id_image FROM pending_registrations WHERE id = 106");
$stmt->execute();
$reg = $stmt->fetch(PDO::FETCH_ASSOC);

$baseUrl = 'http://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']) . '/';
$baseUrl = rtrim($baseUrl, '/') . '/';

echo "<div class='test'>";
echo "<h2>Base URL: <code>$baseUrl</code></h2>";

// Test property images
$images = json_decode($reg['property_images'], true);
if (is_array($images)) {
    echo "<h3>Property Images:</h3>";
    foreach ($images as $index => $path) {
        $fullUrl = $baseUrl . $path;
        echo "<p><strong>Image " . ($index + 1) . ":</strong></p>";
        echo "<p>Path in DB: <code>$path</code></p>";
        echo "<p>Full URL: <code>$fullUrl</code></p>";
        echo "<img src='$fullUrl' onerror=\"this.style.border='3px solid red'; alert('FAILED: ' + this.src);\" />";
    }
}

// Test ID image
if (!empty($reg['id_image'])) {
    $fullUrl = $baseUrl . $reg['id_image'];
    echo "<h3>ID Image:</h3>";
    echo "<p>Path in DB: <code>{$reg['id_image']}</code></p>";
    echo "<p>Full URL: <code>$fullUrl</code></p>";
    echo "<img src='$fullUrl' onerror=\"this.style.border='3px solid red'; alert('FAILED: ' + this.src);\" />";
}

echo "</div>";

echo "<div class='test'>";
echo "<h2>✅ If images display above, the fix is working!</h2>";
echo "<p>Now test in the modal with Registration 106.</p>";
echo "<p><a href='pending_registrations.php'>Go to Pending Registrations</a></p>";
echo "</div>";
?>


