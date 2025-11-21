# TDN Management System

## Overview

The Tax Declaration Number (TDN) Management System is a comprehensive solution for managing TDN numbers across the TMCR & GIS system. It provides centralized control over TDN assignment, tracking, and automatic synchronization across all related database tables.

## Features

### 🎯 Core Functionality
- **Centralized TDN Management**: Create, read, update, and delete TDN records
- **Automatic Synchronization**: Changes to TDN numbers automatically update across all related tables
- **Usage Tracking**: Monitor which TDN numbers are assigned to owners, properties, and pending registrations
- **History Logging**: Complete audit trail of all TDN changes
- **Role-Based Access**: Only superadmin and admin users can manage TDN records

### 🔄 Synchronization System
- **Real-time Updates**: TDN changes are immediately reflected in:
  - `owner` table (TDN column)
  - `property` table (TDN column)
  - `pending_registrations` table (tdn column)
  - `pending_revisions` table (tdn column, if exists)
  - `assessment` table (tdn column, if exists)

### 📊 Monitoring & Analytics
- **Usage Statistics**: View how many records use each TDN
- **Status Tracking**: Active, Inactive, and Reserved TDN states
- **Search & Filter**: Find TDN records by number, status, or notes
- **Export Functionality**: Export TDN data for reporting

## Database Schema

### Tables Created

#### 1. `tdn_management`
```sql
CREATE TABLE `tdn_management` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tdn_number` varchar(50) NOT NULL UNIQUE,
  `status` enum('active', 'inactive', 'reserved') DEFAULT 'active',
  `assigned_to_owner_id` int(11) DEFAULT NULL,
  `assigned_to_property_id` int(11) DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `notes` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tdn_number` (`tdn_number`)
);
```

#### 2. `tdn_history`
```sql
CREATE TABLE `tdn_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tdn_management_id` int(11) NOT NULL,
  `old_tdn_number` varchar(50) DEFAULT NULL,
  `new_tdn_number` varchar(50) NOT NULL,
  `old_owner_id` int(11) DEFAULT NULL,
  `new_owner_id` int(11) DEFAULT NULL,
  `old_property_id` int(11) DEFAULT NULL,
  `new_property_id` int(11) DEFAULT NULL,
  `action` enum('created', 'updated', 'assigned', 'unassigned', 'deactivated') NOT NULL,
  `changed_by` int(11) NOT NULL,
  `change_reason` text DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);
```

#### 3. `tdn_sync_log`
```sql
CREATE TABLE `tdn_sync_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `old_tdn` varchar(50) NOT NULL,
  `new_tdn` varchar(50) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `reason` text DEFAULT NULL,
  `affected_tables` json DEFAULT NULL,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
);
```

## Installation & Setup

### Step 1: Database Setup
1. Ensure XAMPP MySQL service is running
2. Run the table creation script:
   ```bash
   php create_tdn_management_table.php
   ```

### Step 2: Test the System
1. Run the test script to verify everything is working:
   ```bash
   php test_tdn_system.php
   ```

### Step 3: Access the Interface
1. Log in as a superadmin or admin user
2. Navigate to "TDN Management" in the sidebar menu
3. Start managing TDN records

## File Structure

```
capstone1/
├── tdn_management.php              # Main TDN management interface
├── tdn_sync.php                    # Synchronization system
├── create_tdn_management_table.php # Database setup script
├── test_tdn_system.php             # System test script
├── TDN_MANAGEMENT_README.md        # This documentation
└── includes/
    └── sidebar.php                 # Updated with TDN Management menu
```

## Usage Guide

### Creating a New TDN
1. Click "Create New TDN" button
2. Enter TDN number in format: `YYYY-XXX-XXXXX`
3. Select status (Active, Inactive, Reserved)
4. Add optional notes
5. Click "Create TDN"

### Editing an Existing TDN
1. Click "Edit" button on any TDN card
2. Modify TDN number, status, or notes
3. Click "Update TDN"
4. System automatically synchronizes changes across all tables

### Viewing TDN Usage
1. Click "Usage" button on any TDN card
2. View detailed statistics showing:
   - Number of owners using this TDN
   - Number of properties using this TDN
   - Number of pending registrations using this TDN

### Searching and Filtering
- Use the search box to find TDN by number or notes
- Filter by status (Active, Inactive, Reserved)
- Results are paginated for better performance

## TDN Format

TDN numbers must follow the format: `YYYY-XXX-XXXXX`
- `YYYY`: 4-digit year
- `XXX`: 3-digit sequence number
- `XXXXX`: 5-digit unique identifier

Example: `2024-001-00001`

## API Endpoints

### TDN Synchronization API
**Endpoint**: `tdn_sync.php`

#### Check TDN Usage
```javascript
POST tdn_sync.php
Content-Type: application/x-www-form-urlencoded

action=check_tdn_usage&tdn=2024-001-00001
```

#### Synchronize TDN Change
```javascript
POST tdn_sync.php
Content-Type: application/x-www-form-urlencoded

action=sync_tdn&old_tdn=2024-001-00001&new_tdn=2024-001-00002&reason=TDN updated
```

## Security Features

- **Role-Based Access**: Only superadmin and admin users can access TDN management
- **Input Validation**: TDN format validation prevents invalid entries
- **SQL Injection Protection**: All database queries use prepared statements
- **Audit Trail**: Complete history of all TDN changes
- **Transaction Safety**: Database operations use transactions for data integrity

## Error Handling

The system includes comprehensive error handling:
- Database connection errors
- Invalid TDN format validation
- Duplicate TDN number prevention
- Synchronization failure recovery
- User-friendly error messages

## Performance Considerations

- **Pagination**: Large TDN lists are paginated (10 records per page)
- **Indexed Queries**: Database tables include proper indexes
- **Efficient Synchronization**: Only affected tables are updated
- **Caching**: Usage statistics are calculated on-demand

## Troubleshooting

### Common Issues

1. **Database Connection Failed**
   - Ensure XAMPP MySQL service is running
   - Check database credentials in `db_connect.php`

2. **TDN Management Menu Not Visible**
   - Verify user has superadmin or admin role
   - Check if `includes/sidebar.php` was updated correctly

3. **Synchronization Not Working**
   - Check if related tables have TDN columns
   - Verify foreign key constraints are properly set

4. **Permission Denied**
   - Ensure user is logged in with appropriate role
   - Check session variables are set correctly

### Debug Mode
Run the test script to diagnose issues:
```bash
php test_tdn_system.php
```

## Future Enhancements

- **Bulk TDN Operations**: Import/export multiple TDN records
- **TDN Templates**: Predefined TDN number patterns
- **Advanced Reporting**: Detailed TDN usage reports
- **Email Notifications**: Alert when TDN is assigned or changed
- **API Integration**: RESTful API for external system integration

## Support

For technical support or questions about the TDN Management System:
1. Check the test script output for system status
2. Review error logs in the application
3. Verify database table structure matches documentation
4. Ensure all required files are present and accessible

## Version History

- **v1.0.0** - Initial release with basic CRUD operations and synchronization
- **v1.1.0** - Added usage statistics and improved UI
- **v1.2.0** - Enhanced error handling and validation

---

**Last Updated**: December 2024  
**System Version**: TMCR & GIS v1.0  
**Compatibility**: PHP 7.4+, MySQL 5.7+
