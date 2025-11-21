<?php
/**
 * Revision Integration Helper
 * Provides easy integration with existing forms and operations
 */

require_once 'revision_functions.php';

class RevisionIntegration {
    private $revisionManager;
    
    public function __construct($pdo) {
        $this->revisionManager = new RevisionManager($pdo);
    }
    
    /**
     * Track property creation
     */
    public function trackPropertyCreate($propertyData) {
        return $this->revisionManager->trackRevision(
            'property',
            $propertyData['Property_ID'] ?? $propertyData['id'],
            'CREATE',
            null,
            $propertyData,
            'Property created'
        );
    }
    
    /**
     * Track property update
     */
    public function trackPropertyUpdate($propertyId, $oldData, $newData, $reason = null) {
        return $this->revisionManager->trackRevision(
            'property',
            $propertyId,
            'UPDATE',
            $oldData,
            $newData,
            $reason
        );
    }
    
    /**
     * Track property deletion
     */
    public function trackPropertyDelete($propertyId, $propertyData, $reason = null) {
        return $this->revisionManager->trackRevision(
            'property',
            $propertyId,
            'DELETE',
            $propertyData,
            null,
            $reason
        );
    }
    
    /**
     * Track owner creation
     */
    public function trackOwnerCreate($ownerData) {
        return $this->revisionManager->trackRevision(
            'owner',
            $ownerData['owner_id'] ?? $ownerData['id'],
            'CREATE',
            null,
            $ownerData,
            'Owner created'
        );
    }
    
    /**
     * Track owner update
     */
    public function trackOwnerUpdate($ownerId, $oldData, $newData, $reason = null) {
        return $this->revisionManager->trackRevision(
            'owner',
            $ownerId,
            'UPDATE',
            $oldData,
            $newData,
            $reason
        );
    }
    
    /**
     * Track owner deletion
     */
    public function trackOwnerDelete($ownerId, $ownerData, $reason = null) {
        return $this->revisionManager->trackRevision(
            'owner',
            $ownerId,
            'DELETE',
            $ownerData,
            null,
            $reason
        );
    }
    
    /**
     * Track assessment creation
     */
    public function trackAssessmentCreate($assessmentData) {
        return $this->revisionManager->trackRevision(
            'assessment',
            $assessmentData['id'],
            'CREATE',
            null,
            $assessmentData,
            'Assessment created'
        );
    }
    
    /**
     * Track assessment update
     */
    public function trackAssessmentUpdate($assessmentId, $oldData, $newData, $reason = null) {
        return $this->revisionManager->trackRevision(
            'assessment',
            $assessmentId,
            'UPDATE',
            $oldData,
            $newData,
            $reason
        );
    }
    
    /**
     * Track assessment deletion
     */
    public function trackAssessmentDelete($assessmentId, $assessmentData, $reason = null) {
        return $this->revisionManager->trackRevision(
            'assessment',
            $assessmentId,
            'DELETE',
            $assessmentData,
            null,
            $reason
        );
    }
    
    /**
     * Track pending registration update
     */
    public function trackRegistrationUpdate($registrationId, $oldData, $newData, $reason = null) {
        return $this->revisionManager->trackRevision(
            'pending_registrations',
            $registrationId,
            'UPDATE',
            $oldData,
            $newData,
            $reason
        );
    }
    
    /**
     * Track registration approval
     */
    public function trackRegistrationApproval($registrationId, $registrationData) {
        return $this->revisionManager->trackRevision(
            'pending_registrations',
            $registrationId,
            'UPDATE',
            $registrationData,
            array_merge($registrationData, ['status' => 'approved']),
            'Registration approved'
        );
    }
    
    /**
     * Track registration decline
     */
    public function trackRegistrationDecline($registrationId, $registrationData, $reason) {
        return $this->revisionManager->trackRevision(
            'pending_registrations',
            $registrationId,
            'UPDATE',
            $registrationData,
            array_merge($registrationData, ['status' => 'declined']),
            'Registration declined: ' . $reason
        );
    }
    
    /**
     * Get revision history for a record
     */
    public function getRecordHistory($tableName, $recordId) {
        return $this->revisionManager->getRevisionHistory($tableName, $recordId);
    }
    
    /**
     * Get revision history widget HTML
     */
    public function getRevisionHistoryWidget($tableName, $recordId, $showCount = 5) {
        $revisions = $this->getRecordHistory($tableName, $recordId);
        $recentRevisions = array_slice($revisions, 0, $showCount);
        
        if (empty($recentRevisions)) {
            return '<div class="alert alert-info"><i class="fas fa-info-circle"></i> No revision history available.</div>';
        }
        
        $html = '<div class="revision-history-widget">';
        $html .= '<h6><i class="fas fa-history"></i> Recent Changes</h6>';
        $html .= '<div class="list-group list-group-flush">';
        
        foreach ($recentRevisions as $revision) {
            $badgeClass = $revision['action_type'] === 'CREATE' ? 'success' : 
                         ($revision['action_type'] === 'UPDATE' ? 'warning' : 
                         ($revision['action_type'] === 'DELETE' ? 'danger' : 'info'));
            
            $html .= '<div class="list-group-item">';
            $html .= '<div class="d-flex justify-content-between align-items-start">';
            $html .= '<div>';
            $html .= '<span class="badge badge-' . $badgeClass . '">' . $revision['action_type'] . '</span> ';
            $html .= '<small class="text-muted">Rev #' . $revision['revision_number'] . '</small>';
            $html .= '<br><small class="text-muted">' . htmlspecialchars($revision['change_summary']) . '</small>';
            $html .= '</div>';
            $html .= '<small class="text-muted">' . date('M d, H:i', strtotime($revision['changed_at'])) . '</small>';
            $html .= '</div>';
            $html .= '</div>';
        }
        
        $html .= '</div>';
        $html .= '<div class="text-center mt-2">';
        $html .= '<a href="revision_history.php?table=' . $tableName . '&record_id=' . $recordId . '" class="btn btn-sm btn-outline-primary">';
        $html .= '<i class="fas fa-eye"></i> View Full History</a>';
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }
}

// Global helper functions
function trackPropertyChange($action, $propertyId, $oldData = null, $newData = null, $reason = null) {
    global $pdo;
    $integration = new RevisionIntegration($pdo);
    
    // Trim and normalize the action
    $action = trim(strtolower($action));
    
    switch ($action) {
        case 'create':
            return $integration->trackPropertyCreate($newData);
        case 'update':
            return $integration->trackPropertyUpdate($propertyId, $oldData, $newData, $reason);
        case 'delete':
            return $integration->trackPropertyDelete($propertyId, $oldData, $reason);
    }
    return false;
}

function trackOwnerChange($action, $ownerId, $oldData = null, $newData = null, $reason = null) {
    global $pdo;
    $integration = new RevisionIntegration($pdo);
    
    switch ($action) {
        case 'create':
            return $integration->trackOwnerCreate($newData);
        case 'update':
            return $integration->trackOwnerUpdate($ownerId, $oldData, $newData, $reason);
        case 'delete':
            return $integration->trackOwnerDelete($ownerId, $oldData, $reason);
    }
    return false;
}

function trackAssessmentChange($action, $assessmentId, $oldData = null, $newData = null, $reason = null) {
    global $pdo;
    $integration = new RevisionIntegration($pdo);
    
    switch ($action) {
        case 'create':
            return $integration->trackAssessmentCreate($newData);
        case 'update':
            return $integration->trackAssessmentUpdate($assessmentId, $oldData, $newData, $reason);
        case 'delete':
            return $integration->trackAssessmentDelete($assessmentId, $oldData, $reason);
    }
    return false;
}

function getRevisionWidget($tableName, $recordId, $showCount = 5) {
    global $pdo;
    $integration = new RevisionIntegration($pdo);
    return $integration->getRevisionHistoryWidget($tableName, $recordId, $showCount);
}
?>