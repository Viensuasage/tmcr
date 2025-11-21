# TMCR Role-Based Access Control Structure

## Role Hierarchy

The system now has 4 distinct roles with the following hierarchy (higher number = higher privilege):

1. **Guest** (Level 0) - No access
2. **Owner** (Level 1) - Property owners who can add properties
3. **Computer Operator** (Level 2) - Administrative staff
4. **Superadmin** (Level 3) - Full system access

## Role Permissions

### 🔴 Superadmin (Level 3)
**Full system access including user management**

✅ **Can Do:**
- Manage all user accounts (add, edit, delete users)
- Manage property owners (add, edit, delete owners)
- Manage all properties
- Manage assessments and classifications
- Configure assessment levels
- Approve/decline pending registrations
- Generate and manage tax declarations
- Access GIS mapping with full editing rights
- Manage transactions
- Generate and export reports
- Access all system modules

❌ **Cannot Do:**
- Nothing - has full access

### 🟡 Computer Operator (Level 2)
**Administrative staff with limited access**

✅ **Can Do:**
- Manage properties (add, edit, delete)
- Manage assessments and classifications
- View assessment levels (but cannot modify)
- Approve/decline pending registrations
- Generate and manage tax declarations
- Access GIS mapping with full editing rights
- Manage transactions
- Generate and export reports

❌ **Cannot Do:**
- Manage user accounts
- Add, edit, or delete property owners
- Modify assessment levels
- Access owner management module

### 🟢 Owner (Level 1)
**Property owners who can add properties**

✅ **Can Do:**
- Add new properties
- View their own properties
- View assessments and classifications
- View assessment levels
- Generate and print tax declarations
- Use tax calculator
- View GIS mapping (read-only)
- View transactions

❌ **Cannot Do:**
- Manage user accounts
- Manage property owners
- Edit or delete properties
- Manage assessments
- Modify classifications or assessment levels
- Approve/decline registrations
- Manage tax declarations
- Edit GIS mapping
- Create or modify transactions
- Generate or export reports

## Sidebar Navigation

### Superadmin Sidebar
- ✅ Dashboard
- ✅ User Management (Admin only)
- ✅ Add New User (Admin only)
- ✅ Owner Management (Admin only)
- ✅ Property Management
- ✅ Assessment Management
- ✅ Classification Management
- ✅ Assessment Levels
- ✅ Pending Registrations
- ✅ Tax Declaration Management
- ✅ Tax Calculator
- ✅ GIS Mapping
- ✅ Transactions
- ✅ Reports

### Computer Operator Sidebar
- ✅ Dashboard
- ❌ User Management (Hidden)
- ❌ Add New User (Hidden)
- ❌ Owner Management (Hidden)
- ✅ Property Management
- ✅ Assessment Management
- ✅ Classification Management
- ✅ Assessment Levels (View only)
- ✅ Pending Registrations
- ✅ Tax Declaration Management
- ✅ Tax Calculator
- ✅ GIS Mapping
- ✅ Transactions
- ✅ Reports

### Owner Sidebar
- ✅ Dashboard
- ❌ User Management (Hidden)
- ❌ Add New User (Hidden)
- ❌ Owner Management (Hidden)
- ✅ Property Management (Add/View only)
- ❌ Assessment Management (Hidden)
- ❌ Classification Management (Hidden)
- ❌ Assessment Levels (Hidden)
- ❌ Pending Registrations (Hidden)
- ✅ Tax Declaration Management (Generate/Print only)
- ✅ Tax Calculator
- ✅ GIS Mapping (View only)
- ❌ Transactions (Hidden)
- ❌ Reports (Hidden)

## Key Changes Made

### 1. Role Hierarchy Updated
```php
define('ROLE_HIERARCHY', [
    'guest' => 0,
    'owner' => 1,
    'computer_operator' => 2,
    'superadmin' => 3
]);
```

### 2. Computer Operator Restrictions
- **Removed** `owner_management` permissions
- **Removed** `add_owner`, `view_owners`, `edit_owners`, `delete_owners` permissions
- **Kept** all other administrative functions

### 3. Owner Role Added
- **Limited** to property management and tax-related functions
- **Cannot** manage users, owners, or system configurations
- **Can** add properties and view related information

### 4. Sidebar Updates
- **Owner Management** now only visible to Superadmin
- **User Management** already restricted to Superadmin
- **Assessment Levels** editing restricted to Superadmin

## Usage Examples

### Check if user can manage owners
```php
if (isSuperAdmin()) {
    // Show owner management features
}
```

### Check if user can add properties
```php
if (hasPermission('add_property')) {
    // Show add property button
}
```

### Check if user can manage users
```php
if (hasPermission('user_management')) {
    // Show user management menu
}
```

### Role-based navigation
```php
if (isSuperAdmin()) {
    echo '<li><a href="owner_management.php">Owner Management</a></li>';
}

if (hasPermission('add_property')) {
    echo '<li><a href="property_registration.php">Add Property</a></li>';
}
```

## Security Benefits

1. **Principle of Least Privilege**: Each role has only the minimum permissions needed
2. **Separation of Concerns**: Property owners cannot manage system users
3. **Administrative Control**: Only superadmin can manage user accounts
4. **Data Protection**: Owners cannot modify system configurations
5. **Audit Trail**: All access attempts are logged

## Migration Notes

- Existing users with `computer_operator` role will automatically lose owner management permissions
- New `owner` role can be assigned to property owners
- Sidebar will automatically hide restricted menu items
- All permission checks use the new system automatically
