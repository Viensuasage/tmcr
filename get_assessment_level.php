<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$kind = $_POST['kind'] ?? '';
$propertyClass = $_POST['property_class'] ?? '';
$unitValue = floatval($_POST['unit_value'] ?? 0);

if (empty($kind) || empty($propertyClass) || $unitValue <= 0) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

try {
    $currentYear = date('Y');
    $kindLower = strtolower($kind);
    
    // Different logic based on Kind:
    // - LAND: Use classification only (no unit value range)
    // - BUILDING: Use classification AND unit value range
    // - MACHINERY: Use classification only (typically 80%)
    
    if ($kindLower === 'land' || $kindLower === 'machinery') {
        // For LAND and MACHINERY: Get assessment level based on classification only
        $stmt = $pdo->prepare("
            SELECT assessment_level, min_value, max_value, property_type
            FROM assessment_levels 
            WHERE LOWER(kind) = LOWER(?) 
            AND LOWER(property_type) = LOWER(?) 
            ORDER BY effectivity_year DESC, assessment_level DESC 
            LIMIT 1
        ");
        
        $stmt->execute([$kind, $propertyClass]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'assessment_level' => floatval($result['assessment_level']),
                'min_value' => floatval($result['min_value'] ?? 0),
                'max_value' => floatval($result['max_value'] ?? 0),
                'property_type' => $result['property_type'],
                'kind' => $kind,
                'unit_value' => $unitValue,
                'message' => ucfirst($kindLower) . ' assessment level based on classification only'
            ]);
            exit;
        }
    } else {
        // For BUILDING: Get assessment level based on classification AND unit value range
        $stmt = $pdo->prepare("
            SELECT assessment_level, min_value, max_value, property_type
            FROM assessment_levels 
            WHERE LOWER(kind) = LOWER(?) 
            AND LOWER(property_type) = LOWER(?) 
            AND ? BETWEEN min_value AND max_value 
            AND status = 'active'
            ORDER BY effectivity_year DESC, assessment_level DESC 
            LIMIT 1
        ");
        
        $stmt->execute([$kind, $propertyClass, $unitValue]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'assessment_level' => floatval($result['assessment_level']),
                'min_value' => floatval($result['min_value']),
                'max_value' => floatval($result['max_value']),
                'property_type' => $result['property_type'],
                'kind' => $kind,
                'unit_value' => $unitValue,
                'message' => 'Building assessment level based on unit value range and classification'
            ]);
            exit;
        }
        
        // If unit value exceeds all ranges for building, use highest
        $stmt = $pdo->prepare("
            SELECT assessment_level, min_value, max_value, property_type
            FROM assessment_levels 
            WHERE LOWER(kind) = LOWER(?) 
            AND LOWER(property_type) = LOWER(?) 
            AND status = 'active'
            ORDER BY max_value DESC 
            LIMIT 1
        ");
        
        $stmt->execute([$kind, $propertyClass]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result && $unitValue > $result['max_value']) {
            echo json_encode([
                'success' => true,
                'assessment_level' => floatval($result['assessment_level']),
                'min_value' => floatval($result['min_value']),
                'max_value' => floatval($result['max_value']),
                'property_type' => $result['property_type'],
                'kind' => $kind,
                'unit_value' => $unitValue,
                'message' => 'Unit value exceeds maximum range. Using highest assessment level.',
                'exceeds_max' => true
            ]);
            exit;
        }
    }
    
    // Try with property type mapping as fallback
    $propertyTypeMap = [
        'residential' => ['residential', 'residential properties'],
        'agricultural' => ['agricultural', 'agricultural properties', 'agriculture'],
        'commercial' => ['commercial/industrial', 'commercial', 'commercial properties'],
        'industrial' => ['commercial/industrial', 'industrial', 'industrial properties'],
        'commercial/industrial' => ['commercial/industrial', 'commercial', 'industrial'],
        // Map “Special” classifications to the closest available brackets
        'special' => ['special', 'commercial/industrial', 'commercial', 'industrial']
    ];
    
    $propertyClassLower = strtolower($propertyClass);
    
    // Handle specific case: "agricultural" -> "agriculture" (database has "Agriculture")
    if ($propertyClassLower === 'agricultural') {
        // Try direct lookup with "agriculture"
        $stmt = $pdo->prepare("
            SELECT assessment_level, min_value, max_value, property_type
            FROM assessment_levels 
            WHERE LOWER(kind) = LOWER(?) 
            AND LOWER(property_type) = 'agriculture'
            ORDER BY effectivity_year DESC, assessment_level DESC 
            LIMIT 1
        ");
        $stmt->execute([$kind]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($result) {
            echo json_encode([
                'success' => true,
                'assessment_level' => floatval($result['assessment_level']),
                'min_value' => floatval($result['min_value'] ?? 0),
                'max_value' => floatval($result['max_value'] ?? 0),
                'property_type' => $result['property_type'],
                'kind' => $kind,
                'unit_value' => $unitValue,
                'message' => 'Assessment level found with agricultural->agriculture mapping'
            ]);
            exit;
        }
    }
    
    if (isset($propertyTypeMap[$propertyClassLower])) {
        foreach ($propertyTypeMap[$propertyClassLower] as $type) {
            if ($kindLower === 'land' || $kindLower === 'machinery') {
                // For LAND and MACHINERY: classification only
                $stmt = $pdo->prepare("
                    SELECT assessment_level, min_value, max_value, property_type
                    FROM assessment_levels 
                    WHERE LOWER(kind) = LOWER(?) 
                    AND LOWER(property_type) = LOWER(?) 
                    ORDER BY assessment_level DESC 
                    LIMIT 1
                ");
                $stmt->execute([$kind, $type]);
            } else {
                // For BUILDING: classification + unit value
                $stmt = $pdo->prepare("
                    SELECT assessment_level, min_value, max_value, property_type
                    FROM assessment_levels 
                    WHERE LOWER(kind) = LOWER(?) 
                    AND LOWER(property_type) = LOWER(?) 
                    AND ? BETWEEN min_value AND max_value 
                    AND status = 'active'
                    ORDER BY assessment_level DESC 
                    LIMIT 1
                ");
                $stmt->execute([$kind, $type, $unitValue]);
            }
            
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($result) {
                echo json_encode([
                    'success' => true,
                    'assessment_level' => floatval($result['assessment_level']),
                    'min_value' => floatval($result['min_value'] ?? 0),
                    'max_value' => floatval($result['max_value'] ?? 0),
                    'property_type' => $result['property_type'],
                    'kind' => $kind,
                    'unit_value' => $unitValue,
                    'message' => 'Assessment level found with property type mapping'
                ]);
                exit;
            }
        }
    }
    
    // Get available property types for this kind to help user
    try {
        $available_stmt = $pdo->prepare("SELECT DISTINCT property_type FROM assessment_levels WHERE LOWER(kind) = LOWER(?) ORDER BY property_type");
        $available_stmt->execute([$kind]);
        $available_types = $available_stmt->fetchAll(PDO::FETCH_COLUMN);
        
        // Also get all assessment levels for this kind to show what's available
        $all_levels_stmt = $pdo->prepare("SELECT property_type, min_value, max_value, assessment_level FROM assessment_levels WHERE LOWER(kind) = LOWER(?) ORDER BY property_type, min_value");
        $all_levels_stmt->execute([$kind]);
        $all_levels = $all_levels_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => false,
            'message' => 'No assessment level found for this unit value and property class',
            'debug' => [
                'kind' => $kind,
                'property_class' => $propertyClass,
                'unit_value' => $unitValue,
                'current_year' => $currentYear
            ],
            'available_property_types' => $available_types,
            'all_levels_for_kind' => $all_levels,
            'suggestion' => 'Please select one of the available property types: ' . implode(', ', $available_types)
        ]);
    } catch (PDOException $e) {
        echo json_encode([
            'success' => false,
            'message' => 'No assessment level found for this unit value and property class',
            'debug' => [
                'kind' => $kind,
                'property_class' => $propertyClass,
                'unit_value' => $unitValue,
                'current_year' => $currentYear
            ]
        ]);
    }
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
