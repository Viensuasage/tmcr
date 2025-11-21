<?php
// Role-Based Access Control Usage Examples
// This file demonstrates how to use the new RBAC system

require_once '../includes/role_access.php';
require_once '../includes/session_utils.php';

// ========================================
// BASIC USAGE EXAMPLES
// ========================================

echo "<h2>RBAC System Usage Examples</h2>";

// Check if user is logged in
if (isLoggedIn()) {
    echo "<h3>Current User Information:</h3>";
    $sessionInfo = getSessionInfo();
    echo "<pre>" . print_r($sessionInfo, true) . "</pre>";
    
    // ========================================
    // PERMISSION CHECKING EXAMPLES
    // ========================================
    
    echo "<h3>Permission Checking Examples:</h3>";
    
    // Check single permission
    if (hasPermission('user_management')) {
        echo "✅ User has user management permission<br>";
    } else {
        echo "❌ User does not have user management permission<br>";
    }
    
    // Check multiple permissions (any)
    if (hasAnyPermission(['add_user', 'edit_user', 'delete_user'])) {
        echo "✅ User has at least one user management permission<br>";
    } else {
        echo "❌ User has no user management permissions<br>";
    }
    
    // Check multiple permissions (all)
    if (hasAllPermissions(['view_users', 'edit_users'])) {
        echo "✅ User has all required user permissions<br>";
    } else {
        echo "❌ User is missing some required permissions<br>";
    }
    
    // ========================================
    // MODULE ACCESS EXAMPLES
    // ========================================
    
    echo "<h3>Module Access Examples:</h3>";
    
    // Check module access
    if (hasModuleAccess('user_management')) {
        echo "✅ User can access user management module<br>";
    } else {
        echo "❌ User cannot access user management module<br>";
    }
    
    // Check CRUD permissions for a module
    if (hasModulePermission('user_management', 'create')) {
        echo "✅ User can create users<br>";
    } else {
        echo "❌ User cannot create users<br>";
    }
    
    if (hasModulePermission('user_management', 'read')) {
        echo "✅ User can view users<br>";
    } else {
        echo "❌ User cannot view users<br>";
    }
    
    // ========================================
    // ROLE CHECKING EXAMPLES
    // ========================================
    
    echo "<h3>Role Checking Examples:</h3>";
    
    // Check specific roles
    if (isSuperAdmin()) {
        echo "✅ User is a Super Administrator<br>";
    } else {
        echo "❌ User is not a Super Administrator<br>";
    }
    
    if (isComputerOperator()) {
        echo "✅ User is a Computer Operator or higher<br>";
    } else {
        echo "❌ User is not a Computer Operator or higher<br>";
    }
    
    // Check role level
    if (hasRoleLevel(ROLE_HIERARCHY['superadmin'])) {
        echo "✅ User has Super Admin level privileges<br>";
    } else {
        echo "❌ User does not have Super Admin level privileges<br>";
    }
    
    // ========================================
    // SESSION MANAGEMENT EXAMPLES
    // ========================================
    
    echo "<h3>Session Management Examples:</h3>";
    
    // Get session status
    $sessionStatus = SessionManager::getSessionStatus();
    echo "<strong>Session Status:</strong> " . $sessionStatus['status'] . "<br>";
    
    if ($sessionStatus['status'] === 'valid') {
        echo "<strong>Session Age:</strong> " . $sessionStatus['session_age'] . "<br>";
        echo "<strong>Inactivity Time:</strong> " . $sessionStatus['inactivity_time'] . "<br>";
    }
    
    // Get security info
    $securityInfo = SessionManager::getSecurityInfo();
    if ($securityInfo) {
        echo "<strong>IP Address:</strong> " . $securityInfo['ip_address'] . "<br>";
        echo "<strong>Role Level:</strong> " . $securityInfo['role_level'] . "<br>";
    }
    
    // ========================================
    // ACCESSIBLE PAGES EXAMPLE
    // ========================================
    
    echo "<h3>Accessible Pages:</h3>";
    $accessiblePages = PermissionHelper::getAccessiblePages();
    echo "<ul>";
    foreach ($accessiblePages as $page => $name) {
        echo "<li><a href='../$page'>$name</a></li>";
    }
    echo "</ul>";
    
    // ========================================
    // ACCESSIBLE MODULES EXAMPLE
    // ========================================
    
    echo "<h3>Accessible Modules:</h3>";
    $accessibleModules = getAccessibleModules();
    echo "<ul>";
    foreach ($accessibleModules as $module => $config) {
        echo "<li><strong>$module:</strong> " . $config['description'] . "</li>";
    }
    echo "</ul>";
    
} else {
    echo "<p>❌ User is not logged in. Please <a href='../login.php'>login</a> to see examples.</p>";
}

// ========================================
// IMPLEMENTATION EXAMPLES FOR YOUR PAGES
// ========================================

echo "<h2>Implementation Examples for Your Pages</h2>";

echo "<h3>1. Basic Page Protection:</h3>";
echo "<pre>";
echo "<?php
require 'includes/role_access.php';

// Simple permission check
if (!hasPermission('user_management')) {
    header('Location: dashboard.php?error=unauthorized');
    exit;
}
?>";
echo "</pre>";

echo "<h3>2. Module Access Protection:</h3>";
echo "<pre>";
echo "<?php
require 'includes/role_access.php';

// Check module access
requireModuleAccess('user_management');

// Page content here...
?>";
echo "</pre>";

echo "<h3>3. CRUD Permission Checks:</h3>";
echo "<pre>";
echo "<?php
require 'includes/role_access.php';

// Check if user can create users
if (hasModulePermission('user_management', 'create')) {
    echo '<button>Add New User</button>';
}

// Check if user can edit users
if (hasModulePermission('user_management', 'update')) {
    echo '<button>Edit User</button>';
}

// Check if user can delete users
if (hasModulePermission('user_management', 'delete')) {
    echo '<button>Delete User</button>';
}
?>";
echo "</pre>";

echo "<h3>4. Role-Based UI Elements:</h3>";
echo "<pre>";
echo "<?php
require 'includes/role_access.php';

// Show admin-only features
if (isSuperAdmin()) {
    echo '<div class=\"admin-panel\">Admin Controls</div>';
}

// Show operator-level features
if (isComputerOperator()) {
    echo '<div class=\"operator-panel\">Operator Controls</div>';
}

// Role-specific navigation
if (hasPermission('user_management')) {
    echo '<li><a href=\"user_management.php\">User Management</a></li>';
}
?>";
echo "</pre>";

echo "<h3>5. Session Middleware Usage:</h3>";
echo "<pre>";
echo "<?php
require 'includes/session_utils.php';

// Auto-validate session and require permission
SessionMiddleware::requirePermission('user_management');

// Or require module access
SessionMiddleware::requireModuleAccess('user_management');

// Or require role level
SessionMiddleware::requireRoleLevel(ROLE_HIERARCHY['computer_operator']);
?>";
echo "</pre>";

echo "<h3>6. Dynamic Menu Generation:</h3>";
echo "<pre>";
echo "<?php
require 'includes/role_access.php';

// Generate menu based on permissions
\$menuItems = [
    'Dashboard' => ['page' => 'dashboard.php', 'permission' => 'dashboard_access'],
    'User Management' => ['page' => 'user_management.php', 'permission' => 'user_management'],
    'Property Management' => ['page' => 'property_management.php', 'permission' => 'property_management'],
    'Assessment Management' => ['page' => 'assessment_management.php', 'permission' => 'assessment_management'],
    'Tax Management' => ['page' => 'tax_declaration_management.php', 'permission' => 'tax_declaration_management'],
    'GIS Mapping' => ['page' => 'gis_map.php', 'permission' => 'gis_map'],
    'Reports' => ['page' => 'reports.php', 'permission' => 'reports']
];

echo '<ul class=\"nav-menu\">';
foreach (\$menuItems as \$name => \$config) {
    if (hasPermission(\$config['permission'])) {
        echo '<li><a href=\"' . \$config['page'] . '\">' . \$name . '</a></li>';
    }
}
echo '</ul>';
?>";
echo "</pre>";

echo "<h3>7. Form Field Visibility:</h3>";
echo "<pre>";
echo "<?php
require 'includes/role_access.php';

// Show/hide form fields based on permissions
if (hasPermission('add_user')) {
    echo '<div class=\"form-group\">
            <label>Username:</label>
            <input type=\"text\" name=\"username\" required>
          </div>';
}

if (hasPermission('edit_users')) {
    echo '<div class=\"form-group\">
            <label>Role:</label>
            <select name=\"role\">
                <option value=\"computer_operator\">Computer Operator</option>';
    if (isSuperAdmin()) {
        echo '    <option value=\"superadmin\">Super Administrator</option>';
    }
    echo '    </select>
          </div>';
}
?>";
echo "</pre>";

echo "<h3>8. API Endpoint Protection:</h3>";
echo "<pre>";
echo "<?php
require 'includes/role_access.php';

// API endpoint protection
if (\$_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check permission for specific action
    \$action = \$_POST['action'] ?? '';
    
    switch (\$action) {
        case 'create_user':
            if (!hasModulePermission('user_management', 'create')) {
                http_response_code(403);
                echo json_encode(['error' => 'Insufficient permissions']);
                exit;
            }
            break;
            
        case 'update_user':
            if (!hasModulePermission('user_management', 'update')) {
                http_response_code(403);
                echo json_encode(['error' => 'Insufficient permissions']);
                exit;
            }
            break;
            
        case 'delete_user':
            if (!hasModulePermission('user_management', 'delete')) {
                http_response_code(403);
                echo json_encode(['error' => 'Insufficient permissions']);
                exit;
            }
            break;
    }
    
    // Process the request...
}
?>";
echo "</pre>";

echo "<h2>Migration Guide</h2>";
echo "<p>To migrate your existing pages to use the new RBAC system:</p>";
echo "<ol>";
echo "<li>Replace <code>session_start()</code> with <code>require 'includes/role_access.php'</code></li>";
echo "<li>Replace <code>isset(\$_SESSION['user_role'])</code> with <code>isLoggedIn()</code></li>";
echo "<li>Replace manual permission checks with <code>hasPermission()</code> or <code>hasModulePermission()</code></li>";
echo "<li>Use <code>requirePermission()</code> or <code>requireModuleAccess()</code> for page protection</li>";
echo "<li>Update your login.php to use <code>initializeUserSession()</code></li>";
echo "<li>Update your logout.php to use <code>destroySession()</code></li>";
echo "</ol>";

?>
