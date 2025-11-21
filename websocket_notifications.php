<?php
/**
 * Simple Real-time Notifications System
 * Alternative to WebSocket - uses AJAX polling for real-time updates
 */

// Include database connection
require_once 'db_connect.php';

// Simple notification system using database polling
class SimpleNotificationSystem {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    /**
     * Create a notification for a user
     */
    public function createNotification($userId, $title, $message, $type = 'info') {
        try {
            $stmt = $this->pdo->prepare("
                INSERT INTO notifications (user_id, title, message, type, created_at, is_read) 
                VALUES (?, ?, ?, ?, NOW(), 0)
            ");
            return $stmt->execute([$userId, $title, $message, $type]);
        } catch (Exception $e) {
            error_log("Notification creation failed: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get unread notifications for a user
     */
    public function getUnreadNotifications($userId) {
        try {
            $stmt = $this->pdo->prepare("
                SELECT * FROM notifications 
                WHERE user_id = ? AND is_read = 0 
                ORDER BY created_at DESC
            ");
            $stmt->execute([$userId]);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Failed to get notifications: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Mark notifications as read
     */
    public function markAsRead($notificationIds) {
        if (empty($notificationIds)) return false;
        
        try {
            $placeholders = str_repeat('?,', count($notificationIds) - 1) . '?';
            $stmt = $this->pdo->prepare("
                UPDATE notifications 
                SET is_read = 1, read_at = NOW() 
                WHERE id IN ($placeholders)
            ");
            return $stmt->execute($notificationIds);
        } catch (Exception $e) {
            error_log("Failed to mark notifications as read: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Notify property owner about revision approval
     */
    public function notifyRevisionApproved($ownerId, $propertyId, $revisionId) {
        $title = "Property Revision Approved";
        $message = "Your property revision has been approved and is now active.";
        
        return $this->createNotification($ownerId, $title, $message, 'success');
    }
    
    /**
     * Notify admin about new revision submission
     */
    public function notifyNewRevision($adminId, $ownerId, $propertyId) {
        $title = "New Revision Submitted";
        $message = "A new property revision has been submitted and requires your review.";
        
        return $this->createNotification($adminId, $title, $message, 'warning');
    }
}

// API endpoints for AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    
    if (!isset($pdo)) {
        echo json_encode(['error' => 'Database connection failed']);
        exit;
    }
    
    $notificationSystem = new SimpleNotificationSystem($pdo);
    $action = $_POST['action'] ?? '';
    $userId = $_SESSION['user_id'] ?? null;
    
    switch ($action) {
        case 'get_notifications':
            if ($userId) {
                $notifications = $notificationSystem->getUnreadNotifications($userId);
                echo json_encode(['success' => true, 'notifications' => $notifications]);
            } else {
                echo json_encode(['error' => 'User not logged in']);
            }
            break;
            
        case 'mark_read':
            $notificationIds = $_POST['notification_ids'] ?? [];
            if ($userId && !empty($notificationIds)) {
                $success = $notificationSystem->markAsRead($notificationIds);
                echo json_encode(['success' => $success]);
            } else {
                echo json_encode(['error' => 'Invalid request']);
            }
            break;
            
        case 'create_notification':
            if ($userId) {
                $title = $_POST['title'] ?? '';
                $message = $_POST['message'] ?? '';
                $type = $_POST['type'] ?? 'info';
                
                $success = $notificationSystem->createNotification($userId, $title, $message, $type);
                echo json_encode(['success' => $success]);
            } else {
                echo json_encode(['error' => 'User not logged in']);
            }
            break;
            
        default:
            echo json_encode(['error' => 'Invalid action']);
    }
    exit;
}

// Create notifications table if it doesn't exist
if (isset($pdo)) {
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS notifications (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                message TEXT NOT NULL,
                type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
                is_read BOOLEAN DEFAULT FALSE,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                read_at TIMESTAMP NULL,
                INDEX idx_user_unread (user_id, is_read),
                INDEX idx_created (created_at)
            )
        ");
    } catch (Exception $e) {
        error_log("Failed to create notifications table: " . $e->getMessage());
    }
}
?>
