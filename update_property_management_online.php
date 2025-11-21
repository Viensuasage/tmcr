<?php
// Script to update property_management.php on online server
// This will add the correct barangay name display functionality

echo "<h2>Updating Property Management Page</h2>";

// Read the current property_management.php file
$file_path = 'property_management.php';

if (!file_exists($file_path)) {
    echo "<p style='color: red;'>ERROR: property_management.php not found!</p>";
    exit;
}

$content = file_get_contents($file_path);

// Check if the file already has the correct query
if (strpos($content, 'COALESCE(b.name,') !== false) {
    echo "<p style='color: green;'>✓ Property management page already has the correct barangay query!</p>";
    echo "<p>Your barangay names should be displaying correctly.</p>";
    echo "<p>If they're still not showing, try:</p>";
    echo "<ul>";
    echo "<li>Clear your browser cache</li>";
    echo "<li>Hard refresh the page (Ctrl+F5)</li>";
    echo "<li>Check if there are any PHP errors</li>";
    echo "</ul>";
    exit;
}

echo "<p>Updating property_management.php with correct barangay query...</p>";

// The correct query replacement
$old_query = 'CASE 
                                  WHEN p.Barangay = \'\' OR p.Barangay IS NULL THEN \'N/A\'
                                  WHEN LENGTH(p.Barangay) <= 4 THEN CONCAT(\'Brgy. \', p.Barangay)
                                  ELSE p.Barangay
                              END as barangay_name,';

$new_query = 'COALESCE(b.name, 
                                  CASE 
                                      WHEN p.Barangay = \'\' OR p.Barangay IS NULL THEN \'N/A\'
                                      ELSE CONCAT(\'Brgy. \', p.Barangay)
                                  END
                              ) as barangay_name,';

// Replace the query
$updated_content = str_replace($old_query, $new_query, $content);

// Also need to add the LEFT JOIN for barangay table
$old_join = 'LEFT JOIN assessment a ON p.Property_ID = a.Property_ID';
$new_join = 'LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                       LEFT JOIN barangay b ON p.Barangay = b.code';

$updated_content = str_replace($old_join, $new_join, $updated_content);

// Update the GROUP BY clause to include b.name
$old_group_by = 'GROUP BY p.Property_ID, p.Property_Identification_No, p.TDN, p.Barangay, p.Area, p.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.TIN, o.Telephone_No, o.Contact, o.PIN, o.Lot_No, o.Title_No, pr.unit_value, a.unit_value, a.Market_Value, a.assessment_value, a.assessment_level, pr.actual_use, a.actual_use';
$new_group_by = 'GROUP BY p.Property_ID, p.Property_Identification_No, p.TDN, p.Barangay, p.Area, p.Owner_ID, o.Fname, o.Mname, o.Lname, o.Address, o.TIN, o.Telephone_No, o.Contact, o.PIN, o.Lot_No, o.Title_No, b.name, pr.unit_value, a.unit_value, a.Market_Value, a.assessment_value, a.assessment_level, pr.actual_use, a.actual_use';

$updated_content = str_replace($old_group_by, $new_group_by, $updated_content);

// Also update the count query
$old_count_where = 'WHERE CONCAT(o.Lname, \', \', o.Fname, \' \', COALESCE(o.Mname, \'\')) COLLATE utf8mb4_general_ci LIKE ? 
                              OR p.Barangay COLLATE utf8mb4_general_ci LIKE ?';
$new_count_where = 'WHERE CONCAT(o.Lname, \', \', o.Fname, \' \', COALESCE(o.Mname, \'\')) COLLATE utf8mb4_general_ci LIKE ? 
                              OR COALESCE(b.name, p.Barangay) COLLATE utf8mb4_general_ci LIKE ?';

$updated_content = str_replace($old_count_where, $new_count_where, $updated_content);

// Add the LEFT JOIN to count query
$old_count_join = 'LEFT JOIN pending_registrations pr ON CONVERT(p.TDN USING utf8mb4) = CONVERT(pr.tdn USING utf8mb4)';
$new_count_join = 'LEFT JOIN pending_registrations pr ON CONVERT(p.TDN USING utf8mb4) = CONVERT(pr.tdn USING utf8mb4)
                           LEFT JOIN barangay b ON p.Barangay = b.code';

$updated_content = str_replace($old_count_join, $new_count_join, $updated_content);

// Write the updated content back to the file
if (file_put_contents($file_path, $updated_content)) {
    echo "<p style='color: green;'>✓ Successfully updated property_management.php!</p>";
    echo "<p>Your property management page should now display proper barangay names.</p>";
    echo "<p><strong>Please refresh your property management page to see the changes.</strong></p>";
    
    // Show what will be displayed
    echo "<h3>Expected Results:</h3>";
    echo "<ul>";
    echo "<li>0001 → POBLACION</li>";
    echo "<li>0005 → BACONG-MONTILLA</li>";
    echo "<li>0008 → BINUBUHAN</li>";
    echo "<li>0023 → TABUNAN</li>";
    echo "<li>And all other barangays with their proper names!</li>";
    echo "</ul>";
} else {
    echo "<p style='color: red;'>ERROR: Could not write to property_management.php file!</p>";
    echo "<p>Please check file permissions.</p>";
}
?>
