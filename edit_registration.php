<?php
session_start();
require 'db_connect.php';

// Check if owner is logged in
if (!isset($_SESSION['owner_id'])) {
    header('Location: owner_login.php');
    exit();
}

$property_owner_id = $_SESSION['owner_id'];
$registration_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$success_message = '';
$error_message = '';

// Fetch registration details
try {
    $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ? AND submitted_by_owner_id = ?");
    $stmt->execute([$registration_id, $property_owner_id]);
    $registration = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$registration) {
        $error_message = "Registration not found or you don't have permission to edit it.";
    } elseif (!in_array($registration['status'], ['pending', 'cancelled', 'declined'])) {
        $error_message = "Cannot edit this registration. It has already been processed.";
    }
} catch (PDOException $e) {
    $error_message = "Error fetching registration: " . $e->getMessage();
    $registration = null;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_registration'])) {
    try {
        $update_stmt = $pdo->prepare("
            UPDATE pending_registrations SET
                fname = ?, mname = ?, lname = ?, pin = ?,
                kind_of_property = ?, classification = ?, unit_value = ?,
                actual_use = ?, lot_no = ?, address = ?, barangay = ?, area = ?
            WHERE id = ? AND submitted_by_owner_id = ? AND status IN ('pending', 'cancelled', 'declined')
        ");
        
        $update_stmt->execute([
            $_POST['fname'],
            $_POST['mname'],
            $_POST['lname'],
            $_POST['pin'],
            $_POST['kind_of_property'],
            $_POST['classification'],
            $_POST['unit_value'],
            $_POST['actual_use'],
            $_POST['lot_no'],
            $_POST['address'],
            $_POST['barangay'],
            $_POST['area'],
            $registration_id,
            $property_owner_id
        ]);
        
        if ($update_stmt->rowCount() > 0) {
            $success_message = "Registration updated successfully!";
            // Refresh registration data
            $stmt = $pdo->prepare("SELECT * FROM pending_registrations WHERE id = ? AND submitted_by_owner_id = ?");
            $stmt->execute([$registration_id, $property_owner_id]);
            $registration = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error_message = "No changes were made or registration could not be updated.";
        }
    } catch (PDOException $e) {
        $error_message = "Error updating registration: " . $e->getMessage();
    }
}

include 'includes/header.php';
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Registration - TMCR & GIS System</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <style>
        /* Cache bust: v2.0 - Enhanced shadow styling with !important */
        .form-card {
            border: none;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .form-card .card-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            padding: 25px 30px;
        }
        
        .form-card .card-body {
            padding: 30px;
        }
        
        .form-group label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 8px;
        }
        
        .form-control {
            border-radius: 8px;
            border: 2px solid #e9ecef;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        
        .btn-custom {
            border-radius: 8px;
            padding: 12px 25px;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
        }
        
        .section-title {
            color: #667eea;
            font-weight: 600;
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 2px solid #e9ecef;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            background: #f8f9fa;
            border-radius: 15px;
            margin: 20px 0;
        }
        
        .empty-state i {
            color: #adb5bd;
            margin-bottom: 20px;
        }
        
        .empty-state h5 {
            color: #6c757d;
            margin-bottom: 10px;
        }
        
        .empty-state p {
            color: #adb5bd;
            margin-bottom: 25px;
        }
        
        /* Table styling for edit form */
        .table {
            margin-bottom: 0;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table th {
            border: none;
            padding: 15px;
            font-weight: 600;
            font-size: 1.1rem;
        }
        
        .table td {
            border: 1px solid #dee2e6;
            padding: 20px;
            vertical-align: top;
            background-color: #ffffff;
        }
        
        .table tbody tr:hover td {
            background-color: #f8f9fa;
        }
        
        .table-bordered {
            border: 2px solid #dee2e6;
        }
        
        .table-bordered th,
        .table-bordered td {
            border: 1px solid #dee2e6;
        }
        
        .table-striped tbody tr:nth-of-type(odd) td {
            background-color: #f8f9fa;
        }
        
        .table-striped tbody tr:nth-of-type(even) td {
            background-color: #ffffff;
        }
        
        /* Form styling within table cells */
        .table .form-group {
            margin-bottom: 1rem;
        }
        
        .table .form-group:last-child {
            margin-bottom: 0;
        }
        
        .table label {
            font-weight: 600;
            color: #495057;
            margin-bottom: 5px;
            display: block;
        }
        
        .table .form-control {
            border-radius: 6px !important;
            border: 1px solid #e5e7eb !important;
            padding: 8px 12px !important;
            transition: all 0.3s ease !important;
            width: 100% !important;
            box-sizing: border-box !important;
            font-family: inherit !important;
            font-size: 14px !important;
            line-height: 1.4 !important;
            background-color: #ffffff !important;
            color: #374151 !important;
            text-align: center !important;
            font-weight: 400 !important;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08) !important;
            height: 38px !important;
        }
        
        /* Text input specific improvements */
        .table input.form-control {
            text-overflow: ellipsis !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            border-radius: 6px !important;
            border: 1px solid #e5e7eb !important;
            background-color: #ffffff !important;
            color: #374151 !important;
            text-align: center !important;
            padding: 8px 12px !important;
            font-size: 14px !important;
            font-weight: 400 !important;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08) !important;
            transition: all 0.3s ease !important;
            height: 38px !important;
        }
        
        .table input.form-control:focus {
            border-color: #9ca3af !important;
            box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.1) !important;
            outline: none !important;
            background-color: #ffffff !important;
        }
        
        /* Number input improvements */
        .table input[type="number"].form-control {
            appearance: textfield !important;
            -moz-appearance: textfield !important;
            border-radius: 6px !important;
            border: 1px solid #e5e7eb !important;
            background-color: #ffffff !important;
            color: #374151 !important;
            text-align: center !important;
            padding: 8px 12px !important;
            font-size: 14px !important;
            font-weight: 400 !important;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08) !important;
            transition: all 0.3s ease !important;
            height: 38px !important;
        }
        
        .table input[type="number"].form-control:focus {
            border-color: #9ca3af !important;
            box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.1) !important;
            outline: none !important;
            background-color: #ffffff !important;
        }
        
        .table input[type="number"].form-control::-webkit-outer-spin-button,
        .table input[type="number"].form-control::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        
        .table .form-control:focus {
            border-color: #9ca3af;
            box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.1);
            outline: none;
            background-color: #ffffff;
        }
        
        .table select.form-control {
            cursor: pointer !important;
            text-overflow: ellipsis !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            padding: 8px 30px 8px 12px !important;
            min-height: 38px !important;
            height: 38px !important;
            line-height: 1.4 !important;
            vertical-align: middle !important;
            border-radius: 6px !important;
            border: 1px solid #e5e7eb !important;
            background-color: #ffffff !important;
            color: #374151 !important;
            text-align: center !important;
            font-weight: 400 !important;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08) !important;
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236b7280' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e") !important;
            background-position: right 10px center !important;
            background-repeat: no-repeat !important;
            background-size: 14px !important;
            appearance: none !important;
            -webkit-appearance: none !important;
            -moz-appearance: none !important;
            display: flex !important;
            align-items: center !important;
            font-size: 14px !important;
        }
        
        .table select.form-control:focus {
            background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%23667eea' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e") !important;
            border-color: #9ca3af !important;
            box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.1) !important;
            outline: none !important;
        }
        
        /* Dropdown option styling */
        .table select.form-control option {
            padding: 10px 12px;
            white-space: normal;
            word-wrap: break-word;
            line-height: 1.6;
            min-height: 36px;
            display: flex;
            align-items: center;
            font-size: 14px;
            font-weight: 400;
            background-color: #ffffff;
            color: #495057;
        }
        
        /* Fix text alignment in dropdowns */
        .table select.form-control option:checked {
            background-color: #667eea;
            color: white;
        }
        
        /* Ensure dropdown options don't clip */
        .table select.form-control option:hover {
            background-color: #f8f9fa;
        }
        
        .table textarea.form-control {
            resize: vertical !important;
            min-height: 60px !important;
            border-radius: 6px !important;
            border: 1px solid #e5e7eb !important;
            background-color: #ffffff !important;
            color: #374151 !important;
            text-align: center !important;
            padding: 8px 12px !important;
            font-size: 14px !important;
            font-weight: 400 !important;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08) !important;
            transition: all 0.3s ease !important;
            line-height: 1.4 !important;
        }
        
        .table textarea.form-control:focus {
            border-color: #9ca3af !important;
            box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.1) !important;
            outline: none !important;
            background-color: #ffffff !important;
        }
        
        /* Responsive table adjustments */
        @media (max-width: 768px) {
            .table {
                display: block;
                width: 100%;
                overflow-x: auto;
                white-space: nowrap;
            }
            
            .table th,
            .table td {
                white-space: normal;
                min-width: 200px;
            }
            
            /* Mobile dropdown improvements */
            .table select.form-control {
                font-size: 16px; /* Prevents zoom on iOS */
                padding: 10px 35px 10px 12px;
                min-height: 42px;
                height: 42px;
                line-height: 1.4;
                vertical-align: middle;
            }
            
            .table .form-control {
                font-size: 16px;
                padding: 10px 12px;
                border-radius: 6px;
                border: 1px solid #e5e7eb;
                background-color: #ffffff;
                color: #374151;
                text-align: center;
                box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08);
                height: 42px;
            }
            
            .table td {
                padding: 15px 10px;
            }
            
            .table th {
                padding: 12px 10px;
                font-size: 1rem;
            }
        }
        
        /* Extra small devices */
        @media (max-width: 576px) {
            .table th,
            .table td {
                min-width: 150px;
                padding: 10px 8px;
            }
            
            .table select.form-control,
            .table input.form-control,
            .table textarea.form-control {
                font-size: 14px;
                padding: 8px 12px;
                border-radius: 6px;
                border: 1px solid #e5e7eb;
                background-color: #ffffff;
                color: #374151;
                text-align: center;
                box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08);
                height: 38px;
            }
            
            .table select.form-control {
                padding: 8px 30px 8px 12px;
                min-height: 38px;
                height: 38px;
                line-height: 1.4;
                background-position: right 10px center;
            }
        }
        
        /* Large screens - ensure proper spacing */
        @media (min-width: 1200px) {
            .table td {
                padding: 25px;
            }
            
            .table th {
                padding: 20px;
                font-size: 1.2rem;
            }
            
            .table .form-control {
                padding: 10px 14px;
                font-size: 1rem;
                border-radius: 6px;
                border: 1px solid #e5e7eb;
                background-color: #ffffff;
                color: #374151;
                text-align: center;
                box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08);
                height: 40px;
            }
            
            .table select.form-control {
                padding: 10px 35px 10px 14px;
                min-height: 40px;
                height: 40px;
                line-height: 1.4;
            }
        }
        
        /* Cross-browser compatibility for text clipping */
        .table select.form-control {
            /* Webkit browsers (Chrome, Safari, Edge) */
            -webkit-box-sizing: border-box;
            -moz-box-sizing: border-box;
            box-sizing: border-box;
            
            /* Firefox specific */
            -moz-appearance: none;
            -webkit-appearance: none;
            appearance: none;
            
            /* Ensure text doesn't get clipped */
            overflow: visible;
            text-overflow: clip;
            
            /* Better text rendering */
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
        }
        
        /* Specific fixes for different browsers */
        @supports (-webkit-appearance: none) {
            .table select.form-control {
                padding-top: 13px;
                padding-bottom: 13px;
            }
        }
        
        @supports (appearance: none) {
            .table select.form-control {
                padding-top: 12px;
                padding-bottom: 12px;
            }
        }
        
        /* Hover effects for minimalist design */
        .table .form-control:hover {
            border-color: #9ca3af;
            box-shadow: 0 3px 6px 0 rgba(0, 0, 0, 0.12);
        }
        
        /* Placeholder styling */
        .table .form-control::placeholder {
            color: #9ca3af;
            font-weight: 400;
            text-align: center;
        }
        
        /* Disabled state styling */
        .table .form-control:disabled {
            background-color: #f9fafb;
            color: #9ca3af;
            border-color: #e5e7eb;
            cursor: not-allowed;
            opacity: 0.6;
        }
        
        /* Active state styling */
        .table .form-control:active {
            border-color: #9ca3af;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1);
        }
        
        /* Force override all form controls - Ultimate specificity */
        body .table input.form-control,
        body .table select.form-control,
        body .table textarea.form-control {
            border: 1px solid #e5e7eb !important;
            background-color: #ffffff !important;
            box-shadow: 0 2px 4px 0 rgba(0, 0, 0, 0.08) !important;
            border-radius: 6px !important;
            text-align: center !important;
            height: 38px !important;
            padding: 8px 12px !important;
        }
    </style>
</head>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<?php include 'includes/owner_sidebar.php'; ?>

<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1><i class="fas fa-edit"></i> Edit Registration</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="owner_dashboard.php">Dashboard</a></li>
                        <li class="breadcrumb-item"><a href="owner_revision_status.php">Property Status</a></li>
                        <li class="breadcrumb-item active">Edit Registration</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h5><i class="icon fas fa-ban"></i> Error!</h5>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Success!</h5>
                    <?php echo htmlspecialchars($success_message); ?>
                </div>
            <?php endif; ?>

            <?php if ($registration): ?>
                <div class="card form-card">
                    <div class="card-header">
                        <h3 class="card-title">
                            <i class="fas fa-edit"></i> Edit Registration #<?php echo $registration['id']; ?>
                        </h3>
                    </div>
                    <form method="POST">
                        <div class="card-body">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th width="50%" class="text-center bg-primary text-white">
                                            <i class="fas fa-user mr-2"></i> Property Owner Information
                                        </th>
                                        <th width="50%" class="text-center bg-success text-white">
                                            <i class="fas fa-home mr-2"></i> Property Information
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <div class="form-group mb-3">
                                                <label for="fname">First Name *</label>
                                                <input type="text" class="form-control" id="fname" name="fname" 
                                                       value="<?php echo htmlspecialchars($registration['fname'] ?? ''); ?>" required>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="mname">Middle Name</label>
                                                <input type="text" class="form-control" id="mname" name="mname" 
                                                       value="<?php echo htmlspecialchars($registration['mname'] ?? ''); ?>">
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="lname">Last Name *</label>
                                                <input type="text" class="form-control" id="lname" name="lname" 
                                                       value="<?php echo htmlspecialchars($registration['lname'] ?? ''); ?>" required>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="pin">PIN *</label>
                                                <input type="text" class="form-control" id="pin" name="pin" 
                                                       value="<?php echo htmlspecialchars($registration['pin'] ?? ''); ?>" required>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="form-group mb-3">
                                                <label for="kind_of_property">Property Kind *</label>
                                                <select class="form-control" id="kind_of_property" name="kind_of_property" required>
                                                    <option value="">Select Property Kind</option>
                                                    <option value="Land" <?php echo ($registration['kind_of_property'] ?? '') === 'Land' ? 'selected' : ''; ?>>Land</option>
                                                    <option value="Building" <?php echo ($registration['kind_of_property'] ?? '') === 'Building' ? 'selected' : ''; ?>>Building</option>
                                                    <option value="Machinery" <?php echo ($registration['kind_of_property'] ?? '') === 'Machinery' ? 'selected' : ''; ?>>Machinery</option>
                                                </select>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="classification">Classification *</label>
                                                <select class="form-control" id="classification" name="classification" required>
                                                    <option value="">Select Classification</option>
                                                    <option value="Agricultural" <?php echo ($registration['classification'] ?? '') === 'Agricultural' ? 'selected' : ''; ?>>Agricultural</option>
                                                    <option value="Commercial" <?php echo ($registration['classification'] ?? '') === 'Commercial' ? 'selected' : ''; ?>>Commercial</option>
                                                    <option value="Industrial" <?php echo ($registration['classification'] ?? '') === 'Industrial' ? 'selected' : ''; ?>>Industrial</option>
                                                    <option value="Residential" <?php echo ($registration['classification'] ?? '') === 'Residential' ? 'selected' : ''; ?>>Residential</option>
                                                </select>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="unit_value">Unit Value *</label>
                                                <input type="number" class="form-control" id="unit_value" name="unit_value" 
                                                       value="<?php echo htmlspecialchars($registration['unit_value'] ?? ''); ?>" 
                                                       step="0.01" min="0" required>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="actual_use">Actual Use</label>
                                                <input type="text" class="form-control" id="actual_use" name="actual_use" 
                                                       value="<?php echo htmlspecialchars($registration['actual_use'] ?? ''); ?>">
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="lot_no">Lot Number</label>
                                                <input type="text" class="form-control" id="lot_no" name="lot_no" 
                                                       value="<?php echo htmlspecialchars($registration['lot_no'] ?? ''); ?>">
                                            </div>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td>
                                            <div class="form-group mb-3">
                                                <label for="address">Address *</label>
                                                <textarea class="form-control" id="address" name="address" rows="3" required><?php echo htmlspecialchars($registration['address'] ?? ''); ?></textarea>
                                            </div>
                                        </td>
                                        <td>
                                            <div class="form-group mb-3">
                                                <label for="barangay">Barangay *</label>
                                                <input type="text" class="form-control" id="barangay" name="barangay" 
                                                       value="<?php echo htmlspecialchars($registration['barangay'] ?? ''); ?>" required>
                                            </div>
                                            <div class="form-group mb-3">
                                                <label for="area">Area (sqm) *</label>
                                                <input type="number" class="form-control" id="area" name="area" 
                                                       value="<?php echo htmlspecialchars($registration['area'] ?? ''); ?>" 
                                                       step="0.01" min="0" required>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer">
                            <button type="submit" name="update_registration" class="btn btn-primary btn-custom">
                                <i class="fas fa-save"></i> Update Registration
                            </button>
                            <a href="owner_revision_status.php" class="btn btn-secondary btn-custom">
                                <i class="fas fa-arrow-left"></i> Back to Property Status
                            </a>
                        </div>
                    </form>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <i class="fas fa-exclamation-triangle fa-4x"></i>
                    <h5>Registration Not Found</h5>
                    <p>The registration you're trying to edit was not found or you don't have permission to edit it.</p>
                    <a href="owner_revision_status.php" class="btn btn-primary btn-custom">
                        <i class="fas fa-arrow-left"></i> Back to Property Status
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

</div>

<script src="plugins/jquery/jquery.min.js"></script>
<script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
<script src="dist/js/adminlte.min.js"></script>

<script>
$(document).ready(function() {
    // Enhance dropdown functionality
    $('.table select.form-control').each(function() {
        var $select = $(this);
        var $option = $select.find('option:selected');
        
        // Set minimum width based on content
        var minWidth = Math.max($option.text().length * 8, 150);
        $select.css('min-width', minWidth + 'px');
        
        // Ensure proper height for text visibility
        var computedStyle = window.getComputedStyle($select[0]);
        var fontSize = parseFloat(computedStyle.fontSize);
        var lineHeight = parseFloat(computedStyle.lineHeight);
        
            // Set minimum height to ensure text is not clipped
            var minHeight = Math.max(fontSize * lineHeight + 16, 38); // 16px for padding
            $select.css('min-height', minHeight + 'px');
        
        // Handle text overflow for long options
        $select.on('change', function() {
            var selectedText = $(this).find('option:selected').text();
            if (selectedText.length > 20) {
                $(this).attr('title', selectedText);
            } else {
                $(this).removeAttr('title');
            }
            
            // Recalculate height after change
            var newComputedStyle = window.getComputedStyle(this);
            var newFontSize = parseFloat(newComputedStyle.fontSize);
            var newLineHeight = parseFloat(newComputedStyle.lineHeight);
            var newMinHeight = Math.max(newFontSize * newLineHeight + 16, 38);
            $(this).css('min-height', newMinHeight + 'px');
        });
        
        // Initial title setting
        var selectedText = $select.find('option:selected').text();
        if (selectedText.length > 20) {
            $select.attr('title', selectedText);
        }
        
        // Force browser to recalculate layout
        $select[0].offsetHeight;
    });
    
    // Improve form validation feedback
    $('form').on('submit', function(e) {
        var isValid = true;
        
        // Check required fields
        $('.table .form-control[required]').each(function() {
            if (!$(this).val().trim()) {
                $(this).addClass('is-invalid');
                isValid = false;
            } else {
                $(this).removeClass('is-invalid');
            }
        });
        
        if (!isValid) {
            e.preventDefault();
            alert('Please fill in all required fields.');
        }
    });
    
    // Remove invalid class on input
    $('.table .form-control').on('input change', function() {
        $(this).removeClass('is-invalid');
    });
    
    // Auto-resize textarea
    $('.table textarea.form-control').each(function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
    
    $('.table textarea.form-control').on('input', function() {
        this.style.height = 'auto';
        this.style.height = (this.scrollHeight) + 'px';
    });
});

// Add CSS for validation states
document.addEventListener('DOMContentLoaded', function() {
    var style = document.createElement('style');
    style.textContent = `
        .table .form-control.is-invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 0.2rem rgba(220, 53, 69, 0.25);
        }
        
        .table .form-control.is-valid {
            border-color: #28a745;
            box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.25);
        }
        
        .table select.form-control:disabled {
            background-color: #e9ecef;
            opacity: 0.6;
            cursor: not-allowed;
        }
        
        .table .form-control:disabled {
            background-color: #e9ecef;
            opacity: 0.6;
            cursor: not-allowed;
        }
    `;
    document.head.appendChild(style);
});
</script>

<?php include 'includes/footer.php'; ?>
</body>
</html>
