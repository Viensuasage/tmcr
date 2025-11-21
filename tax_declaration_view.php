<?php
require_once 'includes/simple_session.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get parameters from URL
$owner_id = isset($_GET['owner_id']) ? $_GET['owner_id'] : '';
$tdn = isset($_GET['tdn']) ? $_GET['tdn'] : '';
$owner_name = isset($_GET['owner_name']) ? $_GET['owner_name'] : '';

// Validate required parameters
if (empty($owner_id) || empty($tdn)) {
    echo "<h2>Error: Missing required parameters</h2>";
    echo "<p>Please provide owner_id and tdn parameters.</p>";
    echo "<a href='tax_declaration_management.php' class='btn btn-primary'>Back to Tax Declaration Management</a>";
    exit();
}

// Include header
include 'includes/header.php';
?>

<div class="wrapper">
    <!-- Content Wrapper -->
    <div class="content-wrapper">
        <!-- Content Header -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1>Tax Declaration</h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item"><a href="tax_declaration_management.php">Tax Declaration Management</a></li>
                            <li class="breadcrumb-item active">View Tax Declaration</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <div class="row">
                    <div class="col-12">
                        <div class="card">
                            <div class="card-header">
                                <h3 class="card-title">Tax Declaration Details</h3>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">
                                        <i class="fas fa-print"></i> Print Document
                                    </button>
                                    <a href="tax_declaration_management.php" class="btn btn-secondary btn-sm">
                                        <i class="fas fa-arrow-left"></i> Back to Management
                                    </a>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="tax-declaration-document" style="font-family: 'Times New Roman', serif; font-size: 12pt; line-height: 1.4; color: #000; background: white; padding: 30px; margin: 20px 0;">
                                    <!-- Official Header -->
                                    <div style="text-align: center; margin-bottom: 30px; border-bottom: 2px solid #000; padding-bottom: 15px;">
                                        <div style="font-size: 14pt; font-weight: bold; margin-bottom: 5px;">REPUBLIC OF THE PHILIPPINES</div>
                                        <div style="font-size: 16pt; font-weight: bold; margin-bottom: 10px;">CITY OF BAGO – ASSESSOR'S OFFICE</div>
                                        <div style="font-size: 18pt; font-weight: bold; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 5px;">Tax Declaration of Real Property</div>
                                        <div style="font-size: 12pt; font-style: italic;">(For Real Property Tax Purposes)</div>
                                    </div>

                                    <!-- Declaration Information -->
                                    <div style="margin-bottom: 25px;">
                                        <div style="line-height: 1.8;">
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">TD No. (Tax Declaration Number):</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;"><?php echo htmlspecialchars($tdn); ?></span>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Property Identification No. (PIN):</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">144-02-0427</span>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Assessment Year:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;"><?php echo date('Y'); ?></span>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Effectivity Date:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;"><?php echo date('F d, Y'); ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Owner Information -->
                                    <div style="margin-bottom: 25px;">
                                        <div style="line-height: 1.8;">
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Owner:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;"><?php echo htmlspecialchars($owner_name); ?></span>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Owner's Address:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">Bago city engross occidental</span>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Property Location:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">Bago City</span>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Co-Owners:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">None</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Property Details Section -->
                                    <div style="margin-bottom: 25px;">
                                        <div style="font-size: 14pt; font-weight: bold; text-transform: uppercase; text-align: center; margin: 20px 0 15px 0; padding: 8px; background-color: #f0f0f0; border: 1px solid #000;">
                                            Property Details
                                        </div>
                                        
                                        <div style="border: 1px solid #000; margin-bottom: 15px; padding: 15px; background-color: #fafafa;">
                                            <div style="display: flex; justify-content: space-between;">
                                                <div style="width: 48%;">
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Lot No.:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">LOT 620</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Kind of Property:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">Land</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Classification:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">Residential</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Area (sq.m.):</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">300.00</span>
                                                    </div>
                                                </div>
                                                <div style="width: 48%;">
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Market Value:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">₱900,000.00</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Actual Use:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">Residential</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Assessment Level:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">9.00%</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Assessed Value:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">₱81,000.00</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Tax Rate:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">5.00%</span>
                                                    </div>
                                                    <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                        <span style="font-weight: bold; min-width: 120px; margin-right: 10px;">Total Tax Amount:</span>
                                                        <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">₱4,050.00</span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Totals Section -->
                                    <div style="margin-bottom: 25px;">
                                        <div style="font-size: 14pt; font-weight: bold; text-transform: uppercase; text-align: center; margin: 20px 0 15px 0; padding: 8px; background-color: #f0f0f0; border: 1px solid #000;">
                                            Summary
                                        </div>
                                        <div style="line-height: 1.8;">
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Total Market Value:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">₱900,000.00</span>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: flex-start;">
                                                <span style="font-weight: bold; min-width: 200px; margin-right: 20px;">Total Assessed Value:</span>
                                                <span style="flex: 1; border-bottom: 1px dotted #000; padding-bottom: 2px;">₱81,000.00</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Taxability Section -->
                                    <div style="margin-bottom: 25px;">
                                        <div style="margin-bottom: 15px;">
                                            <div style="margin-bottom: 8px; display: flex; align-items: center;">
                                                <input type="radio" name="taxability" id="taxable" value="taxable" checked style="margin-right: 10px; transform: scale(1.2);">
                                                <label for="taxable" style="font-weight: bold; cursor: pointer;">☑ TAXABLE - Properties subject to real property tax</label>
                                            </div>
                                            <div style="margin-bottom: 8px; display: flex; align-items: center;">
                                                <input type="radio" name="taxability" id="exempt" value="exempt" style="margin-right: 10px; transform: scale(1.2);">
                                                <label for="exempt" style="font-weight: bold; cursor: pointer;">☐ EXEMPT - Properties exempt from real property tax</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<style>
@media print {
    .card-header .card-tools,
    .content-header,
    .main-sidebar,
    .main-header,
    .main-footer {
        display: none !important;
    }
    .content-wrapper {
        margin: 0 !important;
        padding: 0 !important;
    }
    .tax-declaration-document {
        margin: 0 !important;
        padding: 20px !important;
        box-shadow: none !important;
        border: none !important;
    }
}

/* Taxability radio button styling */
input[type="radio"][name="taxability"] {
    appearance: none;
    width: 18px;
    height: 18px;
    border: 2px solid #333;
    border-radius: 3px;
    background-color: white;
    cursor: pointer;
    position: relative;
    margin-right: 10px;
}

input[type="radio"][name="taxability"]:checked {
    background-color: #007bff;
    border-color: #007bff;
}

input[type="radio"][name="taxability"]:checked::after {
    content: '✓';
    position: absolute;
    top: -2px;
    left: 2px;
    color: white;
    font-weight: bold;
    font-size: 14px;
}

label[for="taxable"], label[for="exempt"] {
    cursor: pointer;
    user-select: none;
}

label[for="taxable"]:hover, label[for="exempt"]:hover {
    color: #007bff;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Handle taxability selection
    const taxableRadio = document.getElementById('taxable');
    const exemptRadio = document.getElementById('exempt');
    const taxableLabel = document.querySelector('label[for="taxable"]');
    const exemptLabel = document.querySelector('label[for="exempt"]');
    
    function updateLabels() {
        if (taxableRadio.checked) {
            taxableLabel.innerHTML = '☑ TAXABLE - Properties subject to real property tax';
            exemptLabel.innerHTML = '☐ EXEMPT - Properties exempt from real property tax';
        } else if (exemptRadio.checked) {
            taxableLabel.innerHTML = '☐ TAXABLE - Properties subject to real property tax';
            exemptLabel.innerHTML = '☑ EXEMPT - Properties exempt from real property tax';
        }
    }
    
    // Update labels when radio buttons change
    taxableRadio.addEventListener('change', updateLabels);
    exemptRadio.addEventListener('change', updateLabels);
    
    // Initialize labels
    updateLabels();
    
    // Handle label clicks
    taxableLabel.addEventListener('click', function() {
        taxableRadio.checked = true;
        updateLabels();
    });
    
    exemptLabel.addEventListener('click', function() {
        exemptRadio.checked = true;
        updateLabels();
    });
});
</script>

<?php include 'includes/footer.php'; ?>
