<?php
require 'includes/simple_session.php';
require 'db_connect.php';

// Check if user is authenticated - allow admin and superadmin
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'admin'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

header('Content-Type: application/json');

try {
    // Check if assessment levels and classifications are in sync
    $sync_status = [];
    
    // Get all property types from assessment levels
    $assessment_stmt = $pdo->prepare("SELECT DISTINCT property_type, kind FROM assessment_levels ORDER BY kind, property_type");
    $assessment_stmt->execute();
    $assessment_types = $assessment_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get all classifications
    $classification_stmt = $pdo->prepare("SELECT class_name, class_type FROM classification ORDER BY class_type, class_name");
    $classification_stmt->execute();
    $classifications = $classification_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Check if class_type column exists
    $column_check = $pdo->query("SHOW COLUMNS FROM classification LIKE 'class_type'");
    $has_class_type = $column_check->rowCount() > 0;
    
    // Build sync status
    $sync_status['assessment_count'] = count($assessment_types);
    $sync_status['classification_count'] = count($classifications);
    $sync_status['last_updated'] = date('Y-m-d H:i:s');
    
    // Check for orphaned classifications (classifications not in assessment levels)
    $orphaned = [];
    foreach ($classifications as $classification) {
        $found = false;
        foreach ($assessment_types as $assessment) {
            if (strtolower($classification['class_name']) === strtolower($assessment['property_type'])) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $orphaned[] = $classification['class_name'];
        }
    }
    
    $sync_status['orphaned_classifications'] = $orphaned;
    $sync_status['orphaned_count'] = count($orphaned);
    
    // Check for missing classifications (assessment types not in classifications)
    $missing = [];
    foreach ($assessment_types as $assessment) {
        $found = false;
        foreach ($classifications as $classification) {
            if (strtolower($assessment['property_type']) === strtolower($classification['class_name'])) {
                $found = true;
                break;
            }
        }
        if (!$found) {
            $missing[] = $assessment['property_type'];
        }
    }
    
    $sync_status['missing_classifications'] = $missing;
    $sync_status['missing_count'] = count($missing);
    
    // Overall sync status
    $sync_status['is_synced'] = (count($orphaned) === 0 && count($missing) === 0);
    $sync_status['sync_percentage'] = $sync_status['assessment_count'] > 0 ? 
        round((($sync_status['assessment_count'] - $sync_status['missing_count']) / $sync_status['assessment_count']) * 100, 2) : 100;
    
    echo json_encode($sync_status);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Server error: ' . $e->getMessage()]);
}
?>
