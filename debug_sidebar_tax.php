<?php
session_start();
require 'db_connect.php';
require_once 'includes/role_access.php';

echo "<h2>Debug Tax Declaration Sidebar Issue</h2>";

// Check session
echo "<h3>Session Information:</h3>";
echo "User ID: " . ($_SESSION['user_id'] ?? 'Not set') . "<br>";
echo "User Role: " . ($_SESSION['user_role'] ?? 'Not set') . "<br>";
echo "Full Name: " . ($_SESSION['full_name'] ?? 'Not set') . "<br>";

// Check permissions
echo "<h3>Tax Declaration Permissions:</h3>";
echo "tax_declaration_management: " . (hasPermission('tax_declaration_management') ? 'TRUE' : 'FALSE') . "<br>";
echo "generate_tax_declaration: " . (hasPermission('generate_tax_declaration') ? 'TRUE' : 'FALSE') . "<br>";
echo "print_tax_declaration: " . (hasPermission('print_tax_declaration') ? 'TRUE' : 'FALSE') . "<br>";
echo "manage_tax_declarations: " . (hasPermission('manage_tax_declarations') ? 'TRUE' : 'FALSE') . "<br>";

// Check if files exist
echo "<h3>File Existence Check:</h3>";
$files = [
    'tax_declaration_management.php',
    'generate_tax_declaration.php', 
    'print_tax_declaration.php',
    'manage_tax_declarations.php',
    'official_tax_declaration.php'
];

foreach ($files as $file) {
    echo "$file: " . (file_exists($file) ? 'EXISTS' : 'MISSING') . "<br>";
}

// Test sidebar include
echo "<h3>Sidebar Test:</h3>";
if (file_exists('includes/sidebar.php')) {
    echo "Sidebar file exists<br>";
    // Don't actually include it to avoid layout issues, just check if it exists
} else {
    echo "Sidebar file MISSING<br>";
}

// Check role permissions array
echo "<h3>Role Permissions Array:</h3>";
global $rolePermissions;
if (isset($rolePermissions)) {
    echo "Role permissions array is loaded<br>";
    if (isset($rolePermissions[$_SESSION['user_role']])) {
        echo "User role '" . $_SESSION['user_role'] . "' found in permissions<br>";
        $userPerms = $rolePermissions[$_SESSION['user_role']];
        echo "Tax declaration permissions for this role:<br>";
        echo "- tax_declaration_management: " . ($userPerms['tax_declaration_management'] ?? 'NOT SET') . "<br>";
        echo "- generate_tax_declaration: " . ($userPerms['generate_tax_declaration'] ?? 'NOT SET') . "<br>";
        echo "- print_tax_declaration: " . ($userPerms['print_tax_declaration'] ?? 'NOT SET') . "<br>";
        echo "- manage_tax_declarations: " . ($userPerms['manage_tax_declarations'] ?? 'NOT SET') . "<br>";
    } else {
        echo "User role '" . $_SESSION['user_role'] . "' NOT found in permissions<br>";
    }
} else {
    echo "Role permissions array NOT loaded<br>";
}
?>
