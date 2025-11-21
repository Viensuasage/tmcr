# Real-time Updates System

This document explains the real-time update system implemented for the TMCR & GIS property management system. When a revision is approved, the system automatically updates data across all relevant pages in real-time.

## System Overview

The real-time update system consists of several components:

1. **API Endpoint** (`realtime_updates_api.php`) - Provides data for polling-based updates
2. **JavaScript Module** (`js/realtime_updates.js`) - Handles client-side updates
3. **WebSocket Client** (`js/websocket_client.js`) - Provides instant updates via WebSocket
4. **Integration Functions** (`includes/realtime_integration.php`) - Server-side integration
5. **Test Page** (`test_realtime_updates.php`) - Demonstrates the system

## How It Works

### 1. Revision Approval Process

When a revision is approved in `pending_revisions.php`:

1. The revision data is updated in the database
2. `triggerRevisionApprovedUpdate()` is called
3. A real-time update record is created
4. Owner notifications are sent
5. WebSocket broadcast is triggered (if WebSocket server is running)

### 2. Real-time Updates

The system uses two methods for real-time updates:

#### Polling Method (Default)
- Pages poll the API every 10-15 seconds
- Checks for recent revision approvals
- Updates the page content automatically
- Shows notifications to users

#### WebSocket Method (Optional)
- Provides instant updates
- Requires WebSocket server running
- More efficient for real-time communication
- Falls back to polling if WebSocket unavailable

### 3. Page Updates

When a revision is approved, the following pages are updated:

- **Owner Properties** (`owner_properties.php`) - Refreshes property list
- **Owner Management** (`owner_management.php`) - Shows refresh prompt
- **Property Management** (`property_management.php`) - Shows refresh prompt
- **Pending Revisions** (`pending_revisions.php`) - Auto-refreshes

## Implementation Details

### API Endpoints

The `realtime_updates_api.php` provides these endpoints:

- `check_revision_updates` - Get recent revision approvals
- `get_owner_properties` - Get updated owner properties
- `get_property_details` - Get updated property details
- `get_owner_summary` - Get updated owner summary
- `get_system_updates` - Get all recent system updates

### JavaScript Integration

Each page includes the real-time updates system:

```javascript
// Initialize real-time updates
window.realtimeUpdates = new RealtimeUpdates({
    ownerId: ownerId,
    enabled: true,
    updateInterval: 10000 // 10 seconds
});

// Handle updates
window.realtimeUpdates.onUpdate((type, data) => {
    if (type === 'revision_approved') {
        // Handle revision approval
        console.log('Revision approved:', data);
    }
});
```

### Database Schema

The system creates a `realtime_updates` table:

```sql
CREATE TABLE realtime_updates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type VARCHAR(50) NOT NULL,
    data TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_type_created (type, created_at)
);
```

## Setup Instructions

### 1. Basic Setup (Polling Only)

1. Include the real-time updates script in your pages:
```html
<script src="js/realtime_updates.js"></script>
```

2. Set the owner ID for the page:
```javascript
window.ownerId = <?php echo $owner_id; ?>;
```

3. The system will automatically start polling for updates.

### 2. WebSocket Setup (Optional)

1. Install Ratchet for WebSocket support:
```bash
composer require cboden/ratchet
```

2. Start the WebSocket server:
```bash
php websocket_notifications.php
```

3. The system will automatically use WebSocket if available, falling back to polling.

## Configuration Options

### RealtimeUpdates Class Options

```javascript
new RealtimeUpdates({
    apiEndpoint: 'realtime_updates_api.php',  // API endpoint URL
    updateInterval: 10000,                    // Polling interval (ms)
    ownerId: null,                            // Owner ID for filtering
    propertyId: null,                         // Property ID for filtering
    enabled: true                             // Enable/disable updates
});
```

### WebSocket Client Options

```javascript
new WebSocketClient({
    url: 'ws://localhost:8080',               // WebSocket server URL
    ownerId: null,                            // Owner ID for filtering
    reconnectInterval: 5000,                  // Reconnection interval (ms)
    maxReconnectAttempts: 10                  // Max reconnection attempts
});
```

## Testing

Use the test page to verify the system:

1. Navigate to `test_realtime_updates.php`
2. Click "Create Test Update" to simulate a revision approval
3. Click "Test Real-time Update" to test notifications
4. Monitor the "Live Updates" section for real-time updates

## Troubleshooting

### Common Issues

1. **Updates not appearing**
   - Check browser console for JavaScript errors
   - Verify API endpoint is accessible
   - Check database connection

2. **WebSocket not connecting**
   - Ensure WebSocket server is running
   - Check firewall settings
   - Verify WebSocket URL is correct

3. **Performance issues**
   - Increase polling interval
   - Implement WebSocket for better performance
   - Clean up old update records

### Debug Mode

Enable debug logging by adding to your JavaScript:

```javascript
window.realtimeUpdates = new RealtimeUpdates({
    debug: true,  // Enable debug logging
    // ... other options
});
```

## Security Considerations

1. **API Access Control**
   - The API checks for valid sessions
   - Owner data is filtered by owner ID
   - Admin access required for system updates

2. **WebSocket Security**
   - Implement authentication for WebSocket connections
   - Use WSS (secure WebSocket) in production
   - Validate all incoming messages

3. **Data Privacy**
   - Only send necessary data in updates
   - Implement proper access controls
   - Log all update activities

## Performance Optimization

1. **Database Optimization**
   - Index the `realtime_updates` table
   - Clean up old records regularly
   - Use connection pooling

2. **Client-side Optimization**
   - Debounce update calls
   - Implement efficient DOM updates
   - Use request batching

3. **Server-side Optimization**
   - Cache frequently accessed data
   - Use efficient database queries
   - Implement rate limiting

## Future Enhancements

1. **Push Notifications**
   - Browser push notifications
   - Mobile app notifications
   - Email notifications

2. **Advanced Features**
   - Real-time collaboration
   - Live cursors
   - Conflict resolution

3. **Analytics**
   - Update tracking
   - Performance metrics
   - User behavior analysis

## Support

For issues or questions about the real-time update system:

1. Check the browser console for errors
2. Review the test page for functionality
3. Check server logs for API errors
4. Verify database connectivity

The system is designed to be robust and fallback gracefully when components are unavailable.
