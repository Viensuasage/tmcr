<?php
session_start();
require 'db_connect.php';

// Check if user is logged in and has permission
if (!isset($_SESSION['user_id']) || !in_array($_SESSION['user_role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Include role access control
require_once 'includes/role_access.php';

// Check if user has tax declaration permission
if (!hasPermission('tax_declaration_management')) {
    header("Location: dashboard.php?error=unauthorized");
    exit;
}

// Get parameters from URL
$owner_id = $_GET['owner_id'] ?? '';
$tdn = $_GET['tdn'] ?? '';

$owner = null;
$properties = [];
$co_owners = [];
$total_assessed_value = 0;
$total_market_value = 0;

// Get owner and property information
if ($owner_id && $tdn) {
    // Get main owner
    $owner_stmt = $pdo->prepare("SELECT * FROM owner WHERE owner_id = ? AND TDN = ?");
    $owner_stmt->execute([$owner_id, $tdn]);
    $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($owner) {
        // Get co-owners
        $co_owner_stmt = $pdo->prepare("
            SELECT * FROM owner 
            WHERE TDN = ? AND owner_id != ? 
            ORDER BY Lname, Fname
        ");
        $co_owner_stmt->execute([$tdn, $owner_id]);
        $co_owners = $co_owner_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get properties with complete assessment details (matching assessment management structure)
        $property_stmt = $pdo->prepare("
            SELECT 
                p.*,
                a.Assessment_Value as assessment_value,
                a.adjusted_market_value as Market_Value,
                a.kind as property_type,
                a.class as classification,
                a.actual_use as Actual_Use,
                a.area as Area,
                a.assessment_level as Assessment_Level,
                a.unit_value as Unit_Value,
                a.base_market as Base_Market,
                a.adjusted_market_value as Adjusted_Market_Value,
                a.sub_class as Sub_Class,
                a.tax_rate,
                a.tax_amount,
                a.Effectivity_Date,
                c.class_name as classification_name
            FROM property p
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN classification c ON a.Classification_ID = c.class_id
            WHERE p.TDN = ?
            ORDER BY a.kind, a.Assessment_Value DESC
        ");
        $property_stmt->execute([$tdn]);
        $properties = $property_stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Calculate totals
        $total_assessed_value = array_sum(array_column($properties, 'assessment_value'));
        $total_market_value = array_sum(array_column($properties, 'Market_Value'));
        $total_tax_amount = array_sum(array_column($properties, 'tax_amount'));
    }
}

if (!$owner) {
    echo "<h1>Owner not found</h1>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Declaration of Real Property</title>
    <style>
        @page {
            size: A4;
            margin: 1in;
        }
        
        body {
            font-family: 'Times New Roman', serif;
            font-size: 12pt;
            line-height: 1.4;
            margin: 0;
            padding: 0;
            background-color: white;
            color: #000;
        }
        
        .document {
            max-width: 8.5in;
            margin: 0 auto;
            background: white;
            padding: 0;
        }
        
        .header {
            text-align: center;
            margin-bottom: 30px;
            border-bottom: 2px solid #000;
            padding-bottom: 15px;
        }
        
        .header .republic {
            font-size: 14pt;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .header .city-office {
            font-size: 16pt;
            font-weight: bold;
            margin-bottom: 10px;
        }
        
        .header .title {
            font-size: 18pt;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        
        .header .subtitle {
            font-size: 12pt;
            font-style: italic;
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .section-title {
            font-size: 14pt;
            font-weight: bold;
            text-transform: uppercase;
            text-align: center;
            margin: 20px 0 15px 0;
            padding: 8px;
            background-color: #f0f0f0;
            border: 1px solid #000;
        }
        
        .info-section {
            margin-bottom: 25px;
            line-height: 1.8;
        }
        
        .info-line {
            margin-bottom: 8px;
            display: flex;
            align-items: flex-start;
        }
        
        .info-line .label {
            font-weight: bold;
            min-width: 200px;
            margin-right: 20px;
        }
        
        .info-line .value {
            flex: 1;
            border-bottom: 1px dotted #000;
            padding-bottom: 2px;
        }
        
        .property-section {
            margin-bottom: 25px;
        }
        
        .property-item {
            border: 1px solid #000;
            margin-bottom: 15px;
            padding: 15px;
            background-color: #fafafa;
        }
        
        .property-header {
            font-weight: bold;
            font-size: 13pt;
            margin-bottom: 10px;
            text-align: center;
            background-color: #e0e0e0;
            padding: 8px;
            border: 1px solid #000;
        }
        
        .property-details {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 10px;
        }
        
        .property-detail {
            display: flex;
            margin-bottom: 5px;
        }
        
        .property-detail .label {
            font-weight: bold;
            min-width: 120px;
            margin-right: 10px;
        }
        
        .property-detail .value {
            flex: 1;
            border-bottom: 1px dotted #000;
            padding-bottom: 2px;
        }
        
        .totals-section {
            margin: 20px 0;
            padding: 10px 0;
        }
        
        .totals-line {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-weight: bold;
        }
        
        .totals-line.total {
            border-top: 2px solid #000;
            padding-top: 8px;
            margin-top: 10px;
            font-size: 14pt;
        }
        
        .checkbox-section {
            margin: 20px 0;
            padding: 10px 0;
        }
        
        .checkbox-item {
            display: flex;
            align-items: center;
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .checkbox-item input[type="checkbox"] {
            width: 20px;
            height: 20px;
            margin-right: 15px;
            transform: scale(1.2);
        }
        
        .checkbox-item label {
            margin: 0;
            cursor: pointer;
        }
        
        
        .certification {
            margin-top: 40px;
            text-align: center;
        }
        
        .certification .signature-line {
            border-bottom: 1px solid #000;
            width: 300px;
            margin: 40px auto 5px auto;
        }
        
        .certification .signature-title {
            font-weight: bold;
            margin-top: 5px;
        }
        
        .print-button {
            position: fixed;
            top: 20px;
            right: 20px;
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 14px;
            z-index: 1000;
        }
        
        .print-button:hover {
            background-color: #0056b3;
        }
        
        @media print {
            .print-button {
                display: none;
            }
            
            body {
                font-size: 11pt;
            }
            
            .document {
                max-width: none;
                margin: 0;
            }
        }
    </style>
</head>
<body>
    <button class="print-button" onclick="window.print()">🖨️ Print Document</button>
    
    <div class="document">
        <!-- Official Header -->
        <div class="header">
            <div class="republic">REPUBLIC OF THE PHILIPPINES</div>
            <div class="city-office">CITY OF BAGO – ASSESSOR'S OFFICE</div>
            <div class="title">Tax Declaration of Real Property</div>
            <div class="subtitle">(For Real Property Tax Purposes)</div>
        </div>

        <!-- Declaration Information -->
        <div class="section">
            <div class="info-section">
                <div class="info-line">
                    <span class="label">TD No. (Tax Declaration Number):</span>
                    <span class="value"><?php echo htmlspecialchars($owner['TDN']); ?></span>
                </div>
                <div class="info-line">
                    <span class="label">Property Identification No. (PIN):</span>
                    <span class="value"><?php echo htmlspecialchars($owner['PIN']); ?></span>
                </div>
                <div class="info-line">
                    <span class="label">Assessment Year:</span>
                    <span class="value"><?php echo date('Y'); ?></span>
                </div>
                <div class="info-line">
                    <span class="label">Effectivity Date:</span>
                    <span class="value"><?php echo !empty($properties) ? date('F d, Y', strtotime($properties[0]['Effectivity_Date'])) : date('F d, Y'); ?></span>
                </div>
            </div>
        </div>

        <!-- Owner Information -->
        <div class="section">
            <div class="info-section">
                <div class="info-line">
                    <span class="label">Owner:</span>
                    <span class="value"><?php echo htmlspecialchars(trim($owner['Lname'] . ', ' . $owner['Fname'] . ' ' . $owner['Mname'])); ?></span>
                </div>
                <div class="info-line">
                    <span class="label">Owner's Address:</span>
                    <span class="value"><?php echo htmlspecialchars($owner['Address']); ?></span>
                </div>
                <div class="info-line">
                    <span class="label">Property Location:</span>
                    <span class="value">
                        <?php 
                        $location_parts = [];
                        if (!empty($owner['Barangay'])) {
                            $location_parts[] = $owner['Barangay'];
                        }
                        if (!empty($owner['District'])) {
                            $location_parts[] = $owner['District'];
                        }
                        $location_parts[] = 'Bago City';
                        echo htmlspecialchars(implode(', ', $location_parts));
                        ?>
                    </span>
                </div>
                <div class="info-line">
                    <span class="label">Co-Owners:</span>
                    <span class="value">
                        <?php if (!empty($co_owners)): ?>
                            <?php 
                            $co_owner_names = [];
                            foreach ($co_owners as $co_owner) {
                                $co_owner_names[] = trim($co_owner['Lname'] . ', ' . $co_owner['Fname'] . ' ' . $co_owner['Mname']);
                            }
                            echo htmlspecialchars(implode('; ', $co_owner_names));
                            ?>
                        <?php else: ?>
                            None
                        <?php endif; ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Property Details -->
        <div class="section">
            <div class="property-section">
                <?php foreach ($properties as $index => $property): ?>
                    <div class="property-item">
                        <div class="property-details">
                            <div>
                                <div class="property-detail">
                                    <span class="label">Lot No.:</span>
                                    <span class="value"><?php echo htmlspecialchars($property['Lot_No'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Kind of Property:</span>
                                    <span class="value"><?php echo htmlspecialchars($property['property_type']); ?></span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Classification:</span>
                                    <span class="value"><?php echo htmlspecialchars($property['classification'] ?? $property['classification_name'] ?? 'N/A'); ?></span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Area (sq.m.):</span>
                                    <span class="value"><?php echo number_format($property['Area'], 2); ?></span>
                                </div>
                            </div>
                            <div>
                                <div class="property-detail">
                                    <span class="label">Market Value:</span>
                                    <span class="value">₱<?php echo number_format($property['Market_Value'], 2); ?></span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Actual Use:</span>
                                    <span class="value"><?php echo htmlspecialchars($property['Actual_Use']); ?></span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Assessment Level:</span>
                                    <span class="value"><?php echo number_format($property['Assessment_Level'], 2); ?>%</span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Assessed Value:</span>
                                    <span class="value">₱<?php echo number_format($property['assessment_value'], 2); ?></span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Tax Rate:</span>
                                    <span class="value"><?php echo number_format($property['tax_rate'], 2); ?>%</span>
                                </div>
                                <div class="property-detail">
                                    <span class="label">Total Tax Amount:</span>
                                    <span class="value">₱<?php echo number_format($property['tax_amount'], 2); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Totals Section -->
            <div class="totals-section">
                <div class="totals-line">
                    <span>Total Market Value:</span>
                    <span>₱<?php echo number_format($total_market_value, 2); ?></span>
                </div>
                <div class="totals-line">
                    <span>Total Assessed Value:</span>
                    <span>₱<?php echo number_format($total_assessed_value, 2); ?></span>
                </div>
            </div>
            
        </div>

        <!-- Taxability Section -->
        <div class="section">
            <div class="checkbox-section">
                <div class="checkbox-item">
                    <input type="checkbox" id="taxable" checked>
                    <label for="taxable">☐ TAXABLE - Properties subject to real property tax</label>
                </div>
                <div class="checkbox-item">
                    <input type="checkbox" id="exempt">
                    <label for="exempt">☐ EXEMPT - Properties exempt from real property tax</label>
                </div>
            </div>
            
            <div class="info-section">
                <div class="info-line">
                    <span class="label">Total Assessed Value:</span>
                    <span class="value">₱<?php echo number_format($total_assessed_value, 2); ?></span>
                </div>
                <div class="info-line">
                    <span class="label">Exempt Value:</span>
                    <span class="value">₱0.00</span>
                </div>
            </div>
            
        </div>

        <!-- Additional Information -->
        <div class="section">
            <div class="info-section">
                <div class="info-line">
                    <span class="label">Declaration Type:</span>
                    <span class="value">Annual Assessment</span>
                </div>
                <div class="info-line">
                    <span class="label">Status:</span>
                    <span class="value">Active</span>
                </div>
                <div class="info-line">
                    <span class="label">Date Issued:</span>
                    <span class="value"><?php echo date('F d, Y'); ?></span>
                </div>
                <div class="info-line">
                    <span class="label">Valid Until:</span>
                    <span class="value"><?php echo date('F d, Y', strtotime('+1 year')); ?></span>
                </div>
            </div>
        </div>

        <!-- Certification -->
        <div class="certification">
            <p>This is to certify that the above information is true and correct based on the records of this office.</p>
            
            <div class="signature-line"></div>
            <div class="signature-title">CITY ASSESSOR</div>
        </div>
    </div>

    <script>
        // Make checkboxes mutually exclusive
        document.addEventListener('DOMContentLoaded', function() {
            const taxableCheckbox = document.getElementById('taxable');
            const exemptCheckbox = document.getElementById('exempt');
            
            taxableCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    exemptCheckbox.checked = false;
                }
            });
            
            exemptCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    taxableCheckbox.checked = false;
                }
            });
        });
        
        // Auto-print when page loads (optional)
        // window.onload = function() {
        //     window.print();
        // }
    </script>
</body>
</html>
