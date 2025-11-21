# 📤 Upload Checklist for Online Server

## Files to Upload

### ✅ Required File:
```
C:\xampp\htdocs\capstone1\ocr\process_id.php
  ↓
/home/u520834156/domains/bccbsis.com/public_html/tmcr/ocr/process_id.php
```

---

## Step-by-Step Upload Instructions

### 1. Login to cPanel
- Go to: `https://bccbsis.com:2083`
- Or use your hosting provider's cPanel login

### 2. Open File Manager
- Click **"File Manager"** icon
- Navigate to: `/public_html/tmcr/ocr/`

### 3. Backup Old File (Optional but Recommended)
- Right-click on `process_id.php`
- Select **"Download"** to backup
- Save as: `process_id_OLD_backup.php`

### 4. Upload New File
- Click **"Upload"** button
- Select: `C:\xampp\htdocs\capstone1\ocr\process_id.php`
- Wait for upload to complete
- If asked to overwrite, click **"Yes"**

### 5. Verify Upload
- Right-click on `process_id.php`
- Click **"Edit"**
- Press `Ctrl+F` and search for: `extractTextWithOCRSpace`
- **Expected:** Should find the function around line 386
- **File Size:** Should be ~120KB (2119 lines)
- **Last Modified:** Should show today's date

---

## Testing After Upload

### Test 1: Check System Status
Visit: `https://tmcr.bccbsis.com/ocr/process_id.php`

**Expected Response:**
```json
{
    "success": true,
    "debug": true,
    "message": "Debug endpoint - system status"
}
```

### Test 2: Test ID Validation
1. Go to: `https://tmcr.bccbsis.com/building_registration.php`
2. Fill in form:
   - **Current Owner Name:** Your Name
   - **Address:** Your Address
3. Upload an ID image
4. Click **"Validate ID"**
5. Open browser console (F12) and check logs

**Expected Console Logs:**
```
Using IDOCRProcessor with OCR.space fallback
OCR.space: Successfully extracted X characters
```

**NOT Expected:**
```
❌ Fallback mode - Server OCR not available
❌ OCR processing is not available on the server
```

### Test 3: Verify Validation Works
1. Upload a valid ID with matching name
   - **Expected:** ✅ Validation passes
2. Upload a valid ID with DIFFERENT name
   - **Expected:** ❌ Validation fails

---

## Troubleshooting

### Issue: Still shows "OCR not available"
**Solution:**
1. Clear browser cache (Ctrl+Shift+Del)
2. Hard refresh page (Ctrl+F5)
3. Check if file was uploaded correctly
4. Verify file size is ~120KB

### Issue: File size is different
**Solution:**
1. Delete the uploaded file
2. Re-upload from local machine
3. Ensure you're uploading the correct file

### Issue: "cURL not available" error
**Solution:**
1. In cPanel, go to **"Select PHP Version"**
2. Enable **"curl"** extension
3. Save changes
4. Test again

### Issue: "API rate limit exceeded"
**Solution:**
- Wait 1 hour (free tier: 500 requests/day)
- Or upgrade to paid API key
- Free tier resets daily

---

## Verification Checklist

- [ ] File uploaded to correct location
- [ ] File size is ~120KB (2119 lines)
- [ ] Can find `extractTextWithOCRSpace` in file
- [ ] No "OCR not available" error
- [ ] Console shows OCR.space API calls
- [ ] Validation works with correct ID
- [ ] Validation fails with incorrect ID
- [ ] Browser cache cleared
- [ ] Tested on both building and land registration

---

## Quick Reference

| Item | Value |
|------|-------|
| **Local File** | `C:\xampp\htdocs\capstone1\ocr\process_id.php` |
| **Server Path** | `/public_html/tmcr/ocr/process_id.php` |
| **File Size** | ~120KB (2119 lines) |
| **Test URL** | `https://tmcr.bccbsis.com/building_registration.php` |
| **Debug URL** | `https://tmcr.bccbsis.com/ocr/process_id.php` |

---

## Need Help?

If you encounter any issues:
1. Check cPanel error logs
2. Check browser console for errors
3. Verify file was uploaded correctly
4. Ensure cURL is enabled in PHP
5. Test with different ID image

---

**Last Updated:** October 28, 2025  
**Status:** Ready to Upload ✅
