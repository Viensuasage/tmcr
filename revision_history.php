<?php
session_start();
require 'includes/simple_session.php';
require 'db_connect.php';
require 'includes/revision_functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}

// Check permissions
if (!in_array(getUserRole(), ['superadmin', 'admin'])) {
    $_SESSION['error'] = "Access denied. You don't have permission to view revision history.";
    header("Location: dashboard.php");
    exit;
}

// Check if database connection is available
if (!$pdo) {
    $_SESSION['error'] = "Database connection failed. Please check your database settings.";
    header("Location: dashboard.php");
    exit;
}

try {
    $revisionManager = new RevisionManager($pdo);
} catch (Exception $e) {
    error_log("Failed to initialize RevisionManager: " . $e->getMessage());
    $_SESSION['error'] = "Failed to initialize revision system. Please contact administrator.";
    header("Location: dashboard.php");
    exit;
}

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

// Get parameters
$tableName = $_GET['table'] ?? 'property';
$recordId = $_GET['record_id'] ?? '';
$action = $_GET['action'] ?? 'list';
$actionType = $_GET['action_type'] ?? '';
$changedBy = $_GET['changed_by'] ?? '';
$dateFrom = $_GET['date_from'] ?? '';
$dateTo = $_GET['date_to'] ?? '';
$keyword = $_GET['keyword'] ?? '';

// Pagination parameters
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$perPage = 5; // Show 5 records per page
$offset = ($page - 1) * $perPage;
$ownerName = $_GET['owner_name'] ?? '';
$pin = $_GET['pin'] ?? '';
$searchQuery = $_GET['search_query'] ?? '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_comment'])) {
        $revisionId = $_POST['revision_id'];
        $comment = trim($_POST['comment']);
        
        if ($comment) {
            if ($revisionManager->addRevisionComment($revisionId, $comment)) {
                $_SESSION['success'] = "Comment added successfully.";
            } else {
                $_SESSION['error'] = "Failed to add comment.";
            }
        }
    }
    
    
    
    
    
    
    
    // Create table if it doesn't exist
    if (isset($_POST['create_table'])) {
        try {
            $createTableSQL = "
                CREATE TABLE IF NOT EXISTS revision_history (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    table_name VARCHAR(50) NOT NULL,
                    record_id INT NOT NULL,
                    action_type ENUM('CREATE', 'UPDATE', 'DELETE', 'RESTORE') NOT NULL,
                    old_data JSON,
                    new_data JSON,
                    change_summary TEXT,
                    reason TEXT,
                    changed_by_name VARCHAR(100),
                    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    is_current BOOLEAN DEFAULT TRUE,
                    comments TEXT
                )";
            
            $pdo->exec($createTableSQL);
            $_SESSION['success'] = "Table 'revision_history' created successfully!";
            error_log("Table 'revision_history' created successfully");
        } catch (Exception $e) {
            $_SESSION['error'] = "Error creating table: " . $e->getMessage();
            error_log("Error creating table: " . $e->getMessage());
        }
    }
    
    
    if (isset($_POST['action']) && $_POST['action'] === 'recreate_table') {
        try {
            // Drop and recreate the revision_history table
            $pdo->exec("DROP TABLE IF EXISTS revision_history");
            
            $createTableSQL = "
                CREATE TABLE revision_history (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    table_name VARCHAR(50) NOT NULL,
                    record_id INT NOT NULL,
                    action_type ENUM('CREATE', 'UPDATE', 'DELETE', 'RESTORE') NOT NULL,
                    old_data JSON,
                    new_data JSON,
                    change_summary TEXT,
                    reason TEXT,
                    changed_by_name VARCHAR(100),
                    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    is_current BOOLEAN DEFAULT TRUE,
                    comments TEXT
                )";
            
            $pdo->exec($createTableSQL);
            $_SESSION['success'] = "Revision history table recreated successfully with proper auto-increment.";
        } catch (Exception $e) {
            error_log("Error recreating table: " . $e->getMessage());
            $_SESSION['error'] = "Failed to recreate table: " . $e->getMessage();
        }
    }
    
    header("Location: " . $_SERVER['REQUEST_URI']);
    exit;
}


// Get data based on action
$revisions = [];
$comparison = null;
$stats = [];

// Debug: Check if we have any revision data at all
$total_revisions = 0;
try {
    $debug_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM revision_history");
    $debug_stmt->execute();
    $total_revisions = $debug_stmt->fetch(PDO::FETCH_ASSOC)['total'];
    error_log("Total revisions in database: " . $total_revisions);
} catch (PDOException $e) {
    error_log("revision_history table doesn't exist: " . $e->getMessage());
    $total_revisions = 0;
}

// If no revisions found, try to get some sample data for testing
if ($total_revisions == 0) {
    error_log("No revisions found in database, checking if revision_history table exists");
    try {
        $check_table = $pdo->query("SHOW TABLES LIKE 'revision_history'");
        $table_exists = $check_table->fetch();
        error_log("revision_history table exists: " . ($table_exists ? 'Yes' : 'No'));
        
        // If table doesn't exist, create it
        if (!$table_exists) {
            error_log("Creating revision_history table");
            try {
                $create_table = $pdo->exec("
                    CREATE TABLE revision_history (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        table_name VARCHAR(50) NOT NULL,
                        record_id INT NOT NULL,
                        action_type ENUM('CREATE', 'UPDATE', 'DELETE', 'RESTORE') NOT NULL,
                        old_data JSON,
                        new_data JSON,
                        change_summary TEXT,
                        reason TEXT,
                        changed_by_name VARCHAR(100),
                        changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        is_current BOOLEAN DEFAULT TRUE,
                        comments TEXT
                    )
                ");
                error_log("Table creation result: " . $create_table);
                
                // After creating table, update the count
                $debug_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM revision_history");
                $debug_stmt->execute();
                $total_revisions = $debug_stmt->fetch(PDO::FETCH_ASSOC)['total'];
                error_log("Total revisions after table creation: " . $total_revisions);
            } catch (PDOException $createError) {
                error_log("Error creating revision_history table: " . $createError->getMessage());
            }
        }
    } catch (Exception $e) {
        error_log("Error checking table existence: " . $e->getMessage());
    }
    
    // If table exists but is empty, add some sample data for testing
    if ($table_exists && $total_revisions == 0) {
        error_log("Table exists but is empty, adding sample revision data");
        try {
            // Get some property data to create sample revisions
            $property_stmt = $pdo->prepare("
                SELECT p.Property_ID, p.Property_Identification_No, p.Classification, p.Kind_of_Property,
                       o.Fname, o.Mname, o.Lname, o.TDN, o.PIN
                FROM property p 
                LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID 
                WHERE p.Property_ID > 0
                LIMIT 5
            ");
            $property_stmt->execute();
            $properties = $property_stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Debug: Log property data
            error_log("Debug: Found " . count($properties) . " properties for automatic sample data");
            if (!empty($properties)) {
                error_log("Debug: First property: " . print_r($properties[0], true));
            }
            
            $reasons = [
                'Property assessment update requested by owner',
                'Tax declaration revision submitted',
                'Property classification change needed',
                'Owner information update required',
                'Property boundary adjustment requested'
            ];
            
            $summaries = [
                'Updated property classification from residential to commercial',
                'Modified owner contact information and tax details',
                'Changed property assessment value and tax rate',
                'Updated property boundaries and lot dimensions',
                'Revised property ownership documentation'
            ];
            
            foreach ($properties as $index => $property) {
                // Create different old and new data to show actual changes
                $old_classification = $property['Classification'];
                $new_classification = $old_classification === 'Residential' ? 'Commercial' : 'Residential';
                
                $old_data = json_encode([
                    'Property_Identification_No' => $property['Property_Identification_No'],
                    'Classification' => $old_classification,
                    'Kind_of_Property' => $property['Kind_of_Property'],
                    'Fname' => $property['Fname'],
                    'Mname' => $property['Mname'],
                    'Lname' => $property['Lname'],
                    'TDN' => $property['TDN'],
                    'PIN' => $property['PIN']
                ]);
                
                $new_data = json_encode([
                    'Property_Identification_No' => $property['Property_Identification_No'],
                    'Classification' => $new_classification,
                    'Kind_of_Property' => $property['Kind_of_Property'],
                    'Fname' => $property['Fname'],
                    'Mname' => $property['Mname'],
                    'Lname' => $property['Lname'],
                    'TDN' => $property['TDN'],
                    'PIN' => $property['PIN']
                ]);
                
                $reason = $reasons[$index % count($reasons)];
                $summary = $summaries[$index % count($summaries)];
                
                $insert_stmt = $pdo->prepare("
                    INSERT INTO revision_history 
                    (table_name, record_id, action_type, old_data, new_data, change_summary, reason, changed_by_name, changed_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
                ");
                
                $insert_stmt->execute([
                    'property',
                    $property['Property_ID'],
                    'UPDATE',
                    $old_data,
                    $new_data,
                    $summary,
                    $reason,
                    'System'
                ]);
            }
            
            // Update count after adding sample data
            $debug_stmt = $pdo->prepare("SELECT COUNT(*) as total FROM revision_history");
            $debug_stmt->execute();
            $total_revisions = $debug_stmt->fetch(PDO::FETCH_ASSOC)['total'];
            error_log("Total revisions after adding sample data: " . $total_revisions);
            
        } catch (Exception $sampleError) {
            error_log("Error adding sample data: " . $sampleError->getMessage());
        }
    }
}

if ($action === 'list') {
    // Check if any search parameters are provided
    $hasSearchParams = !empty($recordId) || !empty($actionType) || !empty($changedBy) || !empty($dateFrom) || !empty($dateTo) || !empty($keyword) || !empty($ownerName) || !empty($pin) || !empty($searchQuery);
    
    // Always try to get revisions, even if table was just created
    try {
        if ($hasSearchParams) {
            // Check for unified search query
            if (!empty($searchQuery)) {
                // Unified search by PIN or owner name - including pending revisions
                $stmt = $pdo->prepare("
                    SELECT DISTINCT
                        rh.id,
                        rh.table_name,
                        rh.record_id,
                        rh.action_type,
                        rh.old_data,
                        rh.new_data,
                        rh.change_summary,
                        rh.reason,
                        rh.changed_by_name,
                        rh.changed_at,
                        rh.is_current,
                        rh.comments,
                        CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                        p.Property_Identification_No, 
                        p.Classification, 
                        p.Kind_of_Property,
                        COALESCE(rh.changed_by_name, 'System') as changed_by_name,
                        NULL as property_photo,
                        NULL as id_image,
                        NULL as property_owner_id,
                        'revision_history' as source_table
                    FROM revision_history rh
                    LEFT JOIN property p ON rh.record_id = p.Property_ID AND rh.table_name = 'property'
                    LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                    WHERE rh.table_name = ? AND (
                        p.Property_Identification_No LIKE ? OR 
                        CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) LIKE ?
                    )
                    
                    UNION ALL
                    
                    SELECT DISTINCT
                        pr.id,
                        'property' as table_name,
                        pr.owner_id as record_id,
                        'UPDATE' as action_type,
                        NULL as old_data,
                        JSON_OBJECT(
                            'revision_reason', pr.revision_reason,
                            'new_classification', pr.new_classification,
                            'new_property_kind', pr.new_property_kind,
                            'new_unit_value', pr.new_unit_value,
                            'new_owner_name', pr.new_owner_name,
                            'new_owner_address', pr.new_owner_address,
                            'new_owner_contact', pr.new_owner_contact,
                            'property_photo', pr.property_photo,
                            'id_image', pr.id_image,
                            'property_owner_id', pr.property_owner_id
                        ) as new_data,
                        CONCAT('Property revision submitted: ', pr.revision_reason) as change_summary,
                        pr.revision_reason as reason,
                        CONCAT(po.first_name, ' ', po.last_name) as changed_by_name,
                        pr.created_at as changed_at,
                        CASE WHEN pr.status = 'pending' THEN 1 ELSE 0 END as is_current,
                        CONCAT('Status: ', pr.status) as comments,
                        CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                        p.Property_Identification_No, 
                        p.Classification, 
                        p.Kind_of_Property,
                        CONCAT(po.first_name, ' ', po.last_name) as changed_by_name,
                        pr.property_photo,
                        pr.id_image,
                        pr.property_owner_id,
                        'pending_revisions' as source_table
                    FROM pending_revisions pr
                    LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                    LEFT JOIN (
                        SELECT DISTINCT p1.Owner_ID, p1.Property_Identification_No, p1.Classification, p1.Kind_of_Property, p1.Property_ID
                        FROM property p1
                        WHERE p1.Property_ID = (
                            SELECT p2.Property_ID 
                            FROM property p2 
                            WHERE p2.Owner_ID = p1.Owner_ID 
                            ORDER BY p2.Property_ID 
                            LIMIT 1
                        )
                    ) p ON pr.owner_id = p.Owner_ID
                    LEFT JOIN property_owners po ON pr.property_owner_id = po.id
                    WHERE pr.status IN ('pending', 'approved', 'rejected') AND (
                        p.Property_Identification_No LIKE ? OR 
                        CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) LIKE ?
                    )
                    
                    ORDER BY changed_at DESC
                    LIMIT 100
                ");
                $searchTerm = '%' . $searchQuery . '%';
                $stmt->execute([$tableName, $searchTerm, $searchTerm, $searchTerm, $searchTerm]);
                $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                error_log("Unified search returned " . count($revisions) . " revisions");
                
                // Set pagination variables for this path
                $totalRecords = count($revisions);
                $totalPages = ceil($totalRecords / $perPage);
            } elseif (!empty($ownerName) || !empty($pin)) {
                // Custom search by owner name or PIN (legacy support)
                $searchConditions = [];
                $searchParams = [];
                
                if (!empty($ownerName)) {
                    $searchConditions[] = "CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) LIKE ?";
                    $searchParams[] = '%' . $ownerName . '%';
                }
                
                if (!empty($pin)) {
                    $searchConditions[] = "p.Property_Identification_No LIKE ?";
                    $searchParams[] = '%' . $pin . '%';
                }
                
                $whereClause = "WHERE rh.table_name = ? AND (" . implode(' OR ', $searchConditions) . ")";
                $searchParams[] = $tableName;
                
                $stmt = $pdo->prepare("
                    SELECT rh.*, 
                           CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                           p.Property_Identification_No, p.Classification, p.Kind_of_Property,
                           COALESCE(rh.changed_by_name, 'System') as changed_by_name
                    FROM revision_history rh
                    LEFT JOIN property p ON rh.record_id = p.Property_ID AND rh.table_name = 'property'
                    LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                    $whereClause
                    ORDER BY rh.changed_at DESC
                    LIMIT 100
                ");
                $stmt->execute($searchParams);
                $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                error_log("Custom search returned " . count($revisions) . " revisions");
                
                // Set pagination variables for this path
                $totalRecords = count($revisions);
                $totalPages = ceil($totalRecords / $perPage);
            } else {
                // Use search functionality with parameters
    $revisions = $revisionManager->searchRevisions($tableName, $recordId, $actionType, $changedBy, $dateFrom, $dateTo, $keyword);
    
    // Set pagination variables for this path
    $totalRecords = count($revisions);
    $totalPages = ceil($totalRecords / $perPage);
            }
        } else {
            // If no search parameters, show all recent revisions
            $revisions = $revisionManager->getAllRecentRevisions(100); // Increased limit to 100
            
            // Set pagination variables for this path
            $totalRecords = count($revisions);
            $totalPages = ceil($totalRecords / $perPage);
        }
        
        // If RevisionManager returns empty, try direct query including pending revisions
        if (empty($revisions)) {
            error_log("RevisionManager returned empty, trying direct query with pending revisions");
            
            // Combine revision_history and pending_revisions data
            $stmt = $pdo->prepare("
                SELECT DISTINCT
                    rh.id,
                    rh.table_name,
                    rh.record_id,
                    rh.action_type,
                    rh.old_data,
                    rh.new_data,
                    rh.change_summary,
                    rh.reason,
                    rh.changed_by_name,
                    rh.changed_at,
                    rh.is_current,
                    rh.comments,
                    CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                    p.Property_Identification_No, 
                    p.Classification, 
                    p.Kind_of_Property,
                    COALESCE(rh.changed_by_name, 'System') as changed_by_name,
                    NULL as property_photo,
                    NULL as id_image,
                    NULL as property_owner_id,
                    'revision_history' as source_table
                FROM revision_history rh
                LEFT JOIN property p ON rh.record_id = p.Property_ID AND rh.table_name = 'property'
                LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                WHERE rh.table_name = ?
                
                UNION ALL
                
                SELECT DISTINCT
                    pr.id,
                    'property' as table_name,
                    pr.owner_id as record_id,
                    'UPDATE' as action_type,
                    NULL as old_data,
                    JSON_OBJECT(
                        'revision_reason', pr.revision_reason,
                        'new_classification', pr.new_classification,
                        'new_property_kind', pr.new_property_kind,
                        'new_unit_value', pr.new_unit_value,
                        'new_owner_name', pr.new_owner_name,
                        'new_owner_address', pr.new_owner_address,
                        'new_owner_contact', pr.new_owner_contact,
                        'property_photo', pr.property_photo,
                        'id_image', pr.id_image,
                        'property_owner_id', pr.property_owner_id
                    ) as new_data,
                    CONCAT('Property revision submitted: ', pr.revision_reason) as change_summary,
                    pr.revision_reason as reason,
                    CONCAT(po.first_name, ' ', po.last_name) as changed_by_name,
                    pr.created_at as changed_at,
                    CASE WHEN pr.status = 'pending' THEN 1 ELSE 0 END as is_current,
                    CONCAT('Status: ', pr.status) as comments,
                    CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                    p.Property_Identification_No, 
                    p.Classification, 
                    p.Kind_of_Property,
                    CONCAT(po.first_name, ' ', po.last_name) as changed_by_name,
                    pr.property_photo,
                    pr.id_image,
                    pr.property_owner_id,
                    'pending_revisions' as source_table
                FROM pending_revisions pr
                LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                LEFT JOIN (
                    SELECT DISTINCT p1.Owner_ID, p1.Property_Identification_No, p1.Classification, p1.Kind_of_Property, p1.Property_ID
                    FROM property p1
                    WHERE p1.Property_ID = (
                        SELECT p2.Property_ID 
                        FROM property p2 
                        WHERE p2.Owner_ID = p1.Owner_ID 
                        ORDER BY p2.Property_ID 
                        LIMIT 1
                    )
                ) p ON pr.owner_id = p.Owner_ID
                LEFT JOIN property_owners po ON pr.property_owner_id = po.id
                WHERE pr.status IN ('pending', 'approved', 'rejected')
                
                ORDER BY changed_at DESC
                LIMIT 100
            ");
            $stmt->execute([$tableName]);
            $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("Combined query returned " . count($revisions) . " revisions");
            
            // Set pagination variables for this path
            $totalRecords = count($revisions);
            $totalPages = ceil($totalRecords / $perPage);
        }
    } catch (Exception $e) {
        error_log("Error fetching revisions: " . $e->getMessage());
        // Fallback: try direct database query
        try {
            $stmt = $pdo->prepare("
                SELECT rh.*, 
                       CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                       p.Property_Identification_No, p.Classification, p.Kind_of_Property,
                       COALESCE(rh.changed_by_name, 'System') as changed_by_name
                FROM revision_history rh
                LEFT JOIN property p ON rh.record_id = p.Property_ID AND rh.table_name = 'property'
                LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                WHERE rh.table_name = ?
                ORDER BY rh.changed_at DESC
                LIMIT 100
            ");
            $stmt->execute([$tableName]);
            $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("Fallback query returned " . count($revisions) . " revisions");
            
            // Set pagination variables for this path
            $totalRecords = count($revisions);
            $totalPages = ceil($totalRecords / $perPage);
        } catch (PDOException $dbError) {
            error_log("Fallback query also failed: " . $dbError->getMessage());
            // Last resort: get any revisions without joins
            try {
                $stmt = $pdo->prepare("SELECT * FROM revision_history ORDER BY changed_at DESC LIMIT 100");
                $stmt->execute();
                $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
                error_log("Last resort query returned " . count($revisions) . " revisions");
                
                // Set pagination variables for this path
                $totalRecords = count($revisions);
                $totalPages = ceil($totalRecords / $perPage);
            } catch (PDOException $lastError) {
                error_log("Last resort query failed: " . $lastError->getMessage());
                $revisions = [];
                $error_message = "Error loading revision data: " . $e->getMessage();
            }
        }
    }
    
    // If still no revisions, show helpful message
    if (empty($revisions) && $total_revisions == 0) {
        $error_message = "No revision history available. The revision tracking system needs to be initialized.";
    }
} elseif ($tableName && $recordId) {
    try {
    $revisions = $revisionManager->getRevisionHistory($tableName, $recordId);
    } catch (Exception $e) {
        error_log("Error fetching revision history: " . $e->getMessage());
        // Fallback: try direct database query
        try {
            $stmt = $pdo->prepare("
                SELECT rh.*, 
                       CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                       p.Property_Identification_No, p.Classification, p.Kind_of_Property
                FROM revision_history rh
                LEFT JOIN property p ON rh.record_id = p.Property_ID AND rh.table_name = 'property'
                LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                WHERE rh.table_name = ? AND rh.record_id = ?
                ORDER BY rh.changed_at DESC
            ");
            $stmt->execute([$tableName, $recordId]);
            $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $dbError) {
            error_log("Fallback query also failed: " . $dbError->getMessage());
            $revisions = [];
            $error_message = "Error loading revision history: " . $e->getMessage();
        }
    }
} else {
    try {
    // Get total count for pagination
    $countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM revision_history");
    $countStmt->execute();
    $totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
    $totalPages = ceil($totalRecords / $perPage);
    
    // If no specific table/record, show all recent revisions with pagination
    $revisions = $revisionManager->getAllRecentRevisions($perPage, $offset); // Get revisions with pagination
    
    } catch (Exception $e) {
        error_log("Error fetching recent revisions: " . $e->getMessage());
        // Fallback: try direct database query
        try {
            $stmt = $pdo->prepare("
                SELECT rh.*, 
                       CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) as owner_name,
                       p.Property_Identification_No, p.Classification, p.Kind_of_Property
                FROM revision_history rh
                LEFT JOIN property p ON rh.record_id = p.Property_ID AND rh.table_name = 'property'
                LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                WHERE rh.table_name = ?
                ORDER BY rh.changed_at DESC
                LIMIT ? OFFSET ?
            ");
            $stmt->execute([$tableName, $perPage, $offset]);
            $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $dbError) {
            error_log("Fallback query also failed: " . $dbError->getMessage());
            $revisions = [];
            $error_message = "Error loading recent revisions: " . $e->getMessage();
        }
    }
}

if ($action === 'compare' && isset($_GET['rev1']) && isset($_GET['rev2'])) {
    $comparison = $revisionManager->compareRevisions($_GET['rev1'], $_GET['rev2']);
}

if ($action === 'stats') {
    $stats = $revisionManager->getRevisionStats();
}

$page_title = "Revision History";
?>

<?php include 'includes/header.php'; ?>

<style>
/* Modern, Clean Revision History Styling */
.revision-card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    margin-bottom: 1.5rem;
    transition: all 0.3s ease;
    overflow: hidden;
    background: #fff;
    border-left: 5px solid #4facfe;
}

.revision-card:hover {
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
    transform: translateY(-3px);
}

.revision-card.create {
    border-left-color: #28a745;
    background: linear-gradient(135deg, #fff 0%, #f8fff9 100%);
}

.revision-card.update {
    border-left-color: #ffc107;
    background: linear-gradient(135deg, #fff 0%, #fffbf0 100%);
}

.revision-card.delete {
    border-left-color: #dc3545;
    background: linear-gradient(135deg, #fff 0%, #fff5f5 100%);
}


.revision-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    padding: 1.25rem;
    border-bottom: 1px solid #dee2e6;
    position: relative;
}

.revision-header::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 3px;
    background:  #6495ED;
}

.revision-body {
    padding: 1.25rem;
    background: #fff;
}

.revision-body p {
    margin-bottom: 0.75rem;
    line-height: 1.5;
}

.revision-body p:last-child {
    margin-bottom: 0;
}

/* Enhanced Badge Styling */
.badge {
    font-size: 0.75rem;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.badge-success {
    background: linear-gradient(135deg, #28a745, #20c997);
    color: white;
}

.badge-warning {
    background: linear-gradient(135deg, #ffc107, #fd7e14);
    color: white;
}

.badge-danger {
    background: linear-gradient(135deg, #dc3545, #e83e8c);
    color: white;
}

.badge-primary {
    background:  #6495ED;
    color: white;
}

/* Modern Button Styling */
.btn {
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
    border: none;
    padding: 0.5rem 1rem;
}

.btn-outline-info {
    background: #007bff;
    color: white;
    border: none;
}

.btn-outline-info:hover {
    background:  #007bff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(23, 162, 184, 0.3);
}

.btn-outline-warning {
    background: linear-gradient(135deg, #ffc107, #fd7e14);
    color: white;
    border: none;
}

.btn-outline-warning:hover {
    background: linear-gradient(135deg, #e0a800, #e55a00);
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(255, 193, 7, 0.3);
}

.btn-primary {
    background: #007bff;
    border: none;
}

.btn-primary:hover {
    background: #007bff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.3);
}

.btn-success {
    background: linear-gradient(135deg, #28a745, #20c997);
    border: none;
}

.btn-info {
    background: #007bff;
    border: none;
}

.btn-warning {
    background: linear-gradient(135deg, #ffc107, #fd7e14);
    border: none;
    color: white;
}

/* Enhanced Form Styling */
.form-control {
    border-radius: 8px;
    border: 2px solid #e9ecef;
    padding: 0.75rem 1rem;
    transition: all 0.3s ease;
    background: #fff;
}

.form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 4px rgba(79, 172, 254, 0.1);
    background: #fff;
}

.form-label {
    font-weight: 600;
    color: #495057;
    margin-bottom: 0.5rem;
}

/* Modern Card Styling */
.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
    overflow: hidden;
}

.card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    padding: 1.25rem;
}

.card-header-tabs {
    border-bottom: none;
    margin-bottom: -1px;
}

.card-header-tabs .nav-link {
    border: none;
    border-radius: 8px 8px 0 0;
    margin-right: 0.5rem;
    padding: 0.75rem 1.25rem;
    font-weight: 500;
    transition: all 0.3s ease;
}

.card-header-tabs .nav-link.active {
    background: #007bff;
    color: white;
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.3);
}

.card-header-tabs .nav-link:hover:not(.active) {
    background: #e9ecef;
    color: #495057;
}

/* Enhanced Search Section */
.search-section {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-radius: 16px;
    padding: 2rem;
    margin-bottom: 2rem;
    border: 1px solid #dee2e6;
    box-shadow: 0 4px 12px rgba(0,0,0,0.05);
    position: relative;
    overflow: hidden;
}

.search-section::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: #007bff;
}

.search-section .card-title {
    color: #495057;
    font-weight: 600;
    margin-bottom: 1.5rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
}

.search-input-group {
    position: relative;
}

.search-input-group .input-group-text {
    background: #007bff;
    border: none;
    color: white;
    font-weight: 500;
}

.search-input-group .form-control {
    border-left: none;
    border-radius: 0 8px 8px 0;
}

.search-input-group .form-control:focus {
    border-color: #007bff;
    box-shadow: 0 0 0 4px rgba(79, 172, 254, 0.1);
}


.form-text {
    font-size: 0.875rem;
    color: #6c757d;
    margin-top: 0.5rem;
    display: flex;
    align-items: center;
    gap: 0.25rem;
}

/* Modern Alert Styling */
.alert {
    border-radius: 8px;
    border: none;
    padding: 1rem 1.25rem;
    margin-bottom: 1.5rem;
}

.alert-success {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    color: #155724;
    border-left: 4px solid #28a745;
}

.alert-danger {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    color: #721c24;
    border-left: 4px solid #dc3545;
}

.alert-info {
    background: linear-gradient(135deg, #d1ecf1, #bee5eb);
    color: #0c5460;
    border-left: 4px solid  #007bff;
}

/* Enhanced Pagination */
.pagination {
    justify-content: center;
    margin-top: 2rem;
}

.pagination .page-link {
    color:  #007bff;
    border: 2px solid #e9ecef;
    padding: 0.75rem 1rem;
    margin: 0 0.25rem;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.pagination .page-link:hover {
    color: #007bff;
    background: #007bff;
    color: white;
    border-color: #007bff;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(79, 172, 254, 0.3);
}

.pagination .page-item.active .page-link {
    background: #007bff;
    border-color: #007bff;
    color: white;
    box-shadow: 0 4px 12px rgba(79, 172, 254, 0.3);
}

.pagination .page-item.disabled .page-link {
    color: #6c757d;
    background: #f8f9fa;
    border-color: #e9ecef;
}

/* Content Wrapper Improvements */
.content-wrapper {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    min-height: 100vh;
}

/* Section Headers */
.section-header {
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
    padding: 1.5rem;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    border: 1px solid #dee2e6;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.section-header h5 {
    color: #495057;
    font-weight: 600;
    margin: 0;
}

/* Enhanced Empty State Styling */
.empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: linear-gradient(135deg, #fff 0%, #f8f9fa 100%);
    border-radius: 16px;
    border: 2px dashed #dee2e6;
    margin: 2rem 0;
    position: relative;
    overflow: hidden;
}

.empty-state::before {
    content: '';
    position: absolute;
    top: -50%;
    left: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(79, 172, 254, 0.05) 0%, transparent 70%);
    animation: float 6s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0px) rotate(0deg); }
    50% { transform: translateY(-10px) rotate(180deg); }
}

.empty-state-icon {
    position: relative;
    z-index: 2;
    margin-bottom: 1.5rem;
}

.empty-state-icon i {
    font-size: 4rem;
    color: #007bff;
    opacity: 0.8;
    animation: pulse 2s ease-in-out infinite;
}

@keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.8; }
    50% { transform: scale(1.1); opacity: 1; }
}

.empty-state-title {
    color: #495057;
    font-weight: 600;
    margin-bottom: 1rem;
    position: relative;
    z-index: 2;
}

.empty-state-description {
    color: #6c757d;
    font-size: 1.1rem;
    line-height: 1.6;
    margin-bottom: 2rem;
    position: relative;
    z-index: 2;
}

.empty-state-actions {
    position: relative;
    z-index: 2;
}

.empty-state-actions .btn {
    margin: 0.5rem;
    padding: 0.75rem 1.5rem;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.empty-state-actions .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

/* Changes List Styling */
.changes-list {
    max-height: 300px;
    overflow-y: auto;
    border-radius: 8px;
    background: #f8f9fa;
    padding: 1rem;
}

.change-item {
    padding: 0.75rem 1rem;
    margin: 0.5rem 0;
    border-radius: 8px;
    border-left: 4px solid #dee2e6;
    background: #fff;
    transition: all 0.3s ease;
}

.change-item:hover {
    transform: translateX(5px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

.change-item.added {
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    border-left-color: #28a745;
}

.change-item.modified {
    background: linear-gradient(135deg, #fff3cd, #ffeaa7);
    border-left-color: #ffc107;
}

.change-item.removed {
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    border-left-color: #dc3545;
}

/* Comparison View */
.comparison-view {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border: 1px solid #dee2e6;
    border-radius: 12px;
    padding: 2rem;
    margin: 2rem 0;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

/* Stats Grid */
.stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 1.5rem;
    margin: 2rem 0;
}

.stat-card {
    background: linear-gradient(135deg, #fff, #f8f9fa);
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    text-align: center;
    transition: all 0.3s ease;
    border: 1px solid #e9ecef;
}

.stat-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 8px 25px rgba(0,0,0,0.12);
}

.stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    background: #007bff;
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 0.5rem;
}

.stat-label {
    color: #6c757d;
    font-weight: 500;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 0.875rem;
}

/* Modal Enhancements */
.modal-backdrop {
    background: rgba(0,0,0,0.6);
    backdrop-filter: blur(4px);
}

#viewRecordModal .modal-dialog {
    max-width: 95%;
    width: 95%;
}

#viewRecordModal .modal-content {
    border-radius: 12px;
    border: none;
    box-shadow: 0 10px 40px rgba(0,0,0,0.2);
    max-height: 90vh;
    overflow-y: auto;
}

#viewRecordModal .card {
    border-radius: 8px;
    border: none;
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

#viewRecordModal .table {
    font-size: 0.9rem;
    border-radius: 8px;
    overflow: hidden;
}

#viewRecordModal .table td {
    padding: 0.75rem;
    vertical-align: middle;
    border-color: #e9ecef;
}

#viewRecordModal .thead-light th {
    background: linear-gradient(135deg, #f8f9fa, #e9ecef);
    border-color: #dee2e6;
    font-weight: 600;
    color: #495057;
}

#viewRecordModal h6 {
    color: #495057;
    font-weight: 600;
    margin-bottom: 1rem;
    padding-bottom: 0.5rem;
    border-bottom: 2px solid #e9ecef;
}

#viewRecordModal .fas {
    color: #007bff;
}

/* Enhanced Responsive Design */
@media (max-width: 1200px) {
    .search-section {
        padding: 1.5rem;
    }
    
}

@media (max-width: 768px) {
    .revision-card {
        margin-bottom: 1rem;
        border-radius: 8px;
    }
    
    .revision-header,
    .revision-body {
        padding: 1rem;
    }
    
    .revision-header .d-flex {
        flex-direction: column;
        gap: 1rem;
    }
    
    .btn-group-sm .btn {
        padding: 0.25rem 0.5rem;
        font-size: 0.7rem;
        margin: 0.25rem 0;
    }
    
    .pagination .page-link {
        padding: 0.5rem 0.75rem;
        font-size: 0.875rem;
        margin: 0.125rem;
    }
    
    .stats-grid {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    
    .search-section {
        padding: 1rem;
        margin-bottom: 1rem;
    }
    
    .search-section .row {
        flex-direction: column;
    }
    
    .search-section .col-lg-8,
    .search-section .col-lg-4 {
        width: 100%;
        margin-bottom: 1rem;
    }
    
    
    
    .empty-state {
        padding: 2rem 1rem;
    }
    
    .empty-state-icon i {
        font-size: 3rem;
    }
    
    .empty-state-title {
        font-size: 1.25rem;
    }
    
    .empty-state-description {
        font-size: 1rem;
    }
    
    .card-header-tabs .nav-link {
        padding: 0.5rem 1rem;
        font-size: 0.875rem;
    }
    
    .form-control {
        font-size: 0.875rem;
    }
    
    .badge {
        font-size: 0.7rem;
        padding: 0.3rem 0.6rem;
    }
}

@media (max-width: 576px) {
    .revision-header .d-flex {
        align-items: flex-start;
    }
    
    .revision-header .btn-group {
        width: 100%;
        flex-direction: column;
    }
    
    .revision-header .btn-group .btn {
        width: 100%;
        margin: 0.25rem 0;
    }
    
    .search-section {
        padding: 0.75rem;
    }
    
    .search-input-group .input-group {
        flex-direction: column;
    }
    
    .search-input-group .input-group-text {
        border-radius: 8px 8px 0 0;
    }
    
    .search-input-group .form-control {
        border-radius: 0 0 8px 8px;
        border-left: 2px solid #e9ecef;
    }
    
    .search-input-group .btn {
        border-radius: 0 0 8px 8px;
        margin-top: -1px;
    }
    
    .pagination {
        flex-wrap: wrap;
    }
    
    .pagination .page-link {
        padding: 0.375rem 0.5rem;
        font-size: 0.8rem;
    }
    
    .empty-state {
        padding: 1.5rem 0.75rem;
    }
    
    .empty-state-actions .btn {
        width: 100%;
        margin: 0.25rem 0;
    }
}

/* Icon Improvements */
.fas, .far {
    margin-right: 0.5rem;
    color: #007bff;
}

/* Make icons visible in buttons */
.btn .fas,
.btn .far,
.btn i {
    color: #ffffff !important;
}

/* Text Improvements */
.text-muted {
    color: #6c757d !important;
}

.text-info {
    color: #007bff !important;
}

/* Loading States */
.loading {
    opacity: 0.6;
    pointer-events: none;
    position: relative;
}

.loading::after {
    content: '';
    position: absolute;
    top: 50%;
    left: 50%;
    width: 24px;
    height: 24px;
    margin: -12px 0 0 -12px;
    border: 3px solid #f3f3f3;
    border-top:  #007bff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
    z-index: 1000;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(255, 255, 255, 0.8);
    backdrop-filter: blur(4px);
    z-index: 9999;
    display: flex;
    align-items: center;
    justify-content: center;
}

.loading-spinner {
    width: 48px;
    height: 48px;
    border: 4px solid #f3f3f3;
    border-top:  #007bff;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

.loading-text {
    margin-top: 1rem;
    color: #495057;
    font-weight: 500;
}

/* Skeleton Loading */
.skeleton {
    background: linear-gradient(90deg, #f0f0f0 25%, #e0e0e0 50%, #f0f0f0 75%);
    background-size: 200% 100%;
    animation: loading 1.5s infinite;
    border-radius: 4px;
}

@keyframes loading {
    0% { background-position: 200% 0; }
    100% { background-position: -200% 0; }
}

.skeleton-card {
    background: #fff;
    border-radius: 12px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    box-shadow: 0 2px 12px rgba(0,0,0,0.08);
}

.skeleton-header {
    height: 20px;
    width: 60%;
    margin-bottom: 1rem;
}

.skeleton-line {
    height: 16px;
    width: 100%;
    margin-bottom: 0.5rem;
}

.skeleton-line.short {
    width: 40%;
}

.skeleton-line.medium {
    width: 70%;
}

/* Success States */
.success-state {
    text-align: center;
    padding: 2rem;
    background: linear-gradient(135deg, #d4edda, #c3e6cb);
    border-radius: 12px;
    border: 1px solid #c3e6cb;
    margin: 1rem 0;
}

.success-state i {
    font-size: 2rem;
    color: #28a745;
    margin-bottom: 1rem;
}

.success-state h5 {
    color: #155724;
    margin-bottom: 0.5rem;
}

.success-state p {
    color: #155724;
    margin: 0;
}

/* Error States */
.error-state {
    text-align: center;
    padding: 2rem;
    background: linear-gradient(135deg, #f8d7da, #f5c6cb);
    border-radius: 12px;
    border: 1px solid #f5c6cb;
    margin: 1rem 0;
}

.error-state i {
    font-size: 2rem;
    color: #dc3545;
    margin-bottom: 1rem;
}

.error-state h5 {
    color: #721c24;
    margin-bottom: 0.5rem;
}

.error-state p {
    color: #721c24;
    margin: 0;
}

/* Spacing Improvements */
.mb-4 {
    margin-bottom: 2rem !important;
}

.mt-4 {
    margin-top: 2rem !important;
}

/* Animation Improvements */
.fade-in {
    animation: fadeIn 0.5s ease-in-out;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.slide-in {
    animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
    from { transform: translateX(-100%); }
    to { transform: translateX(0); }
}

/* Focus States */
.form-control:focus,
.btn:focus {
    outline: none;
    box-shadow: 0 0 0 4px rgba(79, 172, 254, 0.1);
}

/* Accessibility Improvements */
.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}

/* High contrast mode support */
@media (prefers-contrast: high) {
    .revision-card {
        border: 2px solid #000;
    }
    
    .btn {
        border: 2px solid #000;
    }
    
    .form-control {
        border: 2px solid #000;
    }
}

/* Reduced motion support */
@media (prefers-reduced-motion: reduce) {
    * {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
</style>

<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
    <?php include 'includes/sidebar.php'; ?>

    <div class="content-wrapper">
        <!-- Content Header -->
        <section class="content-header">
            <div class="container-fluid">
                <div class="row mb-2">
                    <div class="col-sm-6">
                        <h1><?php echo $page_title; ?></h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="dashboard.php">Home</a></li>
                            <li class="breadcrumb-item active"><?php echo $page_title; ?></li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="container-fluid">
                <!-- Success/Error Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <?php echo $_SESSION['success']; unset($_SESSION['success']); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible">
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
                    </div>
                <?php endif; ?>

                <!-- Navigation Tabs -->
                <div class="card">
                    <div class="card-header">
                        <ul class="nav nav-tabs card-header-tabs">
                            <li class="nav-item">
                                <a class="nav-link <?php echo $action === 'list' ? 'active' : ''; ?>" 
                                   href="?action=list&table=<?php echo $tableName; ?>&record_id=<?php echo $recordId; ?>">
                                    <i class="fas fa-history"></i> Revision History
                                </a>
                            </li>
                        </ul>
                    </div>
                    <div class="card-body">
                        <?php if ($action === 'list'): ?>
                            <!-- Enhanced Search Section -->
                            <div class="search-section">
                                <div class="d-flex align-items-center mb-3">
                                    <i class="fas fa-search text-primary me-2"></i>
                                    <h5 class="card-title mb-0">Search Revision History</h5>
                                </div>
                                
                                <form method="GET" class="search-form">
                                    <input type="hidden" name="action" value="list">
                                    <input type="hidden" name="table" value="<?php echo $tableName; ?>">
                                    
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <div class="search-input-group">
                                                <label for="search_query" class="form-label">
                                                    <i class="fas fa-filter me-1"></i> Search by PIN or Owner Name
                                                </label>
                                            <div class="input-group">
                                                    <span class="input-group-text bg-primary text-white">
                                                        <i class="fas fa-search"></i>
                                                    </span>
                                                    <input type="text" 
                                                           class="form-control" 
                                                           id="search_query" 
                                                           name="search_query" 
                                                       value="<?php echo htmlspecialchars($_GET['search_query'] ?? ''); ?>" 
                                                           placeholder="Enter PIN (e.g., 144-07-0881) or Owner Name (e.g., Smith, John)"
                                                           autocomplete="off">
                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fas fa-search me-1"></i> Search
                                                </button>
                                                </div>
                                                <small class="form-text text-muted">
                                                    <i class="fas fa-info-circle me-1"></i> 
                                                    Search by property identification number or owner's full name
                                                </small>
                                            </div>
                                        </div>
                                        
                                    </div>
                                    
                                </div>
                                    </div>
                                </form>
                            </div>


                            <!-- Revision History List -->
                            <?php if ($tableName && $recordId): ?>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5>Revisions for <?php echo ucfirst($tableName); ?> #<?php echo $recordId; ?></h5>
                                </div>
                            <?php else: ?>
                                <div class="d-flex justify-content-between align-items-center mb-3">
                                    <h5>Search Results</h5>
                                </div>
                            <?php endif; ?>

                            <?php if (empty($revisions)): ?>
                                <div class="empty-state">
                                    <div class="empty-state-icon">
                                        <i class="fas fa-history"></i>
                                    </div>
                                    <h4 class="empty-state-title">
                                    <?php if ($tableName && $recordId): ?>
                                            No Revision History Found
                                    <?php else: ?>
                                            No Revision History Available
                                    <?php endif; ?>
                                    </h4>
                                    <p class="empty-state-description">
                                        <?php if ($tableName && $recordId): ?>
                                            This record doesn't have any revision history yet. Changes will be tracked automatically once modifications are made.
                                        <?php else: ?>
                                            No revision history found. Start by making changes to records or submitting revision requests to see activity here.
                                            <?php endif; ?>
                                    </p>
                                    
                                    <!-- Empty State Message -->
                                    <div class="empty-state-actions mt-4">
                                        <div class="mt-2">
                                            <small class="text-muted">
                                                <i class="fas fa-info-circle me-1"></i>
                                                No revision history available. Changes to records will appear here.
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <!-- Debug Information (Collapsible) -->
                                    <div class="mt-4">
                                        <button class="btn btn-link text-decoration-none" type="button" data-bs-toggle="collapse" data-bs-target="#debugInfo">
                                            <i class="fas fa-bug me-1"></i> Debug Information
                                        </button>
                                        
                                        <div class="collapse mt-2" id="debugInfo">
                                            <div class="card border-0 bg-light">
                                                <div class="card-body">
                                                    <small class="text-muted">
                                                        <strong>System Information:</strong><br>
                                                        • Total revisions in database: <span class="badge badge-info"><?php echo $total_revisions; ?></span><br>
                                                        • Current table: <span class="badge badge-secondary"><?php echo $tableName; ?></span><br>
                                                        • Action type: <span class="badge badge-secondary"><?php echo $action; ?></span><br>
                                                        • Has search parameters: <span class="badge badge-<?php echo isset($hasSearchParams) && $hasSearchParams ? 'success' : 'secondary'; ?>">
                                                            <?php echo isset($hasSearchParams) ? ($hasSearchParams ? 'Yes' : 'No') : 'N/A'; ?>
                                                        </span><br>
                                                        <?php if (isset($error_message)): ?>
                                                            • Error: <span class="text-danger"><?php echo htmlspecialchars($error_message); ?></span><br>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                    <?php foreach ($revisions as $revision): ?>
                                        <div class="card revision-card <?php echo strtolower($revision['action_type']); ?>">
                                            <div class="revision-header">
                                                <div class="d-flex justify-content-between align-items-start">
                                                    <div>
                                                       <h6 class="mb-1">
                                                            <?php if (!$tableName || !$recordId): ?>
                                                                <?php 
                                                                $displayName = ucfirst($revision['table_name']) . ' #' . $revision['record_id'];
                                                                if ($revision['table_name'] === 'property') {
                                                                    $oldData = json_decode($revision['old_data'], true);
                                                                    $newData = json_decode($revision['new_data'], true);
                                                                    $data = $newData ?: $oldData;
                                                                    $ownerName = '';
                                                                    $pin = '';
                                                                    
                                                                    if (!empty($data['Fname']) && !empty($data['Lname'])) {
                                                                        $ownerName = trim($data['Lname'] . ', ' . $data['Fname'] . ' ' . ($data['Mname'] ?? ''));
                                                                    } elseif (!empty($data['full_name'])) {
                                                                        $ownerName = $data['full_name'];
                                                                    }
                                                                    
                                                                    if (!empty($data['PIN'])) {
                                                                        $pin = $data['PIN'];
                                                                    }
                                                                    
                                                                    if (!empty($data['Property_Identification_No'])) {
                                                                        $displayName = 'Property: ' . $data['Property_Identification_No'];
                                                                    } elseif (!empty($data['TDN'])) {
                                                                        $displayName = 'Property (TDN: ' . $data['TDN'] . ')';
                                                                    } elseif (!empty($data['Title_No'])) {
                                                                        $displayName = 'Property (Title: ' . $data['Title_No'] . ')';
                                                                    }
                                                                    
                                                                    // Add owner and PIN info
                                                                    if ($ownerName || $pin) {
                                                                        $displayName .= ' - ';
                                                                        if ($ownerName) {
                                                                            $displayName .= $ownerName;
                                                                        }
                                                                        if ($pin) {
                                                                            $displayName .= ' (PIN: ' . $pin . ')';
                                                                        }
                                                                    }
                                                                }
                                                                echo $displayName;
                                                                ?>
                                                            <?php else: ?>
                                                                Revision #<?php echo isset($revision['revision_number']) ? $revision['revision_number'] : $revision['id']; ?>
                                                            <?php endif; ?>
                                                           
                                                        </h6>
                                                        <small class="text-muted">
                                                            By <?php echo htmlspecialchars($revision['changed_by_name']); ?> 
                                                            on <?php echo date('M d, Y H:i:s', strtotime($revision['changed_at'])); ?>
                                                        </small>
                                                        <?php if ($revision['table_name'] === 'property'): ?>
                                                            <?php
                                                            $oldData = json_decode($revision['old_data'], true);
                                                            $newData = json_decode($revision['new_data'], true);
                                                            $data = $newData ?: $oldData;
                                                            $ownerName = '';
                                                            $pin = '';
                                                            
                                                            if (!empty($data['Fname']) && !empty($data['Lname'])) {
                                                                $ownerName = trim($data['Lname'] . ', ' . $data['Fname'] . ' ' . ($data['Mname'] ?? ''));
                                                            } elseif (!empty($data['full_name'])) {
                                                                $ownerName = $data['full_name'];
                                                            }
                                                            
                                                            if (!empty($data['PIN'])) {
                                                                $pin = $data['PIN'];
                                                            }
                                                            ?>
                                                            <?php if ($ownerName || $pin): ?>
                                                                <br><small class="text-info">
                                                                    <i class="fas fa-user"></i> Owner: <?php echo htmlspecialchars($ownerName ?: ''); ?>
                                                                    <?php if ($pin): ?>
                                                                        | <i class="fas fa-id-card"></i> PIN: <?php echo htmlspecialchars($pin); ?>
                                                                    <?php endif; ?>
                                                                </small>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="btn-group btn-group-sm">
                                                        <button type="button" class="btn btn-outline-info btn-sm" 
                                                                onclick="viewRecordDetails(<?php echo $revision['id']; ?>, '<?php echo $revision['table_name']; ?>', <?php echo $revision['record_id']; ?>)">
                                                            <i class="fas fa-eye"></i> View Record
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="revision-body">

                                                <!-- Comments -->
                                                <?php if (!empty($revision['comments'])): ?>
                                                    <div class="mt-3">
                                                        <h6>Comments:</h6>
                                                        <?php 
                                                        $comments = explode('|||', $revision['comments']);
                                                        foreach ($comments as $comment): 
                                                            if (trim($comment)):
                                                        ?>
                                                            <div class="alert alert-light">
                                                                <?php echo htmlspecialchars($comment); ?>
                                                            </div>
                                                        <?php 
                                                            endif;
                                                        endforeach; 
                                                        ?>
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Property Images (for pending revisions) -->
                                                <?php if (isset($revision['source_table']) && $revision['source_table'] === 'pending_revisions'): ?>
                                                    <?php if (!empty($revision['property_photo']) || !empty($revision['id_image'])): ?>
                                                        <div class="mt-3">
                                                            <h6><i class="fas fa-images"></i> Submitted Images:</h6>
                                                            <div class="row">
                                                                <?php if (!empty($revision['property_photo'])): ?>
                                                                    <div class="col-md-6">
                                                                        <div class="card">
                                                                            <div class="card-header">
                                                                                <h6 class="mb-0"><i class="fas fa-camera text-info"></i> Property Photo</h6>
                                                                            </div>
                                                                            <div class="card-body text-center">
                                                                                <img src="<?php echo htmlspecialchars($revision['property_photo']); ?>" 
                                                                                     alt="Property Photo" class="img-fluid rounded" 
                                                                                     style="max-height: 200px; cursor: pointer;" 
                                                                                     onclick="openImageModal('<?php echo htmlspecialchars($revision['property_photo']); ?>')"
                                                                                     title="Click to view larger image">
                                                                                <div class="mt-2">
                                                                                    <small class="text-muted">
                                                                                        <i class="fas fa-download"></i> 
                                                                                        <a href="<?php echo htmlspecialchars($revision['property_photo']); ?>" download>Download</a>
                                                                                    </small>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?php endif; ?>
                                                                
                                                                <?php if (!empty($revision['id_image'])): ?>
                                                                    <div class="col-md-6">
                                                                        <div class="card">
                                                                            <div class="card-header">
                                                                                <h6 class="mb-0"><i class="fas fa-id-card text-warning"></i> ID Validation Image</h6>
                                                                            </div>
                                                                            <div class="card-body text-center">
                                                                                <img src="<?php echo htmlspecialchars($revision['id_image']); ?>" 
                                                                                     alt="ID Validation Image" class="img-fluid rounded" 
                                                                                     style="max-height: 200px; cursor: pointer; border: 2px solid #ffc107;" 
                                                                                     onclick="openImageModal('<?php echo htmlspecialchars($revision['id_image']); ?>')"
                                                                                     title="Click to view larger image">
                                                                                <div class="mt-2">
                                                                                    <small class="text-muted">
                                                                                        <i class="fas fa-download"></i> 
                                                                                        <a href="<?php echo htmlspecialchars($revision['id_image']); ?>" download>Download</a>
                                                                                    </small>
                                                                                </div>
                                                                            </div>
                                                                        </div>
                                                                    </div>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>


                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                    
                                    <!-- Pagination Controls -->
                                    <?php if (isset($totalPages)): ?>
                                        <div class="d-flex justify-content-center mt-4">
                                            <nav aria-label="Revision pagination">
                                                <ul class="pagination">
                                                    <!-- Previous Page -->
                                                    <?php if ($page > 1): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
                                                                <i class="fas fa-chevron-left"></i> Previous
                                                            </a>
                                                        </li>
                                                    <?php else: ?>
                                                        <li class="page-item disabled">
                                                            <span class="page-link"><i class="fas fa-chevron-left"></i> Previous</span>
                                                        </li>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Page Numbers -->
                                                    <?php
                                                    $startPage = max(1, $page - 2);
                                                    $endPage = min($totalPages, $page + 2);
                                                    
                                                    if ($startPage > 1): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => 1])); ?>">1</a>
                                                        </li>
                                                        <?php if ($startPage > 2): ?>
                                                            <li class="page-item disabled"><span class="page-link">...</span></li>
                                                        <?php endif; ?>
                                                    <?php endif; ?>
                                                    
                                                    <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                                                        <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"><?php echo $i; ?></a>
                                                        </li>
                                                    <?php endfor; ?>
                                                    
                                                    <?php if ($endPage < $totalPages): ?>
                                                        <?php if ($endPage < $totalPages - 1): ?>
                                                            <li class="page-item disabled"><span class="page-link">...</span></li>
                                                        <?php endif; ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $totalPages])); ?>"><?php echo $totalPages; ?></a>
                                                        </li>
                                                    <?php endif; ?>
                                                    
                                                    <!-- Next Page -->
                                                    <?php if ($page < $totalPages): ?>
                                                        <li class="page-item">
                                                            <a class="page-link" href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
                                                                Next <i class="fas fa-chevron-right"></i>
                                                            </a>
                                                        </li>
                                                    <?php else: ?>
                                                        <li class="page-item disabled">
                                                            <span class="page-link">Next <i class="fas fa-chevron-right"></i></span>
                                                        </li>
                                                    <?php endif; ?>
                                                </ul>
                                            </nav>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <!-- Pagination Info -->
                                    <?php if (isset($totalPages)): ?>
                                        <div class="text-center mt-2">
                                            <small class="text-muted">
                                                Showing <?php echo $offset + 1; ?> to <?php echo min($offset + $perPage, $totalRecords); ?> of <?php echo $totalRecords; ?> revisions
                                                (Page <?php echo $page; ?> of <?php echo $totalPages; ?>)
                                            </small>
                                        </div>
                                    <?php else: ?>
                                        <div class="text-center mt-2">
                                            <small class="text-muted">
                                                Showing <?php echo count($revisions); ?> revision(s)
                                            </small>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                        <?php endif; ?>

                        <?php if ($action === 'compare'): ?>
                            <!-- Compare Revisions -->
                            <?php if ($comparison): ?>
                                <div class="comparison-view">
                                    <div class="d-flex justify-content-between align-items-center mb-4">
                                        <h5><i class="fas fa-balance-scale"></i> Detailed Comparison</h5>
                                        <div>
                                            <a href="?action=list&table=<?php echo $comparison['from_revision']['table_name']; ?>&record_id=<?php echo $comparison['from_revision']['record_id']; ?>" 
                                               class="btn btn-outline-primary btn-sm">
                                                <i class="fas fa-arrow-left"></i> Back to History
                                            </a>
                                        </div>
                                    </div>
                                    
                                    <!-- Revision Headers -->
                                    <div class="row mb-4">
                                        <div class="col-md-6">
                                            <div class="card border-warning">
                                                <div class="card-header bg-warning text-dark">
                                                    <h6 class="mb-0">
                                                        <i class="fas fa-history"></i> Past Version
                                                        <span class="badge badge-dark ml-2">Revision #<?php echo $comparison['from_revision']['id']; ?></span>
                                                    </h6>
                                                </div>
                                                <div class="card-body">
                                                    <p class="mb-1"><strong>Date:</strong> <?php echo date('M d, Y H:i:s', strtotime($comparison['from_revision']['changed_at'])); ?></p>
                                                    <p class="mb-1"><strong>Changed By:</strong> <?php echo htmlspecialchars($comparison['from_revision']['changed_by_name']); ?></p>
                                                    <p class="mb-1"><strong>Action:</strong> <span class="badge badge-<?php echo strtolower($comparison['from_revision']['action_type']) === 'create' ? 'success' : (strtolower($comparison['from_revision']['action_type']) === 'update' ? 'warning' : 'danger'); ?>"><?php echo $comparison['from_revision']['action_type']; ?></span></p>
                                                    <?php if (!empty($comparison['from_revision']['reason'])): ?>
                                                        <p class="mb-0"><strong>Reason:</strong> <?php echo htmlspecialchars($comparison['from_revision']['reason']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <div class="card border-success">
                                                <div class="card-header bg-success text-white">
                                                    <h6 class="mb-0">
                                                        <i class="fas fa-check-circle"></i> Current Version
                                                        <span class="badge badge-light ml-2">Revision #<?php echo $comparison['to_revision']['id']; ?></span>
                                                    </h6>
                                                </div>
                                                <div class="card-body">
                                                    <p class="mb-1"><strong>Date:</strong> <?php echo date('M d, Y H:i:s', strtotime($comparison['to_revision']['changed_at'])); ?></p>
                                                    <p class="mb-1"><strong>Changed By:</strong> <?php echo htmlspecialchars($comparison['to_revision']['changed_by_name']); ?></p>
                                                    <p class="mb-1"><strong>Action:</strong> <span class="badge badge-<?php echo strtolower($comparison['to_revision']['action_type']) === 'create' ? 'success' : (strtolower($comparison['to_revision']['action_type']) === 'update' ? 'warning' : 'danger'); ?>"><?php echo $comparison['to_revision']['action_type']; ?></span></p>
                                                    <?php if (!empty($comparison['to_revision']['reason'])): ?>
                                                        <p class="mb-0"><strong>Reason:</strong> <?php echo htmlspecialchars($comparison['to_revision']['reason']); ?></p>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Detailed Data Comparison -->
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0"><i class="fas fa-list"></i> Field-by-Field Comparison</h6>
                                        </div>
                                        <div class="card-body">
                                            <?php if (!empty($comparison['changes'])): ?>
                                                <div class="table-responsive">
                                                    <table class="table table-bordered">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                <th>Field</th>
                                                                <th class="text-warning">Past Value</th>
                                                                <th class="text-success">Current Value</th>
                                                                <th>Change Type</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <?php foreach ($comparison['changes'] as $change): ?>
                                                                <tr>
                                                                    <td><strong><?php echo htmlspecialchars($change['field']); ?></strong></td>
                                                                    <td class="text-muted">
                                                                        <?php 
                                                                        $oldValue = $change['old_value'] ?? null;
                                                                        $formattedOldValue = formatFieldValue($change['field'], $oldValue);
                                                                        if ($formattedOldValue !== null && $formattedOldValue !== ''): 
                                                                        ?>
                                                                            <?php echo htmlspecialchars($formattedOldValue); ?>
                                                                        <?php else: ?>
                                                                            <span class="text-muted">(No previous value)</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td class="text-success">
                                                                        <?php 
                                                                        $newValue = $change['new_value'] ?? null;
                                                                        $formattedNewValue = formatFieldValue($change['field'], $newValue);
                                                                        if ($formattedNewValue !== null && $formattedNewValue !== ''): 
                                                                        ?>
                                                                            <?php echo htmlspecialchars($formattedNewValue); ?>
                                                                        <?php else: ?>
                                                                            <span class="text-muted">(No new value)</span>
                                                                        <?php endif; ?>
                                                                    </td>
                                                                    <td>
                                                                        <span class="badge badge-<?php echo strtolower($change['change_type']) === 'added' ? 'success' : (strtolower($change['change_type']) === 'modified' ? 'warning' : 'danger'); ?>">
                                                                            <?php echo ucfirst($change['change_type']); ?>
                                                                        </span>
                                                                    </td>
                                                                </tr>
                                                            <?php endforeach; ?>
                                                        </tbody>
                                                    </table>
                                                </div>
                                            <?php else: ?>
                                                <div class="alert alert-info">
                                                    <i class="fas fa-info-circle"></i> No differences found between these revisions.
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <!-- Summary -->
                                    <div class="card mt-4">
                                        <div class="card-header">
                                            <h6 class="mb-0"><i class="fas fa-chart-line"></i> Change Summary</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="row">
                                                <div class="col-md-6">
                                                    <h6>Past Version Summary:</h6>
                                                    <p><?php echo htmlspecialchars($comparison['from_revision']['change_summary']); ?></p>
                                                </div>
                                                <div class="col-md-6">
                                                    <h6>Current Version Summary:</h6>
                                                    <p><?php echo htmlspecialchars($comparison['to_revision']['change_summary']); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle"></i> Select two revisions to compare. Use the "View Record" button on individual revisions to start a comparison.
                                </div>
                            <?php endif; ?>

                        <?php elseif ($action === 'stats'): ?>
                            <!-- Statistics -->
                            <h5>Revision Statistics</h5>
                            <div class="stats-grid">
                                <?php foreach ($stats as $stat): ?>
                                    <div class="stat-card">
                                        <div class="stat-number"><?php echo number_format($stat['count']); ?></div>
                                        <div class="stat-label">
                                            <?php echo ucfirst($stat['table_name']); ?> - 
                                            <?php echo ucfirst(strtolower($stat['action_type'])); ?>
                                        </div>
                                        <small class="text-muted">
                                            Last: <?php echo date('M d, Y', strtotime($stat['last_change'])); ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>

<!-- View Record Modal -->
<div class="modal fade" id="viewRecordModal" tabindex="-1" role="dialog" aria-labelledby="viewRecordModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="viewRecordModalLabel">
                    <i class="fas fa-eye"></i> Record Details - Past vs Present
                </h5>
                <button type="button" class="close" onclick="closeViewModal()" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body" id="viewRecordContent">
                <!-- Content will be loaded via AJAX -->
                <div class="text-center">
                    <div class="spinner-border" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <p>Loading record details...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeViewModal()">Close</button>
            </div>
        </div>
    </div>
</div>



<script>
// Modal functions are now defined in the footer script section

// Delete functionality is now handled by direct links - no JavaScript needed

function viewRecordDetails(revisionId, tableName, recordId) {
    console.log('Opening modal for revision:', revisionId, 'table:', tableName, 'record:', recordId);
    console.log('Parameter types:', typeof revisionId, typeof tableName, typeof recordId);
    console.log('Parameter values:', revisionId, tableName, recordId);
    
    // Show loading state
    document.getElementById('viewRecordContent').innerHTML = `
        <div class="text-center">
            <div class="spinner-border" role="status">
                <span class="sr-only">Loading...</span>
            </div>
            <p>Loading record details...</p>
        </div>
    `;
    
    // Show the modal using vanilla JavaScript
    const modal = document.getElementById('viewRecordModal');
    modal.style.display = 'block';
    modal.classList.add('show');
    modal.setAttribute('aria-hidden', 'false');
    document.body.classList.add('modal-open');
    
    // Add backdrop
    const backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade show';
    backdrop.id = 'modalBackdrop';
    document.body.appendChild(backdrop);
    
    // Load content via AJAX
    const requestBody = 'revision_id=' + revisionId + '&table_name=' + tableName + '&record_id=' + recordId;
    console.log('Sending request body:', requestBody);
    
    fetch('get_record_details.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: requestBody
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.text();
    })
    .then(data => {
        console.log('Response data:', data);
        document.getElementById('viewRecordContent').innerHTML = data;
    })
    .catch(error => {
        console.error('Error:', error);
        document.getElementById('viewRecordContent').innerHTML = 
            '<div class="alert alert-danger">Error loading record details: ' + error + '</div>';
    });
}

function closeViewModal() {
    const modal = document.getElementById('viewRecordModal');
    modal.style.display = 'none';
    modal.classList.remove('show');
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
    
    // Remove backdrop
    const backdrop = document.getElementById('modalBackdrop');
    if (backdrop) {
        backdrop.remove();
    }
}

function exportRecordDetails() {
    // Get the current revision ID from the modal
    const revisionId = document.querySelector('#viewRecordContent').dataset.revisionId;
    if (revisionId) {
        window.open('export_record_details.php?revision_id=' + revisionId, '_blank');
    }
}

// Add event listeners when page loads
document.addEventListener('DOMContentLoaded', function() {
    // Close modal when clicking the X button
    const closeBtn = document.querySelector('#viewRecordModal .close');
    if (closeBtn) {
        closeBtn.addEventListener('click', closeViewModal);
    }
    
    // Close modal when clicking the backdrop
    document.addEventListener('click', function(e) {
        if (e.target.id === 'viewRecordModal' || e.target.id === 'modalBackdrop') {
            closeViewModal();
        }
    });
    
    // Close modal when pressing Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeViewModal();
        }
    });
});

// Search function
function searchRevisions() {
    const searchQuery = document.getElementById('search_query').value.trim();
    if (searchQuery) {
        window.location.href = '?action=list&table=property&search_query=' + encodeURIComponent(searchQuery);
    } else {
        alert('Please enter a PIN or owner name to search.');
    }
}

// Enhanced User Experience JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Search functionality with loading states
    const searchInput = document.getElementById('search_query');
    if (searchInput) {
        searchInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            searchRevisions();
        }
        });
        
        // Add loading state to search
        searchInput.addEventListener('input', function() {
            if (this.value.length > 2) {
                this.classList.add('searching');
            } else {
                this.classList.remove('searching');
            }
        });
    }
    
    // Add fade-in animation to revision cards
    const revisionCards = document.querySelectorAll('.revision-card');
    revisionCards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            card.style.transition = 'all 0.5s ease';
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, index * 100);
    });
    
    // Enhanced form interactions
    const formControls = document.querySelectorAll('.form-control');
    formControls.forEach(control => {
        control.addEventListener('focus', function() {
            this.parentElement.classList.add('focused');
        });
        
        control.addEventListener('blur', function() {
            this.parentElement.classList.remove('focused');
        });
    });
    
    // Add smooth scrolling to pagination
    const paginationLinks = document.querySelectorAll('.pagination a');
    paginationLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const href = this.getAttribute('href');
            
            // Add loading state
            document.body.classList.add('loading');
            
            setTimeout(() => {
                window.location.href = href;
            }, 300);
        });
    });
    
    // Enhanced button interactions
    const buttons = document.querySelectorAll('.btn');
    buttons.forEach(button => {
        button.addEventListener('click', function() {
            this.classList.add('clicked');
            setTimeout(() => {
                this.classList.remove('clicked');
            }, 200);
        });
    });
    
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'all 0.5s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-20px)';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });
    
    // Add tooltips to buttons
    const tooltipButtons = document.querySelectorAll('[data-toggle="tooltip"]');
    tooltipButtons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
            this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = 'none';
        });
    });
    
    // Enhanced search with debouncing
    let searchTimeout;
    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                if (this.value.length > 2) {
                    // Could add live search functionality here
                    console.log('Searching for:', this.value);
                }
            }, 500);
        });
    }
    
    // Add keyboard navigation for accessibility
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Tab') {
            document.body.classList.add('keyboard-navigation');
        }
    });
    
    document.addEventListener('mousedown', function() {
        document.body.classList.remove('keyboard-navigation');
    });
});

// Enhanced search function with loading states
function searchRevisions() {
    const searchQuery = document.getElementById('search_query').value.trim();
    if (searchQuery) {
        // Add loading state
        const searchButton = document.querySelector('.search-section .btn-primary');
        if (searchButton) {
            searchButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Searching...';
            searchButton.disabled = true;
        }
        
        // Add loading class to search section
        const searchSection = document.querySelector('.search-section');
        if (searchSection) {
            searchSection.classList.add('loading');
        }
        
        setTimeout(() => {
            window.location.href = '?action=list&table=property&search_query=' + encodeURIComponent(searchQuery);
        }, 500);
    } else {
        // Show error state
        const searchInput = document.getElementById('search_query');
        if (searchInput) {
            searchInput.classList.add('is-invalid');
            searchInput.focus();
        }
        
        // Show error message
        showNotification('Please enter a PIN or owner name to search.', 'warning');
    }
}

// Notification system
function showNotification(message, type = 'info') {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type} alert-dismissible fade show`;
    notification.style.position = 'fixed';
    notification.style.top = '20px';
    notification.style.right = '20px';
    notification.style.zIndex = '9999';
    notification.style.minWidth = '300px';
    
    notification.innerHTML = `
        ${message}
        <button type="button" class="close" onclick="this.parentElement.remove()">
            <span>&times;</span>
        </button>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        notification.remove();
    }, 5000);
}

// Enhanced modal functionality
function showIDValidation() {
    showNotification('ID validation feature coming soon!', 'info');
}

// Add loading states to forms
function addLoadingState(form) {
    const submitButton = form.querySelector('button[type="submit"]');
    if (submitButton) {
        const originalText = submitButton.innerHTML;
        submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Processing...';
        submitButton.disabled = true;
        
        return function removeLoadingState() {
            submitButton.innerHTML = originalText;
            submitButton.disabled = false;
        };
    }
}

// Add loading states to all forms
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            addLoadingState(this);
        });
    });
});

// Function to open image modal for revision images
function openImageModal(imageSrc) {
    // Create modal if it doesn't exist
    let modal = document.getElementById('imageModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'imageModal';
        modal.className = 'modal fade';
        modal.innerHTML = `
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">
                            <i class="fas fa-image"></i> Image Preview
                        </h5>
                        <button type="button" class="close" onclick="closeImageModal()" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body text-center">
                        <img id="modalImage" src="" alt="Image Preview" class="img-fluid rounded">
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" onclick="closeImageModal()">
                            <i class="fas fa-times"></i> Close
                        </button>
                        <a id="downloadImage" href="" download class="btn btn-primary">
                            <i class="fas fa-download"></i> Download
                        </a>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }
    
    // Set image source and show modal
    document.getElementById('modalImage').src = imageSrc;
    document.getElementById('downloadImage').href = imageSrc;
    modal.style.display = 'block';
    modal.classList.add('show');
    document.body.classList.add('modal-open');
    
    // Add backdrop
    let backdrop = document.createElement('div');
    backdrop.className = 'modal-backdrop fade show';
    backdrop.id = 'imageModalBackdrop';
    document.body.appendChild(backdrop);
}

function closeImageModal() {
    let modal = document.getElementById('imageModal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('show');
        document.body.classList.remove('modal-open');
    }
    
    // Remove backdrop
    let backdrop = document.getElementById('imageModalBackdrop');
    if (backdrop) {
        backdrop.remove();
    }
}
</script>

<?php include 'includes/footer.php'; ?>

<!-- Bootstrap JS for Modal functionality -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Ensure Bootstrap is loaded before modal functions
function initModalFunctions() {
    if (typeof $ !== 'undefined' && $.fn && $.fn.jquery) {
        $(document).ready(function() {
            console.log('Bootstrap modal function available:', typeof $.fn.modal !== 'undefined');
            
    // Delete functionality is now handled by direct links
        });
    } else {
        // Retry after a short delay
        setTimeout(initModalFunctions, 100);
    }
}

// Start the initialization
initModalFunctions();

</script>
