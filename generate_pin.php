<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'superadmin') {
    header("Location: index.php");
    exit;
}

// Barangay to PIN mapping
$barangayToPIN = [
    "ABUANAN" => "144-02-0002-01-001",
    "ALIANZA" => "144-02-0003-01-001", 
    "ATIPULUAN" => "144-02-0004-01-001",
    "BACONG-MONTILLA" => "144-02-0005-01-001",
    "BAGROY" => "144-01-0006-01-001",
    "BALINGASAG" => "144-01-0007-01-001",
    "BINUBUHAN" => "144-02-0008-01-001",
    "BUSAY" => "144-01-0009-01-001",
    "CALUMANGAN" => "144-01-0010-01-001",
    "CARIDAD" => "144-01-0011-01-001",
    "DON JORGE L. ARANETA" => "144-02-0016-01-001",
    "DULAO" => "144-01-0012-01-001",
    "ILIJAN" => "144-02-0013-01-001",
    "LAG-ASAN" => "144-01-0014-01-001",
    "MA-AO BO" => "144-02-0015-01-001",
    "MAILUM" => "144-02-0017-01-001",
    "MALINGIN" => "144-01-0018-01-001",
    "NAPOLES" => "144-01-0019-01-001",
    "PACOL" => "144-01-0020-01-001",
    "POBLACION" => "144-01-0001-01-001",
    "SAGASA" => "144-01-0021-01-001",
    "SAMPNIT" => "144-01-0022-01-001",
    "TABUNAN" => "144-01-0023-01-001",
    "TALOC" => "144-01-0024-01-001"
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barangay = $_POST['barangay'] ?? '';
    
    if (isset($barangayToPIN[$barangay])) {
        $pin = $barangayToPIN[$barangay];
        echo json_encode(['success' => true, 'pin' => $pin, 'barangay' => $barangay]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid barangay']);
    }
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PIN Generator</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .container { max-width: 600px; margin: 0 auto; }
        .form-group { margin-bottom: 15px; }
        label { display: block; margin-bottom: 5px; font-weight: bold; }
        select, input { width: 100%; padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        button { background: #007bff; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .result { margin-top: 20px; padding: 15px; background: #f8f9fa; border-radius: 4px; }
        .success { background: #d4edda; border: 1px solid #c3e6cb; color: #155724; }
        .error { background: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; }
    </style>
</head>
<body>
    <div class="container">
        <h1>PIN Generator</h1>
        
        <form id="pinForm">
            <div class="form-group">
                <label for="barangay">Select Barangay:</label>
                <select name="barangay" id="barangay" required>
                    <option value="">-- Select Barangay --</option>
                    <optgroup label="District 1">
                        <option value="BAGROY">BAGROY</option>
                        <option value="BALINGASAG">BALINGASAG</option>
                        <option value="BUSAY">BUSAY</option>
                        <option value="CALUMANGAN">CALUMANGAN</option>
                        <option value="CARIDAD">CARIDAD</option>
                        <option value="DULAO">DULAO</option>
                        <option value="LAG-ASAN">LAG-ASAN</option>
                        <option value="MALINGIN">MALINGIN</option>
                        <option value="NAPOLES">NAPOLES</option>
                        <option value="PACOL">PACOL</option>
                        <option value="POBLACION">POBLACION</option>
                        <option value="SAGASA">SAGASA</option>
                        <option value="SAMPNIT">SAMPNIT</option>
                        <option value="TABUNAN">TABUNAN</option>
                        <option value="TALOC">TALOC</option>
                    </optgroup>
                    <optgroup label="District 2">
                        <option value="ABUANAN">ABUANAN</option>
                        <option value="ALIANZA">ALIANZA</option>
                        <option value="ATIPULUAN">ATIPULUAN</option>
                        <option value="BACONG-MONTILLA">BACONG-MONTILLA</option>
                        <option value="BINUBUHAN">BINUBUHAN</option>
                        <option value="DON JORGE L. ARANETA">DON JORGE L. ARANETA</option>
                        <option value="ILIJAN">ILIJAN</option>
                        <option value="MA-AO BO">MA-AO BO</option>
                        <option value="MAILUM">MAILUM</option>
                    </optgroup>
                </select>
            </div>
            
            <div class="form-group">
                <label for="pin">Generated PIN:</label>
                <input type="text" id="pin" readonly>
            </div>
            
            <button type="submit">Generate PIN</button>
        </form>
        
        <div id="result" class="result" style="display: none;"></div>
    </div>

    <script>
        document.getElementById('barangay').addEventListener('change', function() {
            const barangay = this.value;
            const pinField = document.getElementById('pin');
            const resultDiv = document.getElementById('result');
            
            if (barangay) {
                // Generate PIN based on selected barangay
                const barangayToPIN = {
                    "ABUANAN": "144-02-0002-01-001",
                    "ALIANZA": "144-02-0003-01-001", 
                    "ATIPULUAN": "144-02-0004-01-001",
                    "BACONG-MONTILLA": "144-02-0005-01-001",
                    "BAGROY": "144-01-0006-01-001",
                    "BALINGASAG": "144-01-0007-01-001",
                    "BINUBUHAN": "144-02-0008-01-001",
                    "BUSAY": "144-01-0009-01-001",
                    "CALUMANGAN": "144-01-0010-01-001",
                    "CARIDAD": "144-01-0011-01-001",
                    "DON JORGE L. ARANETA": "144-02-0016-01-001",
                    "DULAO": "144-01-0012-01-001",
                    "ILIJAN": "144-02-0013-01-001",
                    "LAG-ASAN": "144-01-0014-01-001",
                    "MA-AO BO": "144-02-0015-01-001",
                    "MAILUM": "144-02-0017-01-001",
                    "MALINGIN": "144-01-0018-01-001",
                    "NAPOLES": "144-01-0019-01-001",
                    "PACOL": "144-01-0020-01-001",
                    "POBLACION": "144-01-0001-01-001",
                    "SAGASA": "144-01-0021-01-001",
                    "SAMPNIT": "144-01-0022-01-001",
                    "TABUNAN": "144-01-0023-01-001",
                    "TALOC": "144-01-0024-01-001"
                };
                
                if (barangayToPIN[barangay]) {
                    const pin = barangayToPIN[barangay];
                    pinField.value = pin;
                    
                    resultDiv.innerHTML = `<strong>Success!</strong> PIN generated for ${barangay}: ${pin}`;
                    resultDiv.className = 'result success';
                    resultDiv.style.display = 'block';
                } else {
                    pinField.value = '';
                    resultDiv.innerHTML = '<strong>Error!</strong> Invalid barangay selected.';
                    resultDiv.className = 'result error';
                    resultDiv.style.display = 'block';
                }
            } else {
                pinField.value = '';
                resultDiv.style.display = 'none';
            }
        });
    </script>
</body>
</html>
