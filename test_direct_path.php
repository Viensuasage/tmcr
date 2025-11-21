<!DOCTYPE html>
<html>
<head>
    <title>Test Direct Image Access</title>
</head>
<body>
    <h1>Testing Registration 106 Images with Exact Paths</h1>
    
    <h2>Property Images (root-relative paths):</h2>
    <img src="/capstone1/uploads/property_images/69003781c73d0_1761621889.jpg" 
         alt="Image 1" 
         style="max-width:300px;border:2px solid green;margin:10px;"
         onerror="this.style.borderColor='red'; this.alt='FAILED: ' + this.src"
         onload="this.style.borderColor='green'; console.log('✅ Loaded:', this.src)">
    <br>
    
    <img src="/capstone1/uploads/property_images/69003781c7527_1761621889.jpg" 
         alt="Image 2" 
         style="max-width:300px;border:2px solid green;margin:10px;"
         onerror="this.style.borderColor='red'; this.alt='FAILED: ' + this.src"
         onload="this.style.borderColor='green'; console.log('✅ Loaded:', this.src)">
    
    <h2>ID Image (root-relative path):</h2>
    <img src="/capstone1/uploads/id_images/id_69003781c788a_1761621889.jpg" 
         alt="ID Image" 
         style="max-width:300px;border:2px solid green;margin:10px;"
         onerror="this.style.borderColor='red'; this.alt='FAILED: ' + this.src"
         onload="this.style.borderColor='green'; console.log('✅ Loaded:', this.src)">
    
    <h2>If images above load, these exact paths work!</h2>
    
    <script>
    console.log('Testing image paths...');
    window.addEventListener('load', function() {
        var imgs = document.querySelectorAll('img');
        imgs.forEach(function(img) {
            if (img.complete && img.naturalHeight !== 0) {
                console.log('✅ SUCCESS:', img.src);
            } else {
                console.log('❌ FAILED:', img.src);
            }
        });
    });
    </script>
</body>
</html>
















