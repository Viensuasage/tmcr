# Revision History System for TMCR & GIS

## Overview
The Revision History System provides comprehensive tracking of all changes made to records in the TMCR & GIS system. It allows users to view past records, compare different versions, and restore records to previous states.

## Features

### 🔍 **Complete Change Tracking**
- Track all CREATE, UPDATE, DELETE, and RESTORE operations
- Store both old and new data for each change
- Identify specific fields that were modified
- Generate detailed change summaries

### 📊 **Revision Management**
- View complete revision history for any record
- Compare any two revisions side-by-side
- Restore records to previous versions
- Add comments to revisions
- Attach files to revisions

### 📈 **Statistics & Analytics**
- View revision statistics by table and action type
- Track user activity and changes
- Monitor system usage patterns

## Database Structure

### Core Tables

#### `revision_history`
Main table storing all revision data:
- `id` - Primary key
- `table_name` - Name of the table being tracked
- `record_id` - ID of the specific record
- `revision_number` - Sequential revision number
- `action_type` - CREATE, UPDATE, DELETE, or RESTORE
- `old_data` - JSON data before change
- `new_data` - JSON data after change
- `changed_fields` - JSON array of changed fields
- `change_summary` - Human-readable summary
- `changed_by` - User ID who made the change
- `changed_by_name` - Name of user who made the change
- `changed_at` - Timestamp of change
- `ip_address` - IP address of user
- `user_agent` - Browser information
- `reason` - Reason for change
- `is_current` - Whether this is the current version

#### `revision_comments`
Comments attached to revisions:
- `id` - Primary key
- `revision_id` - Foreign key to revision_history
- `comment` - Comment text
- `commented_by` - User ID
- `commented_by_name` - User name
- `commented_at` - Timestamp

#### `revision_attachments`
File attachments for revisions:
- `id` - Primary key
- `revision_id` - Foreign key to revision_history
- `file_name` - Original filename
- `file_path` - Path to stored file
- `file_size` - File size in bytes
- `file_type` - MIME type
- `uploaded_by` - User ID
- `uploaded_at` - Timestamp

#### `revision_settings`
Configuration for each table:
- `id` - Primary key
- `table_name` - Name of tracked table
- `track_changes` - Whether to track changes
- `max_revisions` - Maximum revisions to keep
- `retention_days` - How long to keep revisions
- `exclude_fields` - JSON array of fields to exclude

## Installation

### 1. Run the Setup Script
```bash
# Navigate to your TMCR & GIS directory
cd /path/to/tmcr-gis

# Run the setup script (requires admin privileges)
php setup_revision_system.php
```

### 2. Include Revision Functions
Add to your PHP files that need revision tracking:
```php
require 'includes/revision_functions.php';
require 'includes/revision_integration.php';
```

### 3. Integrate with Existing Code
Use the provided helper functions:
```php
// Track property changes
trackPropertyChange('create', $propertyId, null, $propertyData);
trackPropertyChange('update', $propertyId, $oldData, $newData, $reason);
trackPropertyChange('delete', $propertyId, $propertyData, null, $reason);

// Track owner changes
trackOwnerChange('create', $ownerId, null, $ownerData);
trackOwnerChange('update', $ownerId, $oldData, $newData, $reason);
trackOwnerChange('delete', $ownerId, $ownerData, null, $reason);

// Track assessment changes
trackAssessmentChange('create', $assessmentId, null, $assessmentData);
trackAssessmentChange('update', $assessmentId, $oldData, $newData, $reason);
trackAssessmentChange('delete', $assessmentId, $assessmentData, null, $reason);
```

## Usage

### Viewing Revision History
1. Navigate to **Revision History** in the admin menu
2. Select a table and record ID
3. View complete revision timeline
4. Compare different versions
5. Restore to previous versions

### Adding Comments
1. Open any revision
2. Scroll to the comments section
3. Add your comment
4. Click "Add" to save

### Restoring Records
1. Find the revision you want to restore
2. Click "Restore" button
3. Provide a reason for restoration
4. Confirm the action

### Comparing Revisions
1. Go to the "Compare Revisions" tab
2. Select two revisions to compare
3. View detailed field-by-field changes
4. See summary of all modifications

## API Reference

### RevisionManager Class

#### `trackRevision($tableName, $recordId, $actionType, $oldData, $newData, $reason)`
Track a revision for a record.

**Parameters:**
- `$tableName` - Name of the table
- `$recordId` - ID of the record
- `$actionType` - CREATE, UPDATE, DELETE, or RESTORE
- `$oldData` - Data before change (null for CREATE)
- `$newData` - Data after change (null for DELETE)
- `$reason` - Reason for the change

**Returns:** Boolean indicating success

#### `getRevisionHistory($tableName, $recordId, $limit)`
Get revision history for a record.

**Parameters:**
- `$tableName` - Name of the table
- `$recordId` - ID of the record
- `$limit` - Maximum number of revisions to return

**Returns:** Array of revision data

#### `compareRevisions($revisionId1, $revisionId2)`
Compare two revisions.

**Parameters:**
- `$revisionId1` - First revision ID
- `$revisionId2` - Second revision ID

**Returns:** Comparison data array

#### `restoreToRevision($revisionId, $reason)`
Restore a record to a previous revision.

**Parameters:**
- `$revisionId` - ID of revision to restore
- `$reason` - Reason for restoration

**Returns:** Boolean indicating success

### Helper Functions

#### `trackPropertyChange($action, $propertyId, $oldData, $newData, $reason)`
Track property changes with simplified interface.

#### `trackOwnerChange($action, $ownerId, $oldData, $newData, $reason)`
Track owner changes with simplified interface.

#### `trackAssessmentChange($action, $assessmentId, $oldData, $newData, $reason)`
Track assessment changes with simplified interface.

#### `getRevisionWidget($tableName, $recordId, $showCount)`
Get HTML widget showing recent revisions.

## Configuration

### Table Settings
Configure tracking for each table in `revision_settings`:

```sql
INSERT INTO revision_settings (table_name, track_changes, max_revisions, retention_days, exclude_fields) 
VALUES ('your_table', TRUE, 50, 365, '["created_at", "updated_at"]');
```

### Excluding Fields
Fields listed in `exclude_fields` will not be tracked for changes:
- `created_at` - Usually excluded
- `updated_at` - Usually excluded
- `last_login` - User login timestamps
- `session_data` - Temporary session data

## Security Considerations

### Access Control
- Only users with appropriate roles can view revision history
- Restoration requires admin privileges
- Comments are logged with user information

### Data Privacy
- Sensitive data is stored in JSON format
- Consider encryption for highly sensitive fields
- Regular cleanup of old revisions

### Performance
- Indexes are created for optimal query performance
- Old revisions are automatically cleaned up
- Consider archiving very old data

## Troubleshooting

### Common Issues

#### "Revision tracking not working"
- Check if `revision_settings` has `track_changes = TRUE` for the table
- Verify database connection
- Check error logs for PDO exceptions

#### "Cannot restore revision"
- Ensure user has admin privileges
- Check if record still exists
- Verify revision data integrity

#### "Performance issues"
- Check if indexes are created properly
- Consider reducing `max_revisions` setting
- Archive old revision data

### Debug Mode
Enable debug logging by adding to your PHP configuration:
```php
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', '/path/to/error.log');
```

## Maintenance

### Regular Tasks
1. **Cleanup old revisions** - Automatic based on `retention_days`
2. **Monitor disk usage** - Revision data can grow large
3. **Backup revision data** - Include in regular backups
4. **Review access logs** - Monitor who is viewing revisions

### Database Maintenance
```sql
-- Check revision table sizes
SELECT table_name, COUNT(*) as revision_count 
FROM revision_history 
GROUP BY table_name;

-- Clean up old revisions manually
DELETE FROM revision_history 
WHERE changed_at < DATE_SUB(NOW(), INTERVAL 1 YEAR);
```

## Support

For technical support or questions about the revision system:
1. Check the error logs first
2. Review this documentation
3. Contact the system administrator
4. Create an issue in the project repository

## Version History

- **v1.0** - Initial release with basic tracking
- **v1.1** - Added comparison and restoration features
- **v1.2** - Added comments and attachments
- **v1.3** - Performance optimizations and cleanup automation
