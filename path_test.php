<?php
// Simple path test script
echo "<h1>Path Test Results</h1>";

echo "<h2>Current Directory</h2>";
echo "<p>Current working directory: " . getcwd() . "</p>";

echo "<h2>File Existence</h2>";
$files_to_check = [
    'test_json.php',
    './test_json.php',
    '../test_json.php',
    __DIR__ . '/test_json.php'
];

foreach ($files_to_check as $file) {
    $exists = file_exists($file);
    $readable = is_readable($file);
    echo "<p><strong>$file</strong>: " . ($exists ? '✅ Exists' : '❌ Not found') . 
         " | " . ($readable ? '✅ Readable' : '❌ Not readable') . "</p>";
}

echo "<h2>Include Path</h2>";
echo "<p>Include path: " . get_include_path() . "</p>";

echo "<h2>Server Variables</h2>";
echo "<p>REQUEST_URI: " . ($_SERVER['REQUEST_URI'] ?? 'Not set') . "</p>";
echo "<p>SCRIPT_NAME: " . ($_SERVER['SCRIPT_NAME'] ?? 'Not set') . "</p>";
echo "<p>DOCUMENT_ROOT: " . ($_SERVER['DOCUMENT_ROOT'] ?? 'Not set') . "</p>";

echo "<h2>Test JSON Endpoint</h2>";
echo "<p><a href='test_json.php' target='_blank'>Open test_json.php</a></p>";

echo "<h2>Back to Main</h2>";
echo "<p><a href='pending_registrations.php'>Back to Pending Registrations</a></p>";
?>
