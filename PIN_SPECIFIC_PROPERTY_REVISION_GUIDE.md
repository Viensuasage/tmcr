# PIN-Specific Property Revision System

## Overview

This document explains how property revisions now work with **PIN-specific updates**, ensuring that when an owner has multiple properties, only the specific property being revised is updated.

---

## Problem Solved

### Before (❌ Old Behavior)
When an owner with **5 properties** submitted a revision to change ownership on **one property**:
- **ALL 5 properties** were transferred to the new owner
- The old owner lost all their properties
- No separation between individual properties

### After (✅ New Behavior)
When an owner with **5 properties** submits a revision for **one specific property** (identified by PIN):
- **ONLY that 1 property** is updated/transferred
- The old owner keeps their **other 4 properties**
- Each property maintains its own separate record

---

## How It Works

### Step 1: Property Identification (Search)

When a property owner searches for a property in `property_revision.php`:

```php
// User enters TDN and PIN
POST: search_tdn
Data: {
  tdn: "2029-144-0005",
  pin: "144-01-0001-03-999"
}
```

**Result**: Property details are loaded into the form with **TDN and PIN preserved as hidden fields**.

### Step 2: Revision Submission

When the form is submitted:

```php
// Hidden fields preserve property identification
<input type="hidden" name="tdn" value="2029-144-0005">
<input type="hidden" name="pin" value="144-01-0001-03-999">

// User selects what to revise
revision_types[] = "ownership"
new_owner_name = "Santos, Maria Elena Cruz"
```

**Database Insert** (Lines 600-667 in `property_revision.php`):
```sql
INSERT INTO pending_revisions (
    owner_id,           -- Original owner
    property_owner_id,  -- Logged-in property owner account
    tdn,               -- ✅ Property TDN
    pin,               -- ✅ Property PIN
    revision_reason,
    new_owner_name,
    status
) VALUES (?, ?, ?, ?, ?, ?, 'pending')
```

### Step 3: Admin Approval (PIN-Specific Update)

When admin approves the revision in `pending_revisions.php`:

#### Scenario A: Changing Owner Name (Ownership Transfer)

**Case 1: New owner already exists in database**
```php
// Lines 243-298 in pending_revisions.php

// Find existing owner with new name
$find_existing = "SELECT Owner_ID FROM owner 
                 WHERE Lname = ? AND Fname = ? AND Mname = ?";

if ($existing_owner_found) {
    // Transfer ONLY the specific property by PIN
    UPDATE property 
    SET Owner_ID = $newOwnerId 
    WHERE Property_Identification_No = $revision_pin  -- ✅ PIN-specific
    AND Owner_ID = $oldOwnerId;
    
    // Update pending_registrations for this PIN
    UPDATE pending_registrations 
    SET owner_id = $newOwnerId,
        lname = ?, fname = ?, mname = ?
    WHERE pin = $revision_pin  -- ✅ PIN-specific
    AND status = 'approved';
}
```

**Case 2: New owner doesn't exist (create new owner)**
```php
// Lines 300-340 in pending_revisions.php

// Create new owner record
INSERT INTO owner (Lname, Fname, Mname, TDN, PIN, Contact, Address)
VALUES (?, ?, ?, ?, ?, ?, ?);

$newOwnerId = $pdo->lastInsertId();

// Transfer ONLY the specific property by PIN
UPDATE property 
SET Owner_ID = $newOwnerId
WHERE Property_Identification_No = $revision_pin  -- ✅ PIN-specific
AND Owner_ID = $oldOwnerId;

// Update pending_registrations for this PIN
UPDATE pending_registrations 
SET owner_id = $newOwnerId,
    lname = ?, fname = ?, mname = ?,
    email = ?, address = ?
WHERE pin = $revision_pin  -- ✅ PIN-specific
AND status = 'approved';
```

#### Scenario B: Changing Classification

```php
// Lines 155-182 in pending_revisions.php

if (!empty($revision_pin)) {
    // Update ONLY property with this PIN
    UPDATE property 
    SET Classification = ? 
    WHERE Property_Identification_No = ?  -- ✅ PIN-specific
    AND Owner_ID = ?;
    
    // Also update pending_registrations
    UPDATE pending_registrations 
    SET classification = ? 
    WHERE pin = ?  -- ✅ PIN-specific
    AND status = 'approved';
}
```

#### Scenario C: Changing Property Kind

```php
// Lines 184-212 in pending_revisions.php

if (!empty($revision_pin)) {
    // Update ONLY property with this PIN
    UPDATE property 
    SET Kind_of_Property = ? 
    WHERE Property_Identification_No = ?  -- ✅ PIN-specific
    AND Owner_ID = ?;
}
```

#### Scenario D: Changing Unit Value

```php
// Lines 310-340 in pending_revisions.php

if (!empty($revision_pin)) {
    // Update ONLY assessment for property with this PIN
    UPDATE assessment 
    SET unit_value = ? 
    WHERE Property_ID = (
        SELECT Property_ID 
        FROM property 
        WHERE Property_Identification_No = ?  -- ✅ PIN-specific
        AND Owner_ID = ? 
        LIMIT 1
    );
}
```

---

## Database Updates Summary

When a revision is approved, these tables are updated **PIN-specifically**:

### 1. `property` Table
```sql
UPDATE property
SET Owner_ID = ?, Classification = ?, Kind_of_Property = ?
WHERE Property_Identification_No = ?  -- ✅ Only this PIN
AND Owner_ID = ?;
```

### 2. `pending_registrations` Table
```sql
UPDATE pending_registrations
SET owner_id = ?, lname = ?, fname = ?, mname = ?,
    classification = ?, kind_of_property = ?, unit_value = ?
WHERE pin = ?  -- ✅ Only this PIN
AND status = 'approved';
```

### 3. `assessment` Table
```sql
UPDATE assessment
SET unit_value = ?
WHERE Property_ID = (
    SELECT Property_ID 
    FROM property 
    WHERE Property_Identification_No = ?  -- ✅ Only this PIN
);
```

### 4. `owner` Table (conditional)
```sql
-- New owner created if needed
INSERT INTO owner (Lname, Fname, Mname, TDN, PIN, Contact, Address)
VALUES (?, ?, ?, ?, ?, ?, ?);

-- Old owner deleted ONLY if they have no remaining properties
DELETE FROM owner 
WHERE Owner_ID = ? 
AND (SELECT COUNT(*) FROM property WHERE Owner_ID = ?) = 0;
```

---

## Where Updated Properties Appear

After approval, the updated property automatically appears in:

### 1. **Owner Management** (`owner_management.php`)
- Fetches properties via `get_owner_properties_final.php`
- Query: `SELECT * FROM property WHERE Owner_ID = ?`
- ✅ Shows property under **new owner** if ownership was changed
- ✅ Shows property under **old owner** if only classification/kind/unit value changed

### 2. **Property Management** (admin side)
- Shows all properties with their current owner information
- Query joins `property` and `owner` tables
- ✅ Displays updated classification, kind, unit value, and owner

### 3. **Owner Account Property List** (`owner_dashboard.php`, `owner_properties.php`)
- Fetches properties for logged-in owner via:
```sql
SELECT * FROM pending_registrations 
WHERE submitted_by_owner_id = ? 
AND status = 'approved';

-- Falls back to:
SELECT * FROM property 
WHERE Owner_ID IN (
    SELECT owner_id FROM owner WHERE TDN = ?
);
```
- ✅ Shows property under correct owner account
- ✅ Reflects all approved changes (classification, kind, unit value, ownership)

---

## Example Scenario

### Initial State
**Owner: Juan Dela Cruz (Owner_ID = 123)**
- Property 1: PIN = `144-01-0001-03-111` (Residential)
- Property 2: PIN = `144-01-0001-03-222` (Residential)
- Property 3: PIN = `144-01-0001-03-333` (Residential)
- Property 4: PIN = `144-01-0001-03-444` (Residential)
- Property 5: PIN = `144-01-0001-03-555` (Residential)

### Revision Request
Juan submits a revision for **Property 3** (PIN: `144-01-0001-03-333`):
- Change ownership to: **Maria Santos**
- Change classification to: **Commercial**

### After Admin Approval

**Owner: Juan Dela Cruz (Owner_ID = 123)** - Still owns 4 properties:
- Property 1: PIN = `144-01-0001-03-111` (Residential) ✅ Unchanged
- Property 2: PIN = `144-01-0001-03-222` (Residential) ✅ Unchanged
- Property 4: PIN = `144-01-0001-03-444` (Residential) ✅ Unchanged
- Property 5: PIN = `144-01-0001-03-555` (Residential) ✅ Unchanged

**Owner: Maria Santos (Owner_ID = 456)** - New owner created, owns 1 property:
- Property 3: PIN = `144-01-0001-03-333` (Commercial) ✅ **Transferred & Updated**

---

## Key Code Locations

| File | Lines | Purpose |
|------|-------|---------|
| `property_revision.php` | 1400-1401 | Hidden TDN/PIN fields in form |
| `property_revision.php` | 216-222 | Capture TDN/PIN from POST |
| `property_revision.php` | 600-667 | Insert TDN/PIN into pending_revisions |
| `pending_revisions.php` | 148-149 | Extract PIN from revision |
| `pending_revisions.php` | 155-182 | PIN-specific classification update |
| `pending_revisions.php` | 184-212 | PIN-specific kind update |
| `pending_revisions.php` | 214-342 | PIN-specific ownership transfer |
| `pending_revisions.php` | 310-340 | PIN-specific unit value update |
| `get_owner_properties_final.php` | 32-60 | Fetch properties by Owner_ID |

---

## Benefits

1. ✅ **Precision**: Only the intended property is updated
2. ✅ **Data Integrity**: Other properties remain untouched
3. ✅ **Audit Trail**: Each property has its own revision history
4. ✅ **Scalability**: Works for owners with any number of properties
5. ✅ **Flexibility**: Supports partial ownership transfers
6. ✅ **Consistency**: All related tables updated (property, pending_registrations, assessment)

---

## Testing Checklist

- [ ] Owner with 5 properties submits revision for 1 property
- [ ] Only that 1 property is updated after approval
- [ ] Other 4 properties remain unchanged
- [ ] Updated property appears in Owner Management
- [ ] Updated property appears in Property Management
- [ ] Updated property appears in Owner Account Property List
- [ ] If ownership changed: property appears under new owner
- [ ] If ownership changed: old owner still sees their remaining properties
- [ ] Classification changes only affect the specific property
- [ ] Unit value changes only affect the specific property

---

**Last Updated**: October 16, 2025

