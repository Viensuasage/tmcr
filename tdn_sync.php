<?php
/**
 * TDN Synchronization System
 * Handles automatic synchronization of TDN changes across all related tables
 */

require 'db_connect.php';

class TDNSynchronizer {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Synchronize TDN changes across all related tables
     * @param string $old_tdn The old TDN number
     * @param string $new_tdn The new TDN number
     * @param int $changed_by User ID who made the change
     * @param string $reason Reason for the change
     * @return array Result with success status and affected records
     */
    public function synchronizeTdnChange($old_tdn, $new_tdn, $changed_by, $reason = 'TDN updated') {
        $result = [
            'success' => true,
            'affected_tables' => [],
            'errors' => []
        ];
        
        try {
            $this->pdo->beginTransaction();
            
            // 1. Update owner table
            $affected_owners = $this->updateOwnerTable($old_tdn, $new_tdn);
            if ($affected_owners > 0) {
                $result['affected_tables']['owner'] = $affected_owners;
            }
            
            // 2. Update property table
            $affected_properties = $this->updatePropertyTable($old_tdn, $new_tdn);
            if ($affected_properties > 0) {
                $result['affected_tables']['property'] = $affected_properties;
            }
            
            // 3. Update pending_registrations table
            $affected_pending = $this->updatePendingRegistrationsTable($old_tdn, $new_tdn);
            if ($affected_pending > 0) {
                $result['affected_tables']['pending_registrations'] = $affected_pending;
            }
            
            // 4. Update pending_revisions table (if it has TDN field)
            $affected_revisions = $this->updatePendingRevisionsTable($old_tdn, $new_tdn);
            if ($affected_revisions > 0) {
                $result['affected_tables']['pending_revisions'] = $affected_revisions;
            }
            
            // 5. Update assessment table (if it references TDN)
            $affected_assessments = $this->updateAssessmentTable($old_tdn, $new_tdn);
            if ($affected_assessments > 0) {
                $result['affected_tables']['assessment'] = $affected_assessments;
            }
            
            // 6. Log the synchronization
            $this->logSynchronization($old_tdn, $new_tdn, $changed_by, $reason, $result['affected_tables']);
            
            $this->pdo->commit();
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            $result['success'] = false;
            $result['errors'][] = $e->getMessage();
        }
        
        return $result;
    }
    
    /**
     * Update owner table with new TDN
     */
    private function updateOwnerTable($old_tdn, $new_tdn) {
        $stmt = $this->pdo->prepare("UPDATE owner SET TDN = ? WHERE TDN = ?");
        $stmt->execute([$new_tdn, $old_tdn]);
        return $stmt->rowCount();
    }
    
    /**
     * Update property table with new TDN
     */
    private function updatePropertyTable($old_tdn, $new_tdn) {
        $stmt = $this->pdo->prepare("UPDATE property SET TDN = ? WHERE TDN = ?");
        $stmt->execute([$new_tdn, $old_tdn]);
        return $stmt->rowCount();
    }
    
    /**
     * Update pending_registrations table with new TDN
     */
    private function updatePendingRegistrationsTable($old_tdn, $new_tdn) {
        $stmt = $this->pdo->prepare("UPDATE pending_registrations SET tdn = ? WHERE tdn = ?");
        $stmt->execute([$new_tdn, $old_tdn]);
        return $stmt->rowCount();
    }
    
    /**
     * Update pending_revisions table with new TDN (if TDN field exists)
     */
    private function updatePendingRevisionsTable($old_tdn, $new_tdn) {
        try {
            // Check if TDN column exists in pending_revisions table
            $check_column = $this->pdo->query("SHOW COLUMNS FROM pending_revisions LIKE 'tdn'");
            if ($check_column->rowCount() > 0) {
                $stmt = $this->pdo->prepare("UPDATE pending_revisions SET tdn = ? WHERE tdn = ?");
                $stmt->execute([$new_tdn, $old_tdn]);
                return $stmt->rowCount();
            }
        } catch (Exception $e) {
            // Column doesn't exist, skip
        }
        return 0;
    }
    
    /**
     * Update assessment table with new TDN (if TDN field exists)
     */
    private function updateAssessmentTable($old_tdn, $new_tdn) {
        try {
            // Check if TDN column exists in assessment table
            $check_column = $this->pdo->query("SHOW COLUMNS FROM assessment LIKE 'tdn'");
            if ($check_column->rowCount() > 0) {
                $stmt = $this->pdo->prepare("UPDATE assessment SET tdn = ? WHERE tdn = ?");
                $stmt->execute([$new_tdn, $old_tdn]);
                return $stmt->rowCount();
            }
        } catch (Exception $e) {
            // Column doesn't exist, skip
        }
        return 0;
    }
    
    /**
     * Log the synchronization activity
     */
    private function logSynchronization($old_tdn, $new_tdn, $changed_by, $reason, $affected_tables) {
        $stmt = $this->pdo->prepare("
            INSERT INTO tdn_sync_log (old_tdn, new_tdn, changed_by, reason, affected_tables, created_at) 
            VALUES (?, ?, ?, ?, ?, NOW())
        ");
        
        $affected_tables_json = json_encode($affected_tables);
        $stmt->execute([$old_tdn, $new_tdn, $changed_by, $reason, $affected_tables_json]);
    }
    
    /**
     * Get TDN usage statistics
     */
    public function getTdnUsageStats($tdn) {
        $stats = [];
        
        // Count in owner table
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM owner WHERE TDN = ?");
        $stmt->execute([$tdn]);
        $stats['owners'] = $stmt->fetchColumn();
        
        // Count in property table
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM property WHERE TDN = ?");
        $stmt->execute([$tdn]);
        $stats['properties'] = $stmt->fetchColumn();
        
        // Count in pending_registrations table
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM pending_registrations WHERE tdn = ?");
        $stmt->execute([$tdn]);
        $stats['pending_registrations'] = $stmt->fetchColumn();
        
        return $stats;
    }
    
    /**
     * Validate TDN format
     */
    public function validateTdnFormat($tdn) {
        return preg_match('/^\d{4}-\d{3}-\d{5}$/', $tdn);
    }
    
    /**
     * Check if TDN is already in use
     */
    public function isTdnInUse($tdn) {
        $stats = $this->getTdnUsageStats($tdn);
        return array_sum($stats) > 0;
    }
}

// Create sync log table if it doesn't exist
function createSyncLogTable($pdo) {
    $create_table = "
    CREATE TABLE IF NOT EXISTS `tdn_sync_log` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `old_tdn` varchar(50) NOT NULL,
        `new_tdn` varchar(50) NOT NULL,
        `changed_by` int(11) NOT NULL,
        `reason` text DEFAULT NULL,
        `affected_tables` json DEFAULT NULL,
        `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (`id`),
        KEY `old_tdn` (`old_tdn`),
        KEY `new_tdn` (`new_tdn`),
        KEY `changed_by` (`changed_by`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
    ";
    
    $pdo->exec($create_table);
}

// Initialize sync log table
if (isset($pdo)) {
    createSyncLogTable($pdo);
}

// API endpoint for AJAX calls
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    try {
        $synchronizer = new TDNSynchronizer($pdo);
        
        switch ($_POST['action']) {
            case 'sync_tdn':
                $old_tdn = $_POST['old_tdn'] ?? '';
                $new_tdn = $_POST['new_tdn'] ?? '';
                $changed_by = $_SESSION['user_id'] ?? 1;
                $reason = $_POST['reason'] ?? 'TDN synchronized';
                
                if (empty($old_tdn) || empty($new_tdn)) {
                    throw new Exception('Old and new TDN are required');
                }
                
                if (!$synchronizer->validateTdnFormat($new_tdn)) {
                    throw new Exception('Invalid TDN format. Must be YYYY-XXX-XXXXX');
                }
                
                $result = $synchronizer->synchronizeTdnChange($old_tdn, $new_tdn, $changed_by, $reason);
                echo json_encode($result);
                break;
                
            case 'check_tdn_usage':
                $tdn = $_POST['tdn'] ?? '';
                if (empty($tdn)) {
                    throw new Exception('TDN is required');
                }
                
                $stats = $synchronizer->getTdnUsageStats($tdn);
                $is_in_use = $synchronizer->isTdnInUse($tdn);
                
                echo json_encode([
                    'tdn' => $tdn,
                    'is_in_use' => $is_in_use,
                    'usage_stats' => $stats
                ]);
                break;
                
            default:
                throw new Exception('Invalid action');
        }
        
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    exit;
}
?>
