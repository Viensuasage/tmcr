<?php
require 'db_connect.php';

// Get last registration
$stmt = $pdo->query("SELECT id, fname, lname, property_images, id_image, submitted_at FROM pending_registrations ORDER BY id DESC LIMIT 1");
$reg = $stmt->fetch(PDO::FETCH_ASSOC);

if ($reg) {
    echo "<h2>Last Registration: ID {$reg['id']}</h2>";
    echo "<p><strong>Name:</strong> {$reg['fname']} {$reg['lname']}</p>";
    echo "<p><strong>Submitted:</strong> {$reg['submitted_at']}</p>";
    
    // Check property images
    echo "<h3>Property Images:</h3>";
    if (!empty($reg['property_images']) && $reg['property_images'] !== '[]') {
        $images = json_decode($reg['property_images'], true);
        if (is_array($images)) {
            echo "<p>Found " . count($images) . " images in database:</p><ul>";
            foreach ($images as $img) {
                $exists = file_exists($img);
                echo "<li>" . ($exists ? "✅" : "❌") . " " . htmlspecialchars($img);
                if ($exists) {
                    echo " (" . filesize($img) . " bytes)";
                }
                echo "</li>";
            }
            echo "</ul>";
        } else {
            echo "<p>❌ Invalid format: " . htmlspecialchars(substr($reg['property_images'], 0, 100)) . "</p>";
        }
    } else {
        echo "<p>❌ Empty or null</p>";
    }
    
    // Check ID image
    echo "<h3>ID Image:</h3>";
    if (!empty($reg['id_image'])) {
        $exists = file_exists($reg['id_image']);
        echo "<p>" . ($exists ? "✅" : "❌") . " " . htmlspecialchars($reg['id_image']);
        if ($exists) {
            echo " (" . filesize($reg['id_image']) . " bytes)";
        }
        echo "</p>";
    } else {
        echo "<p>❌ Empty or null</p>";
    }
} else {
    echo "<p>No registrations found</p>";
}
?>
















