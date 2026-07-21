/* ============================================================
   AJAX Error Handling & Request Management
   ============================================================ */

'use strict';

const AjaxManager = {
  /**
   * Make an AJAX request with comprehensive error handling
   */
  request: async function(url, options = {}) {
    const defaults = {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      },
      timeout: 30000
    };

    const config = { ...defaults, ...options };
    
    try {
      // Add timeout
      const controller = new AbortController();
      const timeoutId = setTimeout(() => controller.abort(), config.timeout);

      const response = await fetch(url, {
        ...config,
        signal: controller.signal
      });

      clearTimeout(timeoutId);

      // Handle HTTP errors
      if (!response.ok) {
        throw new Error(`HTTP ${response.status}: ${response.statusText}`);
      }

      // Try to parse JSON
      let data;
      const contentType = response.headers.get('content-type');
      
      if (contentType && contentType.includes('application/json')) {
        data = await response.json();
      } else {
        data = await response.text();
      }

      // Check for API error response
      if (data && typeof data === 'object' && data.error) {
        throw new Error(data.error);
      }

      return {
        success: true,
        status: response.status,
        data: data
      };

    } catch (error) {
      let errorMessage = 'An error occurred';
      let errorCode = 'UNKNOWN_ERROR';

      if (error.name === 'AbortError') {
        errorMessage = 'Request timeout. Please try again.';
        errorCode = 'TIMEOUT';
      } else if (error instanceof TypeError) {
        errorMessage = 'Network error. Please check your connection.';
        errorCode = 'NETWORK_ERROR';
      } else if (error.message.startsWith('HTTP')) {
        errorMessage = error.message;
        errorCode = 'HTTP_ERROR';
      } else {
        errorMessage = error.message;
      }

      console.error('AJAX Error:', {
        code: errorCode,
        message: errorMessage,
        originalError: error
      });

      return {
        success: false,
        error: errorMessage,
        code: errorCode
      };
    }
  },

  /**
   * POST request with form data
   */
  post: async function(url, formData = {}, onProgress = null) {
    const body = new URLSearchParams();
    
    for (const [key, value] of Object.entries(formData)) {
      if (value instanceof File) {
        // Use FormData for file uploads
        const form = new FormData();
        for (const [k, v] of Object.entries(formData)) {
          form.append(k, v);
        }
        return this.request(url, {
          method: 'POST',
          body: form,
          headers: {} // Let browser set Content-Type
        });
      }
      body.append(key, value);
    }

    return this.request(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
      body: body.toString()
    });
  },

  /**
   * GET request
   */
  get: async function(url, params = {}) {
    const query = new URLSearchParams(params);
    const fullUrl = query.toString() ? `${url}?${query.toString()}` : url;

    return this.request(fullUrl, {
      method: 'GET'
    });
  },

  /**
   * Upload file with progress tracking
   */
  uploadFile: async function(url, file, onProgress = null) {
    return new Promise((resolve, reject) => {
      const formData = new FormData();
      formData.append('file', file);

      const xhr = new XMLHttpRequest();

      if (onProgress && typeof onProgress === 'function') {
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
            if (response.error) {
              reject(new Error(response.error));
            } else {
              resolve(response);
            }
          } catch (e) {
            reject(new Error('Invalid response format'));
          }
        } else {
          reject(new Error(`HTTP ${xhr.status}`));
        }
      });

      xhr.addEventListener('error', () => {
        reject(new Error('Network error'));
      });

      xhr.addEventListener('abort', () => {
        reject(new Error('Upload cancelled'));
      });

      xhr.open('POST', url);
      xhr.send(formData);
    });
  }
};

/**
 * Improved showFlash function with auto-hide
 */
function showFlash(type, message, duration = 4000) {
  const flashContainer = document.getElementById('flashContainer') || createFlashContainer();
  
  const flashDiv = document.createElement('div');
  flashDiv.className = `flash-${type} alert alert-${type === 'error' ? 'danger' : type}`;
  flashDiv.setAttribute('role', 'alert');
  flashDiv.innerHTML = `
    <i class="fa fa-${type === 'error' ? 'exclamation-circle' : type === 'success' ? 'check-circle' : 'info-circle'} me-2"></i>
    ${sanitizeHTML(message)}
  `;

  flashContainer.appendChild(flashDiv);

  // Auto-hide after duration
  setTimeout(() => {
    flashDiv.style.animation = 'fadeOut 0.3s ease-out';
    setTimeout(() => flashDiv.remove(), 300);
  }, duration);
}

function createFlashContainer() {
  const container = document.createElement('div');
  container.id = 'flashContainer';
  container.style.cssText = `
    position: fixed;
    top: 80px;
    right: 20px;
    z-index: 9998;
    max-width: 400px;
  `;
  document.body.appendChild(container);
  return container;
}

function sanitizeHTML(html) {
  const div = document.createElement('div');
  div.textContent = html;
  return div.innerHTML;
}

/**
 * Handle form submission with validation
 */
function handleFormSubmit(formSelector, validationRules = {}, onSuccess = null) {
  const form = document.querySelector(formSelector);
  if (!form) return;

  form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // Clear previous errors
    form.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
    form.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));

    // Validate if rules provided
    if (Object.keys(validationRules).length > 0) {
      const validation = FormValidator.validateForm(form.id || form.name, validationRules);
      if (!validation.isValid) {
        showFlash('error', 'Please fix the form errors');
        return;
      }
    }

    // Disable form during submission
    UIHelper.disableForm(form.id || form.name);

    const formData = new FormData(form);
    const url = form.getAttribute('action') || window.location.href;

    const result = await AjaxManager.request(url, {
      method: 'POST',
      body: formData,
      headers: {} // Let browser set proper headers for FormData
    });

    UIHelper.enableForm(form.id || form.name);

    if (result.success) {
      showFlash('success', result.data.message || 'Success!');
      
      if (typeof onSuccess === 'function') {
        onSuccess(result.data);
      } else {
        // Default: reset form or redirect
        form.reset();
      }
    } else {
      showFlash('error', result.error || 'An error occurred');
    }
  });
}

/**
 * Debounced search function
 */
function debounceSearch(inputSelector, searchFunction, delay = 300) {
  const input = document.querySelector(inputSelector);
  if (!input) return;

  let debounceTimer;
  
  input.addEventListener('input', (e) => {
    clearTimeout(debounceTimer);
    
    if (e.target.value.length < 2) {
      return;
    }

    debounceTimer = setTimeout(() => {
      searchFunction(e.target.value);
    }, delay);
  });
}
