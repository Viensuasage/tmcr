# Revision System Fix - Property-Specific Updates

## Problem Fixed
Previously, when a revision was submitted and approved, **ALL properties for an owner** were being updated instead of just the specific property with the matching PIN. This caused unintended changes to multiple properties.

## Solution Implemented

### 1. **Property Revision Form (`property_revision.php`)**
   - **Added TDN and PIN capture**: When a revision is submitted, the system now captures and stores the TDN and PIN of the specific property being revised.
   - **Database schema update**: Added `tdn` and `pin` columns to the `pending_revisions` table.
   - **Updated INSERT statement**: Modified to include TDN and PIN in the database record.

### 2. **Revision Approval System (`pending_revisions.php`)**
   - **PIN-based targeting**: When approving a revision, the system now uses the PIN to identify and update ONLY the specific property.
   - **Added comprehensive logging**: Detailed logs show exactly which property is being updated.
   - **Fallback protection**: If PIN is not provided (legacy revisions), it logs a warning and falls back to previous behavior.

### 3. **Real-time Updates**
   - **Update notifications**: When a revision is approved, a real-time update notification is triggered with the PIN information.
   - **Session messages**: Success messages now include the PIN of the updated property for clarity.

## Changes Made

### File: `property_revision.php`

#### Change 1: Capture TDN and PIN from form submission
```php
// Lines 216-222
// IMPORTANT: Capture TDN and PIN from POST data for property identification
$property_tdn = trim($_POST['tdn'] ?? '');
$property_pin = trim($_POST['pin'] ?? '');

error_log("=== PROPERTY IDENTIFICATION ===");
error_log("TDN captured: " . ($property_tdn ?: 'EMPTY'));
error_log("PIN captured: " . ($property_pin ?: 'EMPTY'));
```

#### Change 2: Add database columns for TDN and PIN
```php
// Lines 540-555
// Add TDN and PIN columns for property identification
try {
    $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN tdn VARCHAR(50)");
    error_log("Added tdn column to pending_revisions");
} catch (PDOException $e) {
    error_log("tdn column already exists or error: " . $e->getMessage());
}

try {
    $pdo->exec("ALTER TABLE pending_revisions ADD COLUMN pin VARCHAR(100)");
    error_log("Added pin column to pending_revisions");
} catch (PDOException $e) {
    error_log("pin column already exists or error: " . $e->getMessage());
}
```

#### Change 3: Update INSERT statement to include TDN and PIN
```php
// Lines 572-573
$insert_revision = $pdo->prepare(
    "INSERT INTO pending_revisions (owner_id, property_owner_id, tdn, pin, revision_reason, ...)
     VALUES (?, ?, ?, ?, ?, ...)"
);
```

#### Change 4: Pass TDN and PIN to execute()
```php
// Lines 621-622
$property_tdn ?: null, // TDN for property identification
$property_pin ?: null, // PIN for property identification
```

### File: `pending_revisions.php`

#### Change 1: Enhanced logging for Classification updates
```php
// Lines 139-170
error_log("=== PROPERTY UPDATE - CLASSIFICATION ===");
error_log("Revision PIN: " . ($revision_pin ?: 'EMPTY'));
error_log("Owner ID: " . $revision['owner_id']);

if (!empty($revision_pin)) {
    error_log("TARGETED UPDATE: Updating ONLY property with PIN: " . $revision_pin);
    // Update only specific property
    $affected_rows = $update_property->rowCount();
    error_log("Properties updated (Classification): " . $affected_rows);
} else {
    error_log("WARNING: NO PIN PROVIDED - Updating ALL properties for owner");
}
```

#### Change 2: Enhanced logging for Property Kind updates
```php
// Lines 172-200
if (!empty($revision_pin)) {
    error_log("TARGETED UPDATE: Updating ONLY property with PIN: " . $revision_pin);
    $affected_rows = $update_property_kind->rowCount();
    error_log("Properties updated (Kind): " . $affected_rows);
}
```

#### Change 3: Enhanced logging for Unit Value updates
```php
// Lines 298-328
if (!empty($revision_pin)) {
    error_log("TARGETED UPDATE: Updating ONLY assessment for property with PIN: " . $revision_pin);
    $affected_rows = $update_assessment->rowCount();
    error_log("Assessments updated (Unit Value): " . $affected_rows);
}
```

#### Change 4: Success message includes PIN
```php
// Lines 590-591
$pin_info = !empty($revision_pin) ? " for property with PIN: " . $revision_pin : "";
$_SESSION['success_message'] = "Revision approved and applied successfully{$pin_info}! Changes have been tracked in revision history.";
```

## How to Test

### Test Scenario 1: Single Property Update
1. **Setup**: Ensure an owner has **multiple properties** with different PINs.
2. **Submit Revision**: 
   - Go to property revision form
   - Search for property using TDN or PIN
   - Make a change (e.g., change Classification)
   - Submit the revision
3. **Verify PIN Capture**: Check error logs for:
   ```
   === PROPERTY IDENTIFICATION ===
   TDN captured: [value]
   PIN captured: [value]
   ```
4. **Approve Revision**: 
   - Go to pending revisions page
   - Approve the revision
5. **Verify Targeted Update**: Check error logs for:
   ```
   === PROPERTY UPDATE - CLASSIFICATION ===
   Revision PIN: [value]
   TARGETED UPDATE: Updating ONLY property with PIN: [value]
   Properties updated (Classification): 1
   ```
6. **Verify Database**: 
   - Check the property table: Only the property with the matching PIN should be updated
   - Other properties for the same owner should remain unchanged

### Test Scenario 2: Real-time Updates
1. **Open Owner Dashboard**: Have the owner dashboard open in one tab
2. **Open Property Management**: Have property management open in another tab
3. **Submit and Approve Revision**: Follow Test Scenario 1
4. **Verify Real-time Refresh**: Both pages should show a refresh prompt or auto-update with the new data

### Test Scenario 3: Legacy Revisions (No PIN)
1. **Test Fallback**: If a revision record exists without a PIN (created before this fix), it should:
   - Log a WARNING message
   - Still process the revision (using the old behavior)
   - Not cause errors

## Database Schema Changes

The following columns are added to `pending_revisions` table:
- `tdn` VARCHAR(50) - Tax Declaration Number for property identification
- `pin` VARCHAR(100) - Property Identification Number for precise targeting

## Logging

All revision operations now include detailed logging:
- Property identification (TDN/PIN captured)
- Targeted vs. bulk updates
- Number of affected rows
- Success/failure status

Check the error logs at: `c:\xampp\apache\logs\error.log`

## Expected Behavior After Fix

### Before Fix:
- Owner has 3 properties: A, B, C
- Submit revision for property A
- All 3 properties (A, B, C) get updated ❌

### After Fix:
- Owner has 3 properties: A, B, C
- Submit revision for property A with PIN
- Only property A gets updated ✅
- Properties B and C remain unchanged ✅

## Real-time Update Flow

1. **Revision Submitted** → TDN/PIN captured → Stored in `pending_revisions`
2. **Revision Approved** → PIN used to target specific property → UPDATE with WHERE clause includes PIN
3. **Changes Applied** → Only matching property updated
4. **Notification Triggered** → Real-time update notification sent with PIN info
5. **UI Reflects Changes** → Owner dashboard and property management show updated data

## Files Modified

1. `property_revision.php` - Capture and store TDN/PIN
2. `pending_revisions.php` - Use PIN for targeted updates, enhanced logging
3. `REVISION_FIX_SUMMARY.md` - This documentation file (NEW)

## Verification Checklist

- [ ] TDN and PIN columns added to `pending_revisions` table
- [ ] Revision form captures TDN and PIN
- [ ] Revision records include TDN and PIN in database
- [ ] Approval process uses PIN for targeted updates
- [ ] Logs show "TARGETED UPDATE" messages
- [ ] Only specific property is modified
- [ ] Other properties for same owner remain unchanged
- [ ] Success message includes PIN information
- [ ] Real-time updates work correctly
- [ ] Owner dashboard reflects changes
- [ ] Property management reflects changes

## Troubleshooting

### Issue: "NO PIN PROVIDED" warning in logs
- **Cause**: Revision was created without PIN (legacy data or form issue)
- **Solution**: Check if TDN/PIN fields are populated in the form

### Issue: Multiple properties still being updated
- **Cause**: PIN might not be matching correctly
- **Solution**: 
  1. Check if PIN in `property` table matches PIN in `pending_revisions`
  2. Verify column name is `Property_Identification_No` in property table
  3. Check logs for affected row count

### Issue: No properties being updated
- **Cause**: PIN mismatch or wrong column
- **Solution**: 
  1. Verify the property has a valid `Property_Identification_No`
  2. Check if PIN format matches (with/without dashes)
  3. Review error logs for SQL errors

## Support

If you encounter any issues:
1. Check error logs: `c:\xampp\apache\logs\error.log`
2. Look for log sections marked with `===`
3. Verify database has the new columns
4. Test with a single property first
5. Check that TDN/PIN are visible in the form

---

**Last Updated**: October 15, 2025  
**Version**: 1.0  
**Status**: ✅ Implementation Complete

