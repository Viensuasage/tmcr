# Forgot Password Feature - Setup Guide

## Overview
A complete forgot password feature has been implemented for Property Owner login system only. Property owners can reset their password by receiving a unique reset link via email.

## Features
- ✅ Secure token-based password reset
- ✅ Email notifications with reset links
- ✅ Token expiration (1 hour)
- ✅ Password strength indicator
- ✅ Separate flows for Admin and Property Owners
- ✅ Modern, responsive UI design
- ✅ Security best practices implemented

## Files Created

### 1. Database Migration
- **File:** `add_password_reset_tokens.sql`
- **Purpose:** Adds required fields to database tables
- **Fields Added:**
  - `reset_token` - Stores unique reset token
  - `reset_token_expiry` - Token expiration timestamp
  - `email` - Email address (for admin table)

### 2. Property Owner Password Reset
- **forgot_password_owner.php** - Request password reset page
- **reset_password_owner.php** - Password reset form page

### 3. Updated Login Pages
- **owner_login.php** - Added "Forgot Password?" link

## Installation Steps

### Step 1: Run Database Migration
Execute the SQL migration file in phpMyAdmin or your database management tool:

```sql
-- Run this file: add_password_reset_tokens.sql
```

**Important Notes:**
- If the `property_owners` table doesn't exist, comment out that section
- If the `admin` table already has an `email` column, remove that line from the migration
- Backup your database before running migrations

### Step 2: Configure Email Settings
The system uses SendGrid for sending emails. Verify your SendGrid configuration:

**File:** `config/sendgrid_config.php`

```php
define('SENDGRID_API_KEY', 'your-actual-sendgrid-api-key-here');
define('SENDGRID_FROM_EMAIL', 'noreply@tmcr-gis.com');
define('SENDGRID_FROM_NAME', 'TMCR & GIS Property Management');
```

**Note:** Currently the API key appears to be set to an email address. You need to:
1. Get a valid SendGrid API key from [https://sendgrid.com](https://sendgrid.com)
2. Replace the placeholder with your actual API key
3. Verify the sender email is authorized in SendGrid

### Step 3: Update Admin Emails
Add email addresses to your admin accounts:

```sql
UPDATE admin SET email = 'admin@example.com' WHERE username = 'admin';
```

### Step 4: Test the Feature

#### Testing Admin Password Reset:
1. Go to `login.php`
2. Click "Forgot Password?"
3. Enter your admin email
4. Check email for reset link
5. Click link and set new password
6. Login with new password

#### Testing Owner Password Reset:
1. Go to `owner_login.php`
2. Click "Forgot Password?"
3. Enter registered email
4. Check email for reset link
5. Click link and set new password
6. Login with new password

## How It Works

### Password Reset Flow
1. **Request Reset:**
   - User enters email address
   - System generates unique 64-character token
   - Token saved to database with 1-hour expiration
   - Email sent with reset link containing token

2. **Reset Password:**
   - User clicks link in email
   - Token validated (checks if exists and not expired)
   - User enters new password (minimum 6 characters)
   - Password strength indicator shows security level
   - Password hashed and saved to database
   - Token cleared from database
   - User redirected to login page

3. **Security Features:**
   - Tokens expire after 1 hour
   - Tokens are single-use (cleared after password reset)
   - Passwords hashed using `password_hash()` with bcrypt
   - Email existence not revealed (security best practice)
   - HTTPS recommended for production
   - Reset links are unique per request

## Security Best Practices

### Implemented
✅ Secure random token generation (64 characters)
✅ Token expiration (1 hour)
✅ Single-use tokens
✅ Password hashing with bcrypt
✅ SQL injection protection (prepared statements)
✅ XSS protection (htmlspecialchars on output)
✅ Email validation
✅ Minimum password length requirement

### Recommended for Production
- Enable HTTPS on your server
- Implement rate limiting to prevent abuse
- Add CAPTCHA to prevent automated attacks
- Log password reset attempts
- Send confirmation email after successful reset
- Consider 2FA for additional security

## Troubleshooting

### Email Not Sending
**Problem:** Users not receiving reset emails

**Solutions:**
1. Check SendGrid API key is correct and active
2. Verify sender email is authorized in SendGrid
3. Check spam/junk folders
4. Check server error logs for email errors
5. Test SendGrid connection manually

### Invalid or Expired Token
**Problem:** Reset link shows "Invalid or expired reset link"

**Possible Causes:**
1. Token has expired (older than 1 hour)
2. Token already used
3. Database not properly updated
4. Token format corrupted

**Solution:**
- Request a new password reset link

### Database Errors
**Problem:** SQL errors when running migration

**Solutions:**
1. Check if columns already exist
2. Verify table names match your database
3. Remove duplicate ALTER TABLE statements
4. Check database user has proper permissions

### Password Not Updating
**Problem:** Password reset completes but can't login

**Check:**
1. Verify password is being hashed before storage
2. Check database password column is updated
3. Try password with minimum 6 characters
4. Clear browser cache and cookies

## Customization

### Change Token Expiration Time
Edit the expiry time in forgot password files:

```php
// Change from 1 hour to 2 hours
$expiry = date('Y-m-d H:i:s', strtotime('+2 hours'));
```

### Change Minimum Password Length
Update in reset password files:

```php
// Change from 6 to 8 characters
elseif (strlen($password) < 8) {
    $error = "Password must be at least 8 characters long.";
}
```

Also update the HTML input:
```html
<input type="password" ... minlength="8">
```

### Customize Email Template
Edit the email HTML in forgot_password.php and forgot_password_owner.php:

```php
$emailBody = "
    <html>
    <!-- Customize your email design here -->
    </html>
";
```

### Change Colors/Styling
The pages use inline CSS. Key colors:
- **Admin:** Blue theme (#007bff)
- **Owner:** Green theme (#28a745)

Search for color codes in the files and replace as needed.

## Support

### Need Help?
1. Check error logs: `error_log()` statements throughout code
2. Enable PHP error reporting for debugging
3. Test email sending separately
4. Verify database structure matches migration

### Common Error Messages
- "Please enter a valid email address" - Email format invalid
- "Failed to send email" - SendGrid configuration issue
- "Invalid or expired reset link" - Token problem
- "Passwords do not match" - Confirmation doesn't match
- "Password must be at least 6 characters" - Too short

## Production Checklist

Before deploying to production:
- [ ] Database migration completed successfully
- [ ] SendGrid API key configured correctly
- [ ] All admin accounts have email addresses
- [ ] HTTPS enabled on server
- [ ] Test password reset flow completely
- [ ] Check emails deliver successfully
- [ ] Verify reset links work correctly
- [ ] Test password strength requirements
- [ ] Check mobile responsiveness
- [ ] Review error logs
- [ ] Implement rate limiting (recommended)
- [ ] Add CAPTCHA (recommended)
- [ ] Document admin procedures

## Technical Details

### Database Schema
```sql
-- Admin table additions
ALTER TABLE admin
  ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL,
  ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL,
  ADD COLUMN email VARCHAR(255) DEFAULT NULL,
  ADD INDEX idx_reset_token (reset_token);

-- Property owners table additions
ALTER TABLE property_owners
  ADD COLUMN reset_token VARCHAR(100) DEFAULT NULL,
  ADD COLUMN reset_token_expiry DATETIME DEFAULT NULL,
  ADD INDEX idx_reset_token (reset_token);
```

### Dependencies
- PHP 7.0+ (for password_hash)
- PDO MySQL extension
- cURL extension (for SendGrid API)
- SendGrid account and API key

### Email Service
Using SendGrid API v3 for email delivery:
- **File:** `config/sendgrid_config.php`
- **Function:** `sendEmailWithSendGrid()`
- **Method:** REST API via cURL

## License
This feature follows the same license as the TMCR & GIS Property Management System.

---

**Created:** October 2025  
**Version:** 1.0  
**Compatible with:** AdminLTE 3.2.0

