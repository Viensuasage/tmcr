# Real-time Update System Flow

## Complete Flow Diagram

```
┌─────────────────────────────────────────────────────────────────────────────────┐
│                           REVISION APPROVAL FLOW                                │
└─────────────────────────────────────────────────────────────────────────────────┘

1. ADMIN APPROVES REVISION
   ┌─────────────────┐
   │ pending_revisions.php │
   │ (Admin clicks "Approve") │
   └─────────┬───────┘
             │
             ▼
2. DATABASE TRANSACTIONS
   ┌─────────────────────────────────────────────────────────────────┐
   │ • Update property table with new values                        │
   │ • Update assessment table with new unit_value                  │
   │ • Update owner table with new owner information                │
   │ • Update pending_registrations table                           │
   │ • Track changes in revision_history                            │
   └─────────────────┬───────────────────────────────────────────────┘
                     │
                     ▼
3. TRIGGER REAL-TIME UPDATE
   ┌─────────────────────────────────────────────────────────────────┐
   │ triggerRevisionApprovedUpdate()                                │
   │ • Create realtime_updates record                               │
   │ • Send owner notification                                      │
   │ • Log update activity                                          │
   └─────────────────┬───────────────────────────────────────────────┘
                     │
                     ▼
4. BROADCAST TO ALL SYSTEMS
   ┌─────────────────────────────────────────────────────────────────┐
   │ • WebSocket broadcast (if server running)                      │
   │ • API polling triggers                                         │
   │ • Database update records created                              │
   └─────────────────┬───────────────────────────────────────────────┘
                     │
                     ▼
5. CLIENT-SIDE UPDATES
   ┌─────────────────────────────────────────────────────────────────┐
   │ Real-time Updates JavaScript Module                            │
   │ • Polls API every 10-15 seconds                               │
   │ • WebSocket receives instant updates                          │
   │ • Triggers page-specific updates                              │
   └─────────────────┬───────────────────────────────────────────────┘
                     │
                     ▼
6. PAGE-SPECIFIC UPDATES
   ┌─────────────────────────────────────────────────────────────────┐
   │ OWNER PROPERTIES PAGE          │ OWNER MANAGEMENT PAGE          │
   │ • Refreshes property list      │ • Shows refresh prompt         │
   │ • Updates statistics           │ • Notifies of data changes     │
   │ • Shows success notification   │ • Provides refresh button      │
   │                                │                                │
   │ PROPERTY MANAGEMENT PAGE       │ PENDING REVISIONS PAGE         │
   │ • Shows refresh prompt         │ • Auto-refreshes page          │
   │ • Notifies of data changes     │ • Updates revision status      │
   │ • Provides refresh button      │ • Removes approved revision    │
   └─────────────────────────────────────────────────────────────────┘
```

## Detailed Step-by-Step Flow

### Step 1: Revision Approval
```
Admin clicks "Approve" button
    ↓
pending_revisions.php processes POST request
    ↓
Validates revision data and permissions
    ↓
Starts database transaction
```

### Step 2: Database Updates
```
Update property table:
    - Classification = new_classification
    - Kind_of_Property = new_property_kind
    ↓
Update assessment table:
    - unit_value = new_unit_value
    ↓
Update owner table:
    - Name, address, contact = new values
    ↓
Update pending_registrations table:
    - Sync approved data
    ↓
Track in revision_history:
    - Log all changes made
```

### Step 3: Real-time Trigger
```
triggerRevisionApprovedUpdate() called
    ↓
Create realtime_updates record:
    - type: 'revision_approved'
    - data: revision details
    - timestamp: current time
    ↓
Send owner notification:
    - Create owner_notifications record
    - Title: "Property Revision Approved"
    - Message: Details of changes
    ↓
Broadcast to WebSocket (if running):
    - Send to all connected clients
    - Send to specific owner if connected
```

### Step 4: Client Detection
```
JavaScript polling (every 10-15 seconds):
    ↓
Fetch from realtime_updates_api.php
    ↓
Check for recent 'revision_approved' updates
    ↓
Process updates and trigger callbacks
    ↓
OR
    ↓
WebSocket receives instant update:
    ↓
Parse message and trigger callbacks
    ↓
Show notifications to user
```

### Step 5: Page Updates
```
OWNER PROPERTIES PAGE:
    ↓
Detect revision_approved update
    ↓
Fetch updated properties via API
    ↓
Refresh properties table
    ↓
Update statistics cards
    ↓
Show success notification

OWNER MANAGEMENT PAGE:
    ↓
Detect revision_approved update
    ↓
Show refresh prompt
    ↓
Display notification
    ↓
Provide refresh button

PROPERTY MANAGEMENT PAGE:
    ↓
Detect revision_approved update
    ↓
Show refresh prompt
    ↓
Display notification
    ↓
Provide refresh button

PENDING REVISIONS PAGE:
    ↓
Detect revision_approved update
    ↓
Auto-refresh page (2 second delay)
    ↓
Remove approved revision from list
    ↓
Show updated status
```

## API Endpoints Flow

```
Client Request → realtime_updates_api.php
    ↓
Check action parameter:
    ↓
'check_revision_updates':
    - Query realtime_updates table
    - Return recent updates
    ↓
'get_owner_properties':
    - Query pending_registrations
    - Return updated properties
    ↓
'get_property_details':
    - Query property + assessment
    - Return updated property data
    ↓
'get_owner_summary':
    - Query owner + properties
    - Return updated owner data
    ↓
Return JSON response
```

## WebSocket Flow (Optional)

```
WebSocket Server (websocket_notifications.php)
    ↓
Client connects and registers owner_id
    ↓
Revision approved triggers broadcast
    ↓
Server sends to all connected clients:
    - type: 'revision_approved'
    - data: revision details
    ↓
Client receives message
    ↓
Triggers page updates
    ↓
Shows notifications
```

## Error Handling Flow

```
If API fails:
    ↓
Log error to console
    ↓
Continue with polling
    ↓
Show error notification

If WebSocket fails:
    ↓
Fall back to polling
    ↓
Attempt reconnection
    ↓
Show connection status

If database fails:
    ↓
Rollback transaction
    ↓
Show error message
    ↓
Log error details
```

## Performance Optimization

```
Database:
    - Index realtime_updates table
    - Clean old records (24+ hours)
    - Use efficient queries

Client:
    - Debounce update calls
    - Efficient DOM updates
    - Request batching

Server:
    - Cache frequently accessed data
    - Rate limiting
    - Connection pooling
```

This flow ensures that when a revision is approved, all relevant pages are updated in real-time, providing a seamless user experience across the entire system.
