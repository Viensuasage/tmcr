<?php
session_start();
require 'db_connect.php';

// Check if user is authorized
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'computer_operator'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => 'Unauthorized access']);
    exit;
}

// Get property ID from request (check both uppercase and lowercase)
$property_id = isset($_GET['Property_ID']) ? (int)$_GET['Property_ID'] : 
              (isset($_GET['property_id']) ? (int)$_GET['property_id'] : 0);

// Log the incoming request for debugging
error_log("check_assessment_eligibility.php - Received Property_ID: $property_id, GET params: " . json_encode($_GET));

if ($property_id <= 0) {
    error_log("check_assessment_eligibility.php - Invalid property ID: $property_id");
    echo json_encode(['success' => false, 'error' => 'Invalid property ID: ' . $property_id]);
    exit;
}

try {
    // Check if property already has assessment records
    $checkAssessment = $pdo->prepare("
        SELECT COUNT(*) as assessment_count 
        FROM assessment 
        WHERE Property_ID = ?
    ");
    $checkAssessment->execute([$property_id]);
    $assessmentResult = $checkAssessment->fetch(PDO::FETCH_ASSOC);
    $assessmentCount = (int)$assessmentResult['assessment_count'];
    
    // Log the query result
    error_log("check_assessment_eligibility.php - Property ID: $property_id, Assessment Count: $assessmentCount");
    
    $canAddAssessment = true;
    $message = '';
    
    // If property has existing assessments, check for relevant pending revisions
    if ($assessmentCount > 0) {
        // Check if there are pending revisions that would alter this specific property
        $checkRevision = $pdo->prepare("
            SELECT COUNT(*) as revision_count 
            FROM pending_revisions pr
            JOIN property p ON pr.owner_id = p.Owner_ID
            WHERE p.Property_ID = ? 
            AND pr.status = 'pending'
            AND (
                pr.new_classification IS NOT NULL 
                OR pr.new_property_kind IS NOT NULL 
                OR pr.new_unit_value IS NOT NULL
                OR pr.new_owner_name IS NOT NULL
                OR pr.new_owner_address IS NOT NULL
                OR pr.new_owner_contact IS NOT NULL
            )
        ");
        $checkRevision->execute([$property_id]);
        $revisionResult = $checkRevision->fetch(PDO::FETCH_ASSOC);
        $revisionCount = (int)$revisionResult['revision_count'];
        
        error_log("check_assessment_eligibility.php - Revision Count: $revisionCount");
        
        // If no relevant pending revisions exist, prevent new assessment
        if ($revisionCount == 0) {
            $canAddAssessment = false;
            $message = "This property already has {$assessmentCount} assessment record(s) and no pending revisions. You can only add new assessments when there are pending revisions that would alter the property.";
        } else {
            $message = "This property has {$assessmentCount} assessment record(s) but has {$revisionCount} pending revision(s) that would alter the property, so new assessments are allowed.";
        }
    }
    
    error_log("check_assessment_eligibility.php - Can Add Assessment: " . ($canAddAssessment ? 'YES' : 'NO'));
    
    echo json_encode([
        'success' => true,
        'can_add_assessment' => $canAddAssessment,
        'assessment_count' => $assessmentCount,
        'property_id' => $property_id,
        'message' => $message
    ]);
    
} catch (PDOException $e) {
    error_log("check_assessment_eligibility.php - Database error: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Database error: ' . $e->getMessage()
    ]);
}
?>
