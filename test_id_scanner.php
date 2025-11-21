<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ID Scanner Test</title>
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
</head>
<body>
    <div class="container mt-5">
        <h1>ID Scanner Test Page</h1>
        
        <!-- Test ID Validation Button (Always Visible) -->
        <div class="alert alert-info" style="border: 3px solid #007bff; background: #e3f2fd;">
            <h5><i class="fas fa-id-card"></i> ID Scanner Test - UPDATED <?php echo date('H:i:s'); ?></h5>
            <p><strong>This section should be visible!</strong></p>
            <p>Click the button below to test the ID validation section:</p>
            <button type="button" class="btn btn-warning btn-lg" onclick="showIDValidation()">
                <i class="fas fa-id-card"></i> Test ID Validation
            </button>
            <button type="button" class="btn btn-success btn-lg ml-2" onclick="alert('ID Scanner is working!')">
                <i class="fas fa-check"></i> Test Alert
            </button>
        </div>
        
        <!-- Standalone ID Validation Section (Always Visible for Testing) -->
        <div class="card mb-4" id="idValidationSection" style="display: none;">
            <div class="card-header bg-info text-white">
                <h5 class="mb-0"><i class="fas fa-id-card"></i> ID Validation</h5>
            </div>
            <div class="card-body">
                <div class="alert alert-warning">
                    <i class="fas fa-exclamation-triangle"></i> 
                    <strong>Required:</strong> Upload a clear photo of your valid ID to verify your identity.
                </div>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="idImage">Upload ID Image</label>
                            <input type="file" class="form-control-file" id="idImage" name="id_image" accept="image/*" required>
                            <small class="form-text text-muted">Supported formats: JPG, PNG. Max size: 5MB</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="form-group">
                            <button type="button" class="btn btn-primary" onclick="validateID()">
                                <i class="fas fa-search"></i> Validate ID
                            </button>
                        </div>
                    </div>
                </div>
                
                <div id="validationResult" style="display: none;">
                    <!-- Validation results will appear here -->
                </div>
            </div>
        </div>
    </div>

    <script>
    // Show ID validation section when form is filled
    function showIDValidation() {
        console.log('showIDValidation called');
        const idSection = document.getElementById('idValidationSection');
        console.log('ID section found:', idSection);
        if (idSection) {
            idSection.style.display = 'block';
            console.log('ID section shown');
        } else {
            console.log('ID section not found');
        }
    }
    
    // Hide ID validation section
    function hideIDValidation() {
        const idSection = document.getElementById('idValidationSection');
        if (idSection) {
            idSection.style.display = 'none';
        }
    }
    
    // Validate ID using OCR
    function validateID() {
        const fileInput = document.getElementById('idImage');
        const file = fileInput.files[0];
        
        if (!file) {
            alert('Please select an ID image first.');
            return;
        }
        
        // Get form data for comparison
        const formData = new FormData();
        formData.append('id_image', file);
        formData.append('full_name', 'Test Name');
        formData.append('address', 'Test Address');
        
        // Show loading
        const resultDiv = document.getElementById('validationResult');
        resultDiv.innerHTML = '<div class="text-center"><div class="spinner-border" role="status"></div><p>Processing ID...</p></div>';
        resultDiv.style.display = 'block';
        
        // Send to OCR processor
        fetch('ocr/process_id.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            displayValidationResult(data);
        })
        .catch(error => {
            resultDiv.innerHTML = '<div class="alert alert-danger">Error processing ID: ' + error + '</div>';
        });
    }
    
    // Display validation results
    function displayValidationResult(data) {
        const resultDiv = document.getElementById('validationResult');
        
        if (data.success) {
            const validation = data.validation;
            const confidence = validation.confidence || 0;
            
            let resultHTML = '<div class="card">';
            resultHTML += '<div class="card-header"><h6>ID Validation Results</h6></div>';
            resultHTML += '<div class="card-body">';
            
            // Overall result
            if (validation.overall_match) {
                resultHTML += '<div class="alert alert-success"><i class="fas fa-check-circle"></i> <strong>ID Validated Successfully!</strong></div>';
            } else {
                resultHTML += '<div class="alert alert-warning"><i class="fas fa-exclamation-triangle"></i> <strong>ID Validation Failed</strong></div>';
            }
            
            // Detailed results
            resultHTML += '<div class="row">';
            resultHTML += '<div class="col-md-6">';
            resultHTML += '<h6>Extracted Information:</h6>';
            resultHTML += '<ul>';
            if (data.extracted_data.name) {
                resultHTML += '<li><strong>Name:</strong> ' + data.extracted_data.name + '</li>';
            }
            if (data.extracted_data.address) {
                resultHTML += '<li><strong>Address:</strong> ' + data.extracted_data.address + '</li>';
            }
            if (data.extracted_data.id_number) {
                resultHTML += '<li><strong>ID Number:</strong> ' + data.extracted_data.id_number + '</li>';
            }
            resultHTML += '</ul>';
            resultHTML += '</div>';
            
            resultHTML += '<div class="col-md-6">';
            resultHTML += '<h6>Validation Details:</h6>';
            resultHTML += '<ul>';
            resultHTML += '<li><strong>Name Match:</strong> ' + (validation.name_match ? '✓ Yes' : '✗ No') + '</li>';
            resultHTML += '<li><strong>Address Match:</strong> ' + (validation.address_match ? '✓ Yes' : '✗ No') + '</li>';
            resultHTML += '<li><strong>Confidence:</strong> ' + confidence.toFixed(1) + '%</li>';
            resultHTML += '</ul>';
            resultHTML += '</div>';
            resultHTML += '</div>';
            
            resultHTML += '</div></div>';
            
            resultDiv.innerHTML = resultHTML;
        } else {
            resultDiv.innerHTML = '<div class="alert alert-danger">Error: ' + (data.error || 'Unknown error') + '</div>';
        }
    }
    </script>
</body>
</html>
