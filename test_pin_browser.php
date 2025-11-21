<!DOCTYPE html>
<html>
<head>
    <title>PIN Generation Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .result { margin: 10px 0; padding: 10px; border-radius: 5px; }
        .success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        button { padding: 10px 20px; margin: 5px; cursor: pointer; }
        input { padding: 5px; margin: 5px; }
    </style>
</head>
<body>
    <h1>PIN Generation Test</h1>
    
    <div>
        <label for="testPIN">Test PIN:</label>
        <input type="text" id="testPIN" value="144-01-0021" placeholder="Enter PIN to test">
        <button onclick="testPIN()">Test PIN Generation</button>
    </div>
    
    <div id="result"></div>

    <script>
        async function testPIN() {
            const testPIN = document.getElementById('testPIN').value;
            const resultDiv = document.getElementById('result');
            
            resultDiv.innerHTML = '<div class="result">Testing...</div>';
            
            try {
                const response = await fetch('get_next_pin_simple.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ basePIN: testPIN })
                });
                
                const responseText = await response.text();
                console.log('Raw response:', responseText);
                
                let data;
                try {
                    data = JSON.parse(responseText);
                } catch (e) {
                    resultDiv.innerHTML = `<div class="result error">
                        <strong>Error:</strong> Invalid JSON response<br>
                        <strong>Response:</strong> ${responseText}<br>
                        <strong>Status:</strong> ${response.status}
                    </div>`;
                    return;
                }
                
                if (data.nextPIN) {
                    resultDiv.innerHTML = `<div class="result success">
                        <strong>Success!</strong><br>
                        Base PIN: ${testPIN}<br>
                        Next PIN: ${data.nextPIN}
                    </div>`;
                } else if (data.error) {
                    resultDiv.innerHTML = `<div class="result error">
                        <strong>Error:</strong> ${data.error}
                    </div>`;
                } else {
                    resultDiv.innerHTML = `<div class="result error">
                        <strong>Error:</strong> Unexpected response format
                    </div>`;
                }
                
            } catch (error) {
                resultDiv.innerHTML = `<div class="result error">
                    <strong>Error:</strong> ${error.message}
                </div>`;
            }
        }
    </script>
</body>
</html>
