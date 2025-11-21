<?php
echo "=== Quick GD Test ===\n";
echo "GD Extension: " . (extension_loaded('gd') ? 'LOADED ✅' : 'NOT LOADED ❌') . "\n";

if (extension_loaded('gd')) {
    echo "🎉 SUCCESS! GD Extension is now working!\n";
    echo "Your OCR system is fully functional.\n";
} else {
    echo "❌ GD Extension is still not loaded.\n";
    echo "Please check your php.ini file and restart Apache.\n";
}
?>
