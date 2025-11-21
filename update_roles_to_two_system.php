<?php
require 'db_connect.php';

// Check if user is logged in and is superadmin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'superadmin') {
    die("Access denied. Only superadmin can run this script.");
}

echo "<h2>Updating User Roles to Two-System (Superadmin & Admin Only)</h2>";

try {
    // First, let's see what users currently exist
    echo "<h3>Current Users:</h3>";
    $stmt = $pdo->query("SELECT id, username, full_name, role FROM admin ORDER BY id");
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Full Name</th><th>Current Role</th><th>New Role</th></tr>";
    
    foreach ($users as $user) {
        $newRole = 'admin'; // Default all non-superadmin users to admin
        
        if ($user['role'] === 'superadmin') {
            $newRole = 'superadmin'; // Keep superadmin as is
        }
        
        echo "<tr>";
        echo "<td>" . htmlspecialchars($user['id']) . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td>" . htmlspecialchars($user['role']) . "</td>";
        echo "<td><strong>" . htmlspecialchars($newRole) . "</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    // Update all computer_operator users to admin
    echo "<h3>Updating Roles...</h3>";
    
    $updateStmt = $pdo->prepare("UPDATE admin SET role = 'admin' WHERE role = 'computer_operator'");
    $result = $updateStmt->execute();
    
    if ($result) {
        $affectedRows = $updateStmt->rowCount();
        echo "<p style='color: green;'><strong>Success!</strong> Updated $affectedRows users from 'computer_operator' to 'admin' role.</p>";
    } else {
        echo "<p style='color: red;'><strong>Error:</strong> Failed to update roles.</p>";
    }
    
    // Show updated users
    echo "<h3>Updated Users:</h3>";
    $stmt = $pdo->query("SELECT id, username, full_name, role FROM admin ORDER BY id");
    $updatedUsers = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>ID</th><th>Username</th><th>Full Name</th><th>Role</th></tr>";
    
    foreach ($updatedUsers as $user) {
        $roleColor = $user['role'] === 'superadmin' ? 'red' : 'blue';
        echo "<tr>";
        echo "<td>" . htmlspecialchars($user['id']) . "</td>";
        echo "<td>" . htmlspecialchars($user['username']) . "</td>";
        echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
        echo "<td style='color: $roleColor;'><strong>" . htmlspecialchars($user['role']) . "</strong></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<h3>Summary:</h3>";
    echo "<p>The system now only uses <strong>superadmin</strong> and <strong>admin</strong> roles.</p>";
    echo "<p>All former 'computer_operator' users have been converted to 'admin' role.</p>";
    echo "<p>You can now safely delete this script file.</p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>Database Error:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
}
?>