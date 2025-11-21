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
$declaration_id = $_GET['id'] ?? '';
$owner_id = $_GET['owner_id'] ?? '';
$tdn = $_GET['tdn'] ?? '';

$declaration = null;
$owner = null;
$properties = [];
$declaration_properties = [];

// Get declaration data
if ($declaration_id) {
    // Get declaration details
    $declaration_stmt = $pdo->prepare("
        SELECT td.*, u.full_name as created_by_name
        FROM tax_declarations td
        LEFT JOIN users u ON td.created_by = u.user_id
        WHERE td.declaration_id = ?
    ");
    $declaration_stmt->execute([$declaration_id]);
    $declaration = $declaration_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($declaration) {
        $owner_id = $declaration['owner_id'];
        $tdn = $declaration['tdn'];
    }
}

// Get owner and property information
if ($owner_id && $tdn) {
    // Get owner information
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
        
        // Get declaration properties if declaration exists
        if ($declaration) {
            $declaration_property_stmt = $pdo->prepare("
                SELECT tdp.*, p.property_type, c.classification_name, a.tax_rate, a.area, a.actual_use, a.assessment_level, a.adjusted_market_value as market_value
                FROM tax_declaration_properties tdp
                LEFT JOIN property p ON tdp.property_id = p.property_id
                LEFT JOIN classification c ON p.classification_id = c.classification_id
                LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                WHERE tdp.declaration_id = ?
                ORDER BY p.property_type, tdp.assessed_value DESC
            ");
            $declaration_property_stmt->execute([$declaration_id]);
            $declaration_properties = $declaration_property_stmt->fetchAll(PDO::FETCH_ASSOC);
        }
    }
}

// If no declaration exists but we have owner info, create a preview
if (!$declaration && $owner && !empty($properties)) {
    $total_assessed_value = array_sum(array_column($properties, 'Assessment_Value'));
    $tax_rate = 0.01;
    $total_tax = $total_assessed_value * $tax_rate;
    $current_year = date('Y');
    $declaration_number = 'TD-' . $current_year . '-' . str_pad($owner_id, 6, '0', STR_PAD_LEFT);
    
    // Create a preview declaration object
    $declaration = [
        'declaration_number' => $declaration_number,
        'year' => $current_year,
        'declaration_type' => 'annual',
        'total_assessed_value' => $total_assessed_value,
        'tax_rate' => $tax_rate,
        'total_tax' => $total_tax,
        'status' => 'preview',
        'created_at' => date('Y-m-d H:i:s'),
        'created_by_name' => $_SESSION['full_name'] ?? 'Current User'
    ];
    
    // Create preview declaration properties
    foreach ($properties as $property) {
        $declaration_properties[] = [
            'property_type' => $property['property_type'],
            'classification_name' => $property['classification_name'],
            'assessed_value' => $property['Assessment_Value'],
            'tax_amount' => $property['Assessment_Value'] * $tax_rate
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Print Tax Declaration - TMCR & GIS</title>
    <!-- AdminLTE 3 CSS (includes Bootstrap 4) -->
    <link rel="stylesheet" href="dist/css/adminlte.min.css">
    <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
        }
        
        .print-container {
            background: white;
            max-width: 8.5in;
            margin: 0 auto;
            padding: 1in;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #333;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .header h1 {
            font-size: 24px;
            font-weight: bold;
            margin: 0;
            color: #333;
        }
        
        .header h2 {
            font-size: 18px;
            font-weight: normal;
            margin: 5px 0 0 0;
            color: #666;
        }
        
        .declaration-info {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .owner-section {
            margin-bottom: 25px;
        }
        
        .section-title {
            font-size: 16px;
            font-weight: bold;
            color: #333;
            border-bottom: 2px solid #333;
            padding-bottom: 5px;
            margin-bottom: 15px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 20px;
        }
        
        .info-item {
            margin-bottom: 8px;
        }
        
        .info-label {
            font-weight: bold;
            color: #333;
        }
        
        .info-value {
            color: #666;
        }
        
        .properties-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        
        .properties-table th,
        .properties-table td {
            border: 1px solid #333;
            padding: 8px;
            text-align: left;
        }
        
        .properties-table th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: center;
        }
        
        .properties-table .text-right {
            text-align: right;
        }
        
        .total-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
        
        .signature-section {
            margin-top: 40px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
        }
        
        .signature-box {
            text-align: center;
        }
        
        .signature-line {
            border-bottom: 1px solid #333;
            height: 40px;
            margin-bottom: 5px;
        }
        
        .footer {
            margin-top: 30px;
            text-align: center;
            font-size: 12px;
            color: #666;
            border-top: 1px solid #ccc;
            padding-top: 15px;
        }
        
        .no-print {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 1000;
        }
        
        @media print {
            body {
                background: white;
            }
            
            .no-print {
                display: none;
            }
            
            .print-container {
                box-shadow: none;
                margin: 0;
                padding: 0.5in;
            }
            
            .page-break {
                page-break-before: always;
            }
        }
    </style>
</head>
<body>
    <!-- Print Controls -->
    <div class="no-print">
        <div class="btn-group" role="group">
            <button type="button" class="btn btn-primary" onclick="window.print()">
                <i class="fas fa-print me-2"></i>Print
            </button>
            <a href="tax_declaration_management.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Back
            </a>
        </div>
    </div>

    <?php if ($owner && $declaration): ?>
        <div class="print-container">
            <!-- Header -->
            <div class="header">
                <h1>REPUBLIC OF THE PHILIPPINES</h1>
                <h2>PROVINCE OF NEGROS OCCIDENTAL</h2>
                <h2>MUNICIPALITY OF BAGO CITY</h2>
                <h1>TAX DECLARATION</h1>
            </div>

            <!-- Declaration Information -->
            <div class="declaration-info">
                <div class="info-grid">
                    <div>
                        <div class="info-item">
                            <span class="info-label">Declaration Number:</span>
                            <span class="info-value"><?php echo htmlspecialchars($declaration['declaration_number']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tax Year:</span>
                            <span class="info-value"><?php echo htmlspecialchars($declaration['year']); ?></span>
                        </div>
                    </div>
                    <div>
                        <div class="info-item">
                            <span class="info-label">Declaration Type:</span>
                            <span class="info-value"><?php echo ucfirst(htmlspecialchars($declaration['declaration_type'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Date Generated:</span>
                            <span class="info-value"><?php echo date('F d, Y', strtotime($declaration['created_at'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Owner Information -->
            <div class="owner-section">
                <div class="section-title">PROPERTY OWNER INFORMATION</div>
                <div class="info-grid">
                    <div>
                        <div class="info-item">
                            <span class="info-label">Name:</span>
                            <span class="info-value"><?php echo htmlspecialchars(trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . $owner['Mname'])); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">PIN:</span>
                            <span class="info-value"><?php echo htmlspecialchars($owner['PIN']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">TDN:</span>
                            <span class="info-value"><?php echo htmlspecialchars($owner['TDN']); ?></span>
                        </div>
                    </div>
                    <div>
                        <div class="info-item">
                            <span class="info-label">Address:</span>
                            <span class="info-value"><?php echo htmlspecialchars($owner['Address']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Barangay:</span>
                            <span class="info-value"><?php echo htmlspecialchars($owner['Barangay']); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">District:</span>
                            <span class="info-value"><?php echo htmlspecialchars($owner['District']); ?></span>
                        </div>
                    </div>
                </div>
                
                <?php if (!empty($co_owners)): ?>
                    <div class="info-item">
                        <span class="info-label">Co-Owners:</span>
                        <span class="info-value">
                            <?php 
                            $co_owner_names = [];
                            foreach ($co_owners as $co_owner) {
                                $co_owner_names[] = trim($co_owner['Lname'] . ', ' . $co_owner['Fname'] . ' ' . $co_owner['Mname']);
                            }
                            echo htmlspecialchars(implode('; ', $co_owner_names));
                            ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Properties Information -->
            <div class="owner-section">
                <div class="section-title">PROPERTY ASSESSMENT DETAILS</div>
                <table class="properties-table">
                    <thead>
                        <tr>
                            <th>Classification</th>
                            <th>Area</th>
                            <th>Market Value</th>
                            <th>Actual Use</th>
                            <th>Assessment Level</th>
                            <th>Assessed Value</th>
                            <th>Tax Rate</th>
                            <th>Tax Value</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($declaration_properties as $property): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($property['classification_name'] ?? 'N/A'); ?></td>
                                <td class="text-right"><?php echo number_format($property['area'] ?? 0, 0); ?> Square Meter</td>
                                <td class="text-right">₱<?php echo number_format($property['market_value'] ?? $property['assessed_value'], 2); ?></td>
                                <td><?php echo htmlspecialchars($property['actual_use'] ?? 'N/A'); ?></td>
                                <td class="text-right"><?php echo number_format($property['assessment_level'] ?? 0, 0); ?>%</td>
                                <td class="text-right">₱<?php echo number_format($property['assessed_value'], 2); ?></td>
                                <td class="text-right"><?php echo number_format($property['tax_rate'] ?? 0, 2); ?>%</td>
                                <td class="text-right">₱<?php echo number_format($property['tax_amount'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr class="total-row">
                            <td><strong>TOTAL</strong></td>
                            <td class="text-right"><strong>-</strong></td>
                            <td class="text-right"><strong>₱<?php echo number_format($declaration['total_market_value'] ?? $declaration['total_assessed_value'], 2); ?></strong></td>
                            <td><strong>-</strong></td>
                            <td class="text-right"><strong>-</strong></td>
                            <td class="text-right"><strong>₱<?php echo number_format($declaration['total_assessed_value'], 2); ?></strong></td>
                            <td class="text-right"><strong>-</strong></td>
                            <td class="text-right"><strong>₱<?php echo number_format($declaration['total_tax'], 2); ?></strong></td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Tax Summary -->
            <div class="owner-section">
                <div class="section-title">TAX COMPUTATION SUMMARY</div>
                <div class="info-grid">
                    <div>
                        <div class="info-item">
                            <span class="info-label">Total Assessed Value:</span>
                            <span class="info-value">₱<?php echo number_format($declaration['total_assessed_value'], 2); ?></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Tax Rate:</span>
                            <span class="info-value"><?php echo number_format($declaration['tax_rate'], 2); ?>%</span>
                        </div>
                    </div>
                    <div>
                        <div class="info-item">
                            <span class="info-label">Total Tax Due:</span>
                            <span class="info-value"><strong>₱<?php echo number_format($declaration['total_tax'], 2); ?></strong></span>
                        </div>
                        <div class="info-item">
                            <span class="info-label">Status:</span>
                            <span class="info-value"><?php echo ucfirst(htmlspecialchars($declaration['status'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Signatures -->
            <div class="signature-section">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div>Property Owner</div>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div>Municipal Assessor</div>
                </div>
            </div>

            <!-- Footer -->
            <div class="footer">
                <p>This tax declaration is generated by the TMCR & GIS System</p>
                <p>Generated by: <?php echo htmlspecialchars($declaration['created_by_name']); ?> on <?php echo date('F d, Y \a\t g:i A', strtotime($declaration['created_at'])); ?></p>
                <p>For inquiries, contact the Municipal Assessor's Office</p>
            </div>
        </div>

    <?php else: ?>
        <!-- No Data Available -->
        <div class="container mt-5">
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-file-invoice fa-4x text-muted mb-4"></i>
                            <h3>No Tax Declaration Found</h3>
                            <p class="text-muted">The requested tax declaration could not be found or the owner information is incomplete.</p>
                            <a href="tax_declaration_management.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Management
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Scripts -->
    <!-- AdminLTE 3 JS (includes Bootstrap 4) -->
    <script src="dist/js/adminlte.min.js"></script>
</body>
</html>
