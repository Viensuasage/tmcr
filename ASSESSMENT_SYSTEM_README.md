# Real Property Assessment Management System

## Overview
This system has been updated to handle Real Property Assessment with automatic computation based on Philippine assessment level standards. The system now includes comprehensive data fields and automatic calculation of assessment values.

## New Data Fields

### Core Assessment Fields
1. **Kind** - Type of property (e.g., Land, Building, Machinery)
2. **Class** - Classification (Residential, Agricultural, Commercial/Industrial)
3. **Actual Use** - Current use of the property
4. **Sub Class** - Sub-category of the property
5. **Area** - Area in square meters
6. **Unit Value** - Value per square meter (₱/sq.m)
7. **Base Market** - Calculated base market value (Area × Unit Value)
8. **Adjusted Market Value** - Final market value after adjustments
9. **Assessment Level** - Assessment level percentage (automatically determined)
10. **Assessment Value** - Final assessment value (automatically calculated)

## Assessment Level Tables

### (a) Residential
| Fair Market Value (Over) | Not Over | Assessment Level |
|--------------------------|----------|------------------|
| ₱0.00 | ₱175,000.00 | 0% |
| ₱176,000.00 | ₱300,000.00 | 10% |
| ₱300,000.00 | ₱500,000.00 | 20% |
| ₱500,000.00 | ₱750,000.00 | 25% |
| ₱750,000.00 | ₱1,000,000.00 | 30% |
| ₱1,000,000.00 | ₱2,000,000.00 | 35% |
| ₱2,000,000.00 | ₱5,000,000.00 | 40% |
| ₱5,000,000.00 | ₱10,000,000.00 | 50% |
| ₱10,000,000.00 and above | — | 60% |

### (b) Agricultural
| Fair Market Value (Over) | Not Over | Assessment Level |
|--------------------------|----------|------------------|
| ₱0.00 | ₱300,000.00 | 25% |
| ₱300,000.00 | ₱500,000.00 | 30% |
| ₱500,000.00 | ₱750,000.00 | 35% |
| ₱750,000.00 | ₱1,000,000.00 | 40% |
| ₱1,000,000.00 | ₱2,000,000.00 | 45% |
| ₱2,000,000.00 and above | — | 50% |

### (c) Commercial/Industrial
| Fair Market Value (Over) | Not Over | Assessment Level |
|--------------------------|----------|------------------|
| ₱0.00 | ₱300,000.00 | 30% |
| ₱300,000.00 | ₱500,000.00 | 35% |
| ₱500,000.00 | ₱750,000.00 | 40% |
| ₱750,000.00 | ₱1,000,000.00 | 50% |
| ₱1,000,000.00 | ₱2,000,000.00 | 60% |
| ₱2,000,000.00 | ₱5,000,000.00 | 70% |
| ₱5,000,000.00 | ₱10,000,000.00 | 75% |
| ₱10,000,000.00 and above | — | 80% |

## Automatic Computation Formula

### Base Market Value Calculation
```
Base Market Value = Area × Unit Value
```

### Assessment Level Determination
The system automatically determines the assessment level based on:
1. The selected property class (Residential, Agricultural, Commercial/Industrial)
2. The adjusted market value
3. The assessment level tables above

### Assessment Value Calculation
```
Assessment Value = Adjusted Market Value × (Assessment Level / 100)
```

## Database Setup

### 1. Run the Database Update Script
Execute the SQL script `update_assessment_table.sql` to update your database:

```sql
-- Connect to your database and run:
source update_assessment_table.sql;
```

### 2. Database Structure
The Assessment table now includes:
- All new fields for comprehensive property assessment
- Automatic timestamps for audit trails
- Foreign key constraints for data integrity
- Indexes for optimal performance

## Features

### 1. Assessment Management (`assessment_management.php`)
- **View all assessments** with comprehensive details
- **Search functionality** across all fields
- **Edit assessments** (delete function removed as requested)
- **Responsive table** with proper formatting
- **Owner and property information** display

### 2. Add Assessment (`add_assessment.php`)
- **Property selection** with owner information
- **Automatic calculations** for base market value
- **Assessment level tables** displayed for reference
- **Real-time computation** of assessment values
- **Form validation** and error handling

### 3. Edit Assessment (`edit_assessment.php`)
- **Pre-populated forms** with existing data
- **Automatic recalculation** when values change
- **Assessment level tables** for reference
- **Update functionality** with validation

## Usage Instructions

### Adding a New Assessment
1. Navigate to Assessment Management
2. Click "Add New Assessment"
3. Select the property from the dropdown
4. Fill in the assessment details:
   - Kind (e.g., Land, Building)
   - Class (Residential, Agricultural, Commercial/Industrial)
   - Actual Use (e.g., Single Family House, Rice Field)
   - Sub Class (optional)
   - Area in square meters
   - Unit Value per square meter
5. The system will automatically:
   - Calculate Base Market Value (Area × Unit Value)
   - Determine Assessment Level based on class and adjusted market value
   - Calculate Assessment Value
6. Enter the Adjusted Market Value
7. Set the Effectivity Date
8. Click "Save Real Property Assessment"

### Editing an Assessment
1. From Assessment Management, click the edit button
2. Modify the required fields
3. The system will automatically recalculate all computed values
4. Click "Update Real Property Assessment"

### Searching Assessments
1. Use the search bar in Assessment Management
2. Search by any field: Kind, Class, Actual Use, Owner, Property ID, etc.
3. Results are displayed in real-time

## Technical Implementation

### JavaScript Functions
- `calculateAll()` - Main calculation function
- `getAssessmentLevel()` - Determines assessment level based on tables
- Event listeners for real-time updates

### PHP Functions
- `getAssessmentLevel()` - Server-side assessment level calculation
- Database operations with prepared statements
- Input validation and sanitization

### Database Features
- Foreign key constraints for data integrity
- Indexes for optimal query performance
- Timestamp fields for audit trails
- Decimal precision for accurate financial calculations

## Security Features
- Input validation and sanitization
- Prepared statements to prevent SQL injection
- Session-based authentication
- Role-based access control
- XSS protection with htmlspecialchars()

## Browser Compatibility
- Modern browsers (Chrome, Firefox, Safari, Edge)
- Responsive design for mobile devices
- JavaScript enabled for automatic calculations

## Troubleshooting

### Common Issues
1. **Calculations not updating**: Ensure JavaScript is enabled
2. **Database errors**: Run the update script and check foreign key constraints
3. **Assessment level not showing**: Verify the class selection and market value range

### Support
For technical support or questions about the assessment system, please refer to the system documentation or contact the development team.

## Version History
- **v2.0** - Complete overhaul with new assessment fields and automatic computation
- **v1.0** - Original assessment system

---
*This system complies with Philippine Real Property Assessment standards and provides accurate, automated computation of assessment values.* 