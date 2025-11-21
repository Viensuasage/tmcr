<?php
session_start();
require 'db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Check Unit Values - Owner Management</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background-color: #f5f5f5;
        }
        .container {
            background: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            max-width: 1200px;
            margin: 0 auto;
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #4CAF50;
            padding-bottom: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border: 1px solid #ddd;
        }
        th {
            background-color: #4CAF50;
            color: white;
            font-weight: bold;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        tr:hover {
            background-color: #f1f1f1;
        }
        .value {
            font-weight: bold;
            color: #2196F3;
        }
        .null {
            color: #999;
            font-style: italic;
        }
        .calculated {
            background-color: #fff3cd;
        }
        .from-assessment {
            background-color: #d4edda;
        }
        .from-registration {
            background-color: #cce5ff;
        }
        .search-box {
            margin-bottom: 20px;
        }
        .search-box input {
            padding: 10px;
            width: 300px;
            border: 2px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
        }
        .search-box button {
            padding: 10px 20px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
        }
        .search-box button:hover {
            background-color: #45a049;
        }
        .legend {
            margin-top: 20px;
            padding: 10px;
            background-color: #f9f9f9;
            border-radius: 4px;
        }
        .legend div {
            display: inline-block;
            margin-right: 20px;
            padding: 5px 10px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔍 Unit Value Diagnostic - Owner Management Properties</h1>
        
        <div class="search-box">
            <input type="text" id="searchInput" placeholder="Enter TDN or PIN to search...">
            <button onclick="searchProperty()">Search Specific Property</button>
            <button onclick="showAll()">Show All Properties</button>
        </div>

        <div class="legend">
            <strong>Color Legend:</strong>
            <div class="from-assessment">From Assessment Table</div>
            <div class="from-registration">From Pending Registration</div>
            <div class="calculated">Calculated (Area × Rate)</div>
        </div>

        <div id="results">
            <?php
            try {
                $searchTerm = isset($_GET['search']) ? trim($_GET['search']) : '';
                
                $sql = "
                SELECT 
                    p.property_id,
                    p.tdn,
                    p.property_Identification_No as pin,
                    p.area,
                    p.classification,
                    CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                    
                    -- Unit value from assessment table
                    a.unit_value as assessment_unit_value,
                    a.Effectivity_Date as assessment_date,
                    
                    -- Unit value from pending registrations
                    pr.unit_value as registration_unit_value,
                    pr.total_land_value as registration_total_land,
                    pr.processed_at as registration_date,
                    
                    -- Calculated unit value
                    CASE 
                        WHEN p.area > 0 THEN
                            p.area * CASE 
                                WHEN LOWER(p.classification) LIKE '%commercial%' THEN 8000
                                WHEN LOWER(p.classification) LIKE '%industrial%' THEN 6000
                                WHEN LOWER(p.classification) LIKE '%agricultural%' THEN 150
                                WHEN LOWER(p.classification) LIKE '%institutional%' THEN 5000
                                WHEN LOWER(p.classification) LIKE '%special%' THEN 4000
                                ELSE 3500
                            END
                        ELSE 0
                    END as calculated_unit_value,
                    
                    -- Final unit value (what system will use)
                    COALESCE(
                        a.unit_value,
                        pr.unit_value,
                        pr.total_land_value,
                        CASE 
                            WHEN p.area > 0 THEN
                                p.area * CASE 
                                    WHEN LOWER(p.classification) LIKE '%commercial%' THEN 8000
                                    WHEN LOWER(p.classification) LIKE '%industrial%' THEN 6000
                                    WHEN LOWER(p.classification) LIKE '%agricultural%' THEN 150
                                    WHEN LOWER(p.classification) LIKE '%institutional%' THEN 5000
                                    WHEN LOWER(p.classification) LIKE '%special%' THEN 4000
                                    ELSE 3500
                                END
                            ELSE 0
                        END
                    ) as final_unit_value,
                    
                    -- Source indicator
                    CASE 
                        WHEN a.unit_value IS NOT NULL THEN 'Assessment'
                        WHEN pr.unit_value IS NOT NULL THEN 'Registration (unit_value)'
                        WHEN pr.total_land_value IS NOT NULL THEN 'Registration (total_land_value)'
                        WHEN p.area > 0 THEN 'Calculated'
                        ELSE 'NONE'
                    END as unit_value_source
                    
                FROM property p
                JOIN owner o ON p.owner_id = o.owner_id
                LEFT JOIN (
                    SELECT Property_ID, unit_value, Effectivity_Date,
                           ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
                    FROM assessment
                ) a ON p.property_id = a.Property_ID AND a.rn = 1
                LEFT JOIN (
                    SELECT tdn, pin, unit_value, total_land_value, processed_at,
                           ROW_NUMBER() OVER (PARTITION BY tdn, pin ORDER BY processed_at DESC, id DESC) as rn
                    FROM pending_registrations
                    WHERE status = 'approved'
                ) pr ON (
                    (p.tdn IS NOT NULL AND BINARY p.tdn = BINARY pr.tdn) OR 
                    (p.property_Identification_No IS NOT NULL AND BINARY p.property_Identification_No = BINARY pr.pin)
                ) AND pr.rn = 1
                ";
                
                if (!empty($searchTerm)) {
                    $sql .= " WHERE p.tdn LIKE :search OR p.property_Identification_No LIKE :search";
                }
                
                $sql .= " ORDER BY p.property_id DESC LIMIT 50";
                
                $stmt = $pdo->prepare($sql);
                
                if (!empty($searchTerm)) {
                    $searchPattern = "%$searchTerm%";
                    $stmt->bindParam(':search', $searchPattern);
                }
                
                $stmt->execute();
                $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
                
                if (count($properties) > 0) {
                    echo "<table>";
                    echo "<thead><tr>";
                    echo "<th>Property ID</th>";
                    echo "<th>TDN</th>";
                    echo "<th>PIN</th>";
                    echo "<th>Owner</th>";
                    echo "<th>Area (sq.m)</th>";
                    echo "<th>Classification</th>";
                    echo "<th>Assessment UV</th>";
                    echo "<th>Registration UV</th>";
                    echo "<th>Calculated UV</th>";
                    echo "<th>Final UV</th>";
                    echo "<th>Source</th>";
                    echo "</tr></thead>";
                    echo "<tbody>";
                    
                    foreach ($properties as $prop) {
                        $rowClass = '';
                        switch ($prop['unit_value_source']) {
                            case 'Assessment':
                                $rowClass = 'from-assessment';
                                break;
                            case 'Registration (unit_value)':
                            case 'Registration (total_land_value)':
                                $rowClass = 'from-registration';
                                break;
                            case 'Calculated':
                                $rowClass = 'calculated';
                                break;
                        }
                        
                        echo "<tr class='$rowClass'>";
                        echo "<td>" . htmlspecialchars($prop['property_id']) . "</td>";
                        echo "<td>" . htmlspecialchars($prop['tdn'] ?? 'N/A') . "</td>";
                        echo "<td>" . htmlspecialchars($prop['pin'] ?? 'N/A') . "</td>";
                        echo "<td>" . htmlspecialchars($prop['owner_name']) . "</td>";
                        echo "<td>" . number_format($prop['area'], 2) . "</td>";
                        echo "<td>" . htmlspecialchars($prop['classification']) . "</td>";
                        
                        // Assessment unit value
                        if ($prop['assessment_unit_value']) {
                            echo "<td class='value'>₱" . number_format($prop['assessment_unit_value'], 2) . "</td>";
                        } else {
                            echo "<td class='null'>NULL</td>";
                        }
                        
                        // Registration unit value
                        if ($prop['registration_unit_value']) {
                            echo "<td class='value'>₱" . number_format($prop['registration_unit_value'], 2) . "</td>";
                        } elseif ($prop['registration_total_land']) {
                            echo "<td class='value'>₱" . number_format($prop['registration_total_land'], 2) . " (total)</td>";
                        } else {
                            echo "<td class='null'>NULL</td>";
                        }
                        
                        // Calculated unit value
                        echo "<td class='value'>₱" . number_format($prop['calculated_unit_value'], 2) . "</td>";
                        
                        // Final unit value
                        echo "<td class='value'><strong>₱" . number_format($prop['final_unit_value'], 2) . "</strong></td>";
                        
                        // Source
                        echo "<td><strong>" . htmlspecialchars($prop['unit_value_source']) . "</strong></td>";
                        
                        echo "</tr>";
                    }
                    
                    echo "</tbody></table>";
                    
                    echo "<p style='margin-top: 20px; color: #666;'>";
                    echo "Showing " . count($properties) . " properties";
                    echo "</p>";
                } else {
                    echo "<p style='color: #999; font-size: 18px; text-align: center; margin-top: 50px;'>";
                    echo "No properties found" . (!empty($searchTerm) ? " matching '$searchTerm'" : "") . ".";
                    echo "</p>";
                }
                
            } catch (Exception $e) {
                echo "<div style='color: red; padding: 20px; background-color: #ffebee; border-radius: 4px;'>";
                echo "<strong>Error:</strong> " . htmlspecialchars($e->getMessage());
                echo "</div>";
            }
            ?>
        </div>
    </div>

    <script>
        function searchProperty() {
            const searchTerm = document.getElementById('searchInput').value.trim();
            if (searchTerm) {
                window.location.href = '?search=' + encodeURIComponent(searchTerm);
            } else {
                alert('Please enter a TDN or PIN to search.');
            }
        }
        
        function showAll() {
            window.location.href = 'check_unit_values.php';
        }
        
        // Allow Enter key to search
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                searchProperty();
            }
        });
    </script>
</body>
</html>

