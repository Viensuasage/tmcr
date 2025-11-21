<?php
session_start();
require 'db_connect.php';
require 'includes/revision_functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied. Please log in.');
}

$revisionId = $_GET['revision_id'] ?? '';

if (empty($revisionId)) {
    header('HTTP/1.1 400 Bad Request');
    exit('Invalid revision ID provided.');
}

try {
    $revisionManager = new RevisionManager($pdo);
    
    // Get the revision data
    $revision = $revisionManager->getRevisionData($revisionId);
    
    if (!$revision) {
        header('HTTP/1.1 404 Not Found');
        exit('Revision not found.');
    }
    
    $tableName = $revision['table_name'];
    $recordId = $revision['record_id'];
    $oldData = json_decode($revision['old_data'], true) ?? [];
    $newData = json_decode($revision['new_data'], true) ?? [];
    
    // Get current record data
    $currentData = [];
    
    if ($tableName === 'property') {
        $stmt = $pdo->prepare("
            SELECT p.*, o.*, CONCAT(o.Fname, ' ', o.Mname, ' ', o.Lname) as full_name
            FROM property p 
            LEFT JOIN owner o ON p.Owner_ID = o.owner_id 
            WHERE p.Property_ID = ?
        ");
        $stmt->execute([$recordId]);
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);
    } elseif ($tableName === 'owner') {
        $stmt = $pdo->prepare("
            SELECT *, CONCAT(Fname, ' ', Mname, ' ', Lname) as full_name
            FROM owner 
            WHERE owner_id = ?
        ");
        $stmt->execute([$recordId]);
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Set headers for CSV download
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="record_details_revision_' . $revisionId . '_' . date('Y-m-d_H-i-s') . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Write revision information
    fputcsv($output, ['REVISION INFORMATION']);
    fputcsv($output, ['Field', 'Value']);
    fputcsv($output, ['Revision ID', $revision['id']]);
    fputcsv($output, ['Table Name', $revision['table_name']]);
    fputcsv($output, ['Record ID', $revision['record_id']]);
    fputcsv($output, ['Action Type', $revision['action_type']]);
    fputcsv($output, ['Changed By', $revision['changed_by_name']]);
    fputcsv($output, ['Changed At', $revision['changed_at']]);
    fputcsv($output, ['Summary', $revision['change_summary']]);
    fputcsv($output, ['Reason', $revision['reason'] ?? 'N/A']);
    fputcsv($output, ['Is Current', $revision['is_current'] ? 'Yes' : 'No']);
    fputcsv($output, []); // Empty row
    
    // Write past data
    fputcsv($output, ['PAST RECORD DATA']);
    fputcsv($output, ['Field', 'Value']);
    
    if ($tableName === 'property' && !empty($oldData)) {
        foreach ($oldData as $key => $value) {
            if (!empty($value) && $key !== 'Owner_ID') {
                fputcsv($output, [ucwords(str_replace('_', ' ', $key)), $value]);
            }
        }
    } elseif ($tableName === 'owner' && !empty($oldData)) {
        foreach ($oldData as $key => $value) {
            if (!empty($value)) {
                fputcsv($output, [ucwords(str_replace('_', ' ', $key)), $value]);
            }
        }
    } else {
        fputcsv($output, ['No past data available', 'N/A']);
    }
    
    fputcsv($output, []); // Empty row
    
    // Write current data
    fputcsv($output, ['CURRENT RECORD DATA']);
    fputcsv($output, ['Field', 'Value']);
    
    if ($tableName === 'property' && !empty($currentData)) {
        fputcsv($output, ['Property ID', $currentData['Property_ID'] ?? 'N/A']);
        fputcsv($output, ['TDN', $currentData['TDN'] ?? 'N/A']);
        fputcsv($output, ['Classification', $currentData['Classification'] ?? 'N/A']);
        fputcsv($output, ['Kind of Property', $currentData['Kind_of_Property'] ?? 'N/A']);
        fputcsv($output, ['Property Identification No', $currentData['Property_Identification_No'] ?? 'N/A']);
        
        if (!empty($currentData['full_name'])) {
            fputcsv($output, []); // Empty row
            fputcsv($output, ['OWNER INFORMATION']);
            fputcsv($output, ['Field', 'Value']);
            fputcsv($output, ['Owner ID', $currentData['owner_id'] ?? 'N/A']);
            fputcsv($output, ['Full Name', $currentData['full_name']]);
            fputcsv($output, ['TDN', $currentData['TDN'] ?? 'N/A']);
            fputcsv($output, ['PIN', $currentData['PIN'] ?? 'N/A']);
            fputcsv($output, ['Address', $currentData['Address'] ?? 'N/A']);
            fputcsv($output, ['Email', $currentData['Email'] ?? 'N/A']);
            fputcsv($output, ['Phone', $currentData['Phone'] ?? 'N/A']);
        }
    } elseif ($tableName === 'owner' && !empty($currentData)) {
        fputcsv($output, ['Owner ID', $currentData['owner_id'] ?? 'N/A']);
        fputcsv($output, ['Full Name', $currentData['full_name'] ?? 'N/A']);
        fputcsv($output, ['First Name', $currentData['Fname'] ?? 'N/A']);
        fputcsv($output, ['Middle Name', $currentData['Mname'] ?? 'N/A']);
        fputcsv($output, ['Last Name', $currentData['Lname'] ?? 'N/A']);
        fputcsv($output, ['TDN', $currentData['TDN'] ?? 'N/A']);
        fputcsv($output, ['PIN', $currentData['PIN'] ?? 'N/A']);
        fputcsv($output, ['Address', $currentData['Address'] ?? 'N/A']);
        fputcsv($output, ['Email', $currentData['Email'] ?? 'N/A']);
        fputcsv($output, ['Phone', $currentData['Phone'] ?? 'N/A']);
    } else {
        fputcsv($output, ['No current data available', 'N/A']);
    }
    
    fclose($output);
    
} catch (Exception $e) {
    header('HTTP/1.1 500 Internal Server Error');
    echo 'Error exporting record details: ' . $e->getMessage();
}
?>
