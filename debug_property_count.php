<?php
/**
 * Debug script to check actual property count
 */

session_start();
require_once 'db_connect.php';

// Redirect if not logged in as owner
if (!isset($_SESSION['owner_id'])) {
    header("Location: owner_login.php");
    exit;
}

$owner_id = $_SESSION['owner_id'];

echo "<h1>Property Count Debug</h1>";

// Get the exact same function from owner_properties.php
function getOwnerApprovedProperties($pdo, $owner_id, $owner_first_name, $owner_last_name) {
    try {
        error_log("=== FETCHING OWNER PROPERTIES FOR DEBUG ===");
        error_log("Property Owner ID: " . $owner_id);
        
        // STEP 1: Find all Owner_IDs (in owner table) that were created from this account's registrations
        $owner_ids_query = $pdo->prepare("
            SELECT DISTINCT o.owner_id
            FROM owner o
            WHERE EXISTS (
                SELECT 1 FROM pending_registrations pr
                WHERE pr.status = 'approved'
                AND pr.submitted_by_owner_id = ?
                AND (
                    (pr.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY pr.tdn = BINARY o.TDN)
                    OR (BINARY o.Fname = BINARY pr.fname AND BINARY o.Lname = BINARY pr.lname)
                )
            )
            OR EXISTS (
                SELECT 1 FROM pending_revisions prv
                WHERE prv.status = 'approved'
                AND prv.property_owner_id = ?
                AND (
                    (prv.tdn IS NOT NULL AND o.TDN IS NOT NULL AND BINARY prv.tdn = BINARY o.TDN)
                    OR (prv.new_owner_name IS NOT NULL AND BINARY o.Lname LIKE BINARY CONCAT('%', TRIM(SUBSTRING_INDEX(prv.new_owner_name, ',', 1)), '%'))
                )
            )
        ");
        $owner_ids_query->execute([$owner_id, $owner_id]);
        $owner_ids = $owner_ids_query->fetchAll(PDO::FETCH_COLUMN);
        
        echo "<h2>1. Owner IDs Found</h2>";
        echo "Count: " . count($owner_ids) . "<br>";
        echo "IDs: " . implode(', ', $owner_ids) . "<br><br>";
        
        if (empty($owner_ids)) {
            echo "<p style='color: red;'>No owner records found for this owner account</p>";
            return [];
        }
        
        // STEP 2: Get ALL properties for these owner IDs from property table
        $placeholders = str_repeat('?,', count($owner_ids) - 1) . '?';
        
        $sql = "
            SELECT DISTINCT
                p.Property_ID as id,
                p.TDN as tdn,
                COALESCE(p.Property_Identification_No, p.PIN) as Property_Identification_No,
                p.Kind_of_Property,
                p.Classification,
                COALESCE(
                    a.unit_value,
                    pr.unit_value,
                    CASE 
                        WHEN p.Area > 0 THEN p.Area * 1000
                        ELSE 0
                    END
                ) as unit_value,
                p.Actual_Use as actual_use,
                p.Lot_No as lot_no,
                CONCAT(o.Fname, ' ', COALESCE(o.Mname, ''), ' ', o.Lname) as owner_name_display,
                o.Fname as fname,
                o.Mname as mname,
                o.Lname as lname,
                o.Address as owner_address,
                p.Barangay as barangay,
                COALESCE(p.Area, 0) as Area,
                'approved' as status,
                NOW() as created_at,
                NOW() as approved_at,
                ? as submitted_by_owner_id,
                'property_table' as source
            FROM property p
            LEFT JOIN owner o ON p.Owner_ID = o.owner_id
            LEFT JOIN (
                SELECT Property_ID, unit_value, area,
                       ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC, Assessment_ID DESC) as rn
                FROM assessment
            ) a ON p.Property_ID = a.Property_ID AND a.rn = 1
            LEFT JOIN pending_registrations pr ON (
                (p.TDN IS NOT NULL AND p.TDN != '' AND BINARY p.TDN = BINARY pr.tdn)
                OR (COALESCE(p.Property_Identification_No, p.PIN) IS NOT NULL 
                    AND COALESCE(p.Property_Identification_No, p.PIN) != '' 
                    AND BINARY COALESCE(p.Property_Identification_No, p.PIN) = BINARY pr.pin)
            ) AND pr.status = 'approved'
            WHERE p.Owner_ID IN ($placeholders)
            ORDER BY p.Property_ID DESC
        ";
        
        $params = array_merge([$owner_id], $owner_ids);
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<h2>2. Properties Found</h2>";
        echo "Count: " . count($properties) . "<br><br>";
        
        echo "<h3>Property Details:</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>PIN</th><th>Type</th><th>Class</th><th>Area</th><th>Unit Value</th><th>Owner</th></tr>";
        
        foreach ($properties as $prop) {
            echo "<tr>";
            echo "<td>" . $prop['id'] . "</td>";
            echo "<td>" . ($prop['Property_Identification_No'] ?? 'N/A') . "</td>";
            echo "<td>" . ($prop['Kind_of_Property'] ?? 'N/A') . "</td>";
            echo "<td>" . ($prop['Classification'] ?? 'N/A') . "</td>";
            echo "<td>" . ($prop['Area'] ?? '0') . "</td>";
            echo "<td>₱" . number_format($prop['unit_value'] ?? 0, 2) . "</td>";
            echo "<td>" . ($prop['owner_name_display'] ?? 'N/A') . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Add formatted owner_name to each property
        $properties = array_map(function($property) {
            if (isset($property['owner_name_display'])) {
                $property['owner_name'] = $property['owner_name_display'];
            } else {
                $property['owner_name'] = trim($property['fname'] . ' ' . ($property['mname'] ?? '') . ' ' . $property['lname']);
            }
            
            // Ensure Area and unit_value are numeric
            $property['Area'] = floatval($property['Area'] ?? 0);
            $property['unit_value'] = floatval($property['unit_value'] ?? 0);
            
            return $property;
        }, $properties);
        
        return $properties;
    } catch (PDOException $e) {
        echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
        return [];
    }
}

// Get owner information
$stmt = $pdo->prepare("SELECT * FROM property_owners WHERE id = ?");
$stmt->execute([$owner_id]);
$owner = $stmt->fetch();

if (!$owner) {
    $owner = [
        'first_name' => $_SESSION['owner_name'] ?? 'Unknown',
        'last_name' => 'User',
        'id' => $owner_id
    ];
}

echo "<h2>3. Getting Properties</h2>";
$properties = getOwnerApprovedProperties($pdo, $owner_id, $owner['first_name'] ?? 'Unknown', $owner['last_name'] ?? 'User');

echo "<h2>4. Final Result</h2>";
echo "Total Properties Found: <strong>" . count($properties) . "</strong><br>";
echo "This should match the count shown in the forecasting page.<br><br>";

echo "<h2>5. Links</h2>";
echo "<a href='owner_unit_value_forecasting.php'>Go to Forecasting Page</a><br>";
echo "<a href='owner_properties.php'>Go to My Properties Page</a><br>";
echo "<a href='owner_dashboard.php'>Go to Dashboard</a><br>";

?>
