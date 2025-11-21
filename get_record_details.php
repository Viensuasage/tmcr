<?php
session_start();
require 'db_connect.php';
require 'includes/revision_functions.php';

// Function to get barangay name from code
function getBarangayName($code) {
    $barangayMapping = [
        '0001' => 'POBLACION',
        '0002' => 'ABUANAN',
        '0003' => 'ALIANZA',
        '0004' => 'ATIPULUAN',
        '0005' => 'BACONG-MONTILLA',
        '0006' => 'BAGROY',
        '0007' => 'BALINGASAG',
        '0008' => 'BINUBUHAN',
        '0009' => 'BUSAY',
        '0010' => 'CALUMANGAN',
        '0011' => 'CARIDAD',
        '0012' => 'DULAO',
        '0013' => 'ILIJAN',
        '0014' => 'LAG-ASAN',
        '0015' => 'MA-AO BO',
        '0016' => 'DON JORGE L. ARANETA',
        '0017' => 'MAILUM',
        '0018' => 'MALINGIN',
        '0019' => 'NAPOLES',
        '0020' => 'PACOL',
        '0021' => 'SAGASA',
        '0022' => 'SAMPNIT',
        '0023' => 'TABUNAN',
        '0024' => 'TALOC',
        '5004' => 'KIAMBING'
    ];
    
    return $barangayMapping[$code] ?? $code;
}

// Function to format field values for display
function formatFieldValue($field, $value) {
    if ($value === null || $value === '') {
        return $value;
    }
    
    // Handle barangay code to name conversion
    if (strtolower($field) === 'barangay') {
        // Check if it's a PIN format like "144-01-0001-28-929"
        if (strpos($value, '-') !== false) {
            $pinParts = explode('-', $value);
            if (count($pinParts) >= 3 && strlen($pinParts[2]) === 4) {
                $barangayCode = $pinParts[2]; // Third part is the barangay code
                return getBarangayName($barangayCode);
            }
        }
        // Check if it's a numeric code like "128005004"
        elseif (is_numeric($value) && strlen($value) >= 4) {
            if (strlen($value) >= 6) {
                $barangayCode = substr($value, -4);
                return getBarangayName($barangayCode);
            }
        }
    }
    
    return $value;
}

// Helper: fetch first available value by trying multiple key variants
function firstValue(array $source, array $possibleKeys) {
    foreach ($possibleKeys as $key) {
        if (array_key_exists($key, $source) && $source[$key] !== null && $source[$key] !== '') {
            return $source[$key];
        }
    }
    return '';
}

// Helper: print a table row only when value is non-empty (keeps numeric zero)
function echoRowIfNotEmpty(string $label, $value, string $suffix = '') {
    if ($value === null) {
        return;
    }
    $stringValue = is_string($value) ? trim($value) : (is_numeric($value) ? (string)$value : '');
    if ($stringValue === '') {
        return;
    }
    echo '<tr><td><strong>' . htmlspecialchars($label) . ':</strong></td><td>' . htmlspecialchars($stringValue) . ($suffix !== '' ? ' ' . $suffix : '') . '</td></tr>';
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo '<div class="alert alert-danger">Access denied. Please log in.</div>';
    exit;
}

$revisionId = $_POST['revision_id'] ?? '';
$tableName = $_POST['table_name'] ?? '';
$recordId = $_POST['record_id'] ?? '';

if (empty($revisionId) || empty($tableName) || empty($recordId) || $revisionId == 0 || $recordId == 0) {
    echo '<div class="alert alert-danger">Invalid parameters provided. Please ensure you have valid revision data.</div>';
    exit;
}

try {
    $revisionManager = new RevisionManager($pdo);
    
    // Get the revision data
    $revision = $revisionManager->getRevisionData($revisionId);
    
    if (!$revision) {
        echo '<div class="alert alert-danger">Revision not found.</div>';
        exit;
    }
    
    // Get current record data
    $currentData = [];
    $oldData = json_decode($revision['old_data'], true) ?? [];
    $newData = json_decode($revision['new_data'], true) ?? [];
    
    // Get owner information for old data if available
    if (!empty($oldData['owner_id'])) {
        $ownerStmt = $pdo->prepare("
            SELECT o.*, pr.email as pending_email
            FROM owner o 
            LEFT JOIN pending_registrations pr ON CONVERT(o.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci AND pr.status COLLATE utf8mb4_general_ci = 'approved'
            WHERE o.Owner_ID = ?
        ");
        $ownerStmt->execute([$oldData['owner_id']]);
        $oldOwnerData = $ownerStmt->fetch(PDO::FETCH_ASSOC);
        
        // Merge owner data with old data, but preserve original name fields
        if ($oldOwnerData) {
            // Store original name fields before merging
            $originalFname = $oldData['Fname'] ?? null;
            $originalMname = $oldData['Mname'] ?? null;
            $originalLname = $oldData['Lname'] ?? null;
            
            // Merge owner data with old data
            $oldData = array_merge($oldData, $oldOwnerData);
            
            // Restore original name fields
            if ($originalFname !== null) $oldData['Fname'] = $originalFname;
            if ($originalMname !== null) $oldData['Mname'] = $originalMname;
            if ($originalLname !== null) $oldData['Lname'] = $originalLname;
        }
    }
    
    // Get current owner data if it's a property record
    if ($tableName === 'property') {
        // Get current property data with owner information and comprehensive unit value
        $stmt = $pdo->prepare("
            SELECT o.*, 
                   p.*,
                   CONCAT(o.Fname, ' ', o.Mname, ' ', o.Lname) as full_name,
                   pr.barangay_text, pr.email as pending_email,
                   COALESCE(
                       a.unit_value,           -- Priority 1: From assessment table
                       pr.unit_value,          -- Priority 2: From pending_registrations
                       p.Area * 1000           -- Priority 3: Calculated fallback (Area × 1000)
                   ) as unit_value
            FROM property p 
            LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID 
            LEFT JOIN pending_registrations pr ON CONVERT(o.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr.tdn USING utf8mb4) COLLATE utf8mb4_general_ci AND pr.status COLLATE utf8mb4_general_ci = 'approved'
            LEFT JOIN (
                SELECT Property_ID, unit_value,
                       ROW_NUMBER() OVER (PARTITION BY Property_ID ORDER BY Effectivity_Date DESC) as rn
                FROM assessment
            ) a ON p.Property_ID = a.Property_ID AND a.rn = 1
            WHERE p.Property_ID = ?
        ");
        $stmt->execute([$recordId]);
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get current assessment data
        $assessmentStmt = $pdo->prepare("
            SELECT a.*
            FROM assessment a
            WHERE a.Property_ID = ?
        ");
        $assessmentStmt->execute([$recordId]);
        $currentAssessment = $assessmentStmt->fetch(PDO::FETCH_ASSOC);
        
    } elseif ($tableName === 'owner') {
        $stmt = $pdo->prepare("
            SELECT *, CONCAT(Fname, ' ', Mname, ' ', Lname) as full_name
            FROM owner 
            WHERE Owner_ID = ?
        ");
        $stmt->execute([$recordId]);
        $currentData = $stmt->fetch(PDO::FETCH_ASSOC);
        
        // Get properties owned by this owner with comprehensive unit value
        $propertiesStmt = $pdo->prepare("
            SELECT p.*, a.assessment_level, a.assessment_value, a.tax_rate,
                   COALESCE(
                       a.unit_value,           -- Priority 1: From assessment table
                       pr.unit_value,          -- Priority 2: From pending_registrations
                       p.Area * 1000           -- Priority 3: Calculated fallback (Area × 1000)
                   ) as unit_value
            FROM property p
            LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN pending_registrations pr ON (
                (p.TDN = pr.tdn) OR (p.PIN = pr.pin)
            ) AND pr.status = 'approved'
            WHERE p.Owner_ID = ?
        ");
        $propertiesStmt->execute([$recordId]);
        $currentProperties = $propertiesStmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    echo '<div data-revision-id="' . $revisionId . '">';
    
    // Revision Header
    echo '<div class="card mb-4">';
    echo '<div class="card-header bg-primary text-white">';
    echo '<h6 class="mb-0"><i class="fas fa-history"></i> Revision Information</h6>';
    echo '</div>';
    echo '<div class="card-body">';
    echo '<div class="row">';
    echo '<div class="col-md-6">';
    echo '<p><strong>Action:</strong> <span class="badge badge-' . (strtolower($revision['action_type']) === 'create' ? 'success' : (strtolower($revision['action_type']) === 'update' ? 'warning' : 'danger')) . '">' . $revision['action_type'] . '</span></p>';
    echo '<p><strong>Changed By:</strong> ' . htmlspecialchars($revision['changed_by_name']) . '</p>';
    echo '<p><strong>Date:</strong> ' . date('M d, Y H:i:s', strtotime($revision['changed_at'])) . '</p>';
    echo '</div>';
    echo '<div class="col-md-6">';
    echo '<p><strong>Summary:</strong> ' . htmlspecialchars($revision['change_summary']) . '</p>';
    if (!empty($revision['reason'])) {
        echo '<p><strong>Reason:</strong> ' . htmlspecialchars($revision['reason']) . '</p>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    // Past vs Present Data Comparison
    echo '<div class="row">';
    
    // Past Data (Old)
    echo '<div class="col-md-6">';
    echo '<div class="card border-warning">';
    echo '<div class="card-header bg-warning text-dark">';
    echo '<h6 class="mb-0"><i class="fas fa-history"></i> Past Record Data</h6>';
    echo '</div>';
    echo '<div class="card-body">';
    
    if ($tableName === 'property' && !empty($oldData)) {
        // Create property name/identifier
        $propertyName = '';
        if (!empty($oldData['Property_Identification_No'])) {
            $propertyName = $oldData['Property_Identification_No'];
        } elseif (!empty($oldData['TDN'])) {
            $propertyName = 'TDN: ' . $oldData['TDN'];
        } elseif (!empty($oldData['Title_No'])) {
            $propertyName = 'Title: ' . $oldData['Title_No'];
        } else {
            $propertyName = 'Property ID: ' . ($oldData['property_id'] ?? 'N/A');
        }
        
        echo '<h6><i class="fas fa-building"></i> Property Information - ' . htmlspecialchars($propertyName) . ':</h6>';
        echo '<table class="table table-sm table-bordered">';
        echo '<tr><td><strong>Property Name:</strong></td><td>' . htmlspecialchars($propertyName) . '</td></tr>';
        echo '<tr><td><strong>TDN:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['TDN', 'tdn'])) . '</td></tr>';
        echo '<tr><td><strong>Classification:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Classification', 'classification'])) . '</td></tr>';
        echo '<tr><td><strong>Kind of Property:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Kind_of_Property', 'Kind', 'kind_of_property', 'kind'])) . '</td></tr>';
        echo '<tr><td><strong>Property Identification No:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Property_Identification_No', 'PIN', 'pin', 'property_pin'])) . '</td></tr>';
        echo '<tr><td><strong>Location:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Location', 'location', 'Address', 'address'])) . '</td></tr>';
        echo '<tr><td><strong>Area (sqm):</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Area', 'area'])) . '</td></tr>';
        echo '<tr><td><strong>Lot No:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Lot_No', 'lot_no', 'Lot', 'lot'])) . '</td></tr>';
        // Get barangay name - prioritize PIN extraction over other sources
        $barangayName = '';
        if (!empty($oldData['Property_Identification_No'])) {
            // Extract barangay from PIN first (most accurate)
            $barangayName = formatFieldValue('Barangay', $oldData['Property_Identification_No']);
        } elseif (!empty($oldData['barangay_text'])) {
            $barangayName = $oldData['barangay_text'];
        } elseif (!empty($oldData['Barangay'])) {
            $barangayName = formatFieldValue('Barangay', $oldData['Barangay']);
        }
        echo '<tr><td><strong>Barangay:</strong></td><td>' . htmlspecialchars($barangayName) . '</td></tr>';
        echo '<tr><td><strong>PIN:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['PIN', 'pin'])) . '</td></tr>';
        echoRowIfNotEmpty('Title No', firstValue($oldData, ['Title_No', 'title_no', 'Title', 'title']));
        echoRowIfNotEmpty('Declaration Date', firstValue($oldData, ['Declaration_Date', 'declaration_date']));
        echoRowIfNotEmpty('Remarks', firstValue($oldData, ['Remarks', 'Remark', 'remarks', 'remark']));
        echo '</table>';
        
        // Show past owner information if available
        if (!empty($oldData['owner_id'])) {
            echo '<h6><i class="fas fa-user"></i> Owner Information:</h6>';
            echo '<table class="table table-sm table-bordered">';
            echo '<tr><td><strong>Full Name:</strong></td><td>' . htmlspecialchars(($oldData['Fname'] ?? '') . ' ' . ($oldData['Mname'] ?? '') . ' ' . ($oldData['Lname'] ?? '')) . '</td></tr>';
            echo '<tr><td><strong>First Name:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Fname', 'first_name'])) . '</td></tr>';
            echo '<tr><td><strong>Middle Name:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Mname', 'middle_name'])) . '</td></tr>';
            echo '<tr><td><strong>Last Name:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Lname', 'last_name'])) . '</td></tr>';
            // Get address from multiple possible sources
            $address = '';
            $address = firstValue($oldData, ['Address', 'address', 'full_address']);
            echo '<tr><td><strong>Address:</strong></td><td>' . htmlspecialchars($address) . '</td></tr>';
            
            // Get email from pending revision or owner data
            $email = '';
            $email = firstValue($oldData, ['Contact', 'Email', 'pending_email', 'email']);
            echo '<tr><td><strong>Email:</strong></td><td>' . htmlspecialchars($email) . '</td></tr>';
            echo '</table>';
        }
        
    } elseif ($tableName === 'owner' && !empty($oldData)) {
        echo '<h6><i class="fas fa-user"></i> Owner Information:</h6>';
        echo '<table class="table table-sm table-bordered">';
        echo '<tr><td><strong>Full Name:</strong></td><td>' . htmlspecialchars(($oldData['Fname'] ?? '') . ' ' . ($oldData['Mname'] ?? '') . ' ' . ($oldData['Lname'] ?? '')) . '</td></tr>';
        echo '<tr><td><strong>First Name:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Fname', 'first_name'])) . '</td></tr>';
        echo '<tr><td><strong>Middle Name:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Mname', 'middle_name'])) . '</td></tr>';
        echo '<tr><td><strong>Last Name:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Lname', 'last_name'])) . '</td></tr>';
        echo '<tr><td><strong>TDN:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['TDN', 'tdn'])) . '</td></tr>';
        echo '<tr><td><strong>PIN:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['PIN', 'pin'])) . '</td></tr>';
        echo '<tr><td><strong>Address:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Address', 'address', 'full_address'])) . '</td></tr>';
        echo '<tr><td><strong>Email:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Email', 'email', 'Contact'])) . '</td></tr>';
        echo '<tr><td><strong>Phone:</strong></td><td>' . htmlspecialchars(firstValue($oldData, ['Phone', 'phone'])) . '</td></tr>';
        echo '</table>';
    } else {
        echo '<p class="text-muted">No past data available</p>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    // Present Data (Current)
    echo '<div class="col-md-6">';
    echo '<div class="card border-success">';
    echo '<div class="card-header bg-success text-white">';
    echo '<h6 class="mb-0"><i class="fas fa-check-circle"></i> Current Record Data</h6>';
    echo '</div>';
    echo '<div class="card-body">';
    
    if ($tableName === 'property' && !empty($currentData)) {
        // Create property name/identifier
        $propertyName = '';
        if (!empty($currentData['Property_Identification_No'])) {
            $propertyName = $currentData['Property_Identification_No'];
        } elseif (!empty($currentData['TDN'])) {
            $propertyName = 'TDN: ' . $currentData['TDN'];
        } elseif (!empty($currentData['Title_No'])) {
            $propertyName = 'Title: ' . $currentData['Title_No'];
        } else {
            $propertyName = 'Property ID: ' . ($currentData['property_id'] ?? 'N/A');
        }
        
        echo '<h6><i class="fas fa-building"></i> Property Information - ' . htmlspecialchars($propertyName) . ':</h6>';
        echo '<table class="table table-sm table-bordered">';
        echo '<tr><td><strong>Property Name:</strong></td><td>' . htmlspecialchars($propertyName) . '</td></tr>';
        echo '<tr><td><strong>TDN:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['TDN', 'tdn'])) . '</td></tr>';
        echo '<tr><td><strong>Classification:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Classification', 'classification'])) . '</td></tr>';
        echo '<tr><td><strong>Kind of Property:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Kind_of_Property', 'Kind', 'kind_of_property', 'kind'])) . '</td></tr>';
        echo '<tr><td><strong>Property Identification No:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Property_Identification_No', 'PIN', 'pin', 'property_pin'])) . '</td></tr>';
        echo '<tr><td><strong>Location:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Location', 'location', 'Address', 'address'])) . '</td></tr>';
        echo '<tr><td><strong>Area (sqm):</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Area', 'area'])) . '</td></tr>';
        echo '<tr><td><strong>Lot No:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Lot_No', 'lot_no', 'Lot', 'lot'])) . '</td></tr>';
        // Get barangay name - prioritize PIN extraction over other sources
        $barangayName = '';
        if (!empty($currentData['Property_Identification_No'])) {
            // Extract barangay from PIN first (most accurate)
            $barangayName = formatFieldValue('Barangay', $currentData['Property_Identification_No']);
        } elseif (!empty($currentData['barangay_text'])) {
            $barangayName = $currentData['barangay_text'];
        } elseif (!empty($currentData['Barangay'])) {
            $barangayName = formatFieldValue('Barangay', $currentData['Barangay']);
        }
        echo '<tr><td><strong>Barangay:</strong></td><td>' . htmlspecialchars($barangayName) . '</td></tr>';
        echo '<tr><td><strong>PIN:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['PIN', 'pin'])) . '</td></tr>';
        echoRowIfNotEmpty('Title No', firstValue($currentData, ['Title_No', 'title_no', 'Title', 'title']));
        echoRowIfNotEmpty('Declaration Date', firstValue($currentData, ['Declaration_Date', 'declaration_date']));
        echoRowIfNotEmpty('Remarks', firstValue($currentData, ['Remarks', 'Remark', 'remarks', 'remark']));
        echo '</table>';
        
        
        if (!empty($currentData['full_name'])) {
            echo '<h6><i class="fas fa-user"></i> Owner Information:</h6>';
            echo '<table class="table table-sm table-bordered">';
            echo '<tr><td><strong>Full Name:</strong></td><td>' . htmlspecialchars($currentData['full_name']) . '</td></tr>';
            echo '<tr><td><strong>First Name:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Fname', 'first_name'])) . '</td></tr>';
            echo '<tr><td><strong>Middle Name:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Mname', 'middle_name'])) . '</td></tr>';
            echo '<tr><td><strong>Last Name:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Lname', 'last_name'])) . '</td></tr>';
            // Get address from multiple possible sources
            $address = '';
            $address = firstValue($currentData, ['Address', 'address', 'full_address']);
            echo '<tr><td><strong>Address:</strong></td><td>' . htmlspecialchars($address) . '</td></tr>';
            
            // Get email from pending revision or owner data
            $email = '';
            $email = firstValue($currentData, ['Contact', 'Email', 'pending_email', 'email']);
            echo '<tr><td><strong>Email:</strong></td><td>' . htmlspecialchars($email) . '</td></tr>';
            echo '</table>';
        }
        
    } elseif ($tableName === 'owner' && !empty($currentData)) {
        echo '<h6><i class="fas fa-user"></i> Owner Information:</h6>';
        echo '<table class="table table-sm table-bordered">';
        echo '<tr><td><strong>Full Name:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['full_name'])) . '</td></tr>';
        echo '<tr><td><strong>First Name:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Fname', 'first_name'])) . '</td></tr>';
        echo '<tr><td><strong>Middle Name:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Mname', 'middle_name'])) . '</td></tr>';
        echo '<tr><td><strong>Last Name:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['Lname', 'last_name'])) . '</td></tr>';
        echo '<tr><td><strong>TDN:</strong></td><td>' . htmlspecialchars(firstValue($currentData, ['TDN', 'tdn'])) . '</td></tr>';
        // Get address from multiple possible sources
        $address = '';
        if (!empty($currentData['Address'])) {
            $address = $currentData['Address'];
        } elseif (!empty($currentData['address'])) {
            $address = $currentData['address'];
        } elseif (!empty($currentData['full_address'])) {
            $address = $currentData['full_address'];
        }
        echo '<tr><td><strong>Address:</strong></td><td>' . htmlspecialchars($address) . '</td></tr>';
        
        // Get email from pending revision or owner data
        $email = '';
        if (!empty($currentData['Contact'])) {
            $email = $currentData['Contact'];
        } elseif (!empty($currentData['Email'])) {
            $email = $currentData['Email'];
        } elseif (!empty($currentData['pending_email'])) {
            $email = $currentData['pending_email'];
        } elseif (!empty($currentData['email'])) {
            $email = $currentData['email'];
        }
        echo '<tr><td><strong>Email:</strong></td><td>' . htmlspecialchars($email) . '</td></tr>';
        echo '<tr><td><strong>Phone:</strong></td><td>' . htmlspecialchars($currentData['Phone'] ?? '') . '</td></tr>';
        echo '<tr><td><strong>Date of Birth:</strong></td><td>' . htmlspecialchars($currentData['Date_of_Birth'] ?? '') . '</td></tr>';
        echo '<tr><td><strong>Gender:</strong></td><td>' . htmlspecialchars($currentData['Gender'] ?? '') . '</td></tr>';
        echo '<tr><td><strong>Civil Status:</strong></td><td>' . htmlspecialchars($currentData['Civil_Status'] ?? '') . '</td></tr>';
        echo '</table>';
        
        // Show properties owned by this owner
        if (!empty($currentProperties)) {
            echo '<h6><i class="fas fa-building"></i> Properties Owned:</h6>';
            echo '<div class="table-responsive">';
            echo '<table class="table table-sm table-bordered">';
            echo '<thead class="thead-light">';
            echo '<tr><th>TDN</th><th>Classification</th><th>Kind</th><th>Location</th><th>Area</th><th>Unit Value</th><th>Assessment Level</th><th>Assessment Value</th><th>Tax Rate</th></tr>';
            echo '</thead><tbody>';
            foreach ($currentProperties as $property) {
                echo '<tr>';
                echo '<td>' . htmlspecialchars(firstValue($property, ['TDN', 'tdn'])) . '</td>';
                echo '<td>' . htmlspecialchars(firstValue($property, ['Classification', 'classification'])) . '</td>';
                echo '<td>' . htmlspecialchars(firstValue($property, ['Kind_of_Property', 'kind', 'kind_of_property'])) . '</td>';
                echo '<td>' . htmlspecialchars(firstValue($property, ['Location', 'location', 'Address', 'address'])) . '</td>';
                echo '<td>' . htmlspecialchars(firstValue($property, ['Area', 'area'])) . ' sqm</td>';
                echo '<td>₱' . number_format($property['unit_value'] ?? 0, 2) . '</td>';
                echo '<td>' . htmlspecialchars($property['assessment_level'] ?? 'N/A') . '%</td>';
                echo '<td>₱' . number_format($property['assessment_value'] ?? 0, 2) . '</td>';
                echo '<td>' . number_format($property['tax_rate'] ?? 0, 2) . '%</td>';
                echo '</tr>';
            }
            echo '</tbody></table>';
            echo '</div>';
        }
    } else {
        echo '<p class="text-muted">No current data available</p>';
    }
    echo '</div>';
    echo '</div>';
    echo '</div>';
    
    echo '</div>'; // End row
    
    echo '</div>'; // End main container
    
} catch (Exception $e) {
    echo '<div class="alert alert-danger">Error loading record details: ' . htmlspecialchars($e->getMessage()) . '</div>';
}
?>
