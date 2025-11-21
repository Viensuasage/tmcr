<?php
require 'db_connect.php';

// Drop and re-create the users table
$pdo->exec("DROP TABLE IF EXISTS users");

$pdo->exec("CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('superadmin', 'operator') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

$users = [
    [
        'username' => 'admin',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'full_name' => 'System Administrator',
        'role' => 'superadmin'
    ],
    [
        'username' => 'operator',
        'password' => password_hash('operator123', PASSWORD_DEFAULT),
        'full_name' => 'Computer Operator',
        'role' => 'operator'
    ]
];

$stmt = $pdo->prepare("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)");
foreach ($users as $user) {
    $stmt->execute([$user['username'], $user['password'], $user['full_name'], $user['role']]);
}

echo "✅ Users created. Login with:<br>";
echo "admin / admin123<br>";
echo "operator / operator123";
?>
