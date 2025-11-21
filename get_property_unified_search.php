<?php
session_start();
require 'db_connect.php';

header('Content-Type: application/json');

try {
    if (!isset($_GET['search']) || empty($_GET['search'])) {
        throw new Exception('Search parameter is required');
    }
    
    $searchTerm = trim($_GET['search']);
    $isDropdown = isset($_GET['dropdown']) && $_GET['dropdown'] == 'true';
    
    // If it's a dropdown search (for suggestions), return limited results
    if ($isDropdown) {
        // Search for properties matching the search term (TDN or PIN) - ONLY from property table
        $stmt = $pdo->prepare("
            SELECT 
                p.property_id,
                p.property_Identification_No as pin,
                p.tdn,
                CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                o.owner_id,
                p.classification,
                p.kind_of_property,
                p.area,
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
                ) as unit_value,
                COALESCE(a.actual_use, pr.actual_use) as actual_use,
                'property' as source
            FROM property p
            JOIN owner o ON p.owner_id = o.owner_id
            LEFT JOIN (
                SELECT Property_ID, unit_value, actual_use,
                       ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
                FROM assessment
            ) a ON p.property_id = a.Property_ID AND a.rn = 1
            LEFT JOIN (
                SELECT tdn, pin, unit_value, total_land_value, actual_use,
                       ROW_NUMBER() OVER (PARTITION BY tdn, pin ORDER BY processed_at DESC, id DESC) as rn
                FROM pending_registrations
                WHERE status = 'approved'
            ) pr ON (
                (p.tdn IS NOT NULL AND BINARY p.tdn = BINARY pr.tdn) OR 
                (p.property_Identification_No IS NOT NULL AND BINARY p.property_Identification_No = BINARY pr.pin)
            ) AND pr.rn = 1
            WHERE p.tdn LIKE ? OR p.property_Identification_No LIKE ?
            ORDER BY p.property_id DESC
            LIMIT 10
        ");
        
        $searchPattern = "%$searchTerm%";
        $stmt->execute([$searchPattern, $searchPattern]);
        $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Only return properties from the main property table (no pending registrations)
        echo json_encode([
            'success' => true,
            'results' => $properties,
            'count' => count($properties)
        ]);
        
    } else {
        // Full search - return complete property data
        $stmt = $pdo->prepare("
            SELECT 
                p.property_id,
                p.property_Identification_No,
                p.area,
                p.classification,
                p.kind_of_property,
                p.barangay,
                p.tdn,
                p.lot_no,
                p.title_no,
                o.owner_id,
                o.Fname,
                o.Mname,
                o.Lname,
                o.Address,
                o.TDN as owner_tdn,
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
                ) as unit_value,
                COALESCE(a.actual_use, pr.actual_use) as actual_use
            FROM property p
            JOIN owner o ON p.owner_id = o.owner_id
            LEFT JOIN (
                SELECT Property_ID, unit_value, actual_use,
                       ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
                FROM assessment
            ) a ON p.property_id = a.Property_ID AND a.rn = 1
            LEFT JOIN (
                SELECT tdn, pin, unit_value, total_land_value, actual_use,
                       ROW_NUMBER() OVER (PARTITION BY tdn, pin ORDER BY processed_at DESC, id DESC) as rn
                FROM pending_registrations
                WHERE status = 'approved'
            ) pr ON (
                (p.tdn IS NOT NULL AND BINARY p.tdn = BINARY pr.tdn) OR 
                (p.property_Identification_No IS NOT NULL AND BINARY p.property_Identification_No = BINARY pr.pin)
            ) AND pr.rn = 1
            WHERE p.tdn = ? OR p.property_Identification_No = ? OR o.TDN = ?
            ORDER BY p.property_id DESC
            LIMIT 1
        ");
        
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $property = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // No pending registrations search - only properties from main property table
        
        if (!$property) {
            throw new Exception('No property found with TDN or PIN: ' . $searchTerm);
        }
        
        // Add additional property details
        $property['owner_name'] = trim($property['Lname'] . ', ' . $property['Fname'] . ' ' . ($property['Mname'] ?? ''));
        $property['full_address'] = trim($property['Address'] . ', ' . $property['barangay']);
        
        echo json_encode([
            'success' => true,
            'property' => $property,
            'message' => 'Property found successfully'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'property' => null
    ]);
}
?>
