<?php
/**
 * Real-time Updates API
 * Provides endpoints for real-time updates when revisions are approved
 */

session_start();
require 'db_connect.php';
require 'includes/realtime_integration.php';

// Set JSON header
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Handle CORS for AJAX requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Only allow GET requests for now
if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    $action = $_GET['action'] ?? '';
    $owner_id = $_GET['owner_id'] ?? null;
    $property_id = $_GET['property_id'] ?? null;
    $revision_id = $_GET['revision_id'] ?? null;
    
    switch ($action) {
        case 'check_revision_updates':
            // Check for recent real-time updates
            $updates = getRecentRealtimeUpdates(20);
            
            echo json_encode([
                'success' => true,
                'updates' => $updates,
                'count' => count($updates),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        case 'get_owner_properties':
            if (!$owner_id) {
                throw new Exception('Owner ID is required');
            }
            
            // Get updated properties for owner
            $stmt = $pdo->prepare("
                SELECT DISTINCT
                    pr.id,
                    pr.tdn,
                    pr.pin as Property_Identification_No,
                    pr.kind_of_property as Kind_of_Property,
                    pr.classification as Classification,
                    pr.unit_value,
                    pr.actual_use,
                    pr.lot_no,
                    pr.fname,
                    pr.mname,
                    pr.lname,
                    pr.address as owner_address,
                    pr.barangay,
                    pr.area as Area,
                    pr.status,
                    pr.submitted_at as created_at,
                    pr.processed_at as approved_at,
                    pr.submitted_by_owner_id
                FROM pending_registrations pr
                WHERE pr.status = 'approved'
                AND pr.submitted_by_owner_id = ?
                ORDER BY pr.processed_at DESC, pr.submitted_at DESC
            ");
            $stmt->execute([$owner_id]);
            $properties = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Add formatted owner_name to each property
            $properties = array_map(function($property) {
                $property['owner_name'] = trim($property['fname'] . ' ' . $property['mname'] . ' ' . $property['lname']);
                return $property;
            }, $properties);
            
            echo json_encode([
                'success' => true,
                'properties' => $properties,
                'count' => count($properties),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        case 'get_property_details':
            if (!$property_id) {
                throw new Exception('Property ID is required');
            }
            
            // Get updated property details
            $stmt = $pdo->prepare("
                SELECT p.*, o.Fname, o.Mname, o.Lname, o.Address, o.TIN, o.Telephone_No, o.Contact, o.PIN as Owner_PIN, o.Lot_No, o.Title_No,
                       COALESCE(pr.kind_of_property, a.kind, 'N/A') as kind,
                       COALESCE(pr.classification, a.class, 'N/A') as class,
                       COALESCE(pr.unit_value, a.unit_value, 0) as unit_value,
                       COALESCE(a.Market_Value, 0) as Market_Value,
                       COALESCE(a.assessment_value, 0) as assessment_value,
                       COALESCE(a.assessment_level, 0) as assessment_level,
                       COALESCE(pr.actual_use, a.actual_use, 'N/A') as actual_use
                FROM property p 
                JOIN owner o ON p.Owner_ID = o.Owner_ID
                LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                LEFT JOIN pending_registrations pr ON (
                    (p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
                    (p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.fname USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.lname USING utf8mb4) COLLATE utf8mb4_general_ci
                ) AND pr.status COLLATE utf8mb4_general_ci = 'approved'
                WHERE p.Property_ID = ?
            ");
            $stmt->execute([$property_id]);
            $property = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($property) {
                $property['owner_name'] = trim($property['Fname'] . ' ' . $property['Mname'] . ' ' . $property['Lname']);
            }
            
            echo json_encode([
                'success' => true,
                'property' => $property,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        case 'get_owner_summary':
            if (!$owner_id) {
                throw new Exception('Owner ID is required');
            }
            
            // Get updated owner summary with property count
            $stmt = $pdo->prepare("
                SELECT 
                    o.owner_id,
                    o.Fname,
                    o.Mname,
                    o.Lname,
                    o.Address,
                    o.TDN,
                    o.PIN,
                    o.Contact,
                    COUNT(DISTINCT pr.id) as property_count,
                    GROUP_CONCAT(DISTINCT pr.email SEPARATOR '; ') as pending_email
                FROM owner o
                LEFT JOIN pending_registrations pr ON (
                    (o.TDN IS NOT NULL AND o.TDN != '' AND CONVERT(o.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) OR
                    (o.TDN IS NULL OR o.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.fname USING utf8mb4) COLLATE utf8mb4_general_ci AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.lname USING utf8mb4) COLLATE utf8mb4_general_ci
                ) AND pr.status COLLATE utf8mb4_general_ci = 'approved'
                WHERE o.owner_id = ?
                GROUP BY o.owner_id, o.Fname, o.Mname, o.Lname, o.Address, o.TDN, o.PIN, o.Contact
            ");
            $stmt->execute([$owner_id]);
            $owner = $stmt->fetch(PDO::FETCH_ASSOC);
            
            echo json_encode([
                'success' => true,
                'owner' => $owner,
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        case 'get_system_updates':
            // Get all recent system updates
            $updates = [];
            
            // Recent revision approvals
            $stmt = $pdo->prepare("
                SELECT 'revision_approved' as type, pr.id, pr.owner_id, pr.processed_at as timestamp,
                       CONCAT('Revision approved for owner ID: ', pr.owner_id) as message
                FROM pending_revisions pr
                WHERE pr.status = 'approved' 
                AND pr.processed_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                ORDER BY pr.processed_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $revision_updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $updates = array_merge($updates, $revision_updates);
            
            // Recent property registrations
            $stmt = $pdo->prepare("
                SELECT 'property_registered' as type, pr.id, pr.submitted_by_owner_id as owner_id, pr.processed_at as timestamp,
                       CONCAT('New property registered: ', pr.pin) as message
                FROM pending_registrations pr
                WHERE pr.status = 'approved' 
                AND pr.processed_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                ORDER BY pr.processed_at DESC
                LIMIT 10
            ");
            $stmt->execute();
            $property_updates = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $updates = array_merge($updates, $property_updates);
            
            // Sort by timestamp
            usort($updates, function($a, $b) {
                return strtotime($b['timestamp']) - strtotime($a['timestamp']);
            });
            
            echo json_encode([
                'success' => true,
                'updates' => array_slice($updates, 0, 20), // Limit to 20 most recent
                'count' => count($updates),
                'timestamp' => date('Y-m-d H:i:s')
            ]);
            break;
            
        default:
            throw new Exception('Invalid action specified');
    }
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
