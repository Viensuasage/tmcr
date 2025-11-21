<!DOCTYPE html>
<html>
<head>
    <title>Test Path Format</title>
</head>
<body>
    <h1>Path Format Test - Copy to Console</h1>
    <textarea id="testCode" style="width:100%;height:400px;font-family:monospace;">
// Test the exact path format from Registration 106
var testPath = "uploads/property_images/69003781c73d0_1761621889.jpg";

// Simulate getImageBasePath()
function getImageBasePath() {
    return "/capstone1/";
}

// Simulate normalizeImagePath()
function normalizeImagePath(imagePath) {
    if (!imagePath || typeof imagePath !== 'string') return '';
    if (imagePath.startsWith('http://') || imagePath.startsWith('https://')) return imagePath;
    if (imagePath.startsWith('/capstone1/')) return imagePath.replace(/([^:])\/\//g, '$1/');
    
    var basePath = "/capstone1/";
    var cleanPath = imagePath.replace(/\\\//g, '/');
    cleanPath = cleanPath.replace(/^\/+/, '');
    
    var basePathNoSlash = basePath.replace(/\/$/, '');
    if (cleanPath.startsWith(basePathNoSlash)) {
        cleanPath = cleanPath.substring(basePathNoSlash.length);
        cleanPath = cleanPath.replace(/^\/+/, '');
    }
    
    if (!cleanPath.startsWith('uploads/')) {
        if (cleanPath.startsWith('property_images/') || cleanPath.startsWith('id_images/')) {
            cleanPath = 'uploads/' + cleanPath;
        } else {
            cleanPath = 'uploads/' + cleanPath;
        }
    }
    
    var finalPath = basePath + cleanPath;
    finalPath = finalPath.replace(/([^:])\/\//g, '$1/');
    
    return finalPath;
}

// Test
console.log('Input:', testPath);
console.log('Output:', normalizeImagePath(testPath));
console.log('Expected:', '/capstone1/uploads/property_images/69003781c73d0_1761621889.jpg');
console.log('Match:', normalizeImagePath(testPath) === '/capstone1/uploads/property_images/69003781c73d0_1761621889.jpg');
    </textarea>
    <button onclick="navigator.clipboard.writeText(document.getElementById('testCode').value)">Copy to Clipboard</button>
    <p>Paste this into the browser console on pending_registrations.php to test the path function.</p>
</body>
</html>
















