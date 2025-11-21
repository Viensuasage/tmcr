<?php
session_start();
require 'db_connect.php';

// Create pending_registrations table if it doesn't exist
$create_table = "CREATE TABLE IF NOT EXISTS pending_registrations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fname VARCHAR(100) NOT NULL,
    mname VARCHAR(100),
    lname VARCHAR(100) NOT NULL,
    address TEXT NOT NULL,
    tin VARCHAR(30),
    telephone VARCHAR(20),
    contact VARCHAR(50),
    pin VARCHAR(100) NOT NULL,
    lot_no VARCHAR(100) NOT NULL,
    title_no VARCHAR(100) NOT NULL,
    tdn VARCHAR(100) NOT NULL,
    kind_of_property VARCHAR(100) NOT NULL,
    classification VARCHAR(100) NOT NULL,
    barangay VARCHAR(100) NOT NULL,
    area DECIMAL(10,2) NOT NULL,
    actual_use VARCHAR(100),
    boundaries TEXT,
    remarks TEXT,
    co_owners TEXT,
    status ENUM('pending', 'approved', 'declined') DEFAULT 'pending',
    admin_remarks TEXT,
    submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    processed_at TIMESTAMP NULL,
    processed_by INT NULL
)";
$pdo->exec($create_table);

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $errors = [];
    $success = false;
    
    // Validate and sanitize data
    $fname = trim($_POST['fname'] ?? '');
    $mname = trim($_POST['mname'] ?? '');
    $lname = trim($_POST['lname'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $tin = trim($_POST['tin'] ?? '');
    $telephone = trim($_POST['telephone'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $pin = trim($_POST['pin'] ?? '');
    $lot_no = trim($_POST['lot_no'] ?? '');
    $title_no = trim($_POST['title_no'] ?? '');
    $tdn = trim($_POST['tdn'] ?? '');
    $kind_of_property = trim($_POST['kind_of_property'] ?? '');
    $classification = $_POST['classification'] ?? '';
    $barangay = $_POST['barangay'] ?? '';
    $area = floatval($_POST['area'] ?? 0);
    $actual_use = trim($_POST['actual_use'] ?? '');
    $boundaries = trim($_POST['boundaries'] ?? '');
    $remarks = trim($_POST['remarks'] ?? '');
    
    // Validate required fields
    if (empty($fname)) $errors[] = "First name is required";
    if (empty($lname)) $errors[] = "Last name is required";
    if (empty($address)) $errors[] = "Address is required";
    if (empty($pin)) $errors[] = "PIN is required";
    if (empty($lot_no)) $errors[] = "Lot Number is required";
    if (empty($title_no)) $errors[] = "Title Number is required";
    if (empty($tdn)) $errors[] = "TDN is required";
    if (empty($kind_of_property)) $errors[] = "Kind of Property is required";
    if (empty($classification)) $errors[] = "Classification is required";
    if (empty($barangay)) $errors[] = "Barangay is required";
    if ($area <= 0) $errors[] = "Area must be greater than 0";
    
    // Check if PIN already exists in pending or approved registrations
    $check_pin = $pdo->prepare("SELECT COUNT(*) FROM pending_registrations WHERE pin = ? AND status != 'declined'");
    $check_pin->execute([$pin]);
    if ($check_pin->fetchColumn() > 0) {
        $errors[] = "PIN already exists in pending registrations";
    }
    
    // Check if PIN exists in property table
    $check_property = $pdo->prepare("SELECT COUNT(*) FROM property WHERE Property_Identification_No = ?");
    $check_property->execute([$pin]);
    if ($check_property->fetchColumn() > 0) {
        $errors[] = "PIN already exists in approved properties";
    }
    
    // Handle co-owners
    $co_owners = $_POST['co_owners'] ?? [];
    $co_owners_json = json_encode($co_owners);
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO pending_registrations (
                fname, mname, lname, address, tin, telephone, contact,
                pin, lot_no, title_no, tdn, kind_of_property, classification,
                barangay, area, actual_use, boundaries, remarks, co_owners
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $fname, $mname, $lname, $address, $tin, $telephone, $contact,
                $pin, $lot_no, $title_no, $tdn, $kind_of_property, $classification,
                $barangay, $area, $actual_use, $boundaries, $remarks, $co_owners_json
            ]);
            
            $success = true;
            $registration_id = $pdo->lastInsertId();
            
        } catch (PDOException $e) {
            $errors[] = "Database error: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Client Registration - Property Details</title>
    <!-- AdminLTE 3 CSS (includes Bootstrap 4) -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; }
        .registration-container { background: white; border-radius: 20px; box-shadow: 0 20px 60px rgba(0,0,0,0.1); margin: 20px auto; max-width: 1200px; }
        .registration-header { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); color: white; padding: 30px; text-align: center; }
        .registration-body { padding: 40px; }
        .form-section { background: #f8f9fa; border-radius: 15px; padding: 25px; margin-bottom: 30px; border-left: 4px solid #007bff; }
        .btn-primary { background: linear-gradient(135deg, #007bff 0%, #0056b3 100%); border: none; border-radius: 10px; padding: 12px 30px; }
        .alert { border-radius: 10px; border: none; }
        .required-field::after { content: " *"; color: #dc3545; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="registration-container">
            <div class="registration-header">
                <h1><i class="fas fa-user-plus"></i> Client Registration</h1>
                <p>Submit your property details for approval</p>
            </div>
            
            <div class="registration-body">
                <?php if (isset($success) && $success): ?>
                    <div class="alert alert-success">
                        <h4><i class="fas fa-check-circle"></i> Registration Submitted!</h4>
                        <p>Your registration has been submitted successfully with ID: <strong><?php echo $registration_id; ?></strong></p>
                        <p>Please wait for admin approval. You will be notified once your registration is processed.</p>
                        <a href="index.php" class="btn btn-primary">Return to Home</a>
                    </div>
                <?php endif; ?>
                
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <h4><i class="fas fa-exclamation-triangle"></i> Registration Errors</h4>
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo htmlspecialchars($error); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                
                <form method="POST" id="registrationForm">
                    <!-- Owner Information -->
                    <div class="form-section">
                        <h3 class="section-title"><i class="fas fa-user"></i> Owner Information</h3>
                        <div class="row">
                            <div class="col-md-4">
                                <label for="fname" class="form-label required-field">First Name</label>
                                <input type="text" class="form-control" id="fname" name="fname" required>
                            </div>
                            <div class="col-md-4">
                                <label for="mname" class="form-label">Middle Name</label>
                                <input type="text" class="form-control" id="mname" name="mname">
                            </div>
                            <div class="col-md-4">
                                <label for="lname" class="form-label required-field">Last Name</label>
                                <input type="text" class="form-control" id="lname" name="lname" required>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <label for="address" class="form-label required-field">Complete Address</label>
                                <textarea class="form-control" id="address" name="address" rows="3" required></textarea>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-6">
                                        <label for="tin" class="form-label">TIN</label>
                                        <input type="text" class="form-control" id="tin" name="tin">
                                    </div>
                                    <div class="col-md-6">
                                        <label for="telephone" class="form-label">Telephone</label>
                                        <input type="text" class="form-control" id="telephone" name="telephone">
                                    </div>
                                </div>
                                <div class="row mt-3">
                                    <div class="col-md-12">
                                        <label for="contact" class="form-label">Contact Number</label>
                                        <input type="text" class="form-control" id="contact" name="contact">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Property Information -->
                    <div class="form-section">
                        <h3 class="section-title"><i class="fas fa-home"></i> Property Information</h3>
                        <div class="row">
                            <div class="col-md-6">
                                <label for="pin" class="form-label required-field">Property Identification Number (PIN)</label>
                                <input type="text" class="form-control" id="pin" name="pin" required>
                            </div>
                            <div class="col-md-6">
                                <label for="tdn" class="form-label required-field">Tax Declaration Number (TDN)</label>
                                <input type="text" class="form-control" id="tdn" name="tdn" required>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <label for="lot_no" class="form-label required-field">Lot Number</label>
                                <input type="text" class="form-control" id="lot_no" name="lot_no" required>
                            </div>
                            <div class="col-md-4">
                                <label for="title_no" class="form-label required-field">Title Number</label>
                                <input type="text" class="form-control" id="title_no" name="title_no" required>
                            </div>
                            <div class="col-md-4">
                                <label for="area" class="form-label required-field">Area (Square Meters)</label>
                                <input type="number" class="form-control" id="area" name="area" step="0.01" min="0" required>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-4">
                                <label for="kind_of_property" class="form-label required-field">Kind of Property</label>
                                <select class="form-control" id="kind_of_property" name="kind_of_property" required>
                                    <option value="">Select Kind</option>
                                    <option value="Land">Land</option>
                                    <option value="Building">Building</option>
                                    <option value="Machinery">Machinery</option>
                                    <option value="Other Improvements">Other Improvements</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="classification" class="form-label required-field">Classification</label>
                                <select class="form-control" id="classification" name="classification" required>
                                    <option value="">Select Classification</option>
                                    <option value="Residential">Residential</option>
                                    <option value="Commercial">Commercial</option>
                                    <option value="Agricultural">Agricultural</option>
                                    <option value="Industrial">Industrial</option>
                                    <option value="Special">Special</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="barangay" class="form-label required-field">Barangay</label>
                                <select class="form-control" id="barangay" name="barangay" required>
                                    <option value="">Select Barangay</option>
                                    <option value="Barangay 1">Barangay 1</option>
                                    <option value="Barangay 2">Barangay 2</option>
                                    <option value="Barangay 3">Barangay 3</option>
                                    <option value="Barangay 4">Barangay 4</option>
                                    <option value="Barangay 5">Barangay 5</option>
                                </select>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-6">
                                <label for="actual_use" class="form-label">Actual Use</label>
                                <input type="text" class="form-control" id="actual_use" name="actual_use">
                            </div>
                            <div class="col-md-6">
                                <label for="boundaries" class="form-label">Boundaries</label>
                                <textarea class="form-control" id="boundaries" name="boundaries" rows="2"></textarea>
                            </div>
                        </div>
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <label for="remarks" class="form-label">Remarks</label>
                                <textarea class="form-control" id="remarks" name="remarks" rows="3"></textarea>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Submit Section -->
                    <div class="form-section">
                        <div class="row">
                            <div class="col-md-6">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Submit Registration
                                </button>
                            </div>
                            <div class="col-md-6 text-end">
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- AdminLTE 3 JS (includes Bootstrap 4) -->
    <script src="dist/js/adminlte.min.js"></script>
</body>
</html>
