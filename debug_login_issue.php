<?php
session_start();
require 'db_connect.php';

echo "=== Detailed Login Debug ===\n\n";

// Test the exact login process
$test_username = 'paul';
$test_password = 'password123';

echo "1. Testing with credentials:\n";
echo "   Username: '$test_username'\n";
echo "   Password: '$test_password'\n\n";

try {
    // Step 1: Check if owner exists
    echo "2. Checking if owner exists...\n";
    $stmt = $pdo->prepare("SELECT * FROM property_owners WHERE username = ?");
    $stmt->execute([$test_username]);
    $owner = $stmt->fetch();
    
    if ($owner) {
        echo "   ✅ Owner found!\n";
        echo "   ID: " . $owner['id'] . "\n";
        echo "   Username: " . $owner['username'] . "\n";
        echo "   Email: " . $owner['email'] . "\n";
        echo "   Status: " . $owner['status'] . "\n";
        echo "   Password hash: " . substr($owner['password'], 0, 20) . "...\n\n";
        
        // Step 2: Check status
        echo "3. Checking account status...\n";
        if ($owner['status'] === 'active') {
            echo "   ✅ Account is active\n\n";
            
            // Step 3: Test password verification
            echo "4. Testing password verification...\n";
            if (password_verify($test_password, $owner['password'])) {
                echo "   ✅ Password verification successful!\n\n";
                
                // Step 4: Test session creation
                echo "5. Testing session creation...\n";
                $_SESSION['owner_id'] = $owner['id'];
                $_SESSION['owner_username'] = $owner['username'];
                $_SESSION['owner_name'] = $owner['first_name'] . ' ' . $owner['last_name'];
                $_SESSION['owner_email'] = $owner['email'];
                
                echo "   ✅ Session variables set:\n";
                echo "   - owner_id: " . $_SESSION['owner_id'] . "\n";
                echo "   - owner_username: " . $_SESSION['owner_username'] . "\n";
                echo "   - owner_name: " . $_SESSION['owner_name'] . "\n\n";
                
                echo "🎉 LOGIN SHOULD WORK! All checks passed.\n\n";
                
            } else {
                echo "   ❌ Password verification failed!\n";
                echo "   This means the password is incorrect or the hash is corrupted.\n\n";
            }
        } else {
            echo "   ❌ Account status is: " . $owner['status'] . " (should be 'active')\n\n";
        }
    } else {
        echo "   ❌ Owner not found!\n\n";
        
        // Check if there are any similar usernames
        echo "   Checking for similar usernames...\n";
        $stmt = $pdo->query("SELECT username, email FROM property_owners");
        $allOwners = $stmt->fetchAll();
        foreach ($allOwners as $o) {
            echo "   - Username: '" . $o['username'] . "', Email: '" . $o['email'] . "'\n";
        }
    }
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "\n";
}

echo "\n=== Debug Complete ===\n";
?>