<?php
require 'includes/simple_session.php';
require 'db_connect.php';
require 'includes/revision_integration.php';

// Allow superadmin and admin to access
if (!isLoggedIn() || !in_array(getUserRole(), ['superadmin', 'admin'])) {
  header("Location: index.php");
  exit;
}

// Function to get barangay name from PIN (Property Identification Number)
function getBarangayFromPIN($pin) {
    if (empty($pin)) {
        return 'N/A';
    }
    
    // PIN format: xxx-xx-xxxx-xx-xxx (e.g., 144-01-0021-85-937)
    // Barangay code is the 3rd segment (index 2)
    $pinParts = explode('-', $pin);
    if (count($pinParts) >= 3) {
        $barangayCode = $pinParts[2];
        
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
            '0024' => 'TALOC'
        ];
        
        return $barangayMapping[$barangayCode] ?? 'N/A';
    }
    
    return 'N/A';
}

// Function to format barangay display using PIN
function formatBarangayDisplay($pin, $barangayName = null) {
    // PRIORITY 1: Get barangay name from PIN (this is the most reliable)
    $pinBarangayName = getBarangayFromPIN($pin);
    
    if ($pinBarangayName !== 'N/A') {
        return $pinBarangayName;
    }
    
    // PRIORITY 2: If PIN extraction fails, check if we have a proper barangay name from database
    if (!empty($barangayName) && $barangayName !== 'N/A' && !strpos($barangayName, 'Brgy.')) {
        return $barangayName;
    }
    
    // PRIORITY 3: If all else fails, return N/A instead of showing raw codes
    return 'N/A';
}


// Search logic
$search = $_GET['search'] ?? '';
$searchQuery = "%$search%";

// Pagination logic
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // Number of records per page
$offset = ($page - 1) * $limit;

// First, get total count for pagination (using DISTINCT to avoid duplicates)
$countStmt = $pdo->prepare("SELECT COUNT(DISTINCT p.Property_ID) as total
                           FROM property p 
                           JOIN owner o ON p.Owner_ID = o.Owner_ID
                           LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                           LEFT JOIN barangay b ON p.Barangay = b.code
                           LEFT JOIN barangay b2 ON SUBSTRING_INDEX(SUBSTRING_INDEX(p.Property_Identification_No, '-', 3), '-', -1) = b2.code
                           WHERE p.Property_ID > 0 AND (
                              -- Search conditions
                              (CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) COLLATE utf8mb4_general_ci LIKE ? 
                              OR COALESCE(b.name, p.Barangay) COLLATE utf8mb4_general_ci LIKE ? 
                              OR p.TDN COLLATE utf8mb4_general_ci LIKE ? 
                              OR p.Property_Identification_No COLLATE utf8mb4_general_ci LIKE ?
                              OR EXISTS (
                                  SELECT 1 FROM pending_registrations pr_search
                                  WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_search.tdn USING utf8mb4) COLLATE utf8mb4_general_ci)
                                      OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_search.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                      AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_search.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                  AND pr_search.status COLLATE utf8mb4_general_ci = 'approved'
                                  AND (pr_search.kind_of_property COLLATE utf8mb4_general_ci LIKE ? OR pr_search.classification COLLATE utf8mb4_general_ci LIKE ?)
                              )
                              OR EXISTS (
                                  SELECT 1 FROM pending_revisions pr_rev_search
                                  WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev_search.tdn USING utf8mb4) COLLATE utf8mb4_general_ci)
                                      OR (p.PIN IS NOT NULL AND p.PIN != '' AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev_search.pin USING utf8mb4) COLLATE utf8mb4_general_ci))
                                  AND pr_rev_search.status COLLATE utf8mb4_general_ci = 'approved'
                                  AND (pr_rev_search.new_property_kind COLLATE utf8mb4_general_ci LIKE ? OR pr_rev_search.new_classification COLLATE utf8mb4_general_ci LIKE ?)
                              )
                              OR (a.kind COLLATE utf8mb4_general_ci LIKE ? OR a.class COLLATE utf8mb4_general_ci LIKE ?))
                           )
                           AND (
                              -- Only show properties that have valid coordinates
                              -- Either from pending_registrations or property table
                              EXISTS (
                                  SELECT 1 FROM pending_registrations pr_coords
                                  WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_coords.tdn USING utf8mb4) COLLATE utf8mb4_general_ci)
                                      OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_coords.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                      AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_coords.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                  AND pr_coords.status COLLATE utf8mb4_general_ci = 'approved'
                                  AND (
                                      (pr_coords.latitude IS NOT NULL AND pr_coords.latitude != '' AND pr_coords.latitude != '0')
                                      OR (pr_coords.interactive_latitude IS NOT NULL AND pr_coords.interactive_latitude != '' AND pr_coords.interactive_latitude != '0')
                                      OR (pr_coords.reference_point IS NOT NULL AND pr_coords.reference_point != '' AND pr_coords.reference_point != '0,0')
                                  )
                              )
                              OR (
                                  -- Or from property table coordinates
                                  (p.latitude IS NOT NULL AND p.latitude != '' AND p.latitude != 0)
                                  AND (p.longitude IS NOT NULL AND p.longitude != '' AND p.longitude != 0)
                              )
                           )");
$countStmt->execute([$searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery]);
$totalRecords = $countStmt->fetch(PDO::FETCH_ASSOC)['total'];
$totalPages = ceil($totalRecords / $limit);

// Fetch properties with search filter and pagination (using subqueries to prevent duplicates)
$stmt = $pdo->prepare("SELECT DISTINCT
                              p.Property_ID, 
                              p.Property_Identification_No, 
                              p.TDN, 
                              p.Barangay, 
                              p.Area, 
                              p.Owner_ID, 
                              o.Fname, 
                              o.Mname, 
                              o.Lname, 
                              o.Address, 
                              o.TIN, 
                              o.Telephone_No, 
                              o.Contact, 
                              o.PIN as Owner_PIN, 
                              o.Lot_No, 
                              o.Title_No,
                              COALESCE(b.name, 
                                  CASE 
                                      WHEN p.Barangay = '' OR p.Barangay IS NULL THEN 'N/A'
                                      ELSE CONCAT('Brgy. ', p.Barangay)
                                  END
                              ) as barangay_name,
                              COALESCE(b2.name, 
                                  CASE 
                                      WHEN p.Barangay = '' OR p.Barangay IS NULL THEN 'N/A'
                                      ELSE CONCAT('Brgy. ', p.Barangay)
                                  END
                              ) as barangay_name_from_pin,
                              COALESCE(
                                  (SELECT pr_rev.new_property_kind 
                                   FROM pending_revisions pr_rev 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR (p.PIN IS NOT NULL AND p.PIN != '' AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.pin USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_rev.status COLLATE utf8mb4_general_ci = 'approved'
                                   ORDER BY pr_rev.processed_at DESC
                                   LIMIT 1),
                                  (SELECT pr_sub.kind_of_property 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   LIMIT 1),
                                  a.kind, 
                                  'N/A'
                              ) as kind,
                              COALESCE(
                                  (SELECT pr_rev.new_classification 
                                   FROM pending_revisions pr_rev 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR (p.PIN IS NOT NULL AND p.PIN != '' AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.pin USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_rev.status COLLATE utf8mb4_general_ci = 'approved'
                                   ORDER BY pr_rev.processed_at DESC
                                   LIMIT 1),
                                  (SELECT pr_sub.classification 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   LIMIT 1),
                                  a.class, 
                                  'N/A'
                              ) as class,
                              COALESCE(
                                  (SELECT pr_rev.new_unit_value 
                                   FROM pending_revisions pr_rev 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR (p.PIN IS NOT NULL AND p.PIN != '' AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev.pin USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_rev.status COLLATE utf8mb4_general_ci = 'approved'
                                   ORDER BY pr_rev.processed_at DESC
                                   LIMIT 1),
                                  (SELECT pr_sub.unit_value 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   LIMIT 1),
                                  a.unit_value, 
                                  0
                              ) as unit_value,
                              COALESCE(a.Market_Value, 0) as Market_Value, 
                              COALESCE(a.assessment_value, 0) as assessment_value, 
                              COALESCE(a.assessment_level, 0) as assessment_level, 
                              COALESCE(
                                  (SELECT pr_sub.actual_use 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   LIMIT 1),
                                  a.actual_use, 
                                  'N/A'
                              ) as actual_use,
                              (SELECT GROUP_CONCAT(
                                  DISTINCT CASE 
                                      WHEN co_sub.fname IS NOT NULL AND co_sub.fname != '' AND co_sub.lname IS NOT NULL AND co_sub.lname != ''
                                      THEN CONCAT(TRIM(co_sub.lname), ', ', TRIM(co_sub.fname), ' ', TRIM(COALESCE(co_sub.mname, '')))
                                      ELSE NULL
                                  END
                                  SEPARATOR '; '
                              )
                              FROM co_owners co_sub
                              INNER JOIN pending_registrations pr_sub2 ON co_sub.registration_id = pr_sub2.id
                              WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub2.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                  OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub2.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                  AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub2.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                              AND pr_sub2.status COLLATE utf8mb4_general_ci = 'approved'
                              ) as co_owners,
                              COALESCE(
                                  (SELECT pr_sub.processed_at 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   ORDER BY pr_sub.processed_at DESC
                                   LIMIT 1)
                              ) as processed_at,
                              COALESCE(
                                  (SELECT pr_sub.submitted_at 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   ORDER BY pr_sub.submitted_at DESC
                                   LIMIT 1)
                              ) as submitted_at,
                              COALESCE(
                                  (SELECT pr_sub.latitude 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   LIMIT 1)
                              ) as latitude,
                              COALESCE(
                                  (SELECT pr_sub.longitude 
                                   FROM pending_registrations pr_sub 
                                   WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.tdn USING utf8mb4) COLLATE utf8mb4_general_ci) 
                                       OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                       AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_sub.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                                   AND pr_sub.status COLLATE utf8mb4_general_ci = 'approved'
                                   LIMIT 1)
                              ) as longitude
                       FROM property p 
                       JOIN owner o ON p.Owner_ID = o.Owner_ID
                       LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                       LEFT JOIN barangay b ON p.Barangay = b.code
                       LEFT JOIN barangay b2 ON SUBSTRING_INDEX(SUBSTRING_INDEX(p.Property_Identification_No, '-', 3), '-', -1) = b2.code
                       WHERE p.Property_ID > 0 AND (
                          -- Search conditions
                          (CONCAT(o.Lname, ', ', o.Fname, ' ', COALESCE(o.Mname, '')) COLLATE utf8mb4_general_ci LIKE ? 
                          OR COALESCE(b.name, p.Barangay) COLLATE utf8mb4_general_ci LIKE ? 
                          OR p.TDN COLLATE utf8mb4_general_ci LIKE ? 
                          OR p.Property_Identification_No COLLATE utf8mb4_general_ci LIKE ?
                          OR EXISTS (
                              SELECT 1 FROM pending_registrations pr_search
                              WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_search.tdn USING utf8mb4) COLLATE utf8mb4_general_ci)
                                  OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_search.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                  AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_search.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                              AND pr_search.status COLLATE utf8mb4_general_ci = 'approved'
                              AND (pr_search.kind_of_property COLLATE utf8mb4_general_ci LIKE ? OR pr_search.classification COLLATE utf8mb4_general_ci LIKE ?)
                          )
                          OR EXISTS (
                              SELECT 1 FROM pending_revisions pr_rev_search
                              WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev_search.tdn USING utf8mb4) COLLATE utf8mb4_general_ci)
                                  OR (p.PIN IS NOT NULL AND p.PIN != '' AND CONVERT(p.PIN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_rev_search.pin USING utf8mb4) COLLATE utf8mb4_general_ci))
                              AND pr_rev_search.status COLLATE utf8mb4_general_ci = 'approved'
                              AND (pr_rev_search.new_property_kind COLLATE utf8mb4_general_ci LIKE ? OR pr_rev_search.new_classification COLLATE utf8mb4_general_ci LIKE ?)
                          )
                          OR (a.kind COLLATE utf8mb4_general_ci LIKE ? OR a.class COLLATE utf8mb4_general_ci LIKE ?))
                       )
                       AND (
                          -- Only show properties that have valid coordinates
                          -- Either from pending_registrations or property table
                          EXISTS (
                              SELECT 1 FROM pending_registrations pr_coords
                              WHERE ((p.TDN IS NOT NULL AND p.TDN != '' AND CONVERT(p.TDN USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_coords.tdn USING utf8mb4) COLLATE utf8mb4_general_ci)
                                  OR ((p.TDN IS NULL OR p.TDN = '') AND CONVERT(o.Fname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_coords.fname USING utf8mb4) COLLATE utf8mb4_general_ci 
                                  AND CONVERT(o.Lname USING utf8mb4) COLLATE utf8mb4_general_ci = CONVERT(pr_coords.lname USING utf8mb4) COLLATE utf8mb4_general_ci))
                              AND pr_coords.status COLLATE utf8mb4_general_ci = 'approved'
                              AND (
                                  (pr_coords.latitude IS NOT NULL AND pr_coords.latitude != '' AND pr_coords.latitude != '0')
                                  OR (pr_coords.interactive_latitude IS NOT NULL AND pr_coords.interactive_latitude != '' AND pr_coords.interactive_latitude != '0')
                                  OR (pr_coords.reference_point IS NOT NULL AND pr_coords.reference_point != '' AND pr_coords.reference_point != '0,0')
                              )
                          )
                          OR (
                              -- Or from property table coordinates
                              (p.latitude IS NOT NULL AND p.latitude != '' AND p.latitude != 0)
                              AND (p.longitude IS NOT NULL AND p.longitude != '' AND p.longitude != 0)
                          )
                       )
                       ORDER BY 
                           COALESCE(processed_at, submitted_at, p.Property_ID) DESC,
                           p.Property_ID DESC
                       LIMIT " . (int)$limit . " OFFSET " . (int)$offset);
$stmt->execute([$searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery, $searchQuery]);
$properties = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Set page title for the header
$page_title = "Property Management";
?>

<?php include 'includes/header.php'; ?>

<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">

<!-- Prevent caching to ensure fresh data -->
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
<meta http-equiv="Last-Modified" content="<?php echo date('D, d M Y H:i:s') . ' GMT'; ?>">
<!-- Cache busting parameter -->
<meta name="cache-buster" content="<?php echo time(); ?>">

<style>
  /* Global search button styling */
  .btn[type="submit"]:has(.fas.fa-search),
  .btn:has(.fas.fa-search),
  button:has(.fas.fa-search) {
    background-color: #007bff !important;
    border-color: #007bff !important;
    color: white !important;
    border-radius: 6px;
    padding: 8px 16px;
    font-weight: 500;
    transition: all 0.3s ease;
  }

  .btn[type="submit"]:has(.fas.fa-search):hover,
  .btn:has(.fas.fa-search):hover,
  button:has(.fas.fa-search):hover {
    background-color: #0056b3 !important;
    border-color: #0056b3 !important;
    color: white !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
  }

  .btn[type="submit"]:has(.fas.fa-search) i,
  .btn:has(.fas.fa-search) i,
  button:has(.fas.fa-search) i {
    color: white !important;
    font-size: 1rem;
  }

  /* Global add button styling */
  .btn-success:has(.fas.fa-plus),
  .btn-success:has(.fas.fa-plus-circle),
  .btn-success:has(.fas.fa-user-plus),
  .btn-primary:has(.fas.fa-plus),
  .btn-primary:has(.fas.fa-plus-circle),
  .btn-primary:has(.fas.fa-user-plus),
  a.btn-success:has(.fas.fa-plus),
  a.btn-success:has(.fas.fa-plus-circle),
  a.btn-success:has(.fas.fa-user-plus),
  a.btn-primary:has(.fas.fa-plus),
  a.btn-primary:has(.fas.fa-plus-circle),
  a.btn-primary:has(.fas.fa-user-plus) {
    background-color: #28a745 !important;
    border-color: #28a745 !important;
    color: white !important;
    border-radius: 6px;
    padding: 8px 16px;
    font-weight: 500;
    transition: all 0.3s ease;
  }

  .btn-success:has(.fas.fa-plus):hover,
  .btn-success:has(.fas.fa-plus-circle):hover,
  .btn-success:has(.fas.fa-user-plus):hover,
  .btn-primary:has(.fas.fa-plus):hover,
  .btn-primary:has(.fas.fa-plus-circle):hover,
  .btn-primary:has(.fas.fa-user-plus):hover,
  a.btn-success:has(.fas.fa-plus):hover,
  a.btn-success:has(.fas.fa-plus-circle):hover,
  a.btn-success:has(.fas.fa-user-plus):hover,
  a.btn-primary:has(.fas.fa-plus):hover,
  a.btn-primary:has(.fas.fa-plus-circle):hover,
  a.btn-primary:has(.fas.fa-user-plus):hover {
    background-color: #218838 !important;
    border-color: #218838 !important;
    color: white !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(40, 167, 69, 0.3);
  }

  .btn-success:has(.fas.fa-plus) i,
  .btn-success:has(.fas.fa-plus-circle) i,
  .btn-success:has(.fas.fa-user-plus) i,
  .btn-primary:has(.fas.fa-plus) i,
  .btn-primary:has(.fas.fa-plus-circle) i,
  .btn-primary:has(.fas.fa-user-plus) i,
  a.btn-success:has(.fas.fa-plus) i,
  a.btn-success:has(.fas.fa-plus-circle) i,
  a.btn-success:has(.fas.fa-user-plus) i,
  a.btn-primary:has(.fas.fa-plus) i,
  a.btn-primary:has(.fas.fa-plus-circle) i,
  a.btn-primary:has(.fas.fa-user-plus) i {
    color: white !important;
    font-size: 1rem;
  }

  /* Blue table headers */
  .table thead {
    background:#007bff !important;
    box-shadow: 0 2px 4px rgba(0, 123, 255, 0.3);
  }

  .table thead th {
    color: white !important;
    font-weight: 700 !important;
    border: none !important;
    padding: 15px 12px !important;
    text-shadow: 0 1px 2px rgba(0,0,0,0.3);
    font-size: 14px;
    letter-spacing: 0.3px;
    text-align: left;
  }

  /* Enhanced table body styling */
  .table tbody tr {
    transition: all 0.2s ease;
    border-bottom: 1px solid #e9ecef;
  }

  .table tbody tr:nth-child(even) {
    background-color: #f8f9fa;
  }

  .table tbody tr:nth-child(odd) {
    background-color: #ffffff;
  }

  .table tbody tr:hover {
    background-color: #e3f2fd !important;
    transform: translateY(-1px);
    box-shadow: 0 2px 8px rgba(0, 123, 255, 0.15);
  }

  .table tbody td {
    padding: 12px;
    vertical-align: middle;
    border-color: #e9ecef;
    font-size: 14px;
  }

  /* Clickable owner name and PIN styling */
  .clickable-name, .clickable-pin {
    cursor: pointer;
    transition: color 0.2s ease;
  }

  .clickable-name:hover, .clickable-pin:hover {
    color: #0056b3 !important;
    text-decoration: underline !important;
  }

  /* Search active indicator */
  .search-active {
    background-color: #e3f2fd !important;
    border-left:#007bff!important;
  }

  /* Actions column styling */
  .actions-column {
    white-space: nowrap;
    min-width: 100px;
    text-align: center;
  }

  .actions-column .btn {
    padding: 6px 12px;
    font-size: 13px;
    border-radius: 4px;
  }

  .actions-column .btn-info {
    background-color:#6495ED !important;
    border-color:#6495ED !important;
    color: white !important;
  }

  .actions-column .btn-info:hover {
    background-color:#6495ED!important;
    border-color:#6495ED !important;
    color: white !important;
  }

  /* Co-Owners styling */
  .badge-info {
    background-color:#6495ED;
    color: white;
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    white-space: normal;
    word-wrap: break-word;
    max-width: 150px;
    display: inline-block;
  }

  .badge-info i {
    margin-right: 0.2rem;
    font-size: 0.7rem;
  }

  /* Classification badge styling */
  .badge {
    font-size: 0.75rem;
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
  }

  /* View Property Map button styling */
  .btn[href="map_view.php"] {
    transition: all 0.3s ease;
  }

  .btn[href="map_view.php"]:hover {
    background-color: #0056b3 !important;
    border-color: #0056b3 !important;
    transform: translateY(-1px);
    box-shadow: 0 4px 8px rgba(0, 123, 255, 0.3);
  }
</style>

<!-- Include the sidebar -->
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
  <!-- Content Header -->
  <section class="content-header">
    <div class="container-fluid">
      <div class="row mb-2">
        <div class="col-sm-6">
          <h1 class="page-title"><?php echo $page_title; ?></h1>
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
      <div class="main-content">
        <?php if (isset($_SESSION['message'])): ?>
          <div class="alert alert-success alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <i class="fas fa-check-circle"></i> <?= $_SESSION['message'];
                                                unset($_SESSION['message']); ?>
          </div>
          <script>
            // Auto-refresh page after successful deletion to ensure updated data
            setTimeout(function() {
              window.location.href = 'property_management.php';
            }, 2000);
          </script>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
          <div class="alert alert-danger alert-dismissible">
            <button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
            <i class="fas fa-exclamation-triangle"></i> <?= $_SESSION['error'];
                                                        unset($_SESSION['error']); ?>
          </div>
        <?php endif; ?>

        <div class="card">
          <div class="card-header">Registered Properties</div>
          <div class="card-body">

            <!-- 🔍 Search bar -->
            <form method="GET" class="mb-3">
              <div class="input-group">
                <input type="text" name="search" class="form-control" placeholder="Search by Owner, Barangay, TD No, or PIN" value="<?= htmlspecialchars($search) ?>">
                <div class="input-group-append">
                  <button class="btn btn-outline-secondary" type="submit"><i class="fas fa-search"></i></button>
                </div>
              </div>
            </form>

            <!-- 🗺️ View Map -->
            <a href="map_view.php" class="btn mb-3" style="background-color: #007bff; border-color: #007bff; color: white;"><i class="fas fa-map"></i> View Property Map</a>

            <?php if (!empty($search)): ?>
              <div class="alert alert-info mb-3">
                <i class="fas fa-search me-2"></i>
                <strong>Search Results for:</strong> "<?= htmlspecialchars($search) ?>"
                <a href="property_management.php" class="btn btn-sm btn-outline-secondary ms-2">
                  <i class="fas fa-times"></i> Clear Search
                </a>
              </div>
            <?php endif; ?>
            
            <!-- 📋 Properties Table -->
            <?php if (count($properties) > 0): ?>
              <div class="table-responsive">
                <table class="table table-striped table-hover">
                  <thead>
                    <tr>
                      <th>Owner</th>
                      <th>Barangay</th>
                      <th>TD Number</th>
                      <th>PIN</th>
                      <th>Kind</th>
                      <th>Classification</th>
                      <th>Area (sqm)</th>
                      <th>Co-Owners</th>
                      <th class="actions-column">Actions</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($properties as $row): ?>
                      <tr>
                        <td>
                          <a href="?search=<?= urlencode(trim($row['Lname'] . ', ' . $row['Fname'] . ' ' . ($row['Mname'] ?? ''))) ?>" 
                             class="text-primary text-decoration-none clickable-name"
                             title="Click to view all properties for this owner">
                            <?= htmlspecialchars(trim($row['Lname'] . ', ' . $row['Fname'] . ' ' . ($row['Mname'] ?? ''))) ?>
                          </a>
                        </td>
                        <td>
                          <?php 
                            $barangayDisplay = formatBarangayDisplay($row['Property_Identification_No'], $row['barangay_name_from_pin'] ?: $row['barangay_name']);
                            echo htmlspecialchars($barangayDisplay);
                          ?>
                        </td>
                        <td><?= htmlspecialchars($row['TDN'] ?? 'N/A') ?></td>
                        <td>
                          <?php if (!empty($row['Property_Identification_No'])): ?>
                            <a href="?search=<?= urlencode($row['Property_Identification_No']) ?>" 
                               class="text-primary text-decoration-none clickable-pin"
                               title="Click to search by this PIN">
                              <?= htmlspecialchars($row['Property_Identification_No']) ?>
                            </a>
                          <?php else: ?>
                            <span class="text-muted">N/A</span>
                          <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($row['kind'] ?? 'N/A') ?></td>
                        <td>
                          <span class="badge badge-info"><?= htmlspecialchars($row['class'] ?? 'N/A') ?></span>
                        </td>
                        <td><?= htmlspecialchars($row['Area']) ?></td>
                        <td>
                          <?php if (!empty($row['co_owners'])): ?>
                            <span class="badge badge-info">
                              <i class="fas fa-users"></i> <?= htmlspecialchars($row['co_owners']); ?>
                            </span>
                          <?php else: ?>
                            <span class="text-muted">None</span>
                          <?php endif; ?>
                        </td>
                        <td class="actions-column">
                          <?php
                            $mapParams = [];
                            if (!empty($row['latitude']) && !empty($row['longitude'])) {
                              $mapParams[] = 'lat=' . urlencode($row['latitude']);
                              $mapParams[] = 'lng=' . urlencode($row['longitude']);
                            }
                            if (!empty($row['Property_Identification_No'])) {
                              $mapParams[] = 'pin=' . urlencode($row['Property_Identification_No']);
                            }
                            $mapUrl = 'map_view.php' . (!empty($mapParams) ? '?' . implode('&', $mapParams) : '');
                            
                          ?>
                          <a href="<?= $mapUrl ?>" 
                             class="btn btn-info btn-sm" 
                             title="View on Map">
                            <i class="fas fa-map-marker-alt"></i> View Location
                          </a>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            <?php else: ?>
              <div class="card">
                <div class="card-body text-center">
                  <i class="fas fa-search fa-3x text-muted mb-3"></i>
                  <h5 class="text-muted">No matching properties found.</h5>
                  <p class="text-muted">Try adjusting your search criteria or add a new property.</p>
                </div>
              </div>
            <?php endif; ?>


            <!-- Simple Next/Previous Buttons -->
            <?php if ($totalPages >= 1): ?>
              <div class="row mt-3">
                <div class="col-md-12 text-center">
                  <div class="btn-group" role="group">
                    <!-- Previous Button -->
                    <?php if ($page > 1): ?>
                      <a href="?page=<?= $page - 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline-primary">
                        <i class="fas fa-chevron-left"></i> Previous
                      </a>
                    <?php else: ?>
                      <button class="btn btn-outline-secondary" disabled>
                        <i class="fas fa-chevron-left"></i> Previous
                      </button>
                    <?php endif; ?>

                    <!-- Page Info -->
                    <span class="btn btn-light">
                      Page <?= $page ?> of <?= $totalPages ?>
                    </span>

                    <!-- Next Button -->
                    <?php if ($page < $totalPages): ?>
                      <a href="?page=<?= $page + 1 ?><?= $search ? '&search=' . urlencode($search) : '' ?>" class="btn btn-outline-primary">
                        Next <i class="fas fa-chevron-right"></i>
                      </a>
                    <?php else: ?>
                      <button class="btn btn-outline-secondary" disabled>
                        Next <i class="fas fa-chevron-right"></i>
                      </button>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php endif; ?>

          </div>
        </div>
      </div>
    </div>
  </section>

</div>

<!-- Real-time Updates -->
<script src="js/realtime_updates.js"></script>
<script>
    // Set up real-time updates for property management
    window.realtimeUpdates = new RealtimeUpdates({
        enabled: true,
        updateInterval: 15000 // 15 seconds
    });
    
    // Add callback for property updates
    window.realtimeUpdates.onUpdate((type, data) => {
        if (type === 'revision_approved') {
            console.log('Property data updated due to revision approval');
            // Show notification and refresh prompt
            window.realtimeUpdates.showRefreshPrompt('Property data has been updated due to approved revisions. Refresh to see changes?');
        }
    });
</script>


</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->
</body>
<?php include 'includes/footer.php'; ?>