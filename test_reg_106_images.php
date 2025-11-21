<?php
// Test if Registration 106's images are accessible via HTTP
$baseUrl = 'http://localhost/capstone1';

$images = [
    'property_images/69003781c73d0_1761621889.jpg',
    'property_images/69003781c7527_1761621889.jpg',
    'id_images/id_69003781c788a_1761621889.jpg'
];

echo "<h1>Testing Registration 106 Image Access</h1>";
echo "<style>
body{font-family:Arial;padding:20px;background:#f5f5f5;}
.card{background:white;padding:20px;margin:10px 0;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.1);}
.success{color:green;font-weight:bold;}
.error{color:red;font-weight:bold;}
img{max-width:200px;margin:10px;border:2px solid #007bff;border-radius:8px;}
.test-result{padding:10px;margin:5px 0;border-radius:5px;}
.ok{background:#d4edda;border:1px solid #c3e6cb;}
.fail{background:#f8d7da;border:1px solid #f5c6cb;}
</style>";

foreach ($images as $imagePath) {
    $fullPath = __DIR__ . '/uploads/' . $imagePath;
    $urlPath1 = '/capstone1/uploads/' . $imagePath;
    $urlPath2 = 'uploads/' . $imagePath;
    $urlPath3 = './uploads/' . $imagePath;
    
    $fileExists = file_exists($fullPath);
    
    echo "<div class='card'>";
    echo "<h3>" . basename($imagePath) . "</h3>";
    
    echo "<p><strong>File on disk:</strong> ";
    echo $fileExists ? "<span class='success'>✅ EXISTS</span>" : "<span class='error'>❌ NOT FOUND</span>";
    echo " ($fullPath)</p>";
    
    if ($fileExists) {
        echo "<h4>Testing Different URL Paths:</h4>";
        
        // Test path 1: /capstone1/uploads/...
        echo "<div class='test-result " . ($fileExists ? 'ok' : 'fail') . "'>";
        echo "<strong>Path 1:</strong> <code>$urlPath1</code><br>";
        echo "<img src='$urlPath1' alt='Test 1' onerror='this.style.borderColor=\"red\"; this.nextElementSibling.innerHTML=\"❌ Failed to load\"' onload='this.nextElementSibling.innerHTML=\"✅ Loaded successfully\"'>";
        echo "<span id='result1'></span>";
        echo "</div>";
        
        // Test path 2: uploads/...
        echo "<div class='test-result " . ($fileExists ? 'ok' : 'fail') . "'>";
        echo "<strong>Path 2:</strong> <code>$urlPath2</code><br>";
        echo "<img src='$urlPath2' alt='Test 2' onerror='this.style.borderColor=\"red\"; this.nextElementSibling.innerHTML=\"❌ Failed to load\"' onload='this.nextElementSibling.innerHTML=\"✅ Loaded successfully\"'>";
        echo "<span id='result2'></span>";
        echo "</div>";
        
        // Test path 3: ./uploads/...
        echo "<div class='test-result " . ($fileExists ? 'ok' : 'fail') . "'>";
        echo "<strong>Path 3:</strong> <code>$urlPath3</code><br>";
        echo "<img src='$urlPath3' alt='Test 3' onerror='this.style.borderColor=\"red\"; this.nextElementSibling.innerHTML=\"❌ Failed to load\"' onload='this.nextElementSibling.innerHTML=\"✅ Loaded successfully\"'>";
        echo "<span id='result3'></span>";
        echo "</div>";
        
        // Test absolute URL
        $absUrl = $baseUrl . '/uploads/' . $imagePath;
        echo "<div class='test-result " . ($fileExists ? 'ok' : 'fail') . "'>";
        echo "<strong>Path 4 (Absolute URL):</strong> <code>$absUrl</code><br>";
        echo "<img src='$absUrl' alt='Test 4' onerror='this.style.borderColor=\"red\"; this.nextElementSibling.innerHTML=\"❌ Failed to load\"' onload='this.nextElementSibling.innerHTML=\"✅ Loaded successfully\"'>";
        echo "<span id='result4'></span>";
        echo "</div>";
    }
    
    echo "</div>";
}

echo "<div class='card'>";
echo "<h2>What to Look For:</h2>";
echo "<ul>";
echo "<li>The path that shows <strong class='success'>✅ Loaded successfully</strong> is the correct path format</li>";
echo "<li>Use that exact path format in the modal code</li>";
echo "</div>";
?>


