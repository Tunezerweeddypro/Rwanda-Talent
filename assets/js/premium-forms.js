/**
 * Premium Forms JavaScript Validation System
 * Modern form validation with real-time feedback
 */

class PremiumFormValidator {
    constructor(form, options = {}) {
        this.form = form;
        this.options = {
            validateOnBlur: options.validateOnBlur !== false,
            validateOnInput: options.validateOnInput || false,
            showSuccess: options.showSuccess !== false,
            scrollToError: options.scrollToError !== false,
            ...options
        };
        
        this.validators = {};
        this.errors = {};
        this.isValid = false;
        
        this.init();
    }
    
    init() {
        // Add validator methods
        this.addValidator('required', (value) => {
            if (typeof value === 'string') {
                return value.trim().length > 0;
            }
            return value !== null && value !== undefined;
        });
        
        this.addValidator('email', (value) => {
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            return emailRegex.test(value);
        });
        
        this.addValidator('minLength', (value, min) => {
            return value.length >= parseInt(min);
        });
        
        this.addValidator('maxLength', (value, max) => {
            return value.length <= parseInt(max);
        });
        
        this.addValidator('pattern', (value, pattern) => {
            const regex = new RegExp(pattern);
            return regex.test(value);
        });
        
        this.addValidator('match', (value, matchValue) => {
            return value === matchValue;
        });
        
        this.addValidator('password', (value) => {
            // At least 8 characters, 1 uppercase, 1 lowercase, 1 number
            const passwordRegex = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/;
            return passwordRegex.test(value);
        });
        
        this.addValidator('phone', (value) => {
            const phoneRegex = /^[0-9]{7,15}$/;
            return phoneRegex.test(value);
        });
        
        this.addValidator('url', (value) => {
            try {
                new URL(value);
                return true;
            } catch {
                return false;
            }
        });
        
        // Bind events
        this.bindEvents();
    }
    
    addValidator(name, validator) {
        this.validators[name] = validator;
    }
    
    bindEvents() {
        const inputs = this.form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            const rules = this.getRules(input);
            
            if (rules.length > 0) {
                // Validate on blur
                if (this.options.validateOnBlur) {
                    input.addEventListener('blur', () => {
                        this.validateField(input);
                    });
                }
                
                // Validate on input
                if (this.options.validateOnInput) {
                    input.addEventListener('input', () => {
                        this.validateField(input);
                    });
                }
                
                // Clear error on focus
                input.addEventListener('focus', () => {
                    this.clearFieldError(input);
                });
            }
        });
        
        // Validate form on submit
        this.form.addEventListener('submit', (e) => {
            if (!this.validate()) {
                e.preventDefault();
                
                if (this.options.scrollToError) {
                    this.scrollToFirstError();
                }
            }
        });
    }
    
    getRules(input) {
        const rules = [];
        
        // Check data-validate attribute
        if (input.dataset.validate) {
            const validateRules = input.dataset.validate.split('|');
            rules.push(...validateRules);
        }
        
        // Check required attribute
        if (input.required) {
            rules.push('required');
        }
        
        // Check type attribute
        if (input.type === 'email') {
            rules.push('email');
        }
        
        // Check pattern attribute
        if (input.pattern) {
            rules.push(`pattern:${input.pattern}`);
        }
        
        // Check minlength/maxlength
        if (input.minLength && input.minLength > 0) {
            rules.push(`minLength:${input.minLength}`);
        }
        
        if (input.maxLength && input.maxLength > 0) {
            rules.push(`maxLength:${input.maxLength}`);
        }
        
        // Check data-match attribute
        if (input.dataset.match) {
            const matchInput = this.form.querySelector(`[name="${input.dataset.match}"]`);
            if (matchInput) {
                rules.push(`match:${matchInput.value}`);
            }
        }
        
        return rules;
    }
    
    validateField(input) {
        const rules = this.getRules(input);
        const value = input.value;
        let isValid = true;
        let errorMessage = '';
        
        for (const rule of rules) {
            const [validatorName, ...params] = rule.split(':');
            const validator = this.validators[validatorName];
            
            if (validator) {
                const result = validator(value, ...params);
                
                if (!result) {
                    isValid = false;
                    errorMessage = this.getErrorMessage(validatorName, params);
                    break;
                }
            }
        }
        
        if (isValid) {
            this.clearFieldError(input);
            if (this.options.showSuccess) {
                this.showFieldSuccess(input);
            }
        } else {
            this.showFieldError(input, errorMessage);
        }
        
        return isValid;
    }
    
    validate() {
        const inputs = this.form.querySelectorAll('input, select, textarea');
        let isValid = true;
        
        inputs.forEach(input => {
            const rules = this.getRules(input);
            
            if (rules.length > 0) {
                if (!this.validateField(input)) {
                    isValid = false;
                }
            }
        });
        
        this.isValid = isValid;
        return isValid;
    }
    
    showFieldError(input, message) {
        const formGroup = input.closest('.premium-form-group');
        
        if (formGroup) {
            formGroup.classList.add('error');
            formGroup.classList.remove('success');
            
            let errorElement = formGroup.querySelector('.premium-form-error');
            
            if (!errorElement) {
                errorElement = document.createElement('div');
                errorElement.className = 'premium-form-error';
                errorElement.setAttribute('role', 'alert');
                formGroup.appendChild(errorElement);
            }
            
            errorElement.textContent = message;
            input.setAttribute('aria-invalid', 'true');
        }
    }
    
    clearFieldError(input) {
        const formGroup = input.closest('.premium-form-group');
        
        if (formGroup) {
            formGroup.classList.remove('error');
            
            const errorElement = formGroup.querySelector('.premium-form-error');
            
            if (errorElement) {
                errorElement.textContent = '';
            }
            
            input.setAttribute('aria-invalid', 'false');
        }
    }
    
    showFieldSuccess(input) {
        const formGroup = input.closest('.premium-form-group');
        
        if (formGroup) {
            formGroup.classList.add('success');
        }
    }
    
    scrollToFirstError() {
        const firstError = this.form.querySelector('.premium-form-group.error');
        
        if (firstError) {
            firstError.scrollIntoView({
                behavior: 'smooth',
                block: 'center'
            });
            
            const input = firstError.querySelector('input, select, textarea');
            if (input) {
                input.focus();
            }
        }
    }
    
    getErrorMessage(validatorName, params) {
        const messages = {
            required: 'This field is required',
            email: 'Please enter a valid email address',
            minLength: `Minimum length is ${params[0]} characters`,
            maxLength: `Maximum length is ${params[0]} characters`,
            pattern: 'Please enter a valid value',
            match: 'Values do not match',
            password: 'Password must be at least 8 characters with 1 uppercase, 1 lowercase, and 1 number',
            phone: 'Please enter a valid phone number',
            url: 'Please enter a valid URL'
        };
        
        return messages[validatorName] || 'Invalid value';
    }
    
    reset() {
        const inputs = this.form.querySelectorAll('input, select, textarea');
        
        inputs.forEach(input => {
            this.clearFieldError(input);
            const formGroup = input.closest('.premium-form-group');
            if (formGroup) {
                formGroup.classList.remove('success');
            }
        });
        
        this.isValid = false;
        this.errors = {};
    }
}

/**
 * Password Strength Meter
 */
class PasswordStrengthMeter {
    constructor(input, options = {}) {
        this.input = input;
        this.options = {
            minLength: 8,
            showMeter: options.showMeter !== false,
            showText: options.showText !== false,
            ...options
        };
        
        this.init();
    }
    
    init() {
        if (!this.options.showMeter) return;
        
        // Create strength meter
        this.meter = document.createElement('div');
        this.meter.className = 'premium-password-strength';
        this.meter.innerHTML = `
            <div class="premium-password-strength-bar">
                <div class="premium-password-strength-fill"></div>
            </div>
            <div class="premium-password-strength-text"></div>
        `;
        
        this.input.parentNode.insertBefore(this.meter, this.input.nextSibling);
        
        this.fill = this.meter.querySelector('.premium-password-strength-fill');
        this.text = this.meter.querySelector('.premium-password-strength-text');
        
        // Bind events
        this.input.addEventListener('input', () => this.checkStrength());
        this.input.addEventListener('blur', () => this.checkStrength());
    }
    
    checkStrength() {
        const password = this.input.value;
        let strength = 0;
        let label = '';
        
        if (password.length === 0) {
            strength = 0;
            label = '';
        } else if (password.length < this.options.minLength) {
            strength = 25;
            label = 'Too short';
        } else {
            // Check for various strength factors
            let factors = 0;
            
            if (password.length >= 8) factors++;
            if (password.length >= 12) factors++;
            if (/[a-z]/.test(password)) factors++;
            if (/[A-Z]/.test(password)) factors++;
            if (/[0-9]/.test(password)) factors++;
            if (/[^a-zA-Z0-9]/.test(password)) factors++;
            
            strength = (factors / 6) * 100;
            
            if (strength < 40) {
                label = 'Weak';
            } else if (strength < 60) {
                label = 'Fair';
            } else if (strength < 80) {
                label = 'Good';
            } else {
                label = 'Strong';
            }
        }
        
        this.updateMeter(strength, label);
    }
    
    updateMeter(strength, label) {
        this.fill.style.width = `${strength}%`;
        this.fill.className = 'premium-password-strength-fill';
        
        if (strength < 40) {
            this.fill.classList.add('weak');
        } else if (strength < 60) {
            this.fill.classList.add('medium');
        } else {
            this.fill.classList.add('strong');
        }
        
        if (this.options.showText) {
            this.text.textContent = label;
        }
    }
}

/**
 * Tags Input Component
 */
class TagsInput {
    constructor(input, options = {}) {
        this.input = input;
        this.options = {
            delimiter: options.delimiter || ',',
            maxTags: options.maxTags || 10,
            allowDuplicates: options.allowDuplicates || false,
            ...options
        };
        
        this.tags = [];
        this.init();
    }
    
    init() {
        // Create tags container
        this.container = document.createElement('div');
        this.container.className = 'premium-tags-input';
        
        // Move input to container
        this.input.parentNode.insertBefore(this.container, this.input);
        this.container.appendChild(this.input);
        this.input.classList.add('premium-tags-input-field');
        
        // Bind events
        this.input.addEventListener('keydown', (e) => this.handleKeyDown(e));
        this.input.addEventListener('blur', () => this.addTag());
    }
    
    handleKeyDown(e) {
        if (e.key === 'Enter' || e.key === this.options.delimiter) {
            e.preventDefault();
            this.addTag();
        } else if (e.key === 'Backspace' && this.input.value === '' && this.tags.length > 0) {
            this.removeTag(this.tags.length - 1);
        }
    }
    
    addTag() {
        const value = this.input.value.trim();
        
        if (value === '') return;
        
        if (this.tags.length >= this.options.maxTags) {
            this.showError(`Maximum ${this.options.maxTags} tags allowed`);
            return;
        }
        
        if (!this.options.allowDuplicates && this.tags.includes(value)) {
            this.showError('Tag already exists');
            return;
        }
        
        this.tags.push(value);
        this.renderTags();
        this.input.value = '';
    }
    
    removeTag(index) {
        this.tags.splice(index, 1);
        this.renderTags();
    }
    
    renderTags() {
        // Remove existing tags
        this.container.querySelectorAll('.premium-tag').forEach(tag => tag.remove());
        
        // Render tags
        this.tags.forEach((tag, index) => {
            const tagElement = document.createElement('span');
            tagElement.className = 'premium-tag';
            tagElement.innerHTML = `
                ${this.escapeHtml(tag)}
                <button type="button" class="premium-tag-remove" data-index="${index}">
                    <i class="fa fa-times"></i>
                </button>
            `;
            
            this.container.insertBefore(tagElement, this.input);
            
            // Bind remove event
            tagElement.querySelector('.premium-tag-remove').addEventListener('click', () => {
                this.removeTag(index);
            });
        });
    }
    
    showError(message) {
        // Show error message
        const errorElement = document.createElement('div');
        errorElement.className = 'premium-form-error';
        errorElement.textContent = message;
        this.container.parentNode.appendChild(errorElement);
        
        setTimeout(() => errorElement.remove(), 3000);
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    getTags() {
        return this.tags;
    }
}

/**
 * File Upload with Preview
 */
class FileUploadPreview {
    constructor(input, options = {}) {
        this.input = input;
        this.options = {
            maxSize: options.maxSize || 10 * 1024 * 1024, // 10MB
            allowedTypes: options.allowedTypes || [],
            showPreview: options.showPreview !== false,
            ...options
        };
        
        this.init();
    }
    
    init() {
        this.input.addEventListener('change', (e) => this.handleFileSelect(e));
    }
    
    handleFileSelect(e) {
        const file = e.target.files[0];
        
        if (!file) return;
        
        // Check file size
        if (file.size > this.options.maxSize) {
            this.showError('File size exceeds maximum limit');
            this.input.value = '';
            return;
        }
        
        // Check file type
        if (this.options.allowedTypes.length > 0 && !this.options.allowedTypes.includes(file.type)) {
            this.showError('File type not allowed');
            this.input.value = '';
            return;
        }
        
        // Show preview
        if (this.options.showPreview) {
            this.showPreview(file);
        }
    }
    
    showPreview(file) {
        const previewContainer = document.createElement('div');
        previewContainer.className = 'premium-file-upload-preview';
        previewContainer.style.marginTop = '16px';
        
        if (file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = (e) => {
                previewContainer.innerHTML = `
                    <img src="${e.target.result}" alt="Preview" style="max-width: 100%; max-height: 200px; border-radius: 8px;">
                    <button type="button" class="premium-btn premium-btn-sm premium-btn-secondary" style="margin-top: 8px;">
                        <i class="fa fa-times"></i> Remove
                    </button>
                `;
                
                previewContainer.querySelector('button').addEventListener('click', () => {
                    previewContainer.remove();
                    this.input.value = '';
                });
            };
            reader.readAsDataURL(file);
        } else {
            previewContainer.innerHTML = `
                <div style="padding: 16px; background: rgba(255,255,255,0.05); border-radius: 8px;">
                    <i class="fa fa-file" style="font-size: 2rem; color: rgba(255,255,255,0.5);"></i>
                    <p style="margin: 8px 0 0 0; color: rgba(255,255,255,0.7);">${file.name}</p>
                    <button type="button" class="premium-btn premium-btn-sm premium-btn-secondary">
                        <i class="fa fa-times"></i> Remove
                    </button>
                </div>
            `;
            
            previewContainer.querySelector('button').addEventListener('click', () => {
                previewContainer.remove();
                this.input.value = '';
            });
        }
        
        this.input.parentNode.appendChild(previewContainer);
    }
    
    showError(message) {
        const errorElement = document.createElement('div');
        errorElement.className = 'premium-form-message error';
        errorElement.innerHTML = `<i class="fa fa-exclamation-circle"></i> ${message}`;
        this.input.parentNode.appendChild(errorElement);
        
        setTimeout(() => errorElement.remove(), 5000);
    }
}

/**
 * Initialize all premium forms on page load
 */
document.addEventListener('DOMContentLoaded', () => {
    // Initialize form validators
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        new PremiumFormValidator(form, {
            validateOnBlur: true,
            validateOnInput: false,
            showSuccess: true,
            scrollToError: true
        });
    });
    
    // Initialize password strength meters
    const passwordInputs = document.querySelectorAll('input[type="password"][data-strength]');
    passwordInputs.forEach(input => {
        new PasswordStrengthMeter(input);
    });
    
    // Initialize tags inputs
    const tagsInputs = document.querySelectorAll('input[data-tags]');
    tagsInputs.forEach(input => {
        new TagsInput(input);
    });
    
    // Initialize file upload previews
    const fileInputs = document.querySelectorAll('input[type="file"][data-preview]');
    fileInputs.forEach(input => {
        new FileUploadPreview(input);
    });
    
    // YouTube Studio visibility option selection
    const visibilityOptions = document.querySelectorAll('.visibility-option');
    visibilityOptions.forEach(option => {
        option.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                // Remove selected class from all options
                document.querySelectorAll('.visibility-option').forEach(opt => {
                    opt.classList.remove('selected');
                });
                // Add selected class to clicked option
                this.classList.add('selected');
            }
        });
    });
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = {
        PremiumFormValidator,
        PasswordStrengthMeter,
        TagsInput,
        FileUploadPreview
    };
}
