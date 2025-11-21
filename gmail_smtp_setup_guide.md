# 🔐 Gmail SMTP Setup Guide

## ❌ Current Issue: "SMTP Error: Could not authenticate"

The email system is connecting to Gmail's SMTP server but failing authentication. This guide will help you fix this issue.

## 🔧 Step-by-Step Solution

### **Step 1: Enable 2-Step Verification (Required)**

1. **Go to Google Account Settings**
   - Visit: https://myaccount.google.com/
   - Sign in with your Gmail account (`tmcr_info@bccbsis.com`)

2. **Enable 2-Step Verification**
   - Click "Security" in the left sidebar
   - Find "2-Step Verification" and click "Get started"
   - Follow the setup process (usually involves your phone)

### **Step 2: Generate an App Password**

1. **Go to App Passwords**
   - In Security settings, find "App passwords"
   - Click "App passwords" (you'll need to verify your identity)

2. **Create New App Password**
   - Select "Mail" as the app
   - Select "Other (Custom name)" as device
   - Enter a name like "Bago City Assessor Office"
   - Click "Generate"

3. **Copy the Generated Password**
   - You'll see a 16-character password (e.g., `abcd efgh ijkl mnop`)
   - **Copy this password exactly** - you won't see it again!

### **Step 3: Update Email Configuration**

1. **Open `pending_registrations.php`**
   - Find the email configuration section (around line 20-30)

2. **Update the Password**
   ```php
   $email_config = [
       'smtp_host' => 'smtp.gmail.com',
       'smtp_port' => 465,
       'smtp_username' => 'tmcr_info@bccbsis.com',
       'smtp_password' => 'YOUR_16_CHAR_APP_PASSWORD_HERE', // ← Replace this!
       'from_email' => 'tmcr_info@bccbsis.com',
       'from_name' => 'Bago City Assessor Office',
       'enable_emails' => true,
       'email_logging' => true
   ];
   ```

3. **Also Update `test_email.php`**
   - Find the same configuration and update the password there too

### **Step 4: Test the Email System**

1. **Go to Pending Registrations page**
2. **Click "Test Email System" button**
3. **Check console for detailed logging**
4. **Verify email delivery**

## 🚨 Alternative Solutions (if App Password doesn't work)

### **Option A: Enable "Less Secure App Access" (Not Recommended)**
- **Warning**: This is less secure and may not work with newer Gmail accounts
- Go to: https://myaccount.google.com/lesssecureapps
- Turn on "Allow less secure apps"

### **Option B: Use Gmail API (Advanced)**
- More complex setup but more reliable
- Requires OAuth 2.0 configuration

## 🔍 Troubleshooting

### **Common Error Messages:**

1. **"Could not authenticate"**
   - ✅ Use App Password instead of regular password
   - ✅ Ensure 2-Step Verification is enabled
   - ✅ Check username spelling

2. **"Connection refused"**
   - ✅ Check if port 465 is blocked by firewall
   - ✅ Try port 587 with STARTTLS instead

3. **"Invalid credentials"**
   - ✅ Double-check App Password spelling
   - ✅ Ensure no extra spaces in password
   - ✅ Regenerate App Password if needed

### **Testing Commands:**

1. **Test SMTP Connection:**
   ```bash
   telnet smtp.gmail.com 465
   ```

2. **Check PHP Mail Configuration:**
   ```php
   <?php phpinfo(); ?>
   ```

## 📧 Email Configuration Summary

**Current Settings:**
- **SMTP Host**: `smtp.gmail.com`
- **Port**: `465` (SSL)
- **Username**: `tmcr_info@bccbsis.com`
- **Password**: `v=IC1Tcc6Z7` ← **This needs to be replaced with App Password**
- **Encryption**: SSL (SMTPS)

**Required Changes:**
- ✅ Generate App Password from Google Account
- ✅ Replace `smtp_password` with the 16-character App Password
- ✅ Ensure 2-Step Verification is enabled

## 🎯 Quick Fix Checklist

- [ ] Enable 2-Step Verification on Gmail account
- [ ] Generate App Password for "Bago City Assessor Office"
- [ ] Update password in `pending_registrations.php`
- [ ] Update password in `test_email.php`
- [ ] Test email system
- [ ] Verify email delivery

## 📞 Need Help?

If you continue to have issues:
1. Check the browser console for detailed error messages
2. Verify your Gmail account settings
3. Ensure the App Password was copied correctly
4. Test with a simple email client first

---

**Remember**: Never use your regular Gmail password for SMTP authentication. Always use an App Password when 2-Step Verification is enabled.
