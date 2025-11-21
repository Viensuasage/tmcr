<?php
session_start();
require 'db_connect.php';
require 'includes/revision_integration.php';
require 'includes/realtime_integration.php';

// Get current page for sidebar highlighting
// Unified active detection for sidebar
if (!function_exists('sidebar_is_active')) {
    function sidebar_is_active(string $file): bool {
        $current = basename($_SERVER['PHP_SELF'] ?? '');
        $uri = $_SERVER['REQUEST_URI'] ?? '';
        return ($current === $file) || (strpos($uri, $file) !== false);
    }
}

// Create pending_revisions table if it doesn't exist
try {
    $create_table = $pdo->exec("
        CREATE TABLE IF NOT EXISTS pending_revisions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            owner_id INT NOT NULL,
            revision_reason TEXT NOT NULL,
            new_classification VARCHAR(100),
            new_property_kind VARCHAR(100),
            new_unit_value DECIMAL(15,2),
            new_owner_name VARCHAR(255),
            new_owner_address TEXT,
            new_owner_contact VARCHAR(100),
            property_photo VARCHAR(255),
            id_image VARCHAR(255),
            property_owner_id INT,
            status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (owner_id) REFERENCES owner(Owner_ID) ON DELETE CASCADE
        )
    ");
    
    // Add missing columns if they don't exist
    try {
        $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN id_image VARCHAR(255)");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
    }
    
    try {
        $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN property_owner_id INT");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
    }
    
    try {
        $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN upload_your_id VARCHAR(255)");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
    }
    
    try {
        $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN processed_at TIMESTAMP NULL");
    } catch (PDOException $e) {
        // Column might already exist, ignore error
    }
    
    // Update status ENUM to include 'cancelled' status for revisions
    try {
        $pdo->exec("ALTER TABLE pending_revisions MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'cancelled') DEFAULT 'pending'");
        error_log("Revision status ENUM updated to include 'cancelled' status");
    } catch (PDOException $e) {
        error_log("Revision status ENUM might already be updated: " . $e->getMessage());
    }
} catch (PDOException $e) {
    error_log("Error creating pending_revisions table: " . $e->getMessage());
}

// Debug: Log all POST data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    error_log("=== POST REQUEST RECEIVED ===");
    error_log("POST data: " . print_r($_POST, true));
}

// Handle approval/rejection actions
// NOTE: Admins can only APPROVE or REJECT revisions
// Only property owners can CANCEL their own revisions (in owner_revision_status.php)
if (isset($_POST['action']) && isset($_POST['revision_id'])) {
    $revision_id = (int)$_POST['revision_id'];
    $action = $_POST['action'];
    
    error_log("=== REVISION ACTION TRIGGERED ===");
    error_log("Action: " . $action);
    error_log("Revision ID: " . $revision_id);
    
    try {
        if ($action === 'approve') {
            error_log("Starting approval process for revision ID: " . $revision_id);
            
            // Ensure revision_history table exists
            try {
                $pdo->exec("CREATE TABLE IF NOT EXISTS `revision_history` (
                    `id` int(11) NOT NULL AUTO_INCREMENT,
                    `table_name` varchar(255) NOT NULL,
                    `record_id` int(11) NOT NULL,
                    `action_type` enum('CREATE','UPDATE','DELETE','RESTORE') NOT NULL,
                    `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
                    `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
                    `change_summary` text DEFAULT NULL,
                    `changed_by` int(11) DEFAULT NULL,
                    `changed_by_name` varchar(255) DEFAULT NULL,
                    `changed_at` timestamp NOT NULL DEFAULT current_timestamp(),
                    `reason` text DEFAULT NULL,
                    `is_current` tinyint(1) DEFAULT 1,
                    PRIMARY KEY (`id`),
                    KEY `idx_table_record` (`table_name`,`record_id`),
                    KEY `idx_changed_at` (`changed_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
                error_log("✓ revision_history table verified/created");
            } catch (PDOException $e) {
                error_log("Error creating/verifying revision_history table: " . $e->getMessage());
            }
            
            // Get the revision details with owner TDN and PIN
            $stmt = $pdo->prepare("
                SELECT pr.*, o.TDN, o.PIN 
                FROM pending_revisions pr
                LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                WHERE pr.id = ?
            ");
            $stmt->execute([$revision_id]);
            $revision = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // Debug: Log the TDN and PIN values
            error_log("=== REVISION APPROVAL DEBUG ===");
            error_log("Revision ID: " . $revision_id);
            if ($revision) {
                error_log("TDN from owner table: " . ($revision['TDN'] ?? 'NULL'));
                error_log("PIN from owner table: " . ($revision['PIN'] ?? 'NULL'));
                error_log("Owner ID: " . ($revision['owner_id'] ?? 'NULL'));
                error_log("Current status: " . ($revision['status'] ?? 'NULL'));
            } else {
                error_log("❌❌❌ REVISION NOT FOUND!");
                $_SESSION['error_message'] = "Revision ID $revision_id not found!";
                header("Location: pending_revisions.php");
                exit();
            }
            
            // Check if revision is already processed
            if ($revision['status'] !== 'pending') {
                error_log("⚠️ WARNING: Revision is already " . $revision['status']);
                $_SESSION['error_message'] = "Revision #$revision_id is already " . $revision['status'] . "!";
                header("Location: pending_revisions.php");
                exit();
            }
            
            error_log("✅ Revision found and is pending - proceeding with approval");
            error_log("================================");
            
            if ($revision) {
                // Get current data before making changes (for revision history)
                $current_property_data = null;
                $current_assessment_data = null;
                
                // Get current property data
                $property_stmt = $pdo->prepare("
                    SELECT p.*, o.Fname, o.Mname, o.Lname, o.TDN, o.PIN 
                    FROM property p 
                    LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID 
                    WHERE p.Owner_ID = ?
                ");
                $property_stmt->execute([$revision['owner_id']]);
                $current_property_data = $property_stmt->fetch(PDO::FETCH_ASSOC);
                
                // Log property data fetch result
                error_log("DEBUG: Fetching property for Owner ID: " . $revision['owner_id']);
                error_log("DEBUG: Property found: " . ($current_property_data ? 'YES (ID: ' . $current_property_data['Property_ID'] . ')' : 'NO'));
                
                // Capture owner row BEFORE any updates (for revision history)
                $owner_before_stmt = $pdo->prepare("SELECT * FROM owner WHERE Owner_ID = ?");
                $owner_before_stmt->execute([$revision['owner_id']]);
                $owner_before = $owner_before_stmt->fetch(PDO::FETCH_ASSOC);

                // Get current assessment data
                if ($current_property_data && isset($current_property_data['Property_ID'])) {
                    $assessment_stmt = $pdo->prepare("SELECT * FROM assessment WHERE Property_ID = ?");
                    $assessment_stmt->execute([$current_property_data['Property_ID']]);
                    $current_assessment_data = $assessment_stmt->fetch(PDO::FETCH_ASSOC);
                    error_log("DEBUG: Assessment found: " . ($current_assessment_data ? 'YES' : 'NO'));
                }
                
                // Start transaction for data consistency
                $pdo->beginTransaction();
                
                try {
                    // Prepare new data for revision tracking (will be populated after updates)
                    $new_property_data = $current_property_data ? $current_property_data : [];
                    $new_assessment_data = $current_assessment_data ? $current_assessment_data : [];
                    
                    // Update the property with new values - USE PIN TO TARGET SPECIFIC PROPERTY
                    $revision_pin = $revision['pin'] ?? null;
                    
                    error_log("=== PROPERTY UPDATE - CLASSIFICATION ===");
                    error_log("Revision PIN: " . ($revision_pin ?: 'EMPTY'));
                    error_log("Owner ID: " . $revision['owner_id']);
                    
                    if (!empty($revision['new_classification'])) {
                        if (!empty($revision_pin)) {
                            // Update only the specific property matching this PIN
                            error_log("TARGETED UPDATE: Updating ONLY property with PIN: " . $revision_pin);
                            $update_property = $pdo->prepare("UPDATE property SET Classification = ? WHERE Property_Identification_No = ? AND Owner_ID = ?");
                            $update_property->execute([$revision['new_classification'], $revision_pin, $revision['owner_id']]);
                            $affected_rows = $update_property->rowCount();
                            error_log("Properties updated (Classification): " . $affected_rows);
                            
                            // If no rows affected, try without Owner_ID constraint (property might be owned by different owner)
                            if($affected_rows == 0) {
                                error_log("No properties updated with Owner_ID constraint, trying without constraint...");
                                $update_property2 = $pdo->prepare("UPDATE property SET Classification = ? WHERE Property_Identification_No = ?");
                                $update_property2->execute([$revision['new_classification'], $revision_pin]);
                                $affected_rows2 = $update_property2->rowCount();
                                error_log("Properties updated (Classification, PIN-only): " . $affected_rows2);
                                $affected_rows = $affected_rows2;
                            }
                        } else {
                            // Fallback to all properties for this owner (if PIN not provided)
                            error_log("WARNING: NO PIN PROVIDED - Updating ALL properties for owner: " . $revision['owner_id']);
                            $update_property = $pdo->prepare("UPDATE property SET Classification = ? WHERE Owner_ID = ?");
                            $update_property->execute([$revision['new_classification'], $revision['owner_id']]);
                            $affected_rows = $update_property->rowCount();
                            error_log("Properties updated (Classification, all): " . $affected_rows);
                        }
                        $new_property_data['Classification'] = $revision['new_classification'];
                        
                        // Also update pending_registrations table if it exists
                        if (!empty($revision_pin)) {
                            $update_pending = $pdo->prepare("UPDATE pending_registrations SET classification = ? WHERE pin = ? AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending->execute([$revision['new_classification'], $revision_pin]);
                            error_log("Updated pending_registrations (Classification) for PIN: " . $revision_pin);
                        } else {
                            $update_pending = $pdo->prepare("UPDATE pending_registrations SET classification = ? WHERE CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT((SELECT TDN FROM owner WHERE Owner_ID = ?) USING utf8mb4) COLLATE utf8mb4_unicode_ci AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending->execute([$revision['new_classification'], $revision['owner_id']]);
                        }
                    }
                    
                    if (!empty($revision['new_property_kind'])) {
                        error_log("=== PROPERTY UPDATE - KIND ===");
                        if (!empty($revision_pin)) {
                            // Update only the specific property matching this PIN
                            error_log("TARGETED UPDATE: Updating ONLY property with PIN: " . $revision_pin);
                            $update_property_kind = $pdo->prepare("UPDATE property SET Kind_of_Property = ? WHERE Property_Identification_No = ? AND Owner_ID = ?");
                            $update_property_kind->execute([$revision['new_property_kind'], $revision_pin, $revision['owner_id']]);
                            $affected_rows = $update_property_kind->rowCount();
                            error_log("Properties updated (Kind): " . $affected_rows);
                            
                            // If no rows affected, try without Owner_ID constraint (property might be owned by different owner)
                            if($affected_rows == 0) {
                                error_log("No properties updated with Owner_ID constraint, trying without constraint...");
                                $update_property_kind2 = $pdo->prepare("UPDATE property SET Kind_of_Property = ? WHERE Property_Identification_No = ?");
                                $update_property_kind2->execute([$revision['new_property_kind'], $revision_pin]);
                                $affected_rows2 = $update_property_kind2->rowCount();
                                error_log("Properties updated (Kind, PIN-only): " . $affected_rows2);
                                $affected_rows = $affected_rows2;
                            }
                        } else {
                            // Fallback to all properties for this owner (if PIN not provided)
                            error_log("WARNING: NO PIN PROVIDED - Updating ALL properties for owner: " . $revision['owner_id']);
                            $update_property_kind = $pdo->prepare("UPDATE property SET Kind_of_Property = ? WHERE Owner_ID = ?");
                            $update_property_kind->execute([$revision['new_property_kind'], $revision['owner_id']]);
                            $affected_rows = $update_property_kind->rowCount();
                            error_log("Properties updated (Kind, all): " . $affected_rows);
                        }
                        $new_property_data['Kind_of_Property'] = $revision['new_property_kind'];
                        
                        // Also update pending_registrations table if it exists
                        if (!empty($revision_pin)) {
                            $update_pending_kind = $pdo->prepare("UPDATE pending_registrations SET kind_of_property = ? WHERE pin = ? AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_kind->execute([$revision['new_property_kind'], $revision_pin]);
                            error_log("Updated pending_registrations (Kind) for PIN: " . $revision_pin);
                        } else {
                            $update_pending_kind = $pdo->prepare("UPDATE pending_registrations SET kind_of_property = ? WHERE CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT((SELECT TDN FROM owner WHERE Owner_ID = ?) USING utf8mb4) COLLATE utf8mb4_unicode_ci AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_kind->execute([$revision['new_property_kind'], $revision['owner_id']]);
                        }
                    }
                    
                    // Update owner information if provided
                    // IMPORTANT: Only update the SPECIFIC property matching the PIN, not all properties
                    if (!empty($revision['new_owner_name'])) {
                        error_log("=== OWNERSHIP CHANGE - PIN-SPECIFIC UPDATE ===");
                        error_log("Revision PIN: " . ($revision_pin ?: 'EMPTY'));
                        
                        // Parse the name (assuming format: "Last, First Middle")
                        $name_parts = explode(',', $revision['new_owner_name'], 2);
                        if (count($name_parts) == 2) {
                            $lname = trim($name_parts[0]);
                            $fname_mname = trim($name_parts[1]);
                            $fname_mname_parts = explode(' ', $fname_mname, 2);
                            $fname = trim($fname_mname_parts[0]);
                            $mname = isset($fname_mname_parts[1]) ? trim($fname_mname_parts[1]) : '';

                            // Construct address from address selector data if available
                            $possibleAddress = $revision['new_owner_address'] ?? '';
                            if (!empty($revision['street_address']) || !empty($revision['barangay_text']) || 
                                !empty($revision['city_text']) || !empty($revision['province_text']) || 
                                !empty($revision['region_text'])) {
                                
                                $address_parts = [];
                                
                                // Add street address if provided
                                if (!empty($revision['street_address'])) {
                                    $address_parts[] = $revision['street_address'];
                                }
                                
                                // Add barangay if provided
                                if (!empty($revision['barangay_text'])) {
                                    $address_parts[] = $revision['barangay_text'];
                                }
                                
                                // Add city if provided
                                if (!empty($revision['city_text'])) {
                                    $address_parts[] = $revision['city_text'];
                                } else {
                                    $address_parts[] = 'Bago City'; // Default city
                                }
                                
                                // Add province if provided
                                if (!empty($revision['province_text'])) {
                                    $address_parts[] = $revision['province_text'];
                                } else {
                                    $address_parts[] = 'Negros Occidental'; // Default province
                                }
                                
                                // Add region if provided
                                if (!empty($revision['region_text'])) {
                                    $address_parts[] = $revision['region_text'];
                                }
                                
                                $possibleAddress = implode(', ', $address_parts);
                                error_log("Constructed address from address selector for ownership change: " . $possibleAddress);
                            }
                            
                            $possibleContact = $revision['new_owner_contact'] ?? '';
                            
                            // Try to find an existing owner with the same details (case-insensitive)
                            $find_existing = $pdo->prepare("SELECT Owner_ID FROM owner 
                                WHERE UPPER(CONVERT(Lname USING utf8mb4) COLLATE utf8mb4_unicode_ci) = UPPER(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci) 
                                AND UPPER(CONVERT(Fname USING utf8mb4) COLLATE utf8mb4_unicode_ci) = UPPER(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci) 
                                AND UPPER(CONVERT(COALESCE(Mname,'') USING utf8mb4) COLLATE utf8mb4_unicode_ci) = UPPER(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci)
                                AND (
                                    (LENGTH(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci) > 0 AND CONVERT(Contact USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci) OR 
                                    (LENGTH(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci) > 0 AND UPPER(CONVERT(COALESCE(Address,'') USING utf8mb4) COLLATE utf8mb4_unicode_ci) = UPPER(CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci))
                                )
                                LIMIT 1");
                            $find_existing->execute([$lname, $fname, $mname, $possibleContact, $possibleContact, $possibleAddress, $possibleAddress]);
                            $existing = $find_existing->fetch(PDO::FETCH_ASSOC);

                            if ($existing && (int)$existing['Owner_ID'] !== (int)$revision['owner_id']) {
                                // Owner with new name already exists - reassign ONLY the specific property
                                $oldOwnerId = (int)$revision['owner_id'];
                                $newOwnerId = (int)$existing['Owner_ID'];
                                
                                error_log("✅ Found existing owner ID: " . $newOwnerId . " with matching name");
                                
                                if (!empty($revision_pin)) {
                                    // Transfer ONLY the property with this specific PIN
                                    error_log("TARGETED OWNERSHIP TRANSFER: Moving property with PIN " . $revision_pin . " from Owner ID " . $oldOwnerId . " to Owner ID " . $newOwnerId);
                                    $reassign_props = $pdo->prepare("UPDATE property SET Owner_ID = ? WHERE Property_Identification_No = ? AND Owner_ID = ?");
                                    $reassign_props->execute([$newOwnerId, $revision_pin, $oldOwnerId]);
                                    $affected_rows = $reassign_props->rowCount();
                                    error_log("Properties transferred (PIN-specific): " . $affected_rows);
                                    
                                    // If no rows affected, try without Owner_ID constraint (property might be owned by different owner)
                                    if($affected_rows == 0) {
                                        error_log("No properties transferred with Owner_ID constraint, trying without constraint...");
                                        $reassign_props2 = $pdo->prepare("UPDATE property SET Owner_ID = ? WHERE Property_Identification_No = ?");
                                        $reassign_props2->execute([$newOwnerId, $revision_pin]);
                                        $affected_rows2 = $reassign_props2->rowCount();
                                        error_log("Properties transferred (PIN-only): " . $affected_rows2);
                                        $affected_rows = $affected_rows2;
                                    }
                                    
                                    // Also update pending_registrations for this specific PIN
                                    $update_pending = $pdo->prepare("UPDATE pending_registrations SET lname = ?, fname = ?, mname = ? WHERE pin = ? AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                                    $update_pending->execute([$lname, $fname, $mname, $revision_pin]);
                                    error_log("Updated pending_registrations for PIN: " . $revision_pin);
                                } else {
                                    // Fallback: if no PIN, transfer all properties (old behavior)
                                    error_log("WARNING: NO PIN - Transferring ALL properties from Owner ID " . $oldOwnerId . " to Owner ID " . $newOwnerId);
                                    $reassign_props = $pdo->prepare("UPDATE property SET Owner_ID = ? WHERE Owner_ID = ?");
                                    $reassign_props->execute([$newOwnerId, $oldOwnerId]);
                                }

                                // Update local variables to reflect new owner for downstream updates
                                $revision['owner_id'] = $newOwnerId;

                                // Refresh current owner data reference
                                $owner_stmt = $pdo->prepare("SELECT * FROM owner WHERE Owner_ID = ?");
                                $owner_stmt->execute([$revision['owner_id']]);
                                $current_owner_data = $owner_stmt->fetch(PDO::FETCH_ASSOC);

                                // Update contact/address on the matched owner if provided
                                if (!empty($possibleContact)) {
                                    $updContact = $pdo->prepare("UPDATE owner SET Contact = ? WHERE Owner_ID = ?");
                                    $updContact->execute([$possibleContact, $newOwnerId]);
                                }
                                if (!empty($possibleAddress)) {
                                    $updAddr = $pdo->prepare("UPDATE owner SET Address = ? WHERE Owner_ID = ?");
                                    $updAddr->execute([$possibleAddress, $newOwnerId]);
                                }

                                // Clean up: remove the original owner row ONLY if it no longer owns ANY property
                                $cnt = $pdo->prepare("SELECT COUNT(*) AS c FROM property WHERE Owner_ID = ?");
                                $cnt->execute([$oldOwnerId]);
                                $num = (int)$cnt->fetchColumn();
                                error_log("Old owner ID " . $oldOwnerId . " still owns " . $num . " properties");
                                if ($num === 0) {
                                    $del = $pdo->prepare("DELETE FROM owner WHERE Owner_ID = ?");
                                    $del->execute([$oldOwnerId]);
                                    error_log("✅ Deleted old owner record (no remaining properties)");
                                } else {
                                    error_log("✅ Kept old owner record (still owns " . $num . " other properties)");
                                }
                            } else {
                                // No existing owner matched - CREATE A NEW OWNER for this property
                                error_log("⚠️ No existing owner found with new name - Creating new owner record");
                                
                                // Get the old owner's TDN and other details for the new owner
                                $old_owner_stmt = $pdo->prepare("SELECT TDN, PIN, Contact, Address FROM owner WHERE Owner_ID = ?");
                                $old_owner_stmt->execute([$revision['owner_id']]);
                                $old_owner_data = $old_owner_stmt->fetch(PDO::FETCH_ASSOC);
                                
                                // Generate new TDN for the new owner (or use a variant)
                                $new_tdn = $old_owner_data['TDN'] ?? 'TDN-' . time();
                                $new_contact = !empty($possibleContact) ? $possibleContact : ($old_owner_data['Contact'] ?? '');
                                $new_address = !empty($possibleAddress) ? $possibleAddress : ($old_owner_data['Address'] ?? '');
                                
                                // Create new owner record
                                $create_owner = $pdo->prepare("INSERT INTO owner (Lname, Fname, Mname, TDN, PIN, Contact, Address) VALUES (?, ?, ?, ?, ?, ?, ?)");
                                $create_owner->execute([$lname, $fname, $mname, $new_tdn, $revision_pin, $new_contact, $new_address]);
                                $newOwnerId = $pdo->lastInsertId();
                                error_log("✅ Created new owner record with ID: " . $newOwnerId);
                                
                                // Transfer ONLY the specific property with the matching PIN to the new owner
                                if (!empty($revision_pin)) {
                                    error_log("TARGETED OWNERSHIP TRANSFER: Moving property with PIN " . $revision_pin . " to new Owner ID " . $newOwnerId);
                                    $transfer_property = $pdo->prepare("UPDATE property SET Owner_ID = ? WHERE Property_Identification_No = ? AND Owner_ID = ?");
                                    $transfer_property->execute([$newOwnerId, $revision_pin, $revision['owner_id']]);
                                    $affected_rows = $transfer_property->rowCount();
                                    error_log("Properties transferred (PIN-specific): " . $affected_rows);
                                    
                                    // If no rows affected, try without Owner_ID constraint (property might be owned by different owner)
                                    if($affected_rows == 0) {
                                        error_log("No properties transferred with Owner_ID constraint, trying without constraint...");
                                        $transfer_property2 = $pdo->prepare("UPDATE property SET Owner_ID = ? WHERE Property_Identification_No = ?");
                                        $transfer_property2->execute([$newOwnerId, $revision_pin]);
                                        $affected_rows2 = $transfer_property2->rowCount();
                                        error_log("Properties transferred (PIN-only): " . $affected_rows2);
                                        $affected_rows = $affected_rows2;
                                    }
                                    
                                    // Also create/update pending_registrations for this new owner
                                    $update_pending = $pdo->prepare("UPDATE pending_registrations SET lname = ?, fname = ?, mname = ?, email = ?, address = ? WHERE pin = ? AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                                    $update_pending->execute([$lname, $fname, $mname, $new_contact, $new_address, $revision_pin]);
                                    error_log("Updated pending_registrations for new owner with PIN: " . $revision_pin);
                                } else {
                                    error_log("⚠️ WARNING: NO PIN PROVIDED - Cannot perform targeted property transfer");
                                }
                                
                                // Update revision to point to new owner
                                $revision['owner_id'] = $newOwnerId;
                                
                                // Note: We do NOT delete the old owner because they still own other properties
                                error_log("✅ Old owner record preserved (may still own other properties)");
                            }
                        }
                    }
                    // Update owner address if provided (and not handled above in ownership change)
                    // Note: If ownership was changed, the address was already set on the new owner
                    if (!empty($revision['new_owner_address']) && empty($revision['new_owner_name'])) {
                        error_log("=== UPDATING ADDRESS (No ownership change) ===");
                        
                        // Construct address from address selector data if available
                        $final_address = $revision['new_owner_address'];
                        if (!empty($revision['street_address']) || !empty($revision['barangay_text']) || 
                            !empty($revision['city_text']) || !empty($revision['province_text']) || 
                            !empty($revision['region_text'])) {
                            
                            $address_parts = [];
                            
                            // Add street address if provided
                            if (!empty($revision['street_address'])) {
                                $address_parts[] = $revision['street_address'];
                            }
                            
                            // Add barangay if provided
                            if (!empty($revision['barangay_text'])) {
                                $address_parts[] = $revision['barangay_text'];
                            }
                            
                            // Add city if provided
                            if (!empty($revision['city_text'])) {
                                $address_parts[] = $revision['city_text'];
                            } else {
                                $address_parts[] = 'Bago City'; // Default city
                            }
                            
                            // Add province if provided
                            if (!empty($revision['province_text'])) {
                                $address_parts[] = $revision['province_text'];
                            } else {
                                $address_parts[] = 'Negros Occidental'; // Default province
                            }
                            
                            // Add region if provided
                            if (!empty($revision['region_text'])) {
                                $address_parts[] = $revision['region_text'];
                            }
                            
                            $final_address = implode(', ', $address_parts);
                            error_log("Constructed address from address selector: " . $final_address);
                        }
                        
                        $updAddr = $pdo->prepare("UPDATE owner SET Address = ? WHERE Owner_ID = ?");
                        $updAddr->execute([$final_address, $revision['owner_id']]);
                        
                        // Also update pending_registrations table for this specific PIN
                        if (!empty($revision_pin)) {
                            $update_pending_addr = $pdo->prepare("UPDATE pending_registrations SET address = ?, region_text = ?, province_text = ?, city_text = ?, barangay_text = ?, street_address = ? WHERE pin = ? AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_addr->execute([
                                $final_address, 
                                $revision['region_text'] ?? null,
                                $revision['province_text'] ?? null,
                                $revision['city_text'] ?? null,
                                $revision['barangay_text'] ?? null,
                                $revision['street_address'] ?? null,
                                $revision_pin
                            ]);
                            error_log("Updated pending_registrations address for PIN: " . $revision_pin);
                        } else {
                            $update_pending_addr = $pdo->prepare("UPDATE pending_registrations SET address = ?, region_text = ?, province_text = ?, city_text = ?, barangay_text = ?, street_address = ? WHERE CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT((SELECT TDN FROM owner WHERE Owner_ID = ?) USING utf8mb4) COLLATE utf8mb4_unicode_ci AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_addr->execute([
                                $final_address,
                                $revision['region_text'] ?? null,
                                $revision['province_text'] ?? null,
                                $revision['city_text'] ?? null,
                                $revision['barangay_text'] ?? null,
                                $revision['street_address'] ?? null,
                                $revision['owner_id']
                            ]);
                        }
                    }
                    
                    // Update owner contact if provided (and not handled above in ownership change)
                    // Note: If ownership was changed, the contact was already set on the new owner
                    if (!empty($revision['new_owner_contact']) && empty($revision['new_owner_name'])) {
                        error_log("=== UPDATING CONTACT (No ownership change) ===");
                        $update_owner_contact = $pdo->prepare("UPDATE owner SET Contact = ? WHERE Owner_ID = ?");
                        $update_owner_contact->execute([$revision['new_owner_contact'], $revision['owner_id']]);
                        
                        // Also update pending_registrations table for this specific PIN
                        if (!empty($revision_pin)) {
                            $update_pending_contact = $pdo->prepare("UPDATE pending_registrations SET email = ? WHERE pin = ? AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_contact->execute([$revision['new_owner_contact'], $revision_pin]);
                            error_log("Updated pending_registrations contact for PIN: " . $revision_pin);
                        } else {
                            $update_pending_contact = $pdo->prepare("UPDATE pending_registrations SET email = ? WHERE CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT((SELECT TDN FROM owner WHERE Owner_ID = ?) USING utf8mb4) COLLATE utf8mb4_unicode_ci AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_contact->execute([$revision['new_owner_contact'], $revision['owner_id']]);
                        }
                    }
                    
                    if (!empty($revision['new_unit_value'])) {
                        error_log("=== PROPERTY UPDATE - UNIT VALUE ===");
                        if (!empty($revision_pin)) {
                            // Update only the assessment for the specific property matching this PIN
                            error_log("TARGETED UPDATE: Updating ONLY assessment for property with PIN: " . $revision_pin);
                            $update_assessment = $pdo->prepare("UPDATE assessment SET unit_value = ? WHERE Property_ID = (SELECT Property_ID FROM property WHERE Property_Identification_No = ? AND Owner_ID = ? LIMIT 1)");
                            $update_assessment->execute([$revision['new_unit_value'], $revision_pin, $revision['owner_id']]);
                            $affected_rows = $update_assessment->rowCount();
                            error_log("Assessments updated (Unit Value): " . $affected_rows);
                            
                            // If no rows affected, try without Owner_ID constraint (property might be owned by different owner)
                            if($affected_rows == 0) {
                                error_log("No assessments updated with Owner_ID constraint, trying without constraint...");
                                $update_assessment2 = $pdo->prepare("UPDATE assessment SET unit_value = ? WHERE Property_ID = (SELECT Property_ID FROM property WHERE Property_Identification_No = ? LIMIT 1)");
                                $update_assessment2->execute([$revision['new_unit_value'], $revision_pin]);
                                $affected_rows2 = $update_assessment2->rowCount();
                                error_log("Assessments updated (Unit Value, PIN-only): " . $affected_rows2);
                                
                                // If still no rows affected, create new assessment
                                if($affected_rows2 == 0) {
                                    error_log("No existing assessment found, creating new assessment...");
                                    $property_id_stmt = $pdo->prepare("SELECT Property_ID FROM property WHERE Property_Identification_No = ? LIMIT 1");
                                    $property_id_stmt->execute([$revision_pin]);
                                    $property_id = $property_id_stmt->fetch(PDO::FETCH_ASSOC)['Property_ID'];
                                    
                                    if($property_id) {
                                        $next_id_stmt = $pdo->query("SELECT COALESCE(MAX(id), 0) + 1 as next_id FROM assessment");
                                        $next_id = $next_id_stmt->fetch(PDO::FETCH_ASSOC)['next_id'];
                                        
                                        $insert_assessment = $pdo->prepare("
                                            INSERT INTO assessment (id, Property_ID, unit_value, Assessment_Value, Kind, Class, Actual_Use, Area, Base_Market, Adjusted_Market_Value, Assessment_Level, tax_rate, tax_amount, Effectivity_Date)
                                            VALUES (?, ?, ?, ?, 'Building', 'Commercial', 'Residential', 100, 1000000, 1000000, 0.1, 100000, 100000, NOW())
                                        ");
                                        $insert_result = $insert_assessment->execute([
                                            $next_id,
                                            $property_id, 
                                            $revision['new_unit_value'], 
                                            $revision['new_unit_value']
                                        ]);
                                        $affected_rows2 = $insert_assessment->rowCount();
                                        error_log("New assessment created: " . ($insert_result ? 'SUCCESS' : 'FAILED') . " | Rows affected: " . $affected_rows2);
                                    }
                                }
                                $affected_rows = $affected_rows2;
                            }
                        } else {
                            // Fallback to first property for this owner (if PIN not provided)
                            error_log("WARNING: NO PIN PROVIDED - Updating assessment for first property of owner: " . $revision['owner_id']);
                            $update_assessment = $pdo->prepare("UPDATE assessment SET unit_value = ? WHERE Property_ID = (SELECT Property_ID FROM property WHERE Owner_ID = ? LIMIT 1)");
                            $update_assessment->execute([$revision['new_unit_value'], $revision['owner_id']]);
                            $affected_rows = $update_assessment->rowCount();
                            error_log("Assessments updated (Unit Value, first property): " . $affected_rows);
                        }
                        if ($new_assessment_data) {
                            $new_assessment_data['unit_value'] = $revision['new_unit_value'];
                        }
                        
                        // Also update pending_registrations table if it exists
                        if (!empty($revision_pin)) {
                            $update_pending_unit = $pdo->prepare("UPDATE pending_registrations SET unit_value = ? WHERE pin = ? AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_unit->execute([$revision['new_unit_value'], $revision_pin]);
                            error_log("Updated pending_registrations (Unit Value) for PIN: " . $revision_pin);
                        } else {
                            $update_pending_unit = $pdo->prepare("UPDATE pending_registrations SET unit_value = ? WHERE CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT((SELECT TDN FROM owner WHERE Owner_ID = ?) USING utf8mb4) COLLATE utf8mb4_unicode_ci AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci");
                            $update_pending_unit->execute([$revision['new_unit_value'], $revision['owner_id']]);
                        }
                    }
                    
                    // Handle co-owner information if provided
                    if (!empty($revision['new_coowner_data'])) {
                        $coowner_data = json_decode($revision['new_coowner_data'], true);
                        if ($coowner_data && !empty($coowner_data['lastname']) && !empty($coowner_data['firstname'])) {
                            // Get owner TDN first
                            $owner_stmt = $pdo->prepare("SELECT TDN FROM owner WHERE Owner_ID = ?");
                            $owner_stmt->execute([$revision['owner_id']]);
                            $owner = $owner_stmt->fetch(PDO::FETCH_ASSOC);
                            $owner_tdn = $owner ? $owner['TDN'] : null;
                            
                            error_log("Looking for pending registration for owner ID: " . $revision['owner_id'] . ", TDN: " . $owner_tdn);
                            
                            // Try to find pending_registration by TDN first
                            $pending_reg = null;
                            if ($owner_tdn) {
                                $pending_reg_stmt = $pdo->prepare("
                                    SELECT id FROM pending_registrations 
                                    WHERE CONVERT(tdn USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT(? USING utf8mb4) COLLATE utf8mb4_unicode_ci 
                                    AND CONVERT(status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci
                                    LIMIT 1
                                ");
                                $pending_reg_stmt->execute([$owner_tdn]);
                                $pending_reg = $pending_reg_stmt->fetch(PDO::FETCH_ASSOC);
                            }
                            
                            // If no pending_registration found by TDN, create one for this owner
                            if (!$pending_reg) {
                                error_log("No pending_registration found for TDN: " . $owner_tdn . ", creating new one");
                                
                                // Get owner details
                                $owner_details = $pdo->prepare("SELECT * FROM owner WHERE Owner_ID = ?");
                                $owner_details->execute([$revision['owner_id']]);
                                $owner_data = $owner_details->fetch(PDO::FETCH_ASSOC);
                                
                                // Get property details
                                $property_stmt = $pdo->prepare("SELECT * FROM property WHERE Owner_ID = ? LIMIT 1");
                                $property_stmt->execute([$revision['owner_id']]);
                                $property_data = $property_stmt->fetch(PDO::FETCH_ASSOC);
                                
                                if ($owner_data && $property_data) {
                                    // Create a new pending_registration record
                                    $create_pr = $pdo->prepare("
                                        INSERT INTO pending_registrations 
                                        (tdn, pin, fname, lname, mname, address, email, street_address, barangay, 
                                         classification, kind_of_property, area, unit_value, total_land_value, status) 
                                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'approved')
                                    ");
                                    
                                    $result = $create_pr->execute([
                                        $owner_tdn,
                                        $property_data['PIN'] ?? '',
                                        $owner_data['Fname'],
                                        $owner_data['Lname'], 
                                        $owner_data['Mname'] ?? '',
                                        $owner_data['Address'] ?? '',
                                        $owner_data['Contact'] ?? '',
                                        $property_data['Street_Address'] ?? '',
                                        $property_data['Barangay'] ?? '',
                                        $property_data['Classification'] ?? '',
                                        $property_data['Kind_of_Property'] ?? '',
                                        $property_data['Area'] ?? 0,
                                        $property_data['Unit_Value'] ?? 0,
                                        $property_data['Unit_Value'] ?? 0
                                    ]);
                                    
                                    if ($result) {
                                        $new_pr_id = $pdo->lastInsertId();
                                        error_log("✅ Created new pending_registration ID: " . $new_pr_id);
                                        $pending_reg = ['id' => $new_pr_id];
                                    } else {
                                        error_log("❌ Failed to create pending_registration: " . print_r($create_pr->errorInfo(), true));
                                    }
                                }
                            } else {
                                error_log("✅ Found existing pending_registration ID: " . $pending_reg['id']);
                            }
                            
                            // Now insert co-owner if we have a pending_registration
                            if ($pending_reg) {
                                // Check if co-owner already exists for this registration
                                $coowner_check = $pdo->prepare("
                                    SELECT id FROM co_owners 
                                    WHERE registration_id = ? AND lname = ? AND fname = ?
                                ");
                                $coowner_check->execute([
                                    $pending_reg['id'],
                                    $coowner_data['lastname'],
                                    $coowner_data['firstname']
                                ]);
                                $existing_coowner = $coowner_check->fetch(PDO::FETCH_ASSOC);
                                
                                if (!$existing_coowner) {
                                    // Insert co-owner into co_owners table
                                    $insert_coowner = $pdo->prepare("
                                        INSERT INTO co_owners (registration_id, lname, fname, mname, address, contact) 
                                        VALUES (?, ?, ?, ?, ?, ?)
                                    ");
                                    $result = $insert_coowner->execute([
                                        $pending_reg['id'],
                                        $coowner_data['lastname'],
                                        $coowner_data['firstname'],
                                        $coowner_data['middlename'] ?? '',
                                        $coowner_data['address'] ?? '',
                                        $coowner_data['contact'] ?? ''
                                    ]);
                                    
                                    if ($result) {
                                        error_log("✅ Created new co-owner for registration ID: " . $pending_reg['id'] . " - " . $coowner_data['lastname'] . ", " . $coowner_data['firstname']);
                                    } else {
                                        error_log("❌ Failed to create co-owner: " . print_r($insert_coowner->errorInfo(), true));
                                    }
                                } else {
                                    error_log("Co-owner already exists for registration ID: " . $pending_reg['id']);
                                }
                            } else {
                                error_log("❌ Could not create or find pending_registration for owner ID: " . $revision['owner_id']);
                            }
                        }
                    }
                    
                    // FETCH the updated property data AFTER all changes
                    // Try to get property by PIN first (most reliable)
                    $updated_property_data = null;
                    if (!empty($revision_pin)) {
                        $updated_property_stmt = $pdo->prepare("
                            SELECT p.*, o.Fname, o.Mname, o.Lname, o.TDN, o.PIN 
                            FROM property p 
                            LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID 
                            WHERE p.Property_Identification_No = ?
                        ");
                        $updated_property_stmt->execute([$revision_pin]);
                        $updated_property_data = $updated_property_stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    
                    // Fallback to Owner_ID if PIN lookup failed
                    if (!$updated_property_data) {
                        $updated_property_stmt = $pdo->prepare("
                            SELECT p.*, o.Fname, o.Mname, o.Lname, o.TDN, o.PIN 
                            FROM property p 
                            LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID 
                            WHERE p.Owner_ID = ?
                            LIMIT 1
                        ");
                        $updated_property_stmt->execute([$revision['owner_id']]);
                        $updated_property_data = $updated_property_stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    
                    // FETCH the updated assessment data AFTER all changes
                    $updated_assessment_data = null;
                    if ($updated_property_data && isset($updated_property_data['Property_ID']) && $updated_property_data['Property_ID'] > 0) {
                        $updated_assessment_stmt = $pdo->prepare("SELECT * FROM assessment WHERE Property_ID = ?");
                        $updated_assessment_stmt->execute([$updated_property_data['Property_ID']]);
                        $updated_assessment_data = $updated_assessment_stmt->fetch(PDO::FETCH_ASSOC);
                    }
                    
                    // Track the revision in revision history
                    $change_summary = "Property revision approved: " . $revision['revision_reason'];
                    
                    error_log("=== TRACKING REVISION APPROVAL ===");
                    error_log("Change summary: " . $change_summary);
                    error_log("Revision PIN: " . ($revision_pin ?? 'NULL'));
                    error_log("Current property exists: " . ($current_property_data ? 'YES' : 'NO'));
                    error_log("Updated property exists: " . ($updated_property_data ? 'YES' : 'NO'));
                    
                    // Track property changes using the actual Property_ID from the updated property data
                    // OR fallback to direct insert if Property_ID is not valid
                    error_log("About to track revision...");
                    error_log("Updated property data exists: " . ($updated_property_data ? 'YES' : 'NO'));
                    if ($updated_property_data) {
                        error_log("Property_ID in data: " . (isset($updated_property_data['Property_ID']) ? $updated_property_data['Property_ID'] : 'NOT SET'));
                    }
                    
                    // Always create a revision history entry - use direct insert for reliability
                    try {
                        $userId = $_SESSION['user_id'] ?? null;
                        $userName = $_SESSION['full_name'] ?? $_SESSION['name'] ?? 'Admin';
                        
                        // Determine the record_id to use
                        $record_id_to_use = ($updated_property_data && isset($updated_property_data['Property_ID']) && $updated_property_data['Property_ID'] > 0) 
                            ? $updated_property_data['Property_ID'] 
                            : $revision['owner_id'];
                        
                        $table_name_to_use = ($updated_property_data && isset($updated_property_data['Property_ID']) && $updated_property_data['Property_ID'] > 0) 
                            ? 'property' 
                            : 'owner';
                        
                        error_log("Creating revision history entry...");
                        error_log("Table: " . $table_name_to_use);
                        error_log("Record ID: " . $record_id_to_use);
                        
                        $revision_insert = $pdo->prepare("
                            INSERT INTO revision_history 
                            (table_name, record_id, action_type, old_data, new_data, change_summary, 
                             changed_by, changed_by_name, reason, is_current)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                        ");
                        
                        $old_data_json = $current_property_data ? json_encode($current_property_data) : null;
                        $new_data_json = $updated_property_data ? json_encode($updated_property_data) : json_encode([
                            'revision_id' => $revision_id,
                            'owner_id' => $revision['owner_id'],
                            'revision_reason' => $revision['revision_reason'],
                            'new_classification' => $revision['new_classification'],
                            'new_property_kind' => $revision['new_property_kind'],
                            'new_unit_value' => $revision['new_unit_value'],
                            'new_owner_name' => $revision['new_owner_name']
                        ]);
                        
                        $revision_result = $revision_insert->execute([
                            $table_name_to_use,
                            $record_id_to_use,
                            'UPDATE',
                            $old_data_json,
                            $new_data_json,
                            $change_summary,
                            $userId,
                            $userName,
                            $revision['revision_reason'],
                            1
                        ]);
                        
                        if ($revision_result) {
                            $inserted_id = $pdo->lastInsertId();
                            error_log("✅✅✅ SUCCESS! Revision history entry created with ID: " . $inserted_id);
                        } else {
                            error_log("❌ Revision insert returned false");
                            error_log("Error info: " . print_r($revision_insert->errorInfo(), true));
                        }
                    } catch (PDOException $e) {
                        error_log("❌❌❌ FAILED to create revision history entry");
                        error_log("Error: " . $e->getMessage());
                        error_log("Error Code: " . $e->getCode());
                        error_log("Error Info: " . print_r($e->errorInfo, true));
                    }
                    
                    error_log("=== END TRACKING REVISION APPROVAL ===");
                    
                    // Mark revision as approved - CRITICAL STEP
                    error_log("=== UPDATING REVISION STATUS ===");
                    error_log("Revision ID to update: " . $revision_id);
                    error_log("Current status in memory: " . ($revision['status'] ?? 'UNKNOWN'));
                    
                    $update_status = $pdo->prepare("UPDATE pending_revisions SET status = 'approved', processed_at = NOW() WHERE id = ?");
                    $update_status_result = $update_status->execute([$revision_id]);
                    $rows_affected = $update_status->rowCount();
                    
                    error_log("Status update executed: " . ($update_status_result ? 'TRUE' : 'FALSE'));
                    error_log("Rows affected by status update: " . $rows_affected);
                    
                    if ($rows_affected === 0) {
                        error_log("❌❌❌ WARNING: Status update affected 0 rows!");
                        error_log("This might mean the revision was already processed or doesn't exist");
                        
                        // Check current status in database
                        $check_status = $pdo->prepare("SELECT id, status FROM pending_revisions WHERE id = ?");
                        $check_status->execute([$revision_id]);
                        $current_record = $check_status->fetch(PDO::FETCH_ASSOC);
                        if ($current_record) {
                            error_log("Current record in DB - ID: " . $current_record['id'] . ", Status: " . $current_record['status']);
                        } else {
                            error_log("❌ Record not found in database!");
                        }
                    } else {
                        error_log("✅ Status successfully updated to 'approved' for revision ID: " . $revision_id);
                    }
                    
                    // Set session flag to notify owner properties system
                    $_SESSION['property_updated'] = true;
                    
                    // Create notification for property owner if they have an account
                    if (!empty($revision['property_owner_id'])) {
                        $notif_title = "Property Revision Approved";
                        $notif_message = "Your property revision request (TDN: " . ($revision['TDN'] ?: 'N/A') . ", PIN: " . ($revision['PIN'] ?: 'N/A') . ") has been approved and the changes have been applied.";
                        $notif_type = "success";
                        
                        // Check if notification already exists to prevent duplicates
                        $check_notif = $pdo->prepare("SELECT id FROM owner_notifications WHERE owner_id = ? AND reference_type = 'property_revision' AND reference_id = ?");
                        $check_notif->execute([$revision['property_owner_id'], $revision_id]);
                        
                        if (!$check_notif->fetch()) {
                            $notif_stmt = $pdo->prepare("INSERT INTO owner_notifications 
                                (owner_id, type, title, message, reference_type, reference_id, created_at) 
                                VALUES (?, ?, ?, ?, 'property_revision', ?, NOW())");
                            $notif_stmt->execute([
                                $revision['property_owner_id'],
                                $notif_type,
                                $notif_title,
                                $notif_message,
                                $revision_id
                            ]);
                        }
                    }
                    
                    // Verify the status was actually updated before committing
                    $verify_status = $pdo->prepare("SELECT status, processed_at FROM pending_revisions WHERE id = ?");
                    $verify_status->execute([$revision_id]);
                    $verified = $verify_status->fetch(PDO::FETCH_ASSOC);
                    error_log("=== PRE-COMMIT VERIFICATION ===");
                    error_log("Verified status: " . ($verified['status'] ?? 'NULL'));
                    error_log("Verified processed_at: " . ($verified['processed_at'] ?? 'NULL'));
                    
                    // Commit transaction
                    $pdo->commit();
                    error_log("✅✅✅ Transaction committed successfully for revision ID: " . $revision_id);
                    
                    // Post-commit verification
                    $post_verify = $pdo->prepare("SELECT status, processed_at FROM pending_revisions WHERE id = ?");
                    $post_verify->execute([$revision_id]);
                    $post_verified = $post_verify->fetch(PDO::FETCH_ASSOC);
                    error_log("=== POST-COMMIT VERIFICATION ===");
                    error_log("Post-commit status: " . ($post_verified['status'] ?? 'NULL'));
                    error_log("Post-commit processed_at: " . ($post_verified['processed_at'] ?? 'NULL'));
                    
                    // Trigger real-time update notification
                    triggerRevisionApprovedUpdate([
                        'revision_id' => $revision_id,
                        'owner_id' => $revision['owner_id'],
                        'property_owner_id' => $revision['property_owner_id'],
                        'tdn' => $revision['TDN'],
                        'pin' => $revision['PIN'],
                        'changes' => [
                            'classification' => $revision['new_classification'],
                            'property_kind' => $revision['new_property_kind'],
                            'unit_value' => $revision['new_unit_value'],
                            'owner_name' => $revision['new_owner_name'],
                            'owner_address' => $revision['new_owner_address'],
                            'owner_contact' => $revision['new_owner_contact']
                        ]
                    ]);
                    
                    // Store success message in session and redirect
                    $pin_info = !empty($revision_pin) ? " for property with PIN: " . $revision_pin : "";
                    $_SESSION['success_message'] = "Revision approved and applied successfully{$pin_info}! Changes have been tracked in revision history.";
                    error_log("Redirecting to pending_revisions.php after successful approval");
                    error_log("=== REVISION APPROVAL COMPLETE ===");
                    error_log("Only the specific property" . ($revision_pin ? " with PIN {$revision_pin}" : "") . " was updated");
                    
                    // Add cache-busting parameters to force fresh page load
                    $redirect_url = "pending_revisions.php?approved=" . $revision_id . "&t=" . time();
                    header("Location: $redirect_url");
                    exit();
                    
                } catch (Exception $e) {
                    // Rollback transaction on error
                    $pdo->rollback();
                    throw $e;
                }
            }
        } elseif ($action === 'reject') {
            // Get revision details for tracking with owner TDN and PIN
            $stmt = $pdo->prepare("
                SELECT pr.*, o.TDN, o.PIN 
                FROM pending_revisions pr
                LEFT JOIN owner o ON pr.owner_id = o.Owner_ID
                WHERE pr.id = ?
            ");
            $stmt->execute([$revision_id]);
            $revision = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$revision) {
                $_SESSION['error_message'] = "Revision ID $revision_id not found!";
                header("Location: pending_revisions.php");
                exit();
            }
            
            if ($revision['status'] !== 'pending') {
                $_SESSION['error_message'] = "Revision #$revision_id is already " . $revision['status'] . "!";
                header("Location: pending_revisions.php");
                exit();
            }
            
            if ($revision) {
                // Track rejection in revision history
                $change_summary = "Property revision rejected: " . $revision['revision_reason'];
                
                // Get current property data for context
                $property_stmt = $pdo->prepare("
                    SELECT p.*, o.Fname, o.Mname, o.Lname, o.TDN, o.PIN 
                    FROM property p 
                    LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID 
                    WHERE p.Owner_ID = ?
                ");
                $property_stmt->execute([$revision['owner_id']]);
                $current_property_data = $property_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($current_property_data && isset($current_property_data['Property_ID'])) {
                    // Track rejection as a comment/note in revision history
                    try {
                        error_log("=== TRACKING REVISION REJECTION ===");
                        error_log("Change summary: " . $change_summary);
                        error_log("Tracking rejection for Property ID: " . $current_property_data['Property_ID']);
                        $rejection_result = trackPropertyChange('UPDATE', $current_property_data['Property_ID'], $current_property_data, $current_property_data, $change_summary);
                        error_log("Rejection tracking result: " . ($rejection_result ? 'SUCCESS' : 'FAILED'));
                        error_log("=== END TRACKING REVISION REJECTION ===");
                    } catch (Exception $e) {
                        // Log error but don't stop the rejection process
                        error_log("ERROR tracking rejection: " . $e->getMessage());
                    }
                }
            }
            
            // Get decline reason
            $decline_reason = isset($_POST['decline_reason']) ? trim($_POST['decline_reason']) : '';
            
            // Map decline reasons to human-readable text
            $decline_reasons = [
                'incomplete_info' => 'Property information is incomplete. Kindly proceed to the Assessor\'s Office for verification and interview.',
                'incorrect_photo' => 'The uploaded property photo is incorrect. Please provide the correct image.',
                'invalid_documents' => 'Invalid or missing required documents. Please provide all required supporting documents.',
                'inaccurate_data' => 'Inaccurate property data provided. Please verify and correct the property information.'
            ];
            
            $decline_reason_text = isset($decline_reasons[$decline_reason]) ? $decline_reasons[$decline_reason] : 'Revision request did not meet requirements.';
            
            // Use decline reason as admin remarks
            $final_admin_remarks = $decline_reason_text;
            
            $update_status = $pdo->prepare("UPDATE pending_revisions SET status = 'rejected', admin_remarks = ?, processed_at = NOW() WHERE id = ?");
            $update_status->execute([$final_admin_remarks, $revision_id]);
            
            // Create notification for property owner if they have an account
            if (!empty($revision['property_owner_id'])) {
                $notif_title = "Property Revision Declined";
                $notif_message = "Your property revision request (TDN: " . ($revision['TDN'] ?: 'N/A') . ", PIN: " . ($revision['PIN'] ?: 'N/A') . ") has been declined.\n\nReason: " . $decline_reason_text . "\n\nPlease review your submission or contact the office for more information.";
                $notif_type = "danger";
                
                // Check if notification already exists to prevent duplicates
                $check_notif = $pdo->prepare("SELECT id FROM owner_notifications WHERE owner_id = ? AND reference_type = 'property_revision' AND reference_id = ?");
                $check_notif->execute([$revision['property_owner_id'], $revision_id]);
                
                if (!$check_notif->fetch()) {
                    $notif_stmt = $pdo->prepare("INSERT INTO owner_notifications 
                        (owner_id, type, title, message, reference_type, reference_id, created_at) 
                        VALUES (?, ?, ?, ?, 'property_revision', ?, NOW())");
                    $notif_stmt->execute([
                        $revision['property_owner_id'],
                        $notif_type,
                        $notif_title,
                        $notif_message,
                        $revision_id
                    ]);
                }
            }
            
            // Store success message in session and redirect
            $_SESSION['success_message'] = "Revision rejected successfully! Reason: " . $decline_reason_text;
            header("Location: pending_revisions.php");
            exit();
        }
    } catch (Exception $e) {
        // Rollback any open transactions
        if ($pdo->inTransaction()) {
            $pdo->rollback();
        }
        
        $_SESSION['error_message'] = "Error processing revision: " . $e->getMessage();
        error_log("Revision processing error: " . $e->getMessage());
        header("Location: pending_revisions.php");
        exit();
    }
}

// Retrieve and clear session messages
$success_message = '';
$error_message = '';

if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $error_message = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

/**
 * Trigger real-time update notification
 */
function triggerRealtimeUpdate($type, $data) {
    // Log the update for the API to pick up
    error_log("Real-time update triggered: " . $type . " - " . json_encode($data));
    
    // You can add additional notification mechanisms here
    // such as WebSocket notifications, push notifications, etc.
}

// Add cache-busting headers to prevent stale data
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: 0");

// Fetch pending revisions - simplified to prevent duplicates
try {
    // Get only pending revisions (original behavior)
    // Force fresh query - no caching
    $stmt = $pdo->prepare("
        SELECT pr.* 
        FROM pending_revisions pr
        WHERE pr.status = 'pending'
        ORDER BY pr.created_at DESC
    ");
    $stmt->execute();
    
    // Disable query caching for this query
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
    
    $revisions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Log the fetched revisions for debugging
    error_log("=== FETCHED REVISIONS FOR DISPLAY ===");
    error_log("Total revisions fetched: " . count($revisions));
    foreach ($revisions as $rev) {
        error_log("Revision ID: {$rev['id']}, Status: {$rev['status']}, Owner: {$rev['owner_id']}");
    }
    
    // Now fetch owner data for each revision separately to avoid JOIN duplicates
    foreach ($revisions as &$revision) {
        if (!empty($revision['owner_id'])) {
            $owner_stmt = $pdo->prepare("SELECT Fname, Mname, Lname, Contact FROM owner WHERE Owner_ID = ?");
            $owner_stmt->execute([$revision['owner_id']]);
            $owner_data = $owner_stmt->fetch(PDO::FETCH_ASSOC);
            if ($owner_data) {
                $revision['Fname'] = $owner_data['Fname'];
                $revision['Mname'] = $owner_data['Mname'];
                $revision['Lname'] = $owner_data['Lname'];
                $revision['current_contact'] = $owner_data['Contact'];
            }
        }
        // TDN and PIN are already in the revision record from when it was submitted
        // No need to fetch from owner table - use the stored values
    }
    unset($revision); // Break reference
    
    // Fetch current property data separately for each revision to avoid JOIN duplication
    foreach ($revisions as &$revision) {
        try {
            // First try to get current owner data directly from owner table
            $owner_current_stmt = $pdo->prepare("
                SELECT 
                    o.Address as current_owner_address,
                    o.Fname, o.Mname, o.Lname,
                    o.TDN, o.PIN
                FROM owner o
                WHERE o.Owner_ID = ?
            ");
            $owner_current_stmt->execute([$revision['owner_id']]);
            $owner_current_data = $owner_current_stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($owner_current_data) {
                $revision['current_owner_address'] = $owner_current_data['current_owner_address'];
                // Populate TDN and PIN if not already set
                if (empty($revision['tdn']) && !empty($owner_current_data['TDN'])) {
                    $revision['tdn'] = $owner_current_data['TDN'];
                }
                if (empty($revision['pin']) && !empty($owner_current_data['PIN'])) {
                    $revision['pin'] = $owner_current_data['PIN'];
                }
            }
            
            // Also try to get current property data from property table with assessment
            // Prioritize PIN to get the correct Property_ID, then fetch unit_value based on Property_ID
            if (!empty($revision['pin'])) {
                // First query: Use PIN to get Property_ID and unit_value
                $property_current_stmt = $pdo->prepare("
                    SELECT 
                        p.Property_Identification_No,
                        p.Property_ID,
                        p.Classification as current_classification,
                        p.Kind_of_Property as current_property_kind,
                        a.unit_value as current_unit_value
                    FROM property p
                    LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                    WHERE p.Property_Identification_No = ?
                    ORDER BY a.Assessment_ID DESC
                    LIMIT 1
                ");
                $property_current_stmt->execute([$revision['pin']]);
                $property_current_data = $property_current_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($property_current_data) {
                    $revision['Property_Identification_No'] = $property_current_data['Property_Identification_No'];
                    $revision['current_classification'] = $property_current_data['current_classification'];
                    $revision['current_property_kind'] = $property_current_data['current_property_kind'];
                    $revision['current_unit_value'] = $property_current_data['current_unit_value'] ? $property_current_data['current_unit_value'] : 0;
                }
            }
            
            // Fallback to Owner_ID if PIN-based query didn't return results
            if (empty($revision['current_unit_value']) || $revision['current_unit_value'] == 0) {
                $property_current_stmt = $pdo->prepare("
                    SELECT 
                        p.Property_Identification_No,
                        p.Property_ID,
                        p.Classification as current_classification,
                        p.Kind_of_Property as current_property_kind,
                        a.unit_value as current_unit_value
                    FROM property p
                    LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                    WHERE p.Owner_ID = ?
                    ORDER BY a.Assessment_ID DESC
                    LIMIT 1
                ");
                $property_current_stmt->execute([$revision['owner_id']]);
                $property_current_data = $property_current_stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($property_current_data) {
                    $revision['Property_Identification_No'] = $property_current_data['Property_Identification_No'];
                    $revision['current_classification'] = $property_current_data['current_classification'];
                    $revision['current_property_kind'] = $property_current_data['current_property_kind'];
                    $revision['current_unit_value'] = $property_current_data['current_unit_value'] ? $property_current_data['current_unit_value'] : 0;
                }
            }
            
            // Then try to get from pending_registrations (approved properties) - this is the primary source for property data
            // Prioritize PIN to match the correct property
            if (!empty($revision['pin'])) {
                $approved_stmt = $pdo->prepare("
                    SELECT 
                        pr.pin as Property_Identification_No,
                        pr.classification as Classification,
                        pr.kind_of_property as Kind_of_Property,
                        pr.unit_value as current_unit_value,
                        pr.address as current_address,
                        o.Address as owner_address
                    FROM pending_registrations pr
                    LEFT JOIN owner o ON pr.submitted_by_owner_id = o.Owner_ID
                    WHERE pr.pin = ? 
                    AND CONVERT(pr.status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci
                    ORDER BY pr.processed_at DESC 
                    LIMIT 1
                ");
                $approved_stmt->execute([$revision['pin']]);
                $approved_data = $approved_stmt->fetch(PDO::FETCH_ASSOC);
            } else {
                $approved_stmt = $pdo->prepare("
                    SELECT 
                        pr.pin as Property_Identification_No,
                        pr.classification as Classification,
                        pr.kind_of_property as Kind_of_Property,
                        pr.unit_value as current_unit_value,
                        pr.address as current_address,
                        o.Address as owner_address
                    FROM pending_registrations pr
                    LEFT JOIN owner o ON pr.submitted_by_owner_id = o.Owner_ID
                    WHERE pr.submitted_by_owner_id = ? 
                    AND CONVERT(pr.status USING utf8mb4) COLLATE utf8mb4_unicode_ci = CONVERT('approved' USING utf8mb4) COLLATE utf8mb4_unicode_ci
                    ORDER BY pr.processed_at DESC 
                    LIMIT 1
                ");
                $approved_stmt->execute([$revision['owner_id']]);
                $approved_data = $approved_stmt->fetch(PDO::FETCH_ASSOC);
            }
            
            if ($approved_data) {
                // Use data from approved pending_registrations if available, otherwise keep existing data
                if (!empty($approved_data['Property_Identification_No'])) {
                    $revision['Property_Identification_No'] = $approved_data['Property_Identification_No'];
                }
                if (!empty($approved_data['Classification'])) {
                    $revision['current_classification'] = $approved_data['Classification'];
                }
                if (!empty($approved_data['Kind_of_Property'])) {
                    $revision['current_property_kind'] = $approved_data['Kind_of_Property'];
                }
                if (!empty($approved_data['current_unit_value'])) {
                    $revision['current_unit_value'] = $approved_data['current_unit_value'];
                }
                if (!empty($approved_data['current_address'])) {
                    $revision['current_address'] = $approved_data['current_address'];
                }
                if (!empty($approved_data['owner_address'])) {
                    $revision['current_owner_address'] = $approved_data['owner_address'];
                }
            }
            
            // Ensure we have fallback values if still empty
            if (empty($revision['current_classification'])) {
                $revision['current_classification'] = 'Not Set';
            }
            if (empty($revision['current_property_kind'])) {
                $revision['current_property_kind'] = 'Not Set';
            }
            if (empty($revision['current_unit_value'])) {
                $revision['current_unit_value'] = 0;
            }
            if (empty($revision['current_owner_address'])) {
                $revision['current_owner_address'] = 'Not Available';
            }
            
            // Only use fallback queries if we still don't have the data we need
            if (empty($revision['Property_Identification_No']) || empty($revision['current_classification']) || empty($revision['current_property_kind'])) {
                // Fallback to property table with assessment data
                // Prioritize PIN to get correct Property_ID-based unit_value
                if (!empty($revision['pin'])) {
                    $property_stmt = $pdo->prepare("
                        SELECT 
                            p.Property_Identification_No, 
                            p.Classification, 
                            p.Kind_of_Property, 
                            p.Property_ID,
                            p.Address as current_address,
                            o.Address as current_owner_address,
                            a.unit_value as current_unit_value
                        FROM property p
                        LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                        LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                        WHERE p.Property_Identification_No = ? 
                        ORDER BY p.Property_ID 
                        LIMIT 1
                    ");
                    $property_stmt->execute([$revision['pin']]);
                    $property_data = $property_stmt->fetch(PDO::FETCH_ASSOC);
                } else {
                    $property_stmt = $pdo->prepare("
                        SELECT 
                            p.Property_Identification_No, 
                            p.Classification, 
                            p.Kind_of_Property, 
                            p.Property_ID,
                            p.Address as current_address,
                            o.Address as current_owner_address,
                            a.unit_value as current_unit_value
                        FROM property p
                        LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                        LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                        WHERE p.Owner_ID = ? 
                        ORDER BY p.Property_ID 
                        LIMIT 1
                    ");
                    $property_stmt->execute([$revision['owner_id']]);
                    $property_data = $property_stmt->fetch(PDO::FETCH_ASSOC);
                }
                
                if ($property_data) {
                    $revision['Property_Identification_No'] = $property_data['Property_Identification_No'];
                    $revision['current_classification'] = $property_data['Classification'];
                    $revision['current_property_kind'] = $property_data['Kind_of_Property'];
                    $revision['current_unit_value'] = $property_data['current_unit_value'] ? $property_data['current_unit_value'] : 0;
                    $revision['current_address'] = $property_data['current_address'];
                    $revision['current_owner_address'] = $property_data['current_owner_address'];
                    
                    // If owner address is still empty, try to get it directly from owner table
                    if (empty($revision['current_owner_address'])) {
                        $owner_direct_stmt = $pdo->prepare("SELECT Address FROM owner WHERE Owner_ID = ?");
                        $owner_direct_stmt->execute([$revision['owner_id']]);
                        $owner_address = $owner_direct_stmt->fetchColumn();
                        $revision['current_owner_address'] = $owner_address ? $owner_address : 'N/A';
                    }
                } else {
                    // Final fallback - get owner's TDN and try property_owners table
                    $owner_tdn_stmt = $pdo->prepare("SELECT tdn FROM property_owners WHERE id = ?");
                    $owner_tdn_stmt->execute([$revision['owner_id']]);
                    $owner_tdn = $owner_tdn_stmt->fetchColumn();
                    
                    if ($owner_tdn) {
                        $tdn_stmt = $pdo->prepare("
                            SELECT 
                                p.Property_Identification_No, 
                                p.Classification, 
                                p.Kind_of_Property, 
                                p.Address as current_address,
                                o.Address as current_owner_address,
                                a.unit_value as current_unit_value
                            FROM property p
                            LEFT JOIN assessment a ON p.Property_ID = a.Property_ID
                            LEFT JOIN owner o ON p.Owner_ID = o.Owner_ID
                            WHERE p.TDN = ?
                            ORDER BY p.Property_ID 
                            LIMIT 1
                        ");
                        $tdn_stmt->execute([$owner_tdn]);
                        $tdn_data = $tdn_stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($tdn_data) {
                            $revision['Property_Identification_No'] = $tdn_data['Property_Identification_No'];
                            $revision['current_classification'] = $tdn_data['Classification'];
                            $revision['current_property_kind'] = $tdn_data['Kind_of_Property'];
                            $revision['current_unit_value'] = $tdn_data['current_unit_value'] ? $tdn_data['current_unit_value'] : 0;
                            $revision['current_address'] = $tdn_data['current_address'];
                            $revision['current_owner_address'] = $tdn_data['current_owner_address'];
                            
                            // If owner address is still empty, try to get it directly from owner table
                            if (empty($revision['current_owner_address'])) {
                                $owner_direct_stmt = $pdo->prepare("SELECT Address FROM owner WHERE Owner_ID = ?");
                                $owner_direct_stmt->execute([$revision['owner_id']]);
                                $owner_address = $owner_direct_stmt->fetchColumn();
                                $revision['current_owner_address'] = $owner_address ? $owner_address : 'N/A';
                            }
                        } else {
                            $revision['Property_Identification_No'] = 'N/A';
                            $revision['current_classification'] = 'N/A';
                            $revision['current_property_kind'] = 'N/A';
                            $revision['current_unit_value'] = 0;
                            $revision['current_address'] = 'N/A';
                            
                            // Try to get owner address directly from owner table
                            $owner_direct_stmt = $pdo->prepare("SELECT Address FROM owner WHERE Owner_ID = ?");
                            $owner_direct_stmt->execute([$revision['owner_id']]);
                            $owner_address = $owner_direct_stmt->fetchColumn();
                            $revision['current_owner_address'] = $owner_address ? $owner_address : 'N/A';
                        }
                    } else {
                        $revision['Property_Identification_No'] = 'N/A';
                        $revision['current_classification'] = 'N/A';
                        $revision['current_property_kind'] = 'N/A';
                        $revision['current_unit_value'] = 0;
                        $revision['current_address'] = 'N/A';
                        
                        // Try to get owner address directly from owner table
                        $owner_direct_stmt = $pdo->prepare("SELECT Address FROM owner WHERE Owner_ID = ?");
                        $owner_direct_stmt->execute([$revision['owner_id']]);
                        $owner_address = $owner_direct_stmt->fetchColumn();
                        $revision['current_owner_address'] = $owner_address ? $owner_address : 'N/A';
                    }
                }
            }
        } catch (PDOException $e) {
            $revision['Property_Identification_No'] = 'N/A';
            $revision['current_classification'] = 'N/A';
            $revision['current_property_kind'] = 'N/A';
            $revision['current_unit_value'] = 0;
            $revision['current_address'] = 'N/A';
            
            // Try to get owner address directly from owner table even in error case
            try {
                $owner_direct_stmt = $pdo->prepare("SELECT Address FROM owner WHERE Owner_ID = ?");
                $owner_direct_stmt->execute([$revision['owner_id']]);
                $owner_address = $owner_direct_stmt->fetchColumn();
                $revision['current_owner_address'] = $owner_address ? $owner_address : 'N/A';
            } catch (PDOException $e2) {
                $revision['current_owner_address'] = 'N/A';
            }
            
            error_log("Error fetching property data for revision {$revision['id']}: " . $e->getMessage());
        }
    }
    unset($revision); // Break reference to prevent issues in display loop
    
    // Debug: Log the number of revisions fetched
    error_log("Fetched " . count($revisions) . " unique revisions from pending_revisions table");
    
} catch (PDOException $e) {
    $error_message = "Error fetching revisions: " . $e->getMessage();
    error_log("Database error in pending_revisions.php: " . $e->getMessage());
    $revisions = [];
}

include 'includes/header.php';
?>
<body class="hold-transition sidebar-mini layout-fixed">
<div class="wrapper">
<?php include 'includes/sidebar.php'; ?>

<!-- Content Wrapper -->
<div class="content-wrapper">
    <section class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1>Pending Revisions 
                        <?php if (count($revisions) > 0): ?>
                            <span class="badge badge-warning ml-2"><?php echo count($revisions); ?> Pending</span>
                        <?php endif; ?>
                    </h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                        <li class="breadcrumb-item active">Pending Revisions</li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="content">
        <div class="container-fluid">
            <?php if (!empty($error_message)): ?>
                <div class="alert alert-danger alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-ban"></i> Error!</h5>
                    <?php echo htmlspecialchars($error_message); ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
                <div class="alert alert-success alert-dismissible">
                    <button type="button" class="close" data-dismiss="alert" aria-hidden="true">&times;</button>
                    <h5><i class="icon fas fa-check"></i> Success!</h5>
                    <?php echo htmlspecialchars($success_message); ?>
                    <script>
                        // Force page refresh after 2 seconds to show updated status
                        setTimeout(function() {
                            window.location.reload(true);
                        }, 2000);
                    </script>
                </div>
            <?php endif; ?>
            
            <?php if (isset($_GET['approved'])): ?>
                <div class="alert alert-info">
                    <i class="fas fa-sync-alt fa-spin"></i> 
                    <strong>Revision #<?php echo htmlspecialchars($_GET['approved']); ?> was just approved!</strong> 
                    Page will refresh automatically to show updated status...
                    <script>
                        // Force refresh after 1 second
                        setTimeout(function() {
                            window.location.href = 'pending_revisions.php';
                        }, 1000);
                    </script>
                </div>
            <?php endif; ?>

            <!-- Data Summary -->
            <div class="alert alert-info">
                <h5><i class="icon fas fa-info"></i> Data Summary</h5>
                <strong>Showing all submitted revision data:</strong> Each revision includes the owner information, current property details, requested changes (classification & unit value), revision reason, and property photos (if uploaded).
            </div>

            <?php if (!empty($revisions)): ?>
            <?php endif; ?>




            <?php if (empty($revisions)): ?>
                <div class="card">
                    <div class="card-body text-center">
                        <h5><i class="fas fa-inbox"></i> No Pending Revisions</h5>
                        <p class="text-muted">There are currently no pending revision requests to review.</p>
                        <p class="text-muted">All submitted revisions have been processed.</p>
                    </div>
                </div>
            <?php else: ?>
                <div class="row">
                <?php foreach ($revisions as $revision): ?>
                        <div class="col-12 mb-4">
                            <div class="card revision-card-landscape">
                                <div class="row no-gutters">
                                    <!-- Left Section - Header and Owner Info -->
                                    <div class="col-md-3">
                                        <div class="card-header h-100 d-flex flex-column justify-content-between">
                                            <div>
                                                <div class="d-flex justify-content-between align-items-center mb-3">
                                                    <div class="d-flex align-items-center">
                                                        <h6 class="mb-0 font-weight-bold">Revision #<?php echo $revision['id']; ?></h6>
                                                    </div>
                                                    <?php 
                                                    $status = strtolower($revision['status'] ?? 'pending');
                                                    $badge_class = 'badge-warning';
                                                    $icon_class = 'fa-clock';
                                                    $status_text = 'PENDING';
                                                    
                                                    if ($status === 'approved') {
                                                        $badge_class = 'badge-success';
                                                        $icon_class = 'fa-check-circle';
                                                        $status_text = 'APPROVED';
                                                    } elseif ($status === 'rejected') {
                                                        $badge_class = 'badge-danger';
                                                        $icon_class = 'fa-times-circle';
                                                        $status_text = 'REJECTED';
                                                    }
                                                    ?>
                                                    <span class="badge <?php echo $badge_class; ?>">
                                                        <i class="fas <?php echo $icon_class; ?> mr-1"></i> <?php echo $status_text; ?>
                                                    </span>
                                                </div>
                                                
                                                <!-- Owner Name -->
                                                <div class="d-flex align-items-center mb-3">
                                                    <i class="fas fa-user text-primary mr-2"></i>
                                                    <span class="font-weight-medium"><?php echo htmlspecialchars(trim(($revision['Lname'] ?? '') . ', ' . ($revision['Fname'] ?? '') . ' ' . ($revision['Mname'] ?? ''))); ?></span>
                                                </div>
                                                
                                                <!-- Property Identifier (TDN) -->
                                                <?php if (!empty($revision['tdn'])): ?>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-file-alt text-success mr-2"></i>
                                                    <small><strong>TDN:</strong> <?php echo htmlspecialchars($revision['tdn']); ?></small>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Property Identifier (PIN) -->
                                                <?php if (!empty($revision['pin'])): ?>
                                                <div class="d-flex align-items-center mb-2">
                                                    <i class="fas fa-map-pin text-info mr-2"></i>
                                                    <small><strong>PIN:</strong> <?php echo htmlspecialchars($revision['pin']); ?></small>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Timestamp -->
                                                <div class="d-flex align-items-center text-muted mt-3">
                                                    <i class="fas fa-calendar mr-2"></i>
                                                    <small><?php echo date('M d, Y H:i', strtotime($revision['created_at'])); ?></small>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <!-- Middle Section - Current vs Requested Changes -->
                                    <div class="col-md-5">
                                        <div class="card-body">
                                            <!-- Face-to-Face Field Comparison - Only Show Fields with Changes -->
                                            <div class="comparison-container">
                                                <?php 
                                                // Decode revision types and co-owner data
                                                $revision_types = !empty($revision['revision_types']) ? json_decode($revision['revision_types'], true) : [];
                                                $coowner_data = !empty($revision['new_coowner_data']) ? json_decode($revision['new_coowner_data'], true) : [];
                                                
                                                // Check if there are any changes to display
                                                $has_changes = !empty($revision['new_owner_name']) || 
                                                             !empty($revision['new_property_kind']) || 
                                                             !empty($revision['new_classification']) || 
                                                             !empty($revision['new_unit_value']) || 
                                                             !empty($revision['new_owner_address']) || 
                                                             !empty($revision['new_owner_contact']) || 
                                                             !empty($revision_types) || 
                                                             !empty($coowner_data);
                                                
                                                if ($has_changes): ?>
                                                
                                                <!-- Owner Name Comparison - Only if there's a change -->
                                                <?php if (!empty($revision['new_owner_name'])): ?>
                                                <div class="row mb-3">
                                                    <div class="col-5">
                                                        <div class="current-field">
                                                            <small class="text-muted font-weight-bold">OWNER NAME (CURRENT):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-light">
                                                                    <?php echo htmlspecialchars(trim(($revision['Lname'] ?? '') . ', ' . ($revision['Fname'] ?? '') . ' ' . ($revision['Mname'] ?? ''))); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 text-center d-flex align-items-center">
                                                        <i class="fas fa-arrow-right text-primary"></i>
                                                    </div>
                                                    <div class="col-5">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">OWNER NAME (REQUESTED):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary">
                                                                    <?php echo htmlspecialchars($revision['new_owner_name']); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Property Kind Comparison - Only if there's a change -->
                                                <?php if (!empty($revision['new_property_kind'])): ?>
                                                <div class="row mb-3">
                                                    <div class="col-5">
                                                        <div class="current-field">
                                                            <small class="text-muted font-weight-bold">PROPERTY KIND (CURRENT):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-info">
                                                                    <?php echo htmlspecialchars($revision['current_property_kind'] ?? 'Not Set'); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 text-center d-flex align-items-center">
                                                        <i class="fas fa-arrow-right text-primary"></i>
                                                    </div>
                                                    <div class="col-5">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">PROPERTY KIND (REQUESTED):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary">
                                                                    <?php echo htmlspecialchars($revision['new_property_kind']); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Classification Comparison - Only if there's a change -->
                                                <?php if (!empty($revision['new_classification'])): ?>
                                                <div class="row mb-3">
                                                    <div class="col-5">
                                                        <div class="current-field">
                                                            <small class="text-muted font-weight-bold">CLASSIFICATION (CURRENT):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary">
                                                                    <?php echo htmlspecialchars($revision['current_classification'] ?? 'Not Set'); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 text-center d-flex align-items-center">
                                                        <i class="fas fa-arrow-right text-primary"></i>
                                                    </div>
                                                    <div class="col-5">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">CLASSIFICATION (REQUESTED):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary">
                                                                    <?php echo htmlspecialchars($revision['new_classification']); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Unit Value Comparison - Only if there's a change -->
                                                <?php if (!empty($revision['new_unit_value'])): ?>
                                                <div class="row mb-3">
                                                    <div class="col-5">
                                                        <div class="current-field">
                                                            <small class="text-muted font-weight-bold">UNIT VALUE (CURRENT):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-success">
                                                                    ₱<?php echo number_format($revision['current_unit_value'] ?? 0, 2); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 text-center d-flex align-items-center">
                                                        <i class="fas fa-arrow-right text-primary"></i>
                                                    </div>
                                                    <div class="col-5">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">UNIT VALUE (REQUESTED):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary">
                                                                    ₱<?php echo number_format($revision['new_unit_value'], 2); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Address Change - Only if there's a change -->
                                                <?php if (!empty($revision['new_owner_address'])): ?>
                                                <div class="row mb-3">
                                                    <div class="col-5">
                                                        <div class="current-field">
                                                            <small class="text-muted font-weight-bold">OWNER ADDRESS (CURRENT):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-light" style="word-wrap: break-word; white-space: normal; max-width: 100%; display: inline-block; font-size: 0.8rem; line-height: 1.2;">
                                                                    <?php 
                                                                    $current_address = $revision['current_owner_address'] ?? 'Not Available';
                                                                    echo htmlspecialchars(strlen($current_address) > 50 ? substr($current_address, 0, 50) . '...' : $current_address);
                                                                    ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 text-center d-flex align-items-center">
                                                        <i class="fas fa-arrow-right text-primary"></i>
                                                    </div>
                                                    <div class="col-5">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">OWNER ADDRESS (REQUESTED):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary" style="word-wrap: break-word; white-space: normal; max-width: 100%; display: inline-block; font-size: 0.8rem; line-height: 1.2;">
                                                                    <?php 
                                                                    // Construct address from address selector data if available
                                                                    $requested_address = $revision['new_owner_address'];
                                                                    if (!empty($revision['street_address']) || !empty($revision['barangay_text']) || 
                                                                        !empty($revision['city_text']) || !empty($revision['province_text']) || 
                                                                        !empty($revision['region_text'])) {
                                                                        
                                                                        $address_parts = [];
                                                                        
                                                                        // Add street address if provided
                                                                        if (!empty($revision['street_address'])) {
                                                                            $address_parts[] = $revision['street_address'];
                                                                        }
                                                                        
                                                                        // Add barangay if provided
                                                                        if (!empty($revision['barangay_text'])) {
                                                                            $address_parts[] = $revision['barangay_text'];
                                                                        }
                                                                        
                                                                        // Add city if provided
                                                                        if (!empty($revision['city_text'])) {
                                                                            $address_parts[] = $revision['city_text'];
                                                                        } else {
                                                                            $address_parts[] = 'Bago City'; // Default city
                                                                        }
                                                                        
                                                                        // Add province if provided
                                                                        if (!empty($revision['province_text'])) {
                                                                            $address_parts[] = $revision['province_text'];
                                                                        } else {
                                                                            $address_parts[] = 'Negros Occidental'; // Default province
                                                                        }
                                                                        
                                                                        // Add region if provided
                                                                        if (!empty($revision['region_text'])) {
                                                                            $address_parts[] = $revision['region_text'];
                                                                        }
                                                                        
                                                                        $requested_address = implode(', ', $address_parts);
                                                                    }
                                                                    echo htmlspecialchars(strlen($requested_address) > 50 ? substr($requested_address, 0, 50) . '...' : $requested_address);
                                                                    ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Contact Change - Only if there's a change -->
                                                <?php if (!empty($revision['new_owner_contact'])): ?>
                                                <div class="row mb-3">
                                                    <div class="col-5">
                                                        <div class="current-field">
                                                            <small class="text-muted font-weight-bold">CONTACT (CURRENT):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary"><?php echo htmlspecialchars($revision['current_contact'] ?? 'N/A'); ?></span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-2 text-center d-flex align-items-center">
                                                        <i class="fas fa-arrow-right text-primary"></i>
                                                    </div>
                                                    <div class="col-5">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">CONTACT (REQUESTED):</small>
                                                            <div class="mt-1">
                                                                <span class="badge badge-secondary">
                                                                    <?php echo htmlspecialchars($revision['new_owner_contact']); ?>
                                                                </span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Revision Types - Only if there are types -->
                                                <?php if (!empty($revision_types)): ?>
                                                <div class="row mb-3">
                                                    <div class="col-12">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">REVISION TYPES:</small>
                                                            <div class="mt-1">
                                                                <?php foreach ($revision_types as $type): ?>
                                                                    <span class="badge badge-info mr-1"><?php echo htmlspecialchars(ucfirst($type)); ?></span>
                                                                <?php endforeach; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                                <!-- Co-owner Information - Only if there's co-owner data -->
                                                <?php if (!empty($coowner_data)): ?>
                                                <div class="row mb-3">
                                                    <div class="col-12">
                                                        <div class="requested-field">
                                                            <small class="text-muted font-weight-bold">NEW CO-OWNER:</small>
                                                            <div class="mt-1">
                                                                <?php if (!empty($coowner_data['lastname']) || !empty($coowner_data['firstname'])): ?>
                                                                    <span class="badge badge-secondary">
                                                                        <?php echo htmlspecialchars(trim(($coowner_data['lastname'] ?? '') . ', ' . ($coowner_data['firstname'] ?? '') . ' ' . ($coowner_data['middlename'] ?? ''))); ?>
                                                                    </span>
                                                                <?php endif; ?>
                                                                <?php if (!empty($coowner_data['contact'])): ?>
                                                                    <br><small class="text-muted">Contact: <?php echo htmlspecialchars($coowner_data['contact']); ?></small>
                                                                <?php endif; ?>
                                                                <?php if (!empty($coowner_data['address'])): ?>
                                                                    <br><small class="text-muted">Address: <?php echo htmlspecialchars($coowner_data['address']); ?></small>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                                
                                            </div>
                                                
                                                <?php else: ?>
                                                <!-- No Changes Message -->
                                                <div class="row">
                                                    <div class="col-12 text-center">
                                                        <div class="alert alert-info">
                                                            <i class="fas fa-info-circle mr-2"></i>
                                                            <strong>No changes requested</strong><br>
                                                            <small>This revision does not contain any field modifications.</small>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php endif; ?>
                                            </div>
                                            
                                            <!-- Documentation Status with Images -->
                                            <div class="mt-3 pt-3 border-top">
                                                <h6 class="text-muted mb-2">Documentation</h6>
                                                <div class="row">
                                                    <div class="col-6">
                                    <?php 
                                    // Enhanced property photo field detection
                                    $property_photo_field = $revision['property_photos'] ?? $revision['property_photo'] ?? $revision['property_images'] ?? $revision['property_image'] ?? '';
                                    
                                    // Debug logging
                                    error_log("=== PROPERTY PHOTO DEBUGGING FOR REVISION {$revision['id']} ===");
                                    error_log("Available fields: " . implode(', ', array_keys($revision)));
                                    error_log("property_photos: " . ($revision['property_photos'] ?? 'NULL'));
                                    error_log("property_photo: " . ($revision['property_photo'] ?? 'NULL'));
                                    error_log("property_images: " . ($revision['property_images'] ?? 'NULL'));
                                    error_log("property_image: " . ($revision['property_image'] ?? 'NULL'));
                                    
                                    // Check for any field containing 'photo' or 'image'
                                    $photo_fields = array_filter(array_keys($revision), function($key) {
                                        return stripos($key, 'photo') !== false || 
                                               stripos($key, 'image') !== false || 
                                               stripos($key, 'upload') !== false;
                                    });
                                    error_log("Fields containing photo/image/upload: " . implode(', ', $photo_fields));
                                    
                                    // Log values for all photo-related fields
                                    foreach ($photo_fields as $field) {
                                        error_log("$field: " . ($revision[$field] ?? 'NULL'));
                                    }
                                    
                                    // Try to find any field that might contain image data
                                    if (empty($property_photo_field) || $property_photo_field === 'NULL') {
                                        foreach ($revision as $field_name => $field_value) {
                                            if (is_string($field_value) && 
                                                $field_value !== '' && 
                                                $field_value !== 'NULL' &&
                                                (strpos($field_value, '.jpg') !== false || 
                                                 strpos($field_value, '.jpeg') !== false || 
                                                 strpos($field_value, '.png') !== false || 
                                                 strpos($field_value, '.gif') !== false ||
                                                 strpos($field_value, 'uploads/') !== false ||
                                                 strpos($field_value, 'photos/') !== false ||
                                                 strpos($field_value, '[') === 0)) {
                                                error_log("Found potential image field '$field_name': $field_value");
                                                $property_photo_field = $field_value;
                                                break;
                                            }
                                        }
                                    }
                                    
                                    error_log("Final property_photo_field: " . $property_photo_field);
                                    error_log("=== END PROPERTY PHOTO DEBUGGING ===");
                                    
                                    if (!empty($property_photo_field) && $property_photo_field !== 'NULL'): 
                                        // Handle multiple property photos (comma-separated)
                                        $property_photos = explode(',', $property_photo_field);
                                        $photo_count = count($property_photos);
                                        
                                        // Debug: Log the property photos
                                        error_log("Property photos found: " . $property_photo_field);
                                        error_log("Photo count: " . $photo_count);
                                        error_log("First photo path: " . ($property_photos[0] ?? 'NONE'));
                                        
                                        // Check if first image exists
                                        $first_image_path = trim($property_photos[0]);
                                        $image_exists = file_exists($first_image_path);
                                        error_log("First image exists: " . ($image_exists ? 'YES' : 'NO'));
                                    ?>
                                        <div class="text-center">
                                            <?php if ($photo_count > 1): ?>
                                                <!-- Multiple photos - show first photo with count indicator -->
                                                <div class="image-preview-container" style="max-width: 100px; margin: 0 auto; position: relative; cursor: pointer;" onclick="openImageModal('<?php echo htmlspecialchars($property_photos[0]); ?>', 'Property Photos', '<?php echo htmlspecialchars($property_photo_field); ?>');">
                                                    <?php if ($image_exists): ?>
                                                        <img src="<?php echo htmlspecialchars($first_image_path); ?>" 
                                                             alt="Property Photo" class="img-fluid rounded image-preview" 
                                                             style="max-height: 80px; cursor: pointer; border: 2px solid #28a745; box-shadow: 0 2px 4px rgba(0,0,0,0.1); width: 100%; height: 80px; object-fit: cover;"
                                                             title="Click to view all <?php echo $photo_count; ?> photos"
                                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <?php else: ?>
                                                        <div style="height: 80px; display: flex; align-items: center; justify-content: center; background: #f8f9fa; border: 2px solid #28a745; border-radius: 8px;">
                                                            <i class="fas fa-image fa-2x text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; pointer-events: none;">
                                                        <i class="fas fa-search-plus text-white"></i>
                                                    </div>
                                                    <!-- Photo count badge -->
                                                    <div class="photo-count-badge" style="position: absolute; top: -5px; right: -5px; background: #007bff; color: white; border-radius: 50%; width: 25px; height: 25px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold;">
                                                        <?php echo $photo_count; ?>
                                                    </div>
                                                </div>
                                                <small class="text-success d-block mt-1">
                                                    <i class="fas fa-images mr-1"></i> <?php echo $photo_count; ?> Photos
                                                </small>
                                            <?php else: ?>
                                                <!-- Single photo -->
                                                <div class="image-preview-container" style="max-width: 100px; margin: 0 auto; position: relative; cursor: pointer;" onclick="openImageModal('<?php echo htmlspecialchars($first_image_path); ?>', 'Property Photo');">
                                                    <?php if ($image_exists): ?>
                                                        <img src="<?php echo htmlspecialchars($first_image_path); ?>" 
                                                             alt="Property Photo" class="img-fluid rounded image-preview" 
                                                             style="max-height: 80px; cursor: pointer; border: 2px solid #28a745; box-shadow: 0 2px 4px rgba(0,0,0,0.1); width: 100%; height: 80px; object-fit: cover;"
                                                             title="Click to view larger"
                                                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <?php else: ?>
                                                        <div style="height: 80px; display: flex; align-items: center; justify-content: center; background: #f8f9fa; border: 2px solid #28a745; border-radius: 8px;">
                                                            <i class="fas fa-image fa-2x text-muted"></i>
                                                        </div>
                                                    <?php endif; ?>
                                                    <div class="overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; pointer-events: none;">
                                                        <i class="fas fa-search-plus text-white"></i>
                                                    </div>
                                                </div>
                                                <small class="text-success d-block mt-1">
                                                    <i class="fas fa-image mr-1"></i> Photo
                                                </small>
                                            <?php endif; ?>
                                        </div>
                                                        <?php else: ?>
                                                            <div class="text-center">
                                                                <div class="no-image-placeholder" style="height: 80px; display: flex; align-items: center; justify-content: center;">
                                                                    <i class="fas fa-image fa-2x text-muted"></i>
                                                                </div>
                                                                <small class="text-muted d-block mt-1">
                                                                    <i class="fas fa-image mr-1"></i> No Photo
                                                                </small>
                                                                <!-- Debug info -->
                                                                <small class="text-danger d-block mt-1" style="font-size: 0.7rem;">
                                                                    Debug: <?php echo htmlspecialchars($property_photo_field ?: 'No field found'); ?>
                                                                </small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="col-6">
                                                        <?php if (!empty($revision['upload_your_id'])): ?>
                                                            <div class="text-center">
                                                                <div class="image-preview-container" style="max-width: 100px; margin: 0 auto; position: relative; cursor: pointer;" onclick="openImageModal('<?php echo htmlspecialchars($revision['upload_your_id']); ?>', 'ID Document');">
                                                                    <img src="<?php echo htmlspecialchars($revision['upload_your_id']); ?>" 
                                                                         alt="ID Document" class="img-fluid rounded image-preview" 
                                                                         style="max-height: 80px; cursor: pointer; border: 2px solid #007bff; box-shadow: 0 2px 4px rgba(0,0,0,0.1); width: 100%; height: 80px; object-fit: cover;"
                                                                         title="Click to view larger">
                                                                    <div class="overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; pointer-events: none;">
                                                                        <i class="fas fa-search-plus text-white"></i>
                                                                    </div>
                                                                </div>
                                                                <small class="text-success d-block mt-1">
                                                                    <i class="fas fa-file-upload mr-1"></i> ID
                                                                </small>
                                                            </div>
                                                        <?php else: ?>
                                                            <div class="text-center">
                                                                <div class="no-image-placeholder" style="height: 80px; display: flex; align-items: center; justify-content: center;">
                                                                    <i class="fas fa-file-upload fa-2x text-muted"></i>
                                                                </div>
                                                                <small class="text-muted d-block mt-1">
                                                                    <i class="fas fa-file-upload mr-1"></i> No ID
                                                                </small>
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                    </div> <!-- Close card-body (middle section) -->
                                </div> <!-- Close col-md-5 (middle section) -->
                                    
                                    <!-- Right Section - Actions -->
                                    <div class="col-md-4">
                                        <div class="h-100 d-flex flex-column justify-content-center">
                                            <div class="text-center">
                                                <!-- View Details Button -->
                                                <button type="button" 
                                                        class="btn btn-primary btn-lg mb-4 shadow-sm view-details-btn" 
                                                        data-revision-id="<?php echo $revision['id']; ?>"
                                                        data-owner-name="<?php echo htmlspecialchars(trim(($revision['Lname'] ?? '') . ', ' . ($revision['Fname'] ?? '') . ' ' . ($revision['Mname'] ?? ''))); ?>"
                                                        data-tdn="<?php echo htmlspecialchars($revision['tdn'] ?? 'N/A'); ?>"
                                                        data-pin="<?php echo htmlspecialchars($revision['pin'] ?? 'N/A'); ?>"
                                                        data-property-pin="<?php echo htmlspecialchars($revision['Property_Identification_No'] ?? 'N/A'); ?>"
                                                        data-current-property-kind="<?php echo htmlspecialchars($revision['current_property_kind'] ?? 'N/A'); ?>"
                                                        data-current-classification="<?php echo htmlspecialchars($revision['current_classification'] ?? 'N/A'); ?>"
                                                        data-current-unit-value="<?php echo $revision['current_unit_value'] ?? 0; ?>"
                                                        data-new-property-kind="<?php echo htmlspecialchars($revision['new_property_kind'] ?? ''); ?>"
                                                        data-new-classification="<?php echo htmlspecialchars($revision['new_classification'] ?? ''); ?>"
                                                        data-new-unit-value="<?php echo $revision['new_unit_value'] ?? ''; ?>"
                                                        data-new-owner-name="<?php echo htmlspecialchars($revision['new_owner_name'] ?? ''); ?>"
                                                        data-new-owner-address="<?php echo htmlspecialchars($revision['new_owner_address'] ?? ''); ?>"
                                                        data-new-owner-contact="<?php echo htmlspecialchars($revision['new_owner_contact'] ?? ''); ?>"
                                                        data-region-text="<?php echo htmlspecialchars($revision['region_text'] ?? ''); ?>"
                                                        data-province-text="<?php echo htmlspecialchars($revision['province_text'] ?? ''); ?>"
                                                        data-city-text="<?php echo htmlspecialchars($revision['city_text'] ?? ''); ?>"
                                                        data-barangay-text="<?php echo htmlspecialchars($revision['barangay_text'] ?? ''); ?>"
                                                        data-street-address="<?php echo htmlspecialchars($revision['street_address'] ?? ''); ?>"
                                                        data-revision-reason="<?php echo htmlspecialchars($revision['revision_reason'] ?? ''); ?>"
                                                        data-property-photos="<?php echo htmlspecialchars($revision['property_photos'] ?? ''); ?>"
                                                        data-property-photo="<?php echo htmlspecialchars($property_photo_field ?? ''); ?>"
                                                        data-upload-your-id="<?php echo htmlspecialchars($revision['upload_your_id'] ?? ''); ?>"
                                                        data-revision-types="<?php echo htmlspecialchars($revision['revision_types'] ?? ''); ?>"
                                                        data-new-coowner-data="<?php echo htmlspecialchars($revision['new_coowner_data'] ?? ''); ?>"
                                                        style="border-radius: 8px; font-weight: 500; transition: all 0.3s ease;"
                                                        onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(0,123,255,0.3)'"
                                                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)'">
                                                    <i class="fas fa-eye mr-2"></i> View Details
                                                </button>

                                                    <!-- Action Buttons Row -->
                                                    <div class="row g-2 justify-content-center">
                                                        <div class="col-5">
                                                            <form method="POST" class="h-100" id="approvalForm_<?php echo $revision['id']; ?>">
                                                                <input type="hidden" name="revision_id" value="<?php echo $revision['id']; ?>">
                                                                <input type="hidden" name="action" value="approve">
                                                                <button type="button" 
                                                                        class="btn btn-success w-100 shadow-sm"
                                                                    style="border-radius: 8px; font-weight: 500; transition: all 0.3s ease;"
                                                                    onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(40,167,69,0.3)'"
                                                                    onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)'"
                                                                    onclick="openApprovalModal(<?php echo $revision['id']; ?>)">
                                                                <i class="fas fa-check mr-1"></i> Approve
                                                            </button>
                                                        </form>
                                                        </div>
                                                    <div class="col-5" style="display: none;">
                                                        <form method="POST" class="h-100">
                                                            <input type="hidden" name="revision_id" value="<?php echo $revision['id']; ?>">
                                                            <button type="button" 
                                                                    class="btn btn-danger w-100 shadow-sm decline-btn"
                                                                data-revision-id="<?php echo $revision['id']; ?>" 
                                                                style="border-radius: 8px; font-weight: 500; transition: all 0.3s ease;"
                                                                onmouseover="this.style.transform='translateY(-2px)'; this.style.boxShadow='0 4px 12px rgba(220,53,69,0.3)'"
                                                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 4px rgba(0,0,0,0.1)'">
                                                            <i class="fas fa-times mr-1"></i> Reject
                                                        </button>
                                                    </form>
                                                </div>
                                                </div>

                                                <!-- Status Badge -->
                                                <div class="mt-3">
                                                    <span class="badge badge-warning badge-pill px-3 py-2">
                                                        <i class="fas fa-clock mr-1"></i> Pending Review
                                                    </span>
                                                </div>
                                            </div>
                                        </div> <!-- Close card-footer -->
                                    </div> <!-- Close col-md-4 (right section) -->
                                </div> <!-- Close row no-gutters -->
                            </div> <!-- Close card revision-card-landscape -->
                        </div> <!-- Close col-12 mb-4 (outer container) -->
                <?php endforeach; ?>
        </div>
            <?php endif; ?>
    </div>
    </section>
</div>

</div> <!-- End content-wrapper -->
</div> <!-- End wrapper -->

<!-- Detailed Revision Modal -->
<div id="revisionModal" class="modal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.8); overflow-y: auto;">
    <div style="position: relative; margin: 1% auto; padding: 0; width: 98%; max-width: 1400px; background: white; border-radius: 15px; max-height: 98vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
        <div style="display: flex; justify-content: space-between; align-items: center; margin: 0; padding: 25px 30px; border-bottom: 2px solid #e9ecef; background: linear-gradient(135deg, #00BFFF 0%, #1E90FF 50%, #4169E1 100%); color: white; border-radius: 15px 15px 0 0; box-shadow: 0 4px 15px rgba(0, 191, 255, 0.3);">
            <h3 id="modalTitle" style="margin: 0; color: white; font-weight: 600; font-size: 1.5rem;">
                <i class="fas fa-file-alt mr-2"></i> Revision Details
            </h3>
            <button onclick="closeModal()" style="background: rgba(255,255,255,0.2); border: none; font-size: 28px; cursor: pointer; color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;" onmouseover="this.style.background='rgba(255,255,255,0.3)'" onmouseout="this.style.background='rgba(255,255,255,0.2)'">
                &times;
                </button>
            </div>
        <div id="modalContent" style="padding: 30px; background: #f8f9fa;">
            <!-- Content will be populated by JavaScript -->
        </div>
    </div>
</div>

<!-- Enhanced CSS for clean UI -->
<style>
/* Main page improvements */
.card {
    border: none;
    box-shadow: 0 2px 10px rgba(0,0,0,0.08);
    border-radius: 12px;
    margin-bottom: 20px;
    transition: all 0.3s ease;
}

.card:hover {
    box-shadow: 0 4px 20px rgba(0,0,0,0.12);
    transform: translateY(-2px);
}

/* Revision card specific styles */
.revision-card {
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
}

.revision-card:hover {
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    transform: translateY(-3px);
    border-color: #007bff;
}

.revision-card .card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-bottom: 1px solid #dee2e6;
    padding: 15px 20px;
}

.revision-card .card-body {
    padding: 20px;
}

.revision-card .card-footer {
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    padding: 15px 20px;
}

/* Landscape card specific styles */
.revision-card-landscape {
    border: 1px solid #e9ecef;
    transition: all 0.3s ease;
    min-height: 180px;
}

.revision-card-landscape:hover {
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
    transform: translateY(-2px);
    border-color: #007bff;
}

.revision-card-landscape .card-header {
    background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
    border-right: 1px solid #dee2e6;
    border-bottom: none;
    padding: 20px;
    min-height: 180px;
}

.revision-card-landscape .card-body {
    padding: 20px;
    border-right: 1px solid #dee2e6;
    min-height: 180px;
}

.revision-card-landscape .card-footer {
    background: #f8f9fa;
    border-top: none;
    border-left: 1px solid #dee2e6;
    padding: 20px;
    min-height: 180px;
}

/* Remove gutters for landscape layout */
.no-gutters {
    margin-right: 0;
    margin-left: 0;
}

.no-gutters > .col,
.no-gutters > [class*="col-"] {
    padding-right: 0;
    padding-left: 0;
}

/* Badge outline styles */
.badge-outline-primary {
    color: #007bff;
    background-color: transparent;
    border: 1px solid #007bff;
}

.badge-outline-info {
    color: #17a2b8;
    background-color: transparent;
    border: 1px solid #17a2b8;
}

.badge-outline-success {
    color: #28a745;
    background-color: transparent;
    border: 1px solid #28a745;
}

.badge-outline-warning {
    color: #007bff;
    background-color: transparent;
    border: 1px solid #007bff;
}

.badge-outline-secondary {
    color: #6c757d;
    background-color: transparent;
    border: 1px solid #6c757d;
}

/* Gap utility for flexbox */
.gap-1 > * + * {
    margin-left: 0.25rem;
}

.gap-2 > * + * {
    margin-left: 0.5rem;
}

/* Badge small size */
.badge-sm {
    font-size: 0.75em;
    padding: 4px 8px;
}

/* Current vs Requested Data Comparison */
.current-data-section {
    background: #f8f9fa;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #007bff;
    transition: all 0.3s ease;
}

.current-data-section:hover {
    background: #e9ecef;
    box-shadow: 0 4px 12px rgba(0,123,255,0.15);
    transform: translateX(-3px);
}

.requested-data-section {
    background: #f0f8ff;
    padding: 15px;
    border-radius: 8px;
    border-left: 4px solid #28a745;
    transition: all 0.3s ease;
}

.requested-data-section:hover {
    background: #e0f2ff;
    box-shadow: 0 4px 12px rgba(40,167,69,0.15);
    transform: translateX(3px);
}

.current-data-section .badge {
    font-size: 0.8em;
    padding: 6px 10px;
}

.requested-data-section .badge {
    font-size: 0.8em;
    padding: 6px 10px;
}

/* Visual separation for comparison */
.current-data-section h6,
.requested-data-section h6 {
    font-weight: 600;
    margin-bottom: 15px;
}

.current-data-section small,
.requested-data-section small {
    font-weight: 500;
    color: #495057;
}

.card-header {
    border-radius: 12px 12px 0 0 !important;
    border-bottom: 1px solid #e9ecef;
    padding: 20px 25px;
}

.card-body {
    padding: 25px;
}

.card-footer {
    background: #f8f9fa;
    border-top: 1px solid #e9ecef;
    border-radius: 0 0 12px 12px;
    padding: 20px 25px;
}

/* Image preview improvements */
.image-preview-container {
    position: relative;
    display: inline-block;
    border-radius: 8px;
    overflow: hidden;
    transition: all 0.3s ease;
}

.image-preview-container:hover {
    transform: scale(1.05);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.image-preview {
    transition: all 0.3s ease;
    border-radius: 8px;
    width: 100%;
    height: auto;
    object-fit: cover;
}

.image-preview-container:hover .image-preview {
    filter: brightness(1.1);
}

.overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: all 0.3s ease;
    border-radius: 8px;
}

.image-preview-container:hover .overlay {
    opacity: 1;
}

.overlay i {
    color: white;
    font-size: 1.5rem;
    text-shadow: 0 2px 4px rgba(0,0,0,0.5);
}

/* Small image previews in cards */
.revision-card-landscape .image-preview-container {
    max-width: 100px;
    margin: 0 auto;
    position: relative;
    cursor: pointer;
    transition: all 0.3s ease;
}

.revision-card-landscape .image-preview {
    max-height: 80px;
    width: 100%;
    height: 80px;
    object-fit: cover;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.revision-card-landscape .overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    border-radius: 8px;
}

.revision-card-landscape .overlay i {
    font-size: 1.2rem;
    color: white;
}

/* Enhanced hover effects for card images */
.revision-card-landscape .image-preview-container:hover {
    transform: scale(1.05);
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
}

.revision-card-landscape .image-preview-container:hover .image-preview {
    filter: brightness(1.1) contrast(1.1);
}

.revision-card-landscape .image-preview-container:hover .overlay {
    opacity: 1;
}

/* Ensure images are clickable */
.revision-card-landscape .image-preview-container {
    pointer-events: auto;
    cursor: pointer !important;
}

.revision-card-landscape .image-preview {
    pointer-events: auto;
    cursor: pointer !important;
}

/* Modal image hover effects */
.image-preview-container {
    position: relative;
    cursor: pointer;
    transition: all 0.3s ease;
}

.image-preview-container:hover {
    transform: scale(1.02);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.image-preview-container:hover .overlay {
    opacity: 1 !important;
}

.image-preview-container .overlay {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(0,0,0,0.3);
    display: flex;
    align-items: center;
    justify-content: center;
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    border-radius: 8px;
}

.image-preview-container .overlay i {
    color: white;
    font-size: 2rem;
}

/* Ensure all modal images are properly styled */
.modal .image-preview-container {
    position: relative;
    cursor: pointer;
    transition: all 0.3s ease;
    border-radius: 8px;
    overflow: hidden;
}

.modal .image-preview-container:hover {
    transform: scale(1.02);
    box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.modal .image-preview-container:hover .overlay {
    opacity: 1 !important;
}

.modal .image-preview {
    width: 100%;
    height: 300px;
    object-fit: cover;
    border-radius: 8px;
    transition: all 0.3s ease;
}

.modal .image-preview-container:hover .image-preview {
    filter: brightness(1.05) contrast(1.05);
}

.no-image-placeholder {
    padding: 40px 20px;
    background: #f8f9fa;
    border: 2px dashed #dee2e6;
    border-radius: 8px;
    color: #6c757d;
}

/* Badge improvements */
.badge {
    font-size: 0.85em;
    padding: 8px 12px;
    border-radius: 20px;
    font-weight: 500;
    transition: all 0.3s ease;
}

.badge:hover {
    transform: scale(1.05);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

/* Animated pending badge */
.badge-warning {
    position: relative;
    overflow: hidden;
}

.badge-warning::before {
    content: '';
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255,255,255,0.3), transparent);
    transition: left 0.5s;
}

.badge-warning:hover::before {
    left: 100%;
}

/* Pulse animation for pending status */
@keyframes pulse-badge {
    0%, 100% { 
        box-shadow: #007bff;;
        transform: scale(1);
    }
    50% { 
        box-shadow: 0 0 0 8px rgba(255,193,7,0);
        transform: scale(1.05);
    }
}

.badge-warning.badge-pill {
    animation: pulse-badge 2s infinite;
}

.badge-warning.badge-pill:hover {
    animation: none;
}

/* Button improvements */
.btn {
    border-radius: 8px;
    font-weight: 500;
    padding: 10px 20px;
    transition: all 0.3s ease;
    border: none;
}

.btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.btn-sm {
    padding: 8px 16px;
    font-size: 0.875rem;
}

/* Modal improvements */
.modal {
    backdrop-filter: blur(5px);
    z-index: 9999 !important;
}

/* Ensure modal is properly positioned and clickable */
#revisionModal {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    width: 100% !important;
    height: 100% !important;
    background-color: rgba(0,0,0,0.8) !important;
    z-index: 9999 !important;
    display: none;
}

/* Make sure modal content is clickable */
#revisionModal .modal-content {
    position: relative;
    z-index: 10000;
    pointer-events: auto;
}

/* Ensure buttons are clickable */
.view-details-btn {
    pointer-events: auto !important;
    cursor: pointer !important;
    position: relative;
    z-index: 1;
}

/* Table improvements */
.table {
    margin-bottom: 0;
}

.table td {
    border-top: 1px solid #f1f3f4;
    padding: 12px 15px;
    vertical-align: middle;
}

.table tr:hover {
    background-color: #f8f9fa;
}

/* Table borderless styling for modal */
.table-borderless td {
    border-top: none;
    padding: 8px 12px;
}

.table-borderless tr:hover {
    background-color: transparent;
}

/* Small table styling */
.table-sm td {
    padding: 6px 10px;
}

/* Alert improvements */
.alert {
    border: none;
    border-radius: 10px;
    padding: 20px 25px;
    margin-bottom: 25px;
}

.alert-info {
    background: linear-gradient(135deg, #d1ecf1 0%, #bee5eb 100%);
    color: #0c5460;
}

.alert-success {
    background: linear-gradient(135deg, #d4edda 0%, #c3e6cb 100%);
    color: #155724;
}

.alert-danger {
    background: linear-gradient(135deg, #f8d7da 0%, #f5c6cb 100%);
    color: #721c24;
}

/* Responsive design */
@media (max-width: 768px) {
    .card-body {
        padding: 15px;
    }
    
    .card-header {
        padding: 15px 20px;
    }
    
    .card-footer {
        padding: 15px 20px;
    }
    
    .btn {
        margin-bottom: 10px;
        width: 100%;
    }
    
    .image-preview {
        max-height: 120px !important;
    }
    
    /* Mobile landscape card adjustments */
    .revision-card-landscape .card-header,
    .revision-card-landscape .card-body,
    .revision-card-landscape .card-footer {
        min-height: auto;
        border-right: none;
        border-left: none;
        border-bottom: 1px solid #dee2e6;
    }
    
    .revision-card-landscape .card-header {
        border-bottom: 1px solid #dee2e6;
    }
    
    .revision-card-landscape .card-body {
        border-right: none;
        border-bottom: 1px solid #dee2e6;
    }
    
    .revision-card-landscape .card-footer {
        border-left: none;
        border-top: 1px solid #dee2e6;
    }
}

@media (max-width: 576px) {
    .modal {
        margin: 5px;
    }
    
    .modal-content {
        padding: 15px;
    }
}

/* Loading spinner */
.loading {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid #f3f3f3;
    border-top: 3px solid #3498db;
    border-radius: 50%;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

/* Fullscreen image modal */
.fullscreen {
    position: fixed !important;
    top: 0 !important;
    left: 0 !important;
    width: 100vw !important;
    height: 100vh !important;
    z-index: 10000 !important;
    background: rgba(0,0,0,0.95) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}

.fullscreen img {
    max-width: 95vw !important;
    max-height: 95vh !important;
    object-fit: contain !important;
    border-radius: 8px;
}

/* Zoomable image modal enhancements */
#zoomableImageModal img {
    transition: transform 0.2s ease-out;
    will-change: transform;
}

#zoomableImageModal .zoom-controls button {
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
}

#zoomableImageModal .zoom-controls button:hover {
    transform: scale(1.1);
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
}

#zoomableImageModal .zoom-controls button:active {
    transform: scale(0.95);
}

/* Zoom level indicator */
#zoomLevel {
    background: rgba(0,0,0,0.5);
    padding: 5px 10px;
    border-radius: 15px;
    display: inline-block;
    font-family: 'Courier New', monospace;
    font-weight: bold;
}

/* Image container for smooth panning */
#zoomableImageModal .image-container {
    overflow: hidden;
    border-radius: 10px;
}

/* Cursor states */
#zoomableImageModal img[style*="cursor: grab"] {
    cursor: grab !important;
}

#zoomableImageModal img[style*="cursor: grabbing"] {
    cursor: grabbing !important;
}

/* Mobile touch improvements */
@media (max-width: 768px) {
    #zoomableImageModal .zoom-controls {
        top: -40px;
        left: 50%;
        transform: translateX(-50%);
        flex-direction: row;
    }
    
    #zoomableImageModal .zoom-controls button {
        width: 35px;
        height: 35px;
        font-size: 16px;
    }
    
    #zoomableImageModal .close-btn {
        top: -40px;
        right: 50%;
        transform: translateX(50%);
    }
}

/* Smooth animations */
* {
    transition: all 0.3s ease;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: #a8a8a8;
}

/* Prevent text overflow in comparison fields */
.current-field, .requested-field {
    overflow: hidden;
    word-wrap: break-word;
    max-width: 100%;
    padding: 10px;
    border-radius: 6px;
    transition: all 0.3s ease;
    position: relative;
}

.current-field:hover {
    background: rgba(0,123,255,0.05);
    transform: scale(1.02);
}

.requested-field:hover {
    background: rgba(40,167,69,0.05);
    transform: scale(1.02);
}

.current-field .badge, .requested-field .badge {
    max-width: 100%;
    white-space: normal;
    word-wrap: break-word;
    overflow-wrap: break-word;
    hyphens: auto;
    display: inline-block;
    vertical-align: top;
    transition: all 0.3s ease;
}

.current-field:hover .badge, .requested-field:hover .badge {
    transform: scale(1.05);
    box-shadow: 0 2px 8px rgba(0,0,0,0.15);
}

/* Ensure proper spacing in comparison rows */
.row.mb-3 {
    margin-bottom: 1rem !important;
}

/* Address field specific styling */
.current-field .badge[style*="word-wrap"], .requested-field .badge[style*="word-wrap"] {
    max-width: 100%;
    word-break: break-word;
    overflow-wrap: break-word;
}

/* Animated comparison arrows */
.comparison-container .fas.fa-arrow-right {
    transition: all 0.3s ease;
    font-size: 1.2rem;
}

.comparison-container .row:hover .fas.fa-arrow-right {
    transform: translateX(5px) scale(1.2);
    color: #28a745 !important;
}

/* Highlight changed fields with pulse animation */
@keyframes pulse-highlight {
    0%, 100% { box-shadow: 0 0 0 0 rgba(40,167,69,0.4); }
    50% { box-shadow: 0 0 0 8px rgba(40,167,69,0); }
}

.requested-field .badge {
    animation: pulse-highlight 2s infinite;
}

/* Stop animation on hover */
.requested-field:hover .badge {
    animation: none;
}

/* Interactive comparison container */
.comparison-container {
    position: relative;
}

.comparison-container .row {
    transition: all 0.3s ease;
    padding: 5px;
    border-radius: 8px;
    margin-left: -5px;
    margin-right: -5px;
}

.comparison-container .row:hover {
    background: rgba(0,123,255,0.03);
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

/* Badge highlight on parent hover */
.row:hover .badge {
    box-shadow: 0 2px 8px rgba(0,0,0,0.1);
}

/* Smooth transitions for all interactive elements */
* {
    transition: transform 0.2s ease, box-shadow 0.2s ease, background-color 0.2s ease;
}

/* Card entrance animation */
@keyframes slideInUp {
    from {
        opacity: 0;
        transform: translateY(30px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.revision-card-landscape {
    animation: slideInUp 0.5s ease-out;
    animation-fill-mode: both;
}

/* Stagger animation for multiple cards */
.revision-card-landscape:nth-child(1) { animation-delay: 0.1s; }
.revision-card-landscape:nth-child(2) { animation-delay: 0.2s; }
.revision-card-landscape:nth-child(3) { animation-delay: 0.3s; }
.revision-card-landscape:nth-child(4) { animation-delay: 0.4s; }
.revision-card-landscape:nth-child(5) { animation-delay: 0.5s; }

/* Interactive TDN/PIN badges */
.text-success, .text-info {
    transition: all 0.3s ease;
}

.d-flex.align-items-center:hover .text-success,
.d-flex.align-items-center:hover .text-info {
    transform: scale(1.1);
    text-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Make icons more interactive */
.fas {
    transition: all 0.3s ease;
}

.d-flex.align-items-center:hover .fas {
    transform: rotate(5deg) scale(1.2);
}

/* Interactive timestamp */
.text-muted {
    transition: all 0.3s ease;
}

.d-flex.align-items-center:hover .text-muted {
    color: #495057 !important;
}

/* Glowing effect on focus */
.revision-card-landscape:focus-within {
    box-shadow: 0 0 0 3px rgba(0,123,255,0.25);
    border-color: #007bff;
}

/* Interactive documentation section */
.image-preview-container {
    position: relative;
}

.image-preview-container::after {
    content: '🔍 Click to zoom';
    position: absolute;
    bottom: 10px;
    left: 50%;
    transform: translateX(-50%);
    background: rgba(0,0,0,0.7);
    color: white;
    padding: 5px 10px;
    border-radius: 15px;
    font-size: 0.75rem;
    opacity: 0;
    transition: opacity 0.3s ease;
    pointer-events: none;
    white-space: nowrap;
}

.image-preview-container:hover::after {
    opacity: 1;
}

/* Tooltip for change indicator */
.change-indicator {
    cursor: help;
}

.change-indicator i {
    animation: bounce 1s infinite;
}

@keyframes bounce {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-3px); }
}

/* Ripple effect for buttons */
.view-details-btn {
    position: relative;
    overflow: hidden;
}

.ripple {
    position: absolute;
    border-radius: 50%;
    background: rgba(255,255,255,0.5);
    transform: scale(0);
    animation: ripple-animation 0.6s ease-out;
    pointer-events: none;
}

@keyframes ripple-animation {
    to {
        transform: scale(4);
        opacity: 0;
    }
}

/* Enhanced button states */
.btn-success:active {
    transform: scale(0.95) !important;
    box-shadow: 0 2px 4px rgba(40,167,69,0.3) !important;
}

.btn-danger:active {
    transform: scale(0.95) !important;
    box-shadow: 0 2px 4px rgba(220,53,69,0.3) !important;
}

.btn-primary:active {
    transform: scale(0.95) !important;
    box-shadow: 0 2px 4px rgba(0,123,255,0.3) !important;
}

/* Interactive revision reason section */
.comparison-container:hover {
    background: linear-gradient(to right, rgba(0,123,255,0.02), rgba(40,167,69,0.02));
    border-radius: 8px;
    padding: 10px;
    margin: -10px;
}

/* Smooth scroll behavior */
html {
    scroll-behavior: smooth;
}

/* Focus visible for accessibility */
button:focus-visible,
a:focus-visible {
    outline: 3px solid rgba(0,123,255,0.5);
    outline-offset: 2px;
}

/* Loading spinner animation */
@keyframes spin-fast {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.spinner-border-sm {
    animation: spin-fast 0.6s linear infinite;
}

/* Disabled button state */
button:disabled {
    opacity: 0.6;
    cursor: not-allowed !important;
    transform: none !important;
}

button:disabled:hover {
    transform: none !important;
    box-shadow: none !important;
}

/* Progress bar for processing */
@keyframes progress-bar {
    0% { width: 0%; }
    50% { width: 70%; }
    100% { width: 100%; }
}

.processing-bar {
    position: fixed;
    top: 0;
    left: 0;
    height: 3px;
    background: linear-gradient(90deg, #007bff, #28a745);
    animation: progress-bar 2s ease-out;
    z-index: 99999;
}

/* Fade-in effect for comparison sections */
@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(10px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.current-field, .requested-field {
    animation: fadeIn 0.5s ease-out;
}

.current-field {
    animation-delay: 0.1s;
}

.requested-field {
    animation-delay: 0.2s;
}

/* Tooltip styles */
[data-tooltip] {
    position: relative;
    cursor: help;
}

[data-tooltip]::before {
    content: attr(data-tooltip);
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%) translateY(-5px);
    background: rgba(0,0,0,0.9);
    color: white;
    padding: 8px 12px;
    border-radius: 6px;
    font-size: 0.75rem;
    white-space: nowrap;
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s, transform 0.3s;
    z-index: 1000;
}

[data-tooltip]::after {
    content: '';
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%);
    border: 5px solid transparent;
    border-top-color: rgba(0,0,0,0.9);
    opacity: 0;
    pointer-events: none;
    transition: opacity 0.3s;
}

[data-tooltip]:hover::before,
[data-tooltip]:hover::after {
    opacity: 1;
    transform: translateX(-50%) translateY(-10px);
}

/* Interactive card header glow */
.revision-card-landscape .card-header:hover {
    background: linear-gradient(135deg, #e9ecef 0%, #f8f9fa 100%);
    box-shadow: inset 0 0 20px rgba(0,123,255,0.1);
}

/* Notification dot for new changes */
.change-dot {
    width: 8px;
    height: 8px;
    background: #28a745;
    border-radius: 50%;
    display: inline-block;
    margin-left: 5px;
    animation: pulse-dot 1.5s infinite;
}

@keyframes pulse-dot {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(40,167,69,0.7);
    }
    50% {
        box-shadow: 0 0 0 5px rgba(40,167,69,0);
    }
}

/* Interactive status badge in header */
.badge.badge-warning:hover {
    background:   #007bff !important;
    cursor: pointer;
}

/* Simple Approval Modal Styles */
.custom-modal {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    z-index: 10000;
    display: flex;
    align-items: center;
    justify-content: center;
}

.custom-modal-overlay {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: rgba(0,0,0,0.6);
    animation: fadeIn 0.2s ease;
}

.approval-modal-simple {
    position: relative;
    background: white;
    border-radius: 12px;
    max-width: 450px;
    width: 90%;
    box-shadow: 0 10px 40px rgba(0,0,0,0.3);
    animation: modalSlideIn 0.3s ease;
    z-index: 10001;
}

@keyframes modalSlideIn {
    0% {
        opacity: 0;
        transform: scale(0.9) translateY(-20px);
    }
    100% {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
}

@keyframes fadeIn {
    from { opacity: 0; }
    to { opacity: 1; }
}

.modal-body-simple {
    padding: 40px 30px 30px;
}

.icon-circle {
    display: inline-block;
}

.icon-circle i {
    filter: drop-shadow(0 2px 4px rgba(40,167,69,0.3));
}

.modal-footer-simple {
    padding: 20px 30px 30px;
    display: flex;
    justify-content: center;
    gap: 15px;
}

.modal-footer-simple .btn {
    min-width: 100px;
    font-weight: 500;
    border: none;
    transition: all 0.2s ease;
}

.modal-footer-simple .btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
}

.modal-footer-simple .btn:active {
    transform: translateY(0);
}

/* Modal close animation */
.custom-modal.closing .approval-modal-simple {
    animation: modalSlideOut 0.2s ease forwards;
}

.custom-modal.closing .custom-modal-overlay {
    animation: fadeOut 0.2s ease forwards;
}

@keyframes modalSlideOut {
    0% {
        opacity: 1;
        transform: scale(1) translateY(0);
    }
    100% {
        opacity: 0;
        transform: scale(0.9) translateY(-20px);
    }
}

@keyframes fadeOut {
    to { opacity: 0; }
}

/* Responsive */
@media (max-width: 576px) {
    .approval-modal-simple {
        width: 95%;
    }
    
    .modal-body-simple {
        padding: 30px 20px 20px;
    }
    
    .modal-footer-simple {
        padding: 15px 20px 25px;
        flex-direction: column;
    }
    
    .modal-footer-simple .btn {
        width: 100%;
    }
}
</style>

<!-- Approval Modal JavaScript -->
<script>
// Global variable for approval form ID
let currentRevisionId = null;

// Open approval modal
function openApprovalModal(revisionId) {
    console.log('openApprovalModal called for revision:', revisionId);
    
    // Store the revision ID
    currentRevisionId = revisionId;
    
    // Verify form exists
    const form = document.getElementById('approvalForm_' + revisionId);
    console.log('Form found:', form);
    
    if (!form) {
        console.error('Form not found for revision:', revisionId);
        alert('Error: Form not found. Please refresh the page.');
        return;
    }
    
    // Show modal
    const modal = document.getElementById('approvalModal');
    if (modal) {
        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        console.log('Modal displayed');
    } else {
        console.error('Modal not found!');
        alert('Error: Modal not found. Please refresh the page.');
    }
}

// Close approval modal
function closeApprovalModal() {
    const modal = document.getElementById('approvalModal');
    modal.classList.add('closing');
    
    setTimeout(() => {
        modal.style.display = 'none';
        modal.classList.remove('closing');
        document.body.style.overflow = 'auto';
        currentRevisionId = null;
    }, 200);
}

// Confirm approval
function confirmApproval() {
    console.log('confirmApproval called');
    console.log('Current revision ID:', currentRevisionId);
    
    if (!currentRevisionId) {
        console.error('No revision ID stored!');
        alert('Error: Revision ID not found. Please refresh the page and try again.');
        return;
    }
    
    // Get the form
    const form = document.getElementById('approvalForm_' + currentRevisionId);
    console.log('Form retrieved:', form);
    
    if (form) {
        console.log('Submitting form for revision ID:', currentRevisionId);
        
        // Close modal
        closeApprovalModal();
        
        // Submit the form
        form.submit();
    } else {
        console.error('Form not found for revision ID:', currentRevisionId);
        alert('Error: Form not found. Please refresh the page and try again.');
    }
}

// Close modal when clicking overlay or pressing Escape
document.addEventListener('DOMContentLoaded', function() {
    const modal = document.getElementById('approvalModal');
    if (modal) {
        modal.addEventListener('click', function(e) {
            if (e.target === this || e.target.classList.contains('custom-modal-overlay')) {
                closeApprovalModal();
            }
        });
    }
    
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            const modal = document.getElementById('approvalModal');
            if (modal && modal.style.display === 'flex') {
                closeApprovalModal();
            }
        }
    });
});

// Make functions globally accessible
window.openApprovalModal = openApprovalModal;
window.closeApprovalModal = closeApprovalModal;
window.confirmApproval = confirmApproval;
</script>

<!-- Detailed Revision Modal JavaScript -->
<script>
console.log('Revision modal script loading...');

// Open detailed revision modal
function openRevisionModal(revisionData) {
    console.log('Opening revision modal with data:', revisionData);
    console.log('Property photo URL:', revisionData.property_photo);
    console.log('Upload ID URL:', revisionData.upload_your_id);
    
    // Validate revisionData
    if (!revisionData) {
        console.error('No revision data provided');
        alert('Error: No revision data available.');
        return;
    }
    
    var modal = document.getElementById('revisionModal');
    var modalContent = document.getElementById('modalContent');
    
    if (!modal || !modalContent) {
        console.error('Modal elements not found!');
        console.error('Modal element:', modal);
        console.error('ModalContent element:', modalContent);
        alert('Error: Modal elements not found. Please refresh the page.');
        return;
    }
    
    // Ensure modal is properly displayed
    modal.style.display = 'block';
    modal.style.opacity = '0';
    modal.style.transition = 'opacity 0.3s ease';
    
    // Trigger reflow to ensure transition works
    modal.offsetHeight;
    
    // Fade in the modal
    modal.style.opacity = '1';
    
    // Create detailed HTML content with improved layout
    var content = `
        <!-- Owner and Property Information -->
        <div class="row mb-4">
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <table class="table table-sm table-borderless">
                            <tbody>
                                <tr>
                                    <td width="30%"><strong>Name:</strong></td>
                                    <td>${revisionData.owner_name || 'N/A'}</td>
                                </tr>
                                <tr>
                                    <td><strong>TDN:</strong></td>
                                    <td><span class="badge badge-light">${revisionData.tdn || 'N/A'}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>PIN:</strong></td>
                                    <td><span class="badge badge-light">${revisionData.pin || 'N/A'}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <table class="table table-sm table-borderless">
                            <tbody>
                                <tr>
                                    <td width="30%"><strong>Property PIN:</strong></td>
                                    <td><span class="badge badge-secondary">${revisionData.property_pin || 'N/A'}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Property Kind:</strong></td>
                                    <td><span class="badge badge-info">${revisionData.current_property_kind || 'N/A'}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Classification:</strong></td>
                                    <td><span class="badge badge-secondary">${revisionData.current_classification || 'N/A'}</span></td>
                                </tr>
                                <tr>
                                    <td><strong>Unit Value:</strong></td>
                                    <td><span class="badge badge-success">₱${parseFloat(revisionData.current_unit_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Current vs Requested Changes Comparison -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <div class="row">
                            <!-- Current Data -->
                            <div class="col-lg-6">
                                <div class="current-data-section">
                                    <h6 class="text-center mb-3">
                                        <i class="fas fa-home text-primary mr-2"></i> Current Data
                                    </h6>
                                    <div class="row">
                                        <div class="col-12 mb-3">
                                            <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                <span><strong>Property Kind:</strong></span>
                                                <span class="badge badge-info">${revisionData.current_property_kind || 'N/A'}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                <span><strong>Classification:</strong></span>
                                                <span class="badge badge-secondary">${revisionData.current_classification || 'N/A'}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                <span><strong>Unit Value:</strong></span>
                                                <span class="badge badge-success">₱${parseFloat(revisionData.current_unit_value || 0).toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                <span><strong>Property PIN:</strong></span>
                                                <span class="badge badge-secondary">${revisionData.property_pin || 'N/A'}</span>
                                            </div>
                                        </div>
                                        <div class="col-12 mb-3">
                                            <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                <span><strong>Owner Name:</strong></span>
                                                <span class="badge badge-light">${revisionData.owner_name || 'N/A'}</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Requested Changes -->
                            <div class="col-lg-6">
                                <div class="requested-data-section">
                                    <h6 class="text-center mb-3">
                                        <i class="fas fa-edit text-success mr-2"></i> Requested Changes
                                    </h6>
                                    <div class="row">
                                        ${revisionData.new_property_kind ? `
                                            <div class="col-12 mb-3">
                                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                    <span><strong>Property Kind:</strong></span>
                                                    <span class="badge badge-outline-primary">${revisionData.new_property_kind}</span>
                                                </div>
                                            </div>
                                        ` : ''}
                                        ${revisionData.new_classification ? `
                                            <div class="col-12 mb-3">
                                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                    <span><strong>Classification:</strong></span>
                                                    <span class="badge badge-outline-info">${revisionData.new_classification}</span>
                                                </div>
                                            </div>
                                        ` : ''}
                                        ${revisionData.new_unit_value ? `
                                            <div class="col-12 mb-3">
                                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                    <span><strong>Unit Value:</strong></span>
                                                    <span class="badge badge-outline-success">₱${parseFloat(revisionData.new_unit_value).toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                                                </div>
                                            </div>
                                        ` : ''}
                                        ${revisionData.new_owner_name ? `
                                            <div class="col-12 mb-3">
                                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                    <span><strong>New Owner Name:</strong></span>
                                                    <span class="badge badge-outline-warning">${revisionData.new_owner_name}</span>
                                                </div>
                                            </div>
                                        ` : ''}
                                        ${revisionData.new_owner_address ? `
                                            <div class="col-12 mb-3">
                                                <div class="p-3 bg-light rounded">
                                                    <strong>Owner Address:</strong><br>
                                                    <span class="text-muted">${(() => {
                                                        // Construct address from address selector data if available
                                                        let requested_address = revisionData.new_owner_address;
                                                        if (revisionData.street_address || revisionData.barangay_text || 
                                                            revisionData.city_text || revisionData.province_text || 
                                                            revisionData.region_text) {
                                                            
                                                            let address_parts = [];
                                                            
                                                            // Add street address if provided
                                                            if (revisionData.street_address) {
                                                                address_parts.push(revisionData.street_address);
                                                            }
                                                            
                                                            // Add barangay if provided
                                                            if (revisionData.barangay_text) {
                                                                address_parts.push(revisionData.barangay_text);
                                                            }
                                                            
                                                            // Add city if provided
                                                            if (revisionData.city_text) {
                                                                address_parts.push(revisionData.city_text);
                                                            } else {
                                                                address_parts.push('Bago City'); // Default city
                                                            }
                                                            
                                                            // Add province if provided
                                                            if (revisionData.province_text) {
                                                                address_parts.push(revisionData.province_text);
                                                            } else {
                                                                address_parts.push('Negros Occidental'); // Default province
                                                            }
                                                            
                                                            // Add region if provided
                                                            if (revisionData.region_text) {
                                                                address_parts.push(revisionData.region_text);
                                                            }
                                                            
                                                            requested_address = address_parts.join(', ');
                                                        }
                                                        return requested_address;
                                                    })()}</span>
                                                </div>
                                            </div>
                                        ` : ''}
                                        ${revisionData.new_owner_contact ? `
                                            <div class="col-12 mb-3">
                                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                    <span><strong>Owner Contact:</strong></span>
                                                    <span class="badge badge-outline-info">${revisionData.new_owner_contact}</span>
                                                </div>
                                            </div>
                                        ` : ''}
                                        ${revisionData.revision_types ? `
                                            <div class="col-12 mb-3">
                                                <div class="d-flex justify-content-between align-items-center p-3 bg-light rounded">
                                                    <span><strong>Revision Types:</strong></span>
                                                    <div>
                                                        ${JSON.parse(revisionData.revision_types || '[]').map(type => 
                                                            `<span class="badge badge-secondary mr-1">${type.charAt(0).toUpperCase() + type.slice(1)}</span>`
                                                        ).join('')}
                                                    </div>
                                                </div>
                                            </div>
                                        ` : ''}
                                        ${revisionData.new_coowner_data ? `
                                            <div class="col-12 mb-3">
                                                <div class="p-3 bg-light rounded">
                                                    <span><strong>New Co-owner:</strong></span>
                                                    ${(() => {
                                                        const coowner = JSON.parse(revisionData.new_coowner_data || '{}');
                                                        const name = [coowner.lastname, coowner.firstname, coowner.middlename].filter(Boolean).join(', ');
                                                        return `
                                                            <div class="mt-2">
                                                                ${name ? `<div><span class="badge badge-outline-secondary">${name}</span></div>` : ''}
                                                                ${coowner.contact ? `<div class="mt-1"><small class="text-muted">Contact: ${coowner.contact}</small></div>` : ''}
                                                                ${coowner.address ? `<div class="mt-1"><small class="text-muted">Address: ${coowner.address}</small></div>` : ''}
                                                            </div>
                                                        `;
                                                    })()}
                                                </div>
                                            </div>
                                        ` : ''}
                                    </div>
                                    ${!revisionData.new_property_kind && !revisionData.new_classification && !revisionData.new_unit_value && !revisionData.new_owner_name && !revisionData.new_owner_address && !revisionData.new_owner_contact && !revisionData.revision_types && !revisionData.new_coowner_data ? 
                                        '<div class="text-center text-muted py-4"><i class="fas fa-info-circle mr-2"></i>No changes requested</div>' : ''
                                    }
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Revision Reason -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-body">
                        <p class="mb-0 text-justify">${revisionData.revision_reason || 'No reason provided'}</p>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Documentation Section -->
        <div class="row">
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-body">
                        <div class="row">
                            <div class="col-lg-6 col-md-6 mb-4">
                                <div class="text-center">
                                    <h6 class="mb-3"><i class="fas fa-image text-primary mr-2"></i> Property Photo</h6>
                                    ${(() => {
                                        // Enhanced property photo field detection in modal
                                        let propertyPhotoField = revisionData.property_photos || revisionData.property_photo || revisionData.property_images || revisionData.property_image;
                                        
                                        console.log('Modal property photo field:', propertyPhotoField);
                                        
                                        // Return the complete HTML for this section
                                        if (propertyPhotoField && propertyPhotoField.trim() !== '') {
                                            // Handle multiple photos (comma-separated)
                                            let photos = propertyPhotoField.split(',');
                                            let photoCount = photos.length;
                                            let firstPhoto = photos[0].trim();
                                            
                                            console.log('Modal photos:', photos);
                                            console.log('Modal photo count:', photoCount);
                                            console.log('Modal first photo:', firstPhoto);
                                            
                                            if (photoCount > 1) {
                                                // Multiple photos - show all photos in a grid
                                                let photosGrid = '<div class="row">';
                                                photos.forEach((photo, index) => {
                                                    let trimmedPhoto = photo.trim();
                                                    photosGrid += `
                                                        <div class="col-6 col-md-4 mb-3">
                                                            <div class="image-preview-container" style="position: relative; cursor: pointer;" onclick="openImageModal('${trimmedPhoto}', 'Property Photos', '${propertyPhotoField}', ${index});">
                                                                <img src="${trimmedPhoto}" alt="Property Photo ${index + 1}" class="img-fluid rounded image-preview" style="height: 120px; cursor: pointer; border: 2px solid #28a745; box-shadow: 0 2px 4px rgba(0,0,0,0.1); width: 100%; object-fit: cover;">
                                                                <div class="overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; pointer-events: none;">
                                                                    <i class="fas fa-search-plus text-white"></i>
                                                                </div>
                                                                <!-- Photo number badge -->
                                                                <div class="photo-count-badge" style="position: absolute; top: 5px; right: 5px; background: #007bff; color: white; border-radius: 50%; width: 25px; height: 25px; display: flex; align-items: center; justify-content: center; font-size: 12px; font-weight: bold;">
                                                                    ${index + 1}
                                                                </div>
                                                            </div>
                                                        </div>`;
                                                });
                                                photosGrid += '</div>';
                                                photosGrid += `<div class="mt-3">
                                                    <span class="badge badge-info">
                                                        <i class="fas fa-images mr-1"></i> ${photoCount} Photos
                                                    </span>
                                                </div>
                                                <p class="text-muted mt-2 small">Click any image to view in gallery</p>`;
                                                return photosGrid;
                                            } else {
                                                // Single photo
                                                return `<div class="image-preview-container" style="position: relative; cursor: pointer;" onclick="openImageModal('${firstPhoto}', 'Property Photo');">
                                                    <img src="${firstPhoto}" alt="Property Photo" class="img-fluid rounded image-preview" style="max-height: 300px; cursor: pointer; border: 2px solid #28a745; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 100%; object-fit: cover;">
                                                    <div class="overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; pointer-events: none;">
                                                        <i class="fas fa-search-plus text-white"></i>
                                                    </div>
                                                </div>
                                                <div class="mt-3">
                                                    <a href="${firstPhoto}" download class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-download mr-1"></i> Download
                                                    </a>
                                                </div>
                                                <p class="text-muted mt-2 small">Click image to view larger</p>`;
                                            }
                                        } else {
                                            return `<div class="no-image-placeholder">
                                                <i class="fas fa-image fa-3x text-muted"></i>
                                                <p class="text-muted mt-2">No property photo uploaded</p>
                                            </div>`;
                                        }
                                    })()}
                                </div>
                            </div>
                            <div class="col-lg-6 col-md-6 mb-4">
                                <div class="text-center">
                                    <h6 class="mb-3"><i class="fas fa-file-upload text-primary mr-2"></i> ID Document</h6>
                                    ${revisionData.upload_your_id && revisionData.upload_your_id.trim() !== '' ? 
                                        `<div class="image-preview-container" style="position: relative; cursor: pointer;" onclick="openImageModal('${revisionData.upload_your_id}', 'ID Document');">
                                            <img src="${revisionData.upload_your_id}" alt="ID Document" class="img-fluid rounded image-preview" style="max-height: 300px; cursor: pointer; border: 2px solid #007bff; box-shadow: 0 4px 8px rgba(0,0,0,0.1); width: 100%; object-fit: cover;">
                                            <div class="overlay" style="position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; opacity: 0; transition: opacity 0.3s; pointer-events: none;">
                                                <i class="fas fa-search-plus text-white"></i>
                                            </div>
                                        </div>
                                        <div class="mt-3">
                                            <a href="${revisionData.upload_your_id}" download class="btn btn-sm btn-outline-primary">
                                                <i class="fas fa-download mr-1"></i> Download
                                            </a>
                                        </div>
                                        <p class="text-muted mt-2 small">Click image to view larger</p>` : 
                                        `<div class="no-image-placeholder">
                                            <i class="fas fa-file-upload fa-3x text-muted"></i>
                                            <p class="text-muted mt-2">No ID document uploaded</p>
                                        </div>`
                                    }
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="row mt-4">
            <div class="col-12 text-center">
                <button onclick="closeModal()" class="btn btn-secondary btn-lg px-5 mr-3">
                    <i class="fas fa-times mr-2"></i> Close Modal
                </button>
                <button onclick="rejectRevision('${revisionData.id || 'N/A'}')" class="btn btn-danger btn-lg px-5">
                    <i class="fas fa-times mr-2"></i> Reject
                </button>
            </div>
        </div>
    `;
    
    modalContent.innerHTML = content;
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden';
    
    console.log('Revision modal opened successfully');
}


// Open zoomable image modal for photos
function openImageModal(imageSrc, title, allImages = null, startIndex = 0) {
    console.log('openImageModal called with:', imageSrc, title, allImages, 'startIndex:', startIndex);
    
    // Remove any existing modal
    var existingModal = document.getElementById('zoomableImageModal');
    if (existingModal) {
        document.body.removeChild(existingModal);
    }
    
    // Create a zoomable image viewer modal
    var imageModal = document.createElement('div');
    imageModal.id = 'zoomableImageModal';
    imageModal.style.cssText = 'position: fixed; z-index: 10000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.95); display: flex; align-items: center; justify-content: center; backdrop-filter: blur(5px);';
    
    var imageContainer = document.createElement('div');
    imageContainer.style.cssText = 'position: relative; max-width: 95%; max-height: 95%; text-align: center; overflow: hidden;';
    
    // Close button (top right)
    var closeBtn = document.createElement('button');
    closeBtn.innerHTML = '<i class="fas fa-times"></i>';
    closeBtn.style.cssText = 'position: absolute; top: 20px; right: 20px; background: rgba(220,53,69,0.9); border: none; color: white; font-size: 20px; cursor: pointer; z-index: 10001; width: 50px; height: 50px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(0,0,0,0.3);';
    closeBtn.onmouseover = function() { 
        this.style.background = 'rgba(220,53,69,1)'; 
        this.style.transform = 'scale(1.1)';
    };
    closeBtn.onmouseout = function() { 
        this.style.background = 'rgba(220,53,69,0.9)'; 
        this.style.transform = 'scale(1)';
    };
    closeBtn.onclick = function() {
        document.body.removeChild(imageModal);
    };
    
    // Zoom controls
    var zoomControls = document.createElement('div');
    zoomControls.style.cssText = 'position: absolute; top: -50px; left: -10px; display: flex; gap: 10px; z-index: 10001;';
    
    var zoomInBtn = document.createElement('button');
    zoomInBtn.innerHTML = '<i class="fas fa-search-plus"></i>';
    zoomInBtn.style.cssText = 'background: rgba(255,255,255,0.2); border: none; color: white; font-size: 18px; cursor: pointer; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;';
    zoomInBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
    zoomInBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.2)'; };
    
    var zoomOutBtn = document.createElement('button');
    zoomOutBtn.innerHTML = '<i class="fas fa-search-minus"></i>';
    zoomOutBtn.style.cssText = 'background: rgba(255,255,255,0.2); border: none; color: white; font-size: 18px; cursor: pointer; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;';
    zoomOutBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
    zoomOutBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.2)'; };
    
    var resetBtn = document.createElement('button');
    resetBtn.innerHTML = '<i class="fas fa-expand-arrows-alt"></i>';
    resetBtn.style.cssText = 'background: rgba(255,255,255,0.2); border: none; color: white; font-size: 18px; cursor: pointer; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;';
    resetBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
    resetBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.2)'; };
    
    // Handle multiple images or single image
    var imageContainer = document.createElement('div');
    imageContainer.style.cssText = 'position: relative; max-width: 100%; max-height: 100%;';
    
    if (allImages && allImages.includes(',')) {
        // Multiple images - create image gallery
        var images = allImages.split(',');
        var currentImageIndex = startIndex || 0;
        
        // Create image element
        var img = document.createElement('img');
        img.src = images[currentImageIndex].trim();
        img.alt = title;
        img.style.cssText = 'max-width: 100%; max-height: 100%; border-radius: 10px; box-shadow: 0 20px 60px rgba(0,0,0,0.5); transition: transform 0.3s ease; cursor: grab; user-select: none;';
        img.draggable = false;
        
        // Navigation buttons for multiple images
        var navContainer = document.createElement('div');
        navContainer.style.cssText = 'position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); display: flex; gap: 10px; z-index: 10001;';
        
        var prevBtn = document.createElement('button');
        prevBtn.innerHTML = '<i class="fas fa-chevron-left"></i>';
        prevBtn.style.cssText = 'background: rgba(255,255,255,0.2); border: none; color: white; font-size: 18px; cursor: pointer; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;';
        prevBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
        prevBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.2)'; };
        
        var nextBtn = document.createElement('button');
        nextBtn.innerHTML = '<i class="fas fa-chevron-right"></i>';
        nextBtn.style.cssText = 'background: rgba(255,255,255,0.2); border: none; color: white; font-size: 18px; cursor: pointer; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease;';
        nextBtn.onmouseover = function() { this.style.background = 'rgba(255,255,255,0.3)'; };
        nextBtn.onmouseout = function() { this.style.background = 'rgba(255,255,255,0.2)'; };
        
        // Image counter
        var counter = document.createElement('div');
        counter.style.cssText = 'background: rgba(0,0,0,0.7); color: white; padding: 8px 16px; border-radius: 20px; font-size: 14px; font-weight: bold;';
        counter.textContent = '1 / ' + images.length;
        
        // Navigation functions
        function updateImage() {
            console.log('Updating image to index:', currentImageIndex, 'Image:', images[currentImageIndex]);
            img.src = images[currentImageIndex].trim();
            counter.textContent = (currentImageIndex + 1) + ' / ' + images.length;
            prevBtn.style.display = currentImageIndex === 0 ? 'none' : 'flex';
            nextBtn.style.display = currentImageIndex === images.length - 1 ? 'none' : 'flex';
        }
        
        prevBtn.onclick = function(e) {
            e.stopPropagation();
            if (currentImageIndex > 0) {
                currentImageIndex--;
                updateImage();
            }
        };
        
        nextBtn.onclick = function(e) {
            e.stopPropagation();
            if (currentImageIndex < images.length - 1) {
                currentImageIndex++;
                updateImage();
            }
        };
        
        navContainer.appendChild(prevBtn);
        navContainer.appendChild(counter);
        navContainer.appendChild(nextBtn);
        
        imageContainer.appendChild(img);
        imageContainer.appendChild(navContainer);
        
        // Initialize navigation
        updateImage();
        
    } else {
        // Single image
        var img = document.createElement('img');
        img.src = imageSrc;
        img.alt = title;
        img.style.cssText = 'max-width: 100%; max-height: 100%; border-radius: 10px; box-shadow: 0 20px 60px rgba(0,0,0,0.5); transition: transform 0.3s ease; cursor: grab; user-select: none;';
        img.draggable = false;
        imageContainer.appendChild(img);
    }
    
    // Zoom and pan variables
    var scale = 1;
    var isDragging = false;
    var startX = 0;
    var startY = 0;
    var translateX = 0;
    var translateY = 0;
    
    // Zoom in function
    zoomInBtn.onclick = function(e) {
        e.stopPropagation();
        scale = Math.min(scale * 1.2, 5);
        updateTransform();
    };
    
    // Zoom out function
    zoomOutBtn.onclick = function(e) {
        e.stopPropagation();
        scale = Math.max(scale / 1.2, 0.5);
        updateTransform();
    };
    
    // Reset function
    resetBtn.onclick = function(e) {
        e.stopPropagation();
        scale = 1;
        translateX = 0;
        translateY = 0;
        updateTransform();
    };
    
    // Update transform
    function updateTransform() {
        img.style.transform = `scale(${scale}) translate(${translateX}px, ${translateY}px)`;
    }
    
    // Mouse wheel zoom
    img.onwheel = function(e) {
        e.preventDefault();
        var delta = e.deltaY > 0 ? 0.9 : 1.1;
        scale = Math.max(0.5, Math.min(5, scale * delta));
        updateTransform();
    };
    
    // Mouse drag to pan
    img.onmousedown = function(e) {
        if (scale > 1) {
            isDragging = true;
            startX = e.clientX - translateX;
            startY = e.clientY - translateY;
            img.style.cursor = 'grabbing';
        }
    };
    
    document.onmousemove = function(e) {
        if (isDragging) {
            e.preventDefault();
            translateX = e.clientX - startX;
            translateY = e.clientY - startY;
            updateTransform();
        }
    };
    
    document.onmouseup = function() {
        isDragging = false;
        img.style.cursor = scale > 1 ? 'grab' : 'default';
    };
    
    // Touch events for mobile
    var lastTouchDistance = 0;
    var lastTouchX = 0;
    var lastTouchY = 0;
    
    img.ontouchstart = function(e) {
        if (e.touches.length === 2) {
            // Pinch zoom
            var touch1 = e.touches[0];
            var touch2 = e.touches[1];
            lastTouchDistance = Math.sqrt(Math.pow(touch2.clientX - touch1.clientX, 2) + Math.pow(touch2.clientY - touch1.clientY, 2));
        } else if (e.touches.length === 1) {
            // Single touch pan
            var touch = e.touches[0];
            lastTouchX = touch.clientX;
            lastTouchY = touch.clientY;
        }
    };
    
    img.ontouchmove = function(e) {
        e.preventDefault();
        if (e.touches.length === 2) {
            // Pinch zoom
            var touch1 = e.touches[0];
            var touch2 = e.touches[1];
            var distance = Math.sqrt(Math.pow(touch2.clientX - touch1.clientX, 2) + Math.pow(touch2.clientY - touch1.clientY, 2));
            if (lastTouchDistance > 0) {
                var delta = distance / lastTouchDistance;
                scale = Math.max(0.5, Math.min(5, scale * delta));
                updateTransform();
            }
            lastTouchDistance = distance;
        } else if (e.touches.length === 1 && scale > 1) {
            // Single touch pan
            var touch = e.touches[0];
            translateX += touch.clientX - lastTouchX;
            translateY += touch.clientY - lastTouchY;
            updateTransform();
            lastTouchX = touch.clientX;
            lastTouchY = touch.clientY;
        }
    };
    
    img.ontouchend = function(e) {
        lastTouchDistance = 0;
    };
    
    // Title and zoom level indicator
    var titleDiv = document.createElement('div');
    titleDiv.innerHTML = '<h4 style="color: white; margin-top: 25px; font-weight: 500; text-shadow: 0 2px 4px rgba(0,0,0,0.5);">' + title + '</h4><div id="zoomLevel" style="color: white; font-size: 14px; margin-top: 10px;">Zoom: 100%</div>';
    
    // Update zoom level display
    function updateZoomLevel() {
        var zoomLevelDiv = document.getElementById('zoomLevel');
        if (zoomLevelDiv) {
            zoomLevelDiv.textContent = 'Zoom: ' + Math.round(scale * 100) + '%';
        }
    }
    
    // Enhanced update transform with zoom level
    var originalUpdateTransform = updateTransform;
    updateTransform = function() {
        originalUpdateTransform();
        updateZoomLevel();
    };
    
    // Assemble the modal
    zoomControls.appendChild(zoomInBtn);
    zoomControls.appendChild(zoomOutBtn);
    zoomControls.appendChild(resetBtn);
    
    var modalContainer = document.createElement('div');
    modalContainer.style.cssText = 'position: relative; max-width: 95%; max-height: 95%; text-align: center; overflow: hidden;';
    
    modalContainer.appendChild(closeBtn);
    modalContainer.appendChild(zoomControls);
    modalContainer.appendChild(imageContainer);
    modalContainer.appendChild(titleDiv);
    imageModal.appendChild(modalContainer);
    
    // Close when clicking outside
    imageModal.onclick = function(e) {
        if (e.target === imageModal) {
            document.body.removeChild(imageModal);
        }
    };
    
    // Close with Escape key
    var escapeHandler = function(e) {
        if (e.key === 'Escape') {
            document.body.removeChild(imageModal);
            document.removeEventListener('keydown', escapeHandler);
        }
    };
    document.addEventListener('keydown', escapeHandler);
    
    // Click outside to close
    imageModal.onclick = function(e) {
        if (e.target === imageModal) {
            document.body.removeChild(imageModal);
            document.removeEventListener('keydown', escapeHandler);
        }
    };
    
    // Prevent context menu
    img.oncontextmenu = function(e) {
        e.preventDefault();
    };
    
    // Bottom close button
    var bottomCloseBtn = document.createElement('button');
    bottomCloseBtn.innerHTML = '<i class="fas fa-times mr-2"></i> Close Image Viewer';
    bottomCloseBtn.style.cssText = 'position: absolute; bottom: 20px; left: 50%; transform: translateX(-50%); background: rgba(220,53,69,0.9); border: none; color: white; font-size: 16px; cursor: pointer; z-index: 10001; padding: 12px 24px; border-radius: 25px; display: flex; align-items: center; justify-content: center; transition: all 0.3s ease; box-shadow: 0 4px 12px rgba(0,0,0,0.3); font-weight: 500;';
    bottomCloseBtn.onmouseover = function() { 
        this.style.background = 'rgba(220,53,69,1)'; 
        this.style.transform = 'translateX(-50%) scale(1.05)';
    };
    bottomCloseBtn.onmouseout = function() { 
        this.style.background = 'rgba(220,53,69,0.9)'; 
        this.style.transform = 'translateX(-50%) scale(1)';
    };
    bottomCloseBtn.onclick = function() {
        document.body.removeChild(imageModal);
    };
    
    imageModal.appendChild(bottomCloseBtn);
    document.body.appendChild(imageModal);
    
    // Initial zoom level display
    updateZoomLevel();
}

// Make function globally accessible
window.openImageModal = openImageModal;


function closeModal() {
    console.log('Closing modal...');
    var modal = document.getElementById('revisionModal');
    
    if (modal) {
        // Fade out the modal
        modal.style.opacity = '0';
        modal.style.transition = 'opacity 0.3s ease';
        
        // Hide modal after transition completes
        setTimeout(function() {
            modal.style.display = 'none';
            modal.style.opacity = '1'; // Reset opacity for next time
            document.body.style.overflow = 'auto';
            
            // Remove backdrop if it exists
            const backdrop = document.querySelector('.modal-backdrop');
            if (backdrop) {
                backdrop.remove();
            }
        }, 300);
    }
    
    console.log('Modal closed');
}

// Add interactive comparison highlighting
document.addEventListener('DOMContentLoaded', function() {
    console.log('Setting up interactive UI...');
    
    // Highlight differences in comparison fields
    const comparisonRows = document.querySelectorAll('.comparison-container .row');
    comparisonRows.forEach(row => {
        const currentBadge = row.querySelector('.current-field .badge');
        const requestedBadge = row.querySelector('.requested-field .badge');
        
        if (currentBadge && requestedBadge) {
            const currentText = currentBadge.textContent.trim();
            const requestedText = requestedBadge.textContent.trim();
            
            // Add visual indicator if values are different
            if (currentText !== requestedText) {
                requestedBadge.style.fontWeight = 'bold';
                requestedBadge.style.borderLeft = '3px solid #28a745';
                requestedBadge.style.paddingLeft = '10px';
                
                // Add tooltip showing change
                const tooltip = document.createElement('span');
                tooltip.className = 'change-indicator';
                tooltip.innerHTML = '<i class="fas fa-exclamation-circle text-warning ml-1" title="This field will be changed"></i>';
                requestedBadge.appendChild(tooltip);
            }
        }
    });
    
    // Add interactive hover effects to action buttons
    const approveButtons = document.querySelectorAll('button[value="approve"]');
    approveButtons.forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            this.innerHTML = '<i class="fas fa-check-circle mr-1"></i> Confirm Approval';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.innerHTML = '<i class="fas fa-check mr-1"></i> Approve';
        });
    });
    
    const declineButtons = document.querySelectorAll('.decline-btn');
    declineButtons.forEach(btn => {
        btn.addEventListener('mouseenter', function() {
            this.innerHTML = '<i class="fas fa-times-circle mr-1"></i> Confirm Rejection';
        });
        
        btn.addEventListener('mouseleave', function() {
            this.innerHTML = '<i class="fas fa-times mr-1"></i> Reject';
        });
    });
    
    // Add loading state to approve/reject buttons
    const allActionButtons = document.querySelectorAll('button[name="action"]');
    allActionButtons.forEach(btn => {
        btn.addEventListener('click', function(e) {
            if (this.value === 'approve') {
                // Add loading spinner
                this.innerHTML = '<span class="spinner-border spinner-border-sm mr-2" role="status" aria-hidden="true"></span>Processing...';
                this.disabled = true;
                
                // Show progress bar
                const progressBar = document.createElement('div');
                progressBar.className = 'processing-bar';
                document.body.appendChild(progressBar);
                
                // Remove progress bar after 2 seconds
                setTimeout(() => {
                    if (progressBar.parentNode) {
                        progressBar.remove();
                    }
                }, 2000);
            }
        });
    });
    
    // Add change indicator dots
    const requestedBadges = document.querySelectorAll('.requested-field .badge');
    requestedBadges.forEach((badge, index) => {
        const currentRow = badge.closest('.row.mb-3');
        if (currentRow) {
            const currentBadge = currentRow.querySelector('.current-field .badge');
            if (currentBadge && currentBadge.textContent.trim() !== badge.textContent.trim()) {
                const dot = document.createElement('span');
                dot.className = 'change-dot';
                dot.title = 'This field will be changed';
                badge.appendChild(dot);
            }
        }
    });
    
    // Add interactive hover effect to comparison rows
    const comparisonRowsInteractive = document.querySelectorAll('.comparison-container .row.mb-3');
    comparisonRowsInteractive.forEach(row => {
        row.addEventListener('mouseenter', function() {
            this.style.backgroundColor = 'rgba(0,123,255,0.05)';
        });
        
        row.addEventListener('mouseleave', function() {
            this.style.backgroundColor = 'transparent';
        });
    });
    
    // Add ripple effect to View Details button
    const viewDetailsButtons = document.querySelectorAll('.view-details-btn');
    viewDetailsButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            let ripple = document.createElement('span');
            ripple.classList.add('ripple');
            
            let rect = this.getBoundingClientRect();
            let size = Math.max(rect.width, rect.height);
            let x = e.clientX - rect.left - size / 2;
            let y = e.clientY - rect.top - size / 2;
            
            ripple.style.width = ripple.style.height = size + 'px';
            ripple.style.left = x + 'px';
            ripple.style.top = y + 'px';
            
            this.appendChild(ripple);
            
            setTimeout(() => {
                ripple.remove();
            }, 600);
        });
    });
    
    // Add tooltips to key elements
    const tdnElements = document.querySelectorAll('[data-tdn]');
    tdnElements.forEach(el => {
        el.setAttribute('data-tooltip', 'Tax Declaration Number - Unique property identifier');
    });
    
    const pinElements = document.querySelectorAll('[data-pin]');
    pinElements.forEach(el => {
        el.setAttribute('data-tooltip', 'Property Identification Number');
    });
    
    // Add visual feedback when hovering over revision cards
    const revisionCards = document.querySelectorAll('.revision-card-landscape');
    revisionCards.forEach((card, index) => {
        card.addEventListener('mouseenter', function() {
            // Highlight all comparison rows in this card
            const comparisonRows = this.querySelectorAll('.comparison-container .row.mb-3');
            comparisonRows.forEach(row => {
                row.style.transition = 'all 0.3s ease';
            });
        });
        
        // Add sequential highlighting effect
        card.addEventListener('mouseenter', function() {
            const arrows = this.querySelectorAll('.fas.fa-arrow-right');
            arrows.forEach((arrow, arrowIndex) => {
                setTimeout(() => {
                    arrow.style.color = '#28a745';
                    arrow.style.transform = 'translateX(5px) scale(1.2)';
                }, arrowIndex * 100);
            });
        });
        
        card.addEventListener('mouseleave', function() {
            const arrows = this.querySelectorAll('.fas.fa-arrow-right');
            arrows.forEach(arrow => {
                arrow.style.color = '';
                arrow.style.transform = '';
            });
        });
    });
    
    // Add count animation to pending badge in header
    const pendingBadge = document.querySelector('h1 .badge-warning');
    if (pendingBadge) {
        let count = parseInt(pendingBadge.textContent.match(/\d+/)?.[0] || 0);
        pendingBadge.addEventListener('click', function() {
            // Animate badge
            this.style.transform = 'scale(1.2) rotate(5deg)';
            setTimeout(() => {
                this.style.transform = '';
            }, 300);
        });
    }
    
    console.log('Interactive UI setup complete!');
});

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM ready, setting up revision modal...');
    
    // Close modal when clicking outside
    var modal = document.getElementById('revisionModal');
    if (modal) {
        modal.onclick = function(event) {
            if (event.target === this) {
                closeModal();
            }
        };
        console.log('Modal click handler set');
    }
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
    
    // Add event listeners for View Details buttons - immediate setup
    function setupViewDetailsButtons() {
        var viewDetailsButtons = document.querySelectorAll('.view-details-btn');
        console.log('Found', viewDetailsButtons.length, 'View Details buttons');
        
        viewDetailsButtons.forEach(function(button, index) {
            console.log('Setting up button', index, ':', button);
            
            // Remove any existing event listeners to prevent duplicates
            button.removeEventListener('click', handleViewDetailsClick);
            button.addEventListener('click', handleViewDetailsClick);
            
            // Add visual feedback
            button.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-2px)';
                this.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
            });
            
            button.addEventListener('mouseleave', function() {
                this.style.transform = 'translateY(0)';
                this.style.boxShadow = '';
            });
        });
    }
    
    // Define the click handler function
    function handleViewDetailsClick(e) {
        console.log('View Details button clicked');
        e.preventDefault();
        e.stopPropagation();
        
        var button = this;
        
        try {
            // Extract data from data attributes
            var revisionData = {
                id: button.getAttribute('data-revision-id'),
                owner_name: button.getAttribute('data-owner-name'),
                tdn: button.getAttribute('data-tdn'),
                pin: button.getAttribute('data-pin'),
                property_pin: button.getAttribute('data-property-pin'),
                current_property_kind: button.getAttribute('data-current-property-kind'),
                current_classification: button.getAttribute('data-current-classification'),
                current_unit_value: button.getAttribute('data-current-unit-value'),
                new_property_kind: button.getAttribute('data-new-property-kind'),
                new_classification: button.getAttribute('data-new-classification'),
                new_unit_value: button.getAttribute('data-new-unit-value'),
                new_owner_name: button.getAttribute('data-new-owner-name'),
                new_owner_address: button.getAttribute('data-new-owner-address'),
                new_owner_contact: button.getAttribute('data-new-owner-contact'),
                region_text: button.getAttribute('data-region-text'),
                province_text: button.getAttribute('data-province-text'),
                city_text: button.getAttribute('data-city-text'),
                barangay_text: button.getAttribute('data-barangay-text'),
                street_address: button.getAttribute('data-street-address'),
                revision_reason: button.getAttribute('data-revision-reason'),
                property_photos: button.getAttribute('data-property-photos'),
                property_photo: button.getAttribute('data-property-photo'),
                upload_your_id: button.getAttribute('data-upload-your-id'),
                revision_types: button.getAttribute('data-revision-types'),
                new_coowner_data: button.getAttribute('data-new-coowner-data')
            };
            
            console.log('Extracted revision data:', revisionData);
            
            // Call the modal function
            if (typeof window.openRevisionModal === 'function') {
                window.openRevisionModal(revisionData);
            } else {
                console.error('openRevisionModal function not found!');
                alert('Error: Modal function not available. Please refresh the page.');
            }
            
        } catch (error) {
            console.error('Error opening modal:', error);
            alert('Error opening modal: ' + error.message);
        }
    }
    
    // Setup buttons immediately and also on DOM changes
    setupViewDetailsButtons();
    
    // Also setup with a small delay as backup
    setTimeout(setupViewDetailsButtons, 500);
    
    // Use MutationObserver to handle dynamically added content
    if (window.MutationObserver) {
        var observer = new MutationObserver(function(mutations) {
            var shouldSetup = false;
            mutations.forEach(function(mutation) {
                if (mutation.type === 'childList' && mutation.addedNodes.length > 0) {
                    // Check if any added nodes contain view-details-btn
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) { // Element node
                            if (node.classList && node.classList.contains('view-details-btn')) {
                                shouldSetup = true;
                            } else if (node.querySelector && node.querySelector('.view-details-btn')) {
                                shouldSetup = true;
                            }
                        }
                    });
                }
            });
            
            if (shouldSetup) {
                console.log('New buttons detected, setting up event listeners...');
                setupViewDetailsButtons();
            }
        });
        
        // Start observing
        observer.observe(document.body, {
            childList: true,
            subtree: true
        });
        
        console.log('MutationObserver setup for dynamic content');
    }
    
    console.log('Revision modal setup complete');
});

console.log('Revision modal script loaded');

// Make functions globally accessible
window.openRevisionModal = openRevisionModal;
window.openImageModal = openImageModal;
window.closeModal = closeModal;

// Fallback: Direct onclick handlers for buttons (in case event listeners fail)
document.addEventListener('DOMContentLoaded', function() {
    // Add direct onclick handlers as fallback
    var buttons = document.querySelectorAll('.view-details-btn');
    buttons.forEach(function(button) {
        if (!button.onclick) {
            button.onclick = function(e) {
                e.preventDefault();
                console.log('Fallback onclick handler triggered');
                
                var revisionData = {
                    id: this.getAttribute('data-revision-id'),
                    owner_name: this.getAttribute('data-owner-name'),
                    tdn: this.getAttribute('data-tdn'),
                    pin: this.getAttribute('data-pin'),
                    property_pin: this.getAttribute('data-property-pin'),
                    current_property_kind: this.getAttribute('data-current-property-kind'),
                    current_classification: this.getAttribute('data-current-classification'),
                    current_unit_value: this.getAttribute('data-current-unit-value'),
                    new_property_kind: this.getAttribute('data-new-property-kind'),
                    new_classification: this.getAttribute('data-new-classification'),
                    new_unit_value: this.getAttribute('data-new-unit-value'),
                    new_owner_name: this.getAttribute('data-new-owner-name'),
                    new_owner_address: this.getAttribute('data-new-owner-address'),
                    new_owner_contact: this.getAttribute('data-new-owner-contact'),
                    region_text: this.getAttribute('data-region-text'),
                    province_text: this.getAttribute('data-province-text'),
                    city_text: this.getAttribute('data-city-text'),
                    barangay_text: this.getAttribute('data-barangay-text'),
                    street_address: this.getAttribute('data-street-address'),
                    revision_reason: this.getAttribute('data-revision-reason'),
                    property_photos: this.getAttribute('data-property-photos'),
                    property_photo: this.getAttribute('data-property-photo'),
                    upload_your_id: this.getAttribute('data-upload-your-id'),
                    revision_types: this.getAttribute('data-revision-types'),
                    new_coowner_data: this.getAttribute('data-new-coowner-data')
                };
                
                if (window.openRevisionModal) {
                    window.openRevisionModal(revisionData);
                } else {
                    alert('Modal function not available. Please refresh the page.');
                }
            };
        }
    });
});

console.log('Functions exposed to global scope:', {
    openRevisionModal: typeof window.openRevisionModal,
    openImageModal: typeof window.openImageModal,
    closeModal: typeof window.closeModal
});
</script>

<!-- Approval Confirmation Modal -->
<div id="approvalModal" class="custom-modal" style="display: none;">
    <div class="custom-modal-overlay"></div>
    <div class="custom-modal-content approval-modal-simple">
        <div class="modal-body-simple text-center">
            <div class="icon-circle mb-3">
                <i class="fas fa-check-circle fa-4x text-success"></i>
            </div>
            <h4 class="mb-3 font-weight-bold">Approve Revision Request</h4>
            <p class="text-muted mb-1">Are you sure you want to approve this revision?</p>
            <p class="text-muted mb-4">This action cannot be undone.</p>
        </div>
        <div class="modal-footer-simple">
            <button type="button" class="btn btn-lg btn-secondary px-4" onclick="closeApprovalModal()">
                Cancel
            </button>
            <button type="button" class="btn btn-lg btn-primary px-4" onclick="confirmApproval()">
                OK
            </button>
        </div>
    </div>
</div>

<!-- Decline Reason Modal -->
<div class="modal fade" id="declineModal" tabindex="-1" role="dialog" aria-labelledby="declineModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title" id="declineModalLabel">
                    <i class="fas fa-times-circle mr-2"></i>Select Decline Reason
                </h5>
                <button type="button" class="close text-white" onclick="closeDeclineModal()" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" id="declineForm">
                <input type="hidden" name="revision_id" id="declineRevisionId">
                <input type="hidden" name="action" value="reject">
                
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle mr-2"></i>
                        <strong>Please select a reason for declining this revision request.</strong>
                    </div>
                    
                    <div class="decline-reasons">
                        <div class="form-group">
                            <div class="reason-option" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; margin-bottom: 10px; background: #f8f9fa;">
                                <label class="d-flex align-items-center mb-0" style="cursor: pointer;">
                                    <input type="radio" name="decline_reason" value="incomplete_info" class="mr-3" required>
                                    <div>
                                        <strong>Property information is incomplete</strong>
                                        <br>
                                        <small class="text-muted">Kindly proceed to the Assessor's Office for verification and interview.</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="reason-option" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; margin-bottom: 10px;">
                                <label class="d-flex align-items-center mb-0" style="cursor: pointer;">
                                    <input type="radio" name="decline_reason" value="incorrect_photo" class="mr-3" required>
                                    <div>
                                        <strong>The uploaded property photo is incorrect</strong>
                                        <br>
                                        <small class="text-muted">Please provide the correct image.</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="reason-option" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; margin-bottom: 10px;">
                                <label class="d-flex align-items-center mb-0" style="cursor: pointer;">
                                    <input type="radio" name="decline_reason" value="invalid_documents" class="mr-3" required>
                                    <div>
                                        <strong>Invalid or missing required documents</strong>
                                        <br>
                                        <small class="text-muted">Please provide all required supporting documents.</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <div class="reason-option" style="border: 1px solid #e9ecef; border-radius: 8px; padding: 15px; margin-bottom: 10px;">
                                <label class="d-flex align-items-center mb-0" style="cursor: pointer;">
                                    <input type="radio" name="decline_reason" value="inaccurate_data" class="mr-3" required>
                                    <div>
                                        <strong>Inaccurate property data provided</strong>
                                        <br>
                                        <small class="text-muted">Please verify and correct the property information.</small>
                                    </div>
                                </label>
                            </div>
                        </div>
                        
                    </div>
                    
                    <!-- Additional Remarks Section -->
                    <div class="form-group mt-4">
                        <label for="additional_remarks" class="font-weight-bold text-dark">
                            <i class="fas fa-comment-alt mr-2"></i>Additional Remarks (Optional)
                        </label>
                        <textarea 
                            name="additional_remarks" 
                            id="additional_remarks" 
                            class="form-control" 
                            rows="3" 
                            placeholder="Enter any additional comments or specific details about the rejection..."
                            style="border-radius: 8px; border: 1px solid #dee2e6; resize: vertical;"
                        ></textarea>
                        <small class="form-text text-muted">
                            <i class="fas fa-info-circle mr-1"></i>
                            Provide any additional details that may help the applicant understand the rejection.
                        </small>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeDeclineModal()">
                        <i class="fas fa-times mr-1"></i> Cancel
                    </button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-check mr-1"></i> Confirm Rejection
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Decline Modal JavaScript -->
<script>
// Use vanilla JavaScript instead of jQuery to avoid dependency issues
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOM loaded, setting up decline modal function');
    
    // Define the function in global scope using vanilla JavaScript
    window.openDeclineModal = function(revisionId) {
        console.log('Opening decline modal for revision:', revisionId);
        document.getElementById('declineRevisionId').value = revisionId;
        
        // Use Bootstrap's vanilla JavaScript API instead of jQuery
        const modalElement = document.getElementById('declineModal');
        if (modalElement) {
            // Check if Bootstrap 5 is available
            if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modal = new bootstrap.Modal(modalElement);
                modal.show();
            } else {
                // Fallback: manually show modal
                modalElement.style.display = 'block';
                modalElement.classList.add('show');
                document.body.classList.add('modal-open');
                
                // Add backdrop
                const backdrop = document.createElement('div');
                backdrop.className = 'modal-backdrop fade show';
                backdrop.id = 'modal-backdrop';
                document.body.appendChild(backdrop);
            }
        } else {
            console.error('Decline modal element not found');
        }
    };
    
    // Add function to close modal
    window.closeDeclineModal = function() {
        const modalElement = document.getElementById('declineModal');
        if (modalElement) {
            modalElement.style.display = 'none';
            modalElement.classList.remove('show');
            document.body.classList.remove('modal-open');
            
            // Remove backdrop
            const backdrop = document.getElementById('modal-backdrop');
            if (backdrop) {
                backdrop.remove();
            }
        }
    };
    
    console.log('Decline modal function loaded');
    
    // Debug: Check if modal exists
    if (document.getElementById('declineModal')) {
        console.log('Decline modal element found');
    } else {
        console.error('Decline modal element not found');
    }
});

// Add event listeners for decline buttons and hover effects
document.addEventListener('DOMContentLoaded', function() {
    // Add click event listeners to all decline buttons
    const declineButtons = document.querySelectorAll('.decline-btn');
    console.log('Found', declineButtons.length, 'decline buttons');
    
    declineButtons.forEach((button, index) => {
        button.addEventListener('click', function() {
            const revisionId = this.getAttribute('data-revision-id');
            console.log('Decline button clicked for revision:', revisionId);
            
            // Try both methods to open the modal
            if (typeof window.openDeclineModal === 'function') {
                window.openDeclineModal(revisionId);
            } else {
                // Fallback method using vanilla JavaScript
                document.getElementById('declineRevisionId').value = revisionId;
                const modalElement = document.getElementById('declineModal');
                if (modalElement) {
                    modalElement.style.display = 'block';
                    modalElement.classList.add('show');
                    document.body.classList.add('modal-open');
                }
            }
        });
    });
    
    const reasonOptions = document.querySelectorAll('.reason-option');
    
    reasonOptions.forEach(option => {
        option.addEventListener('mouseenter', function() {
            this.style.backgroundColor = '#e9ecef';
            this.style.borderColor = '#007bff';
        });
        
        option.addEventListener('mouseleave', function() {
            this.style.backgroundColor = this.querySelector('input').checked ? '#e9ecef' : '#f8f9fa';
            this.style.borderColor = this.querySelector('input').checked ? '#007bff' : '#e9ecef';
        });
        
        // Handle radio button selection
        const radio = option.querySelector('input[type="radio"]');
        radio.addEventListener('change', function() {
            reasonOptions.forEach(opt => {
                opt.style.backgroundColor = '#f8f9fa';
                opt.style.borderColor = '#e9ecef';
            });
            
            if (this.checked) {
                option.style.backgroundColor = '#e9ecef';
                option.style.borderColor = '#007bff';
            }
        });
    });
});

// Function to reject revision
function rejectRevision(revisionId) {
    if (!revisionId || revisionId === 'N/A') {
        alert('Error: Revision ID not found');
        return;
    }
    
    // Close the view modal first
    closeModal();
    
    // Find the reject button for this revision and click it to open the reject modal
    const rejectButton = document.querySelector(`button[data-revision-id="${revisionId}"].decline-btn`);
    if (rejectButton) {
        console.log('Found reject button, clicking it...');
        rejectButton.click();
    } else {
        console.log('Reject button not found for revision ID:', revisionId);
        console.log('Available buttons:', document.querySelectorAll('.decline-btn'));
        alert('Error: Could not find reject button for this revision');
    }
}
</script>

</body>
<?php include 'includes/footer.php'; ?>

