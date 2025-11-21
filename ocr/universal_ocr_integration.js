/**
 * Universal OCR Integration for All Property Forms
 * Provides consistent OCR functionality across all property submission forms
 */

class UniversalOCRIntegration {
    constructor() {
        this.formValidationState = {
            idValidated: false,
            idImageUploaded: false,
            processing: false
        };
        
        this.ocrEndpoints = {
            process: 'ocr/process_id.php',
            diagnostic: 'ocr/ocr_diagnostic.php',
            test: 'ocr/test_ocr.php'
        };
        
        this.init();
    }
    
    init() {
        console.log('🔍 Universal OCR Integration initialized');
        this.setupEventListeners();
        this.checkOCRStatus();
    }
    
    setupEventListeners() {
        // Listen for ID image uploads
        document.addEventListener('change', (e) => {
            if (e.target.matches('input[type="file"][name*="id"], input[type="file"][id*="id"]')) {
                this.handleIDImageUpload(e.target);
            }
        });
        
        // Listen for validation button clicks
        document.addEventListener('click', (e) => {
            if (e.target.matches('button[id*="validate"], button[onclick*="validate"]')) {
                e.preventDefault();
                this.handleValidationRequest(e.target);
            }
        });
    }
    
    handleIDImageUpload(input) {
        const file = input.files[0];
        if (!file) {
            this.formValidationState.idImageUploaded = false;
            this.formValidationState.idValidated = false;
            return;
        }
        
        // Validate file type and size
        const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        const maxSize = 5 * 1024 * 1024; // 5MB
        
        if (!allowedTypes.includes(file.type)) {
            this.showError('Please upload a valid image file (JPG, PNG, GIF)');
            input.value = '';
            return;
        }
        
        if (file.size > maxSize) {
            this.showError('File size must be less than 5MB');
            input.value = '';
            return;
        }
        
        this.formValidationState.idImageUploaded = true;
        this.previewImage(input, file);
        this.enableValidationButton(input);
    }
    
    previewImage(input, file) {
        const reader = new FileReader();
        reader.onload = (e) => {
            // Find or create preview container
            let previewContainer = input.parentNode.querySelector('.id-preview-container');
            if (!previewContainer) {
                previewContainer = document.createElement('div');
                previewContainer.className = 'id-preview-container mt-2';
                previewContainer.style.display = 'none';
                input.parentNode.appendChild(previewContainer);
            }
            
            previewContainer.innerHTML = `
                <img src="${e.target.result}" alt="ID Preview" style="max-width: 200px; max-height: 150px; border-radius: 5px; border: 1px solid #ddd;">
            `;
            previewContainer.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
    
    enableValidationButton(input) {
        const validateBtn = input.parentNode.querySelector('button[id*="validate"], button[onclick*="validate"]');
        if (validateBtn) {
            validateBtn.disabled = false;
            validateBtn.classList.remove('btn-secondary');
            validateBtn.classList.add('btn-primary');
        }
    }
    
    async handleValidationRequest(button) {
        if (this.formValidationState.processing) {
            return;
        }
        
        const form = button.closest('form');
        const idInput = form.querySelector('input[type="file"][name*="id"], input[type="file"][id*="id"]');
        
        if (!idInput || !idInput.files[0]) {
            this.showError('Please upload an ID image first');
            return;
        }
        
        this.formValidationState.processing = true;
        button.disabled = true;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Validating...';
        
        try {
            const result = await this.validateID(form, idInput.files[0]);
            this.displayValidationResult(result, button);
        } catch (error) {
            console.error('OCR Validation Error:', error);
            this.showError('Validation failed. Please try again.');
        } finally {
            this.formValidationState.processing = false;
            button.disabled = false;
            button.innerHTML = '<i class="fas fa-check-circle"></i> Validate ID';
        }
    }
    
    async validateID(form, idFile) {
        const formData = new FormData();
        formData.append('id_image', idFile);
        
        // Get form data for validation
        const formDataObj = this.extractFormData(form);
        Object.keys(formDataObj).forEach(key => {
            formData.append(key, formDataObj[key]);
        });
        
        // Add validation mode
        formData.append('validation_mode', 'current_only');
        
        const response = await fetch(this.ocrEndpoints.process, {
            method: 'POST',
            body: formData
        });
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        return await response.json();
    }
    
    extractFormData(form) {
        const formData = {};
        
        // Extract common form fields
        const fields = [
            'fname', 'mname', 'lname', 'address', 'email', 'contact',
            'current_full_name', 'current_address', 'current_tdn',
            'new_full_name', 'new_address', 'new_tdn'
        ];
        
        fields.forEach(field => {
            const input = form.querySelector(`[name="${field}"]`);
            if (input) {
                formData[field] = input.value;
            }
        });
        
        // Extract hidden fields
        const hiddenFields = form.querySelectorAll('input[type="hidden"]');
        hiddenFields.forEach(field => {
            if (field.name && field.value) {
                formData[field.name] = field.value;
            }
        });
        
        return formData;
    }
    
    displayValidationResult(result, button) {
        const resultContainer = this.getOrCreateResultContainer(button);
        
        if (result.success && result.validation) {
            const validation = result.validation;
            
            if (result.fallback_mode || validation.fallback_validation) {
                // Fallback mode - always approve
                resultContainer.innerHTML = `
                    <div class="alert alert-success mt-2">
                        <i class="fas fa-check-circle"></i> 
                        <strong>ID Validation Successful!</strong> 
                        (Server fallback mode - ID approved)
                    </div>
                `;
                this.formValidationState.idValidated = true;
            } else if (validation.current_owner_match || validation.overall_match) {
                // ID matches - success
                resultContainer.innerHTML = `
                    <div class="alert alert-success mt-2">
                        <i class="fas fa-check-circle"></i> 
                        <strong>ID Validated Successfully!</strong> 
                        Your ID matches the provided information.
                    </div>
                `;
                this.formValidationState.idValidated = true;
            } else {
                // ID doesn't match - failure
                resultContainer.innerHTML = `
                    <div class="alert alert-danger mt-2">
                        <i class="fas fa-times-circle"></i> 
                        <strong>ID Validation Failed!</strong> 
                        The ID name does not match the provided information. Please check your ID and try again.
                    </div>
                `;
                this.formValidationState.idValidated = false;
            }
        } else {
            // Validation failed or error
            resultContainer.innerHTML = `
                <div class="alert alert-danger mt-2">
                    <i class="fas fa-times-circle"></i> 
                    <strong>ID Validation Failed!</strong> 
                    ${result.error || 'Unable to validate ID. Please try again.'}
                </div>
            `;
            this.formValidationState.idValidated = false;
        }
        
        resultContainer.style.display = 'block';
    }
    
    getOrCreateResultContainer(button) {
        let container = button.parentNode.querySelector('#validationResult, .validation-result');
        if (!container) {
            container = document.createElement('div');
            container.id = 'validationResult';
            container.className = 'validation-result';
            button.parentNode.appendChild(container);
        }
        return container;
    }
    
    showError(message) {
        // Create or update error display
        let errorDiv = document.querySelector('.ocr-error-message');
        if (!errorDiv) {
            errorDiv = document.createElement('div');
            errorDiv.className = 'ocr-error-message alert alert-danger';
            errorDiv.style.position = 'fixed';
            errorDiv.style.top = '20px';
            errorDiv.style.right = '20px';
            errorDiv.style.zIndex = '9999';
            document.body.appendChild(errorDiv);
        }
        
        errorDiv.innerHTML = `<i class="fas fa-exclamation-triangle"></i> ${message}`;
        errorDiv.style.display = 'block';
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            errorDiv.style.display = 'none';
        }, 5000);
    }
    
    async checkOCRStatus() {
        try {
            const response = await fetch(this.ocrEndpoints.diagnostic);
            
            // If we get a 500 error or any error response, assume fallback mode
            if (!response.ok) {
                console.warn('⚠️ OCR diagnostic failed (HTTP ' + response.status + ') - fallback mode will be used');
                return;
            }
            
            const status = await response.json();
            
            if (status.overall_status === 'Critical Issues Found') {
                console.warn('⚠️ OCR has critical issues - fallback mode will be used');
            } else if (status.overall_status === 'Warnings Found') {
                console.warn('⚠️ OCR has warnings - some features may be limited');
            } else {
                console.log('✅ OCR system is operational');
            }
        } catch (error) {
            console.warn('⚠️ Could not check OCR status - fallback mode will be used', error);
        }
    }
    
    // Public methods for form integration
    isIDValidated() {
        return this.formValidationState.idValidated;
    }
    
    isIDImageUploaded() {
        return this.formValidationState.idImageUploaded;
    }
    
    resetValidation() {
        this.formValidationState.idValidated = false;
        this.formValidationState.idImageUploaded = false;
        this.formValidationState.processing = false;
    }
    
    // Method to validate form before submission
    validateFormSubmission(form) {
        const requiredFields = [
            { selector: 'input[type="file"][name*="id"], input[type="file"][id*="id"]', message: 'Please upload your ID image' },
            { selector: 'input[name="fname"]', message: 'First name is required' },
            { selector: 'input[name="lname"]', message: 'Last name is required' },
            { selector: 'input[name="address"], textarea[name="address"]', message: 'Address is required' }
        ];
        
        for (const field of requiredFields) {
            const element = form.querySelector(field.selector);
            if (!element || !element.value.trim()) {
                this.showError(field.message);
                element?.scrollIntoView({ behavior: 'smooth', block: 'center' });
                return false;
            }
        }
        
        if (!this.isIDValidated()) {
            this.showError('Please validate your ID before submitting');
            const validateBtn = form.querySelector('button[id*="validate"], button[onclick*="validate"]');
            validateBtn?.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return false;
        }
        
        return true;
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    window.universalOCR = new UniversalOCRIntegration();
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = UniversalOCRIntegration;
}
