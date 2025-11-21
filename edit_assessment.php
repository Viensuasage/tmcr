<?php
session_start();
require 'db_connect.php';

// Allow superadmin, admin, and operator to access (operators have full functionality except assessment level modifications)
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

$assessment_id = $_GET['id'] ?? null;

if (!$assessment_id || !is_numeric($assessment_id)) {
    $_SESSION['error'] = "Invalid Assessment ID";
    header("Location: assessment_management.php");
    exit;
}

// Handle form submission for updating assessment
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $kind = $_POST['kind'];
    $class = $_POST['class'];
    $actual_use = $_POST['actual_use'];
    $sub_class = $_POST['sub_class'];
    $area = $_POST['area'];
    $unit_value = $_POST['unit_value'];
    $base_market = $_POST['base_market'];
    $adjusted_market_value = $_POST['adjusted_market_value'];
    $assessment_level = $_POST['assessment_level'];
    $assessment_value = $_POST['assessment_value'];
    $tax_rate = $_POST['tax_rate'] ?? 0;
    $tax_amount = $_POST['tax_amount'] ?? 0;

    try {
        $stmt = $pdo->prepare("UPDATE assessment SET 
            kind = ?, class = ?, actual_use = ?, sub_class = ?, 
            area = ?, unit_value = ?, base_market = ?, 
            adjusted_market_value = ?, assessment_level = ?, 
            Market_Value = ?, tax_rate = ?, tax_amount = ?
            WHERE id = ?");
        
        $stmt->execute([
            $kind, $class, $actual_use, $sub_class, $area, $unit_value,
            $base_market, $adjusted_market_value, $assessment_level,
            $assessment_value, $tax_rate, $tax_amount, $assessment_id
        ]);

        $_SESSION['success'] = "Assessment updated successfully!";
        header("Location: assessment_management.php");
        exit;
    } catch (PDOException $e) {
        $_SESSION['error'] = "Error updating assessment: " . $e->getMessage();
    }
}

// Fetch assessment data
try {
    $stmt = $pdo->prepare("
        SELECT 
            a.*, p.Property_Identification_No, p.Barangay,
            o.Fname, o.Mname, o.Lname
        FROM assessment a
        LEFT JOIN property p ON a.Property_ID = p.Property_ID
        LEFT JOIN owner o ON p.Owner_ID = o.owner_id
        WHERE a.id = ?
    ");
    $stmt->execute([$assessment_id]);
    $assessment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$assessment) {
        $_SESSION['error'] = "Assessment not found";
        header("Location: assessment_management.php");
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['error'] = "Error fetching assessment: " . $e->getMessage();
    header("Location: assessment_management.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>TMCR & GIS | Edit Assessment</title>
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <style>
        :root {
            --primary-blue: #1e88e5;
            --light-blue: #90caf9;
            --sky-blue: #87CEEB;
            --light-yellow: #FFFACD;
            --gold: #FFD700;
        }
        
        body { 
            background: linear-gradient(to bottom, #f0f8ff, #e6f7ff);
            font-family: 'Source Sans Pro', sans-serif;
        }
        
        .card {
            border-radius: 10px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
            border: none;
        }
        
        .card-header {
            background: linear-gradient(to right, var(--primary-blue), var(--sky-blue));
            color: white;
            font-weight: bold;
            border-radius: 10px 10px 0 0 !important;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="content-wrapper">
        <section class="content-header">
            <div class="container-fluid">
                <h1>Edit Assessment</h1>
            </div>
        </section>

        <section class="content">
            <div class="container-fluid">
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header" style="background: #f8f9fa; color: #333;">
                        <h3 class="card-title" style="color: #333;">Edit Assessment for <?= htmlspecialchars($assessment['Fname'] . ' ' . $assessment['Lname']) ?></h3>
                        <div class="card-tools">
                            <a href="assessment_management.php" class="btn btn-secondary btn-sm">
                                <i class="fas fa-arrow-left"></i> Back to List
                            </a>
                        </div>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Property Owner</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($assessment['Fname'] . ' ' . $assessment['Mname'] . ' ' . $assessment['Lname']) ?>" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Property PIN</label>
                                        <input type="text" class="form-control" value="<?= htmlspecialchars($assessment['Property_Identification_No']) ?>" readonly>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Kind</label>
                                                                                 <input type="text" name="kind" class="form-control" value="<?= htmlspecialchars($assessment['kind']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Class</label>
                                                                                 <input type="text" name="class" class="form-control" value="<?= htmlspecialchars($assessment['class']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Actual Use</label>
                                                                                 <input type="text" name="actual_use" class="form-control" value="<?= htmlspecialchars($assessment['actual_use']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Sub Class</label>
                                                                                 <input type="text" name="sub_class" class="form-control" value="<?= htmlspecialchars($assessment['sub_class']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Area (sq.m)</label>
                                                                                 <input type="number" name="area" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['area']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Unit Value</label>
                                                                                 <input type="number" name="unit_value" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['unit_value']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Base Market Value</label>
                                                                                 <input type="number" name="base_market" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['base_market']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Adjusted Market Value</label>
                                                                                 <input type="number" name="adjusted_market_value" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['adjusted_market_value']) ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Assessment Level (%)</label>
                                                                                 <input type="number" name="assessment_level" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['assessment_level']) ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Assessment Value</label>
                                                                                 <input type="number" name="assessment_value" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['Market_Value']) ?>" required>
                                    </div>
                                </div>
                            </div>

                                                         <div class="row">
                                 <div class="col-md-6">
                                     <div class="form-group">
                                         <label>Tax Rate (%)</label>
                                         <input type="number" name="tax_rate" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['tax_rate'] ?? 0) ?>" required>
                                     </div>
                                 </div>
                                 <div class="col-md-6">
                                     <div class="form-group">
                                         <label>Tax Amount</label>
                                         <input type="number" name="tax_amount" step="0.01" class="form-control" value="<?= htmlspecialchars($assessment['tax_amount'] ?? 0) ?>" required>
                                     </div>
                                 </div>
                             </div>

                            <div class="text-center mt-4">
                                <button type="submit" class="btn btn-primary btn-lg">
                                    <i class="fas fa-save"></i> Update Assessment
                                </button>
                                <a href="assessment_management.php" class="btn btn-secondary btn-lg ml-2">
                                    <i class="fas fa-times"></i> Cancel
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </section>
    </div> <!-- End content-wrapper -->

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
</div> <!-- End wrapper -->

<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>
</body>
</html>