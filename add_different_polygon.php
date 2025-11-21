<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin'])) {
    die("Access denied");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['property_id'])) {
    $property_id = intval($_POST['property_id']);
    
    // Create DIFFERENT polygons at different locations
    $polygonSets = [
        // Polygon 1 - North area
        [
            [10.545, 122.840],
            [10.546, 122.840],
            [10.546, 122.841],
            [10.545, 122.841],
            [10.545, 122.840]
        ],
        // Polygon 2 - South area
        [
            [10.530, 122.835],
            [10.531, 122.835],
            [10.531, 122.836],
            [10.530, 122.836],
            [10.530, 122.835]
        ],
        // Polygon 3 - East area
        [
            [10.538, 122.850],
            [10.539, 122.850],
            [10.539, 122.851],
            [10.538, 122.851],
            [10.538, 122.850]
        ],
        // Polygon 4 - West area
        [
            [10.535, 122.830],
            [10.536, 122.830],
            [10.536, 122.831],
            [10.535, 122.831],
            [10.535, 122.830]
        ]
    ];
    
    $randomPolygon = $polygonSets[array_rand($polygonSets)];
    $polygonJSON = json_encode($randomPolygon);
    
    try {
        $stmt = $pdo->prepare("UPDATE pending_registrations 
                               SET drawn_polygon_coordinates = ? 
                               WHERE id = ? AND status = 'approved'");
        $stmt->execute([$polygonJSON, $property_id]);
        
        if ($stmt->rowCount() > 0) {
            echo "✅ Polygon added to property ID $property_id<br>";
            echo "<a href='map_view.php'>View Map</a> | <a href='debug_map_polygons.php'>Debug Page</a>";
        }
    } catch (PDOException $e) {
        echo "Error: " . $e->getMessage();
    }
    exit;
}

// Get approved properties without polygons
$stmt = $pdo->query("SELECT id, pin, 
                    CONCAT(fname, ' ', lname) as owner
                    FROM pending_registrations 
                    WHERE status = 'approved'
                      AND (drawn_polygon_coordinates IS NULL 
                           OR drawn_polygon_coordinates = ''
                           OR drawn_polygon_coordinates = 'null')
                    ORDER BY id DESC
                    LIMIT 10");
$props = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Add Different Polygon</title>
    <style>
        body { font-family: Arial; margin: 20px; background: #f5f5f5; }
        .container { max-width: 600px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; }
        h1 { color: #333; }
        select, button { padding: 10px; margin: 10px 0; font-size: 14px; }
        button { background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #0056b3; }
    </style>
</head>
<body>
    <div class="container">
        <h1>Add Polygon at Different Location</h1>
        <p>This adds polygons at different locations so you can see multiple polygons on the map.</p>
        
        <form method="POST">
            <label><strong>Select Property:</strong></label><br>
            <select name="property_id" required style="width: 100%;">
                <?php foreach ($props as $prop): ?>
                <option value="<?= $prop['id'] ?>">
                    ID <?= $prop['id'] ?> - <?= htmlspecialchars($prop['pin']) ?> - <?= htmlspecialchars($prop['owner']) ?>
                </option>
                <?php endforeach; ?>
            </select><br>
            <button type="submit">Add Polygon at Random Location</button>
        </form>
    </div>
</body>
</html>












