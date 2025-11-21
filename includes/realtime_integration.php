<?php
/**
 * Real-time Integration Functions
 * Provides functions for triggering real-time updates
 */

/**
 * Trigger real-time update when revision is approved
 */
function triggerRevisionApprovedUpdate($revisionData) {
    // Log the update
    error_log("Real-time update: revision_approved - " . json_encode($revisionData));
    
    // Create update record in database for API polling
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            INSERT INTO realtime_updates (type, data, created_at) 
            VALUES ('revision_approved', ?, NOW())
        ");
        $stmt->execute([json_encode($revisionData)]);
    } catch (PDOException $e) {
        // Table might not exist, create it
        createRealtimeUpdatesTable($pdo);
        try {
            $stmt = $pdo->prepare("
                INSERT INTO realtime_updates (type, data, created_at) 
                VALUES ('revision_approved', ?, NOW())
            ");
            $stmt->execute([json_encode($revisionData)]);
        } catch (PDOException $e2) {
            error_log("Error creating realtime update: " . $e2->getMessage());
        }
    }
    
    // Send notification to property owner if they have an account
    if (!empty($revisionData['property_owner_id'])) {
        sendOwnerNotification($revisionData['property_owner_id'], $revisionData);
    }
}

/**
 * Create realtime_updates table if it doesn't exist
 */
function createRealtimeUpdatesTable($pdo) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS realtime_updates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                type VARCHAR(50) NOT NULL,
                data TEXT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                INDEX idx_type_created (type, created_at)
            )
        ");
    } catch (PDOException $e) {
        error_log("Error creating realtime_updates table: " . $e->getMessage());
    }
}

/**
 * Send notification to property owner
 */
function sendOwnerNotification($ownerId, $revisionData) {
    global $pdo;
    
    try {
        $title = "Property Revision Approved";
        $message = "Your property revision request has been approved and changes are now live.";
        
        if (!empty($revisionData['tdn'])) {
            $message .= " TDN: " . $revisionData['tdn'];
        }
        if (!empty($revisionData['pin'])) {
            $message .= " PIN: " . $revisionData['pin'];
        }
        
        // Check if notification already exists to prevent duplicates
        $check_stmt = $pdo->prepare("SELECT id FROM owner_notifications WHERE owner_id = ? AND reference_type = 'property_revision' AND reference_id = ?");
        $check_stmt->execute([$ownerId, $revisionData['revision_id'] ?? null]);
        
        if (!$check_stmt->fetch()) {
            $stmt = $pdo->prepare("
                INSERT INTO owner_notifications 
                (owner_id, type, title, message, reference_type, reference_id, created_at) 
                VALUES (?, 'success', ?, ?, 'property_revision', ?, NOW())
            ");
            $stmt->execute([
                $ownerId,
                $title,
                $message,
                $revisionData['revision_id'] ?? null
            ]);
        }
    } catch (PDOException $e) {
        error_log("Error sending owner notification: " . $e->getMessage());
    }
}

/**
 * Get recent real-time updates
 */
function getRecentRealtimeUpdates($limit = 10) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            SELECT * FROM realtime_updates 
            WHERE created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
            ORDER BY created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching realtime updates: " . $e->getMessage());
        return [];
    }
}

/**
 * Clean up old real-time updates
 */
function cleanupRealtimeUpdates() {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("
            DELETE FROM realtime_updates 
            WHERE created_at < DATE_SUB(NOW(), INTERVAL 24 HOUR)
        ");
        $stmt->execute();
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log("Error cleaning up realtime updates: " . $e->getMessage());
        return 0;
    }
}

/**
 * Broadcast update to all connected clients (WebSocket)
 */
function broadcastUpdate($type, $data) {
    // This would integrate with WebSocket server
    // For now, we'll just log it
    error_log("Broadcasting update: $type - " . json_encode($data));
    
    // In a real implementation, you would send this to your WebSocket server
    // Example: sendToWebSocketServer(['type' => $type, 'data' => $data]);
}

/**
 * Send update to specific owner
 */
function sendUpdateToOwner($ownerId, $type, $data) {
    // This would integrate with WebSocket server
    error_log("Sending update to owner $ownerId: $type - " . json_encode($data));
    
    // In a real implementation, you would send this to the specific owner's WebSocket connection
}
?>
