<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has permission
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Include role access control
require_once 'includes/simple_session.php';

// Check if user is logged in (both superadmin and admin can access)
if (!isLoggedIn()) {
    header("Location: dashboard.php?error=unauthorized");
    exit;
}

// Get parameters from URL
$owner_id = $_GET['owner_id'] ?? '';
$tdn = $_GET['tdn'] ?? '';
$year = $_GET['year'] ?? date('Y');

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['generate_declaration'])) {
    $owner_id = $_POST['owner_id'];
    $tdn = $_POST['tdn'];
    $year = $_POST['year'];
    $declaration_type = $_POST['declaration_type'];
    $notes = $_POST['notes'] ?? '';
    
    try {
        // Get owner information
        $owner_stmt = $pdo->prepare("SELECT * FROM owner WHERE Owner_ID = ? AND TDN = ?");
        $owner_stmt->execute([$owner_id, $tdn]);
        $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$owner) {
            throw new Exception("Owner not found");
        }
        
        // Get property information with assessment values
        $property_stmt = $pdo->prepare("
            SELECT p.*, a.Assessment_Value, a.Kind as property_type, c.class_name as classification_name
            FROM property p
            LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN classification c ON a.classification_id = c.class_id
            WHERE p.TDN = ?
        ");
        $property_stmt->execute([$tdn]);
        $properties = $property_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        if (empty($properties)) {
            throw new Exception("No properties found for this TDN");
        }
        
        // Calculate total assessed value
        $total_assessed_value = array_sum(array_column($properties, 'Assessment_Value'));
        
        // Calculate tax amount (assuming 1% tax rate)
        $tax_rate = 0.01;
        $total_tax = $total_assessed_value * $tax_rate;
        
        // Generate declaration number
        $declaration_number = 'TD-' . $year . '-' . str_pad($owner_id, 6, '0', STR_PAD_LEFT);
        
        // Insert tax declaration record
        $insert_stmt = $pdo->prepare("
            INSERT INTO tax_declarations (
                declaration_number, owner_id, tdn, year, declaration_type, 
                total_assessed_value, tax_rate, total_tax, notes, 
                created_by, created_at, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), 'active')
        ");
        
        $insert_stmt->execute([
            $declaration_number, $owner_id, $tdn, $year, $declaration_type,
            $total_assessed_value, $tax_rate, $total_tax, $notes,
            $_SESSION['user_id']
        ]);
        
        $declaration_id = $pdo->lastInsertId();
        
        // Insert property details for this declaration
        foreach ($properties as $property) {
            $property_detail_stmt = $pdo->prepare("
                INSERT INTO tax_declaration_properties (
                    declaration_id, property_id, property_type, assessed_value, 
                    tax_amount, created_at
                ) VALUES (?, ?, ?, ?, ?, NOW())
            ");
            
            $property_tax = $property['Assessment_Value'] * $tax_rate;
            $property_detail_stmt->execute([
                $declaration_id, $property['Property_ID'], $property['property_type'],
                $property['Assessment_Value'], $property_tax
            ]);
        }
        
        $_SESSION['success_message'] = "Tax declaration generated successfully! Declaration Number: $declaration_number";
        header("Location: tax_declaration_management.php");
        exit;
        
    } catch (Exception $e) {
        $_SESSION['error_message'] = "Error generating tax declaration: " . $e->getMessage();
    }
}

// Get owner information
$owner = null;
$properties = [];
$co_owners = [];

if ($owner_id && $tdn) {
    // Get main owner
    $owner_stmt = $pdo->prepare("SELECT * FROM owner WHERE Owner_ID = ? AND TDN = ?");
    $owner_stmt->execute([$owner_id, $tdn]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($owner) {
        // Get co-owners
        $co_owner_stmt = $pdo->prepare("
            SELECT * FROM owner 
            WHERE TDN = ? AND Owner_ID != ? 
            ORDER BY Lname, Fname
        ");
        $co_owner_stmt->execute([$tdn, $owner_id]);
        $co_owners = $co_owner_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get properties with assessment values
        $property_stmt = $pdo->prepare("
            SELECT p.*, a.Assessment_Value, a.Kind as property_type, c.class_name as classification_name
            FROM property p
            LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN classification c ON a.classification_id = c.class_id
            WHERE p.TDN = ?
            ORDER BY a.Kind, a.Assessment_Value DESC
        ");
        $property_stmt->execute([$tdn]);
        $properties = $property_stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Get available years
$current_year = date('Y');
$years = range($current_year, $current_year - 5);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Tax Declaration - TMCR & GIS</title>
    <!-- AdminLTE 3 CSS (includes Bootstrap 4) -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        
        .main-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .content-header {
            background: white;
            border-bottom: 1px solid #dee2e6;
            padding: 1rem 0;
        }
        
        .card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px 10px 0 0 !important;
            border: none;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            border-radius: 6px;
            padding: 0.5rem 1.5rem;
            font-weight: 500;
        }
        
        .btn-primary:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
        }
        
        .form-control, .form-select {
            border-radius: 6px;
            border: 1px solid #dee2e6;
            padding: 0.5rem 0.75rem;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .table {
            border-radius: 8px;
            overflow: hidden;
        }
        
        .table thead th {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            font-weight: 600;
        }
        
        .table tbody tr:hover {
            background-color: rgba(102, 126, 234, 0.05);
        }
        
        .owner-info {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .property-card {
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 1rem;
            margin-bottom: 1rem;
            background: white;
        }
        
        .calculation-summary {
            background: linear-gradient(135deg, #28a745 0%, #20c997 100%);
            color: white;
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .alert {
            border-radius: 8px;
            border: none;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini">
    <div class="wrapper">
        <!-- Include sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Content Wrapper -->
        <div class="content-wrapper">
            <!-- Content Header -->
            <div class="content-header">
                <div class="container-fluid">
                    <div class="row mb-2">
                        <div class="col-sm-6">
                            <h1 class="m-0">
                                <i class="fas fa-plus-circle me-2"></i>Generate Tax Declaration
                            </h1>
                        </div>
                        <div class="col-sm-6">
                            <ol class="breadcrumb float-sm-right">
                                <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                                <li class="breadcrumb-item"><a href="tax_declaration_management.php">Tax Declaration</a></li>
                                <li class="breadcrumb-item active">Generate</li>
                            </ol>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main content -->
            <section class="content">
                <div class="container-fluid">
                    <!-- Error/Success Messages -->
                    <?php if (isset($_SESSION['error_message'])): ?>
                        <div class="alert alert-danger alert-dismissible fade show">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            <?php echo $_SESSION['error_message']; unset($_SESSION['error_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_SESSION['success_message'])): ?>
                        <div class="alert alert-success alert-dismissible fade show">
                            <i class="fas fa-check-circle me-2"></i>
                            <?php echo $_SESSION['success_message']; unset($_SESSION['success_message']); ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <?php if ($owner): ?>
                        <!-- Owner Information -->
                        <div class="owner-info">
                            <div class="row">
                                <div class="col-md-8">
                                    <h4 class="mb-3">
                                        <i class="fas fa-user me-2"></i>Property Owner Information
                                    </h4>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p><strong>Name:</strong> <?php echo htmlspecialchars(trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . $owner['Mname'])); ?></p>
                                            <p><strong>PIN:</strong> <?php echo htmlspecialchars($owner['PIN']); ?></p>
                                            <p><strong>TDN:</strong> <?php echo htmlspecialchars($owner['TDN']); ?></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p><strong>Address:</strong> <?php echo htmlspecialchars($owner['Address']); ?></p>
                                            <p><strong>Barangay:</strong> <?php echo htmlspecialchars($owner['Barangay']); ?></p>
                                            <p><strong>District:</strong> <?php echo htmlspecialchars($owner['District']); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <?php if (!empty($co_owners)): ?>
                                        <h5><i class="fas fa-users me-2"></i>Co-Owners</h5>
                                        <?php foreach ($co_owners as $co_owner): ?>
                                            <p class="mb-1">
                                                <small><?php echo htmlspecialchars(trim($co_owner['Lname'] . ', ' . $co_owner['Fname'] . ' ' . $co_owner['Mname'])); ?></small>
                                            </p>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Properties Information -->
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">
                                    <i class="fas fa-building me-2"></i>Properties
                                </h3>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($properties)): ?>
                                    <div class="table-responsive">
                                        <table class="table table-striped">
                                            <thead>
                                                <tr>
                                                    <th>Property Type</th>
                                                    <th>Classification</th>
                                                    <th>Assessed Value</th>
                                                    <th>Tax Amount (1%)</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php 
                                                $total_assessed = 0;
                                                $total_tax = 0;
                                                foreach ($properties as $property): 
                                                    $tax_amount = $property['Assessment_Value'] * 0.01;
                                                    $total_assessed += $property['Assessment_Value'];
                                                    $total_tax += $tax_amount;
                                                ?>
                                                    <tr>
                                                        <td><?php echo htmlspecialchars($property['property_type']); ?></td>
                                                        <td><?php echo htmlspecialchars($property['classification_name'] ?? 'N/A'); ?></td>
                                                        <td>₱<?php echo number_format($property['Assessment_Value'], 2); ?></td>
                                                        <td>₱<?php echo number_format($tax_amount, 2); ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                            <tfoot>
                                                <tr class="table-success">
                                                    <th colspan="2">TOTAL</th>
                                                    <th>₱<?php echo number_format($total_assessed, 2); ?></th>
                                                    <th>₱<?php echo number_format($total_tax, 2); ?></th>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-building fa-3x text-muted mb-3"></i>
                                        <h5>No Properties Found</h5>
                                        <p class="text-muted">No properties are registered for this TDN.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Generate Declaration Form -->
                        <?php if (!empty($properties)): ?>
                            <div class="card">
                                <div class="card-header">
                                    <h3 class="card-title">
                                        <i class="fas fa-file-invoice me-2"></i>Generate Tax Declaration
                                    </h3>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="">
                                        <input type="hidden" name="owner_id" value="<?php echo $owner_id; ?>">
                                        <input type="hidden" name="tdn" value="<?php echo $tdn; ?>">
                                        
                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="year" class="form-label">Tax Year</label>
                                                    <select class="form-select" id="year" name="year" required>
                                                        <?php foreach ($years as $y): ?>
                                                            <option value="<?php echo $y; ?>" <?php echo ($y == $year) ? 'selected' : ''; ?>>
                                                                <?php echo $y; ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="mb-3">
                                                    <label for="declaration_type" class="form-label">Declaration Type</label>
                                                    <select class="form-select" id="declaration_type" name="declaration_type" required>
                                                        <option value="annual">Annual Tax Declaration</option>
                                                        <option value="amended">Amended Declaration</option>
                                                        <option value="supplementary">Supplementary Declaration</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="mb-3">
                                            <label for="notes" class="form-label">Notes (Optional)</label>
                                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                                      placeholder="Additional notes or remarks..."></textarea>
                                        </div>
                                        
                                        <!-- Calculation Summary -->
                                        <div class="calculation-summary">
                                            <div class="row text-center">
                                                <div class="col-md-4">
                                                    <h5>Total Assessed Value</h5>
                                                    <h3>₱<?php echo number_format($total_assessed, 2); ?></h3>
                                                </div>
                                                <div class="col-md-4">
                                                    <h5>Tax Rate</h5>
                                                    <h3>1.00%</h3>
                                                </div>
                                                <div class="col-md-4">
                                                    <h5>Total Tax Due</h5>
                                                    <h3>₱<?php echo number_format($total_tax, 2); ?></h3>
                                                </div>
                                            </div>
                                        </div>
                                        
                                        <div class="text-center mt-4">
                                            <button type="submit" name="generate_declaration" class="btn btn-primary btn-lg">
                                                <i class="fas fa-file-invoice me-2"></i>Generate Tax Declaration
                                            </button>
                                            <a href="tax_declaration_management.php" class="btn btn-secondary btn-lg ms-2">
                                                <i class="fas fa-arrow-left me-2"></i>Back to Management
                                            </a>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endif; ?>

                    <?php else: ?>
                        <!-- No Owner Selected -->
                        <div class="card">
                            <div class="card-body text-center py-5">
                                <i class="fas fa-user-slash fa-4x text-muted mb-4"></i>
                                <h3>No Owner Selected</h3>
                                <p class="text-muted">Please select an owner from the Tax Declaration Management page to generate a tax declaration.</p>
                                <a href="tax_declaration_management.php" class="btn btn-primary">
                                    <i class="fas fa-arrow-left me-2"></i>Back to Management
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </div>
    </div>

    <!-- Scripts -->
    <!-- AdminLTE 3 JS (includes Bootstrap 4) -->
    <script src="dist/js/adminlte.min.js"></script>
</body>
</html>
