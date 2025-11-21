<?php
// Quick fix for online database - remove ID 0
require 'db_connect.php';

echo "<h2>🚀 Quick Fix for Online Database</h2>";

try {
    // Check for registration with ID 0
    $check_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_registrations WHERE id = 0");
    $check_stmt->execute();
    $id0_count = $check_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>🔍 Checking for Invalid Registration ID 0</h3>";
    
    if ($id0_count > 0) {
        echo "<p style='color: red;'>❌ Found $id0_count registration(s) with ID 0</p>";
        
        // Show details of the invalid registration
        $details_stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = 0");
        $details_stmt->execute();
        $invalid_reg = $details_stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($invalid_reg) {
            echo "<p><strong>Invalid Registration Details:</strong></p>";
            echo "<ul>";
            echo "<li><strong>Name:</strong> " . htmlspecialchars($invalid_reg['fname'] . ' ' . $invalid_reg['lname']) . "</li>";
            echo "<li><strong>Email:</strong> " . htmlspecialchars($invalid_reg['email']) . "</li>";
            echo "<li><strong>PIN:</strong> " . htmlspecialchars($invalid_reg['pin']) . "</li>";
            echo "<li><strong>Status:</strong> " . htmlspecialchars($invalid_reg['status']) . "</li>";
            echo "</ul>";
        }
        
        // Delete the invalid registration
        echo "<p><strong>Removing invalid registration...</strong></p>";
        $delete_stmt = $pdo->prepare("DELETE FROM pending_registrations WHERE id = 0");
        $delete_stmt->execute();
        
        echo "<p style='color: green;'>✅ Successfully removed registration with ID 0</p>";
        
    } else {
        echo "<p style='color: green;'>✅ No registrations with ID 0 found</p>";
    }
    echo "</div>";
    
    // Fix AUTO_INCREMENT if needed
    echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>🔧 Checking AUTO_INCREMENT</h3>";
    
    $check_auto = $pdo->query("SHOW CREATE TABLE pending_registrations");
    $table_info = $check_auto->fetch(PDO::FETCH_ASSOC);
    
    if (strpos($table_info['Create Table'], 'AUTO_INCREMENT') === false) {
        echo "<p style='color: orange;'>⚠️ AUTO_INCREMENT not set on id column</p>";
        echo "<p>Fixing AUTO_INCREMENT...</p>";
        
        $fix_auto = $pdo->prepare("ALTER TABLE pending_registrations MODIFY COLUMN id INT AUTO_INCREMENT PRIMARY KEY");
        $fix_auto->execute();
        
        echo "<p style='color: green;'>✅ AUTO_INCREMENT fixed!</p>";
    } else {
        echo "<p style='color: green;'>✅ AUTO_INCREMENT is properly set</p>";
    }
    echo "</div>";
    
    // Show current registrations
    echo "<div style='background: #e3f2fd; padding: 15px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>📊 Current Database Status</h3>";
    
    $count_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pending_registrations");
    $count_stmt->execute();
    $total = $count_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    
    echo "<p><strong>Total registrations:</strong> $total</p>";
    
    // Show recent registrations
    $recent_stmt = $pdo->prepare("SELECT id, fname, lname, status FROM pending_registrations ORDER BY id DESC LIMIT 5");
    $recent_stmt->execute();
    $recent_regs = $recent_stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($recent_regs)) {
        echo "<p><strong>Recent registrations:</strong></p>";
        echo "<ul>";
        foreach ($recent_regs as $reg) {
            echo "<li>ID: {$reg['id']} - {$reg['fname']} {$reg['lname']} ({$reg['status']})</li>";
        }
        echo "</ul>";
    }
    
    echo "<p style='color: green;'><strong>✅ Database is now clean and ready!</strong></p>";
    echo "</div>";
    
    // Test AJAX endpoint
    echo "<div style='background: #d4edda; padding: 15px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>🧪 Testing AJAX Endpoint</h3>";
    
    if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'test_ajax') {
        $test_id = $_POST['test_id'] ?? '';
        
        if (empty($test_id) || $test_id === '0' || $test_id === 0) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Invalid registration ID: ' . $test_id]);
            exit;
        }
        
        try {
            $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ?");
            $stmt->execute([$test_id]);
            $registration = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($registration) {
                header('Content-Type: application/json');
                echo json_encode(['success' => true, 'data' => $registration]);
            } else {
                header('Content-Type: application/json');
                echo json_encode(['error' => 'Registration not found']);
            }
        } catch (Exception $e) {
            header('Content-Type: application/json');
            echo json_encode(['error' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }
    
    echo "<p>Testing AJAX with a valid registration ID...</p>";
    echo "<button onclick='testAjax()' style='padding: 10px 20px; background: #28a745; color: white; border: none; border-radius: 5px; cursor: pointer;'>Test AJAX</button>";
    echo "<div id='ajax-result' style='margin-top: 10px;'></div>";
    echo "</div>";
    
    echo "<div style='background: #d4edda; padding: 20px; border: 1px solid #c3e6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>🎉 Fix Complete!</h3>";
    echo "<p><strong>Your online database has been fixed!</strong></p>";
    echo "<p>Now try accessing <a href='pending_registrations.php' style='color: #1976d2;'>pending_registrations.php</a> - it should work without the 'Invalid registration ID: 0' error.</p>";
    echo "</div>";
    
} catch (Exception $e) {
    echo "<div style='background: #f8d7da; padding: 15px; border: 1px solid #f5c6cb; border-radius: 5px; margin: 15px 0;'>";
    echo "<h3>❌ Database Error</h3>";
    echo "<p><strong>Error:</strong> " . $e->getMessage() . "</p>";
    echo "</div>";
}
?>

<script>
function testAjax() {
    var formData = new FormData();
    formData.append('action', 'test_ajax');
    formData.append('test_id', '1'); // Test with a valid ID
    
    fetch('quick_fix_online.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            document.getElementById('ajax-result').innerHTML = '<p style="color: green;">✅ AJAX working - Registration found: ' + data.data.fname + ' ' + data.data.lname + '</p>';
        } else {
            document.getElementById('ajax-result').innerHTML = '<p style="color: red;">❌ AJAX error: ' + data.error + '</p>';
        }
    })
    .catch(error => {
        document.getElementById('ajax-result').innerHTML = '<p style="color: red;">❌ AJAX failed: ' + error.message + '</p>';
    });
}
</script>

<style>
body { 
    font-family: Arial, sans-serif; 
    margin: 20px; 
    line-height: 1.6; 
    background: #f8f9fa;
}
h2, h3 { color: #333; }
a { color: #1976d2; text-decoration: none; }
a:hover { text-decoration: underline; }
</style>
