# Assessment Management System Setup Guide

## Overview
This guide will help you set up and configure the Assessment Management System for the TMCR & GIS application.

## Database Setup

### 1. Create Classification Table
First, run the classification table creation script:

```sql
-- Execute the contents of create_classification_table.sql
```

This will create the Classification table with sample data.

### 2. Update Assessment Table
Next, run the assessment table update script:

```sql
-- Execute the contents of update_assessment_table.sql
```

This will create the Assessment table with the new structure including:
- Property_ID (Foreign Key to Property table)
- Kind, Class, Actual_Use, Sub_Class
- Area, Unit_Value, Base_Market
- Adjusted_Market_Value, Assessment_Level, Assessment_Value
- Classification_ID (Foreign Key to Classification table)
- Effectivity_Date

## Features Fixed

### 1. Assessment Management Page (assessment_management.php)
- ✅ Fixed undefined variable `$database_updated` error
- ✅ Fixed SQL query to use correct column names
- ✅ Added proper assessment listing functionality
- ✅ Added search functionality
- ✅ Added delete functionality
- ✅ Added proper navigation and styling

### 2. Add Assessment Page (add_assessment.php)
- ✅ Added classification selection
- ✅ Added automatic calculation functionality
- ✅ Added proper form validation
- ✅ Added assessment level calculation based on property class

### 3. Edit Assessment Page (edit_assessment.php)
- ✅ Added classification selection
- ✅ Added automatic calculation functionality
- ✅ Fixed form structure and validation
- ✅ Added proper JavaScript for real-time calculations

## Assessment Level Calculation

The system automatically calculates assessment levels based on the following tables:

### Residential Properties
- ₱0 - ₱175,000: 0%
- ₱176,000 - ₱300,000: 10%
- ₱300,000 - ₱500,000: 20%
- ₱500,000 - ₱750,000: 25%
- ₱750,000 - ₱1,000,000: 30%
- ₱1,000,000 - ₱2,000,000: 35%
- ₱2,000,000 - ₱5,000,000: 40%
- ₱5,000,000 - ₱10,000,000: 50%
- Above ₱10,000,000: 60%

### Agricultural Properties
- ₱0 - ₱300,000: 25%
- ₱300,000 - ₱500,000: 30%
- ₱500,000 - ₱750,000: 35%
- ₱750,000 - ₱1,000,000: 40%
- ₱1,000,000 - ₱2,000,000: 45%
- Above ₱2,000,000: 50%

### Commercial/Industrial Properties
- ₱0 - ₱300,000: 30%
- ₱300,000 - ₱500,000: 35%
- ₱500,000 - ₱750,000: 40%
- ₱750,000 - ₱1,000,000: 50%
- ₱1,000,000 - ₱2,000,000: 60%
- ₱2,000,000 - ₱5,000,000: 70%
- ₱5,000,000 - ₱10,000,000: 75%
- Above ₱10,000,000: 80%

## Automatic Calculations

The system automatically calculates:

1. **Base Market Value** = Area × Unit Value
2. **Assessment Level** = Based on property class and adjusted market value
3. **Assessment Value** = (Adjusted Market Value × Assessment Level) / 100

## Usage Instructions

### Adding a New Assessment
1. Navigate to Assessment Management
2. Click "Add New Assessment"
3. Select a property from the dropdown
4. Fill in the assessment details
5. The system will automatically calculate values as you type
6. Select a classification
7. Set the effectivity date
8. Click "Save Assessment"

### Editing an Assessment
1. Navigate to Assessment Management
2. Click the edit button (pencil icon) next to the assessment
3. Modify the required fields
4. The system will automatically recalculate values
5. Click "Update Assessment"

### Deleting an Assessment
1. Navigate to Assessment Management
2. Click the delete button (trash icon) next to the assessment
3. Confirm the deletion

### Searching Assessments
1. Use the search box at the top of the assessment list
2. Search by property ID, owner name, kind, class, or any other field
3. Results will be filtered in real-time

## Troubleshooting

### Common Issues

1. **"Undefined variable $database_updated"**
   - This has been fixed in the updated code

2. **"Column not found: Total_Assessed_Value"**
   - This has been fixed by updating the SQL queries to use the correct column names

3. **Classification not showing**
   - Make sure the Classification table exists and has data
   - Run the create_classification_table.sql script

4. **Calculations not working**
   - Ensure JavaScript is enabled in the browser
   - Check that all required fields are filled

### Database Requirements

Make sure you have:
- Property table with Property_ID, Property_Identification_No, Owner_ID
- Owner table with Owner_ID, Fname, Mname, Lname
- Classification table (created by the setup script)
- Assessment table (updated by the setup script)

## File Structure

```
Capstone Final 2/
├── assessment_management.php    # Main assessment listing page
├── add_assessment.php          # Add new assessment form
├── edit_assessment.php         # Edit existing assessment form
├── create_classification_table.sql  # Classification table setup
├── update_assessment_table.sql      # Assessment table setup
└── ASSESSMENT_SETUP.md         # This setup guide
```

## Support

If you encounter any issues:
1. Check the browser console for JavaScript errors
2. Check the PHP error log for server-side errors
3. Verify that all database tables exist and have the correct structure
4. Ensure all required files are present and accessible
