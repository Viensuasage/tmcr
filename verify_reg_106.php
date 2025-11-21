<?php
require 'db_connect.php';

$stmt = $pdo->prepare("SELECT id, property_images, id_image, fname, lname FROM pending_registrations WHERE id = 106");
$stmt->execute();
$reg = $stmt->fetch(PDO::FETCH_ASSOC);

echo "<h1>Registration 106 - Verification</h1>";
echo "<p><strong>Name:</strong> " . htmlspecialchars($reg['fname'] . ' ' . $reg['lname']) . "</p>";

echo "<h2>Property Images (from database):</h2>";
$images = json_decode($reg['property_images'], true);
echo "<pre>";
print_r($images);
echo "</pre>";

echo "<h2>Test Image URLs:</h2>";
foreach ($images as $i => $path) {
    $url = '/capstone1/' . $path;
    echo "<p>Image " . ($i + 1) . ": <a href='$url' target='_blank'>$url</a></p>";
    echo "<img src='$url' style='max-width:200px;border:2px solid green;margin:5px;' onerror='this.style.borderColor=\"red\";' onload='this.style.borderColor=\"green\";'>";
}

echo "<h2>ID Image:</h2>";
$idUrl = '/capstone1/' . $reg['id_image'];
echo "<p>ID Image: <a href='$idUrl' target='_blank'>$idUrl</a></p>";
echo "<img src='$idUrl' style='max-width:200px;border:2px solid green;margin:5px;' onerror='this.style.borderColor=\"red\";' onload='this.style.borderColor=\"green\";'>";

echo "<h2>If images above load, the paths are correct!</h2>";
?>
















