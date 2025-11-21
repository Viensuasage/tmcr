<?php
require 'db_connect.php';

$stmt = $pdo->prepare("SELECT id, property_images, id_image FROM pending_registrations WHERE id = 106");
$stmt->execute();
$reg = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<h1>Registration 106 Image Paths from Database</h1>";
echo "<pre>";
echo "ID: " . $reg['id'] . "\n\n";

echo "property_images (raw):\n";
var_dump($reg['property_images']);
echo "\n";

echo "property_images (decoded):\n";
$decoded = json_decode($reg['property_images'], true);
var_dump($decoded);
echo "\n";

echo "id_image (raw):\n";
var_dump($reg['id_image']);
echo "\n";

// Check what paths would be constructed
echo "\n=== PATH CONSTRUCTION TEST ===\n";
echo "Current PHP file location: " . __DIR__ . "\n";
echo "Document root: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'NOT SET') . "\n";
echo "Script name: " . ($_SERVER['SCRIPT_NAME'] ?? 'NOT SET') . "\n";
echo "Request URI: " . ($_SERVER['REQUEST_URI'] ?? 'NOT SET') . "\n";

if (isset($_SERVER['HTTP_HOST'])) {
    $baseUrl = 'http://' . $_SERVER['HTTP_HOST'];
    $scriptDir = dirname($_SERVER['SCRIPT_NAME']);
    echo "Base URL: $baseUrl\n";
    echo "Script directory: $scriptDir\n";
    
    if (is_array($decoded)) {
        echo "\n=== EXPECTED FULL URLs ===\n";
        foreach ($decoded as $img) {
            $fullUrl = $baseUrl . $scriptDir . '/' . ltrim($img, '/');
            echo "Image: $img\n";
            echo "Full URL: $fullUrl\n";
            
            // Also try root-relative
            $rootRelative = $scriptDir . '/' . ltrim($img, '/');
            echo "Root-relative: $rootRelative\n\n";
        }
    }
    
    if (!empty($reg['id_image'])) {
        $fullUrl = $baseUrl . $scriptDir . '/' . ltrim($reg['id_image'], '/');
        echo "ID Image: " . $reg['id_image'] . "\n";
        echo "Full URL: $fullUrl\n";
        $rootRelative = $scriptDir . '/' . ltrim($reg['id_image'], '/');
        echo "Root-relative: $rootRelative\n";
    }
}
echo "</pre>";
?>
















