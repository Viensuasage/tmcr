# Registration Correction System

## Overview
This system allows administrators to decline registrations and automatically provide property owners with a correction form link, while preserving their original data for easy correction and resubmission.

## How It Works

### 1. Admin Review Process
- Administrators can review pending registrations in `pending_registrations.php`
- For registrations that need correction, they can click "Decline" button
- This opens a modal where they can specify the reason for decline
- The system automatically sends an email to the property owner with a correction form link

### 2. Email Notification
When a registration is declined:
- An email is automatically sent to the property owner's email address
- The email includes:
  - Explanation of why the registration was declined
  - A direct link to the correction form
  - The original data is preserved and pre-filled in the form

### 3. Correction Form
The correction form (`registration_correction.php`):
- Pre-fills all the original data from the registration
- Shows the admin's remarks about what needs to be corrected
- Allows the owner to modify any field
- Handles co-owners data
- Resubmits the corrected registration with status "pending"

### 4. Database Changes
- The correction form works with declined registrations
- The correction form updates the existing registration record and changes status back to "pending"
- Co-owners data is properly handled

## Files Modified/Created

### Modified Files:
1. **pending_registrations.php**
   - Modified decline action to automatically send email with correction form link
   - Updated email template to include correction form link
   - Removed separate "needs_correction" functionality

### New Files:
1. **registration_correction.php**
   - Standalone correction form that pre-fills data
   - Handles form submission and database updates
   - Manages co-owners data
   - Responsive design with Bootstrap

## Usage Instructions

### For Administrators:
1. Go to `pending_registrations.php`
2. Find a registration that needs correction
3. Click "Decline" button
4. Enter specific issues in the remarks field
5. Submit - an email with correction form link will be automatically sent to the property owner

### For Property Owners:
1. Receive email with correction form link
2. Click the link to open the correction form
3. Review the issues mentioned by the admin
4. Make necessary corrections to the form
5. Submit the corrected registration
6. The registration will be marked as "pending" for re-review

## Email Template
The email includes:
- Professional header from Bago City Assessor Office
- Clear explanation of what needs correction
- Direct link to the correction form
- Original registration details for reference

## Security Features
- Registration ID validation
- Status checking (only "declined" registrations can be corrected)
- Form validation and sanitization
- Database transaction handling

## Status Flow
1. **pending** → **declined** (admin declines with correction link)
2. **declined** → **pending** (owner submits corrections via form)
3. **pending** → **approved/declined** (admin final decision)

## Benefits
- Preserves original data
- Reduces re-registration burden
- Clear communication of issues
- Professional email notifications
- Streamlined correction process
- Maintains audit trail
