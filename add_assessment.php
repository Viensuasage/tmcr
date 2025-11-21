@@<?php
session_start();
require 'db_connect.php';

if (!isset($_SESSION['user_id']) || !in_array($_SESSION['role'], ['superadmin', 'computer_operator'])) {
    header("Location: index.php");
    exit;
}

// Fetch properties with latest assessment data for unit value
try {
    $properties = $pdo->query("
        SELECT p.Property_ID, p.property_Identification_No, p.area, p.classification, p.kind_of_property, p.barangay, p.tdn, p.lot_no, p.title_no,
               o.Fname, o.Mname, o.Lname, o.Address,
               a.unit_value, a.actual_use
        FROM property p
        JOIN owner o ON p.owner_id = o.owner_id
        LEFT JOIN (
            SELECT Property_ID, unit_value, actual_use,
                   ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
            FROM assessment
        ) a ON p.Property_ID = a.Property_ID AND a.rn = 1
        ORDER BY p.property_Identification_No ASC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $properties = [];
}

// No longer need classification arrays since Kind and Class are now text inputs

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $property_id = (int) $_POST['property_id'];
    $kind = trim($_POST['kind']);
    $class = trim($_POST['class']);
    $actual_use = trim($_POST['actual_use']);
    $area = floatval($_POST['area']);
    $unit_value = floatval($_POST['unit_value']);
    $base_market = floatval($_POST['base_market']);
    $adjusted_market_value = floatval($_POST['adjusted_market_value']);
    $assessment_level = floatval($_POST['assessment_level']);
    $assessment_value = floatval($_POST['assessment_value']);
    $tax_rate = floatval($_POST['tax_rate']);
    $tax_amount = floatval($_POST['tax_amount']);
     
    $effectivity_date = $_POST['effectivity_date'];

    $errors = [];
    if ($property_id <= 0) $errors[] = "Valid property is required";
    if (empty($kind)) $errors[] = "Kind is required";
    if (empty($class)) $errors[] = "Class is required";
    if (empty($actual_use)) $errors[] = "Actual Use is required";
    if ($area <= 0) $errors[] = "Area must be greater than 0";
    if ($unit_value <= 0) $errors[] = "Unit Value must be greater than 0";
    if ($adjusted_market_value <= 0) $errors[] = "Adjusted Market Value must be greater than 0";
    
    // Validate tax rate is reasonable (should be between 0.01% and 100%)
    if ($tax_rate < 0 || $tax_rate > 100) {
        $errors[] = "Tax rate must be between 0.01% and 100%. Received: " . $tax_rate;
        error_log("Invalid tax rate submitted: " . $tax_rate . " from POST: " . $_POST['tax_rate']);
    }

    // Note: Multiple assessments can be added to the same property
    // This allows tracking assessment history over time

    if (empty($errors)) {
        try {
            // Always INSERT new assessment - allow multiple assessments per property
            $id_stmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 as next_id FROM assessment");
            $next_id = $id_stmt->fetch(PDO::FETCH_ASSOC)['next_id'];
            
            $stmt = $pdo->prepare("
                INSERT INTO assessment 
                (id, Property_ID, Kind, Class, Actual_Use, Area, Unit_Value, Base_Market, 
                 Adjusted_Market_Value, Assessment_Level, Assessment_Value, tax_rate, tax_amount, 
                 Effectivity_Date)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $next_id, $property_id, $kind, $class, $actual_use, $area, $unit_value,
                $base_market, $adjusted_market_value, $assessment_level, $assessment_value,
                $tax_rate, $tax_amount, $effectivity_date
            ]);

            $_SESSION['success'] = "Assessment added successfully!";
            
            header("Location: assessment_management.php");
            exit;
        } catch (PDOException $e) {
            $_SESSION['error'] = "Database error: " . $e->getMessage();
        }
    } else {
        $_SESSION['error'] = implode("<br>", $errors);
    }
}

$page_title = "Add New Assessment";

// Compute a server-side fallback of the active tax rate (percent) to use if client fetch fails
$preloaded_tax_rate_percent = '';
try {
    $stmt = $pdo->prepare("SELECT tax_rate, rate, is_active FROM tax_rates WHERE is_active = 1 ORDER BY updated_at DESC, created_at DESC, id DESC LIMIT 1");
    $stmt->execute();
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        // First try 'rate' column (should already be in percentage format like 1.00 for 1%)
        if (isset($row['rate']) && $row['rate'] !== null && $row['rate'] !== '' && (float)$row['rate'] > 0) {
            $rate_value = (float)$row['rate'];
            // Ensure it's in reasonable range (0.01 to 100)
            if ($rate_value > 100) {
                // If unreasonably high, might be stored wrong - ignore it
                error_log("Tax rate value seems incorrect: " . $rate_value);
                $preloaded_tax_rate_percent = '';
            } else {
                $preloaded_tax_rate_percent = number_format($rate_value, 2, '.', '');
            }
        } elseif (isset($row['tax_rate']) && $row['tax_rate'] !== null && $row['tax_rate'] !== '') {
            // If 'rate' not available, try 'tax_rate' (might be decimal like 0.01 for 1%)
            $tax_rate_value = (float)$row['tax_rate'];
            // Check if it's likely in decimal format (< 1) and needs to be converted to percentage
            if ($tax_rate_value < 1 && $tax_rate_value > 0) {
                $preloaded_tax_rate_percent = number_format($tax_rate_value * 100, 2, '.', '');
            } else if ($tax_rate_value >= 1 && $tax_rate_value <= 100) {
                // Already in percentage format
                $preloaded_tax_rate_percent = number_format($tax_rate_value, 2, '.', '');
            } else {
                error_log("Tax rate value seems incorrect: " . $tax_rate_value);
                $preloaded_tax_rate_percent = '';
            }
        }
    }
} catch (PDOException $e) {
    $preloaded_tax_rate_percent = '';
    error_log("Error loading tax rate: " . $e->getMessage());
}
?>

<?php include 'includes/header.php'; ?>

<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="content-wrapper">
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
        </div>
        <div class="col-sm-6">
          <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
            <li class="breadcrumb-item"><a href="assessment_management.php">Assessment Management</a></li>
            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
          </ol>
        </div>
      </div>
    </div>
  </section>

  <section class="content">
    <div class="container-fluid">
      <div class="main-content">
        <?php if (isset($_SESSION['error'])): ?>
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
            <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
          </div>
        <?php endif; ?>

        <div class="card card-info">
          <div class="card-header" style="background-color: #007bff !important; color: white !important;">
            <h3 class="card-title" style="color: white !important;">Assessment Details</h3>
          </div>
          <form method="POST">
            <div class="card-body">
              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Search Property by TDN or PIN</label>
                    <div class="unified-search-container">
                      <input type="text" class="form-control" id="unified_search" placeholder="Enter TDN or PIN to auto-fill..." autocomplete="off">
                      <div class="search-dropdown" id="search_dropdown" style="display: none;">
                        <div class="search-list" id="search_list"></div>
                      </div>
                    </div>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label>Property Owner</label>
                    <input type="text" class="form-control" id="owner_display" placeholder="Owner name will appear here..." readonly>
                    <input type="hidden" id="property_select" name="property_id" required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="kind">Kind</label>
                    <input type="text" class="form-control" id="kind" name="kind" placeholder="e.g., Land, Building, Machinery" required>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="class">Class</label>
                    <input type="text" class="form-control" id="class" name="class" placeholder="e.g., Residential, Commercial, Agricultural" required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="actual_use">Actual Use</label>
                    <input type="text" class="form-control" id="actual_use" name="actual_use" required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="area" id="area-label">Area (sq.m)</label>
                    <input type="number" step="0.01" class="form-control" id="area" name="area" required>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="unit_value">Unit Value</label>
                    <input type="number" step="0.01" class="form-control" id="unit_value" name="unit_value" required>
                    <small class="form-text text-muted" id="unit_value_source" style="display: none;"></small>
                  </div>
                </div>
                <div class="col-md-4">
                  <div class="form-group">
                    <label for="base_market">Market Value</label>
                    <input type="text" class="form-control" id="base_market" name="base_market" readonly required>
                  </div>
                </div>
              </div>

              <div class="row">
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="adjusted_market_value">Adjusted Market Value</label>
                    <input type="number" step="0.01" class="form-control" id="adjusted_market_value" name="adjusted_market_value" required>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="assessment_level">Assessment Level (%)</label>
                    <input type="number" step="0.01" class="form-control" id="assessment_level" name="assessment_level" required>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="assessment_value">Assessment Value</label>
                    <input type="text" class="form-control" id="assessment_value" name="assessment_value" readonly required>
                  </div>
                </div>
                <div class="col-md-3">
                  <div class="form-group">
                    <label for="tax_rate">Tax Rate (%)</label>
                    <input type="number" step="0.01" class="form-control" id="tax_rate" name="tax_rate" readonly value="<?php echo htmlspecialchars($preloaded_tax_rate_percent); ?>">
                    <small class="form-text text-muted">Auto-loaded from active tax rate</small>
                  </div>
                </div>
              </div>

                             <div class="row">
                                   <div class="col-md-6">
                    <div class="form-group">
                      <label for="tax_amount">Tax Amount</label>
                      <input type="text" class="form-control" id="tax_amount" name="tax_amount" readonly>
                      <small class="form-text text-muted">Assessment Value × Tax Rate</small>
                    </div>
                  </div>
                                   
               </div>

              <div class="row">
                <div class="col-md-6">
                  <div class="form-group">
                    <label for="effectivity_date">Effectivity Date</label>
                    <input type="date" class="form-control" id="effectivity_date" name="effectivity_date" required>
                  </div>
                </div>
              </div>
            </div>

            <div class="card-footer">
              <button type="submit" class="btn btn-info" style="background-color: #007bff !important; border-color: #007bff !important; color: white !important;">Save Assessment</button>
              <a href="assessment_management.php" class="btn btn-default">Cancel</a>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>
</div>

<style>
.property-search-container {
  position: relative;
}

.property-dropdown {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: white;
  border: 1px solid #ced4da;
  border-top: none;
  border-radius: 0 0 4px 4px;
  max-height: 200px;
  overflow-y: auto;
  z-index: 1000;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.property-item {
  padding: 8px 12px;
  cursor: pointer;
  border-bottom: 1px solid #f0f0f0;
  transition: background-color 0.2s;
}

.property-item:hover {
  background-color: #f8f9fa;
}

.property-item:last-child {
  border-bottom: none;
}

.property-item.highlighted {
  background-color: #007bff;
  color: white;
}

.property-search-container .form-control:focus {
  border-bottom-left-radius: 0;
  border-bottom-right-radius: 0;
}

.pin-search-container {
  position: relative;
}

.pin-dropdown {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: white;
  border: 1px solid #ced4da;
  border-top: none;
  border-radius: 0 0 4px 4px;
  max-height: 200px;
  overflow-y: auto;
  z-index: 1000;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.pin-item {
  padding: 8px 12px;
  cursor: pointer;
  border-bottom: 1px solid #f8f9fa;
  transition: background-color 0.2s;
}

.pin-item:hover {
  background-color: #f8f9fa;
}

.pin-item:last-child {
  border-bottom: none;
}

.pin-item.highlighted {
  background-color: #007bff;
  color: white;
}

.pin-search-container .form-control:focus {
  border-bottom-left-radius: 0;
  border-bottom-right-radius: 0;
}

.unified-search-container {
  position: relative;
}

.unified-search-container .form-control:focus {
  border-color: #80bdff;
  box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.25);
}

.search-dropdown {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: white;
  border: 1px solid #ced4da;
  border-top: none;
  border-radius: 0 0 4px 4px;
  max-height: 200px;
  overflow-y: auto;
  z-index: 1000;
  box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.search-item {
  padding: 8px 12px;
  cursor: pointer;
  border-bottom: 1px solid #f8f9fa;
  transition: background-color 0.2s;
}

.search-item:hover {
  background-color: #f8f9fa;
}

.search-item:last-child {
  border-bottom: none;
}

.search-item.highlighted {
  background-color: #007bff;
  color: white;
}

.unified-search-container .form-control:focus {
  border-bottom-left-radius: 0;
  border-bottom-right-radius: 0;
}
</style>

<script>
// Unified search functionality (TDN and PIN)
let allProperties = [];
let filteredResults = [];
let selectedIndex = -1;
// Cache the active tax rate (percentage value, e.g., 1 for 1%)
let cachedActiveTaxRate = null;

// Initialize unified search
document.addEventListener('DOMContentLoaded', function() {
    // Get all properties from PHP
    allProperties = <?php echo json_encode($properties); ?>;
    
    // Do not preload the tax rate yet; it should appear together with property data

    // Set up unified search input event listener
    const unifiedSearchInput = document.getElementById('unified_search');
    const searchDropdown = document.getElementById('search_dropdown');
    const searchList = document.getElementById('search_list');
    const hiddenInput = document.getElementById('property_select');
    const ownerDisplay = document.getElementById('owner_display');
    
    // Unified search input handler
    unifiedSearchInput.addEventListener('input', function() {
        const searchTerm = this.value.trim();
        
        if (searchTerm.length < 2) {
            searchDropdown.style.display = 'none';
            return;
        }
        
        // Show loading state
        searchList.innerHTML = '<div class="search-item"><i class="fas fa-spinner fa-spin"></i> Searching...</div>';
        searchDropdown.style.display = 'block';
        
        // Fetch search results from API
        fetch(`get_property_unified_search.php?search=${encodeURIComponent(searchTerm)}&dropdown=true`)
            .then(response => response.json())
            .then(data => {
                if (data.success && data.results.length > 0) {
                    searchList.innerHTML = '';
                    data.results.forEach(result => {
                        const searchItem = document.createElement('div');
                        searchItem.className = 'search-item';
                        const unitValueDisplay = result.unit_value && parseFloat(result.unit_value) > 0 
                            ? '₱' + parseFloat(result.unit_value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
                            : '<span class="text-danger">No unit value set</span>';
                        searchItem.innerHTML = `
                            <strong>${result.pin || result.tdn}</strong> 
                            <span class="badge badge-info">Active</span><br>
                            <small>Owner: ${result.owner_name}</small><br>
                            <small>TDN: ${result.tdn} | PIN: ${result.pin}</small><br>
                            <small>Type: ${result.kind_of_property} - ${result.classification}</small><br>
                            <small><strong>Unit Value: ${unitValueDisplay}</strong></small>
                        `;
                        searchItem.addEventListener('click', function() {
                            loadPropertyBySearch(result.pin || result.tdn);
                        });
                        searchList.appendChild(searchItem);
                    });
                    selectedIndex = -1;
                } else {
                    searchList.innerHTML = '<div class="search-item">No properties found</div>';
                }
            })
            .catch(error => {
                console.error('Search error:', error);
                searchList.innerHTML = '<div class="search-item">Error searching properties</div>';
            });
    });
    
    // Handle keyboard navigation
    unifiedSearchInput.addEventListener('keydown', function(e) {
        if (searchDropdown.style.display === 'none') return;
        
        const searchItems = document.querySelectorAll('.search-item');
        
        switch(e.key) {
            case 'ArrowDown':
                e.preventDefault();
                selectedIndex = Math.min(selectedIndex + 1, searchItems.length - 1);
                updateSelection();
                break;
            case 'ArrowUp':
                e.preventDefault();
                selectedIndex = Math.max(selectedIndex - 1, -1);
                updateSelection();
                break;
            case 'Enter':
                e.preventDefault();
                const searchTerm = this.value.trim();
                if (searchTerm) {
                    loadPropertyBySearch(searchTerm);
                }
                break;
            case 'Escape':
                searchDropdown.style.display = 'none';
                selectedIndex = -1;
                break;
        }
    });
    
    
    // Handle Enter key in search input
    unifiedSearchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            const searchTerm = this.value.trim();
            if (searchTerm) {
                loadPropertyBySearch(searchTerm);
            } else {
                showNotification('Please enter a TDN or PIN', 'warning');
            }
        }
    });
    
    // Hide dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (!e.target.closest('.unified-search-container')) {
            searchDropdown.style.display = 'none';
            selectedIndex = -1;
        }
    });
    
    // Function to load property data by unified search (TDN or PIN)
    async function loadPropertyBySearch(searchTerm) {
        try {
            // Hide dropdown
            searchDropdown.style.display = 'none';
            
            showNotification('Loading property data...', 'info');
            
            const response = await fetch(`get_property_unified_search.php?search=${encodeURIComponent(searchTerm)}`);
            const data = await response.json();
            
            if (data.success && data.property) {
                // Auto-fill all form fields
                autoFillFormFromSearch(data.property);
                // Fetch and set active tax rate after property loads so they appear together
                try {
                    const rate = (typeof cachedActiveTaxRate === 'number' && cachedActiveTaxRate > 0)
                        ? cachedActiveTaxRate
                        : await getActiveTaxRate();
                    cachedActiveTaxRate = rate;
                    const taxRateInput = document.getElementById('tax_rate');
                    if (taxRateInput && rate > 0) {
                        taxRateInput.value = rate.toFixed(2);
                    }
                    // After tax rate is in place, recompute assessment/tax amount
                    await calculateAll();
                } catch (e) {
                    console.warn('Failed loading active tax rate:', e);
                }
                // Success notification removed to avoid clutter
            } else {
                showNotification(data.error || 'Property not found with this TDN or PIN', 'danger');
            }
        } catch (error) {
            console.error('Error loading property:', error);
            showNotification('Error loading property data. Please try again.', 'danger');
        }
    }
    
    // Function to check if property is eligible for new assessment
    // DISABLED: Allow adding multiple assessments to the same property
    async function checkAssessmentEligibility(propertyId) {
        // Always enable the submit button - no restrictions
        const submitBtn = document.querySelector('button[type="submit"]');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Save Assessment';
            submitBtn.className = 'btn btn-info';
        }
    }
    
    // Function to auto-fill form fields from unified search property data
    function autoFillFormFromSearch(property) {
        console.log('Auto-filling form with property data:', property);
        console.log('Property ID from API:', property.property_id, 'Property_ID:', property.Property_ID);
        console.log('Unit value from API:', property.unit_value, 'Type:', typeof property.unit_value);
        
        // Set search field with the found identifier
        unifiedSearchInput.value = property.property_Identification_No || property.tdn || '';
        
        // Set owner display
        ownerDisplay.value = property.owner_name || '';
        
        // Set property ID (only active properties from main property table)
        const propertyId = property.property_id || property.Property_ID;
        hiddenInput.value = propertyId;
        console.log('Setting property ID to:', propertyId);
        
        // Check if this property can have new assessments added
        checkAssessmentEligibility(property.property_id || property.Property_ID);
        
        // Populate Kind field from owner's property data
        const kindInput = document.getElementById('kind');
        if (property.kind_of_property) {
            kindInput.value = property.kind_of_property;
            console.log('Auto-filled Kind from owner property:', property.kind_of_property);
            // Add visual indicator
            kindInput.style.backgroundColor = '#e7f3ff';
            kindInput.style.fontWeight = 'bold';
        }
        
        // Populate Class field from owner's property data
        const classInput = document.getElementById('class');
        if (property.classification) {
            classInput.value = property.classification;
            console.log('Auto-filled Classification from owner property:', property.classification);
            // Add visual indicator
            classInput.style.backgroundColor = '#e7f3ff';
            classInput.style.fontWeight = 'bold';
        }
        
        // Show notification that Kind and Class are from owner's property
        if (property.kind_of_property && property.classification) {
            showNotification(`Kind (${property.kind_of_property}) and Classification (${property.classification}) loaded from owner's property record.`, 'info');
        }
        
        // Populate Area field
        const areaField = document.getElementById('area');
        if (property.area) {
            areaField.value = property.area;
        }
        
        // Populate Unit Value field
        const unitValueField = document.getElementById('unit_value');
        // Handle unit value that might be formatted with commas
        const rawUnitValue = property.unit_value ? 
            String(property.unit_value).replace(/,/g, '') : '0';
        const unitValue = parseFloat(rawUnitValue) || 0;
        const propertyArea = parseFloat(property.area) || 0;
        const classification = (property.classification || 'residential').toLowerCase();
        
        // Always populate the field if we have a unit value
        if (unitValue > 0) {
            // Don't format unit_value - it's a number input field
            unitValueField.value = unitValue.toFixed(2);
            console.log('✅ Unit value loaded: ₱' + unitValue.toLocaleString('en-PH', { minimumFractionDigits: 2 }));
            
            // Show success notification - unit value loaded from owner management
            showNotification(`Unit value loaded: ₱${unitValue.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} from owner's property registration.`, 'success');
        } else if (propertyArea > 0 && classification) {
            // Calculate unit value if area and classification exist but no unit value in DB
            let rate = 3500; // Default residential
            if (classification.includes('commercial')) rate = 8000;
            else if (classification.includes('industrial')) rate = 6000;
            else if (classification.includes('agricultural')) rate = 150;
            else if (classification.includes('institutional')) rate = 5000;
            else if (classification.includes('special')) rate = 4000;
            
            const calculatedUnitValue = propertyArea * rate;
            // Don't format unit_value - it's a number input field
            unitValueField.value = calculatedUnitValue.toFixed(2);
            console.log('ℹ️ Unit value calculated: ₱' + calculatedUnitValue.toLocaleString('en-PH', { minimumFractionDigits: 2 }));
            
            const classType = classification.includes('commercial') ? 'Commercial' :
                              classification.includes('industrial') ? 'Industrial' :
                              classification.includes('agricultural') ? 'Agricultural' :
                              classification.includes('institutional') ? 'Institutional' :
                              classification.includes('special') ? 'Special' : 'Residential';
            showNotification(`Unit value calculated: ₱${calculatedUnitValue.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })} (${classType} rate: ₱${rate.toLocaleString()}/sq.m × ${propertyArea} sq.m).`, 'info');
        } else {
            // Only show warning if we truly can't determine a unit value
            unitValueField.value = '';
            console.warn('⚠️ No unit value available for this property');
            showNotification('No unit value available. Please enter the unit value manually.', 'warning');
        }
        
        // Populate Actual Use field
        const actualUseField = document.getElementById('actual_use');
        if (property.actual_use) {
            actualUseField.value = property.actual_use;
        } else if (property.classification) {
            actualUseField.value = property.classification;
        }
        
        // Trigger calculation after populating fields
        setTimeout(() => {
            calculateAll();
        }, 300);
    }
    
    function updateSelection() {
        // Remove previous highlight
        document.querySelectorAll('.search-item').forEach(item => {
            item.classList.remove('highlighted');
        });
        
        // Add highlight to selected item
        const searchItems = document.querySelectorAll('.search-item');
        if (selectedIndex >= 0 && selectedIndex < searchItems.length) {
            if (searchItems[selectedIndex]) {
                searchItems[selectedIndex].classList.add('highlighted');
            }
        }
    }
});

// Number formatting functions
function formatNumber(num) {
    if (isNaN(num) || num === null || num === '') return '';
    return parseFloat(num).toLocaleString('en-PH', { 
        minimumFractionDigits: 2, 
        maximumFractionDigits: 2 
    });
}

function unformatNumber(str) {
    if (!str) return 0;
    return parseFloat(str.toString().replace(/,/g, '')) || 0;
}

function formatNumberInput(input) {
    const value = unformatNumber(input.value);
    if (value > 0) {
        input.value = formatNumber(value);
    }
}

function unformatNumberInput(input) {
    const value = unformatNumber(input.value);
    input.value = value;
}

async function calculateAll() {
    const area = unformatNumber(document.getElementById('area').value);
    const unitValue = unformatNumber(document.getElementById('unit_value').value);
    const adjustedMarketValue = unformatNumber(document.getElementById('adjusted_market_value').value);
    const kind = document.getElementById('kind').value;
    const classification = document.getElementById('class').value;

    console.log('=== Calculating Assessment ===');
    console.log('Kind:', kind);
    console.log('Classification:', classification);
    console.log('Unit Value:', unitValue);
    console.log('Area:', area);

    // Calculate Market Value: Area × Unit Value
    const marketValue = area * unitValue;
    document.getElementById('base_market').value = formatNumber(marketValue);

    // Set Adjusted Market Value to same value as Market Value (no format - it's type="number")
    document.getElementById('adjusted_market_value').value = marketValue.toFixed(2);

    // Get assessment level from database based on kind and classification
    // - LAND: Uses classification only
    // - BUILDING: Uses classification + unit value range
    // - MACHINERY: Uses classification only
    let assessmentLevel = null;
    if (classification && unitValue > 0 && kind) {
        console.log('Fetching assessment level for:', kind, classification, unitValue);
        assessmentLevel = await getAssessmentLevelFromDatabase(kind, classification, unitValue);
        console.log('Assessment level received:', assessmentLevel);
    } else {
        console.log('Missing required fields - Kind:', kind, 'Classification:', classification, 'Unit Value:', unitValue);
    }
    
    if (assessmentLevel !== null) {
        document.getElementById('assessment_level').value = Math.round(assessmentLevel);

        // Clear any error message
        const errorMsg = document.getElementById('assessment_level_error');
        if (errorMsg) errorMsg.remove();
        
        // Clear any previous assessment level info
        const prevInfo = document.getElementById('assessment_level_info');
        if (prevInfo) prevInfo.remove();
    } else {
        document.getElementById('assessment_level').value = '';
    }

    // Calculate Assessment Value: Market Value × (Assessment Level / 100)
    const finalAssessmentLevel = parseFloat(document.getElementById('assessment_level').value) || 0;
    if (finalAssessmentLevel > 0 && marketValue > 0) {
        const assessmentValue = (marketValue * finalAssessmentLevel) / 100;
        document.getElementById('assessment_value').value = formatNumber(assessmentValue);

        
        // Calculate Tax Amount: Assessment Value × Tax Rate
        await calculateTaxAmount(assessmentValue);
    } else {
        document.getElementById('assessment_value').value = '';
        document.getElementById('tax_amount').value = '';

    }
}

async function getAssessmentLevelFromDatabase(kind, propertyClass, unitValue) {
    try {
        console.log('🔍 Fetching assessment level with params:', {kind, propertyClass, unitValue});
        
        const response = await fetch('get_assessment_level.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `kind=${encodeURIComponent(kind)}&property_class=${encodeURIComponent(propertyClass)}&unit_value=${encodeURIComponent(unitValue)}`
        });
        
        const data = await response.json();
        console.log('📊 Assessment level API response:', data);
        
        if (data.success) {
            // Display assessment level range information
            if (data.min_value !== undefined && data.max_value !== undefined) {
                displayAssessmentLevelInfo(data);
            }
            console.log('✅ Assessment level found:', data.assessment_level + '%');
            return data.assessment_level;
        } else {
            console.error('❌ Assessment level not found:', data);
            
            // Show error notification with helpful info
            if (data.available_property_types) {
                showNotification(
                    `No assessment level found for ${kind} - ${propertyClass} with unit value ₱${unitValue.toLocaleString()}. ` +
                    `Available types: ${data.available_property_types.join(', ')}. ` +
                    `Please check the assessment levels table or enter manually.`,
                    'warning'
                );
            } else {
                showNotification(
                    `No assessment level found for ${kind} - ${propertyClass} with unit value ₱${unitValue.toLocaleString()}. ` +
                    `The unit value may be outside defined ranges. Please enter the assessment level manually.`,
                    'warning'
                );
            }
            return null;
        }
    } catch (error) {
        console.error('Error fetching assessment level:', error);
        showNotification('Error fetching assessment level. Please enter manually.', 'danger');
        return null;
    }
}

function displayAssessmentLevelInfo(data) {
    // Remove any existing info
    const existingInfo = document.getElementById('assessment_level_info');
    if (existingInfo) existingInfo.remove();
    
    // Create info display
    const assessmentLevelField = document.getElementById('assessment_level');
    const infoDiv = document.createElement('div');
    infoDiv.id = 'assessment_level_info';
    infoDiv.className = data.exceeds_max ? 'alert alert-warning mt-2' : 'alert alert-info mt-2';
    infoDiv.style.cssText = 'font-size: 0.9rem; padding: 10px; margin-top: 5px;';
    
    const unitValue = parseFloat(data.unit_value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const assessmentLevel = Math.round(data.assessment_level);
    const propertyType = data.property_type;
    const kind = data.kind || 'Property';
    const kindLower = kind.toLowerCase();
    
    // Different display based on property kind
    if (kindLower === 'land' || kindLower === 'machinery') {
        // For Land and Machinery: Show classification-based level (no unit value range)
        infoDiv.innerHTML = `
            <i class="fas fa-info-circle"></i> 
            <strong>Assessment Level Applied:</strong><br>
            <span style="margin-left: 20px;">
                <strong>${kind} - ${propertyType}:</strong> <strong>${assessmentLevel}%</strong>
            </span><br>
            <small style="margin-left: 20px; color: #666;">
                Assessment level based on classification. ${kind} properties use classification-based rates.
            </small>
        `;
    } else {
        // For Buildings: Show unit value range
        const minValue = parseFloat(data.min_value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        const maxValue = parseFloat(data.max_value).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        
        if (data.exceeds_max) {
            infoDiv.innerHTML = `
                <i class="fas fa-exclamation-triangle"></i> 
                <strong>Assessment Level Applied:</strong><br>
                <span style="margin-left: 20px;">
                    <strong>${kind} - ${propertyType}:</strong> Highest range = <strong>${assessmentLevel}%</strong>
                </span><br>
                <small style="margin-left: 20px; color: #666;">
                    Your unit value (₱${unitValue}) <strong>exceeds</strong> the maximum defined range (₱${maxValue}).<br>
                    Using the highest assessment level percentage for this property type.
                </small>
            `;
        } else {
            infoDiv.innerHTML = `
                <i class="fas fa-info-circle"></i> 
                <strong>Assessment Level Applied:</strong><br>
                <span style="margin-left: 20px;">
                    <strong>${kind} - ${propertyType}:</strong> ₱${minValue} - ₱${maxValue} = <strong>${assessmentLevel}%</strong>
                </span><br>
                <small style="margin-left: 20px; color: #666;">
                    Your unit value (₱${unitValue}) falls within this range.
                </small>
            `;
        }
    }
    
    // Insert after the assessment level input field's parent
    assessmentLevelField.closest('.form-group').appendChild(infoDiv);
}

async function getActiveTaxRate() {
    try {

        const response = await fetch('get_active_tax_rate.php');
        console.log('Response status:', response.status);
        
        if (!response.ok) {
            console.error('HTTP error:', response.status, response.statusText);
            return 0;
        }
        
        const data = await response.json();
        console.log('Tax rate API response:', data);
        
        if (data.success) {
            console.log('Active tax rate found:', data.tax_rate + '%');
            cachedActiveTaxRate = data.tax_rate;
            return data.tax_rate;
        } else {
            console.log('No active tax rate found:', data.message);
            // Show user-friendly error message
            showNotification('No tax rate configured. Please set up a tax rate in Tax Rate Management.', 'warning');
            return 0;
        }
    } catch (error) {
        console.error('Error fetching active tax rate:', error);
        showNotification('Error loading tax rate. Please check your connection.', 'danger');
        return 0;
    }
}

async function calculateTaxAmount(assessmentValue) {
    // Prefer existing input value, then cache, then fetch
    let taxRate = parseFloat(document.getElementById('tax_rate').value);
    if (!(taxRate > 0)) {
        if (typeof cachedActiveTaxRate === 'number' && cachedActiveTaxRate > 0) {
            taxRate = cachedActiveTaxRate;
        } else {
            try {
                cachedActiveTaxRate = await getActiveTaxRate();
                taxRate = cachedActiveTaxRate;
            } catch (e) {
                console.warn('Falling back to 0 tax rate due to fetch error:', e);
                taxRate = 0;
            }
        }
    }

    // Reflect the rate in the input (even if 0)
    document.getElementById('tax_rate').value = (taxRate || 0).toFixed(2);

    // Calculate and display
    const taxAmount = (assessmentValue * (taxRate || 0)) / 100;
    document.getElementById('tax_amount').value = formatNumber(taxAmount);
    updateCalculationSummary(assessmentValue, taxRate || 0, taxAmount);
}

function updateCalculationSummary(assessmentValue, taxRate, taxAmount) {
    const area = parseFloat(document.getElementById('area').value) || 0;
    const unitValue = parseFloat(document.getElementById('unit_value').value) || 0;
    const marketValue = area * unitValue;
    
    // Check if summary elements exist before updating them
    const summaryMarketValue = document.getElementById('summary-market-value');
    const summaryAssessmentValue = document.getElementById('summary-assessment-value');
    const summaryTaxAmount = document.getElementById('summary-tax-amount');
    
    if (summaryMarketValue) {
        summaryMarketValue.textContent = '₱' + marketValue.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    if (summaryAssessmentValue) {
        summaryAssessmentValue.textContent = '₱' + assessmentValue.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
    if (summaryTaxAmount) {
        summaryTaxAmount.textContent = '₱' + taxAmount.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
}

function clearCalculationSummary() {
    // Check if summary elements exist before clearing them
    const summaryMarketValue = document.getElementById('summary-market-value');
    const summaryAssessmentValue = document.getElementById('summary-assessment-value');
    const summaryTaxAmount = document.getElementById('summary-tax-amount');
    
    if (summaryMarketValue) {
        summaryMarketValue.textContent = '₱0.00';
    }
    if (summaryAssessmentValue) {
        summaryAssessmentValue.textContent = '₱0.00';
    }
    if (summaryTaxAmount) {
        summaryTaxAmount.textContent = '₱0.00';
    }
}

function updateAreaLabel() {
    const kind = document.getElementById('kind').value;
    const classification = document.getElementById('class').value;
    const areaLabel = document.getElementById('area-label');
    
    if (classification === 'Agricultural') {
        areaLabel.textContent = 'Area (hectare)';
    } else if (kind === 'Machinery') {
        areaLabel.textContent = 'Quantity (units)';
    } else {
        areaLabel.textContent = 'Area (sq.m)';
    }
}

// Event listeners
document.getElementById('area').addEventListener('input', calculateAll);
document.getElementById('unit_value').addEventListener('input', calculateAll);
document.getElementById('adjusted_market_value').addEventListener('input', calculateAll);
document.getElementById('kind').addEventListener('input', function() {
    updateAreaLabel();
    calculateAll(); // Recalculate assessment level when Kind changes
});
document.getElementById('class').addEventListener('input', function() {
    updateAreaLabel();
    calculateAll(); // Recalculate assessment level when Classification changes
});

// Property selection event listener for auto-population
document.getElementById('property_select').addEventListener('change', async function() {
    const propertyId = this.value;
    
    if (!propertyId) {
        // Clear all fields if no property is selected
        clearPropertyFields();
        return;
    }
    
    try {
        // Fetch property details via AJAX
        const response = await fetch(`get_property_details.php?Property_ID=${propertyId}`);
        const data = await response.json();
        
        if (data.success && data.property) {
            populatePropertyFields(data.property);
            // Check assessment eligibility for this property
            checkAssessmentEligibility(propertyId);
        } else {
            console.error('Error fetching property details:', data.error);
            alert('Error fetching property details. Please try again.');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('Error fetching property details. Please try again.');
    }
});

// Function to populate fields with property data
async function populatePropertyFields(property) {
    console.log('Populating fields with property data:', property);
    
    // Show loading indicator
    showNotification('Loading property data...', 'info');
    
    // Populate Kind field
    const kindSelect = document.getElementById('kind');
    if (property.kind_of_property) {
        kindSelect.value = property.kind_of_property;
        // Trigger the change event to show appropriate classifications
        kindSelect.dispatchEvent(new Event('change'));
    }
    
    // Populate Class field
    const classSelect = document.getElementById('class');
    if (property.classification) {
        // Wait a bit for the classification options to load
        setTimeout(() => {
            classSelect.value = property.classification;
            classSelect.dispatchEvent(new Event('change'));
        }, 100);
    }
    
    // Populate Area field
    const areaField = document.getElementById('area');
    if (property.area) {
        areaField.value = property.area;
    }
    
    // Populate Unit Value field (only if available from database)
    const unitValueField = document.getElementById('unit_value');
    if (property.unit_value) {
        unitValueField.value = property.unit_value;
    } else {
        // Don't suggest unit value - leave field empty for manual input
        unitValueField.value = '';
    }
    
    // Populate Actual Use field (from latest assessment if available, otherwise use classification)
    const actualUseField = document.getElementById('actual_use');
    if (property.actual_use) {
        actualUseField.value = property.actual_use;
    } else if (property.classification) {
        actualUseField.value = property.classification;
    }
    

    
    // Ensure Tax Rate is populated same time as owner/property
    try {
        const taxRateInput = document.getElementById('tax_rate');
        if (!(typeof cachedActiveTaxRate === 'number' && cachedActiveTaxRate > 0)) {
            cachedActiveTaxRate = await getActiveTaxRate();
        }
        const rate = cachedActiveTaxRate || 0;
        if (taxRateInput && rate > 0) {
            taxRateInput.value = rate.toFixed(2);
        }
    } catch (e) {
        console.warn('Unable to set active tax rate during populate:', e);
    }

    // Trigger calculation after populating fields and tax rate
    setTimeout(() => {
        calculateAll();
        // Success notification removed to avoid clutter
    }, 200);
}

// Function to clear property fields
function clearPropertyFields() {
    document.getElementById('unified_search').value = '';
    document.getElementById('owner_display').value = '';
    document.getElementById('property_select').value = '';
    document.getElementById('kind').value = '';
    document.getElementById('class').value = '';
    document.getElementById('area').value = '';
    document.getElementById('actual_use').value = '';
    document.getElementById('unit_value').value = '';
    document.getElementById('base_market').value = '';
    document.getElementById('adjusted_market_value').value = '';
    document.getElementById('assessment_level').value = '';
    document.getElementById('assessment_value').value = '';
    document.getElementById('tax_amount').value = '';
    
    // Hide search dropdown
    document.getElementById('search_dropdown').style.display = 'none';
}



// Function to show notifications
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px; max-width: 500px;';
    notification.innerHTML = `
        ${message}
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
    `;
    
    document.body.appendChild(notification);
    
    // Auto remove after 5 seconds (longer for info messages)
    const timeout = type === 'info' || type === 'success' ? 5000 : 3000;
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, timeout);
}


// Also calculate when assessment level is manually changed
document.getElementById('assessment_level').addEventListener('input', async function() {
    const area = unformatNumber(document.getElementById('area').value);
    const unitValue = unformatNumber(document.getElementById('unit_value').value);
    const marketValue = area * unitValue;
    const assessmentLevel = parseFloat(this.value) || 0;
    
    if (assessmentLevel > 0 && marketValue > 0) {
        const assessmentValue = (marketValue * assessmentLevel) / 100;
        document.getElementById('assessment_value').value = formatNumber(assessmentValue);
        
        // Calculate tax amount
        await calculateTaxAmount(assessmentValue);
    } else {
        document.getElementById('assessment_value').value = '';
        document.getElementById('tax_amount').value = '';
    }
});

// Add formatting for readonly display fields (they're type="text" so they can show formatted values)
document.addEventListener('DOMContentLoaded', function() {
    // Only format readonly fields that are type="text"
    // Editable fields (area, unit_value, adjusted_market_value) stay type="number" for validation
    const numberInputs = ['base_market', 'assessment_value', 'tax_amount'];
    
    numberInputs.forEach(function(id) {
        const input = document.getElementById(id);
        if (input) {
            // Format on blur (when user leaves field)
            input.addEventListener('blur', function() {
                if (this.value && !this.readOnly) {
                    const value = unformatNumber(this.value);
                    if (value > 0) {
                        this.value = formatNumber(value);
                    }
                }
            });
            
            // Unformat on focus (when user clicks on field)
            input.addEventListener('focus', function() {
                if (this.value && !this.readOnly) {
                    const value = unformatNumber(this.value);
                    this.value = value;
                }
            });
        }
    });
    
    // Unformat all numbers before form submission
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function(e) {
            // Unformat display fields
            numberInputs.forEach(function(id) {
                const input = document.getElementById(id);
                if (input && input.value) {
                    input.value = unformatNumber(input.value);
                }
            });
            
            // Ensure tax_rate is a plain number (should already be, but double-check)
            const taxRateInput = document.getElementById('tax_rate');
            if (taxRateInput && taxRateInput.value) {
                const cleanTaxRate = parseFloat(taxRateInput.value) || 0;
                taxRateInput.value = cleanTaxRate.toFixed(2);
                console.log('Submitting tax_rate:', cleanTaxRate);
            }
            
            // Ensure tax_amount is unformatted
            const taxAmountInput = document.getElementById('tax_amount');
            if (taxAmountInput && taxAmountInput.value) {
                const cleanTaxAmount = unformatNumber(taxAmountInput.value);
                taxAmountInput.value = cleanTaxAmount.toFixed(2);
                console.log('Submitting tax_amount:', cleanTaxAmount);
            }
        });
    }
});

document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('effectivity_date').valueAsDate = new Date();

    // If server preloaded a tax rate, cache it immediately so calculations use it
    const preloadRate = parseFloat(document.getElementById('tax_rate').value);
    if (!isNaN(preloadRate) && preloadRate > 0) {
        cachedActiveTaxRate = preloadRate;
    }
    
    console.log('DOM loaded, setting up assessment calculation');
    
    // Trigger calculation on page load if we have values
    setTimeout(() => {
        console.log('Initial calculation triggered');
        calculateAll();
    }, 1000);
    
});
</script>

    </div> <!-- End content-wrapper -->

    <!-- Control Sidebar -->
    <aside class="control-sidebar control-sidebar-dark">
        <!-- Control sidebar content goes here -->
    </aside>
    <!-- /.control-sidebar -->
</div> <!-- End wrapper -->


<?php include 'includes/footer.php'; ?>
</body>
</html>