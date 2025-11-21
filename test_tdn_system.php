<?php
/**
 * TDN Management System Test Script
 * Tests the TDN Management functionality and synchronization
 */

require 'db_connect.php';
require 'tdn_sync.php';

echo "<h1>TDN Management System Test</h1>\n";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
    .success { background-color: #d4edda; border-color: #c3e6cb; color: #155724; }
    .error { background-color: #f8d7da; border-color: #f5c6cb; color: #721c24; }
    .info { background-color: #d1ecf1; border-color: #bee5eb; color: #0c5460; }
    pre { background-color: #f8f9fa; padding: 10px; border-radius: 3px; overflow-x: auto; }
</style>\n";

// Test 1: Check if TDN Management tables exist
echo "<div class='test-section'>\n";
echo "<h2>Test 1: Database Tables Check</h2>\n";

try {
    // Check tdn_management table
    $stmt = $pdo->query("SHOW TABLES LIKE 'tdn_management'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✅ tdn_management table exists</p>\n";
    } else {
        echo "<p class='error'>❌ tdn_management table does not exist</p>\n";
    }
    
    // Check tdn_history table
    $stmt = $pdo->query("SHOW TABLES LIKE 'tdn_history'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✅ tdn_history table exists</p>\n";
    } else {
        echo "<p class='error'>❌ tdn_history table does not exist</p>\n";
    }
    
    // Check tdn_sync_log table
    $stmt = $pdo->query("SHOW TABLES LIKE 'tdn_sync_log'");
    if ($stmt->rowCount() > 0) {
        echo "<p class='success'>✅ tdn_sync_log table exists</p>\n";
    } else {
        echo "<p class='error'>❌ tdn_sync_log table does not exist</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error checking tables: " . $e->getMessage() . "</p>\n";
}
echo "</div>\n";

// Test 2: Test TDN Synchronizer class
echo "<div class='test-section'>\n";
echo "<h2>Test 2: TDN Synchronizer Class</h2>\n";

try {
    $synchronizer = new TDNSynchronizer($pdo);
    echo "<p class='success'>✅ TDNSynchronizer class instantiated successfully</p>\n";
    
    // Test TDN format validation
    $valid_tdn = "2024-001-00001";
    $invalid_tdn = "invalid-format";
    
    if ($synchronizer->validateTdnFormat($valid_tdn)) {
        echo "<p class='success'>✅ TDN format validation works for valid format</p>\n";
    } else {
        echo "<p class='error'>❌ TDN format validation failed for valid format</p>\n";
    }
    
    if (!$synchronizer->validateTdnFormat($invalid_tdn)) {
        echo "<p class='success'>✅ TDN format validation correctly rejects invalid format</p>\n";
    } else {
        echo "<p class='error'>❌ TDN format validation incorrectly accepts invalid format</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error testing TDNSynchronizer: " . $e->getMessage() . "</p>\n";
}
echo "</div>\n";

// Test 3: Test TDN usage statistics
echo "<div class='test-section'>\n";
echo "<h2>Test 3: TDN Usage Statistics</h2>\n";

try {
    $synchronizer = new TDNSynchronizer($pdo);
    
    // Test with a sample TDN
    $test_tdn = "2024-001-00001";
    $stats = $synchronizer->getTdnUsageStats($test_tdn);
    
    echo "<p class='info'>📊 Usage statistics for TDN: $test_tdn</p>\n";
    echo "<pre>" . json_encode($stats, JSON_PRETTY_PRINT) . "</pre>\n";
    
    $is_in_use = $synchronizer->isTdnInUse($test_tdn);
    echo "<p class='info'>🔍 TDN in use: " . ($is_in_use ? 'Yes' : 'No') . "</p>\n";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error testing usage statistics: " . $e->getMessage() . "</p>\n";
}
echo "</div>\n";

// Test 4: Test database operations
echo "<div class='test-section'>\n";
echo "<h2>Test 4: Database Operations</h2>\n";

try {
    // Test inserting a sample TDN
    $test_tdn = "2024-999-99999";
    $stmt = $pdo->prepare("INSERT INTO tdn_management (tdn_number, status, created_by, notes) VALUES (?, 'active', 1, 'Test TDN')");
    $stmt->execute([$test_tdn]);
    echo "<p class='success'>✅ Successfully inserted test TDN: $test_tdn</p>\n";
    
    // Test retrieving the TDN
    $stmt = $pdo->prepare("SELECT * FROM tdn_management WHERE tdn_number = ?");
    $stmt->execute([$test_tdn]);
    $tdn_record = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($tdn_record) {
        echo "<p class='success'>✅ Successfully retrieved test TDN</p>\n";
        echo "<pre>" . json_encode($tdn_record, JSON_PRETTY_PRINT) . "</pre>\n";
    } else {
        echo "<p class='error'>❌ Failed to retrieve test TDN</p>\n";
    }
    
    // Clean up test TDN
    $stmt = $pdo->prepare("DELETE FROM tdn_management WHERE tdn_number = ?");
    $stmt->execute([$test_tdn]);
    echo "<p class='info'>🧹 Cleaned up test TDN</p>\n";
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error testing database operations: " . $e->getMessage() . "</p>\n";
}
echo "</div>\n";

// Test 5: Test synchronization (if there are existing records)
echo "<div class='test-section'>\n";
echo "<h2>Test 5: TDN Synchronization</h2>\n";

try {
    // Check if there are any existing TDN records to test with
    $stmt = $pdo->query("SELECT COUNT(*) FROM tdn_management");
    $tdn_count = $stmt->fetchColumn();
    
    if ($tdn_count > 0) {
        echo "<p class='info'>📋 Found $tdn_count TDN records in the system</p>\n";
        
        // Get a sample TDN for testing
        $stmt = $pdo->query("SELECT tdn_number FROM tdn_management LIMIT 1");
        $sample_tdn = $stmt->fetchColumn();
        
        if ($sample_tdn) {
            echo "<p class='info'>🔍 Testing synchronization with TDN: $sample_tdn</p>\n";
            
            // Test usage statistics
            $synchronizer = new TDNSynchronizer($pdo);
            $stats = $synchronizer->getTdnUsageStats($sample_tdn);
            echo "<p class='info'>📊 Current usage: " . json_encode($stats) . "</p>\n";
            
            echo "<p class='success'>✅ Synchronization system is ready</p>\n";
        }
    } else {
        echo "<p class='info'>ℹ️ No TDN records found. Run the table creation script first.</p>\n";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error testing synchronization: " . $e->getMessage() . "</p>\n";
}
echo "</div>\n";

// Test 6: Check related tables
echo "<div class='test-section'>\n";
echo "<h2>Test 6: Related Tables Check</h2>\n";

try {
    $tables_to_check = ['owner', 'property', 'pending_registrations'];
    
    foreach ($tables_to_check as $table) {
        $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
        if ($stmt->rowCount() > 0) {
            // Check if table has TDN column
            $stmt = $pdo->query("SHOW COLUMNS FROM $table LIKE 'TDN'");
            if ($stmt->rowCount() > 0) {
                echo "<p class='success'>✅ $table table exists and has TDN column</p>\n";
            } else {
                // Check for lowercase tdn column
                $stmt = $pdo->query("SHOW COLUMNS FROM $table LIKE 'tdn'");
                if ($stmt->rowCount() > 0) {
                    echo "<p class='success'>✅ $table table exists and has tdn column</p>\n";
                } else {
                    echo "<p class='error'>❌ $table table exists but has no TDN column</p>\n";
                }
            }
        } else {
            echo "<p class='error'>❌ $table table does not exist</p>\n";
        }
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Error checking related tables: " . $e->getMessage() . "</p>\n";
}
echo "</div>\n";

// Summary
echo "<div class='test-section'>\n";
echo "<h2>Test Summary</h2>\n";
echo "<p class='info'>🎯 TDN Management System Test Complete</p>\n";
echo "<p class='info'>📝 Next steps:</p>\n";
echo "<ul>\n";
echo "<li>Start XAMPP MySQL service if not running</li>\n";
echo "<li>Run create_tdn_management_table.php to set up database tables</li>\n";
echo "<li>Access tdn_management.php through the admin interface</li>\n";
echo "<li>Test creating, editing, and deleting TDN records</li>\n";
echo "<li>Verify synchronization works when TDN numbers are changed</li>\n";
echo "</ul>\n";
echo "</div>\n";

echo "<p><strong>Test completed at:</strong> " . date('Y-m-d H:i:s') . "</p>\n";
?>
