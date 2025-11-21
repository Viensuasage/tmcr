# TROUBLESHOOTING: Owner Signup Changes Not Showing Online

## Issue
Changes made to `owner_signup.php` work on localhost but don't display on the online server.

## Quick Checklist

### 1. ✅ **Upload the Updated File**
   - Make sure you've uploaded `owner_signup.php` to your online server
   - File location: `https://tmcr.bccbsis.com/owner_signup.php`
   - Verify file size matches local version (should be ~1944 lines)

### 2. ✅ **Check File Permissions**
   - File should have permissions: `644` or `755`
   - Check via FTP/cPanel File Manager

### 3. ✅ **Clear Browser Cache** (MOST IMPORTANT!)
   
   **Method 1: Hard Refresh**
   - Windows/Linux: `Ctrl + Shift + R` or `Ctrl + F5`
   - Mac: `Cmd + Shift + R`
   
   **Method 2: Clear Cache**
   - Chrome: Settings → Privacy → Clear browsing data → Cached images and files
   - Or: Press `F12` → Right-click refresh button → "Empty Cache and Hard Reload"
   
   **Method 3: Incognito/Private Mode**
   - Open the page in Incognito/Private window to bypass cache
   - Chrome: `Ctrl + Shift + N`
   - Firefox: `Ctrl + Shift + P`

### 4. ✅ **Verify File Contents on Server**
   
   Check if the CSS changes are actually in the uploaded file:
   
   Look for these CSS rules (around line 334-372):
   ```css
   /* Uniform background for all form controls */
   .form-control,
   input[type="text"].form-control,
   input[type="email"].form-control,
   input[type="password"].form-control,
   select.form-control,
   textarea.form-control {
       background: rgba(255, 255, 255, 0.1) !important;
   }
   
   .form-control:focus {
       background: rgba(255, 255, 255, 0.1) !important; /* Same as default */
   }
   ```

### 5. ✅ **Check for PHP Errors**
   - Open browser Developer Tools (F12)
   - Check Console tab for JavaScript errors
   - Check Network tab to see if `owner_signup.php` loads successfully (Status 200)

### 6. ✅ **Check File Encoding**
   - Make sure file is saved as UTF-8 encoding
   - Some FTP clients change encoding during upload

### 7. ✅ **Verify File Path**
   - Ensure file is uploaded to the correct directory
   - Should be in root or same directory as other PHP files
   - Check if `owner_signup.php` is accessible directly

### 8. ✅ **Check Server Cache**
   - If your hosting has server-side caching (like Cloudflare, server cache, etc.)
   - Clear server cache from cPanel/hosting control panel
   - Wait 5-10 minutes for cache to clear

### 9. ✅ **Check .htaccess Rules**
   - Make sure `.htaccess` isn't blocking or redirecting the file
   - Check if there are any rewrite rules affecting the file

### 10. ✅ **Compare File Dates**
   - Check file modification date on server
   - Should match or be newer than your local file
   - If server file is older, re-upload

## What Was Changed

The following CSS changes were made to ensure uniform textbox backgrounds:

1. **Default state**: All inputs use `rgba(255, 255, 255, 0.1)`
2. **Focus state**: Changed from `0.15` to `0.1` to match default
3. **Active state**: Added to maintain uniform background when typing
4. **All input types**: text, email, password, select, textarea, file

## Cache Prevention

I've added these meta tags to the file:
```html
<meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
<meta http-equiv="Pragma" content="no-cache">
<meta http-equiv="Expires" content="0">
```

## Testing Steps

1. Upload `owner_signup.php` to server
2. Open browser in **Incognito/Private mode**
3. Navigate to: `https://tmcr.bccbsis.com/owner_signup.php`
4. Inspect any textbox (right-click → Inspect)
5. Check computed styles - background should be `rgba(255, 255, 255, 0.1)`
6. Click on textbox - background should remain `rgba(255, 255, 255, 0.1)`

## If Still Not Working

1. **Double-check file upload**:
   - Use FTP client (FileZilla, WinSCP)
   - Verify file size matches (should be ~1950 lines, ~60KB+)
   - Check "Transfer type" is set to "Auto" or "Binary"

2. **Test with direct CSS check**:
   - Open: `https://tmcr.bccbsis.com/owner_signup.php`
   - Press F12 → Elements tab
   - Find any input field
   - Check if style tag contains the updated CSS rules

3. **Contact hosting support** if:
   - File uploads but changes don't appear
   - PHP errors in console
   - File permissions are correct but file won't execute

## Expected Result

All textboxes should have:
- Uniform background: `rgba(255, 255, 255, 0.1)` (semi-transparent white)
- Same background when empty, focused, or filled
- Visual feedback via border color (blue=focus, green=valid, red=invalid)
- NO background color changes when typing

