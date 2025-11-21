<?php
// Online debugging script
echo "<h2>🔍 Online Server Debug</h2>";

// Check PHP version
echo "<div style='background: #e3f2fd; padding: 15px; border: 1px solid #bbdefb; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📋 Server Information</h3>";
echo "<p><strong>PHP Version:</strong> " . phpversion() . "</p>";
echo "<p><strong>Server:</strong> " . $_SERVER['SERVER_SOFTWARE'] . "</p>";
echo "<p><strong>Document Root:</strong> " . $_SERVER['DOCUMENT_ROOT'] . "</p>";
echo "<p><strong>Current Directory:</strong> " . getcwd() . "</p>";
echo "</div>";

// Test database connection
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🗄️ Database Connection Test</h3>";

try {
    require 'db_connect.php';
    echo "<p style='color: green;'>✅ Database connection successful</p>";
    
    // Test pending_registrations table
    $test_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM pending_registrations");
    $test_stmt->execute();
    $total = $test_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    echo "<p><strong>Total registrations:</strong> $total</p>";
    
    // Check for ID 0
    $id0_stmt = $pdo->prepare("SELECT COUNT(*) as count FROM pending_registrations WHERE id = 0");
    $id0_stmt->execute();
    $id0_count = $id0_stmt->fetch(PDO::FETCH_ASSOC)['count'];
    
    if ($id0_count > 0) {
        echo "<p style='color: red;'>❌ Found $id0_count registration(s) with ID 0</p>";
    } else {
        echo "<p style='color: green;'>✅ No registrations with ID 0</p>";
    }
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Database connection failed: " . $e->getMessage() . "</p>";
}
echo "</div>";

// Test PHPMailer
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📧 PHPMailer Test</h3>";

if (file_exists('vendor/autoload.php')) {
    echo "<p style='color: green;'>✅ Composer autoload found</p>";
    require 'vendor/autoload.php';
    
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        echo "<p style='color: green;'>✅ PHPMailer class available</p>";
    } else {
        echo "<p style='color: red;'>❌ PHPMailer class not found</p>";
    }
} else {
    echo "<p style='color: red;'>❌ Composer autoload not found</p>";
}
echo "</div>";

// Test file permissions
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>📁 File Permissions Test</h3>";

$files_to_check = [
    'pending_registrations.php',
    'email_config.json',
    'vendor/autoload.php'
];

foreach ($files_to_check as $file) {
    if (file_exists($file)) {
        $perms = fileperms($file);
        $readable = is_readable($file) ? '✅' : '❌';
        echo "<p>$readable <strong>$file</strong> - Permissions: " . substr(sprintf('%o', $perms), -4) . "</p>";
    } else {
        echo "<p>❌ <strong>$file</strong> - File not found</p>";
    }
}
echo "</div>";

// Test AJAX endpoint
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🔄 AJAX Endpoint Test</h3>";

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['action']) && $_POST['action'] === 'test_ajax') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true, 'message' => 'AJAX endpoint working']);
    exit;
}

echo "<p>Testing AJAX endpoint...</p>";
echo "<button onclick='testAjax()' style='padding: 10px 20px; background: #007bff; color: white; border: none; border-radius: 5px; cursor: pointer;'>Test AJAX</button>";
echo "<div id='ajax-result' style='margin-top: 10px;'></div>";
echo "</div>";

// Test specific registration ID
echo "<div style='background: #f8f9fa; padding: 15px; border: 1px solid #dee2e6; border-radius: 5px; margin: 15px 0;'>";
echo "<h3>🔍 Registration ID Test</h3>";

try {
    $stmt = $pdo->prepare("SELECT id, fname, lname, status FROM pending_registrations ORDER BY id DESC LIMIT 5");
    $stmt->execute();
    $registrations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (!empty($registrations)) {
        echo "<p><strong>Recent registrations:</strong></p>";
        echo "<ul>";
        foreach ($registrations as $reg) {
            echo "<li>ID: {$reg['id']} - {$reg['fname']} {$reg['lname']} ({$reg['status']})</li>";
        }
        echo "</ul>";
    } else {
        echo "<p>No registrations found</p>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
echo "</div>";
?>

<script>
function testAjax() {
    var formData = new FormData();
    formData.append('action', 'test_ajax');
    
    fetch('online_debug.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('ajax-result').innerHTML = '<p style="color: green;">✅ AJAX working: ' + data.message + '</p>';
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
</style>
