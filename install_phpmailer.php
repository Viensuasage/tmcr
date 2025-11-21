<?php
// PHPMailer Installation Script
// This script will download and install PHPMailer for the email system

echo "<h2>PHPMailer Installation Script</h2>";

// Check if PHPMailer is already installed
if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
    echo "<p style='color: green;'>✅ PHPMailer is already installed!</p>";
    echo "<p>You can now use the email system.</p>";
    exit;
}

// Create PHPMailer directory
$phpmailer_dir = 'PHPMailer';
if (!is_dir($phpmailer_dir)) {
    if (mkdir($phpmailer_dir, 0755, true)) {
        echo "<p>✅ Created PHPMailer directory</p>";
    } else {
        echo "<p style='color: red;'>❌ Failed to create PHPMailer directory</p>";
        exit;
    }
}

// PHPMailer files to download
$files = [
    'PHPMailer.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/PHPMailer.php',
    'SMTP.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/SMTP.php',
    'Exception.php' => 'https://raw.githubusercontent.com/PHPMailer/PHPMailer/master/src/Exception.php'
];

$success_count = 0;
$total_files = count($files);

echo "<p>Downloading PHPMailer files...</p>";

foreach ($files as $filename => $url) {
    $filepath = $phpmailer_dir . '/' . $filename;
    
    echo "<p>Downloading $filename... ";
    
    $content = file_get_contents($url);
    if ($content !== false) {
        if (file_put_contents($filepath, $content)) {
            echo "<span style='color: green;'>✅ Success</span></p>";
            $success_count++;
        } else {
            echo "<span style='color: red;'>❌ Failed to save</span></p>";
        }
    } else {
        echo "<span style='color: red;'>❌ Failed to download</span></p>";
    }
}

echo "<hr>";

if ($success_count === $total_files) {
    echo "<p style='color: green; font-weight: bold;'>🎉 PHPMailer installation completed successfully!</p>";
    echo "<p>All $total_files files were downloaded and installed.</p>";
    echo "<p>You can now use the email system with SMTP authentication.</p>";
    
    // Test if PHPMailer can be loaded
    try {
        require $phpmailer_dir . '/PHPMailer.php';
        require $phpmailer_dir . '/SMTP.php';
        require $phpmailer_dir . '/Exception.php';
        
        if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
            echo "<p style='color: green;'>✅ PHPMailer class loaded successfully!</p>";
        } else {
            echo "<p style='color: red;'>❌ PHPMailer class could not be loaded</p>";
        }
    } catch (Exception $e) {
        echo "<p style='color: red;'>❌ Error loading PHPMailer: " . $e->getMessage() . "</p>";
    }
    
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ PHPMailer installation failed!</p>";
    echo "<p>Only $success_count out of $total_files files were installed.</p>";
    echo "<p>Please check your internet connection and try again.</p>";
}

echo "<hr>";
echo "<p><strong>Next Steps:</strong></p>";
echo "<ol>";
echo "<li>Make sure your email configuration is correct in pending_registrations.php</li>";
echo "<li>Test the email system using the 'Test Email System' button</li>";
echo "<li>If using Gmail, you may need to enable 'Less secure app access' or use an App Password</li>";
echo "</ol>";

echo "<p><a href='pending_registrations.php'>← Back to Pending Registrations</a></p>";
?>
