<?php
// Turn off all error reporting to prevent HTML output
error_reporting(0);
ini_set('display_errors', 0);

// Set JSON header first
header('Content-Type: application/json');

// Start output buffering to catch any unexpected output
ob_start();

try {
    require 'db_connect.php';
    
    // Debug logging
    error_log("Tax Declaration Details Request: " . print_r($_POST, true));

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $assessment_id = $_POST['assessment_id'] ?? '';
    $owner_id = $_POST['owner_id'] ?? '';
    $tdn = $_POST['tdn'] ?? '';

    error_log("Received parameters - Assessment ID: $assessment_id, Owner ID: $owner_id, TDN: $tdn");

    if (empty($owner_id) && empty($tdn)) {
        throw new Exception('Missing required parameters - Owner ID: ' . $owner_id . ', TDN: ' . $tdn);
    }
    
    // Get owner information - try multiple approaches
    $owner = null;
    
    // First try: exact match with owner_id and TDN
    if (!empty($owner_id) && !empty($tdn)) {
        $owner_sql = "SELECT * FROM owner WHERE owner_id = ? AND TDN = ?";
        error_log("Owner query: $owner_sql with params: $owner_id, $tdn");
        $owner_stmt = $pdo->prepare($owner_sql);
        $owner_stmt->execute([$owner_id, $tdn]);
        $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
        error_log("Owner query result: " . print_r($owner, true));
    }
    
    // Second try: find by TDN only
    if (!$owner && !empty($tdn)) {
        $owner_sql2 = "SELECT * FROM owner WHERE TDN = ?";
        error_log("Trying owner query by TDN only: $owner_sql2 with param: $tdn");
        $owner_stmt2 = $pdo->prepare($owner_sql2);
        $owner_stmt2->execute([$tdn]);
        $owner = $owner_stmt2->fetch(PDO::FETCH_ASSOC);
        error_log("Owner query by TDN result: " . print_r($owner, true));
    }
    
    // Third try: find by owner_id only
    if (!$owner && !empty($owner_id)) {
        $owner_sql3 = "SELECT * FROM owner WHERE owner_id = ?";
        error_log("Trying owner query by owner_id only: $owner_sql3 with param: $owner_id");
        $owner_stmt3 = $pdo->prepare($owner_sql3);
        $owner_stmt3->execute([$owner_id]);
        $owner = $owner_stmt3->fetch(PDO::FETCH_ASSOC);
        error_log("Owner query by owner_id result: " . print_r($owner, true));
    }
    
    if (!$owner) {
        throw new Exception('Owner not found with provided parameters');
    }
    
    // Get properties and their assessments - try multiple approaches
    $properties_data = [];
    
    // Build safe pending_registrations field selections based on existing columns
    $pendingCols = [];
    try {
        $cstmt = $pdo->query("SHOW COLUMNS FROM pending_registrations");
        $pendingCols = $cstmt->fetchAll(PDO::FETCH_COLUMN);
    } catch (Exception $e) {
        $pendingCols = [];
    }
    $buildCoalesce = function(array $candidates, string $alias) use ($pendingCols) {
        $present = array_values(array_intersect($candidates, $pendingCols));
        if (count($present) === 0) {
            return "NULL AS $alias";
        }
        $exprs = array_map(function($c){ return "pr.`$c`"; }, $present);
        return "COALESCE(" . implode(", ", $exprs) . ") AS $alias";
    };
    $prTitleExpr = $buildCoalesce(['title_no','tct_cloa_no','tct_no','title'], 'pr_title_no');
    $prLotExpr = $buildCoalesce(['lot_no','lot','lotno'], 'pr_lot_no');
    $prBlockExpr = $buildCoalesce(['block_no','blk_no','block','blk','unit_no','unitno'], 'pr_block_no');
    $prStoreysExpr = $buildCoalesce(['number_of_storeys','no_of_storeys','storeys','num_storeys','no_storeys'], 'pr_no_of_storeys');
    $prBriefDescExpr = $buildCoalesce(['brief_description','description','property_description'], 'pr_brief_description');
    $extraSelect = ", pr.email as pending_email, $prTitleExpr, $prLotExpr, $prBlockExpr, $prStoreysExpr, $prBriefDescExpr";
    
    // First try: exact match with Assessment ID (single assessment)
    if (!empty($assessment_id)) {
        $properties_sql = "
            SELECT 
                p.*,
                p.Title_No as property_title_no,
                a.id as assessment_id,
                a.kind,
                a.class,
                a.actual_use,
                a.sub_class,
                a.area,
                a.unit_value,
                a.base_market,
                a.adjusted_market_value,
                a.assessment_level,
                a.Assessment_Value,
                a.tax_rate,
                a.tax_amount,
                a.Effectivity_Date
            FROM property p
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN pending_registrations pr 
                ON p.TDN COLLATE utf8mb4_general_ci = pr.tdn COLLATE utf8mb4_general_ci 
                AND (pr.status COLLATE utf8mb4_general_ci = 'approved' OR pr.status IS NULL)
            WHERE a.id = ?
        ";
        // Append dynamic safe fields
        $properties_sql = str_replace('a.Effectivity_Date', 'a.Effectivity_Date' . $extraSelect, $properties_sql);
        
        error_log("Properties query by assessment_id: $properties_sql with param: $assessment_id");
        $properties_stmt = $pdo->prepare($properties_sql);
        $properties_stmt->execute([$assessment_id]);
        $properties_data = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Properties query result count: " . count($properties_data));
    }
    
    // Second try: exact match with TDN and Owner_ID (fallback)
    if (empty($properties_data) && !empty($tdn) && !empty($owner_id)) {
        $properties_sql = "
            SELECT 
                p.*,
                p.Title_No as property_title_no,
                a.id as assessment_id,
                a.kind,
                a.class,
                a.actual_use,
                a.sub_class,
                a.area,
                a.unit_value,
                a.base_market,
                a.adjusted_market_value,
                a.assessment_level,
                a.Assessment_Value,
                a.tax_rate,
                a.tax_amount,
                a.Effectivity_Date
            FROM property p
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN pending_registrations pr 
                ON p.TDN COLLATE utf8mb4_general_ci = pr.tdn COLLATE utf8mb4_general_ci 
                AND (pr.status COLLATE utf8mb4_general_ci = 'approved' OR pr.status IS NULL)
            WHERE p.TDN = ? AND p.Owner_ID = ?
            ORDER BY p.Property_ID
        ";
        // Append dynamic safe fields
        $properties_sql = str_replace('a.Effectivity_Date', 'a.Effectivity_Date' . $extraSelect, $properties_sql);
        
        error_log("Properties query: $properties_sql with params: $tdn, $owner_id");
        $properties_stmt = $pdo->prepare($properties_sql);
        $properties_stmt->execute([$tdn, $owner_id]);
        $properties_data = $properties_stmt->fetchAll(PDO::FETCH_ASSOC);
        error_log("Properties query result count: " . count($properties_data));
    }
    
    // Second try: find by TDN only
    if (empty($properties_data) && !empty($tdn)) {
        $properties_sql2 = "
            SELECT 
                p.*,
                p.Title_No as property_title_no,
                a.id as assessment_id,
                a.kind,
                a.class,
                a.actual_use,
                a.sub_class,
                a.area,
                a.unit_value,
                a.base_market,
                a.adjusted_market_value,
                a.assessment_level,
                a.Assessment_Value,
                a.tax_rate,
                a.tax_amount,
                a.Effectivity_Date
            FROM property p
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN pending_registrations pr 
                ON p.TDN COLLATE utf8mb4_general_ci = pr.tdn COLLATE utf8mb4_general_ci 
                AND (pr.status COLLATE utf8mb4_general_ci = 'approved' OR pr.status IS NULL)
            WHERE p.TDN = ?
            ORDER BY p.Property_ID
        ";
        $properties_sql2 = str_replace('a.Effectivity_Date', 'a.Effectivity_Date' . $extraSelect, $properties_sql2);
        
        error_log("Trying properties query by TDN only: $properties_sql2 with param: $tdn");
        $properties_stmt2 = $pdo->prepare($properties_sql2);
        $properties_stmt2->execute([$tdn]);
        $properties_data = $properties_stmt2->fetchAll(PDO::FETCH_ASSOC);
        error_log("Properties query by TDN result count: " . count($properties_data));
    }
    
    // Third try: find by Owner_ID only
    if (empty($properties_data) && !empty($owner_id)) {
        $properties_sql3 = "
            SELECT 
                p.*,
                p.Title_No as property_title_no,
                a.id as assessment_id,
                a.kind,
                a.class,
                a.actual_use,
                a.sub_class,
                a.area,
                a.unit_value,
                a.base_market,
                a.adjusted_market_value,
                a.assessment_level,
                a.Assessment_Value,
                a.tax_rate,
                a.tax_amount,
                a.Effectivity_Date
            FROM property p
            INNER JOIN assessment a ON p.Property_ID = a.Property_ID
            LEFT JOIN pending_registrations pr 
                ON p.TDN COLLATE utf8mb4_general_ci = pr.tdn COLLATE utf8mb4_general_ci 
                AND (pr.status COLLATE utf8mb4_general_ci = 'approved' OR pr.status IS NULL)
            WHERE p.Owner_ID = ?
            ORDER BY p.Property_ID
        ";
        $properties_sql3 = str_replace('a.Effectivity_Date', 'a.Effectivity_Date' . $extraSelect, $properties_sql3);
        
        error_log("Trying properties query by Owner_ID only: $properties_sql3 with param: $owner_id");
        $properties_stmt3 = $pdo->prepare($properties_sql3);
        $properties_stmt3->execute([$owner_id]);
        $properties_data = $properties_stmt3->fetchAll(PDO::FETCH_ASSOC);
        error_log("Properties query by Owner_ID result count: " . count($properties_data));
    }
    
    error_log("Final properties data: " . print_r($properties_data, true));
    
    
    // Separate properties and assessments
    $properties = [];
    $assessments = [];
    
    foreach ($properties_data as $row) {
        // Property data (excluding assessment fields)
        $property = [
            'Property_ID' => $row['Property_ID'],
            'Property_Identification_No' => $row['Property_Identification_No'],
            'Lot_No' => $row['Lot_No'] ?? $row['lot_no'] ?? null,
            'Survey_No' => $row['Survey_No'],
            // include both casing variants used across modules - PRIORITY to property table Title_No
            'Title_No' => $row['Title_No'] ?? $row['property_title_no'] ?? null,
            'title_no' => $row['Title_No'] ?? $row['property_title_no'] ?? null,
            'property_title_no' => $row['Title_No'] ?? $row['property_title_no'] ?? null,
            'tct_cloa_no' => $row['tct_cloa_no'] ?? null,
            // fallback from owner management
            'Owner_Title_No' => $owner['Title_No'] ?? $owner['title_no'] ?? $owner['property_title'] ?? null,
            'Barangay' => $row['Barangay'],
            'Coordinates' => $row['Coordinates'],
            'Remarks' => $row['Remarks'],
            'TDN' => $row['TDN'],
            'PIN' => $row['PIN'],
            'Block_No' => $row['Block_No'] ?? $row['Blk_No'] ?? null,
            'block_no' => $row['block_no'] ?? null,
            'Email' => $row['pending_email'],
            // Fallbacks from approved pending_registrations
            'PR_Title_No' => $row['pr_title_no'],
            'PR_Lot_No' => $row['pr_lot_no'],
            'PR_Block_No' => $row['pr_block_no'],
            'PR_No_Of_Storeys' => $row['pr_no_of_storeys'],
            'PR_Brief_Description' => $row['pr_brief_description']
        ];
        $properties[] = $property;
        
        // Assessment data
        $assessment = [
            'assessment_id' => $row['assessment_id'],
            'kind' => $row['kind'],
            'class' => $row['class'],
            'actual_use' => $row['actual_use'],
            'sub_class' => $row['sub_class'],
            'area' => $row['area'],
            'unit_value' => $row['unit_value'],
            'base_market' => $row['base_market'],
            'adjusted_market_value' => $row['adjusted_market_value'],
            'assessment_level' => $row['assessment_level'],
            'Assessment_Value' => $row['Assessment_Value'],
            'tax_rate' => $row['tax_rate'],
            'tax_amount' => $row['tax_amount'],
            'Effectivity_Date' => $row['Effectivity_Date']
        ];
        $assessments[] = $assessment;
    }
    
    // Fallback: if title is still missing, try a direct lookup from pending_registrations by TDN
    if (!empty($properties)) {
        $ownerEmailFallback = $owner['Email'] ?? $owner['email'] ?? null;
        for ($i = 0; $i < count($properties); $i++) {
            $hasTitle = !empty($properties[$i]['Title_No']) || !empty($properties[$i]['PR_Title_No']) || !empty($properties[$i]['title_no']);
            if (!$hasTitle) {
                try {
                    // Owner Management fallback by PIN
                    $pinLookup = $properties[$i]['PIN'] ?? $properties[$i]['Property_Identification_No'] ?? '';
                    if (!empty($pinLookup)) {
                        $opinStmt = $pdo->prepare("SELECT Title_No FROM owner WHERE Title_No IS NOT NULL AND Title_No <> '' AND CONVERT(PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(? USING utf8mb4) COLLATE utf8mb4_general_ci ORDER BY owner_id DESC LIMIT 1");
                        $opinStmt->execute([$pinLookup]);
                        $opinRes = $opinStmt->fetch(PDO::FETCH_ASSOC);
                        if ($opinRes && !empty($opinRes['Title_No'])) {
                            // expose as OwnerPIN_Title_No and also set PR_Title_No as unified title source
                            $properties[$i]['OwnerPIN_Title_No'] = $opinRes['Title_No'];
                            if (empty($properties[$i]['PR_Title_No'])) {
                                $properties[$i]['PR_Title_No'] = $opinRes['Title_No'];
                            }
                        }
                    }
                    $tstmt = $pdo->prepare("SELECT 
                        COALESCE(title_no, tct_cloa_no, tct_no) AS title,
                        COALESCE(number_of_storeys, no_of_storeys, storeys, num_storeys, no_storeys) AS storeys,
                        COALESCE(brief_description, description, property_description) AS brief_desc
                        FROM pending_registrations 
                        WHERE (tdn COLLATE utf8mb4_general_ci = ? COLLATE utf8mb4_general_ci
                               OR pin COLLATE utf8mb4_general_ci = ? COLLATE utf8mb4_general_ci
                               OR (email IS NOT NULL AND ? <> '' AND email COLLATE utf8mb4_general_ci = ? COLLATE utf8mb4_general_ci))
                          AND (status COLLATE utf8mb4_general_ci = 'approved' OR status IS NULL)
                        ORDER BY id DESC LIMIT 1");
                    $tstmt->execute([
                        $properties[$i]['TDN'] ?? '',
                        ($properties[$i]['PIN'] ?? $properties[$i]['Property_Identification_No'] ?? ''),
                        $ownerEmailFallback ?? '',
                        $ownerEmailFallback ?? ''
                    ]);
                    $tres = $tstmt->fetch(PDO::FETCH_ASSOC);
                    if ($tres && !empty($tres['title'])) {
                        $properties[$i]['PR_Title_No'] = $tres['title'];
                    }
                    if ($tres && !empty($tres['storeys'])) {
                        $properties[$i]['PR_No_Of_Storeys'] = $tres['storeys'];
                    }
                    if ($tres && !empty($tres['brief_desc'])) {
                        $properties[$i]['PR_Brief_Description'] = $tres['brief_desc'];
                    }
                    // Final fallback: try by owner name if still blank
                    if (empty($properties[$i]['PR_Title_No'])) {
                        $nameQuery = $pdo->prepare("SELECT COALESCE(title_no, tct_cloa_no, tct_no) AS title
                            FROM pending_registrations 
                            WHERE status = 'approved' 
                              AND fname COLLATE utf8mb4_general_ci = ? COLLATE utf8mb4_general_ci
                              AND lname COLLATE utf8mb4_general_ci = ? COLLATE utf8mb4_general_ci
                            ORDER BY id DESC LIMIT 1");
                        $nameQuery->execute([$owner['Fname'] ?? $owner['fname'] ?? '', $owner['Lname'] ?? $owner['lname'] ?? '']);
                        $nres = $nameQuery->fetch(PDO::FETCH_ASSOC);
                        if ($nres && !empty($nres['title'])) {
                            $properties[$i]['PR_Title_No'] = $nres['title'];
                        }
                    }
                } catch (Exception $e) {
                    // ignore; keep blank if not found
                }
            }
        }
    }
    
    // Resolve guaranteed fallbacks directly from pending_registrations (latest approved) by TDN/PIN
    $resolved_title_no = '';
    $resolved_storeys = '';
    try {
        $lookupTdn = $owner['TDN'] ?? $tdn ?? '';
        if (!empty($lookupTdn)) {
            $rs = $pdo->prepare("SELECT 
                    COALESCE(title_no, tct_cloa_no) AS title,
                    COALESCE(number_of_storeys, no_of_storeys) AS storeys
                FROM pending_registrations 
                WHERE CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(? USING utf8mb4) COLLATE utf8mb4_general_ci
                  AND status COLLATE utf8mb4_general_ci = 'approved'
                ORDER BY id DESC LIMIT 1");
            $rs->execute([$lookupTdn]);
            $row = $rs->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $resolved_title_no = trim((string)($row['title'] ?? ''));
                $resolved_storeys = trim((string)($row['storeys'] ?? ''));
            }
        }
    } catch (Exception $e) {
        error_log("Error resolving title from pending_registrations: " . $e->getMessage());
    }

    // Calculate totals
    $totals = [
        'market_value' => !empty($assessments) ? array_sum(array_map(function($a){ return (float)($a['base_market'] ?? 0); }, $assessments)) : 0,
        'assessment_value' => !empty($assessments) ? array_sum(array_map(function($a){ return (float)($a['Assessment_Value'] ?? 0); }, $assessments)) : 0,
        'tax_amount' => !empty($assessments) ? array_sum(array_map(function($a){ return (float)($a['tax_amount'] ?? 0); }, $assessments)) : 0,
        'total_properties' => count($properties)
    ];
    
    
    // Add email to owner data if available from properties or directly from pending_registrations
    if (!empty($properties) && !empty($properties[0]['Email'])) {
        $owner['Email'] = $properties[0]['Email'];
    } else {
        // Try to get email directly from pending_registrations if no properties found
        $email_sql = "SELECT email FROM pending_registrations WHERE tdn COLLATE utf8mb4_general_ci = ? COLLATE utf8mb4_general_ci AND email IS NOT NULL AND email != '' LIMIT 1";
        $email_stmt = $pdo->prepare($email_sql);
        $email_stmt->execute([$owner['TDN']]);
        $email_result = $email_stmt->fetch(PDO::FETCH_ASSOC);
        if ($email_result && !empty($email_result['email'])) {
            $owner['Email'] = $email_result['email'];
        }
    }
    
    // Prepare response
    $response = [
        'success' => true,
        'data' => [
            'owner' => $owner,
            'properties' => $properties,
            'assessments' => $assessments,
            'totals' => $totals,
            'resolved_title_no' => $resolved_title_no,
            'resolved_storeys' => $resolved_storeys
        ]
    ];
    
    
} catch (PDOException $e) {
    error_log("Database error in get_tax_declaration_details.php: " . $e->getMessage());
    $response = ['success' => false, 'message' => 'Database error: ' . $e->getMessage()];
} catch (Exception $e) {
    error_log("General error in get_tax_declaration_details.php: " . $e->getMessage());
    $response = ['success' => false, 'message' => $e->getMessage()];
}

// Clear any output buffer content
ob_clean();

// Output JSON response
echo json_encode($response);

?>
