<?php
/**
 * LIVE FILE CONTENT CHECKER
 * This will read a specific part of reset_password_owner.php to verify changes
 */

echo "<h1>🔍 LIVE FILE CONTENT CHECKER</h1>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; background: #f8f9fa; }
    .info { color: blue; background: #e8f0ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .success { color: green; background: #e8f5e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    .error { color: red; background: #ffe8e8; padding: 10px; border-radius: 5px; margin: 10px 0; }
    pre { background: #eee; padding: 15px; border-radius: 5px; overflow-x: auto; }
</style>";

$target_file = 'reset_password_owner.php';

echo "<div class='info'>📋 Checking content of: <strong>{$target_file}</strong></div>";

if (file_exists($target_file)) {
    $content = file_get_contents($target_file);
    if ($content !== false) {
        echo "<div class='success'>✅ File found. Checking for eye icon positioning...</div>";
        
        // Check for the correct CSS
        if (strpos($content, 'right: 15px') !== false) {
            echo "<div class='success'>✅ Found 'right: 15px' - Eye icons should be on the RIGHT</div>";
        } else {
            echo "<div class='error'>❌ 'right: 15px' NOT found - Eye icons are on the LEFT</div>";
        }
        
        // Check for toggle-password class
        if (strpos($content, 'toggle-password') !== false) {
            echo "<div class='success'>✅ Found 'toggle-password' class</div>";
        } else {
            echo "<div class='error'>❌ 'toggle-password' class NOT found</div>";
        }
        
        // Check for eye icon in HTML
        if (strpos($content, 'fa-eye toggle-password') !== false) {
            echo "<div class='success'>✅ Found eye icon in HTML</div>";
        } else {
            echo "<div class='error'>❌ Eye icon NOT found in HTML</div>";
        }
        
        // Show a snippet of the CSS
        echo "<div class='info'>📋 CSS snippet for eye icon positioning:</div>";
        $lines = explode("\n", $content);
        $found = false;
        foreach ($lines as $i => $line) {
            if (strpos($line, '.toggle-password') !== false) {
                $found = true;
                echo "<pre>";
                for ($j = max(0, $i-2); $j <= min(count($lines)-1, $i+8); $j++) {
                    echo htmlspecialchars($lines[$j]) . "\n";
                }
                echo "</pre>";
                break;
            }
        }
        
        if (!$found) {
            echo "<div class='error'>❌ Could not find .toggle-password CSS section</div>";
        }
        
    } else {
        echo "<div class='error'>❌ Could not read file content. Check permissions.</div>";
    }
} else {
    echo "<div class='error'>❌ File <strong>{$target_file}</strong> does not exist in this directory.</div>";
}

echo "<div class='info'>📋 Current directory: " . getcwd() . "</div>";
echo "<div class='info'>📋 File size: " . (file_exists($target_file) ? filesize($target_file) . " bytes" : "File not found") . "</div>";
?>
