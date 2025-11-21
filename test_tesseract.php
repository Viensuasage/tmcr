<?php
echo "Testing Tesseract OCR Installation...\n";

// Test different possible Tesseract paths
$possiblePaths = [
    'C:\\Program Files\\Tesseract-OCR\\tesseract.exe',
    'C:\\Program Files (x86)\\Tesseract-OCR\\tesseract.exe',
    'tesseract', // If it's in PATH
    '/usr/bin/tesseract', // Linux
    '/usr/local/bin/tesseract' // macOS
];

$workingPath = null;

foreach ($possiblePaths as $path) {
    echo "Testing path: $path\n";
    
    if ($path === 'tesseract') {
        // Check if tesseract is in PATH
        $output = shell_exec('tesseract --version 2>&1');
        if (!empty($output) && strpos($output, 'tesseract') !== false) {
            echo "✓ Tesseract found in PATH: $output\n";
            $workingPath = $path;
            break;
        }
    } else {
        if (file_exists($path)) {
            echo "✓ Tesseract executable found at: $path\n";
            // Test if it works
            $testCommand = '"' . $path . '" --version 2>&1';
            $testOutput = shell_exec($testCommand);
            if (!empty($testOutput) && strpos($testOutput, 'tesseract') !== false) {
                echo "✓ Tesseract is working: $testOutput\n";
                $workingPath = $path;
                break;
            } else {
                echo "✗ Tesseract found but not working: $testOutput\n";
            }
        } else {
            echo "✗ File not found: $path\n";
        }
    }
}

if ($workingPath) {
    echo "\n🎉 Tesseract is working! Using path: $workingPath\n";
} else {
    echo "\n❌ Tesseract not found or not working. Please check your installation.\n";
    echo "Make sure Tesseract is installed and either:\n";
    echo "1. Added to your system PATH, or\n";
    echo "2. Located at one of the standard installation paths\n";
}
?>
