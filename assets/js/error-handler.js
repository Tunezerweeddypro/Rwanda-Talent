/* ============================================================
   Global Error Handler & Logging System
   Frontend Comprehensive Error Management
   ============================================================ */

'use strict';

const ErrorHandler = {
  // Configuration
  config: {
    logToServer: true,
    logToLocalStorage: true,
    maxStoredErrors: 50,
    displayErrors: true,
    autoRetry: true,
    retryDelay: 2000,
  },

  // Initialize error handlers
  init: function() {
    // Catch uncaught JavaScript errors
    window.addEventListener('error', (e) => this.handleError(e));

    // Catch unhandled promise rejections
    window.addEventListener('unhandledrejection', (e) => {
      this.handlePromiseRejection(e);
    });

    // Log page visibility changes
    document.addEventListener('visibilitychange', () => {
      if (document.hidden) {
        this.log('Page hidden');
      } else {
        this.log('Page visible');
      }
    });

    console.log('[ErrorHandler] Initialized');
  },

  /**
   * Handle JavaScript errors
   */
  handleError: function(event) {
    const errorInfo = {
      type: 'error',
      message: event.message,
      filename: event.filename,
      lineno: event.lineno,
      colno: event.colno,
      stack: event.error ? event.error.stack : '',
      timestamp: new Date().toISOString(),
      userAgent: navigator.userAgent,
      url: window.location.href,
    };

    this.processError(errorInfo);
    
    // Prevent default error handling to avoid browser console spam
    return true;
  },

  /**
   * Handle unhandled promise rejections
   */
  handlePromiseRejection: function(event) {
    const errorInfo = {
      type: 'unhandledRejection',
      message: event.reason ? event.reason.toString() : 'Unknown rejection',
      stack: event.reason && event.reason.stack ? event.reason.stack : '',
      timestamp: new Date().toISOString(),
      userAgent: navigator.userAgent,
      url: window.location.href,
    };

    this.processError(errorInfo);
    
    // Prevent error propagation
    event.preventDefault();
  },

  /**
   * Process error - log and display
   */
  processError: function(errorInfo) {
    // Log to console in development
    console.error('[Caught Error]', errorInfo);

    // Store locally
    if (this.config.logToLocalStorage) {
      this.storeError(errorInfo);
    }

    // Send to server
    if (this.config.logToServer && navigator.onLine) {
      this.sendToServer(errorInfo);
    }

    // Display to user
    if (this.config.displayErrors && this.isUserFacingError(errorInfo)) {
      this.displayError(errorInfo);
    }
  },

  /**
   * Determine if error should be shown to user
   */
  isUserFacingError: function(errorInfo) {
    // Don't show errors related to third-party scripts
    if (errorInfo.filename && 
        (errorInfo.filename.includes('google-analytics') ||
         errorInfo.filename.includes('facebook') ||
         errorInfo.filename.includes('ads'))) {
      return false;
    }

    // Don't show expected errors
    if (errorInfo.message.includes('ResizeObserver loop') ||
        errorInfo.message.includes('QuotaExceededError')) {
      return false;
    }

    return true;
  },

  /**
   * Store error in localStorage
   */
  storeError: function(errorInfo) {
    try {
      let errors = JSON.parse(localStorage.getItem('_rts_errors') || '[]');
      errors.push(errorInfo);

      // Keep only last N errors
      if (errors.length > this.config.maxStoredErrors) {
        errors = errors.slice(-this.config.maxStoredErrors);
      }

      localStorage.setItem('_rts_errors', JSON.stringify(errors));
    } catch (e) {
      console.warn('Could not store error in localStorage', e);
    }
  },

  /**
   * Send error to server for logging
   */
  sendToServer: function(errorInfo) {
    fetch('/ajax/log_error.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(errorInfo)
    }).catch(err => {
      console.warn('Could not send error to server', err);
    });
  },

  /**
   * Display error to user
   */
  displayError: function(errorInfo) {
    // Create error notification
    const notification = document.createElement('div');
    notification.className = 'error-notification';
    notification.setAttribute('role', 'alert');
    notification.setAttribute('aria-live', 'polite');
    
    const userMessage = this.getUserFriendlyMessage(errorInfo);
    notification.innerHTML = `
      <div class="error-notification-content">
        <strong>Something went wrong</strong>
        <p>${userMessage}</p>
        <button class="error-notification-close" aria-label="Close">×</button>
      </div>
    `;

    // Add to page
    if (!document.querySelector('.error-notification-container')) {
      const container = document.createElement('div');
      container.className = 'error-notification-container';
      document.body.appendChild(container);
    }

    const container = document.querySelector('.error-notification-container');
    container.appendChild(notification);

    // Close button
    notification.querySelector('.error-notification-close').addEventListener('click', () => {
      notification.remove();
    });

    // Auto-remove after 5 seconds
    setTimeout(() => {
      if (notification.parentNode) {
        notification.remove();
      }
    }, 5000);
  },

  /**
   * Get user-friendly error message
   */
  getUserFriendlyMessage: function(errorInfo) {
    // Map specific errors to user messages
    if (errorInfo.message.includes('Network') || errorInfo.message.includes('timeout')) {
      return 'Network connection problem. Please check your internet.';
    }
    if (errorInfo.message.includes('memory')) {
      return 'Browser running low on memory. Please refresh the page.';
    }
    if (errorInfo.message.includes('CORS')) {
      return 'Cross-origin request blocked. Please try again.';
    }
    
    return 'An unexpected error occurred. If this continues, please contact support.';
  },

  /**
   * Manual logging - call this from your code
   */
  log: function(message, data = {}, level = 'info') {
    const logEntry = {
      type: level,
      message: message,
      data: data,
      timestamp: new Date().toISOString(),
      url: window.location.href,
    };

    console.log(`[${level.toUpperCase()}]`, message, data);

    if (this.config.logToLocalStorage) {
      this.storeError(logEntry);
    }

    if (this.config.logToServer && level === 'error') {
      this.sendToServer(logEntry);
    }
  },

  /**
   * Get all stored errors
   */
  getStoredErrors: function() {
    try {
      return JSON.parse(localStorage.getItem('_rts_errors') || '[]');
    } catch (e) {
      return [];
    }
  },

  /**
   * Clear stored errors
   */
  clearStoredErrors: function() {
    localStorage.removeItem('_rts_errors');
  },

  /**
   * Export errors for debugging
   */
  exportErrors: function() {
    const errors = this.getStoredErrors();
    const dataStr = JSON.stringify(errors, null, 2);
    const dataBlob = new Blob([dataStr], { type: 'application/json' });
    const url = URL.createObjectURL(dataBlob);
    const link = document.createElement('a');
    link.href = url;
    link.download = `errors-${Date.now()}.json`;
    link.click();
  },
};

// Initialize on page load
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', () => ErrorHandler.init());
} else {
  ErrorHandler.init();
}
