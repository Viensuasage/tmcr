<?php
/**
 * Revision History Functions for TMCR & GIS System
 * Handles tracking, storing, and retrieving revision data
 */

require_once 'db_connect.php';

class RevisionManager {
    private $pdo;
    
    public function __construct($pdo) {
        if (!$pdo) {
            throw new Exception("Database connection is required but not provided.");
        }
        $this->pdo = $pdo;
    }
    
    /**
     * Get barangay name from code
     */
    private function getBarangayName($code) {
        $barangayMapping = [
            '0001' => 'POBLACION',
            '0002' => 'ABUANAN',
            '0003' => 'ALIANZA',
            '0004' => 'ATIPULUAN',
            '0005' => 'BACONG-MONTILLA',
            '0006' => 'BAGROY',
            '0007' => 'BALINGASAG',
            '0008' => 'BINUBUHAN',
            '0009' => 'BUSAY',
            '0010' => 'CALUMANGAN',
            '0011' => 'CARIDAD',
            '0012' => 'DULAO',
            '0013' => 'ILIJAN',
            '0014' => 'LAG-ASAN',
            '0015' => 'MA-AO BO',
            '0016' => 'DON JORGE L. ARANETA',
            '0017' => 'MAILUM',
            '0018' => 'MALINGIN',
            '0019' => 'NAPOLES',
            '0020' => 'PACOL',
            '0021' => 'SAGASA',
            '0022' => 'SAMPNIT',
            '0023' => 'TABUNAN',
            '0024' => 'TALOC',
            '5004' => 'KIAMBING'
        ];
        
        return $barangayMapping[$code] ?? $code;
    }
    
    /**
     * Format field values for display
     */
    private function formatFieldValue($field, $value) {
        if ($value === null || $value === '') {
            return $value;
        }
        
        // Handle barangay code to name conversion
        if (strtolower($field) === 'barangay') {
            // Check if it's a PIN format like "144-01-0001-28-929"
            if (strpos($value, '-') !== false) {
                $pinParts = explode('-', $value);
                if (count($pinParts) >= 3 && strlen($pinParts[2]) === 4) {
                    $barangayCode = $pinParts[2]; // Third part is the barangay code
                    return $this->getBarangayName($barangayCode);
                }
            }
            // Check if it's a numeric code like "128005004"
            elseif (is_numeric($value) && strlen($value) >= 4) {
                if (strlen($value) >= 6) {
                    $barangayCode = substr($value, -4);
                    return $this->getBarangayName($barangayCode);
                }
            }
        }
        
        return $value;
    }
    
    /**
     * Track a revision for a record
     */
    public function trackRevision($tableName, $recordId, $actionType, $oldData = null, $newData = null, $reason = null) {
        try {
            // Check if tracking is enabled for this table
            if (!$this->isTrackingEnabled($tableName)) {
                return false;
            }
            
            // Get current revision number (using id instead of revision_number)
            $revisionNumber = $this->getNextRevisionNumber($tableName, $recordId);
            
            // Get user information
            $userId = $_SESSION['user_id'] ?? null;
            $userName = $_SESSION['full_name'] ?? $_SESSION['name'] ?? 'System';
            
            // Identify changed fields
            $changedFields = $this->getChangedFields($oldData, $newData, $tableName);
            
            // Generate change summary
            $changeSummary = $this->generateChangeSummary($actionType, $changedFields, $oldData, $newData);
            
            // Mark previous revisions as not current
            if ($actionType !== 'DELETE') {
                $this->markPreviousRevisionsAsNotCurrent($tableName, $recordId);
            }
            
            // Insert new revision
            $stmt = $this->pdo->prepare("
                INSERT INTO revision_history 
                (table_name, record_id, action_type, old_data, new_data, 
                 change_summary, changed_by, changed_by_name, reason, is_current)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $result = $stmt->execute([
                $tableName,
                $recordId,
                $actionType,
                $oldData ? json_encode($oldData) : null,
                $newData ? json_encode($newData) : null,
                $changeSummary,
                $userId,
                $userName,
                $reason,
                $actionType !== 'DELETE'
            ]);
            
            // Clean up old revisions if needed
            $this->cleanupOldRevisions($tableName, $recordId);
            
            return $result;
            
        } catch (PDOException $e) {
            error_log("Revision tracking PDO error: " . $e->getMessage());
            error_log("Revision tracking PDO error code: " . $e->getCode());
            error_log("Revision tracking PDO error info: " . print_r($e->errorInfo, true));
            return false;
        } catch (Exception $e) {
            error_log("Revision tracking general error: " . $e->getMessage());
            error_log("Revision tracking general error trace: " . $e->getTraceAsString());
            return false;
        }
    }
    
    /**
     * Get revision history for a record
     */
    public function getRevisionHistory($tableName, $recordId, $limit = 50) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT rh.*
                FROM revision_history rh
                WHERE rh.table_name = ? AND rh.record_id = ?
                ORDER BY rh.changed_at DESC
                LIMIT ?
            ");
            
            $stmt->execute([$tableName, $recordId, $limit]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error fetching revision history: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get all recent revisions across all tables
     */
    public function getAllRecentRevisions($limit = 50, $offset = 0) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT rh.*
                FROM revision_history rh
                ORDER BY rh.changed_at DESC
                LIMIT " . (int)$offset . ", " . (int)$limit
            );
            
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error fetching all recent revisions: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Search revisions with advanced filters
     */
    public function searchRevisions($tableName = '', $recordId = '', $actionType = '', $changedBy = '', $dateFrom = '', $dateTo = '', $keyword = '', $limit = 100) {
        try {
            $whereConditions = [];
            $params = [];
            
            // Build WHERE conditions based on filters
            if (!empty($tableName)) {
                $whereConditions[] = "rh.table_name = ?";
                $params[] = $tableName;
            }
            
            if (!empty($recordId)) {
                $whereConditions[] = "rh.record_id = ?";
                $params[] = $recordId;
            }
            
            if (!empty($actionType)) {
                $whereConditions[] = "rh.action_type = ?";
                $params[] = $actionType;
            }
            
            if (!empty($changedBy)) {
                $whereConditions[] = "rh.changed_by_name LIKE ?";
                $params[] = '%' . $changedBy . '%';
            }
            
            if (!empty($dateFrom)) {
                $whereConditions[] = "DATE(rh.changed_at) >= ?";
                $params[] = $dateFrom;
            }
            
            if (!empty($dateTo)) {
                $whereConditions[] = "DATE(rh.changed_at) <= ?";
                $params[] = $dateTo;
            }
            
            if (!empty($keyword)) {
                $whereConditions[] = "(rh.change_summary LIKE ? OR rh.reason LIKE ?)";
                $params[] = '%' . $keyword . '%';
                $params[] = '%' . $keyword . '%';
            }
            
            // Build the query
            $sql = "SELECT rh.* FROM revision_history rh";
            
            if (!empty($whereConditions)) {
                $sql .= " WHERE " . implode(" AND ", $whereConditions);
            }
            
            $sql .= " ORDER BY rh.changed_at DESC LIMIT " . (int)$limit;
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error searching revisions: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get specific revision data
     */
    public function getRevisionData($revisionId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM revision_history WHERE id = ?
            ");
            $stmt->execute([$revisionId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error fetching revision data: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Compare two revisions
     */
    public function compareRevisions($revisionId1, $revisionId2) {
        try {
            $revision1 = $this->getRevisionData($revisionId1);
            $revision2 = $this->getRevisionData($revisionId2);
            
            if (!$revision1 || !$revision2) {
                return null;
            }
            
            $oldData = json_decode($revision1['new_data'], true);
            $newData = json_decode($revision2['new_data'], true);
            
            return [
                'from_revision' => $revision1,
                'to_revision' => $revision2,
                'changes' => $this->getDetailedChanges($oldData, $newData),
                'summary' => $this->generateComparisonSummary($oldData, $newData)
            ];
            
        } catch (Exception $e) {
            error_log("Error comparing revisions: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Restore a record to a previous revision
     */
    public function restoreToRevision($revisionId, $reason = null) {
        try {
            $revision = $this->getRevisionData($revisionId);
            if (!$revision) {
                return false;
            }
            
            $tableName = $revision['table_name'];
            $recordId = $revision['record_id'];
            $revisionData = json_decode($revision['new_data'], true);
            
            // Get current data before restoration
            $currentData = $this->getCurrentRecordData($tableName, $recordId);
            
            // Update the record with revision data
            $updateResult = $this->updateRecordFromRevision($tableName, $recordId, $revisionData);
            
            if ($updateResult) {
                // Track the restoration as a new revision
                $this->trackRevision(
                    $tableName, 
                    $recordId, 
                    'RESTORE', 
                    $currentData, 
                    $revisionData, 
                    $reason ?: "Restored to revision #{$revision['revision_number']}"
                );
                return true;
            }
            
            return false;
            
        } catch (Exception $e) {
            error_log("Error restoring revision: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Add comment to a revision
     */
    public function addRevisionComment($revisionId, $comment) {
        try {
            $userId = $_SESSION['user_id'] ?? null;
            $userName = $_SESSION['full_name'] ?? $_SESSION['name'] ?? 'System';
            
            $stmt = $this->pdo->prepare("
                INSERT INTO revision_comments (revision_id, comment, commented_by, commented_by_name)
                VALUES (?, ?, ?, ?)
            ");
            
            return $stmt->execute([$revisionId, $comment, $userId, $userName]);
            
        } catch (PDOException $e) {
            error_log("Error adding revision comment: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get statistics for revision tracking
     */
    public function getRevisionStats($tableName = null, $dateFrom = null, $dateTo = null) {
        try {
            $whereClause = "WHERE 1=1";
            $params = [];
            
            if ($tableName) {
                $whereClause .= " AND table_name = ?";
                $params[] = $tableName;
            }
            
            if ($dateFrom) {
                $whereClause .= " AND changed_at >= ?";
                $params[] = $dateFrom;
            }
            
            if ($dateTo) {
                $whereClause .= " AND changed_at <= ?";
                $params[] = $dateTo;
            }
            
            $stmt = $this->pdo->prepare("
                SELECT 
                    table_name,
                    action_type,
                    COUNT(*) as count,
                    COUNT(DISTINCT record_id) as unique_records,
                    MAX(changed_at) as last_change
                FROM revision_history 
                $whereClause
                GROUP BY table_name, action_type
                ORDER BY table_name, action_type
            ");
            
            $stmt->execute($params);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
            
        } catch (PDOException $e) {
            error_log("Error fetching revision stats: " . $e->getMessage());
            return [];
        }
    }
    
    // Private helper methods
    
    private function isTrackingEnabled($tableName) {
        // For now, enable tracking for all tables
        return true;
    }
    
    private function getNextRevisionNumber($tableName, $recordId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT COALESCE(MAX(id), 0) + 1 as next_revision
                FROM revision_history 
                WHERE table_name = ? AND record_id = ?
            ");
            $stmt->execute([$tableName, $recordId]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result['next_revision'];
        } catch (PDOException $e) {
            return 1;
        }
    }
    
    private function getChangedFields($oldData, $newData, $tableName) {
        if (!$oldData || !$newData) {
            return [];
        }
        
        $excludedFields = $this->getExcludedFields($tableName);
        $changedFields = [];
        
        foreach ($newData as $field => $newValue) {
            if (in_array($field, $excludedFields)) {
                continue;
            }
            
            $oldValue = $oldData[$field] ?? null;
            if ($oldValue !== $newValue) {
                $changedFields[] = [
                    'field' => $field,
                    'old_value' => $oldValue,
                    'new_value' => $newValue
                ];
            }
        }
        
        return $changedFields;
    }
    
    private function getExcludedFields($tableName) {
        try {
            // Check if exclude_fields column exists
            $stmt = $this->pdo->prepare("SHOW COLUMNS FROM revision_settings LIKE 'exclude_fields'");
            $stmt->execute();
            if ($stmt->rowCount() == 0) {
                // Column doesn't exist, return empty array
                return [];
            }
            
            $stmt = $this->pdo->prepare("
                SELECT exclude_fields FROM revision_settings WHERE table_name = ?
            ");
            $stmt->execute([$tableName]);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return $result ? json_decode($result['exclude_fields'], true) : [];
        } catch (PDOException $e) {
            error_log("DEBUG: getExcludedFields error: " . $e->getMessage());
            return [];
        }
    }
    
    private function generateChangeSummary($actionType, $changedFields, $oldData, $newData) {
        $summary = [];
        
        switch ($actionType) {
            case 'CREATE':
                $summary[] = "Record created";
                break;
            case 'UPDATE':
                // Filter out technical IDs and map to user-friendly names
                $userFriendlyFields = [];
                $fieldMapping = [
                    'Property_ID' => 'Property ID',
                    'owner_id' => 'Owner ID',
                    'Property_Identification_No' => 'Property PIN',
                    'Actual_Use' => 'Actual Use',
                    'Area' => 'Area',
                    'Lot_No' => 'Lot Number',
                    'Barangay' => 'Barangay',
                    'Street_Address' => 'Street Address',
                    'PIN' => 'PIN',
                    'Title_No' => 'Title Number',
                    'Fname' => 'First Name',
                    'Mname' => 'Middle Name',
                    'Lname' => 'Last Name',
                    'Classification' => 'Classification',
                    'Kind_of_Property' => 'Property Kind',
                    'Unit_Value' => 'Unit Value',
                    'Contact' => 'Contact Information',
                    'Address' => 'Address',
                    'TDN' => 'TDN'
                ];
                
                foreach ($changedFields as $field) {
                    $fieldName = $field['field'];
                    
                    // Skip technical IDs and fields that users don't need to see
                    if (in_array($fieldName, ['Property_ID', 'owner_id', 'Property_Identification_No'])) {
                        continue;
                    }
                    
                    // Use user-friendly name if available, otherwise use original
                    $displayName = $fieldMapping[$fieldName] ?? $fieldName;
                    $userFriendlyFields[] = $displayName;
                }
                
                if (!empty($userFriendlyFields)) {
                    $summary[] = "Updated " . count($userFriendlyFields) . " field(s): " . 
                               implode(', ', $userFriendlyFields);
                } else {
                    $summary[] = "Property information updated";
                }
                break;
            case 'DELETE':
                $summary[] = "Record deleted";
                break;
            case 'RESTORE':
                $summary[] = "Record restored to previous state";
                break;
        }
        
        return implode('; ', $summary);
    }
    
    private function markPreviousRevisionsAsNotCurrent($tableName, $recordId) {
        try {
            $stmt = $this->pdo->prepare("
                UPDATE revision_history 
                SET is_current = FALSE 
                WHERE table_name = ? AND record_id = ? AND is_current = TRUE
            ");
            $stmt->execute([$tableName, $recordId]);
        } catch (PDOException $e) {
            error_log("Error marking revisions as not current: " . $e->getMessage());
        }
    }
    
    private function cleanupOldRevisions($tableName, $recordId) {
        try {
            // For now, keep last 50 revisions
            $maxRevisions = 50;
            
            $stmt = $this->pdo->prepare("
                DELETE FROM revision_history 
                WHERE table_name = ? AND record_id = ? AND id NOT IN (
                    SELECT id FROM (
                        SELECT id FROM revision_history 
                        WHERE table_name = ? AND record_id = ? 
                        ORDER BY changed_at DESC 
                        LIMIT " . (int)$maxRevisions . "
                    ) as keep_revisions
                )
            ");
            $stmt->execute([$tableName, $recordId, $tableName, $recordId]);
        } catch (PDOException $e) {
            error_log("Error cleaning up old revisions: " . $e->getMessage());
        }
    }
    
    private function getDetailedChanges($oldData, $newData) {
        $changes = [];
        
        // Fields to exclude from revision history
        $excludedFields = ['survey_no', 'Survey_No', 'survey_number', 'Survey_Number'];
        
        // Get all unique fields from both old and new data
        $allFields = array_unique(array_merge(array_keys($oldData ?: []), array_keys($newData ?: [])));
        
        foreach ($allFields as $field) {
            // Skip excluded fields
            if (in_array($field, $excludedFields)) {
                continue;
            }
            
            $oldValue = $oldData[$field] ?? null;
            $newValue = $newData[$field] ?? null;
            
            // Format values for display
            $formattedOldValue = $this->formatFieldValue($field, $oldValue);
            $formattedNewValue = $this->formatFieldValue($field, $newValue);
            
            // Only include changes where values are actually different
            if ($formattedOldValue !== $formattedNewValue) {
                $changes[] = [
                    'field' => $field,
                    'old_value' => $formattedOldValue,
                    'new_value' => $formattedNewValue,
                    'change_type' => $this->getChangeType($formattedOldValue, $formattedNewValue)
                ];
            }
        }
        
        return $changes;
    }
    
    private function getChangeType($oldValue, $newValue) {
        if ($oldValue === null) return 'ADDED';
        if ($newValue === null) return 'REMOVED';
        return 'MODIFIED';
    }
    
    private function generateComparisonSummary($oldData, $newData) {
        $changes = $this->getDetailedChanges($oldData, $newData);
        $summary = [];
        
        foreach (['ADDED', 'MODIFIED', 'REMOVED'] as $type) {
            $typeChanges = array_filter($changes, function($change) use ($type) {
                return $change['change_type'] === $type;
            });
            
            if (!empty($typeChanges)) {
                $summary[] = ucfirst(strtolower($type)) . ": " . 
                           implode(', ', array_column($typeChanges, 'field'));
            }
        }
        
        return implode('; ', $summary);
    }
    
    private function getCurrentRecordData($tableName, $recordId) {
        try {
            $stmt = $this->pdo->prepare("SELECT * FROM {$tableName} WHERE id = ?");
            $stmt->execute([$recordId]);
            return $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return null;
        }
    }
    
    private function updateRecordFromRevision($tableName, $recordId, $revisionData) {
        try {
            $fields = array_keys($revisionData);
            $setClause = implode(' = ?, ', $fields) . ' = ?';
            
            $stmt = $this->pdo->prepare("
                UPDATE {$tableName} 
                SET {$setClause} 
                WHERE id = ?
            ");
            
            $values = array_values($revisionData);
            $values[] = $recordId;
            
            return $stmt->execute($values);
        } catch (PDOException $e) {
            error_log("Error updating record from revision: " . $e->getMessage());
            return false;
        }
    }
}

// Global function to easily track revisions
function trackRevision($tableName, $recordId, $actionType, $oldData = null, $newData = null, $reason = null) {
    global $pdo;
    $revisionManager = new RevisionManager($pdo);
    return $revisionManager->trackRevision($tableName, $recordId, $actionType, $oldData, $newData, $reason);
}

// Global function to get revision history
function getRevisionHistory($tableName, $recordId, $limit = 50) {
    global $pdo;
    $revisionManager = new RevisionManager($pdo);
    return $revisionManager->getRevisionHistory($tableName, $recordId, $limit);
}
?>
