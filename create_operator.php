<?php
require 'db_connect.php';

// Sample account details
$full_name = 'Computer Operator';
$username = 'operator1';
$password_plain = 'operator123';
$role = 'operator'; // or 'admin' if you want admin-level access

// Hash the password
$password_hashed = password_hash($password_plain, PASSWORD_DEFAULT);

// Insert into the database
$stmt = $pdo->prepare("INSERT INTO users (full_name, username, password, role) VALUES (?, ?, ?, ?)");
$success = $stmt->execute([$full_name, $username, $password_hashed, $role]);

if ($success) {
    echo "✅ Operator account created successfully!";
} else {
    echo "❌ Failed to create account.";
}
?>
