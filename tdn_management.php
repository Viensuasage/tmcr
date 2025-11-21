<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has admin privileges
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'admin'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$success_message = '';
$error_message = '';

// TDN Generation functionality
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_tdn_sequence'])) {
    $year = trim($_POST['tdn_year']);
    $start_number = (int)$_POST['start_number'];
    $count = (int)$_POST['tdn_count'];
    $status = $_POST['tdn_status'];
    $notes = trim($_POST['tdn_notes']);
    
    // Validation
    if (empty($year) || $start_number < 1 || $count < 1) {
        $error_message = "Year, start number, and count are required.";
    } elseif ($year < 2020 || $year > 2030) {
        $error_message = "Year must be between 2020 and 2030.";
    } elseif ($count > 1000) {
        $error_message = "Cannot generate more than 1000 TDN numbers at once.";
    } else {
        // Get all owners with their PIN records to extract barangay codes
        $stmt = $pdo->query("SELECT DISTINCT Owner_ID, PIN FROM owner WHERE PIN IS NOT NULL AND PIN != ''");
        $owners = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($owners)) {
            $error_message = "No owner PIN records found in the database.";
        } else {
            // Check if TDN numbers already exist
            $existing_tdns = [];
            $tdn_combinations = [];
            
            // Generate TDN combinations for all owners
            foreach ($owners as $owner) {
                $owner_pin = $owner['PIN'];
                $owner_id = $owner['Owner_ID'];
                
                // Extract barangay code from PIN (assuming it's the first part before a separator)
                // You may need to adjust this logic based on your PIN format
                $barangay_code = substr($owner_pin, 0, 3); // Assuming first 3 digits are barangay code
                
                for ($i = 0; $i < $count; $i++) {
                    $sequential_code = str_pad($start_number + $i, 3, '0', STR_PAD_LEFT);
                    $tdn_number = $year . '-' . $barangay_code . '-' . $owner_pin . '-' . $sequential_code;
                    
                    $tdn_combinations[] = [
                        'tdn_number' => $tdn_number,
                        'owner_id' => $owner_id,
                        'owner_pin' => $owner_pin,
                        'barangay_code' => $barangay_code
                    ];
                    
                    // Check if TDN already exists
                    $check_stmt = $pdo->prepare("SELECT COUNT(*) FROM tdn_management WHERE tdn_number = ?");
                    $check_stmt->execute([$tdn_number]);
                    if ($check_stmt->fetchColumn() > 0) {
                        $existing_tdns[] = $tdn_number;
                    }
                }
            }
            
            if (!empty($existing_tdns)) {
                $error_message = "Some TDN numbers already exist: " . implode(', ', array_slice($existing_tdns, 0, 5)) . (count($existing_tdns) > 5 ? '...' : '');
            } else {
                // Generate TDN numbers
                try {
                    $pdo->beginTransaction();
                    
                    $generated_count = 0;
                    foreach ($tdn_combinations as $tdn_data) {
                        $stmt = $pdo->prepare("
                            INSERT INTO tdn_management (tdn_number, status, created_by, notes, assigned_to_owner_id) 
                            VALUES (?, ?, ?, ?, ?)
                        ");
                        $stmt->execute([$tdn_data['tdn_number'], $status, $user_id, $notes, $tdn_data['owner_id']]);
                        
                        // Log the creation
                        $tdn_id = $pdo->lastInsertId();
                        $history_stmt = $pdo->prepare("
                            INSERT INTO tdn_history (tdn_management_id, new_tdn_number, action, changed_by, change_reason) 
                            VALUES (?, ?, 'created', ?, ?)
                        ");
                        $history_stmt->execute([$tdn_id, $tdn_data['tdn_number'], $user_id, 'TDN generated via TDN management interface']);
                        
                        $generated_count++;
                    }
                    
                    $pdo->commit();
                    $success_message = "Successfully generated $generated_count TDN numbers for year $year based on owner PIN records!";
                    
                } catch (Exception $e) {
                    $pdo->rollBack();
                    $error_message = "Error generating TDN numbers: " . $e->getMessage();
                }
            }
        }
    }
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (isset($_POST['action'])) {
            switch ($_POST['action']) {
                case 'create_tdn':
                    $tdn_number = trim($_POST['tdn_number']);
                    
                    // Validate TDN format (YYYY-XXXX)
                    if (!preg_match('/^\d{4}-\d{4}$/', $tdn_number)) {
                        throw new Exception('TDN must be in format YYYY-XXXX');
                    }
                    
                    // Extract year from TDN number
                    $year = substr($tdn_number, 0, 4);
                    
                    // Check if year already exists in database
                    $year_check_stmt = $pdo->prepare("
                        SELECT COUNT(*) FROM tdn_management 
                        WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
                        UNION
                        SELECT COUNT(*) FROM pending_registrations 
                        WHERE tdn LIKE ? AND tdn IS NOT NULL AND tdn != ''
                    ");
                    $year_check_stmt->execute([$year . '%', $year . '%']);
                    $year_exists = $year_check_stmt->fetchColumn();
                    
                    if ($year_exists > 0) {
                        throw new Exception("Year $year already exists in the system. Cannot create duplicate year.");
                    }
                    
                    // Check if TDN already exists
                    $check_stmt = $pdo->prepare("SELECT id FROM tdn_management WHERE tdn_number = ?");
                    $check_stmt->execute([$tdn_number]);
                    if ($check_stmt->fetch()) {
                        throw new Exception('TDN number already exists');
                    }
                    
                    // Insert new TDN
                    $insert_stmt = $pdo->prepare("
                        INSERT INTO tdn_management (tdn_number, status, created_by, notes) 
                        VALUES (?, 'active', ?, 'Auto-generated TDN')
                    ");
                    $insert_stmt->execute([$tdn_number, $user_id]);
                    
                    // Log the action
                    $tdn_id = $pdo->lastInsertId();
                    $history_stmt = $pdo->prepare("
                        INSERT INTO tdn_history (tdn_management_id, new_tdn_number, action, changed_by, change_reason) 
                        VALUES (?, ?, 'created', ?, ?)
                    ");
                    $history_stmt->execute([$tdn_id, $tdn_number, $user_id, 'TDN created via admin interface']);
                    
                    $success_message = "TDN created successfully!";
                    break;
                    
                case 'update_tdn':
                    $tdn_id = (int)$_POST['tdn_id'];
                    $old_tdn = $_POST['old_tdn_number'];
                    $new_tdn = trim($_POST['tdn_number']);
                    $status = $_POST['status'];
                    $notes = trim($_POST['notes']);
                    
                    // Validate TDN format
                    if (!preg_match('/^\d{4}-\d{3}-\d{5}$/', $new_tdn)) {
                        throw new Exception('TDN must be in format YYYY-XXX-XXXXX');
                    }
                    
                    // Check if new TDN already exists (excluding current record)
                    $check_stmt = $pdo->prepare("SELECT id FROM tdn_management WHERE tdn_number = ? AND id != ?");
                    $check_stmt->execute([$new_tdn, $tdn_id]);
                    if ($check_stmt->fetch()) {
                        throw new Exception('TDN number already exists');
                    }
                    
                    // Update TDN
                    $update_stmt = $pdo->prepare("
                        UPDATE tdn_management 
                        SET tdn_number = ?, status = ?, notes = ?, updated_at = CURRENT_TIMESTAMP 
                        WHERE id = ?
                    ");
                    $update_stmt->execute([$new_tdn, $status, $notes, $tdn_id]);
                    
                    // Log the action
                    $history_stmt = $pdo->prepare("
                        INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                        VALUES (?, ?, ?, 'updated', ?, ?)
                    ");
                    $history_stmt->execute([$tdn_id, $old_tdn, $new_tdn, $user_id, 'TDN updated via admin interface']);
                    
                    // If TDN number changed, synchronize across all related tables
                    if ($old_tdn !== $new_tdn) {
                        require_once 'tdn_sync.php';
                        $synchronizer = new TDNSynchronizer($pdo);
                        $sync_result = $synchronizer->synchronizeTdnChange($old_tdn, $new_tdn, $user_id, 'TDN updated via admin interface');
                        
                        if (!$sync_result['success']) {
                            throw new Exception('TDN synchronization failed: ' . implode(', ', $sync_result['errors']));
                        }
                        
                        // Log synchronization details
                        error_log("TDN synchronized: $old_tdn -> $new_tdn. Affected tables: " . json_encode($sync_result['affected_tables']));
                    }
                    
                    // If TDN is activated (status changed to 'active'), update pending registrations
                    if ($status === 'active') {
                        // Get the owner ID associated with this TDN
                        $owner_stmt = $pdo->prepare("SELECT assigned_to_owner_id FROM tdn_management WHERE id = ?");
                        $owner_stmt->execute([$tdn_id]);
                        $owner_data = $owner_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($owner_data && $owner_data['assigned_to_owner_id']) {
                            // Update pending registrations for this owner with the new TDN
                            $pending_stmt = $pdo->prepare("
                                UPDATE pending_registrations 
                                SET tdn = ? 
                                WHERE pin = (SELECT PIN FROM owner WHERE Owner_ID = ?) 
                                AND (tdn IS NULL OR tdn = '' OR tdn != ?)
                            ");
                            $pending_stmt->execute([$new_tdn, $owner_data['assigned_to_owner_id'], $new_tdn]);
                            $affected_pending = $pending_stmt->rowCount();
                            
                            if ($affected_pending > 0) {
                                error_log("TDN activation: Updated $affected_pending pending registration(s) with TDN: $new_tdn");
                            }
                        }
                    }
                    
                    $success_message = "TDN updated successfully!";
                    break;
                    
                case 'activate_tdn':
                    $tdn_id = (int)$_POST['tdn_id'];
                    $tdn_number = trim($_POST['tdn_number']);
                    
                    // Extract year from TDN number (first 4 digits)
                    $year = substr($tdn_number, 0, 4);
                    
                    // First, deactivate ALL active TDN records from ALL years
                    $deactivate_stmt = $pdo->prepare("
                        UPDATE tdn_management 
                        SET status = 'inactive', updated_at = CURRENT_TIMESTAMP 
                        WHERE status = 'active'
                    ");
                    $deactivate_stmt->execute();
                    
                    // Log deactivation of all other TDNs
                    $deactivated_stmt = $pdo->prepare("
                        SELECT id, tdn_number FROM tdn_management 
                        WHERE status = 'inactive' AND updated_at > DATE_SUB(NOW(), INTERVAL 1 SECOND)
                    ");
                    $deactivated_stmt->execute();
                    $deactivated_records = $deactivated_stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    foreach ($deactivated_records as $record) {
                        $history_stmt = $pdo->prepare("
                            INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                            VALUES (?, ?, ?, 'deactivated', ?, ?)
                        ");
                        $history_stmt->execute([$record['id'], $record['tdn_number'], $record['tdn_number'], $user_id, 'Auto-deactivated when activating year ' . $year]);
                    }
                    
                    // Update TDN status to active
                    $update_stmt = $pdo->prepare("
                        UPDATE tdn_management 
                        SET status = 'active', updated_at = CURRENT_TIMESTAMP 
                        WHERE id = ?
                    ");
                    $update_stmt->execute([$tdn_id]);
                    
                    // Log the activation
                    $history_stmt = $pdo->prepare("
                        INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                        VALUES (?, ?, ?, 'activated', ?, ?)
                    ");
                    $history_stmt->execute([$tdn_id, $tdn_number, $tdn_number, $user_id, 'TDN activated via admin interface']);
                    
                    // Update pending registrations with this TDN
                    $owner_stmt = $pdo->prepare("SELECT assigned_to_owner_id, tdn_number FROM tdn_management WHERE id = ?");
                    $owner_stmt->execute([$tdn_id]);
                    $owner_data = $owner_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    $affected_pending = 0;
                    if ($owner_data && $owner_data['assigned_to_owner_id']) {
                        // Get the owner's PIN
                        $pin_stmt = $pdo->prepare("SELECT PIN FROM owner WHERE Owner_ID = ?");
                        $pin_stmt->execute([$owner_data['assigned_to_owner_id']]);
                        $owner_pin = $pin_stmt->fetchColumn();
                        
                        if ($owner_pin) {
                            // Update pending registrations for this owner with the TDN
                            $pending_stmt = $pdo->prepare("
                                UPDATE pending_registrations 
                                SET tdn = ? 
                                WHERE pin = ? 
                                AND (tdn IS NULL OR tdn = '' OR tdn != ?)
                                AND status = 'pending'
                            ");
                            $pending_stmt->execute([$tdn_number, $owner_pin, $tdn_number]);
                            $affected_pending = $pending_stmt->rowCount();
                            
                            // Also update any pending registrations that might have a different TDN
                            $update_other_stmt = $pdo->prepare("
                                UPDATE pending_registrations 
                                SET tdn = ? 
                                WHERE pin = ? 
                                AND tdn != ? 
                                AND status = 'pending'
                            ");
                            $update_other_stmt->execute([$tdn_number, $owner_pin, $tdn_number]);
                            $affected_pending += $update_other_stmt->rowCount();
                        }
                    }
                    
                    $success_message = "TDN activated successfully!";
                    if ($affected_pending > 0) {
                        $success_message .= " Updated $affected_pending pending registration(s).";
                    }
                    break;
                    
                case 'deactivate_tdn':
                    $tdn_id = (int)$_POST['tdn_id'];
                    $tdn_number = trim($_POST['tdn_number']);
                    
                    // Update TDN status to inactive
                    $update_stmt = $pdo->prepare("
                        UPDATE tdn_management 
                        SET status = 'inactive', updated_at = CURRENT_TIMESTAMP 
                        WHERE id = ?
                    ");
                    $update_stmt->execute([$tdn_id]);
                    
                    // Log the deactivation
                    $history_stmt = $pdo->prepare("
                        INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                        VALUES (?, ?, ?, 'deactivated', ?, ?)
                    ");
                    $history_stmt->execute([$tdn_id, $tdn_number, $tdn_number, $user_id, 'TDN deactivated via admin interface']);
                    
                    $success_message = "TDN deactivated successfully!";
                    break;
                    
                case 'delete_tdn':
                    $tdn_id = (int)$_POST['tdn_id'];
                    $tdn_number = $_POST['tdn_number'];
                    
                    // Check if TDN is assigned to any owner or property
                    $check_stmt = $pdo->prepare("
                        SELECT COUNT(*) as count FROM tdn_management 
                        WHERE id = ? AND (assigned_to_owner_id IS NOT NULL OR assigned_to_property_id IS NOT NULL)
                    ");
                    $check_stmt->execute([$tdn_id]);
                    $result = $check_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($result['count'] > 0) {
                        throw new Exception('Cannot delete TDN that is assigned to an owner or property');
                    }
                    
                    // Log the action before deletion
                    $history_stmt = $pdo->prepare("
                        INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                        VALUES (?, ?, ?, 'deactivated', ?, ?)
                    ");
                    $history_stmt->execute([$tdn_id, $tdn_number, $tdn_number, $user_id, 'TDN deactivated via admin interface']);
                    
                    // Delete TDN
                    $delete_stmt = $pdo->prepare("DELETE FROM tdn_management WHERE id = ?");
                    $delete_stmt->execute([$tdn_id]);
                    
                    $success_message = "TDN deleted successfully!";
                    break;
                    
                case 'get_next_sequential':
                    // Handle AJAX request for getting next sequential number
                    $year = $_POST['year'];
                    
                    // Check if this year is currently active
                    $active_year_stmt = $pdo->prepare("
                        SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as active_year 
                        FROM tdn_management 
                        WHERE status = 'active' AND tdn_number IS NOT NULL AND tdn_number != ''
                        LIMIT 1
                    ");
                    $active_year_stmt->execute();
                    $active_year = $active_year_stmt->fetchColumn();
                    
                    // If no year is active or different year is being activated, reset sequential numbering
                    if (!$active_year || $active_year != $year) {
                        $next_available = 0;
                    } else {
                        // Get all used sequential numbers for this year from both tables
                        $stmt = $pdo->prepare("
                            SELECT 
                                CASE 
                                    WHEN LENGTH(tdn_number) >= 4 THEN 
                                        CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                                    ELSE 0
                                END as seq_num
                            FROM tdn_management 
                            WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
                            UNION
                            SELECT 
                                CASE 
                                    WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                                        CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                                    ELSE 0
                                END as seq_num
                            FROM pending_registrations 
                            WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
                            ORDER BY seq_num
                        ");
                        $stmt->execute([$year . '%', $year . '%']);
                        $used_numbers = $stmt->fetchAll(PDO::FETCH_COLUMN);
                        
                        // Find the next available sequential number (starting from 0000)
                        $next_available = 0;
                        if (!empty($used_numbers)) {
                            $max_used = max($used_numbers);
                            $next_available = $max_used + 1;
                        }
                    }
                    
                    // Return JSON response
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'next_sequential' => $next_available,
                        'is_reset' => (!$active_year || $active_year != $year)
                    ]);
                    exit;
                    break;
                    
                case 'activate_tdn_from_summary':
                    // Handle AJAX request to activate TDN from summary table
                    $tdn_number = $_POST['tdn_number'];
                    
                    // Extract year from TDN number (first 4 digits)
                    $year = substr($tdn_number, 0, 4);
                    
                    try {
                        // Start transaction
                        $pdo->beginTransaction();
                        
                        // First, deactivate ALL active TDN records from ALL years
                        $deactivate_stmt = $pdo->prepare("
                            UPDATE tdn_management 
                            SET status = 'inactive', updated_at = CURRENT_TIMESTAMP 
                            WHERE status = 'active'
                        ");
                        $deactivate_stmt->execute();
                        
                        // Log deactivation of all other TDNs
                        $deactivated_stmt = $pdo->prepare("
                            SELECT id, tdn_number FROM tdn_management 
                            WHERE status = 'inactive' AND updated_at > DATE_SUB(NOW(), INTERVAL 1 SECOND)
                        ");
                        $deactivated_stmt->execute();
                        $deactivated_records = $deactivated_stmt->fetchAll(PDO::FETCH_ASSOC);
                        
                        foreach ($deactivated_records as $record) {
                            $history_stmt = $pdo->prepare("
                                INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                                VALUES (?, ?, ?, 'deactivated', ?, ?)
                            ");
                            $history_stmt->execute([$record['id'], $record['tdn_number'], $record['tdn_number'], $user_id, 'Auto-deactivated when activating year ' . $year]);
                        }
                        
                        // Create a new TDN record for this year (starting with 0000)
                        $create_stmt = $pdo->prepare("
                            INSERT INTO tdn_management (tdn_number, status, created_by, notes) 
                            VALUES (?, 'active', ?, 'Year activated from summary table')
                        ");
                        $create_stmt->execute([$tdn_number, $user_id]);
                        $tdn_id = $pdo->lastInsertId();
                        
                        // Log creation
                        $history_stmt = $pdo->prepare("
                            INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                            VALUES (?, ?, ?, 'created', ?, ?)
                        ");
                        $history_stmt->execute([$tdn_id, '', $tdn_number, $user_id, 'Year ' . $year . ' activated from summary table']);
                        
                        // Commit transaction
                        $pdo->commit();
                        
                        // Return JSON response
                        header('Content-Type: application/json');
                        echo json_encode([
                            'success' => true,
                            'message' => 'Year ' . $year . ' activated successfully. All TDNs from other years have been deactivated.',
                            'debug' => [
                                'tdn_number' => $tdn_number,
                                'year' => $year,
                                'user_id' => $user_id,
                                'new_record_id' => $tdn_id
                            ]
                        ]);
                        exit;
                        
                    } catch (Exception $e) {
                        // Rollback transaction on error
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        
                        header('Content-Type: application/json');
                        echo json_encode([
                            'success' => false,
                            'message' => 'Error activating TDN: ' . $e->getMessage()
                        ]);
                        exit;
                    }
                    break;
                    
                case 'deactivate_tdn_from_summary':
                    // Handle AJAX request to deactivate TDN from summary table
                    $tdn_number = $_POST['tdn_number'];
                    
                    // Check if TDN exists
                    $check_stmt = $pdo->prepare("SELECT id FROM tdn_management WHERE tdn_number = ?");
                    $check_stmt->execute([$tdn_number]);
                    $tdn_record = $check_stmt->fetch(PDO::FETCH_ASSOC);
                    
                    if ($tdn_record) {
                        // Update TDN to inactive
                        $update_stmt = $pdo->prepare("
                            UPDATE tdn_management 
                            SET status = 'inactive', updated_at = CURRENT_TIMESTAMP 
                            WHERE id = ?
                        ");
                        $update_stmt->execute([$tdn_record['id']]);
                        
                        // Log deactivation
                        $history_stmt = $pdo->prepare("
                            INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                            VALUES (?, ?, ?, 'deactivated', ?, ?)
                        ");
                        $history_stmt->execute([$tdn_record['id'], $tdn_number, $tdn_number, $user_id, 'TDN deactivated from summary table']);
                    }
                    
                    // Return JSON response
                    header('Content-Type: application/json');
                    echo json_encode([
                        'success' => true,
                        'message' => 'TDN deactivated successfully'
                    ]);
                    exit;
                    break;
                    
                case 'delete_tdn_from_summary':
                    // Handle AJAX request to delete TDN from summary table
                    $tdn_number = $_POST['tdn_number'];
                    
                    try {
                        // Start transaction
                        $pdo->beginTransaction();
                        
                        // Extract year from TDN number (first 4 digits)
                        $year = substr($tdn_number, 0, 4);
                        
                        // Delete all TDN records from tdn_management for this year
                        $delete_tdn_stmt = $pdo->prepare("DELETE FROM tdn_management WHERE tdn_number LIKE ?");
                        $delete_tdn_stmt->execute([$year . '%']);
                        $deleted_tdn_count = $delete_tdn_stmt->rowCount();
                        
                        // Delete all TDN records from pending_registrations for this year
                        $delete_pending_stmt = $pdo->prepare("DELETE FROM pending_registrations WHERE tdn LIKE ?");
                        $delete_pending_stmt->execute([$year . '%']);
                        $deleted_pending_count = $delete_pending_stmt->rowCount();
                        
                        // Log the deletion
                        $history_stmt = $pdo->prepare("
                            INSERT INTO tdn_history (tdn_management_id, old_tdn_number, new_tdn_number, action, changed_by, change_reason) 
                            VALUES (?, ?, ?, 'deleted', ?, ?)
                        ");
                        $history_stmt->execute([0, $year . ' (all records)', '', $user_id, 'All TDN records for year ' . $year . ' deleted from summary table']);
                        
                        // Commit transaction
                        $pdo->commit();
                        
                        // Return JSON response
                        header('Content-Type: application/json');
                        echo json_encode([
                            'success' => true,
                            'message' => "All TDN records for year $year deleted successfully. Removed $deleted_tdn_count from tdn_management and $deleted_pending_count from pending_registrations."
                        ]);
                        exit;
                        
                    } catch (Exception $e) {
                        // Rollback transaction on error
                        if ($pdo->inTransaction()) {
                            $pdo->rollBack();
                        }
                        
                        header('Content-Type: application/json');
                        echo json_encode([
                            'success' => false,
                            'message' => 'Error deleting TDN records: ' . $e->getMessage()
                        ]);
                        exit;
                    }
                    break;
            }
        }
    } catch (Exception $e) {
        if (isset($_POST['action']) && in_array($_POST['action'], ['get_next_sequential', 'activate_tdn_from_summary', 'deactivate_tdn_from_summary', 'delete_tdn_from_summary'])) {
            // Return JSON error for AJAX requests
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            exit;
        } else {
            $error_message = $e->getMessage();
        }
    }
}

// Fetch TDN records with pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 10;
$offset = ($page - 1) * $per_page;

// Search and filter parameters
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$status_filter = isset($_GET['status_filter']) ? $_GET['status_filter'] : '';

// Build WHERE clause
$where_conditions = [];
$params = [];

if (!empty($search)) {
    $where_conditions[] = "(tdn_number LIKE ? OR notes LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($status_filter)) {
    $where_conditions[] = "status = ?";
    $params[] = $status_filter;
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Get total count
$count_sql = "SELECT COUNT(*) FROM tdn_management $where_clause";
$count_stmt = $pdo->prepare($count_sql);
$count_stmt->execute($params);
$total_records = $count_stmt->fetchColumn();
$total_pages = ceil($total_records / $per_page);

// Fetch TDN records
$sql = "
    SELECT tm.*, 
           o.Fname, o.Mname, o.Lname,
           p.Property_Identification_No,
           a.username as created_by_name
    FROM tdn_management tm
    LEFT JOIN owner o ON tm.assigned_to_owner_id = o.Owner_ID
    LEFT JOIN property p ON tm.assigned_to_property_id = p.Property_ID
    LEFT JOIN admin a ON tm.created_by = a.id
    $where_clause
    ORDER BY tm.created_at DESC
    LIMIT $per_page OFFSET $offset
";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tdn_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "
    SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
        SUM(CASE WHEN status = 'inactive' THEN 1 ELSE 0 END) as inactive,
        SUM(CASE WHEN status = 'reserved' THEN 1 ELSE 0 END) as reserved,
        SUM(CASE WHEN assigned_to_owner_id IS NOT NULL THEN 1 ELSE 0 END) as assigned
    FROM tdn_management
";
$stats_stmt = $pdo->query($stats_sql);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TDN Management - TMCR & GIS System</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <style>
        .stats-card {
            background:#007bff;
            color: white;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .stat-item {
            text-align: center;
            background: rgba(255, 255, 255, 0.1);
            border-radius: 10px;
            padding: 15px;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .tdn-card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            transition: all 0.3s ease;
            margin-bottom: 15px;
        }
        
        .tdn-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }
        
        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active { background-color: #28a745; color: white; }
        .status-inactive { background-color: #dc3545; color: white; }
        .status-reserved { background-color: #ffc107; color: #212529; }
        
        .form-control:focus {
            border-color:#007bff;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-primary {
            background:#007bff;
            border: none;
        }
        
        .btn-primary:hover {
            background:#007bff;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<?php include 'includes/sidebar.php'; ?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 style="background: linear-gradient(90deg, #4a90e2, #2c5aa0); -webkit-background-clip: text; -webkit-text-fill-color: transparent; background-clip: text; font-weight: bold;"><i class="fas fa-hashtag"></i> TDN Management</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item active">TDN Management</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h5><i class="icon fas fa-ban"></i> Error!</h5>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Success!</h5>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>



            <!-- Action Buttons -->
            <div class="row mb-3">
                <div class="col-md-6">
                    <button type="button" class="btn btn-primary" onclick="openCreateTdnModal()">
                        <i class="fas fa-plus"></i> Create New TDN
                    </button>
                </div>
            </div>


            <!-- TDN Usage Summary by Year -->
            <div class="card">
                <div class="card-header" style="background: linear-gradient(90deg, #4a90e2, #2c5aa0); color: white;">
                    <h3 class="card-title" style="color: white; font-weight: bold;"><i class="fas fa-list"></i> TDN Usage Summary by Year</h3>
                </div>
                <div class="card-body">
                    <?php
                    // Get all years from both tdn_management and pending_registrations
                    $stmt = $pdo->query("
                        SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as year 
                        FROM tdn_management 
                        WHERE tdn_number IS NOT NULL AND tdn_number != ''
                        UNION
                        SELECT DISTINCT SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), 1, 4) as year 
                        FROM pending_registrations 
                        WHERE tdn IS NOT NULL AND tdn != ''
                        ORDER BY year DESC
                    ");
                    $years = $stmt->fetchAll(PDO::FETCH_COLUMN);
                    
                    if (!empty($years)):
                    ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr style="background: linear-gradient(90deg, #4a90e2, #2c5aa0); color: white; font-weight: bold;">
                                        <th style="border: none; padding: 15px 12px;">Year</th>
                                        <th style="border: none; padding: 15px 12px;">Last Used TDN</th>
                                        <th style="border: none; padding: 15px 12px;">Next Available</th>
                                        <th style="border: none; padding: 15px 12px;">Total Used</th>
                                        <th style="border: none; padding: 15px 12px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Get the currently active year
                                    $active_year_stmt = $pdo->prepare("
                                        SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as active_year 
                                        FROM tdn_management 
                                        WHERE status = 'active' AND tdn_number IS NOT NULL AND tdn_number != ''
                                        LIMIT 1
                                    ");
                                    $active_year_stmt->execute();
                                    $active_year = $active_year_stmt->fetchColumn();
                                    
                                    $row_index = 0; foreach ($years as $year): 
                                        // Get all used sequential numbers for this year from both tables
                                        $stmt = $pdo->prepare("
                                            SELECT 
                                                CASE 
                                                    WHEN LENGTH(tdn_number) >= 4 THEN 
                                                        CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED)
                                                    ELSE 0
                                                END as seq_num,
                                                tdn_number
                                            FROM tdn_management 
                                            WHERE tdn_number LIKE ? AND tdn_number IS NOT NULL AND tdn_number != ''
                                            AND LENGTH(tdn_number) >= 4
                                            AND CAST(SUBSTRING(tdn_number, -4) AS UNSIGNED) > 0
                                            UNION
                                            SELECT 
                                                CASE 
                                                    WHEN LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4 THEN 
                                                        CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED)
                                                    ELSE 0
                                                END as seq_num,
                                                CAST(tdn AS CHAR CHARACTER SET utf8mb4) as tdn_number
                                            FROM pending_registrations 
                                            WHERE CAST(tdn AS CHAR CHARACTER SET utf8mb4) LIKE ? AND tdn IS NOT NULL AND tdn != ''
                                            AND LENGTH(CAST(tdn AS CHAR CHARACTER SET utf8mb4)) >= 4
                                            AND CAST(SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), -4) AS UNSIGNED) > 0
                                            ORDER BY seq_num DESC
                                        ");
                                        $stmt->execute([$year . '%', $year . '%']);
                                        $used_records = $stmt->fetchAll(PDO::FETCH_ASSOC);
                                        
                                        // Find the last used TDN and next available
                                        $last_used_tdn = '';
                                        $next_available = 0;
                                        $total_used = 0;
                                        
                                        if (!empty($used_records)) {
                                            // Get the highest sequential number
                                            $max_seq = 0;
                                            foreach ($used_records as $record) {
                                                if ($record['seq_num'] > $max_seq) {
                                                    $max_seq = $record['seq_num'];
                                                    $last_used_tdn = $record['tdn_number'];
                                                }
                                            }
                                            $next_available = $max_seq + 1;
                                            $total_used = count($used_records);
                                        }
                                    ?>
                                        <tr <?php echo ($year == $active_year) ? 'class="table-success"' : ''; ?>>
                                            <td>
                                                <strong><?php echo $year; ?></strong>
                                                <?php if ($year == $active_year): ?>
                                                    <span class="badge badge-success ml-2">
                                                        <i class="fas fa-check-circle"></i> Active
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if ($last_used_tdn): ?>
                                                    <i class="fas fa-hashtag text-primary"></i>
                                                    <strong>TDN<?php echo htmlspecialchars($last_used_tdn); ?></strong>
                                                <?php else: ?>
                                                    <span class="text-muted">None</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge badge-success badge-lg">
                                                    TDN<?php echo $year; ?>-<?php echo sprintf('%04d', $next_available); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge badge-info"><?php echo $total_used; ?></span>
                                                <small class="text-muted d-block">TDN(s) used</small>
                                            </td>
                                            <td>
                                                <div class="d-flex justify-content-center gap-2">
                                                    <!-- Edit Button -->
                                                    <button type="button" class="btn btn-primary btn-sm" 
                                                            onclick="editYearTdn('<?php echo $year; ?>')"
                                                            style="background: #007bff; border: none; border-radius: 6px; padding: 8px 12px;">
                                                        <i class="fas fa-edit text-white"></i>
                                                    </button>
                                                    
                                                    <?php if ($year == $active_year): ?>
                                                        <!-- Active year: Pause button -->
                                                        <button type="button" class="btn btn-warning btn-sm" 
                                                                onclick="showToggleStatusModal('<?php echo $year; ?>', 'deactivate', '<?php echo sprintf('%04d', $next_available); ?>')"
                                                                style="background: linear-gradient(90deg, #ff8c00, #ffd700); border: none; border-radius: 6px; padding: 8px 12px;">
                                                            <i class="fas fa-pause text-white"></i>
                                                        </button>
                                                    <?php else: ?>
                                                        <!-- Inactive years: Play button -->
                                                        <button type="button" class="btn btn-success btn-sm" 
                                                                onclick="showToggleStatusModal('<?php echo $year; ?>', 'activate', '<?php echo sprintf('%04d', $next_available); ?>')"
                                                                style="background: linear-gradient(90deg, #2ecc71, #1abc9c); border: none; border-radius: 6px; padding: 8px 12px;">
                                                            <i class="fas fa-play text-white"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Delete Button -->
                                                    <button type="button" class="btn btn-danger btn-sm" 
                                                            onclick="deleteTdnFromSummary('<?php echo $year; ?>', '<?php echo sprintf('%04d', $next_available); ?>')"
                                                            style="background: #e74c3c; border: none; border-radius: 6px; padding: 8px 12px;">
                                                        <i class="fas fa-trash text-white"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php $row_index++; endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-hashtag fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">No TDN Records Found</h5>
                            <p class="text-muted">Generate some TDN numbers to see usage summary by year.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>
    </section>
</div>

</div>

<!-- Create TDN Modal -->
<div class="modal fade" id="createTdnModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus"></i> Create New TDN</h5>
                <button type="button" class="close" onclick="closeModal('createTdnModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create_tdn">
                    
                    <div class="form-group">
                        <label for="create_year">Year <span class="text-danger">*</span></label>
                        <select name="year" id="create_year" class="form-control" required onchange="generateTdnNumber()">
                            <option value="">-- Select Year --</option>
                            <?php 
                            // Get existing years from database
                            $existing_years_stmt = $pdo->query("
                                SELECT DISTINCT SUBSTRING(tdn_number, 1, 4) as year 
                                FROM tdn_management 
                                WHERE tdn_number IS NOT NULL AND tdn_number != ''
                                UNION
                                SELECT DISTINCT SUBSTRING(CAST(tdn AS CHAR CHARACTER SET utf8mb4), 1, 4) as year 
                                FROM pending_registrations 
                                WHERE tdn IS NOT NULL AND tdn != ''
                                ORDER BY year
                            ");
                            $existing_years = $existing_years_stmt->fetchAll(PDO::FETCH_COLUMN);
                            
                            for ($y = 2020; $y <= 2030; $y++): 
                                $is_disabled = in_array($y, $existing_years);
                            ?>
                                <option value="<?= $y ?>" <?= $is_disabled ? 'disabled' : '' ?>>
                                    <?= $y ?><?= $is_disabled ? ' (Already exists)' : '' ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <small class="form-text text-muted">Select year to auto-generate TDN number. Years that already exist are disabled.</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="create_tdn_number">TDN Number <span class="text-danger">*</span></label>
                        <input type="text" name="tdn_number" id="create_tdn_number" class="form-control" 
                               readonly placeholder="Auto-generated when year is selected">
                        <small class="form-text text-muted">Format: YYYY-XXXX (e.g., 2024-0000, 2024-0001)</small>
                    </div>
                    
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('createTdnModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Create TDN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit TDN Modal -->
<div class="modal fade" id="editTdnModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Edit TDN</h5>
                <button type="button" class="close" onclick="closeModal('editTdnModal')">&times;</button>
            </div>
            <form method="POST" action="">
                <div class="modal-body">
                    <input type="hidden" name="action" value="update_tdn">
                    <input type="hidden" name="tdn_id" id="edit_tdn_id">
                    <input type="hidden" name="old_tdn_number" id="edit_old_tdn_number">
                    
                    <div class="form-group">
                        <label for="edit_tdn_number">TDN Number <span class="text-danger">*</span></label>
                        <input type="text" name="tdn_number" id="edit_tdn_number" class="form-control" 
                               pattern="^\d{4}-\d{3}-\d{5}$" 
                               title="TDN must be in format YYYY-XXX-XXXXX" 
                               placeholder="YYYY-XXX-XXXXX" required>
                        <small class="form-text text-muted">Format: YYYY-XXX-XXXXX</small>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_status">Status <span class="text-danger">*</span></label>
                        <select name="status" id="edit_status" class="form-control" required>
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                            <option value="reserved">Reserved</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="edit_notes">Notes</label>
                        <textarea name="notes" id="edit_notes" class="form-control" rows="3" 
                                  placeholder="Optional notes about this TDN..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editTdnModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Update TDN
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- TDN Usage Modal -->
<div class="modal fade" id="tdnUsageModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-info-circle"></i> TDN Usage Information</h5>
                <button type="button" class="close" onclick="closeModal('tdnUsageModal')">&times;</button>
            </div>
            <div class="modal-body" id="tdnUsageContent">
                <div class="text-center">
                    <i class="fas fa-spinner fa-spin fa-2x"></i>
                    <p>Loading usage information...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('tdnUsageModal')">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Toggle Status Modal -->
<div class="modal fade" id="toggleStatusModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background: linear-gradient(90deg, #4a90e2, #2c5aa0); color: white; border-radius: 8px 8px 0 0;">
                <h5 class="modal-title" style="color: white; font-weight: bold;">
                    <i class="fas fa-toggle-on" style="color: white;"></i> Toggle Status
                </h5>
                <button type="button" class="close" onclick="closeModal('toggleStatusModal')" style="color: white; opacity: 0.8;">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body" style="padding: 20px;">
                <p id="toggleStatusMessage" style="margin-bottom: 15px; font-size: 16px;">
                    Are you sure you want to <strong id="toggleAction">activate</strong> the TDN for <strong id="toggleYear">Year 2027</strong>?
                </p>
                <div class="alert alert-warning" style="background-color: #fff3cd; border-color: #ffeaa7; color: #856404;">
                    <i class="fas fa-exclamation-triangle" style="color: #f39c12;"></i>
                    <strong>Warning:</strong> This will deactivate all other TDN years.
                </div>
            </div>
            <div class="modal-footer" style="border-top: 1px solid #dee2e6; padding: 15px 20px;">
                <button type="button" class="btn btn-secondary" onclick="closeModal('toggleStatusModal')" 
                        style="background: #6c757d; border: none; padding: 8px 20px; border-radius: 4px;">
                    Cancel
                </button>
                <button type="button" class="btn btn-primary" id="confirmToggle" onclick="confirmToggleStatus()"
                        style="background: linear-gradient(90deg, #4a90e2, #2c5aa0); border: none; padding: 8px 20px; border-radius: 4px; color: white; font-weight: bold;">
                    <i class="fas fa-check"></i> Confirm
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Delete Confirmation Form -->
<form method="POST" id="deleteForm" style="display: none;">
    <input type="hidden" name="action" value="delete_tdn">
    <input type="hidden" name="tdn_id" id="delete_tdn_id">
    <input type="hidden" name="tdn_number" id="delete_tdn_number">
</form>

<script src="plugins/jquery/jquery.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>

<script>
function editTdn(tdnData) {
    document.getElementById('edit_tdn_id').value = tdnData.id;
    document.getElementById('edit_old_tdn_number').value = tdnData.tdn_number;
    document.getElementById('edit_tdn_number').value = tdnData.tdn_number;
    document.getElementById('edit_status').value = tdnData.status;
    document.getElementById('edit_notes').value = tdnData.notes || '';
    
    // Show modal using native JavaScript
    const modal = document.getElementById('editTdnModal');
    modal.style.display = 'block';
    modal.classList.add('show');
    document.body.classList.add('modal-open');
    
    // Add backdrop
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade show';
    backdrop.id = 'modal-backdrop';
    document.body.appendChild(backdrop);
}

function openCreateTdnModal() {
    // Show modal using native JavaScript
    const modal = document.getElementById('createTdnModal');
    modal.style.display = 'block';
    modal.classList.add('show');
    document.body.classList.add('modal-open');
    
    // Add backdrop
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade show';
    backdrop.id = 'modal-backdrop';
    document.body.appendChild(backdrop);
}

function deleteTdn(tdnId, tdnNumber) {
    if (confirm('Are you sure you want to delete TDN "' + tdnNumber + '"? This action cannot be undone.')) {
        document.getElementById('delete_tdn_id').value = tdnId;
        document.getElementById('delete_tdn_number').value = tdnNumber;
        document.getElementById('deleteForm').submit();
    }
}

function activateTdn(tdnId, tdnNumber) {
    if (confirm('Are you sure you want to activate TDN: ' + tdnNumber + '?\n\nThis will update the TDN status to active and synchronize it with pending registrations.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="activate_tdn">
            <input type="hidden" name="tdn_id" value="${tdnId}">
            <input type="hidden" name="tdn_number" value="${tdnNumber}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function deactivateTdn(tdnId, tdnNumber) {
    if (confirm('Are you sure you want to deactivate TDN: ' + tdnNumber + '?\n\nThis will change the TDN status to inactive.')) {
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `
            <input type="hidden" name="action" value="deactivate_tdn">
            <input type="hidden" name="tdn_id" value="${tdnId}">
            <input type="hidden" name="tdn_number" value="${tdnNumber}">
        `;
        document.body.appendChild(form);
        form.submit();
    }
}

function exportTdnData() {
    // Create a simple CSV export
    const searchParams = new URLSearchParams(window.location.search);
    searchParams.set('export', 'csv');
    window.location.href = 'tdn_management.php?' + searchParams.toString();
}

function showTdnUsage(tdnNumber) {
    // Show modal using native JavaScript
    const modal = document.getElementById('tdnUsageModal');
    modal.style.display = 'block';
    modal.classList.add('show');
    document.body.classList.add('modal-open');
    
    // Add backdrop
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade show';
    backdrop.id = 'modal-backdrop';
    document.body.appendChild(backdrop);
    
    // Reset content
    document.getElementById('tdnUsageContent').innerHTML = `
        <div class="text-center">
            <i class="fas fa-spinner fa-spin fa-2x"></i>
            <p>Loading usage information for TDN: ${tdnNumber}...</p>
        </div>
    `;
    
    // Fetch usage data
    fetch('tdn_sync.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=check_tdn_usage&tdn=${encodeURIComponent(tdnNumber)}`
    })
    .then(response => response.json())
    .then(data => {
        if (data.error) {
            document.getElementById('tdnUsageContent').innerHTML = `
                <div class="alert alert-danger">
                    <i class="fas fa-exclamation-triangle"></i> Error: ${data.error}
                </div>
            `;
            return;
        }
        
        const stats = data.usage_stats;
        const isInUse = data.is_in_use;
        
        let content = `
            <div class="tdn-usage-info">
                <h6><i class="fas fa-hashtag"></i> TDN: <strong>${tdnNumber}</strong></h6>
                <div class="alert alert-${isInUse ? 'warning' : 'success'}">
                    <i class="fas fa-${isInUse ? 'exclamation-triangle' : 'check-circle'}"></i>
                    ${isInUse ? 'This TDN is currently in use' : 'This TDN is available'}
                </div>
                
                <h6><i class="fas fa-chart-bar"></i> Usage Statistics:</h6>
                <div class="row">
                    <div class="col-md-6">
                        <div class="info-box">
                            <span class="info-box-icon bg-primary"><i class="fas fa-users"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Owners</span>
                                <span class="info-box-number">${stats.owners}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box">
                            <span class="info-box-icon bg-success"><i class="fas fa-home"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Properties</span>
                                <span class="info-box-number">${stats.properties}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="info-box">
                            <span class="info-box-icon bg-warning"><i class="fas fa-clock"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Pending Registrations</span>
                                <span class="info-box-number">${stats.pending_registrations}</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                ${isInUse ? `
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Note:</strong> This TDN is currently assigned to records in the system. 
                        Any changes to this TDN will automatically synchronize across all related tables.
                    </div>
                ` : ''}
            </div>
        `;
        
        document.getElementById('tdnUsageContent').innerHTML = content;
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('tdnUsageContent').innerHTML = `
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> Error loading usage information: ${error.message}
            </div>
        `;
    });
}

// Auto-format TDN input
document.addEventListener('DOMContentLoaded', function() {
    const tdnInputs = document.querySelectorAll('input[name="tdn_number"]');
    tdnInputs.forEach(input => {
        input.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value.length >= 4) {
                value = value.substring(0, 4) + '-' + value.substring(4);
            }
            if (value.length >= 8) {
                value = value.substring(0, 8) + '-' + value.substring(8, 13);
            }
            e.target.value = value;
        });
    });
});

// Auto-reset start number when year changes
document.addEventListener('DOMContentLoaded', function() {
    const yearSelect = document.getElementById('tdn_year');
    const startNumberInput = document.getElementById('start_number');
    
    if (yearSelect && startNumberInput) {
        yearSelect.addEventListener('change', function() {
            // Reset start number to 1 when year changes
            startNumberInput.value = '1';
            
            // Optional: Show a brief notification
            const originalValue = startNumberInput.value;
            startNumberInput.style.backgroundColor = '#d4edda';
            setTimeout(() => {
                startNumberInput.style.backgroundColor = '';
            }, 1000);
        });
    }
});

// Test function to check if JavaScript is working
function testButton() {
    alert('JavaScript is working!');
}

// Function to generate TDN number based on selected year
function generateTdnNumber() {
    const year = document.getElementById('create_year').value;
    const tdnNumberField = document.getElementById('create_tdn_number');
    
    if (!year) {
        tdnNumberField.value = '';
        return;
    }
    
    // Make AJAX call to get next available sequential number for this year
    fetch('tdn_management.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=get_next_sequential&year=' + encodeURIComponent(year)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const nextSequential = String(data.next_sequential).padStart(4, '0');
            const tdnNumber = year + '-' + nextSequential;
            tdnNumberField.value = tdnNumber;
        } else {
            alert('Error generating TDN number: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error generating TDN number');
    });
}

// Function to activate TDN from summary table
function activateTdnFromSummary(year, sequentialNumber) {
    console.log('activateTdnFromSummary called with:', year, sequentialNumber);
    const tdnNumber = year + '-' + sequentialNumber;
    
    // Add confirmation dialog
    if (!confirm('Are you sure you want to activate year ' + year + '?\n\nThis will deactivate all other TDN years and make ' + year + ' the active year.')) {
        return;
    }
    
    console.log('Making AJAX call to activate TDN:', tdnNumber);
    // Make AJAX call to activate TDN
    fetch('tdn_management.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=activate_tdn_from_summary&tdn_number=' + encodeURIComponent(tdnNumber)
    })
    .then(response => {
        console.log('Response received:', response);
        return response.json();
    })
         .then(data => {
             console.log('Data received:', data);
             if (data.success) {
                 // Show the new interactive success message
                 showInteractiveSuccess('TDN activated successfully!');
                 // Refresh the page after a short delay to show updated data
                 setTimeout(() => {
                     window.location.reload();
                 }, 2000);
             } else {
                 showInteractiveError('Error activating TDN: ' + data.message);
             }
         })
    .catch(error => {
        console.error('Error:', error);
        alert('Error activating TDN: ' + error.message);
    });
}

// Function to deactivate TDN from summary table
function deactivateTdnFromSummary(year, sequentialNumber) {
    console.log('deactivateTdnFromSummary called with:', year, sequentialNumber);
    const tdnNumber = year + '-' + sequentialNumber;
    
    // Add confirmation dialog
    if (!confirm('Are you sure you want to deactivate year ' + year + '?\n\nThis will make the TDN year inactive and no new TDNs will be generated for this year.')) {
        return;
    }
    
    console.log('Making AJAX call to deactivate TDN:', tdnNumber);
    // Make AJAX call to deactivate TDN
    fetch('tdn_management.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=deactivate_tdn_from_summary&tdn_number=' + encodeURIComponent(tdnNumber)
    })
    .then(response => {
        console.log('Response received:', response);
        return response.json();
    })
         .then(data => {
             console.log('Data received:', data);
             if (data.success) {
                 // Show the new interactive success message
                 showInteractiveSuccess('TDN deactivated successfully!');
                 // Refresh the page after a short delay to show updated data
                 setTimeout(() => {
                     window.location.reload();
                 }, 2000);
             } else {
                 showInteractiveError('Error deactivating TDN: ' + data.message);
             }
         })
    .catch(error => {
        console.error('Error:', error);
        alert('Error deactivating TDN: ' + error.message);
    });
}

// Function to edit year TDN
function editYearTdn(year) {
    // Show edit modal for the year
    const editModal = document.getElementById('editTdnModal');
    if (editModal) {
        // Set up the edit form for the year
        document.getElementById('edit_tdn_number').value = year + '-0000';
        document.getElementById('edit_status').value = 'active';
        document.getElementById('edit_notes').value = 'Year ' + year + ' TDN configuration';
        
        // Show the modal using native JavaScript
        editModal.style.display = 'block';
        editModal.classList.add('show');
        document.body.classList.add('modal-open');
        
        // Add backdrop
        const backdrop = document.createElement('div');
        backdrop.className = 'modal-backdrop fade show';
        backdrop.id = 'modal-backdrop';
        document.body.appendChild(backdrop);
    } else {
        alert('Edit functionality for year ' + year + ' - Modal not found.');
    }
}

// Function to show toggle status modal
function showToggleStatusModal(year, action, sequentialNumber) {
    const modal = document.getElementById('toggleStatusModal');
    const actionText = action === 'activate' ? 'activate' : 'deactivate';
    const yearText = 'Year ' + year;
    
    // Update modal content
    document.getElementById('toggleAction').textContent = actionText;
    document.getElementById('toggleYear').textContent = yearText;
    
    // Store the action data for confirmation
    modal.dataset.year = year;
    modal.dataset.action = action;
    modal.dataset.sequentialNumber = sequentialNumber;
    
    // Show modal using native JavaScript
    modal.style.display = 'block';
    modal.classList.add('show');
    document.body.classList.add('modal-open');
    
    // Add backdrop
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade show';
    backdrop.id = 'modal-backdrop';
    document.body.appendChild(backdrop);
}

// Function to handle toggle status confirmation
function confirmToggleStatus() {
    const modal = document.getElementById('toggleStatusModal');
    const year = modal.dataset.year;
    const action = modal.dataset.action;
    const sequentialNumber = modal.dataset.sequentialNumber;
    
    // Close modal
    closeModal('toggleStatusModal');
    
    // Execute the appropriate action
    if (action === 'activate') {
        activateTdnFromSummary(year, sequentialNumber);
    } else {
        deactivateTdnFromSummary(year, sequentialNumber);
    }
}

// Function to close modal using native JavaScript
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('show');
        document.body.classList.remove('modal-open');
        
        // Remove backdrop
        const backdrop = document.getElementById('modal-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }
}

// Add event listener for backdrop clicks
document.addEventListener('click', function(event) {
    if (event.target.id === 'modal-backdrop') {
        // Close any open modal when backdrop is clicked
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(modal => {
            closeModal(modal.id);
        });
    }
});

// Add event listener for escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        // Close any open modal when escape is pressed
        const openModals = document.querySelectorAll('.modal.show');
        openModals.forEach(modal => {
            closeModal(modal.id);
        });
    }
});

// Function to delete TDN from summary table
function deleteTdnFromSummary(year, sequentialNumber) {
    console.log('deleteTdnFromSummary called with:', year, sequentialNumber);
    const tdnNumber = year + '-' + sequentialNumber;
    
    // Add confirmation dialog
    if (!confirm('Are you sure you want to delete ALL TDN records for year ' + year + '?\n\nThis will permanently delete:\n• All TDN records from TDN Management\n• All pending registrations with TDN for this year\n\nThis action cannot be undone!')) {
        return;
    }
    
    console.log('Making AJAX call to delete TDN:', tdnNumber);
    // Make AJAX call to delete TDN
    fetch('tdn_management.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'action=delete_tdn_from_summary&tdn_number=' + encodeURIComponent(tdnNumber)
    })
    .then(response => {
        console.log('Response received:', response);
        return response.json();
    })
         .then(data => {
             console.log('Data received:', data);
             if (data.success) {
                 // Show the new interactive success message with details
                 showInteractiveSuccess(data.message || 'TDN records deleted successfully!');
                 // Refresh the page after a short delay to show updated data
                 setTimeout(() => {
                     window.location.reload();
                 }, 2000);
             } else {
                 showInteractiveError('Error deleting TDN: ' + data.message);
             }
         })
    .catch(error => {
        console.error('Error:', error);
        showInteractiveError('Error deleting TDN: ' + error.message);
    });
}

// Function to refresh the page
function refreshPage() {
    // Add a smooth loading animation
    const refreshBtn = event.target;
    const originalText = refreshBtn.innerHTML;
    refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
    refreshBtn.disabled = true;
    
    // Force a hard refresh to clear any cache
    setTimeout(() => {
        window.location.href = window.location.href.split('?')[0] + '?t=' + new Date().getTime();
    }, 500);
}

// Function to view TDN summary
function viewTdnSummary() {
    // Scroll to the TDN summary section
    const summarySection = document.querySelector('.card');
    if (summarySection) {
        summarySection.scrollIntoView({ 
            behavior: 'smooth',
            block: 'start'
        });
        
        // Add a subtle highlight effect
        summarySection.style.boxShadow = '0 0 20px rgba(40, 167, 69, 0.5)';
        summarySection.style.transition = 'box-shadow 0.3s ease';
        
        setTimeout(() => {
            summarySection.style.boxShadow = '';
        }, 2000);
    }
    
    // Close the success alert
    const alert = document.querySelector('.alert-success');
    if (alert) {
        alert.style.transition = 'opacity 0.5s ease';
        alert.style.opacity = '0';
        setTimeout(() => {
            alert.remove();
        }, 500);
    }
}

// Function to clear error alert
function clearError() {
    const alert = document.querySelector('.alert-danger');
    if (alert) {
        alert.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        alert.style.opacity = '0';
        alert.style.transform = 'translateX(-100%)';
        setTimeout(() => {
            alert.remove();
        }, 500);
    }
}

// Function to show interactive success message
function showInteractiveSuccess(message) {
    // Remove any existing alerts
    const existingAlerts = document.querySelectorAll('.alert-success, .alert-danger');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create the interactive success alert
    const alertHTML = `
        <div class="alert alert-success alert-dismissible fade show" style="border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(74, 144, 226, 0.3); background: linear-gradient(90deg, #4a90e2, #2c5aa0); color: white; margin-bottom: 20px;">
            <button type="button" class="close" data-dismiss="alert" style="color: white; opacity: 0.8; text-shadow: none;">
                <span style="font-size: 1.5rem;">&times;</span>
            </button>
            <div class="d-flex align-items-center">
                <div class="mr-3">
                    <i class="fas fa-check-circle" style="font-size: 2rem; color: white;"></i>
                </div>
                <div>
                    <h5 class="mb-1" style="color: white; font-weight: 600;">
                        <i class="fas fa-check"></i> Success!
                    </h5>
                    <p class="mb-0" style="color: rgba(255,255,255,0.9); font-size: 1rem;">
                        ${message}
                    </p>
                </div>
            </div>
            <div class="mt-3">
                <button type="button" class="btn btn-light btn-sm" onclick="refreshPage()" style="border-radius: 20px; padding: 6px 16px; font-weight: 500;">
                    <i class="fas fa-sync-alt"></i> Refresh Page
                </button>
                <button type="button" class="btn btn-outline-light btn-sm ml-2" onclick="viewTdnSummary()" style="border-radius: 20px; padding: 6px 16px; font-weight: 500;">
                    <i class="fas fa-chart-bar"></i> View Summary
                </button>
            </div>
        </div>
    `;
    
    // Insert the alert at the top of the content area
    const contentArea = document.querySelector('.content');
    if (contentArea) {
        contentArea.insertAdjacentHTML('afterbegin', alertHTML);
        
        // Auto-scroll to the alert
        const alert = contentArea.querySelector('.alert-success');
        if (alert) {
            alert.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

// Function to show interactive error message
function showInteractiveError(message) {
    // Remove any existing alerts
    const existingAlerts = document.querySelectorAll('.alert-success, .alert-danger');
    existingAlerts.forEach(alert => alert.remove());
    
    // Create the interactive error alert
    const alertHTML = `
        <div class="alert alert-danger alert-dismissible fade show" style="border: none; border-radius: 12px; box-shadow: 0 4px 15px rgba(220, 53, 69, 0.3); background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%); color: white; margin-bottom: 20px;">
            <button type="button" class="close" data-dismiss="alert" style="color: white; opacity: 0.8; text-shadow: none;">
                <span style="font-size: 1.5rem;">&times;</span>
            </button>
            <div class="d-flex align-items-center">
                <div class="mr-3">
                    <i class="fas fa-exclamation-triangle" style="font-size: 2rem; color: white;"></i>
                </div>
                <div>
                    <h5 class="mb-1" style="color: white; font-weight: 600;">
                        <i class="fas fa-ban"></i> Error!
                    </h5>
                    <p class="mb-0" style="color: rgba(255,255,255,0.9); font-size: 1rem;">
                        ${message}
                    </p>
                </div>
            </div>
            <div class="mt-3">
                <button type="button" class="btn btn-light btn-sm" onclick="refreshPage()" style="border-radius: 20px; padding: 6px 16px; font-weight: 500;">
                    <i class="fas fa-sync-alt"></i> Try Again
                </button>
                <button type="button" class="btn btn-outline-light btn-sm ml-2" onclick="clearError()" style="border-radius: 20px; padding: 6px 16px; font-weight: 500;">
                    <i class="fas fa-times"></i> Dismiss
                </button>
            </div>
        </div>
    `;
    
    // Insert the alert at the top of the content area
    const contentArea = document.querySelector('.content');
    if (contentArea) {
        contentArea.insertAdjacentHTML('afterbegin', alertHTML);
        
        // Auto-scroll to the alert
        const alert = contentArea.querySelector('.alert-danger');
        if (alert) {
            alert.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }
}

</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
