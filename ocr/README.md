# OCR Tesseract Setup Guide

This guide ensures that ID validation OCR Tesseract functionality works on both localhost and online server environments.

## Quick Start

1. **Run Diagnostic**: Visit `ocr/ocr_diagnostic.php` to check current status
2. **Run Setup**: Visit `ocr/setup_ocr.php` for setup instructions
3. **Test OCR**: Visit `ocr/test_ocr.php` to verify functionality

## Files Overview

- `process_id.php` - Main OCR processing script
- `enhanced_ocr_processor.php` - Enhanced cross-platform OCR processor
- `ocr_diagnostic.php` - Comprehensive diagnostic tool
- `setup_ocr.php` - Setup instructions and testing
- `test_ocr.php` - Simple OCR functionality test

## Localhost Setup (Windows/XAMPP)

### 1. Install Tesseract OCR

1. Download Tesseract OCR for Windows:
   - Go to: https://github.com/UB-Mannheim/tesseract/wiki
   - Download the latest Windows installer
   - Install to default location: `C:\Program Files\Tesseract-OCR\`

2. Add to PATH:
   - Open System Properties → Environment Variables
   - Add `C:\Program Files\Tesseract-OCR\` to PATH
   - Or add `C:\Program Files (x86)\Tesseract-OCR\` if 32-bit

3. Verify Installation:
   ```cmd
   tesseract --version
   ```

### 2. Configure PHP

1. Enable GD extension in `php.ini`:
   ```ini
   extension=gd
   ```

2. Ensure shell_exec is not disabled:
   ```ini
   disable_functions = ; (remove shell_exec if present)
   ```

3. Restart Apache/XAMPP

### 3. Test Installation

Visit `http://localhost/your-project/ocr/test_ocr.php`

## Server Setup (Linux/Unix)

### 1. Install Tesseract OCR

**Ubuntu/Debian:**
```bash
sudo apt-get update
sudo apt-get install tesseract-ocr
sudo apt-get install tesseract-ocr-eng  # English language pack
```

**CentOS/RHEL:**
```bash
sudo yum install tesseract
```

**From Source:**
```bash
git clone https://github.com/tesseract-ocr/tesseract.git
cd tesseract
./autogen.sh
./configure
make
sudo make install
```

### 2. Configure PHP

1. Enable GD extension:
   ```bash
   sudo apt-get install php-gd  # Ubuntu/Debian
   sudo yum install php-gd      # CentOS/RHEL
   ```

2. Ensure shell_exec is not disabled in `php.ini`

3. Set proper file permissions:
   ```bash
   chmod 755 /path/to/your/project/ocr/
   chmod 777 /tmp/  # or your temp directory
   ```

### 3. Test Installation

```bash
tesseract --version
```

## Troubleshooting

### Common Issues

1. **"shell_exec is disabled"**
   - Contact server administrator
   - Remove `shell_exec` from `disable_functions` in `php.ini`

2. **"Tesseract not found"**
   - Install Tesseract OCR
   - Add to PATH environment variable
   - Check file permissions

3. **"GD extension missing"**
   - Install PHP GD extension
   - Restart web server

4. **"Permission denied"**
   - Fix file permissions for temp directory
   - Ensure web server can write to temp folder

### Fallback Mode

If OCR is not available, the system automatically uses fallback mode:
- ID validation is automatically approved
- Users can proceed with their requests
- No OCR processing is performed

### Diagnostic Tools

1. **Full Diagnostic**: `ocr/ocr_diagnostic.php`
   - Comprehensive system check
   - Detailed recommendations
   - JSON output for API integration

2. **Setup Instructions**: `ocr/setup_ocr.php`
   - Environment-specific setup steps
   - Test results and recommendations
   - HTML interface

3. **Quick Test**: `ocr/test_ocr.php`
   - Simple functionality test
   - Visual status indicators
   - Basic troubleshooting

## API Usage

### Enhanced OCR Processor

```php
require_once 'ocr/enhanced_ocr_processor.php';

$processor = new EnhancedOCRProcessor($pdo);
$result = $processor->processID($imagePath, $formData);

// Check system status
$status = $processor->getSystemStatus();
```

### Fallback Mode

The system automatically detects if OCR is available:
- **Full OCR**: When Tesseract is installed and working
- **Fallback Mode**: When OCR is not available
- **Enhanced Fallback**: Uses form data for better validation

## Performance Optimization

### Localhost
- Use full Tesseract installation
- Enable all PHP extensions
- Use SSD storage for better performance

### Server
- Install Tesseract with language packs
- Configure proper memory limits
- Use optimized image processing
- Consider using ImageMagick for better image handling

## Security Considerations

1. **File Upload Security**:
   - Validate image file types
   - Check file sizes
   - Scan for malware

2. **Shell Exec Security**:
   - Limit shell_exec to specific commands
   - Use absolute paths
   - Implement command whitelisting

3. **File Permissions**:
   - Set proper directory permissions
   - Use secure temp directories
   - Clean up temporary files

## Monitoring and Logging

The system logs OCR processing activities:
- Check PHP error logs for OCR issues
- Monitor system performance
- Track fallback mode usage

## Support

For issues with OCR setup:
1. Run the diagnostic tools
2. Check server logs
3. Verify all requirements
4. Test with sample images

## Version Compatibility

- **Tesseract**: 3.05+ (recommended 4.0+)
- **PHP**: 7.4+ (recommended 8.0+)
- **GD Extension**: 2.0+
- **ImageMagick**: Optional but recommended

## License

This OCR integration is part of the TMCR & GIS System and follows the same licensing terms.
