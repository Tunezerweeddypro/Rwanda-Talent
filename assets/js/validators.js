/* ============================================================
   Form Validation & Helper Utilities
   ============================================================ */

'use strict';

/**
 * Form Validation Utilities
 */
const FormValidator = {
  /**
   * Validate email address
   */
  isValidEmail: function(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email.trim());
  },

  /**
   * Validate password strength
   */
  validatePassword: function(password) {
    const errors = [];
    
    if (password.length < 8) {
      errors.push('Password must be at least 8 characters long');
    }
    if (!/[A-Z]/.test(password)) {
      errors.push('Password must contain an uppercase letter');
    }
    if (!/[a-z]/.test(password)) {
      errors.push('Password must contain a lowercase letter');
    }
    if (!/[0-9]/.test(password)) {
      errors.push('Password must contain a number');
    }
    if (!/[!@#$%^&*(),.?":{}|<>]/.test(password)) {
      errors.push('Password must contain a special character (!@#$%^&*)');
    }
    
    return {
      isValid: errors.length === 0,
      errors: errors
    };
  },

  /**
   * Validate username
   */
  isValidUsername: function(username) {
    return /^[A-Za-z0-9_]{3,30}$/.test(username.trim());
  },

  /**
   * Validate phone number (basic international format)
   */
  isValidPhone: function(phone) {
    const phoneRegex = /^[0-9]{7,15}$/;
    return phoneRegex.test(phone.replace(/\D/g, ''));
  },

  /**
   * Validate URL
   */
  isValidUrl: function(url) {
    try {
      new URL(url);
      return true;
    } catch {
      return false;
    }
  },

  /**
   * Validate file size
   */
  isValidFileSize: function(fileSizeBytes, maxSizeBytes) {
    return fileSizeBytes <= maxSizeBytes;
  },

  /**
   * Validate file type
   */
  isValidFileType: function(file, allowedMimes) {
    return allowedMimes.includes(file.type);
  },

  /**
   * Validate date
   */
  isValidDate: function(dateString) {
    const date = new Date(dateString);
    return date instanceof Date && !isNaN(date);
  },

  /**
   * Show field error
   */
  showFieldError: function(fieldName, errorMessage) {
    const field = document.querySelector(`[name="${fieldName}"]`);
    if (!field) return;

    field.classList.add('is-invalid');
    
    // Remove existing error message
    const existingError = field.parentElement.querySelector('.invalid-feedback');
    if (existingError) existingError.remove();

    // Add new error message
    const errorDiv = document.createElement('div');
    errorDiv.className = 'invalid-feedback';
    errorDiv.textContent = errorMessage;
    field.parentElement.appendChild(errorDiv);
  },

  /**
   * Clear field error
   */
  clearFieldError: function(fieldName) {
    const field = document.querySelector(`[name="${fieldName}"]`);
    if (!field) return;

    field.classList.remove('is-invalid');
    
    const errorDiv = field.parentElement.querySelector('.invalid-feedback');
    if (errorDiv) errorDiv.remove();
  },

  /**
   * Validate entire form
   */
  validateForm: function(formId, rules) {
    const form = document.getElementById(formId);
    if (!form) return { isValid: false, errors: {} };

    const errors = {};

    for (const [fieldName, fieldRules] of Object.entries(rules)) {
      const field = form.querySelector(`[name="${fieldName}"]`);
      if (!field) continue;

      const value = field.value.trim();

      for (const rule of fieldRules) {
        if (rule.type === 'required' && !value) {
          errors[fieldName] = rule.message || 'This field is required';
          this.showFieldError(fieldName, errors[fieldName]);
          break;
        }

        if (rule.type === 'email' && value && !this.isValidEmail(value)) {
          errors[fieldName] = rule.message || 'Please enter a valid email';
          this.showFieldError(fieldName, errors[fieldName]);
          break;
        }

        if (rule.type === 'minLength' && value.length < rule.value) {
          errors[fieldName] = rule.message || `Minimum length is ${rule.value} characters`;
          this.showFieldError(fieldName, errors[fieldName]);
          break;
        }

        if (rule.type === 'maxLength' && value.length > rule.value) {
          errors[fieldName] = rule.message || `Maximum length is ${rule.value} characters`;
          this.showFieldError(fieldName, errors[fieldName]);
          break;
        }

        if (rule.type === 'pattern' && !rule.value.test(value)) {
          errors[fieldName] = rule.message || 'Invalid format';
          this.showFieldError(fieldName, errors[fieldName]);
          break;
        }

        if (rule.type === 'match') {
          const matchField = form.querySelector(`[name="${rule.value}"]`);
          if (matchField && value !== matchField.value.trim()) {
            errors[fieldName] = rule.message || 'Fields do not match';
            this.showFieldError(fieldName, errors[fieldName]);
            break;
          }
        }
      }
    }

    return {
      isValid: Object.keys(errors).length === 0,
      errors: errors
    };
  }
};

/**
 * UI Helper Functions
 */
const UIHelper = {
  /**
   * Show loading state on element
   */
  setLoading: function(element, isLoading) {
    if (isLoading) {
      element.classList.add('loading');
      element.disabled = true;
      const originalHTML = element.innerHTML;
      element.innerHTML = '<span class="spinner"></span>';
      element.dataset.originalHtml = originalHTML;
    } else {
      element.classList.remove('loading');
      element.disabled = false;
      if (element.dataset.originalHtml) {
        element.innerHTML = element.dataset.originalHtml;
        delete element.dataset.originalHtml;
      }
    }
  },

  /**
   * Show toast notification
   */
  showToast: function(message, type = 'info', duration = 3000) {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.textContent = message;
    toast.style.cssText = `
      position: fixed;
      bottom: 20px;
      right: 20px;
      background: ${type === 'success' ? '#22C55E' : type === 'error' ? '#EF4444' : '#3B82F6'};
      color: white;
      padding: 16px 20px;
      border-radius: 8px;
      z-index: 9999;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
      animation: slideInUp 0.3s ease-out;
    `;

    document.body.appendChild(toast);

    setTimeout(() => {
      toast.style.animation = 'slideOutDown 0.3s ease-in';
      setTimeout(() => toast.remove(), 300);
    }, duration);
  },

  /**
   * Disable form during submission
   */
  disableForm: function(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.querySelectorAll('input, textarea, select, button').forEach(field => {
      field.disabled = true;
    });
  },

  /**
   * Enable form after submission
   */
  enableForm: function(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.querySelectorAll('input, textarea, select, button').forEach(field => {
      field.disabled = false;
    });
  },

  /**
   * Clear form fields
   */
  clearForm: function(formId) {
    const form = document.getElementById(formId);
    if (!form) return;

    form.reset();
    form.querySelectorAll('.is-invalid').forEach(field => {
      field.classList.remove('is-invalid');
      const error = field.parentElement.querySelector('.invalid-feedback');
      if (error) error.remove();
    });
  },

  /**
   * Format bytes to human readable format
   */
  formatBytes: function(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';

    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB'];
    const i = Math.floor(Math.log(bytes) / Math.log(k));

    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
  },

  /**
   * Debounce function
   */
  debounce: function(func, wait) {
    let timeout;
    return function executedFunction(...args) {
      const later = () => {
        clearTimeout(timeout);
        func(...args);
      };
      clearTimeout(timeout);
      timeout = setTimeout(later, wait);
    };
  },

  /**
   * Throttle function
   */
  throttle: function(func, limit) {
    let inThrottle;
    return function(...args) {
      if (!inThrottle) {
        func.apply(this, args);
        inThrottle = true;
        setTimeout(() => inThrottle = false, limit);
      }
    };
  }
};

/**
 * API Helper Functions
 */
const APIHelper = {
  /**
   * Make API request with proper error handling
   */
  request: async function(url, options = {}) {
    const defaultOptions = {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    };

    const finalOptions = { ...defaultOptions, ...options };

    try {
      const response = await fetch(url, finalOptions);
      
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
      }

      const data = await response.json();
      
      if (data.error) {
        throw new Error(data.error || 'Unknown error occurred');
      }

      return { success: true, data };
    } catch (error) {
      console.error('API Error:', error);
      return { success: false, error: error.message };
    }
  },

  /**
   * Upload file with progress tracking
   */
  uploadFile: async function(url, formData, onProgress) {
    return new Promise((resolve, reject) => {
      const xhr = new XMLHttpRequest();

      if (onProgress) {
        xhr.upload.addEventListener('progress', (e) => {
          if (e.lengthComputable) {
            const percentComplete = (e.loaded / e.total) * 100;
            onProgress(percentComplete);
          }
        });
      }

      xhr.addEventListener('load', () => {
        if (xhr.status >= 200 && xhr.status < 300) {
          try {
            const response = JSON.parse(xhr.responseText);
            resolve(response);
          } catch {
            reject(new Error('Invalid response format'));
          }
        } else {
          reject(new Error(`HTTP ${xhr.status}`));
        }
      });

      xhr.addEventListener('error', () => {
        reject(new Error('Network error'));
      });

      xhr.open('POST', url);
      xhr.send(formData);
    });
  }
};

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
  module.exports = { FormValidator, UIHelper, APIHelper };
}
